<?php

class discogs extends cache_handler {

	private const BASE_URL = 'https://api.discogs.com/';

	protected const ERROR_TOKEN = 'discogs_nonsense';
	private const NODATA = "{}";

	private $retval = [
		'artistmeta' => [
			'discogs' => [
				'artistid' => null,
				'possibilities' => []
			]
		],
		'albummeta' => [
			'discogs' => [
				'masterid' => null,
				'releaseid' => null
			]
		],
		'trackmeta' => [
			'discogs' => [
				'masterid' => null,
				'releaseid' => null
			]
		],
		// Don't want to send these back in the above structures because they get sent
		// to updateData() which is recursive and this data is complex.
		'metadata' => [
			'artist' => [],
			'album' => [
				'release' => null,
				'master' => null
			],
			'track' => [
				'release' => null,
				'master' => null
			]
		]
	];

	public function __construct() {
		parent::__construct([
			'cache' => 'discogs'
		]);
	}

	private function request($url, $print_data) {
		$this->set_url($url);
		if (($result = $this->get_cache_data($print_data)) !== false) {
			$result = $this->get_data();
		}
		return $result;
	}

	protected function check_return_code() {
		// We must throttle requests to 1 per second, according to the terms of use
		if ($this->get_cache_status() === false)
			$this->timer = time();
	}

	private function create_url($uri, $params) {
		if (array_key_exists('id', $params)) {
			unset($params['id']);
		}
		$params['key'] = 'qmBviLdmIHhnxXkzWLHR';
		$params['secret'] = 'KAtjSjsJJlfQjdCXUrnbyXAltXDfelaV';
		return self::BASE_URL.$uri.'?'.http_build_query($params);
	}

	private function mungeartist($artist) {
		$artist = preg_replace('/\(\d+\)$/', '', $artist);
		$bits = explode(' ', $artist);
		$pf = array_map('strtolower', prefs::get_pref('nosortprefixes'));
		if (in_array(strtolower($bits[0]), $pf)) {
			array_shift($bits);
		}
		$artist = implode(' ', $bits);
		$artist = preg_replace('/ featuring .+$/i', '', $artist);
		$artist = preg_replace('/ feat\. .+$/i', '', $artist);
		return $artist;
	}

	private function find_id($link) {
		$poo = preg_match('/[masters*|releases*|artists*]\/(\d+)/', $link, $matches);
		if ($poo) {
			return $matches[1];
		} else {
			return null;
		}
	}

