<?php

declare(strict_types=1);

/**
 * KumoReader: reading tweaks, each switched on separately on the settings page (all off by default).
 *
 * - Drop YouTube Shorts when feeds refresh (entry_before_insert): a /shorts/ link is a Short; for a /watch link,
 *   it is a Short only if https://www.youtube.com/shorts/<id> answers 200 AND the video is at most 180 s long
 *   (YouTube's Shorts limit). /shorts/ also answers 200 for private/removed videos, so the length is required.
 *   Answers are cached per user (data/users/<user>/extensions/KumoReader/shorts-cache.json).
 * - Video chapters and pausing (entry_before_display, after the "YouTube Video Feed" extension built the player):
 *   enables the iframe JS API on the player, and lists the video's chapters under it, parsed from the description.
 * - Published-date column and even star/read columns in the article list (static CSS and JS).
 * - KumoVision extras (js_vars + static JS): the FreshRSS version at the foot of the sidebar, and a tooltip on the toolbar's
 *   mark-all-as-read button (the theme draws it as an icon, so its words no longer show).
 */
final class KumoReaderExtension extends Minz_Extension {
	/** Switches on the settings page */
	public const TWEAKS = ['shorts', 'chapters', 'pause', 'dates', 'columns', 'vision'];

	private const CACHE_FILE = 'shorts-cache.json';
	private const CACHE_MAX = 5000;
	private const ID_RE = '[A-Za-z0-9_-]{11}';
	/** Shorts can be up to 3 minutes long (YouTube, since 2024-10-15) */
	private const SHORT_MAX_SECONDS = 180;

	/** @var array<string,array{0:bool,1:int}>|null video id => [isShort, checked at] */
	private ?array $shortsCache = null;

	/** Registers only the tweaks that are switched on */
	#[\Override]
	public function init(): void {
		parent::init();
		$this->registerTranslates();
		$chapters = $this->isOn('chapters');
		$pause = $this->isOn('pause');
		if ($this->isOn('shorts')) {
			$this->registerHook(Minz_HookType::EntryBeforeInsert, $this->dropShorts(...), -100);
		}
		if ($chapters || $pause) {
			$this->registerHook(Minz_HookType::EntryBeforeDisplay, $this->decorateYouTube(...), 100);
		}
		if ($chapters) {
			Minz_View::appendStyle($this->getFileUrl('kumo-chapters.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-chapters.js'));
		}
		if ($pause) {
			Minz_View::appendScript($this->getFileUrl('kumo-pause.js'));
		}
		if ($this->isOn('dates')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-dates.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-dates.js'));
		}
		if ($this->isOn('columns')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-columns.css'));
		}
		if ($this->isOn('vision')) {
			$this->registerHook(Minz_HookType::JsVars, $this->visionVars(...));
			Minz_View::appendScript($this->getFileUrl('kumo-vision.js'));
		}
	}

	/** Whether a tweak is switched on; also used by configure.phtml */
	public function isOn(string $tweak): bool {
		return $this->getUserConfigurationBool($tweak) ?? false;
	}

	#[\Override]
	public function handleConfigureAction(): void {
		$this->registerTranslates();
		if (!Minz_Request::isPost()) {
			return;
		}
		foreach (self::TWEAKS as $tweak) {
			$this->setUserConfigurationValue($tweak, Minz_Request::paramBoolean($tweak));
		}
		Minz_Request::setGoodNotification(_t('ext.kumoreader.saved'));
	}

	/**
	 * What kumo-vision.js needs: the version for the sidebar and FreshRSS's own words for "Mark all as read"
	 * @param array<string,mixed> $vars
	 * @return array<string,mixed>
	 */
	public function visionVars(array $vars = []): array {
		$vars['kumoreader'] = [
			'version' => FRESHRSS_VERSION,
			'markAllRead' => _t('index.menu.mark_all_read'),
		];
		return $vars;
	}

	//------------------------------------------------------------------------------------------------------------------
	// Shorts

