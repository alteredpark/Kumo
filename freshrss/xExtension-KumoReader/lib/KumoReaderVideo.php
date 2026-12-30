<?php

declare(strict_types=1);

/**
 * KumoReader's video player: a YouTube (or PeerTube) article shows the video's player in place of its thumbnail.
 * From the "YouTube Video Feed" extension by Kevin Papst and Inverle (FreshRSS/Extensions, GPL-3.0), with only the player
 * kept: channel icons are KumoFavicons' job, and YouTube links become feeds through KumoReader's "YouTube links" tweak.
 * It reads the same user settings (yt_*), so its settings carry over.
 */
final class KumoReaderVideo {
	/** The YouTube players only play when they receive the origin of the page that embeds them */
	public const REFERRER_HOSTS = ['www.youtube.com', 'www.youtube-nocookie.com'];
	/** FreshRSS's restrictions on content frames, except that the player's links open a new tab */
	private const SANDBOX = 'allow-scripts allow-same-origin allow-popups';
	/** YouTube's pages do not load in a sandboxed tab (Cross-Origin-Opener-Policy): their tabs leave the sandbox */
	private const YOUTUBE_SANDBOX = self::SANDBOX . ' allow-popups-to-escape-sandbox';
	public const WIDTH = 560;
	public const HEIGHT = 315;

	/** @var array<FreshRSS_ViewMode>|null */
	private static ?array $viewModes = null;

	public function __construct(private readonly KumoReaderExtension $ext) {
	}

	/** @return array{autosize:bool,width:int,height:int,content:bool,nocookie:bool,click:bool,prompt:bool} */
	public static function settings(): array {
		$c = FreshRSS_Context::userConf();
		return [
			'autosize' => $c->attributeBool('yt_player_autosize') ?? false,
			'width' => max(100, $c->attributeInt('yt_player_width') ?? self::WIDTH),
			'height' => max(50, $c->attributeInt('yt_player_height') ?? self::HEIGHT),
			'content' => $c->attributeBool('yt_show_content') ?? false,
			'nocookie' => $c->attributeBool('yt_nocookie') ?? false,
			'click' => $c->attributeBool('yt_click_to_play') ?? false,
			'prompt' => $c->attributeBool('yt_referrer_prompt') ?? true,
		];
	}

	public static function saveSettings(): void {
		$c = FreshRSS_Context::userConf();
		$c->_attribute('yt_player_autosize', Minz_Request::paramBoolean('yt_autosize'));
		$c->_attribute('yt_player_width', max(100, Minz_Request::paramInt('yt_width') ?: self::WIDTH));
		$c->_attribute('yt_player_height', max(50, Minz_Request::paramInt('yt_height') ?: self::HEIGHT));
		$c->_attribute('yt_show_content', Minz_Request::paramBoolean('yt_show_content'));
		$c->_attribute('yt_nocookie', Minz_Request::paramBoolean('yt_nocookie'));
		$c->_attribute('yt_click_to_play', Minz_Request::paramBoolean('yt_click_to_play'));
		if (self::referrerAllowlist() !== null) {
			$c->_attribute('yt_referrer_prompt', Minz_Request::paramBoolean('yt_referrer_prompt'));
		}
		$c->save();
	}

	public static function playerHost(bool $nocookie): string {
		return $nocookie ? 'www.youtube-nocookie.com' : 'www.youtube.com';
	}

	/**
	 * "Sites allowed to see your server address" (privacy settings), or null before FreshRSS 1.29 (no such setting)
	 * @return list<string>|null
	 */
	public static function referrerAllowlist(): ?array {
		$c = FreshRSS_Context::userConf();
		if (!$c->hasParam('send_referrer_allowlist')) {
			return null;
		}
		$list = $c->send_referrer_allowlist;
		return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
	}

	/** An article's question "Allow YouTube to see the address of FreshRSS?": Yes adds the player's host, No stops asking */
	public static function answerReferrer(bool $allow): never {
		header('Content-Type: application/json; charset=UTF-8');
		$list = self::referrerAllowlist();
		if ($list === null) {
			header('HTTP/1.1 400 Bad Request');
			exit(json_encode(['error' => 'send_referrer_allowlist']));
		}
		$c = FreshRSS_Context::userConf();
		if ($allow) {
			$host = self::playerHost(self::settings()['nocookie']);
			if (!in_array($host, $list, true)) {
				$list[] = $host;
				$c->send_referrer_allowlist = $list;
			}
		} else {
			$c->_attribute('yt_referrer_prompt', false);
		}
		$c->save();
		invalidateHttpCache();
		exit(json_encode(['send_referrer_allowlist' => $list]));
	}

	/** In FreshRSS's own pages (normal, reader, global views), not the RSS output or the export that other readers show */
	private static function isWebView(): bool {
		self::$viewModes ??= FreshRSS_ViewMode::getAllModes();
		foreach (self::$viewModes as $mode) {
			if ($mode->controller() === Minz_Request::controllerName() && $mode->action() === Minz_Request::actionName()) {
				return true;
			}
		}
		return false;
	}

