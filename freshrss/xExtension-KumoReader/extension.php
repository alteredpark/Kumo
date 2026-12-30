<?php

declare(strict_types=1);

/**
 * KumoReader: reading tweaks, each switched on separately on the settings page (all off by default).
 *
 * - Video player (entry_before_display, lib/KumoReaderVideo.php, from the "YouTube Video Feed" extension, GPL-3.0):
 *   a YouTube or PeerTube article shows the video's player, optionally only once its thumbnail is clicked.
 * - YouTube links (check_url_before_add): a channel, @handle, video or playlist address added as a feed becomes the
 *   channel's or playlist's feed.
 * - Drop YouTube Shorts when feeds refresh (entry_before_insert): a /shorts/ link is a Short; for a /watch link,
 *   it is a Short only if https://www.youtube.com/shorts/<id> answers 200 AND the video is at most 180 s long
 *   (YouTube's Shorts limit). /shorts/ also answers 200 for private/removed videos, so the length is required.
 *   Answers are cached per user (data/users/<user>/extensions/KumoReader/shorts-cache.json).
 * - Video chapters and pausing (entry_before_display, after the video player is built):
 *   enables the iframe JS API on the player, and lists the video's chapters under it, parsed from the description.
 * - Published-date column (date and time in a chosen format) and even star/read columns in the article list (static CSS and JS).
 * - Three-way state buttons: the toolbar's read/unread and favourite/non-favourite pairs become one button each, and the
 *   view buttons one button that steps through the views (static JS).
 * - No emojis in feed names and article titles (static JS; only the shown text changes).
 * - Clickable links (entry_before_display): web addresses written as plain text in an article become links.
 * - Mark above as read (static JS): a button at the foot of an open article marks it and every article above it as read.
 * - Reading time (static JS): minutes to read, in a column before the date (empty for videos).
 * - Wrap long titles (static CSS): an article's whole title shows, on more lines if needed.
 * - Fold button (static JS): beside the sort button, folds every article to its title line or opens them all.
 * - Feed IDs (static JS): a Show IDs button on Subscription management.
 * - KumoVision extras (js_vars + static JS): the FreshRSS version at the foot of the sidebar, and a tooltip on the toolbar's
 *   mark-all-as-read button (the theme draws it as an icon, so its words no longer show).
 */
final class KumoReaderExtension extends Minz_Extension {
	/** Switches on the settings page */
	public const TWEAKS = ['video', 'shorts', 'chapters', 'pause', 'links', 'markprev', 'dates', 'columns', 'toggles', 'collapse',
		'readtime', 'titlewrap', 'emoji', 'ytlinks', 'feedids', 'vision'];
	/** Reading time: words a minute */
	public const WPM_DEFAULT = 230;
	private const WPM_MIN = 50;
	private const WPM_MAX = 1000;

