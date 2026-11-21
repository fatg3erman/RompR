<?php

class brave extends cache_handler {

	private const BASE_URL = 'https://api.search.brave.com/res/v1/';
	protected const ERROR_TOKEN = 'albumart_googleproblem';

	public function __construct() {
		parent::__construct([
			'header' => [
				'X-Subscription-Token: '.prefs::get_pref('brave_api_key'),
				"Accept: application/json",
				"Accept-Encoding: gzip"
			],
			'cache' => 'brave'
		]);
	}

	private function request($url, $print_data) {
		if (prefs::get_pref('brave_api_key') != '') {
			$this->set_url($url);
			$retval = $this->get_cache_data($print_data);
		} else {
			if ($print_data) {
				$this->output_response(
					json_encode(['error' => language::gettext("albumart_noapikey")]),
					401,
					JSON_TYPE
				);
			}
			$retval = false;
		}
		return $retval;
	}

	public function image_search($params, $print_data) {

		//
		// params:
		//		q 		=> term to search for
		//

		$url = self::BASE_URL.'images/search';
		$params['count'] = 50;
		$params['safesearch'] = 'off';
		$params['spellcheck'] = 'false';
		$url .= '?'.http_build_query($params);
		logger::log('BRAVESEARCH', $url);
		// Note - when $print_data is true, the return value from here is irrelevant.
		if ($this->request($url, $print_data)) {
			return $this->get_data();
		} else {
			return false;
		}
	}
}

?>