	public function dropShorts(FreshRSS_Entry $entry): ?FreshRSS_Entry {
		$link = htmlspecialchars_decode($entry->link(), ENT_QUOTES);
		if (preg_match('#^https?://(?:www\.|m\.)?youtube\.com/shorts/(' . self::ID_RE . ')#', $link, $m) === 1) {
			Minz_Log::notice('KumoReader: dropped Short ' . $m[1] . ' (shorts link): ' . $entry->title());
			return null;
		}
		if (preg_match('#^https?://(?:www\.|m\.)?youtube\.com/watch\?(?:.*&)?v=(' . self::ID_RE . ')#', $link, $m) !== 1) {
			return $entry;
		}
		if ($this->isShort($m[1]) === true) {
			Minz_Log::notice('KumoReader: dropped Short ' . $m[1] . ' (shorts URL answers 200, <= 180 s): ' . $entry->title());
			return null;
		}
		return $entry;
	}

	/** true = Short, false = normal video, null = YouTube gave no clear answer (the entry is kept) */
	public function isShort(string $id): ?bool {
		$cache = $this->loadCache();
		if (isset($cache[$id])) {
			return $cache[$id][0];
		}
		$result = self::probeShort($id);
		if ($result !== null) {
			$this->shortsCache[$id] = [$result, time()];
			$this->saveCache();
		}
		return $result;
	}

	/**
	 * YouTube's own test: /shorts/<id> redirects (303) to /watch for a normal video and serves the Shorts player (200)
	 * for a Short - but also for private/removed videos, so a 200 is confirmed with the length (<= 180 s).
	 * The SOCS cookie skips the EU/UK consent redirect.
	 */
	public static function probeShort(string $id): ?bool {
		$ch = curl_init('https://www.youtube.com/shorts/' . $id);
		if ($ch === false) {
			return null;
		}
		$options = [];
		if (class_exists('FreshRSS_Context', false) && FreshRSS_Context::hasSystemConf()) {
			$options = FreshRSS_Context::systemConf()->curl_options;	// keeps any proxy settings
		}
		curl_setopt_array($ch, $options);
		curl_setopt_array($ch, [
			CURLOPT_NOBODY => true,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => 8,
			CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0',
			CURLOPT_COOKIE => 'SOCS=CAI',
		]);
		curl_exec($ch);
		$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$location = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
		if ($code === 200) {
			$seconds = self::videoSeconds($id, $options);
			if ($seconds === null) {
				return null;	// private, removed, upcoming or blocked: no length, so no decision (the entry is kept)
			}
			return $seconds <= self::SHORT_MAX_SECONDS;
		}
		if ($code >= 300 && $code < 400 && str_contains($location, '/watch')) {
			return false;
		}
		return null;	// 404 (private/removed), 429, consent page...: decide on a later refresh
	}

