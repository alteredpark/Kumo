<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/KumoStash.php';
require_once __DIR__ . '/lib/KumoReader.php';
require_once __DIR__ . '/lib/KumoIcons.php';

/**
 * KumoMods: a set of FreshRSS add-ons, each switched on separately on the settings page (all off by default).
 *
 * - KumoStash (lib/KumoStash.php): sends starred articles to Karakeep, Linkwarden, Linkding or a webhook.
 * - KumoReader (lib/KumoReader.php): drops YouTube Shorts, video chapters, pausing videos, date and icon columns.
 * - KumoIcons (lib/KumoIcons.php): refreshes ageing feed icons after scheduled refreshes (administrators only).
 */
final class KumoModsExtension extends Minz_Extension
{
	use KumoStash;
	use KumoReader;
	use KumoIcons;

	/** Feature switches: config key => switched on by default */
	public const FEATURES = [
		'stash' => false,
		'reader_shorts' => false,
		'reader_chapters' => false,
		'reader_pause' => false,
		'reader_dates' => false,
		'reader_columns' => false,
		'icons' => false,
	];

	// KumoStash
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
		'webhook' => ['Webhook', false, 'webhook_url', 'webhook_token', false],
	];

	// KumoReader
	private const READER_CACHE_FILE = 'shorts-cache.json';
	private const READER_CACHE_MAX = 5000;
	private const READER_ID_RE = '[A-Za-z0-9_-]{11}';
	/** Shorts can be up to 3 minutes long (YouTube, since 2024-10-15) */
	private const READER_SHORT_MAX_SECONDS = 180;

	// KumoIcons
	/** Younger than the 15 days at which f.php starts refreshing on request */
	private const ICONS_MAX_AGE_DAYS = 12;
	/** Per run, so a scheduled refresh is not held up for long */
	private const ICONS_MAX_PER_RUN = 20;
	private const ICONS_BUDGET_SECONDS = 30.0;
	/** A feed with no icon yet whose download failed is tried again after a day, not on every run */
	private const ICONS_NO_ICON_RETRY_SECONDS = 86400;
	private const ICONS_FAILURES_FILE = CACHE_PATH . '/kumoicons.json';

	/** Values exposed to configure.phtml
	 * @var array<string,mixed> */
	public array $v = [];

	#[\Override]
	public function init(): void {
		parent::init();
		$this->registerTranslates();

		// "KumoStash" entry for the Share menu: sends one article now, without starring it
		$this->registerController('kumoMods');
		$this->registerViews();
		FreshRSS_Share::register([
			'type' => 'kumostash',
			'url' => Minz_Url::display(['c' => 'kumoMods', 'a' => 'send'], 'php') . '&id=~ID~',
			'transform' => [],
			'form' => 'simple',
			'method' => 'GET',
			'HTMLtag' => 'button',
		]);
		Minz_View::appendScript($this->getFileUrl('kumo-stash.js'));	// the Share button works (and explains itself) even when KumoStash is off

		if ($this->flag('stash', false)) {
			$this->stashInit();
		}
		$this->readerInit();
		if ($this->flag('icons', false) && $this->isAdmin()) {
			$this->iconsInit();
		}
	}

	private function flag(string $key, bool $default): bool {
		return $this->getUserConfigurationBool($key) ?? $default;
	}

	/** KumoIcons works on the whole instance, so it only runs for administrators */
	private function isAdmin(): bool {
		return FreshRSS_Context::hasUserConf() && FreshRSS_Context::userConf()->is_admin;
	}

	#[\Override]
	public function handleConfigureAction(): void {
		$this->registerTranslates();

		if (Minz_Request::isPost()) {
			if (FreshRSS_Auth::requestReauth()) {
				return;
			}
			foreach (self::FEATURES as $key => $default) {
				if ($key === 'icons' && !$this->isAdmin()) {
					continue;
				}
				$this->setUserConfigurationValue($key, Minz_Request::paramBoolean($key));
			}
			$this->stashHandlePost();
		}

		$v = $this->stashValues();
		foreach (self::FEATURES as $key => $default) {
			$v[$key] = $this->flag($key, $default);
		}
		$v['is_admin'] = $this->isAdmin();
		$this->v = $v;
	}
}