	public function verify_data($params, $print_data) {

		// logger::debug('DISCOGS', 'PARAMS', print_r($params, true));

		if ($params['artist']['name'] == '' && $params['album']['artist'] == 'Radio' && $params['track']['name'] == '') {
			$this->output_response(json_encode($this->retval), 200, JSON_TYPE);
			exit(0);
		}

		if ($params['artist']['artistlink'] == null) {
			logger::debug('DISCOGS', 'Searching for Artist');
			$this->retval['artistmeta']['discogs']['possibilities'] = $this->artist_search(['q' => $params['artist']['name']]);
			if (count($this->retval['artistmeta']['discogs']['possibilities']) > 0) {
				$params['artist']['artistlink'] = $this->retval['artistmeta']['discogs']['possibilities'][0]['link'];
				logger::debug('DISCOGS', 'Search found Artist Link', $params['artist']['artistlink']);
			}
		}
		if ($params['artist']['artistlink']) {
			$this->retval['artistmeta']['discogs']['artistid'] = $this->find_id($params['artist']['artistlink']);
			logger::debug('DISCOGS', 'Getting Artist Data', $this->retval['artistmeta']['discogs']['artistid']);
			$this->retval['metadata']['artist']['artist_'.$this->retval['artistmeta']['discogs']['artistid']] =
				json_decode(
					$this->artist_getinfo(['id' => $this->retval['artistmeta']['discogs']['artistid']], false),
					true
				);
		}

		if ($params['album']['releaselink'] == null && $params['album']['masterlink'] == null && $params['album']['artist'] != 'Radio') {
			logger::debug('DISCOGS', 'Searching for Album');
			$links = $this->album_search([
				'artist' => $params['album']['artist'],
				'release_title' => $params['album']['name']],
				false
			);
			$params['album']['releaselink'] = $links['releaselink'];
			$params['album']['masterlink'] = $links['masterlink'];
		}

		if ($params['album']['releaselink'] != null) {
			$this->retval['albummeta']['discogs']['releaseid'] = $this->find_id($params['album']['releaselink']);
			logger::debug('DISCOGS', 'Getting Album Release Data', $this->retval['albummeta']['discogs']['releaseid']);
			$this->retval['metadata']['album']['release'] =
				json_decode(
					$this->album_getinfo(['id' => 'releases/'.$this->retval['albummeta']['discogs']['releaseid']], false),
					true
				);
			if ($params['album']['masterlink'] == null &&  array_key_exists('master_id', $this->retval['metadata']['album']['release'])
				&& $this->retval['metadata']['album']['release']['master_id'])
			{
				// If we don't have a master link we can find one from the release link.
				// The master link is more useful to us
				// TODO maybe if we have a master link we don't bother getting the release data
				// because we probably don't use it (check info_discogs.js)
				$params['album']['masterlink'] = 'masters/'.$this->retval['metadata']['album']['release']['master_id'];
				logger::debug('DISCOGS', 'Found Album Master Link from Release Info', $params['album']['masterlink']);
			}
		}

		if ($params['album']['masterlink'] != null) {
			$this->retval['albummeta']['discogs']['masterid'] = $this->find_id($params['album']['masterlink']);
			logger::debug('DISCOGS', 'Getting Album Master Data', $this->retval['albummeta']['discogs']['masterid']);
			$this->retval['metadata']['album']['master'] =
				json_decode(
					$this->album_getinfo(['id' => 'masters/'.$this->retval['albummeta']['discogs']['masterid']], false),
					true
				);
		}


		if ($params['track']['releaselink'] == null && $params['track']['masterlink'] == null) {
			logger::debug('DISCOGS', 'Searching for Track');
			$links = $this->track_search([
				'artist' => $params['track']['artist'],
				'albumartist' => $params['album']['artist'],
				'track' => $params['track']['name']],
				false
			);
			$params['track']['releaselink'] = $links['releaselink'];
			$params['track']['masterlink'] = $links['masterlink'];
		}

		if ($params['track']['releaselink'] != null) {
			$this->retval['trackmeta']['discogs']['releaseid'] = $this->find_id($params['track']['releaselink']);
			logger::debug('DISCOGS', 'Getting Track Release Data', $this->retval['trackmeta']['discogs']['releaseid']);
			$this->retval['metadata']['track']['release'] =
				json_decode(
					$this->album_getinfo(['id' => 'releases/'.$this->retval['trackmeta']['discogs']['releaseid']], false),
					true
				);
			if ($params['track']['masterlink'] == null && $this->retval['metadata']['track']['release']['master_id']) {
				// If we don't have a master link we can find one from the release link.
				// The master link is more useful to us
				// TODO maybe if we have a master link we don't bother getting the release data
				// because we probably don't use it (check info_discogs.js)
				$params['track']['masterlink'] = 'masters/'.$this->retval['metadata']['track']['release']['master_id'];
				logger::debug('DISCOGS', 'Found Track Master Link from Release Info', $params['track']['masterlink']);
			}
		}

		if ($params['track']['masterlink'] != null) {
			$this->retval['trackmeta']['discogs']['masterid'] = $this->find_id($params['track']['masterlink']);
			logger::debug('DISCOGS', 'Getting Track Master Data', $this->retval['trackmeta']['discogs']['masterid']);
			$this->retval['metadata']['track']['master'] =
				json_decode(
					$this->album_getinfo(['id' => 'masters/'.$this->retval['trackmeta']['discogs']['masterid']], false),
					true
				);
		}

		$this->output_response(json_encode($this->retval), null, JSON_TYPE);

	}


	private function artist_search($params) {

		//
		// params:
		//		q 	=> artist name
		//
		$artist_options = [$params['q'], $this->mungeartist($params['q'])];
		$possibilities = [];
		foreach ($artist_options as $aname) {
			$options = [
				'type' => 'artist',
				'q' => $aname
			];
			if ($this->request($this->create_url('database/search', $params), false)) {
				$results = json_decode($this->get_data(), true);
				if ($results['results']) {
					foreach($results['results'] as $result) {
						if ($result['type'] == 'artist' && metaphone_compare($aname, $result['title'], 0)) {
							logger::debug('DISCOGS', 'Search found artist', $result['title']);
							$possibilities[] = [
								'name' 	=> $result['title'],
								'link' 	=> $result['resource_url'],
								'image'	=> $result['thumb']
							];
						}
					}
				}
				if (count($possibilities) > 0)
					break;
			}
		}
		return $possibilities;
	}

