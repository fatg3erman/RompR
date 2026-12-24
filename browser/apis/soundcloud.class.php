<?php

class soundcloud extends cache_handler {

	protected const ERROR_TOKEN = 'error_soundcloud';

	private const BASE_URL = 'https://api.soundcloud.com/';
	private const ID_THING = '?client_id=6f43d0d67acd6635273ffd6eeed302aa';

	public function __construct() {
		parent::__construct([
			'cache' => 'soundcloud'
		]);
	}

	private function request($url, $print_data) {
		$this->set_url($url);
		return $this->get_cache_data($print_data);
	}

	public function track_info($params, $print_data) {

		//
		// params:
		//		trackid 	=> id of track to get info for
		//

		$url = static::BASE_URL.'tracks/'.$params['trackid'].'.json';
		return $this->request($url, $print_data);
	}

	public function user_info($params, $print_data) {

		//
		// params:
		//		userid 		=> id of user to get info for
		//

		$url = soundcloud::BASE_URL.'users/'.$params['userid'].'.json';
		return $this->request($url, $print_data);
	}

}

?>