<?php

declare(strict_types=1);

/**
 * KumoFavicons: finds a good icon for every feed, and keeps all feed icons fresh in the background.
 *
 * Finding (from the Broad Site Icon Fetcher extension by Bowen, AGPL-3.0, folded in): the feed's own image (RSS channel
 * image, Atom icon/logo, JSON Feed icon), the YouTube channel avatar for YouTube feeds, the website's link icons, Web App
 * Manifest, Open Graph / Twitter Card and JSON-LD images, then /favicon.ico. A found icon is stored as an extension icon
 * of the feed (FreshRSS's custom favicon, owned by this extension), so it replaces FreshRSS's own guess. Icons uploaded by
 * a user are never replaced.
 *
 * Refreshing, after scheduled (command-line) feed refreshes, never during a web request:
 * - icons FreshRSS found itself: from 12 days old, before p/f.php would refresh them while a page waits (15-20 days);
 * - icons found by this extension: searched for again after a number of days (30 by default), so a channel's new avatar
 *   shows up; if the search fails the old icon is kept.
 * Icons found by Broad Site Icon Fetcher are taken over as they are (same file, no download), so that extension can go.
 *
 * A system extension: the settings and the bulk buttons are for administrators; the background work runs for every user.
 */
final class KumoFaviconsExtension extends Minz_Extension {
	/** Younger than the 15 days at which f.php starts refreshing on request */
	private const MAX_AGE_DAYS = 12;
	/** Per run, so a scheduled refresh is not held up for long */
	private const MAX_PER_RUN = 20;
	private const BUDGET_SECONDS = 30.0;
	/** Found icons searched for again per user and run (a search reads the feed and its website, so it is slower) */
	private const FOUND_PER_RUN = 10;
	private const FOUND_BUDGET_SECONDS = 30.0;
	private const FOUND_DAYS_DEFAULT = 30;
	private const FOUND_DAYS_MIN = 7;
	private const FOUND_DAYS_MAX = 365;
	/** A feed with no icon yet whose download failed is tried again after a day, not on every run */
	private const NO_ICON_RETRY_SECONDS = 86400;
	private const FAILURES_FILE = CACHE_PATH . '/kumofavicons.json';
	private const MAX_HTML_BYTES = 2_000_000;
	private const MAX_MANIFEST_BYTES = 512_000;
	/** The extension whose icons are taken over, and the hash both use, so its icon files stay where they are */
	public const BROAD_NAME = 'Broad Site Icon Fetcher';
	private const HASH_PREFIX = 'icon-fetcher|';

	/** The shared icons are refreshed once per process; found icons once per user (the refresh script runs each user) */
	private static bool $ranShared = false;
	/** @var array<string,true> */
	private static array $ranUsers = [];

	#[\Override]
	public function init(): void {
		parent::init();
		require_once LIB_PATH . '/favicons.php';	// FAVICONS_DIR
		$this->registerTranslates();
		$this->registerHook(Minz_HookType::FeedsAfterActualize, $this->refresh(...));
		$this->registerHook(Minz_HookType::CustomFaviconHash, $this->iconHashParams(...));
		$this->registerHook(Minz_HookType::CustomFaviconBtnUrl, $this->iconButtonUrl(...));
		$this->registerHook(Minz_HookType::FeedBeforeInsert, $this->feedBeforeInsert(...));
		if (Minz_Request::controllerName() === 'extension') {
			Minz_View::appendScript($this->getFileUrl('kumo-favicons.js'));
			Minz_View::appendStyle($this->getFileUrl('kumo-favicons.css'));
		}
	}

	//------------------------------------------------------------------------------------------------------------------
	// Settings

	public function findNewFeeds(): bool {
		return $this->getSystemConfigurationBool('find_new') ?? true;
	}

	public function foundDays(): int {
		$days = $this->getSystemConfigurationInt('found_days') ?? self::FOUND_DAYS_DEFAULT;
		return max(self::FOUND_DAYS_MIN, min(self::FOUND_DAYS_MAX, $days));
	}

