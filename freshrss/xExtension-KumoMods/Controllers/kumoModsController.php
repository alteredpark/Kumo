<?php

declare(strict_types=1);

/** View model for the Share menu action: carries the JSON result */
final class KumoModsView extends FreshRSS_View {
	/** @var array{good:bool,message:string} */
	public array $result = ['good' => false, 'message' => ''];
}

/**
 * Share menu → KumoStash: sends one article to every ticked service.
 * POST only; FreshRSS rejects any POST without a valid CSRF token before it gets here.
 */
final class FreshExtension_kumoMods_Controller extends Minz_ActionController {
	/**
	 * @var KumoModsView
	 * @phpstan-ignore property.phpDocType
	 */
	protected $view;

	public function __construct() {
		parent::__construct(KumoModsView::class);
	}

	public function sendAction(): void {
		$this->view->_layout(null);
		header('Content-Type: application/json; charset=UTF-8');
		$extension = Minz_ExtensionManager::findExtension('KumoMods');
		if (!Minz_Request::isPost() || !FreshRSS_Auth::hasAccess() || !($extension instanceof KumoModsExtension)) {
			$this->view->result = ['good' => false, 'message' => _t('feedback.access.denied')];
			return;
		}
		$this->view->result = $extension->sendNow(Minz_Request::paramString('id', plaintext: true));
	}
}
