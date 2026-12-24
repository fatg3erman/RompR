<?php

include ("getid3/getid3.php");

class lyrics extends cache_handler {

	protected const ERROR_TOKEN = 'lyrics_nonefound';

	private const BASE_URL = "https://lrclib.net/api/get?";

	private $retval = [];

	public function __construct() {
		parent::__construct([
			'cache' => 'lyrics'
		]);
	}

	private function request($url) {
		$this->set_url($url);
		return $this->get_cache_data(false, 1);
	}

	public function get_lyrics($params, $pd) {

		# Always try to get synced lyrics and always prefer local lyrics over LRCLib

		$file = $params['file'];
		unset($params['file']);
		$prefer_synced = prefs::get_pref('prefer_synced_lyrics');

		$this->try_local($file);
		if ($prefer_synced && array_key_exists('syncedLyrics', $this->retval)) {
			logger::log("LYRICS", "Returning synced lyrics from local file");
			$this->from_cache = true;
			$this->finish();
			exit(0);
		}
		if (!$prefer_synced && array_key_exists('plainLyrics', $this->retval)) {
			logger::log("LYRICS", "Returning plain lyrics from local file");
			$this->from_cache = true;
			$this->finish();
			exit(0);
		}

		$url = self::BASE_URL . http_build_query($params);
		$retries = 5;
		while ($retries > 0 && !$this->request($url)) {
			if ($this->get_status() == 429 || $this->get_status() == 503 || $this->get_status() == 500) {
				logger::warn("LYRICS", "Rate Limit Exceeded or server too busy");
				$delay = $this->get_header('retry-after');
				if ($delay === false)
					$delay = 3;
				sleep($delay + ($delay * (rand(1, 60)/100)));
				$retries--;
			} else {
				$retries = 0;
			}
		}

		if ($this->get_status() == 200) {
			$lyrics = json_decode($this->get_data(), true);
			if (isset($lyrics['syncedLyrics']) && !isset($this->retval['syncedLyrics'])) {
				logger::log("LYRICS", "Returning synced lyrics from LRCLib");
				$this->retval['syncedLyrics'] = $this->parse_synced($lyrics['syncedLyrics']);
			}
			if (isset($lyrics['plainLyrics']) && !isset($this->retval['plainLyrics'])) {
				logger::log("LYRICS", "Returning plain lyrics from LRCLib");
				$this->retval['plainLyrics'] = $lyrics['plainLyrics'];
			}
			if (array_key_exists('instrumental', $lyrics) && $lyrics['instrumental']) {
				$this->retval['instrumental'] = true;
			}
		} else if ($this->get_content_type() == 'application/json') {
			$lyrics = json_decode($this->get_data(), true);
			if (array_key_exists('message', $lyrics)) {
				$this->retval = $this->format_error_return_value($lyrics['message']);
			}
		}
		if (count($this->retval) == 0) {
			$this->retval = '';
		}
		$this->finish();
	}

	private function finish() {
		$this->output_response(json_encode($this->retval), $this->get_status(), 'application/json');
	}

	private function parse_synced($lyrics) {
		$la = explode("\n", $lyrics);
		$nl = [];
		foreach ($la as $l) {
			# [02:48.12] A dream of sweet illusion
			if (preg_match('/\[(\d+):(\d+\.\d+)\]\s*(.+)*$/', $l, $matches)) {
				$mins = $matches[1];
				$secs = $matches[2];
				$line = (count($matches) > 3) ? $matches[3] : "";
				$nl[] = [
					'time' => ($mins*60) + $secs,
					'line' => $line
				];
			} else {
				logger::warn("LYRICS", "Could not parse", $l);
			}
		}
		return $nl;
	}

	private function try_local($file) {
		$fname = rawurldecode($file);
		$fname = preg_replace('/local:track:/','',$fname);
		$fname = preg_replace('#file://#','',$fname);
		$fname = 'prefs/MusicFolders/'.$fname;
		logger::mark("LYRICS", "Looking for lyrics in",$fname);
		$result = $this->read_tags($fname);
		if ($result != null) {
			if (preg_match('/\[(\d+):(\d+\.\d+)\]/', $result)) {
				logger::log('LYRICS', 'Found synced lyrics in file');
				$this->retval = ['syncedLyrics' => $this->parse_synced($result), 'instrumental' => false];
			} else {
				logger::log('LYRICS', 'Found plain lyrics in file');
				$this->retval = ['plainLyrics' => $result, 'instrumental' => false];
			}
		}
	}

	private function read_tags($fname) {
		$retval = null;
		if (file_exists($fname)) {
			logger::log("LYRICS", "    File Exists");
			$getID3 = new getID3;
			$tags = $getID3->analyze($fname);
			getid3_lib::CopyTagsToComments($tags);
			if (array_key_exists('comments', $tags) &&
					array_key_exists('lyrics', $tags['comments'])) {
				$retval = $tags['comments']['lyrics'][0];
			} else if (array_key_exists('comments', $tags) &&
						array_key_exists('unsynchronised_lyric', $tags['comments'])) {
				$retval = $tags['comments']['unsynchronised_lyric'][0];
			} else if (array_key_exists('quicktime', $tags) &&
						array_key_exists('moov', $tags['quicktime']) &&
						array_key_exists('subatoms', $tags['quicktime']['moov'])) {
				$retval = $this->read_apple_awfulness($tags['quicktime']['moov']['subatoms']);
			}
		}
		return $retval;

	}

	private function read_apple_awfulness($a) {
		// Whoever came up with this was on something.
		// All we want to do is read some metadata...
		// why do you have to store it in such a horrible, horrible, way?
		foreach ($a as $atom) {
			if (array_key_exists('name', $atom)) {
				if (preg_match('/lyr$/', $atom['name'])) {
					return preg_replace( '/^.*?data/', '', $atom['data']);
				}
			}
			if (array_key_exists('subatoms', $atom)) {
				return $this->read_apple_awfulness($atom['subatoms']);
			}
		}
		return null;
	}

}

?>