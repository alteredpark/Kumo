<?php

declare(strict_types=1);

/**
 * KumoStash: sends articles to Karakeep, Linkwarden, Linkding, Readeck, Wallabag and/or a webhook when they are starred.
 * One-way: nothing is ever deleted remotely.
 */
final class KumoStashExtension extends Minz_Extension {
	public const DEFAULT_TAGS = 'freshrss';
	private const HTTP_TIMEOUT = 10;
	private const HTTP_CONNECT_TIMEOUT = 5;
	private const MAX_ATTEMPTS = 5;
	private const CHUNK = 5;
	private const MAX_UNSTAR_DAYS = 3650;
	/** id => [label, enabled-by-default, url key, token key, token required] */
	private const SERVICES = [
		'karakeep' => ['Karakeep', true, 'karakeep_url', 'token', true],
		'linkwarden' => ['Linkwarden', false, 'linkwarden_url', 'linkwarden_token', true],
		'linkding' => ['Linkding', false, 'linkding_url', 'linkding_token', true],
		'readeck' => ['Readeck', false, 'readeck_url', 'readeck_token', true],
		'wallabag' => ['Wallabag', false, 'wallabag_url', 'wallabag_secret', true],	// plus wallabag_client_id, _username, _password
		'webhook' => ['Webhook', false, 'webhook_url', 'webhook_token', false],
	];

	/** Values exposed to configure.phtml
	 * @var array<string,mixed> */
	public array $v = [];

	/** @var array<string,array<string,string>|null> Karakeep list name (lowercase) => id, per instance */
	private array $listCache = [];

	/** @var array<string,array<string,int>> Linkwarden collection name (lowercase) => id, per instance */
	private array $collectionCache = [];

	/** @var array<string,array{0:string,1:float}> Wallabag access token and when it runs out, per instance */
	private array $wallabagTokens = [];

	#[\Override]
	public function init(): void {
		parent::init();
		$this->registerTranslates();
		$this->registerHook(Minz_HookType::EntriesFavorite, [$this, 'onFavorite']);
		$this->registerHook(Minz_HookType::FeedsAfterActualize, [$this, 'onActualize']);

		// "KumoStash" entry for the Share menu: sends one article now, without starring it
		$this->registerController('kumoStash');
		$this->registerViews();
		FreshRSS_Share::register([
			'type' => 'kumostash',
			'url' => Minz_Url::display(['c' => 'kumoStash', 'a' => 'send'], 'php') . '&id=~ID~',
			'transform' => [],
			'form' => 'simple',
			'method' => 'GET',
			'HTMLtag' => 'button',
		]);
		Minz_View::appendScript($this->getFileUrl('kumo-stash.js'));
	}

	/**
	 * Share menu: send one article to every ticked service now (no star needed, filters ignored, never unstarred or queued).
	 * @return array{good:bool,message:string}
	 */
	public function sendNow(string $id): array {
		if ($this->activeServices() === []) {
			return ['good' => false, 'message' => _t('ext.kumostash.no_service')];
		}
		$entry = ctype_digit($id) ? FreshRSS_Factory::createEntryDao()->searchById($id) : null;
		if ($entry === null) {
			return ['good' => false, 'message' => _t('ext.kumostash.share_not_found')];
		}
		$result = $this->deliver([$entry], true);
		$this->recordStatus($result, 'share: ');
		$sent = [];
		$failed = [];
		foreach ($result['stats'] as $sid => $st) {
			if ($st['failed'] > 0) {
				$failed[] = self::SERVICES[$sid][0] . ' (' . $st['error'] . ')';
			} elseif ($st['sent'] > 0) {
				$sent[] = self::SERVICES[$sid][0];
			}
		}
		if ($failed !== []) {
			$message = _t('ext.kumostash.share_failed', implode(', ', $failed));
			if ($sent !== []) {
				$message = _t('ext.kumostash.share_sent', implode(', ', $sent)) . ' ' . $message;
			}
			return ['good' => false, 'message' => $message];
		}
		if ($sent === []) {
			return ['good' => false, 'message' => _t('ext.kumostash.share_not_found')];
		}
		return ['good' => true, 'message' => _t('ext.kumostash.share_sent', implode(', ', $sent))];
	}

	// ---------------------------------------------------------------- hooks

	/** @param list<string>|list<int> $ids */
	public function onFavorite(array $ids, bool $isFavorite): void {
		if ($ids === []) {
			return;
		}
		$ids = array_map('strval', $ids);
		if (!$isFavorite) {
			// Unstarred (by the user, or by us): nothing left to unstar later
			$pending = $this->getPendingUnstar();
			if (array_intersect_key($pending, array_flip($ids)) !== []) {
				$this->savePendingUnstar(array_diff_key($pending, array_flip($ids)));
			}
			return;
		}
		if ($this->activeServices() === []) {
			return;
		}
		if ($this->flag('async', false)) {
			$this->enqueue($ids, 0);
			$this->setStatus(count($ids) . ' queued');
			return;
		}
		$result = $this->deliver(FreshRSS_Factory::createEntryDao()->listByIds($ids));
		if ($result['failedIds'] !== [] && $this->flag('retry', true)) {
			$this->enqueue($result['failedIds'], 1, $result['failedServices']);
		}
		$this->recordStatus($result);
	}

	/** Runs after every feed refresh (cron or manual): works through the retry queue. */
	public function onActualize(array $feeds = [], int $nbNewArticles = 0): void {
		if ($this->getQueue() !== [] && $this->activeServices() !== []) {
			$this->processQueue(25, 20.0);
		}
		$this->processPendingUnstar();
	}

