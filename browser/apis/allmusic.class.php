<?php

class allmusic extends cache_handler {

	protected const ERROR_TOKEN = 'error_allmusic';

	private const ALLMUSIC_HEADERS = [
		'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
		'Accept-Encoding: gzip, deflate, br, zstd',
		'Accept-Language: en-GB,en;q=0.5',
		'Cache-Control: no-cache',
		'Pragma: no-cache',
		'Priority: u=0, i',
		'Sec-Ch-Ua: "Chromium";v="148", "Brave";v="148", "Not/A)Brand";v="99"',
		'Sec-Ch-Ua-Mobile: ?0',
		'Sec-Ch-Ua-Platform: "Linux"',
		'Sec-Fetch-Dest: document',
		'Sec-Fetch-Mode: navigate',
		'Sec-Fetch-Site: same-origin',
		'Sec-Fetch-User: ?1',
		'Sec-Gpc: 1',
		'Upgrade-Insecure-Requests: 1',
	];

	private const ALLMUSIC_USERAGENT = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36';

	public function __construct() {
		parent::__construct([
			'header' => self::ALLMUSIC_HEADERS,
			'cache' => 'allmusic',
			'useragent' => self::ALLMUSIC_USERAGENT
		]);
	}

	private function request($url) {
		$this->set_url($url);
		return $this->get_cache_data(false);
	}

	private function respond($r) {
		if ($r === null) {
			$this->output_response(
				'',
				404,
				'application/json'
			);
		} else {
			$this->output_response($r,$this->get_status(), $this->get_content_type());
		}
	}

	private function image_respond($r) {
		if ($r === null) {
			$this->output_response(
				'',
				404,
				'application/json'
			);
		} else {
			$this->output_response($r, $this->get_status(), 'text/plain');
		}
	}

	private function scrape($url, $ajax) {
		// Pull the initial page then use the referer and cookies from that
		// response to pull the full bio via a mocked-up ajax request
		$r = null;
		if ($this->request($url)) {
			$new_url = $url.$ajax;
			$headers = self::ALLMUSIC_HEADERS;
			$headers[] = 'Referer: '.$url;
			$this->set_headers($headers);
			if ($this->request($new_url)) {
				$r = $this->get_data();
				$r = str_replace('data-src', 'src', $r);
				$r = preg_replace('/<a href.+?>(.+?)<\/a>/s', '$1', $r);
				$r = str_replace('h2', 'h3', $r);
			} else {
				logger::log('AMBIO', 'biographyAjax failed', $this->get_status());
			}
		} else {
			logger::log('AMBIO', 'Initial download failed');
		}
		return $r;
	}

	public function get_artist_bio($params, $print_data) {
		$this->respond($this->scrape($params['artisturl'], '/biographyAjax'));
	}

	public function get_album_bio($params, $print_data) {
		$this->respond($this->scrape($params['albumurl'], '/reviewAjax'));
	}

	public function get_artist_image($params, $print_data) {
		$this->image_respond($this->scrape_image($params['artisturl']));
	}

	private function scrape_image($url) {
		if ($this->request($url)) {
			$r = $this->get_data();
			$DOM = new DOMDocument;
			try {
				@$DOM->loadHTML($r);
			} catch (ValueError $e) {
				return null;
			}
			logger::log('ALLMUSIC', 'Looking for artistPoster');
			$el = $DOM->getElementById('artistPoster');
			if ($el !== null) {
				logger::log('ALLMUSIC', 'Found artistPoster');
				return $this->get_image($el);
			}
			$els = getElementsByClass($DOM, 'div', 'artistPoster');
			if (count($els) > 0) {
				logger::log('ALLMUSIC', 'Found artistPoster');
				return $this->get_image($els[0]);
			}
		}
		return null;
	}

	private function get_image($e) {
		$link = null;
		$links = $e->GetElementsByTagName('img');
		for ($i = 0; $i < $links->length; $i++) {
			$link = $links->item($i)->getAttribute('src');
			logger::log("AMIMAGE", "Found Image",$link);
		}
		return $link;
	}

}

?>