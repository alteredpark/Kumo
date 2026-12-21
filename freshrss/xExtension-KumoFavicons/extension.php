<?php

declare(strict_types=1);

/**
 * KumoFavicons: refreshes ageing feed icons after scheduled feed refreshes.
 *
 * p/f.php downloads a new icon when a page asks for one that is 15-20 days old, so that page waits on the
 * feed's website. This refreshes icons from 12 days old, with the same download functions as f.php,
 * so pages always find a fresh copy. It only runs from the command line (cron), never during a web request.
 * A system extension, because feed icons are shared by the whole instance.
 */
final class KumoFaviconsExtension extends Minz_Extension {
	/** Younger than the 15 days at which f.php starts refreshing on request */
	private const MAX_AGE_DAYS = 12;
	/** Per run, so a scheduled refresh is not held up for long */
	private const MAX_PER_RUN = 20;
	private const BUDGET_SECONDS = 30.0;
	/** A feed with no icon yet whose download failed is tried again after a day, not on every run */
	private const NO_ICON_RETRY_SECONDS = 86400;
	private const FAILURES_FILE = CACHE_PATH . '/kumofavicons.json';

	/** Runs once per process: the refresh script fires the hook once per user */
	private static bool $ran = false;

	#[\Override]
	public function init(): void {
		parent::init();
		$this->registerHook(Minz_HookType::FeedsAfterActualize, $this->refresh(...));
	}

	/** @param array<FreshRSS_Feed> $feeds */
	public function refresh(array $feeds = [], int $nbNewArticles = 0): void {
		if (self::$ran || PHP_SAPI !== 'cli') {
			return;
		}
		self::$ran = true;

		// One run at a time, across processes
		$lock = @fopen(TMP_PATH . '/kumofavicons.lock', 'c');
		if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
			return;
		}
		try {
			$this->refreshStale();
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

	private function refreshStale(): void {
		require_once LIB_PATH . '/favicons.php';
		$cutoff = time() - self::MAX_AGE_DAYS * 86400;

		// Same test as f.php, with an earlier age: no icon yet, icon older than its source, or icon too old.
		// An .ico without a .txt is a custom icon uploaded by a user, which f.php never refreshes either.
		$failures = $this->loadFailures();
		$stale = [];
		foreach (glob(FAVICONS_DIR . '*.txt') ?: [] as $txt) {
			$ico = substr($txt, 0, -4) . '.ico';
			$icoMtime = @filemtime($ico) ?: 0;
			if ($icoMtime === 0 && ($failures[basename($txt)] ?? 0) > time() - self::NO_ICON_RETRY_SECONDS) {
				continue;
			}
			if ($icoMtime === 0 || $icoMtime < (@filemtime($txt) ?: 0) || $icoMtime < $cutoff) {
				$stale[$txt] = $icoMtime;
			}
		}
		if ($stale === []) {
			return;
		}
		asort($stale);	// Oldest first

		$start = microtime(true);
		$refreshed = $failed = 0;
		foreach (array_slice($stale, 0, self::MAX_PER_RUN, true) as $txt => $icoMtime) {
			if (microtime(true) - $start > self::BUDGET_SECONDS) {
				break;
			}
			$ico = substr($txt, 0, -4) . '.ico';
			$url = FreshRSS_http_Util::checkUrl((string)@file_get_contents($txt)) ?: '';
			if ($url !== '' && (download_favicon_from_image_url($url, $ico) || download_favicon($url, $ico))) {
				unset($failures[basename($txt)]);
				$refreshed++;
			} else {
				if ($icoMtime !== 0) {
					touch($ico);	// Like f.php: keep the old icon and try again in another cycle
				} else {
					$failures[basename($txt)] = time();
				}
				$failed++;
			}
		}
		$this->saveFailures($failures);
		Minz_Log::notice(sprintf('KumoFavicons: %d refreshed, %d failed (old icon kept), %d still to do',
			$refreshed, $failed, count($stale) - $refreshed - $failed), ADMIN_LOG);
	}

	/** @return array<string,int> icon .txt file name => time of the last failed download */
	private function loadFailures(): array {
		$data = json_decode((string)@file_get_contents(self::FAILURES_FILE), true);
		$out = [];
		foreach (is_array($data) ? $data : [] as $name => $time) {
			// Forget failures of feeds that are gone, and old ones
			if (is_string($name) && is_int($time) && $time > time() - 30 * 86400 && is_file(FAVICONS_DIR . $name)) {
				$out[$name] = $time;
			}
		}
		return $out;
	}

	/** @param array<string,int> $failures */
	private function saveFailures(array $failures): void {
		@file_put_contents(self::FAILURES_FILE, json_encode($failures) ?: '{}', LOCK_EX);
	}
}