	/** Published-date column formats (the same keys in kumo-format.js); '' leaves the part out */
	public const DATE_FORMATS = ['DDMMYY', 'DD/MM/YY', 'DD/MM/YYYY', 'DD-MM-YYYY', 'DD.MM.YYYY', 'YYYY-MM-DD', 'MM/DD/YY',
		'MM/DD/YYYY', 'D MMM', 'D MMM YYYY', 'DDD D MMM', 'MMM D, YYYY', 'relative', ''];
	public const TIME_FORMATS = ['HH:mm', 'HH:mm:ss', 'h:mm a', ''];
	public const DATE_ORDERS = ['time', 'date'];
	/** Separators between time and date; 'custom' uses date_sep_custom */
	public const DATE_SEPARATORS = [' ', ' | ', '|', '-', '  -  ', 'custom'];
	private const SEP_MAX = 10;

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
		if ($this->isOn('video')) {
			require_once __DIR__ . '/lib/KumoReaderVideo.php';
			// Before the hooks of the default priority (e.g. an image proxy then also proxies the thumbnail)
			$this->registerHook(Minz_HookType::EntryBeforeDisplay, (new KumoReaderVideo($this))->embed(...), -10);
			Minz_View::appendStyle($this->getFileUrl('kumo-video.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-video.js'));
		}
		if ($this->isOn('ytlinks')) {
			$this->registerHook(Minz_HookType::CheckUrlBeforeAdd, $this->youtubeFeedUrl(...));
		}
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
		// The settings page's date options (it opens in a panel loaded into the page, so its own scripts would not run)
		Minz_View::appendScript($this->getFileUrl('kumo-format.js'));
		Minz_View::appendScript($this->getFileUrl('kumo-settings.js'));
		Minz_View::appendStyle($this->getFileUrl('kumo-settings.css'));
		if ($this->isOn('dates')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-dates.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-dates.js'));
		}
		if ($this->isOn('columns')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-columns.css'));
		}
		if ($this->isOn('toggles')) {
			Minz_View::appendScript($this->getFileUrl('kumo-toggles.js'));
		}
		if ($this->isOn('emoji')) {
			Minz_View::appendScript($this->getFileUrl('kumo-emoji.js'));
		}
		if ($this->isOn('links')) {
			$this->registerHook(Minz_HookType::EntryBeforeDisplay, $this->linkify(...), 50);
		}
		if ($this->isOn('markprev')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-markprev.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-markprev.js'));
		}
		if ($this->isOn('readtime')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-readtime.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-readtime.js'));
		}
		if ($this->isOn('titlewrap')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-titlewrap.css'));
		}
		if ($this->isOn('collapse')) {
			Minz_View::appendStyle($this->getFileUrl('kumo-collapse.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-collapse.js'));
		}
		if ($this->isOn('feedids') && Minz_Request::controllerName() === 'subscription' && Minz_Request::actionName() === 'index') {
			Minz_View::appendStyle($this->getFileUrl('kumo-feedids.css'));
			Minz_View::appendScript($this->getFileUrl('kumo-feedids.js'));
		}
		if ($this->isOn('vision')) {
			Minz_View::appendScript($this->getFileUrl('kumo-vision.js'));
		}
		if (array_filter(['dates', 'toggles', 'collapse', 'feedids', 'vision', 'markprev', 'readtime'], $this->isOn(...)) !== []) {
			$this->registerHook(Minz_HookType::JsVars, $this->jsVars(...));
		}
	}

	public function wordsPerMinute(): int {
		return max(self::WPM_MIN, min(self::WPM_MAX, $this->getUserConfigurationInt('wpm') ?? self::WPM_DEFAULT));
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
		// An article's answer to "Allow YouTube to see the address of FreshRSS?" (kumo-video.js)
		$answer = Minz_Request::paramString('yt_referrer_answer');
		if ($answer === 'yes' || $answer === 'no') {
			require_once __DIR__ . '/lib/KumoReaderVideo.php';
			KumoReaderVideo::answerReferrer($answer === 'yes');
		}
		foreach (self::TWEAKS as $tweak) {
			$this->setUserConfigurationValue($tweak, Minz_Request::paramBoolean($tweak));
		}
		$pick = static fn(string $value, array $allowed): string => in_array($value, $allowed, true) ? $value : $allowed[0];
		$this->setUserConfigurationValue('date_format', $pick(Minz_Request::paramString('date_format', true), self::DATE_FORMATS));
		$this->setUserConfigurationValue('time_format', $pick(Minz_Request::paramString('time_format', true), self::TIME_FORMATS));
		$this->setUserConfigurationValue('date_order', $pick(Minz_Request::paramString('date_order'), self::DATE_ORDERS));
		$this->setUserConfigurationValue('date_sep', $pick(Minz_Request::paramString('date_sep', true, false), self::DATE_SEPARATORS));
		$custom = mb_substr(str_replace(["\r", "\n", "\t"], ' ', Minz_Request::paramString('date_sep_custom', true, false)), 0, self::SEP_MAX);
		$this->setUserConfigurationValue('date_sep_custom', $custom);
		$this->setUserConfigurationValue('wpm', max(self::WPM_MIN, min(self::WPM_MAX, Minz_Request::paramInt('wpm') ?: self::WPM_DEFAULT)));
		if (Minz_Request::paramString('yt_width') !== '') {
			require_once __DIR__ . '/lib/KumoReaderVideo.php';
			KumoReaderVideo::saveSettings();
		}
		Minz_Request::setGoodNotification(_t('ext.kumoreader.saved'));
	}

	/**
	 * The published-date column's settings, with the defaults ("13:28 221126": time, a space, then DDMMYY)
	 * @return array{date:string,time:string,order:string,sep:string,sepCustom:string}
	 */
	public function dateSettings(): array {
		$get = function (string $key, array $allowed): string {
			$value = $this->getUserConfigurationString($key);
			return $value !== null && in_array($value, $allowed, true) ? $value : $allowed[0];
		};
		return [
			'date' => $get('date_format', self::DATE_FORMATS),
			'time' => $get('time_format', self::TIME_FORMATS),
			'order' => $get('date_order', self::DATE_ORDERS),
			'sep' => $get('date_sep', self::DATE_SEPARATORS),
			'sepCustom' => $this->getUserConfigurationString('date_sep_custom') ?? '',
		];
	}

	/**
	 * What the scripts need: the date format, the words for the three-way buttons, and for kumo-vision.js the version for
	 * the sidebar and FreshRSS's own words for "Mark all as read"
	 * @param array<string,mixed> $vars
	 * @return array<string,mixed>
	 */
	public function jsVars(array $vars = []): array {
		$dates = $this->dateSettings();
		$vars['kumoreader'] = [
			'version' => FRESHRSS_VERSION,
			'markAllRead' => _t('index.menu.mark_all_read'),
			'dates' => [
				'date' => $dates['date'],
				'time' => $dates['time'],
				'order' => $dates['order'],
				'sep' => $dates['sep'] === 'custom' ? $dates['sepCustom'] : $dates['sep'],
			],
			'toggles' => [
				'unread' => _t('ext.kumoreader.showing_unread'),
				'read' => _t('ext.kumoreader.showing_read'),
				'readBoth' => _t('ext.kumoreader.showing_read_both'),
				'fav' => _t('ext.kumoreader.showing_fav'),
				'nonfav' => _t('ext.kumoreader.showing_nonfav'),
				'favBoth' => _t('ext.kumoreader.showing_fav_both'),
				'unreadShort' => _t('ext.kumoreader.short_unread'),
				'readShort' => _t('ext.kumoreader.short_read'),
				'readBothShort' => _t('ext.kumoreader.short_read_both'),
				'favShort' => _t('ext.kumoreader.short_fav'),
				'nonfavShort' => _t('ext.kumoreader.short_nonfav'),
				'favBothShort' => _t('ext.kumoreader.short_fav_both'),
				'click' => _t('ext.kumoreader.click_for'),
				'noSidebar' => _t('ext.kumoreader.no_sidebar'),
				'readBothIcon' => htmlspecialchars_decode($this->getFileUrl('read-both.svg'), ENT_QUOTES),
				'favBothIcon' => htmlspecialchars_decode($this->getFileUrl('starred-both.svg'), ENT_QUOTES),
			],
			'collapse' => [
				'title' => _t('ext.kumoreader.fold_title'),
				'iconIn' => htmlspecialchars_decode($this->getFileUrl('fold-in.svg'), ENT_QUOTES),
				'iconOut' => htmlspecialchars_decode($this->getFileUrl('fold-out.svg'), ENT_QUOTES),
			],
			'feedids' => [
				'show' => _t('ext.kumoreader.ids_show'),
				'hide' => _t('ext.kumoreader.ids_hide'),
			],
			'markprev' => [
				'button' => _t('ext.kumoreader.markprev_button'),
				'done' => _t('ext.kumoreader.markprev_done'),
				'none' => _t('ext.kumoreader.markprev_none'),
			],
			'readtime' => [
				'wpm' => $this->wordsPerMinute(),
				'unit' => _t('ext.kumoreader.minutes_short'),
				'title' => _t('ext.kumoreader.readtime_title'),
			],
		];
		return $vars;
	}

	//------------------------------------------------------------------------------------------------------------------
	// YouTube links

	private const YT_HOST = '(?:www\.|m\.|music\.)?youtube\.com';

	/**
	 * check_url_before_add: a YouTube address becomes the feed it stands for. Channel, user and playlist addresses are
	 * rewritten directly; @handle, /c/ and custom channel addresses, videos (watch, youtu.be, Shorts, live) are looked up
	 * on YouTube for their channel. Anything else, or a failed lookup, is left as it was.
	 */
	public function youtubeFeedUrl(string $url): string {
		$plain = trim(htmlspecialchars_decode($url, ENT_QUOTES));
		if (preg_match('#^(?:https?://)?' . self::YT_HOST . '/feeds/videos\.xml#i', $plain) === 1) {
			return $url;
		}
		$feed = 'https://www.youtube.com/feeds/videos.xml?';
		if (preg_match('#^(?:https?://)?' . self::YT_HOST . '/channel/(UC[0-9A-Za-z_-]{22})#i', $plain, $m) === 1) {
			return $feed . 'channel_id=' . $m[1];
		}
		if (preg_match('#^(?:https?://)?' . self::YT_HOST . '/user/([0-9A-Za-z_.-]{1,100})#i', $plain, $m) === 1) {
			return $feed . 'user=' . $m[1];
		}
		if (preg_match('#^(?:https?://)?' . self::YT_HOST . '/(?:playlist|watch)\?(?:[^\#]*&)?list=([0-9A-Za-z_-]{10,})#i', $plain, $m) === 1
			&& !str_starts_with($m[1], 'RD')) {	// RD…: a generated mix, which has no feed
			return $feed . 'playlist_id=' . $m[1];
		}
		$page = null;
		if (preg_match('#^(?:https?://)?' . self::YT_HOST . '/(@[^/?\#]{1,100}|c/[^/?\#]{1,100})#i', $plain, $m) === 1) {
			$page = 'https://www.youtube.com/' . $m[1];
		} elseif (preg_match('#^(?:https?://)?(?:' . self::YT_HOST . '/(?:watch\?(?:[^\#]*&)?v=|shorts/|live/)|youtu\.be/)(' . self::ID_RE . ')#i', $plain, $m) === 1) {
			$page = 'https://www.youtube.com/watch?v=' . $m[1];
		} elseif (preg_match('#^(?:https?://)?' . self::YT_HOST . '/([A-Za-z0-9_-]{3,100})/?(?:[?\#]|$)#i', $plain, $m) === 1
			&& !in_array(strtolower($m[1]), ['feed', 'results', 'watch', 'playlist', 'shorts', 'live', 'channel', 'user', 'c', 'account', 'premium', 'gaming', 'music'], true)) {
			$page = 'https://www.youtube.com/' . $m[1];	// an old custom channel address
		}
		if ($page === null) {
			return $url;
		}
		$id = self::youtubeChannelId($page);
		if ($id === null) {
			Minz_Log::warning('KumoReader: no YouTube channel found for ' . $page);
			return $url;
		}
		return $feed . 'channel_id=' . $id;
	}

	/** The channel id (UC…) of a YouTube channel or video page */
	public static function youtubeChannelId(string $page): ?string {
		$r = FreshRSS_http_Util::httpGet($page, null, 'html', [], [
			// YouTube's cookie-consent page would be served instead of the channel in some countries
			CURLOPT_COOKIE => 'SOCS=CAI; CONSENT=YES+1',
			CURLOPT_HTTPHEADER => ['Accept-Language: en'],
		]);
		if ((int)$r['status'] !== 200 || $r['body'] === '') {
			return null;
		}
		$html = $r['body'];
		$isVideo = str_contains($page, '/watch?v=');
		$patterns = $isVideo
			? ['#<meta itemprop="channelId" content="(UC[0-9A-Za-z_-]{22})"#', '#"videoDetails":\{[^}]*?"channelId":"(UC[0-9A-Za-z_-]{22})"#', '#"channelId":"(UC[0-9A-Za-z_-]{22})"#']
			: ['#<link rel="canonical" href="https://www\.youtube\.com/channel/(UC[0-9A-Za-z_-]{22})"#', '#<meta itemprop="identifier" content="(UC[0-9A-Za-z_-]{22})"#',
				'#"externalId":"(UC[0-9A-Za-z_-]{22})"#', '#feeds/videos\.xml\?channel_id=(UC[0-9A-Za-z_-]{22})#'];
		foreach ($patterns as $re) {
			if (preg_match($re, $html, $m) === 1) {
				return $m[1];
			}
		}
		return null;
	}

	//------------------------------------------------------------------------------------------------------------------
	// Clickable links

	/** Tags whose text is left alone: links already, code and anything that is not shown as text */
	private const LINKIFY_SKIP = ['a', 'button', 'code', 'pre', 'script', 'style', 'textarea', 'select', 'option', 'svg', 'math'];

	/**
	 * Web addresses written as plain text (https://..., http://..., www....) become links that open in a new tab.
	 * Only the text between tags changes, so the article's own markup (players, pictures, links) is kept as it is.
	 */
	public function linkify(FreshRSS_Entry $entry): FreshRSS_Entry {
		$content = $entry->content();
		if (stripos($content, 'http') === false && stripos($content, 'www.') === false) {
			return $entry;
		}
		$parts = preg_split('/(<!--.*?-->|<[^>]*>)/s', $content, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$content];
		$skip = 0;
		$changed = false;
		foreach ($parts as $i => $part) {
			if ($part === '') {
				continue;
			}
			if ($part[0] === '<') {
				if (preg_match('#^<(/?)([a-z][a-z0-9]*)\b[^>]*?(/?)>$#i', $part, $m) === 1 && in_array(strtolower($m[2]), self::LINKIFY_SKIP, true)) {
					if ($m[1] === '/') {
						$skip = max(0, $skip - 1);
					} elseif ($m[3] !== '/') {
						$skip++;
					}
				}
				continue;
			}
			if ($skip > 0) {
				continue;
			}
			$linked = self::linkifyText($part);
			if ($linked !== $part) {
				$parts[$i] = $linked;
				$changed = true;
			}
		}
		if ($changed) {
			$entry->_content(implode('', $parts));
		}
		return $entry;
	}

	/** One stretch of HTML text (entities such as &amp; as they are) */
	public static function linkifyText(string $text): string {
		return preg_replace_callback(
			'#(?<![\w@/.:=-])((?:https?://|www\.)[^\s<>"\']+)#iu',
			static function (array $m): string {
				$url = $m[1];
				// An entity for < > " ends the address, as the characters themselves would
				$cut = preg_split('/&(?:lt|gt|quot|#0*3[49]|#0*60|#0*62);/i', $url, 2);
				$url = $cut !== false ? $cut[0] : $url;
				// Sentence punctuation after an address is not part of it; a closing bracket only when it opens none
				while ($url !== '') {
					$last = substr($url, -1);
					if (str_contains('.,;:!?\'*', $last)) {
						$url = substr($url, 0, -1);
					} elseif ($last === ')' && substr_count($url, '(') < substr_count($url, ')')) {
						$url = substr($url, 0, -1);
					} elseif ($last === ']' && substr_count($url, '[') < substr_count($url, ']')) {
						$url = substr($url, 0, -1);
					} elseif (preg_match('/&[a-z0-9#]*$/i', $url) === 1 && !str_ends_with($url, ';')) {
						$url = (string)preg_replace('/&[a-z0-9#]*$/i', '', $url);	// a half entity
					} else {
						break;
					}
				}
				$host = (string)preg_replace('#^(?:https?://)?([^/?\#:]*).*$#is', '$1', $url);
				if (!str_contains($host, '.') || preg_match('/[a-z]{2,}$/i', $host) !== 1) {
					return $m[0];	// not a web address (no domain ending)
				}
				$href = preg_match('#^https?://#i', $url) === 1 ? $url : 'https://' . $url;
				return '<a href="' . $href . '" target="_blank" rel="noopener noreferrer">' . $url . '</a>' . substr($m[1], strlen($url));
			},
			$text) ?? $text;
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