	public static function isVideoLink(string $link): bool {
		return preg_match('#^https?://(?:www\.youtube\.com/watch\?v=|[^?\#]+/videos/watch/[0-9a-f-]{36}$)#', $link) === 1;
	}

	private static function escape(string $value): string {
		return htmlspecialchars($value, ENT_COMPAT, 'UTF-8', double_encode: false);
	}

	/** entry_before_display: the player in place of the thumbnail */
	public function embed(FreshRSS_Entry $entry): FreshRSS_Entry {
		$link = $entry->link();
		if (str_starts_with($link, 'https://www.youtube.com/shorts/')) {
			$link = 'https://www.youtube.com/watch?v=' . substr($link, strlen('https://www.youtube.com/shorts/'));
		}
		if (!self::isVideoLink($link) || stripos($entry->content(), 'class="youtube-plugin-video') !== false) {
			return $entry;	// not a video, or the player is already there (e.g. the YouTube Video Feed extension is on too)
		}
		$s = self::settings();
		if (stripos($link, 'www.youtube.com/watch?v=') !== false) {
			if (preg_match('#^https?://www\.youtube\.com/watch\?v=([0-9A-Za-z_-]+)#', $link, $m) !== 1) {
				return $entry;
			}
			$url = 'https://' . self::playerHost($s['nocookie']) . '/embed/' . $m[1];
		} else {
			$url = str_replace('/watch', '/embed', $link);	// PeerTube
		}
		$entry->_content($this->html($entry, $url, $s));
		return $entry;
	}

	/** @param array{autosize:bool,width:int,height:int,content:bool,nocookie:bool,click:bool,prompt:bool} $s */
	private function html(FreshRSS_Entry $entry, string $url, array $s): string {
		$attributes = $s['autosize']
			? 'class="youtube-plugin-video yt-player-autosize"'
			: 'class="youtube-plugin-video" width="' . $s['width'] . '" height="' . $s['height'] . '"';
		$host = parse_url(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), PHP_URL_HOST);
		$host = is_string($host) ? $host : '';
		// Only the players allowed in the privacy settings receive the address of FreshRSS, as FreshRSS does for content frames
		$allowlist = self::isWebView() ? self::referrerAllowlist() : null;
		$sendReferrer = $allowlist === null || in_array($host, $allowlist, true);

		$player = '<iframe ' . $attributes . ' src="' . self::escape($url) . '" frameborder="0"'
			. ' sandbox="' . (in_array($host, self::REFERRER_HOSTS, true) ? self::YOUTUBE_SANDBOX : self::SANDBOX) . '"'
			. ($sendReferrer ? ' referrerpolicy="strict-origin-when-cross-origin"' : '')
			. ' allowfullscreen></iframe>';

		if (!$sendReferrer && in_array($host, self::REFERRER_HOSTS, true)) {
			$player = $this->referrerPrompt($entry, $url, $host, $player, $s);	// YouTube would only show "Error 153"
		} elseif ($s['click']) {
			$player = $this->preview($entry, $url, self::isWebView() ? $player : null, $s) ?? $player;
		}