	// ------------------------------------------------------------ delivery

	/**
	 * @param iterable<FreshRSS_Entry> $entries
	 * @param array<string,list<string>|null> $only entry id => the services it still needs (retries); missing or null = all
	 * @return array{stats:array<string,array{sent:int,failed:int,error:string}>,doneIds:list<string>,failedIds:list<string>,failedServices:array<string,list<string>>}
	 */
	private function deliver(iterable $entries, bool $manual = false, array $only = []): array {
		$cfg = $this->settings();
		$services = $this->activeServices();
		$stats = [];
		foreach ($services as $s) {
			$stats[$s['id']] = ['sent' => 0, 'failed' => 0, 'error' => ''];
		}
		$done = [];
		$failed = [];
		$failedServices = [];
		$synced = [];

		foreach ($entries as $entry) {
			$id = $entry->id();
			// Unstarred meanwhile, filtered out, or no usable URL: nothing to do, drop from any queue
			if (!$manual && (!($entry->isFavorite() ?? false) || !$this->passesFilters($entry, $cfg))) {
				$done[] = $id;
				continue;
			}
			$item = $this->buildItem($entry, $cfg);
			if ($item === null) {
				$done[] = $id;
				continue;
			}
			$allOk = true;
			$failedHere = [];
			foreach ($services as $s) {
				// A retry only goes to the services that failed last time, so the others get no duplicate
				if (isset($only[$id]) && !in_array($s['id'], $only[$id], true)) {
					continue;
				}
				$error = $this->push($s, $item);
				if ($error === null) {
					$stats[$s['id']]['sent']++;
				} else {
					$allOk = false;
					$failedHere[] = $s['id'];
					$stats[$s['id']]['failed']++;
					$stats[$s['id']]['error'] = $error;
					Minz_Log::warning('KumoStash: ' . $s['label'] . ': ' . $error . ' (' . $item['url'] . ')');
				}
			}
			if ($allOk) {
				$done[] = $id;
				$synced[] = $id;
			} else {
				$failed[] = $id;
				$failedServices[$id] = $failedHere;
			}
		}

		// Only entries that reached every enabled service are unstarred; the rest keep their star.
		// Re-enters onFavorite with $isFavorite = false, which returns immediately.
		// The star is removed later, at a feed refresh after the delay; re-starring restarts the clock
		if (!$manual && $cfg['unstar_days'] !== null && $synced !== []) {
			$pending = $this->getPendingUnstar();
			foreach ($synced as $id) {
				$pending[$id] = time();
			}
			$this->savePendingUnstar($pending);
		}
		return ['stats' => $stats, 'doneIds' => $done, 'failedIds' => $failed, 'failedServices' => $failedServices];
	}

	/** @return array{processed:int,failed:int,gaveUp:int,remaining:int} */
	private function processQueue(int $limit, float $budgetSeconds): array {
		$queue = $this->getQueue();
		$out = ['processed' => 0, 'failed' => 0, 'gaveUp' => 0, 'remaining' => count($queue)];
		if ($queue === [] || $this->activeServices() === []) {
			return $out;
		}
		$start = microtime(true);
		$batch = array_slice(array_keys($queue), 0, $limit);
		$entries = [];
		$found = [];
		foreach (FreshRSS_Factory::createEntryDao()->listByIds($batch) as $e) {
			$entries[] = $e;
			$found[$e->id()] = true;
		}
		foreach ($batch as $id) {
			if (!isset($found[$id])) {	// deleted from FreshRSS
				unset($queue[$id]);
			}
		}

		$merged = [];
		foreach (array_chunk($entries, self::CHUNK) as $chunk) {
			if (microtime(true) - $start > $budgetSeconds) {
				break;
			}
			$only = [];
			foreach ($chunk as $e) {
				$only[$e->id()] = $queue[$e->id()]['s'] ?? null;
			}
			$result = $this->deliver($chunk, false, $only);
			foreach ($result['doneIds'] as $id) {
				unset($queue[$id]);
				$out['processed']++;
			}
			foreach ($result['failedIds'] as $id) {
				$attempts = ($queue[$id]['a'] ?? 0) + 1;
				if ($attempts >= self::MAX_ATTEMPTS) {
					unset($queue[$id]);
					$out['gaveUp']++;
				} else {
					$queue[$id] = ['a' => $attempts, 's' => $result['failedServices'][$id] ?? null];
				}
				$out['failed']++;
			}
			foreach ($result['stats'] as $sid => $st) {
				$merged[$sid] ??= ['sent' => 0, 'failed' => 0, 'error' => ''];
				$merged[$sid]['sent'] += $st['sent'];
				$merged[$sid]['failed'] += $st['failed'];
				$merged[$sid]['error'] = $st['error'] !== '' ? $st['error'] : $merged[$sid]['error'];
			}
		}
		$this->saveQueue($queue);
		$out['remaining'] = count($queue);
		if ($merged !== []) {
			$this->recordStatus(['stats' => $merged, 'doneIds' => [], 'failedIds' => []], 'queue: ');
		}
		return $out;
	}

	// -------------------------------------------------------------- queue

	/**
	 * Entry id => failed attempts so far ('a') and the services still to send to ('s', null = every ticked service).
	 * Older versions stored just the attempt count; that reads as "all services".
	 * @return array<string,array{a:int,s:list<string>|null}>
	 */
	private function getQueue(): array {
		$raw = $this->getUserConfigurationArray('queue') ?? [];
		$queue = [];
		foreach ($raw as $id => $v) {
			if (is_array($v)) {
				$s = is_array($v['s'] ?? null) ? array_values(array_filter($v['s'], 'is_string')) : null;
				$queue[(string)$id] = ['a' => is_numeric($v['a'] ?? null) ? (int)$v['a'] : 0, 's' => $s];
			} else {
				$queue[(string)$id] = ['a' => is_numeric($v) ? (int)$v : 0, 's' => null];
			}
		}
		return $queue;
	}