	public function artist_getinfo($params, $print_data) {

		//
		// params:
		//		id 	=> artist discogs id
		//

		return $this->request(
			$this->create_url('artists/'.$params['id'], $params),
			$print_data
		);
	}

	public function artist_getreleases($params, $print_data) {

		//
		// params:
		//		id 		=> artist discogs id (or name???)
		//		page 	=> page (for pagination)
		//

		$params['per_page'] = 25;
		return $this->request(
			$this->create_url('artists/'.$params['id'].'/releases', $params),
			$print_data
		);
	}

	public function album_search($params, $print_data) {

		//
		// params:
		//		artist 			=> artist name
		//		release_title 	=> album name
		//

		$retval = ['masterlink' => null, 'releaselink' => null];
		$artist_options = [$params['artist'], $this->mungeartist($params['artist'])];
		foreach ($artist_options as $aname) {
			$options = [
				'type' => 'release',
				'artist' => $aname,
				'release_title' => $params['release_title']
			];
			if ($this->request($this->create_url('database/search', $options), false)) {
				$results = json_decode($this->get_data(), true);
				// logger::debug('DISCOGS', print_r($results, true));
				if ($results['results']) {
					foreach($results['results'] as $result) {
						if ($result['format'] && $result['master_url']) {
							if ($aname == 'Various' && in_array('Compilation', $result['format'])) {
								$retval = $this->albumlink($result);
								break 2;
							} else if (in_array('Album', $result['format']) && metaphone_compare($aname.' - '.$options['release_title'], $result['title'])) {
								$retval = $this->albumlink($result);
								break 2;
							}
						}
					}
				}
			}
		}
		if ($print_data) {
			$this->output_response(json_encode($retval), null, JSON_TYPE);
		} else {
			return $retval;
		}
	}

	private function albumlink($result) {
		$retval = ['masterlink' => null, 'releaselink' => null];
		if ($result['resource_url'])
			$retval['releaselink'] = $result['resource_url'];

		if ($result['master_url'])
			$retval['masterlink'] = $result['master_url'];

		return $retval;

	}

	public function album_getinfo($params, $print_data) {

		//
		// params:
		//		id 		=> album discogs id either masters/12345 or releases/12345
		//

		return $this->request(
			$this->create_url($params['id'], $params),
			$print_data
		);
	}

	public function track_search($params, $print_data) {

		//
		// params:
		//		artist 			=> artist name
		//		albumartist		=> artist name
		//		track 			=> track name
		//
		$retval = ['masterlink' => null, 'releaselink' => null];
		$artist_options = [$params['artist'], $this->mungeartist($params['artist']), $params['albumartist']];

		$this->retval['tracksearch'] = [];

		foreach ($artist_options as $aname) {
			if ($aname == 'Radio')
				continue;

			$options = [
				'type' => 'release',
				'artist' => $aname,
				'track' => $params['track']
			];
			if ($this->request($this->create_url('database/search', $options), false)) {
				$results = json_decode($this->get_data(), true);

				$this->retval['tracksearch'][] = $results;
				if ($results['results']) {
					foreach($results['results'] as $result) {
						// logger::debug('DISCOGS', $result['title'], $aname, $options['track']);
						if ($result['format'] && $result['resource_url'] && metaphone_compare($aname.' - '.$options['track'], $result['title'])) {
							if (in_array('Single', $result['format'])) {
								$retval = $this->albumlink($result);
								break 2;
							}
						}
					}
				}
			}
		}
		if ($print_data) {
			$this->output_response(json_encode($retval), null, JSON_TYPE);
		} else {
			return $retval;
		}
	}

	public function label_getinfo($params, $print_data) {

		//
		// params:
		//		id 		=> label discogs id
		//

		return $this->request(
			$this->create_url('labels/'.$params['id'], $params),
			$print_data
		);
	}

}

?>