	/**
	 * Video length in seconds from the watch page ("lengthSeconds"), or null when YouTube gives none.
	 * @param array<int,mixed> $options
	 */
	public static function videoSeconds(string $id, array $options = []): ?int {
		$ch = curl_init('https://www.youtube.com/watch?v=' . $id);
		if ($ch === false) {
			return null;
		}
		curl_setopt_array($ch, $options);
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => 12,
			CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0',
			CURLOPT_COOKIE => 'SOCS=CAI',
		]);
		$html = curl_exec($ch);
		if (!is_string($html) || preg_match('/"lengthSeconds":"(\d+)"/', $html, $m) !== 1) {
			return null;
		}
		$seconds = (int)$m[1];
		return $seconds > 0 ? $seconds : null;
	}

	/** @return array<string,array{0:bool,1:int}> */
	private function loadCache(): array {
		if ($this->shortsCache === null) {
			$json = $this->getFile(self::CACHE_FILE);
			$data = $json === null ? null : json_decode($json, true);
			$this->shortsCache = is_array($data) ? $data : [];
		}
		return $this->shortsCache;
	}

	private function saveCache(): void {
		if ($this->shortsCache === null) {
			return;
		}
		if (count($this->shortsCache) > self::CACHE_MAX) {
			uasort($this->shortsCache, static fn(array $a, array $b): int => $b[1] <=> $a[1]);
			$this->shortsCache = array_slice($this->shortsCache, 0, self::CACHE_MAX, true);
		}
		$this->saveFile(self::CACHE_FILE, json_encode($this->shortsCache, JSON_UNESCAPED_SLASHES) ?: '{}');
	}

	//------------------------------------------------------------------------------------------------------------------
	// YouTube player: JS API + chapters

	public function decorateYouTube(FreshRSS_Entry $entry): FreshRSS_Entry {
		$content = $entry->content();
		if (stripos($content, 'youtube-plugin-video') === false || str_contains($content, 'kumo-chapters')) {
			return $entry;
		}

		// enablejsapi lets kumo-pause.js pause the player and kumo-chapters.js seek to a chapter via postMessage
		$content = preg_replace_callback(
			'#(src=")(https://www\.youtube(?:-nocookie)?\.com/embed/[^"]+)(")#',
			static fn(array $m): string => str_contains($m[2], 'enablejsapi')
				? $m[0]
				: $m[1] . $m[2] . (str_contains($m[2], '?') ? '&amp;' : '?') . 'enablejsapi=1' . $m[3],
			$content) ?? $content;

		$description = '';
		foreach ($entry->enclosures() as $enclosure) {
			if (!empty($enclosure['description'])) {
				$description = (string)$enclosure['description'];
				break;
			}
		}
		// FreshRSS stores the description HTML-escaped (&quot; &amp;): decode it, chaptersHtml() escapes the titles again
		$chapters = $this->isOn('chapters')
			? self::parseChapters(html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8'))
			: [];
		if (count($chapters) > 0 && preg_match('#youtube(?:-nocookie)?\.com/embed/(' . self::ID_RE . ')#', $content, $m) === 1) {
			$content = self::insertAfterPlayer($content, self::chaptersHtml($m[1], $chapters));
		}

		$entry->_content($content);
		return $entry;
	}

	/**
	 * Lines that start with a timestamp ("0:00 Intro", "(12:34) - Topic", "1:02:03 | Topic"), or, when there are none,
	 * lines that end with one ("Topic - 4:56"). Needs at least two timestamps in ascending order, like YouTube's own
	 * chapter detection.
	 * @return list<array{0:int,1:string,2:string}> [seconds, label, title]
	 */
	public static function parseChapters(string $description): array {
		$ts = '(\d{1,2}:)?(\d{1,2}):(\d{2})';
		$forms = [
			['/^[\[(]?' . $ts . '[\])]?(?:\s+|\s*[-–—:|.]\s*|$)(.*)$/u', 1, 4],
			['/^(.+?)\s*[-–—:|]?\s*[\[(]?' . $ts . '[\])]?$/u', 2, 1],
		];
		$lines = preg_split('/\R/u', $description) ?: [];
		foreach ($forms as [$re, $tsAt, $titleAt]) {
			$chapters = [];
			foreach ($lines as $line) {
				if (preg_match($re, trim($line), $m) !== 1) {
					continue;
				}
				[$h, $mi, $s] = [(int)rtrim($m[$tsAt], ':'), (int)$m[$tsAt + 1], (int)$m[$tsAt + 2]];
				if ($s > 59 || ($h > 0 && $mi > 59)) {
					continue;
				}
				$label = $h > 0 ? sprintf('%d:%02d:%02d', $h, $mi, $s) : sprintf('%d:%02d', $mi, $s);
				$chapters[] = [$h * 3600 + $mi * 60 + $s, $label, trim($m[$titleAt], " \t-–—:|")];
			}
			if (count($chapters) >= 2 && self::ascending($chapters)) {
				return $chapters;
			}
		}
		return [];
	}

	/** @param list<array{0:int,1:string,2:string}> $chapters */
	private static function ascending(array $chapters): bool {
		for ($i = 1; $i < count($chapters); $i++) {
			if ($chapters[$i][0] <= $chapters[$i - 1][0]) {
				return false;	// not a chapter list (e.g. times quoted in the text)
			}
		}
		return true;
	}

	/** @param list<array{0:int,1:string,2:string}> $chapters */
	private static function chaptersHtml(string $id, array $chapters): string {
		$html = '<div class="kumo-chapters"><p class="kumo-chapters-title">Chapters</p><ol>';
		foreach ($chapters as [$seconds, $label, $title]) {
			$html .= '<li><a class="kumo-seek" href="https://www.youtube.com/watch?v=' . $id . '&amp;t=' . $seconds . 's"'
				. ' data-kumo-seek="' . $seconds . '" target="_blank" rel="noreferrer">' . $label . '</a> '
				. '<span>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span></li>';
		}
		return $html . '</ol></div>';
	}

	private static function insertAfterPlayer(string $content, string $html): string {
		$end = stripos($content, '</iframe>');
		if ($end === false) {
			return $content . $html;
		}
		$end += strlen('</iframe>');
		return substr($content, 0, $end) . $html . substr($content, $end);
	}
}
