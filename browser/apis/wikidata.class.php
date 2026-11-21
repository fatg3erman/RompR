<?php

class wikidata extends cache_handler {

	const BASE_URL = 'https://www.wikidata.org/wiki/Special:EntityData/';

	private $retval = [
		'wikipedia' => null,
		'allmusic' => null,
		'discogs' => [
			'artist' => null,
			'release' => null,
			'master' => null
		],
		'spotify' => [
			'artist' => null,
			'album' => null,
			'track' => null
		]
	];

	public function __construct() {
		parent::__construct([
			'cache' => 'wikidata'
		]);
	}

	private function request($url) {
		$this->set_url($url);
		return $this->get_cache_data(false);
	}

	private function create_url($entity) {
		return  static::BASE_URL.$entity.'.json';
	}

	public function get_links($entity, $type, $language) {

		if ($this->request($this->create_url($entity))) {
			$this->decode_data($this->get_data(), $entity, $language);
		}

		return $this->retval;
	}

	private function decode_data($json, $entity, $language) {

		$wikilinks = [
			'user' => null,
			'english' => null,
			'anything' => null
		];

		$data = json_decode($json, true);

		if (is_array($data)
			&& array_key_exists('entities', $data)
			&& array_key_exists($entity, $data['entities'])
		) {

			if (array_key_exists('sitelinks', $data['entities'][$entity])) {
				foreach ($data['entities'][$entity]['sitelinks'] as $link) {
					if (array_key_exists('url', $link)) {
						if (preg_match('/https*:\/\/'.$language.'/', $link['url'])) {
							$wikilinks['user'] = $link['url'];
						} else if (preg_match('/en\.wikipedia\.org/', $link['url'])) {
							$wikilinks['english'] = $link['url'];
						} else {
							$wikilinks['anything'] = $link['url'];
						}
					}
				}
				$this->retval['wikipedia'] = $this->find_first_non_null($wikilinks);
			}

			// Most of these seem to be scraped from MusicBrainz anyway, but ya never know.
			// We've got the data, why not check it.
			if (array_key_exists('claims', $data['entities'][$entity])) {
				foreach ($data['entities'][$entity]['claims'] as $property => $claim) {
					switch ($property) {
						case 'P1728':
							// AllMusic Artist link
							$this->retval['allmusic'] = 'https://www.allmusic.com/artist/'.$claim[0]['mainsnak']['datavalue']['value'];
							logger::debug('WIKIDATA', 'Allmusic Artist Link', $this->retval['allmusic']);
							break;

						case 'P1953':
							// Discogs Artist ID
							$this->retval['discogs']['artist'] = 'https://www.discogs.com/artist/'.$claim[0]['mainsnak']['datavalue']['value'];
							logger::debug('WIKIDATA', 'Discogs Artist Link', $this->retval['discogs']['artist']);
							break;

						case 'P1954':
							// Discogs Master ID
							$this->retval['discogs']['master'] = 'https://www.discogs.com/release/'.$claim[0]['mainsnak']['datavalue']['value'];
							logger::debug('WIKIDATA', 'Discogs Master Link', $this->retval['discogs']['master']);
							break;

						case 'P2206':
							// Discogs Release ID
							$this->retval['discogs']['release'] = 'https://www.discogs.com/master/'.$claim[0]['mainsnak']['datavalue']['value'];
							logger::debug('WIKIDATA', 'Discogs Release Link', $this->retval['discogs']['release']);
							break;

						case 'P1902':
							// Spotify Artist ID
							$this->retval['spotify']['artist'] = $claim[0]['mainsnak']['datavalue']['value'];
							logger::debug('WIKIDATA', 'Spotify Artist ID', $this->retval['spotify']['artist']);
							break;

						case 'P2205':
							// Spotify Album ID
							$this->retval['spotify']['album'] = $claim[0]['mainsnak']['datavalue']['value'];
							logger::debug('WIKIDATA', 'Spotify Album ID', $this->retval['spotify']['album']);
							break;

						case 'P2207':
							// Spotify Track ID
							$this->retval['spotify']['track'] = $claim[0]['mainsnak']['datavalue']['value'];
							logger::debug('WIKIDATA', 'Spotify Track ID', $this->retval['spotify']['track']);
							break;
					}
				}
			}
		}
	}

	private function find_first_non_null($w) {
		foreach ($w as $k => $v) {
			if ($v !== null) {
				logger::debug('WIKIDATA', 'Wikipedia Link',$k,$v);
				return $v;
			}
		}
		return null;
	}

}

?>