	/** Feeds of the current user whose icon was found by this extension, or by Broad Site Icon Fetcher and not yet taken over */
	public function countIcons(): array {
		$ours = $broad = 0;
		foreach (FreshRSS_Factory::createFeedDao()->listFeeds() as $feed) {
			$ext = $feed->attributeString('customFaviconExt');
			if ($feed->attributeBoolean('customFavicon') !== true) {
				continue;
			}
			if ($ext === $this->getName()) {
				$ours++;
			} elseif ($ext === self::BROAD_NAME) {
				$broad++;
			}
		}
		return ['ours' => $ours, 'broad' => $broad];
	}

	#[\Override]
	public function handleConfigureAction(): void {
		$this->registerTranslates();
		if (!Minz_Request::isPost()) {
			return;
		}
		$extAction = Minz_Request::paramStringNull('extAction');
		if ($extAction !== null) {
			$this->handleFaviconAction($extAction);
			return;
		}
		switch (Minz_Request::paramString('icon_action')) {
			case 'ajax_list_feeds':
				$this->ajaxListFeeds();
				return;
			case 'ajax_fetch_icon':
				$this->ajaxFetchIcon();
				return;
			case 'take_over':
				$n = $this->takeOver();
				Minz_Request::setGoodNotification(_t('ext.kumofavicons.taken_over', $n));
				return;
			case 'reset_icons':
				$this->resetAllIcons();
				Minz_Request::setGoodNotification(_t('ext.kumofavicons.reset_done'));
				return;
		}
		$this->setSystemConfigurationValue('find_new', Minz_Request::paramBoolean('find_new'));
		$days = max(self::FOUND_DAYS_MIN, min(self::FOUND_DAYS_MAX, Minz_Request::paramInt('found_days') ?: self::FOUND_DAYS_DEFAULT));
		$this->setSystemConfigurationValue('found_days', $days);
		Minz_Request::setGoodNotification(_t('ext.kumofavicons.saved'));
	}

	//------------------------------------------------------------------------------------------------------------------
	// FreshRSS hooks

	/** A stable file name for an icon this extension found: the same as Broad Site Icon Fetcher's, so its files carry over */
	public function iconHashParams(FreshRSS_Feed $feed): ?string {
		if (!$this->owns($feed)) {
			return null;
		}
		return self::HASH_PREFIX . $feed->website() . '|' . $feed->url() . '|' . $feed->proxyParam();
	}

	/** The "Use an extension" button in a feed's icon dialog, for administrators, unless the user uploaded the icon */
	public function iconButtonUrl(FreshRSS_Feed $feed): ?string {
		if (!FreshRSS_Auth::hasAccess('admin') || ($feed->customFavicon() && $feed->customFaviconExt() === null)) {
			return null;
		}
		return _url('extension', 'configure', 'e', urlencode($this->getName()));
	}

	/** A new feed gets the best icon found for it straight away */
	public function feedBeforeInsert(FreshRSS_Feed $feed): FreshRSS_Feed {
		if ($this->findNewFeeds()) {
			$this->setIconForFeed($feed);
		}
		return $feed;
	}

	/** The feed's icon belongs to this extension (or to Broad Site Icon Fetcher, before it is taken over) */
	private function owns(FreshRSS_Feed $feed): bool {
		$ext = $feed->attributeString('customFaviconExt');
		return $ext === $this->getName() || $ext === self::BROAD_NAME;
	}

	//------------------------------------------------------------------------------------------------------------------
	// Background refresh

	/** @param array<FreshRSS_Feed> $feeds */
	public function refresh(array $feeds = [], int $nbNewArticles = 0): void {
		if (PHP_SAPI !== 'cli') {
			return;
		}
		if (!self::$ranShared) {
			self::$ranShared = true;
			$this->locked('kumofavicons', $this->refreshStale(...));
		}
		$user = Minz_User::name() ?? '';
		if ($user !== '' && !isset(self::$ranUsers[$user])) {
			self::$ranUsers[$user] = true;
			$this->locked('kumofavicons-' . $user, function (): void {
				$this->takeOver();
				$this->refreshFound();
			});
		}
	}

