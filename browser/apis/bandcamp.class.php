<?php

class bandcamp extends cache_handler  {

	private const BASE_URL = "https://bandcamp.com/api";
	private const IMAGE_BASE = "https://f4.bcbits.com/img/";
	protected const ERROR_TOKEN = 'bandcamp_error';

	public function __construct() {
		parent::__construct([
			'cache' => 'bandcamp'
		]);
	}

	private function request($url, $data = null) {
		$this->set_url($url);
		$this->set_jsondata($data);
		return $this->get_cache_data(false);
	}

	private function nothing() {
		$this->output_response('', 404, null);
		exit(0);
	}

	public function get_artist($params, $pd) {
		$retval = [
			'band_id' => null,
			'albums' => []
		];

		if (strpos($params['albumuri'], 'bandcamp:album:') === 0) {
			$album = str_replace('bandcamp:album:', '', $params['albumuri']);
			list($band_id, $album_id) = explode('-', $album);
			logger::log('BANDCAMP', 'Got artist id', $band_id, 'from album URI');
			$retval['band_id'] = $band_id;
		}

		$an = $params['artistname'];
		$params = ['q' => $an];
		$url = self::BASE_URL . "/fuzzysearch/1/app_autocomplete?" .http_build_query($params);
		if ($this->request($url)) {
			$search_result = json_decode($this->get_data(), true);
			if (array_key_exists('results', $search_result)) {
				foreach ($search_result['results'] as $r) {
					if ($r['type'] == 'b') {
						if ($retval['band_id'] !== null) {
							$match = ($r['id'] == $retval['band_id']);
						} else {
							$match = metaphone_compare($an, $r['name'], 0);
						}
						if ($match) {
							$retval['band_id'] = $r['id'];
							$retval['image'] = preg_replace('/_\d+\.jpg/', '_10.jpg', $r['img']);
							$retval['external_urls'] = ['bandcamp' => $r['url']];
							$retval['name'] = $r['name'];
							$retval['location'] = $r['location'];
							$retval['genre'] = $r['genre_name'];
							$retval['tags'] = $r['tag_names'];
							break;
						}
					}
				}
			}
		}

		if ($retval['band_id'] == null) {
			$this->nothing();
		}

		$url = self::BASE_URL . "/mobile/24/band_details";
		$data = ["band_id" => $retval['band_id']];
		if ($this->request($url, $data)) {
			$artist_result = json_decode($this->get_data(), true);
			if (isset($deets['error'])) {
				logger::warn('BANDCAMP', 'Artist Error', $artist_result['error_message']);
			} else {
				$retval['shows'] = array_key_exists('shows', $artist_result) ? $artist_result['shows'] : [];
				$retval['sites'] = array_key_exists('sites', $artist_result) ? $artist_result['sites'] : [];
				$retval['bio'] = array_key_exists('bio', $artist_result) ? $artist_result['bio'] : "";
				if (array_key_exists('discography', $artist_result)) {
					foreach ($artist_result['discography'] as $d) {
						logger::log("BANDCAMP", "Found albums");
						if ($d['item_type'] == 'album') {
							$m = preg_match('/ (\d\d\d\d) /', $d['release_date'], $matches);
							$date = ($m) ? $matches[1] : null;
							$retval['albums'][] = [
								'name' => $d['title'],
								'id' => $d['band_id'] . '-' . $d['item_id'],
								'uri' => 'bandcamp:album:'.$d['band_id'] . '-' . $d['item_id'],
								'artists' => [['name' => $d['band_name']]],
								'images' => [[
									'url' => self::IMAGE_BASE . 'a' . $d['art_id'] . '_5.jpg',
									'width' => 700
								]],
								'domain' => 'bandcamp',
								'date' => $date
							];
						}
					}
				}
			}
		}
		$this->output_response(json_encode($retval), $this->get_status(), JSON_TYPE);
	}

	public function get_album_details($params, $pd) {
		list($band_id, $album_id) = explode('-', $params['albumid']);
		$p = ['band_id' => $band_id, 'tralbum_type' => 'a', 'tralbum_id' => $album_id];
		$url = self::BASE_URL . '/mobile/24/tralbum_details?' . http_build_query($p);
		if ($this->request($url)) {
			$deets = json_decode($this->get_data(), true);
			if (isset($deets['error'])) {
				$retval = $this->format_error_return_value($deets['error_message']);
			} else {
				$retval = [
					'external_url' => array_key_exists('bandcamp_url', $deets) ? $deets['bandcamp_url'] : null,
					'link_title' => language::gettext('label_viewbc') ,
					'id' => $band_id.'-'.$album_id,
					'tracks' => ['items' => []]
				];
				if (array_key_exists('art_id', $deets)) {
					$retval['images'] = [[
						'url' => self::IMAGE_BASE . 'a' . $deets['art_id'] . '_10.jpg',
						'width' => 1200
					]];
				}
				if (array_key_exists('tracks', $deets)) {
					foreach ($deets['tracks'] as $d) {
						$retval['tracks']['items'][] = [
							'uri' => 'bandcamp:track:'.$d['band_id'] . '-' . $d['album_id']. '-' . $d['track_id'],
							'name' => $d['title'],
							'track_number' => $d['track_num'],
							'duration_ms' => $d['duration'] * 1000,
							'artists' => [['name' => $d['band_name']]]
						];
					}
				}
			}
			return $retval;
		}
		return [];
	}

	public function get_album($params, $pd) {
		$retval = $this->get_album_details($params, false);
		$this->output_response(json_encode($retval), null, JSON_TYPE);
	}

}

?>