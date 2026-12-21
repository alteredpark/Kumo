<?php

declare(strict_types=1);

/**
 * KumoIcons: refreshes ageing feed icons after scheduled feed refreshes.
 *
 * p/f.php downloads a new icon when a page asks for one that is 15-20 days old, so that page waits on the
 * feed's website. This refreshes icons from 12 days old, with the same download functions as f.php,
 * so pages always find a fresh copy. It only runs from the command line (cron), never during a web request.
 * Feed icons are shared by the whole instance, so only an administrator can switch it on.
 * Used by KumoModsExtension; constants live there.
 */
trait KumoIcons
{
	/** Runs once per process: the refresh script fires the hook once per user */
	private static bool $iconsRan = false;

	private function iconsInit(): void {
		$this->registerHook(Minz_HookType::FeedsAfterActualize, $this->refreshIcons(...));
	}

	/** @param array<FreshRSS_Feed> $feeds */
	public function refreshIcons(array $feeds = [], int $nbNewArticles = 0): void {
		if (self::$iconsRan || PHP_SAPI !== 'cli') {
			return;
		}
		self::$iconsRan = true;

		// One run at a time, across processes
		$lock = @fopen(TMP_PATH . '/kumoicons.lock', 'c');
		if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
			return;
		}
		try {
			$this->refreshStaleIcons();
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

	private function refreshStaleIcons(): void {
		require_once LIB_PATH . '/favicons.php';
		$cutoff = time() - self::ICONS_MAX_AGE_DAYS * 86400;

		// Same test as f.php, with an earlier age: no icon yet, icon older than its source, or icon too old.
		// An .ico without a .txt is a custom icon uploaded by a user, which f.php never refreshes either.
		$failures = $this->loadIconFailures();
		$stale = [];
		foreach (glob(FAVICONS_DIR . '*.txt') ?: [] as $txt) {
			$ico = substr($txt, 0, -4) . '.ico';
			$icoMtime = @filemtime($ico) ?: 0;
			if ($icoMtime === 0 && ($failures[basename($txt)] ?? 0) > time() - self::ICONS_NO_ICON_RETRY_SECONDS) {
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
		foreach (array_slice($stale, 0, self::ICONS_MAX_PER_RUN, true) as $txt => $icoMtime) {
			if (microtime(true) - $start > self::ICONS_BUDGET_SECONDS) {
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
		$this->saveIconFailures($failures);
		Minz_Log::notice(sprintf('KumoIcons: %d refreshed, %d failed (old icon kept), %d still to do',
			$refreshed, $failed, count($stale) - $refreshed - $failed), ADMIN_LOG);
	}

	/** @return array<string,int> icon .txt file name => time of the last failed download */
	private function loadIconFailures(): array {
		$data = json_decode((string)@file_get_contents(self::ICONS_FAILURES_FILE), true);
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
	private function saveIconFailures(array $failures): void {
		@file_put_contents(self::ICONS_FAILURES_FILE, json_encode($failures) ?: '{}', LOCK_EX);
	}
}