	/** Runs $work unless another process is already doing it */
	private function locked(string $name, callable $work): void {
		$lock = @fopen(TMP_PATH . '/' . $name . '.lock', 'c');
		if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
			return;
		}
		try {
			$work();
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

	//------------------------------------------------------------------------------------------------------------------
	// Icons FreshRSS found itself (shared by all users)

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

	/**
	 * Icons found by Broad Site Icon Fetcher become this extension's: only the owner's name changes, the file name (same
	 * hash) and the file stay, so nothing is downloaded and the icons keep showing once that extension is gone.
	 * @return int the number taken over
	 */
	public function takeOver(): int {
		$feedDao = FreshRSS_Factory::createFeedDao();
		$n = 0;
		foreach ($feedDao->listFeeds() as $feed) {
			if ($feed->attributeString('customFaviconExt') !== self::BROAD_NAME || $feed->attributeBoolean('customFavicon') !== true) {
				continue;
			}
			$feed->_attribute('customFaviconExt', $this->getName());
			if ($feedDao->updateFeed($feed->id(), ['attributes' => $feed->attributes()])) {
				$n++;
			}
		}
		if ($n > 0) {
			Minz_Log::notice(sprintf('KumoFavicons: took over %d icons from %s', $n, self::BROAD_NAME));
		}
		return $n;
	}

	/** Found icons older than the set number of days are searched for again; if that fails, the old icon stays */
	private function refreshFound(): void {
		$cutoff = time() - $this->foundDays() * 86400;
		$due = [];
		foreach (FreshRSS_Factory::createFeedDao()->listFeeds() as $feed) {
			if ($feed->attributeString('customFaviconExt') !== $this->getName() || $feed->attributeBoolean('customFavicon') !== true) {
				continue;
			}
			$path = FAVICONS_DIR . $feed->hashFavicon(skipCache: true) . '.ico';
			$mtime = @filemtime($path) ?: 0;
			if ($mtime < $cutoff) {
				$due[] = [$mtime, $feed, $path];
			}
		}
		if ($due === []) {
			return;
		}
		usort($due, static fn(array $a, array $b): int => $a[0] <=> $b[0]);	// oldest first
		$start = microtime(true);
		$refreshed = $kept = 0;
		foreach (array_slice($due, 0, self::FOUND_PER_RUN) as [$mtime, $feed, $path]) {
			if (microtime(true) - $start > self::FOUND_BUDGET_SECONDS) {
				break;
			}
			$icon = $this->discoverIcon($feed, force: true);
			$tmp = $path . '.tmp';
			if ($icon !== null && @file_put_contents($tmp, $icon['contents']) !== false && @rename($tmp, $path)) {
				$refreshed++;
			} else {
				@unlink($tmp);
				if ($mtime !== 0) {
					@touch($path);	// keep the old icon; try again after another cycle
				}
				$kept++;
			}
		}
		Minz_Log::notice(sprintf('KumoFavicons: %s: %d found icons refreshed, %d kept (search failed), %d still to do',
			Minz_User::name() ?? '', $refreshed, $kept, count($due) - $refreshed - $kept), ADMIN_LOG);
	}

	//------------------------------------------------------------------------------------------------------------------
	// Settings page actions: the feed icon dialog, and the bulk buttons (one feed per request, driven by kumo-favicons.js)

	private function ajaxListFeeds(): void {
		$feeds = [];
		foreach (FreshRSS_Factory::createFeedDao()->listFeeds() as $feed) {
			if ($feed->attributeBoolean('customFavicon') === true && !$this->owns($feed)) {
				continue;	// uploaded by the user
			}
			$feeds[] = ['id' => $feed->id(), 'title' => $feed->name(true)];
		}
		header('Content-Type: application/json; charset=UTF-8');
		exit(json_encode($feeds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
	}

	private function ajaxFetchIcon(): void {
		$feed = FreshRSS_Factory::createFeedDao()->searchById(Minz_Request::paramInt('id'));
		if ($feed === null) {
			Minz_Error::error(404);
			return;
		}
		$ok = $this->setIconForFeed($feed, setValues: true, force: Minz_Request::paramBoolean('force'));
		header('Content-Type: application/json; charset=UTF-8');
		exit(json_encode(['ok' => $ok]));
	}

	/** FreshRSS's feed icon dialog: query_icon_info shows a preview, update_icon saves it */
	private function handleFaviconAction(string $action): void {
		$feed = FreshRSS_Factory::createFeedDao()->searchById(Minz_Request::paramInt('id'));
		if ($feed === null) {
			Minz_Error::error(404);
			return;
		}
		if (!in_array($action, ['query_icon_info', 'update_icon'], true)) {
			Minz_Error::error(400);
			return;
		}
		$this->setIconForFeed($feed, setValues: $action === 'update_icon', force: true);
		if ($action === 'query_icon_info') {
			header('Content-Type: application/json; charset=UTF-8');
			exit(json_encode(['extName' => $this->getName(), 'iconUrl' => $feed->favicon()], JSON_UNESCAPED_SLASHES));
		}
		exit('OK');
	}

	/** Forget the icons this extension found (the current user's feeds go back to FreshRSS's own icons) */
	private function resetAllIcons(): void {
		foreach (FreshRSS_Factory::createFeedDao()->listFeeds() as $feed) {
			if (!$this->owns($feed)) {
				continue;
			}
			$values = [];
			try {
				$feed->resetCustomFavicon(values: $values);
			} catch (Throwable $exception) {
				$this->warning('Could not reset the icon of "' . $feed->name(true) . '": ' . $exception->getMessage());
			}
		}
	}

	/**
	 * Find and save one feed's icon. An existing found icon is cleared first and written again under the same name
	 * (FreshRSS deletes the old file when only the attributes change).
	 */
	private function setIconForFeed(FreshRSS_Feed $feed, bool $setValues = false, bool $force = false): bool {
		$values = $setValues ? [] : null;
		$oldAttributes = $feed->attributes();
		if ($feed->attributeBoolean('customFavicon') === true && !$this->owns($feed)) {
			return false;	// uploaded by the user: never replaced
		}
		if ($this->owns($feed) && $feed->attributeString('customFaviconExt') === self::BROAD_NAME) {
			$feed->_attribute('customFaviconExt', $this->getName());
		}
		$owned = $this->owns($feed) && $feed->attributeBoolean('customFavicon') === true;
		if ($owned && !$force && file_exists(FAVICONS_DIR . $feed->hashFavicon(skipCache: true) . '.ico')) {
			return true;
		}
		$icon = $this->discoverIcon($feed, $force);
		if ($icon === null) {
			$feed->_attributes($oldAttributes);
			$this->debug('No usable icon found for "' . $feed->name(true) . '"');
			return false;
		}
		try {
			if ($owned) {
				$feed->resetCustomFavicon(values: $values);
			}
			$feed->setCustomFavicon($icon['contents'], extName: $this->getName(), disallowDelete: false, values: $values, overrideCustomIcon: true);
			$this->debug('Using the ' . $icon['source'] . ' for "' . $feed->name(true) . '"');
			return true;
		} catch (Throwable $exception) {
			$feed->_attributes($oldAttributes);
			$this->warning('Could not save the icon of "' . $feed->name(true) . '": ' . $exception->getMessage());
			return false;
		}
	}

	//------------------------------------------------------------------------------------------------------------------
	// Finding an icon (from Broad Site Icon Fetcher)

	/**
	 * @return array{contents:string,source:string}|null
	 */
	private function discoverIcon(FreshRSS_Feed $feed, bool $force = false): ?array {
		$pageUrl = $this->feedPageUrl($feed);
		if ($pageUrl === null) {
			return null;
		}

		$candidates = [];
		$this->collectChannelImageCandidates($feed, $candidates, $force);
		$response = $this->request($pageUrl, $feed, 'html', '', $force);
		$html = is_string($response['body'] ?? null) ? $response['body'] : '';
		$effectiveUrl = is_string($response['effective_url'] ?? null) ? $response['effective_url'] : $pageUrl;
		$this->collectYoutubeAvatarCandidates($effectiveUrl, $html, $candidates);

		if ($html !== '' && strlen($html) <= self::MAX_HTML_BYTES) {
			$dom = new DOMDocument();
			if (@$dom->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
				$xpath = new DOMXPath($dom);
				$baseUrl = $this->documentBaseUrl($xpath, $effectiveUrl) ?? $effectiveUrl;
				$this->collectLinkCandidates($xpath, $baseUrl, $feed, $candidates, $force);
				$this->collectMetaCandidates($xpath, $baseUrl, $candidates);
				$this->collectJsonLdCandidates($xpath, $baseUrl, $candidates);
			}
		}

		$rootIcon = $this->rootFaviconUrl($effectiveUrl);
		if ($rootIcon !== null) {
			$this->addCandidate($candidates, $rootIcon, 1, 0, 'root favicon');
		}

		$candidates = array_values($candidates);
		usort($candidates, static function (array $left, array $right): int {
			return [$right['score'], $right['size']] <=> [$left['score'], $left['size']];
		});

		foreach ($candidates as $candidate) {
			$iconResponse = $this->request($candidate['url'], $feed, 'ico', $effectiveUrl, $force);
			$contents = $iconResponse['body'] ?? null;
			if (!is_string($contents) || !$this->isImage($contents)) {
				continue;
			}

			return [
				'contents' => $contents,
				'source' => $candidate['source'],
			];
		}

		return null;
	}

	/**
	 * Read feed-provided icons before looking at the website HTML so RSSHub's
	 * RSS channel image, an Atom feed <logo>, or a JSON Feed icon wins over a
	 * generic favicon on the source website.
	 *
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function collectChannelImageCandidates(FreshRSS_Feed $feed, array &$candidates, bool $force = false): void {
		$feedUrl = $this->checkedUrl(trim($feed->url()));
		if ($feedUrl === null) {
			return;
		}

		$response = $this->request($feedUrl, $feed, 'xml', '', $force);
		$body = $response['body'] ?? null;
		if (!is_string($body) || $body === '' || strlen($body) > self::MAX_HTML_BYTES) {
			return;
		}

		$effectiveUrl = is_string($response['effective_url'] ?? null) ? $response['effective_url'] : $feedUrl;
		$this->addCandidate(
			$candidates,
			$this->extractChannelImageUrl($body, $effectiveUrl),
			100,
			0,
			'invalid RSS channel image candidate',
			'feed-provided icon',
		);
	}

	private function extractChannelImageUrl(string $body, string $baseUrl): ?string {
		$json = json_decode(ltrim($body), true);
		if (is_array($json)) {
			$jsonPaths = [
				['channel', 'image', 'url'],
				['channel', 'image', 'href'],
				['channel', 'logo', 'url'],
				['channel', 'logo'],
				['image', 'url'],
				['image'],
				['icon'],
				['favicon'],
				['logo'],
			];

			foreach ($jsonPaths as $path) {
				$value = $json;
				foreach ($path as $key) {
					if (!is_array($value) || !array_key_exists($key, $value)) {
						$value = null;
						break;
					}
					$value = $value[$key];
				}
				if (is_string($value) && ($url = $this->resolveUrl($baseUrl, trim($value))) !== null) {
					return $url;
				}
			}
		}

		$dom = new DOMDocument();
		if (!@$dom->loadXML($body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
			return null;
		}

		$xpath = new DOMXPath($dom);
		$nodes = $xpath->query(
			'//*[local-name()="channel"]/*[local-name()="image"]/*[local-name()="url"]'
			. ' | //*[local-name()="feed"]/*[local-name()="icon"]'
			. ' | //*[local-name()="feed"]/*[local-name()="logo"]'
		);
		if (!($nodes instanceof DOMNodeList)) {
			return null;
		}

		foreach ($nodes as $node) {
			$url = $this->resolveUrl($baseUrl, trim($node->textContent));
			if ($url !== null) {
				return $url;
			}
		}

		return null;
	}

	private function feedPageUrl(FreshRSS_Feed $feed): ?string {
		$website = trim($feed->website());
		$url = $website !== '' ? $website : trim($feed->url());
		$checked = $this->checkedUrl($url);
		if ($checked === null) {
			return null;
		}
		if (preg_match('#^https?://(?:www\.|m\.)?youtube\.com/feeds/videos\.xml#i', $checked) === 1
			&& preg_match('/[?&]channel_id=([A-Za-z0-9_-]+)/', $checked, $match) === 1) {
			// The feeds URL exposes no channel avatar; use the channel page instead.
			return $this->checkedUrl('https://www.youtube.com/channel/' . $match[1]);
		}
		return $checked;
	}

	/**
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function collectLinkCandidates(DOMXPath $xpath, string $baseUrl, FreshRSS_Feed $feed, array &$candidates, bool $force = false): void {
		$links = $xpath->query('//link[@href]');
		if (!($links instanceof DOMNodeList)) {
			return;
		}

		foreach ($links as $link) {
			if (!($link instanceof DOMElement)) {
				continue;
			}

			$relations = preg_split('/\s+/', strtolower(trim($link->getAttribute('rel')))) ?: [];
			$href = trim($link->getAttribute('href'));
			if ($href === '' || in_array('manifest', $relations, true)) {
				if ($href !== '' && in_array('manifest', $relations, true)) {
					$this->collectManifestCandidates($baseUrl, $href, $feed, $candidates, $force);
				}
				continue;
			}

			$score = match (true) {
				in_array('apple-touch-icon-precomposed', $relations, true) => 86,
				in_array('apple-touch-icon', $relations, true) => 84,
				in_array('icon', $relations, true) => 82,
				in_array('shortcut', $relations, true) && in_array('icon', $relations, true) => 80,
				in_array('mask-icon', $relations, true) => 70,
				in_array('fluid-icon', $relations, true) => 68,
				in_array('image_src', $relations, true) => 64,
				default => 0,
			};
			if ($score === 0) {
				continue;
			}

			$this->addCandidate(
				$candidates,
				$this->resolveUrl($baseUrl, $href),
				$score,
				$this->largestSize($link->getAttribute('sizes')),
				'invalid link candidate',
				$link->getAttribute('rel') ?: 'link icon',
			);
		}
	}

	/**
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function collectManifestCandidates(string $baseUrl, string $manifestHref, FreshRSS_Feed $feed, array &$candidates, bool $force = false): void {
		$manifestUrl = $this->resolveUrl($baseUrl, $manifestHref);
		if ($manifestUrl === null) {
			return;
		}

		$response = $this->request($manifestUrl, $feed, 'json', $baseUrl, $force);
		$body = $response['body'] ?? null;
		if (!is_string($body) || $body === '' || strlen($body) > self::MAX_MANIFEST_BYTES) {
			return;
		}

		$manifest = json_decode($body, true);
		if (!is_array($manifest) || !is_array($manifest['icons'] ?? null)) {
			return;
		}

		$manifestBase = is_string($response['effective_url'] ?? null) ? $response['effective_url'] : $manifestUrl;
		foreach ($manifest['icons'] as $icon) {
			if (!is_array($icon) || !is_string($icon['src'] ?? null)) {
				continue;
			}

			$this->addCandidate(
				$candidates,
				$this->resolveUrl($manifestBase, $icon['src']),
				78,
				$this->largestSize(is_string($icon['sizes'] ?? null) ? $icon['sizes'] : ''),
				'invalid manifest candidate',
				'web app manifest',
			);
		}
	}

	/**
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function collectMetaCandidates(DOMXPath $xpath, string $baseUrl, array &$candidates): void {
		$metaElements = $xpath->query('//meta[@content]');
		if (!($metaElements instanceof DOMNodeList)) {
			return;
		}

		foreach ($metaElements as $meta) {
			if (!($meta instanceof DOMElement)) {
				continue;
			}

			$name = strtolower(trim($meta->getAttribute('property') ?: $meta->getAttribute('name')));
			if (!in_array($name, ['og:image', 'og:image:url', 'twitter:image', 'twitter:image:src', 'image'], true)) {
				continue;
			}

			$this->addCandidate(
				$candidates,
				$this->resolveUrl($baseUrl, trim($meta->getAttribute('content'))),
				42,
				0,
				'invalid metadata candidate',
				$name,
			);
		}
	}

	/**
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function collectJsonLdCandidates(DOMXPath $xpath, string $baseUrl, array &$candidates): void {
		$scripts = $xpath->query('//script[@type="application/ld+json"]');
		if (!($scripts instanceof DOMNodeList)) {
			return;
		}

		foreach ($scripts as $script) {
			if (!($script instanceof DOMElement)) {
				continue;
			}
			$decoded = json_decode(trim($script->textContent), true);
			if (is_array($decoded)) {
				$this->walkJsonLd($decoded, $baseUrl, $candidates);
			}
		}
	}

	/**
	 * YouTube channel pages are larger than MAX_HTML_BYTES, so the DOM parser is
	 * skipped. Read the channel avatar (og:image) from the raw HTML instead.
	 *
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function collectYoutubeAvatarCandidates(string $effectiveUrl, string $html, array &$candidates): void {
		if (preg_match('#^https?://(www\.|m\.)?youtube\.com/#i', $effectiveUrl) !== 1) {
			return;
		}

		$match = [];
		$isOgImage = preg_match('/<meta[^>]*property=["\']og:image["\'][^>]*content=["\']([^"\']+)/i', $html, $match) === 1
			|| preg_match('/<meta[^>]*content=["\']([^"\']+)["\'][^>]*property=["\']og:image["\']/i', $html, $match) === 1;
		if (!$isOgImage) {
			return;
		}

		$url = $this->resolveUrl($effectiveUrl, html_entity_decode(trim($match[1]), ENT_QUOTES));
		if ($url === null) {
			return;
		}

		$this->addCandidate(
			$candidates,
			$url,
			95,
			900,
			'invalid YouTube channel avatar',
			'YouTube channel avatar',
		);
	}

	/**
	 * @param mixed $value
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function walkJsonLd(mixed $value, string $baseUrl, array &$candidates, ?string $key = null): void {
		$imageKeys = ['image', 'logo', 'icon', 'thumbnailurl', 'contenturl'];
		$keyName = strtolower($key ?? '');

		if (is_string($value) && in_array($keyName, $imageKeys, true)) {
			$this->addCandidate(
				$candidates,
				$this->resolveUrl($baseUrl, trim($value)),
				30,
				0,
				'invalid JSON-LD candidate',
				'JSON-LD ' . $keyName,
			);
			return;
		}

		if (!is_array($value)) {
			return;
		}

		if (in_array($keyName, ['image', 'logo', 'icon'], true)) {
			foreach (['url', 'contentUrl', '@id'] as $urlKey) {
				if (is_string($value[$urlKey] ?? null)) {
					$this->addCandidate(
						$candidates,
						$this->resolveUrl($baseUrl, trim($value[$urlKey])),
						30,
						0,
						'invalid JSON-LD candidate',
						'JSON-LD ' . $keyName,
					);
				}
			}
		}

		foreach ($value as $childKey => $childValue) {
			$this->walkJsonLd($childValue, $baseUrl, $candidates, is_string($childKey) ? $childKey : null);
		}
	}

	private function documentBaseUrl(DOMXPath $xpath, string $fallback): ?string {
		$baseElements = $xpath->query('//base[@href]');
		if (!($baseElements instanceof DOMNodeList) || $baseElements->length === 0) {
			return $fallback;
		}
		$baseElement = $baseElements->item(0);
		if (!($baseElement instanceof DOMElement)) {
			return $fallback;
		}
		return $this->resolveUrl($fallback, trim($baseElement->getAttribute('href'))) ?? $fallback;
	}

	/**
	 * @param array<string,array{url:string,score:int,size:int,source:string}> $candidates
	 */
	private function addCandidate(
		array &$candidates,
		?string $url,
		int $score,
		int $size,
		string $invalidSource,
		string $source = ''
	): void {
		if ($url === null || $url === '') {
			return;
		}
		$candidates[$url] = [
			'url' => $url,
			'score' => max($score, $candidates[$url]['score'] ?? 0),
			'size' => max($size, $candidates[$url]['size'] ?? 0),
			'source' => ($candidates[$url]['source'] ?? '') !== '' ? $candidates[$url]['source'] : ($source !== '' ? $source : $invalidSource),
		];
	}

	private function resolveUrl(string $baseUrl, string $rawUrl): ?string {
		$rawUrl = trim($rawUrl);
		if ($rawUrl === '' || str_starts_with(strtolower($rawUrl), 'data:') || str_starts_with(strtolower($rawUrl), 'javascript:')) {
			return null;
		}

		if (str_starts_with($rawUrl, '//')) {
			$scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
			$rawUrl = $scheme . ':' . $rawUrl;
		}

		try {
			$iri = \SimplePie\IRI::absolutize($baseUrl, $rawUrl);
			if ($iri === false) {
				return null;
			}
			$absoluteUrl = $iri->get_iri();
			return is_string($absoluteUrl) ? $this->checkedUrl($absoluteUrl) : null;
		} catch (Throwable) {
			return null;
		}
	}

	private function checkedUrl(string $url): ?string {
		if (!preg_match('#^https?://#i', trim($url))) {
			return null;
		}

		try {
			$checked = FreshRSS_http_Util::checkUrl(trim($url), fixScheme: false);
			return is_string($checked) && $checked !== '' ? $checked : null;
		} catch (Throwable) {
			return null;
		}
	}

	private function rootFaviconUrl(string $url): ?string {
		$parts = parse_url($url);
		if (!is_array($parts) || !is_string($parts['scheme'] ?? null) || !is_string($parts['host'] ?? null)) {
			return null;
		}

		$port = isset($parts['port']) ? ':' . $parts['port'] : '';
		return $this->checkedUrl($parts['scheme'] . '://' . $parts['host'] . $port . '/favicon.ico');
	}

	private function largestSize(string $sizes): int {
		$largest = 0;
		foreach (preg_split('/\s+/', strtolower(trim($sizes))) ?: [] as $size) {
			if (preg_match('/^(\d+)x(\d+)$/', $size, $matches) === 1) {
				$largest = max($largest, (int) $matches[1], (int) $matches[2]);
			}
		}
		return $largest;
	}

	/**
	 * @return array<string,mixed>
	 */
	private function request(string $url, FreshRSS_Feed $feed, string $type, string $referer = '', bool $noCache = false): array {
		$options = $feed->attributeArray('curl_params');
		$options = is_array($options) ? FreshRSS_http_Util::sanitizeCurlParams($options) : [];
		if ($referer !== '') {
			$options[CURLOPT_REFERER] = $referer;
		}

		$cachePath = $noCache ? null : CACHE_PATH . '/' . sha1($url) . '.' . $type;
		try {
			return FreshRSS_http_Util::httpGet($url, cachePath: $cachePath, type: $type, curl_options: $options);
		} catch (Throwable $exception) {
			$this->debug('Request failed for ' . $url . ': ' . $exception->getMessage());
			return ['body' => '', 'fail' => true, 'effective_url' => $url];
		}
	}

	private function isImage(string $contents): bool {
		return isImgMime($contents);
	}

	private function warning(string $message): void {
		try {
			Minz_Log::warning('KumoFavicons: ' . $message);
		} catch (Throwable) {
			// logging must never stop a feed being added
		}
	}

	private function debug(string $message): void {
		try {
			Minz_Log::debug('KumoFavicons: ' . $message);
		} catch (Throwable) {
		}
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