		$original = $entry->content();
		$isEnclosure = stripos($original, 'class="enclosure"') !== false
			|| stripos($original, 'enclosure-title') !== false || stripos($original, 'enclosure-description') !== false;
		if ($s['content']) {
			$html = $this->withDescription($original, $player) ?? ($player . $original);
		} elseif (!$isEnclosure && $original !== '') {
			$html = '<div class="enclosure">' . $player . "</div>\n" . $original;
		} else {
			$html = $player;
		}
		return $html . $this->enclosureReferences($entry);
	}

	/** "Show the video's description": the player, then the description, from FreshRSS's YouTube enclosure */
	private function withDescription(string $original, string $player): ?string {
		$doc = new DOMDocument();
		$doc->encoding = 'UTF-8';
		$doc->recover = true;
		$doc->strictErrorChecking = false;
		if (!$doc->loadHTML('<?xml encoding="utf-8" ?>' . $original, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
			return null;
		}
		$xpath = new DOMXPath($doc);
		$titles = $xpath->evaluate("//*[@class='enclosure-title']");
		$thumbnails = $xpath->evaluate("//*[@class='enclosure-thumbnail']/@src");
		$descriptions = $xpath->evaluate("//*[@class='enclosure-description']");
		$html = '<div class="enclosure">';
		// The title and thumbnail stay hidden (they repeat the article title and the player), for readers that use them
		if ($titles instanceof DOMNodeList && $titles->length > 0 && $titles[0] instanceof DOMNode) {
			$html .= '<p class="enclosure-title" hidden>' . $titles[0]->nodeValue . '</p>';
		}
		if ($thumbnails instanceof DOMNodeList && $thumbnails->length > 0 && $thumbnails[0] instanceof DOMNode) {
			$html .= '<p hidden><img class="enclosure-thumbnail" src="' . $thumbnails[0]->nodeValue . '" alt="" /></p>';
		}
		$html .= $player;
		if ($descriptions instanceof DOMNodeList && $descriptions->length > 0 && $descriptions[0] instanceof DOMNode) {
			$html .= '<p class="enclosure-description">'
				. nl2br(htmlspecialchars($descriptions[0]->nodeValue ?? '', ENT_COMPAT, 'UTF-8'), use_xhtml: true) . '</p>';
		}
		$html .= "</div>\n";
		$isEnclosure = stripos($original, 'class="enclosure"') !== false
			|| stripos($original, 'enclosure-title') !== false || stripos($original, 'enclosure-description') !== false;
		return $html . (!$isEnclosure && $original !== '' ? $original : '');
	}

	/** FreshRSS adds the thumbnail and enclosures not found in the content after it: hidden references stop that */
	private function enclosureReferences(FreshRSS_Entry $entry): string {
		$urls = [];
		$thumbnail = $entry->thumbnail(searchEnclosures: false);
		if ($thumbnail !== null) {
			$urls[] = $thumbnail['url'];
		}
		foreach ($entry->enclosures() as $enclosure) {
			$urls[] = $enclosure['url'];
		}
		$html = '';
		foreach (array_unique($urls) as $url) {
			if ($url !== '') {
				$html .= '<p hidden data-xextension-youtube-original-src="' . self::escape($url) . '"></p>';
			}
		}
		return $html;
	}

	/**
	 * The thumbnail as a link to the video; with a player, a <template> of it goes first, which kumo-video.js puts in
	 * place of the thumbnail once clicked (nothing inside a <template> loads before that)
	 * @param array{autosize:bool,width:int,height:int,content:bool,nocookie:bool,click:bool,prompt:bool} $s
	 */
	private function preview(FreshRSS_Entry $entry, string $url, ?string $player, array $s, bool $hidden = false): ?string {
		$thumbnail = $entry->thumbnail()['url'] ?? '';
		if ($thumbnail === '' && preg_match('#^https://www\.youtube(?:-nocookie)?\.com/embed/([0-9A-Za-z_-]+)#', $url, $m) === 1) {
			$thumbnail = 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
		}
		if ($thumbnail === '') {
			return null;
		}
		$attributes = 'class="youtube-plugin-video yt-player-preview' . ($s['autosize'] ? ' yt-player-autosize' : '') . '"'
			. ($hidden ? ' hidden="hidden"' : '');
		$image = 'alt="' . self::escape(_t('ext.kumoreader.play', $entry->title())) . '"'
			. ($s['autosize'] ? '' : ' width="' . $s['width'] . '" height="' . $s['height'] . '"')
			. ($hidden ? ' loading="lazy"' : '');
		return ($player === null ? '' : '<template class="yt-player-template">' . $player . '</template>')
			. '<a ' . $attributes . ' href="' . self::escape($entry->link()) . '"><img src="' . self::escape($thumbnail) . '" ' . $image . ' /></a>';
	}

	/**
	 * A YouTube player that cannot play yet (the address of FreshRSS is not allowed): the preview, then the question,
	 * answered by kumo-video.js; the link to the video works without JavaScript
	 * @param array{autosize:bool,width:int,height:int,content:bool,nocookie:bool,click:bool,prompt:bool} $s
	 */
	private function referrerPrompt(FreshRSS_Entry $entry, string $url, string $host, string $player, array $s): string {
		$canAnswer = FreshRSS_Auth::hasAccess();	// not anonymous readers
		if ($canAnswer && !$s['prompt']) {
			return $this->preview($entry, $url, null, $s)
				?? '<p><a href="' . self::escape($entry->link()) . '">' . _t('ext.kumoreader.watch_on_youtube') . '</a></p>';
		}
		$preview = $this->preview($entry, $url, $player, $s, hidden: !$s['click']) ?? '';
		$id = 'yt-referrer-prompt-' . $entry->id();
		$html = '<div class="youtube-plugin-video yt-referrer-prompt" role="group" aria-labelledby="' . $id . '"'
			. ' data-yt-referrer-host="' . $host . '"'
			. ' data-yt-referrer-url="' . _url('extension', 'configure', 'e', urlencode($this->ext->getName())) . '"'
			. ($s['click'] && $preview !== '' ? ' hidden="hidden"' : '') . '>';
		if ($canAnswer) {
			$html .= '<p id="' . $id . '">' . _t('ext.kumoreader.referrer_prompt', $host) . '</p>'
				. '<p class="yt-referrer-prompt-help">' . _t('ext.kumoreader.referrer_prompt_help') . '</p>'
				. '<p class="yt-referrer-prompt-buttons">'
				. '<button type="button" class="btn btn-important" data-yt-referrer-answer="yes">' . _t('ext.kumoreader.referrer_yes') . '</button> '
				. '<button type="button" class="btn" data-yt-referrer-answer="no">' . _t('ext.kumoreader.referrer_no') . '</button></p>';
		} else {
			$html .= '<p id="' . $id . '">' . _t('ext.kumoreader.referrer_anonymous') . '</p>';
		}
		return $preview . $html . '<p><a href="' . self::escape($entry->link()) . '">' . _t('ext.kumoreader.watch_on_youtube') . '</a></p></div>';
	}
}