	/** @param array<string,array{a:int,s:list<string>|null}> $queue */
	private function saveQueue(array $queue): void {
		$this->setUserConfigurationValue('queue', $queue);
	}

	/**
	 * @param list<string> $ids
	 * @param array<string,list<string>> $services entry id => the services it still needs; missing = all
	 * @return int number of entries newly queued
	 */
	private function enqueue(array $ids, int $attempts, array $services = []): int {
		$queue = $this->getQueue();
		$added = 0;
		$changed = false;
		foreach ($ids as $id) {
			$need = $services[$id] ?? null;
			if (!isset($queue[$id])) {
				$queue[$id] = ['a' => $attempts, 's' => $need];
				$added++;
				$changed = true;
			} elseif ($queue[$id]['s'] !== null) {
				// Already waiting for some services: add any new ones (null = all)
				$merged = $need === null ? null : array_values(array_unique(array_merge($queue[$id]['s'], $need)));
				if ($merged !== $queue[$id]['s']) {
					$queue[$id]['s'] = $merged;
					$changed = true;
				}
			}
		}
		if ($changed) {
			$this->saveQueue($queue);
		}
		return $added;
	}

	/** @return array<string,int> entry id => time it was synced */
	private function getPendingUnstar(): array {
		$out = [];
		foreach ($this->getUserConfigurationArray('unstar_pending') ?? [] as $id => $time) {
			$out[(string)$id] = is_numeric($time) ? (int)$time : 0;
		}
		return $out;
	}

	/** @param array<string,int> $pending */
	private function savePendingUnstar(array $pending): void {
		$this->setUserConfigurationValue('unstar_pending', $pending);
	}

	/** Unstar articles whose delay has passed. @return int number unstarred */
	private function processPendingUnstar(): int {
		$pending = $this->getPendingUnstar();
		if ($pending === []) {
			return 0;
		}
		$days = $this->settings()['unstar_days'];
		if ($days === null) {	// switched to 0 days: keep the star
			$this->savePendingUnstar([]);
			return 0;
		}
		$cutoff = time() - $days * 86400;
		$due = array_keys(array_filter($pending, static fn (int $t): bool => $t <= $cutoff));
		if ($due === []) {
			return 0;
		}
		$this->savePendingUnstar(array_diff_key($pending, array_flip($due)));	// before markFavorite re-enters onFavorite
		FreshRSS_Factory::createEntryDao()->markFavorite($due, false);
		return count($due);
	}

	// ------------------------------------------------------- item building

	/**
	 * @param array<string,mixed> $cfg
	 * @return array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string}|null
	 */
	private function buildItem(FreshRSS_Entry $entry, array $cfg): ?array {
		// FreshRSS stores link, GUID, title and names HTML-encoded (&amp; in URLs); decode before sending
		$link = self::decode($entry->link());	// falls back to the GUID when it is a URL
		if (preg_match('#^https?://#i', $link) !== 1) {
			return null;
		}
		$feed = $entry->feed();
		$feedName = self::decode($feed?->name() ?? '');
		$catName = self::decode($feed?->category()?->name() ?? '');

		/** @var list<string> $tags */
		$tags = $cfg['tags'];
		if ($cfg['feed_tag'] && $feedName !== '') {
			$tags[] = $feedName;
		}
		if ($cfg['category_tag'] && $catName !== '') {
			$tags[] = $catName;
		}
		$tags = array_values(array_unique($tags));

		$note = '';
		if ($cfg['excerpt_length'] > 0) {
			$html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $entry->content(false)) ?? '';
			$text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
			$text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
			$note = mb_strlen($text) > $cfg['excerpt_length'] ? mb_substr($text, 0, $cfg['excerpt_length']) . '…' : $text;
		}

		/** @var array<string,string> $mapping */
		$mapping = $cfg['mapping'];
		return [
			'url' => $link,
			'title' => self::decode($entry->title()),
			'tags' => $tags,
			'note' => $note,
			'feed' => $feedName,
			'category' => $catName,
			'dest' => $mapping[mb_strtolower($catName)] ?? '',
		];
	}

	private static function decode(string $s): string {
		return html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	}

	/** @param array<string,mixed> $cfg */
	private function passesFilters(FreshRSS_Entry $entry, array $cfg): bool {
		/** @var list<int> $skipFeeds */
		$skipFeeds = $cfg['skip_feeds'];
		/** @var list<int> $onlyCats */
		$onlyCats = $cfg['filter_categories'];
		if (in_array($entry->feedId(), $skipFeeds, true)) {
			return false;
		}
		if ($onlyCats !== []) {
			$catId = $entry->feed()?->categoryId() ?? 0;
			return in_array($catId, $onlyCats, true);
		}
		return true;
	}

	// ------------------------------------------------------------ settings

	private function flag(string $key, bool $default): bool {
		return $this->getUserConfigurationBool($key) ?? $default;
	}

	/** @return array<string,mixed> */
	private function settings(): array {
		$mapping = [];
		foreach (preg_split('/\R/', $this->getUserConfigurationString('mapping') ?? '') ?: [] as $line) {
			$parts = explode('=', $line, 2);
			if (count($parts) === 2 && trim($parts[0]) !== '' && trim($parts[1]) !== '') {
				$mapping[mb_strtolower(trim($parts[0]))] = trim($parts[1]);
			}
		}
		return [
			'tags' => $this->parseTags($this->getUserConfigurationString('tags') ?? self::DEFAULT_TAGS),
			'feed_tag' => $this->flag('feed_tag', false),
			'category_tag' => $this->flag('category_tag', false),
			'unstar_days' => $this->unstarDays(),
			'excerpt_length' => max(0, min(2000, $this->getUserConfigurationInt('excerpt_length') ?? 0)),
			'mapping' => $mapping,
			'filter_categories' => array_map('intval', array_values($this->getUserConfigurationArray('filter_categories') ?? [])),
			'skip_feeds' => array_map('intval', array_values($this->getUserConfigurationArray('skip_feeds') ?? [])),
		];
	}

	/**
	 * Enabled services that have a URL and, where required, an API key.
	 * @return list<array{id:string,label:string,url:string,token:string}>
	 */
	private function activeServices(): array {
		$out = [];
		foreach (self::SERVICES as $id => [$label, $default, $urlKey, $tokenKey, $tokenRequired]) {
			if (!$this->flag('use_' . $id, $default)) {
				continue;
			}
			$url = rtrim($this->getUserConfigurationString($urlKey) ?? '', '/');
			$token = $this->getUserConfigurationString($tokenKey) ?? '';
			if ($url === '' || ($tokenRequired && $token === '')) {
				continue;
			}
			$service = ['id' => $id, 'label' => $label, 'url' => $url, 'token' => $token];
			if ($id === 'wallabag') {
				// Wallabag's API signs in with an API client (id + secret) and the account's username and password
				$service['client_id'] = $this->getUserConfigurationString('wallabag_client_id') ?? '';
				$service['username'] = $this->getUserConfigurationString('wallabag_username') ?? '';
				$service['password'] = $this->getUserConfigurationString('wallabag_password') ?? '';
				if ($service['client_id'] === '' || $service['username'] === '' || $service['password'] === '') {
					continue;
				}
			}
			$out[] = $service;
		}
		return $out;
	}

	/** Days after a successful sync before the star is removed; null = keep the star (setting 0) */
	private function unstarDays(): ?int {
		$days = min(self::MAX_UNSTAR_DAYS, $this->getUserConfigurationInt('unstar_days') ?? 0);
		return $days > 0 ? $days : null;
	}

	/** @return list<string> */
	private function parseTags(string $csv): array {
		$tags = [];
		foreach (explode(',', $csv) as $tag) {
			$tag = trim($tag);
			if ($tag !== '' && !in_array($tag, $tags, true)) {
				$tags[] = $tag;
			}
		}
		return $tags;
	}

	/** @param array{stats:array<string,array{sent:int,failed:int,error:string}>,doneIds:list<string>,failedIds:list<string>,failedServices?:array<string,list<string>>} $result */
	private function recordStatus(array $result, string $prefix = ''): void {
		$parts = [];
		foreach ($result['stats'] as $id => $st) {
			if ($st['sent'] + $st['failed'] === 0) {
				continue;
			}
			$part = self::SERVICES[$id][0] . ': ' . $st['sent'] . ' sent';
			if ($st['failed'] > 0) {
				$part .= ', ' . $st['failed'] . ' failed (' . $st['error'] . ')';
			}
			$parts[] = $part;
		}
		if ($parts !== []) {
			$this->setStatus($prefix . implode('; ', $parts));
		}
	}

	private function setStatus(string $text): void {
		$this->setUserConfigurationValue('last_status', date('Y-m-d H:i') . ' — ' . $text);
	}

	// ------------------------------------------------------ configure page

	#[\Override]
	public function handleConfigureAction(): void {
		$this->registerTranslates();

		if (Minz_Request::isPost()) {
			if (FreshRSS_Auth::requestReauth()) {
				return;
			}
			$this->handlePost();
		}
		$this->v = $this->values();
	}

	/** @return array<string,mixed> Values for the settings page */
	private function values(): array {
		$v = [];
		foreach (self::SERVICES as $id => [$label, $default, $urlKey, $tokenKey]) {
			$v['use_' . $id] = $this->flag('use_' . $id, $default);
			$v[$urlKey] = $this->getUserConfigurationString($urlKey) ?? '';
			$v['has_' . $tokenKey] = ($this->getUserConfigurationString($tokenKey) ?? '') !== '';
		}
		$v['linkwarden_collection'] = $this->getUserConfigurationString('linkwarden_collection') ?? '';
		$v['wallabag_client_id'] = $this->getUserConfigurationString('wallabag_client_id') ?? '';
		$v['wallabag_username'] = $this->getUserConfigurationString('wallabag_username') ?? '';
		$v['has_wallabag_password'] = ($this->getUserConfigurationString('wallabag_password') ?? '') !== '';
		$v['tags'] = $this->getUserConfigurationString('tags') ?? self::DEFAULT_TAGS;
		$v['feed_tag'] = $this->flag('feed_tag', false);
		$v['category_tag'] = $this->flag('category_tag', false);
		$v['unstar_days'] = $this->unstarDays() ?? 0;
		$v['unstar_pending'] = count($this->getPendingUnstar());
		$v['async'] = $this->flag('async', false);
		$v['retry'] = $this->flag('retry', true);
		$v['excerpt_length'] = $this->getUserConfigurationInt('excerpt_length') ?? 0;
		$v['mapping'] = $this->getUserConfigurationString('mapping') ?? '';
		$v['filter_categories'] = array_map('intval', array_values($this->getUserConfigurationArray('filter_categories') ?? []));
		$v['skip_feeds'] = array_map('intval', array_values($this->getUserConfigurationArray('skip_feeds') ?? []));
		$v['last_status'] = $this->getUserConfigurationString('last_status') ?? '';
		$v['queue_size'] = count($this->getQueue());
		// First-time setup: stars made before KumoStash was set up are never sent until they are queued once
		$v['backfill_waiting'] = 0;
		if (!$this->flag('backfill_done', false) && $this->activeServices() !== []) {
			$v['backfill_waiting'] = count($this->favouriteIds());
		}
		$categories = [];
		foreach (FreshRSS_Factory::createCategoryDao()->listSortedCategories(true, false) as $cat) {
			$feeds = [];
			foreach ($cat->feeds() as $feed) {
				$feeds[] = ['id' => $feed->id(), 'name' => self::decode($feed->name())];
			}
			$categories[] = ['id' => $cat->id(), 'name' => self::decode($cat->name()), 'feeds' => $feeds];
		}
		$v['categories'] = $categories;
		return $v;
	}

	private function handlePost(): void {
		$urls = [];
		foreach (self::SERVICES as $id => [, , $urlKey]) {
			$urls[$urlKey] = rtrim(trim(Minz_Request::paramString($urlKey)), '/');
			if ($urls[$urlKey] !== '' && preg_match('#^https?://#i', $urls[$urlKey]) !== 1) {
				Minz_Request::setBadNotification(_t('ext.kumostash.invalid_url'));
				return;
			}
		}

		$days = max(0, min(self::MAX_UNSTAR_DAYS, Minz_Request::paramInt('unstar_days')));
		$this->setUserConfigurationValue('unstar_days', $days);
		if ($days === 0) {	// keep the star: forget any removals still waiting
			$this->savePendingUnstar([]);
		}
		foreach (['feed_tag', 'category_tag', 'async', 'retry'] as $key) {
			$this->setUserConfigurationValue($key, Minz_Request::paramBoolean($key));
		}
		foreach (self::SERVICES as $id => [, , $urlKey, $tokenKey]) {
			$this->setUserConfigurationValue('use_' . $id, Minz_Request::paramBoolean('use_' . $id));
			$this->setUserConfigurationValue($urlKey, $urls[$urlKey]);
			// Secrets are only replaced when something is typed, or removed when asked
			$secret = trim(Minz_Request::paramString($tokenKey));
			if ($secret !== '') {
				$this->setUserConfigurationValue($tokenKey, $secret);
			} elseif (Minz_Request::paramBoolean('clear_' . $tokenKey)) {
				$this->setUserConfigurationValue($tokenKey, '');
			}
		}
		$this->setUserConfigurationValue('linkwarden_collection', trim(Minz_Request::paramString('linkwarden_collection')));
		$this->setUserConfigurationValue('wallabag_client_id', trim(Minz_Request::paramString('wallabag_client_id')));
		$this->setUserConfigurationValue('wallabag_username', trim(Minz_Request::paramString('wallabag_username')));
		// Like the keys: only replaced when something is typed (not trimmed: a password may start or end with a space)
		$password = Minz_Request::paramString('wallabag_password', true, false);
		if ($password !== '') {
			$this->setUserConfigurationValue('wallabag_password', $password);
		} elseif (Minz_Request::paramBoolean('clear_wallabag_password')) {
			$this->setUserConfigurationValue('wallabag_password', '');
		}
		$this->setUserConfigurationValue('tags', trim(Minz_Request::paramString('tags')));
		$this->setUserConfigurationValue('mapping', trim(Minz_Request::paramString('mapping')));
		$this->setUserConfigurationValue('excerpt_length', max(0, min(2000, Minz_Request::paramInt('excerpt_length'))));
		$this->setUserConfigurationValue('filter_categories', Minz_Request::paramArrayInt('filter_categories'));
		$this->setUserConfigurationValue('skip_feeds', Minz_Request::paramArrayInt('skip_feeds'));

		switch (Minz_Request::paramString('action')) {
			case 'test':
				$this->notifyTestResults();
				break;
			case 'backfill':
				$this->backfill();
				break;
			case 'process':
				$r = $this->processQueue(100, 25.0);
				$this->processPendingUnstar();
				$msg = _t('ext.kumostash.queue_processed', $r['processed'], $r['failed'], $r['remaining']);
				if ($r['gaveUp'] > 0) {
					$msg .= ' ' . _t('ext.kumostash.queue_gave_up', $r['gaveUp'], self::MAX_ATTEMPTS);
				}
				Minz_Request::setGoodNotification($msg);
				break;
			case 'backfill_skip':
				$this->setUserConfigurationValue('backfill_done', true);
				Minz_Request::setGoodNotification(_t('ext.kumostash.backfill_skipped'));
				break;
			case 'clear_queue':
				$this->saveQueue([]);
				Minz_Request::setGoodNotification(_t('ext.kumostash.queue_cleared'));
				break;
			default:
				Minz_Request::setGoodNotification(_t('ext.kumostash.saved'));
		}
	}

	private function backfill(): void {
		if ($this->activeServices() === []) {
			Minz_Request::setBadNotification(_t('ext.kumostash.no_service'));
			return;
		}
		$ids = $this->favouriteIds();
		$added = $this->enqueue($ids, 0);
		$this->setUserConfigurationValue('backfill_done', true);
		Minz_Request::setGoodNotification(_t('ext.kumostash.backfill_queued', $added, count($ids)));
	}

	/** @return list<string> ids of every starred article */
	private function favouriteIds(): array {
		return array_map('strval', FreshRSS_Factory::createEntryDao()->listIdsWhere('Z', 0,
			FreshRSS_Entry::STATE_ALL | FreshRSS_Entry::STATE_FAVORITE, null, order: 'ASC', limit: 0) ?? []);
	}

	private function notifyTestResults(): void {
		$services = $this->activeServices();
		if ($services === []) {
			Minz_Request::setBadNotification(_t('ext.kumostash.no_service'));
			return;
		}
		$lines = [];
		$anyFailed = false;
		foreach ($services as $s) {
			[$error, $who] = $this->testService($s);
			if ($error === null) {
				$lines[] = $who !== '' ? _t('ext.kumostash.test_ok_as', $s['label'], $who) : _t('ext.kumostash.test_ok', $s['label']);
			} else {
				$anyFailed = true;
				$lines[] = _t('ext.kumostash.test_fail', $s['label'], $error);
			}
		}
		$message = implode(' ', $lines);
		if ($anyFailed) {
			Minz_Request::setBadNotification($message);
		} else {
			Minz_Request::setGoodNotification($message);
		}
	}

	// ------------------------------------------------------------ services

	/**
	 * @param array{id:string,label:string,url:string,token:string} $s
	 * @return array{0:string|null,1:string} [error message or null if reachable and authorised, who we are connected as]
	 */
	private function testService(array $s): array {
		$auth = $this->authHeader($s);
		$body = [];
		if ($s['id'] === 'webhook') {
			[$status, , $err] = $this->http('POST', $s['url'], $auth, ['event' => 'test', 'source' => 'freshrss']);
			$ok = $status >= 200 && $status < 300;
		} else {
			if ($s['id'] === 'wallabag') {
				[$auth, $err] = $this->wallabagAuth($s);
				if ($err !== null) {
					return [$err, ''];
				}
			}
			$path = match ($s['id']) {
				'karakeep' => '/api/v1/users/me',
				'linkwarden' => '/api/v1/collections',
				'readeck' => '/api/profile',
				'wallabag' => '/api/user.json',
				default => '/api/user/profile/',	// linkding
			};
			[$status, $body, $err] = $this->http('GET', $s['url'] . $path, $auth, null);
			$ok = $status === 200;
		}
		if ($err !== null) {
			return [$err, ''];
		}
		if (!$ok) {
			return ['HTTP ' . $status, ''];
		}
		$who = match ($s['id']) {
			'karakeep' => $body['name'] ?? $body['email'] ?? '',
			'linkding' => isset($body['version']) && is_string($body['version']) ? 'linkding ' . $body['version'] : '',
			'readeck' => $body['user']['username'] ?? '',
			'wallabag' => $body['username'] ?? '',
			// best effort: older Linkwarden versions may not have this endpoint
			'linkwarden' => $this->http('GET', $s['url'] . '/api/v1/users/me', $auth, null)[1]['response']['username'] ?? '',
			default => '',
		};
		return [null, is_string($who) ? $who : ''];
	}

	/** @param array{id:string,label:string,url:string,token:string} $s */
	private function authHeader(array $s): ?string {
		if ($s['token'] === '') {
			return null;
		}
		return $s['id'] === 'linkding' ? 'Token ' . $s['token'] : 'Bearer ' . $s['token'];
	}

	/**
	 * @param array{id:string,label:string,url:string,token:string} $s
	 * @param array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string} $item
	 */
	private function push(array $s, array $item): ?string {
		return match ($s['id']) {
			'karakeep' => $this->sendKarakeep($s, $item),
			'linkwarden' => $this->sendLinkwarden($s, $item),
			'linkding' => $this->sendLinkding($s, $item),
			'readeck' => $this->sendReadeck($s, $item),
			'wallabag' => $this->sendWallabag($s, $item),
			'webhook' => $this->sendWebhook($s, $item),
			default => 'unknown service',
		};
	}

	/**
	 * Create the bookmark (Karakeep de-duplicates by URL), attach tags, optionally add it to a list.
	 * @param array{id:string,label:string,url:string,token:string} $s
	 * @param array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string} $item
	 */
	private function sendKarakeep(array $s, array $item): ?string {
		$auth = $this->authHeader($s);
		$payload = ['type' => 'link', 'url' => $item['url'], 'source' => 'rss'];
		if ($item['title'] !== '') {
			$payload['title'] = mb_substr($item['title'], 0, 1000);
		}
		if ($item['note'] !== '') {
			$payload['note'] = $item['note'];
		}
		[$status, $body, $err] = $this->http('POST', $s['url'] . '/api/v1/bookmarks', $auth, $payload);
		if ($err !== null) {
			return $err;
		}
		if ($status !== 200 && $status !== 201) {
			return 'create bookmark: HTTP ' . $status;
		}
		$id = $body['id'] ?? null;
		if (!is_string($id) || $id === '') {
			return 'create bookmark: no id in response';
		}

		if ($item['tags'] !== []) {
			$tagPayload = ['tags' => array_map(static fn (string $t): array => ['tagName' => $t], $item['tags'])];
			[$status, , $err] = $this->http('POST', $s['url'] . '/api/v1/bookmarks/' . rawurlencode($id) . '/tags', $auth, $tagPayload);
			if ($err !== null) {
				return $err;
			}
			if ($status !== 200) {
				return 'attach tags: HTTP ' . $status;
			}
		}

		if ($item['dest'] !== '') {
			$listId = $this->karakeepListId($s, $item['dest']);
			if ($listId === null) {
				// The bookmark is saved; a missing list is a configuration problem, not a delivery failure
				Minz_Log::warning('KumoStash: Karakeep list not found: ' . $item['dest']);
			} else {
				[$status, , $err] = $this->http('PUT', $s['url'] . '/api/v1/lists/' . rawurlencode($listId) . '/bookmarks/' . rawurlencode($id), $auth, []);
				if ($err !== null) {
					return $err;
				}
				if ($status >= 400 && $status !== 409) {	// 409: already in the list
					return 'add to list: HTTP ' . $status;
				}
			}
		}
		return null;
	}

	/** @param array{id:string,label:string,url:string,token:string} $s */
	private function karakeepListId(array $s, string $name): ?string {
		$key = $s['url'];
		if (!array_key_exists($key, $this->listCache)) {
			$this->listCache[$key] = null;
			[$status, $body, $err] = $this->http('GET', $s['url'] . '/api/v1/lists', $this->authHeader($s), null);
			if ($err === null && $status === 200 && is_array($body['lists'] ?? null)) {
				$map = [];
				foreach ($body['lists'] as $list) {
					if (is_array($list) && is_string($list['id'] ?? null) && is_string($list['name'] ?? null)) {
						$map[mb_strtolower($list['name'])] = $list['id'];
					}
				}
				$this->listCache[$key] = $map;
			}
		}
		return $this->listCache[$key][mb_strtolower($name)] ?? null;
	}

	/**
	 * Linkwarden: one call carries name, tags, description and collection.
	 * @param array{id:string,label:string,url:string,token:string} $s
	 * @param array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string} $item
	 */
	private function sendLinkwarden(array $s, array $item): ?string {
		$collection = $item['dest'] !== '' ? $item['dest'] : ($this->getUserConfigurationString('linkwarden_collection') ?? '');
		if ($collection === '') {
			$target = new stdClass();	// empty object: Linkwarden files it in "Unorganized"
		} else {
			// Linkwarden creates a NEW collection for every {name}, so reuse an existing one by id
			$collectionId = $this->linkwardenCollectionId($s, $collection);
			$target = $collectionId !== null ? ['id' => $collectionId] : ['name' => $collection];
		}
		// Linkwarden rejects the whole link if a tag name is over 50 characters
		$tags = array_values(array_unique(array_map(static fn (string $t): string => trim(mb_substr($t, 0, 50)), $item['tags'])));
		$payload = [
			'url' => $item['url'],
			'type' => 'url',
			'name' => mb_substr($item['title'], 0, 2048),
			'description' => mb_substr($item['note'], 0, 2048),
			'tags' => array_map(static fn (string $t): array => ['name' => $t], $tags),
			'collection' => $target,
		];
		[$status, , $err] = $this->http('POST', $s['url'] . '/api/v1/links', $this->authHeader($s), $payload);
		if ($err !== null) {
			return $err;
		}
		if (is_array($target) && isset($target['name'])) {
			unset($this->collectionCache[$s['url']]);	// it was just created: look it up again next time
		}
		// 409: "Link already exists" when the user has duplicate prevention turned on
		return ($status === 200 || $status === 201 || $status === 409) ? null : 'create link: HTTP ' . $status;
	}

	/** @param array{id:string,label:string,url:string,token:string} $s */
	private function linkwardenCollectionId(array $s, string $name): ?int {
		$key = $s['url'];
		if (!array_key_exists($key, $this->collectionCache)) {
			$this->collectionCache[$key] = [];
			[$status, $body, $err] = $this->http('GET', $s['url'] . '/api/v1/collections', $this->authHeader($s), null);
			if ($err === null && $status === 200 && is_array($body['response'] ?? null)) {
				foreach ($body['response'] as $c) {
					if (is_array($c) && is_int($c['id'] ?? null) && is_string($c['name'] ?? null)) {
						$this->collectionCache[$key][mb_strtolower(trim($c['name']))] ??= $c['id'];
					}
				}
			}
		}
		return $this->collectionCache[$key][mb_strtolower(trim($name))] ?? null;
	}

	/**
	 * Linkding: upserts by URL, so re-sending is harmless.
	 * @param array{id:string,label:string,url:string,token:string} $s
	 * @param array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string} $item
	 */
	private function sendLinkding(array $s, array $item): ?string {
		$payload = [
			'url' => $item['url'],
			'title' => mb_substr($item['title'], 0, 512),
			'description' => $item['note'],
			// Linkding tags cannot contain spaces
			'tag_names' => array_values(array_unique(array_map(static fn (string $t): string => str_replace(' ', '-', $t), $item['tags']))),
		];
		[$status, , $err] = $this->http('POST', $s['url'] . '/api/bookmarks/', $this->authHeader($s), $payload);
		if ($err !== null) {
			return $err;
		}
		return ($status === 200 || $status === 201) ? null : 'create bookmark: HTTP ' . $status;
	}

	/**
	 * Readeck: saves the page itself (it fetches the article); labels are its tags. 202: accepted, saved in the background.
	 * @param array{id:string,label:string,url:string,token:string} $s
	 * @param array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string} $item
	 */
	private function sendReadeck(array $s, array $item): ?string {
		$payload = ['url' => $item['url']];
		if ($item['title'] !== '') {
			$payload['title'] = mb_substr($item['title'], 0, 1000);
		}
		if ($item['tags'] !== []) {
			$payload['labels'] = array_values(array_unique($item['tags']));
		}
		[$status, , $err] = $this->http('POST', $s['url'] . '/api/bookmarks', $this->authHeader($s), $payload);
		if ($err !== null) {
			return $err;
		}
		return ($status === 200 || $status === 201 || $status === 202) ? null : 'create bookmark: HTTP ' . $status;
	}

	/**
	 * Wallabag: one entry per URL (sending it again updates it); tags as a comma-separated list.
	 * @param array<string,string> $s
	 * @param array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string} $item
	 */
	private function sendWallabag(array $s, array $item): ?string {
		[$auth, $err] = $this->wallabagAuth($s);
		if ($err !== null) {
			return $err;
		}
		$payload = ['url' => $item['url']];
		if ($item['title'] !== '') {
			$payload['title'] = mb_substr($item['title'], 0, 1000);
		}
		if ($item['tags'] !== []) {
			// commas separate Wallabag's tags, so none inside a tag
			$payload['tags'] = implode(',', array_unique(array_map(static fn (string $t): string => trim(preg_replace('/\s+/u', ' ', str_replace(',', ' ', $t)) ?? $t), $item['tags'])));
		}
		[$status, , $err] = $this->http('POST', $s['url'] . '/api/entries.json', $auth, $payload);
		if ($err !== null) {
			return $err;
		}
		return ($status === 200 || $status === 201) ? null : 'create entry: HTTP ' . $status;
	}

	/**
	 * A Wallabag access token (signing in with the password each time one is needed, so nothing else is stored), kept
	 * for the rest of the run while it is valid.
	 * @param array<string,string> $s
	 * @return array{0:string|null,1:string|null} [Authorization header, error]
	 */
	private function wallabagAuth(array $s): array {
		$cached = $this->wallabagTokens[$s['url']] ?? null;
		if ($cached !== null && $cached[1] > microtime(true) + 30) {
			return ['Bearer ' . $cached[0], null];
		}
		[$status, $body, $err] = $this->http('POST', $s['url'] . '/oauth/v2/token', null, [
			'grant_type' => 'password',
			'client_id' => $s['client_id'] ?? '',
			'client_secret' => $s['token'],
			'username' => $s['username'] ?? '',
			'password' => $s['password'] ?? '',
		], form: true);
		if ($err !== null) {
			return [null, $err];
		}
		$token = $body['access_token'] ?? null;
		if ($status !== 200 || !is_string($token) || $token === '') {
			// 400 invalid_grant: wrong username or password; 400/401 invalid_client: wrong client id or secret
			$code = is_string($body['error'] ?? null) ? ' (' . preg_replace('/[^a-z_]/', '', $body['error']) . ')' : '';
			return [null, 'sign in: HTTP ' . $status . $code];
		}
		$life = is_int($body['expires_in'] ?? null) ? $body['expires_in'] : 3600;
		$this->wallabagTokens[$s['url']] = [$token, microtime(true) + $life];
		return ['Bearer ' . $token, null];
	}

	/**
	 * @param array{id:string,label:string,url:string,token:string} $s
	 * @param array{url:string,title:string,tags:list<string>,note:string,feed:string,category:string,dest:string} $item
	 */
	private function sendWebhook(array $s, array $item): ?string {
		$payload = [
			'event' => 'favourite',
			'source' => 'freshrss',
			'url' => $item['url'],
			'title' => $item['title'],
			'tags' => $item['tags'],
			'note' => $item['note'],
			'feed' => $item['feed'],
			'category' => $item['category'],
			'destination' => $item['dest'],
		];
		[$status, , $err] = $this->http('POST', $s['url'], $this->authHeader($s), $payload);
		if ($err !== null) {
			return $err;
		}
		return ($status >= 200 && $status < 300) ? null : 'webhook: HTTP ' . $status;
	}

	/**
	 * @param array<string,mixed>|null $payload
	 * @return array{0:int,1:array<string,mixed>,2:string|null} [status, decoded JSON body, transport error]
	 */
	private function http(string $method, string $url, ?string $authorization, ?array $payload, bool $form = false): array {
		// Checked first only to give a clear message: FreshRSS's client applies the same SSRF policy
		// (internal hosts only if in internal_host_allowlist, IPs pinned against DNS rebinding)
		$resolve = FreshRSS_http_Util::getCurlResolveInfo($url);
		if ($resolve === null) {
			return [0, [], 'internal address blocked; an admin must add host:port to internal_host_allowlist'];
		}
		if ($resolve === false) {
			return [0, [], 'host could not be resolved'];
		}
		$headers = ['Accept: application/json'];
		if ($authorization !== null) {
			$headers[] = 'Authorization: ' . $authorization;
		}
		$opts = [
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_CONNECTTIMEOUT => self::HTTP_CONNECT_TIMEOUT,
			CURLOPT_MAXREDIRS => 0,	// No redirects: an API answering with one is misconfigured
		];
		if ($payload !== null && $form) {
			$headers[] = 'Content-Type: application/x-www-form-urlencoded';
			$opts[CURLOPT_POSTFIELDS] = http_build_query($payload);
		} elseif ($payload !== null) {
			$headers[] = 'Content-Type: application/json';
			$opts[CURLOPT_POSTFIELDS] = $payload === [] ? '' : json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		}
		$opts[CURLOPT_HTTPHEADER] = $headers;
		// FreshRSS's HTTP client: also applies the instance's proxy and cURL settings, and http/https only
		$r = FreshRSS_http_Util::httpGet($url, null, 'json', ['timeout' => self::HTTP_TIMEOUT], $opts);
		$status = (int)$r['status'];
		if ($status <= 0) {
			return [0, [], $r['error'] !== '' ? $r['error'] : ($status === -429 ? 'rate limited by the service, will retry later' : 'request failed')];
		}
		$decoded = json_decode($r['body'], true);
		return [$status, is_array($decoded) ? $decoded : [], null];
	}
}
