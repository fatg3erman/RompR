<?php

class lastfm extends cache_handler {

	private const BASE_URL = 'https://ws.audioscrobbler.com/2.0/';
	private const LOCK = "15f7532dff0b8d84635c757f9f18aaa3";
	private const DOOR = "3ddf4cb9937e015ca4f30296a918a2b0";

	private const LASTFM_FATAL_ERRORS = [4, 9,10, 14, 24, 6];

	protected const ERROR_TOKEN = 'lastfm_error';

	protected $throttle_time = 0.01;

	private const RATE_LIMIT_TIME = 60;
	private $rate_limit_timer = 0;
	private $is_logged_in = false;
	private $user = "";

	public function __construct() {
		parent::__construct([
			'cache' => 'lastfm'
		]);
		$this->is_logged_in = prefs::get_pref('lastfm_logged_in');
		$this->user = prefs::get_pref('lastfm_user');
	}

	//
	// signed_request and get_request can be used directly as methods
	// because there's rarely any need for a specific method for last.fm
	// stuff given that lastfm.js already has them. Some specific methods
	// are provided below for convenience when calling from PHP code
	//

	public function signed_request($params, $print_data, $auth = true) {
		$opts = [
			'api_key' => self::LOCK,
		];
		if ($auth) {
			$opts['sk'] = prefs::get_pref('lastfm_session_key');
		}

		foreach ($params as $k => $v) {
			$opts[$k] = mb_convert_encoding($v, "UTF-8", "auto");
		}

		$keys = array_keys($opts);
		sort($keys);
		$sig = '';
		foreach ($keys as $k) {
			$sig .= $k.$opts[$k];
		}
		$opts['api_sig'] = md5($sig.self::DOOR);
		$opts['format'] = 'json';
		$this->set_url(self::BASE_URL);
		$this->set_postfields($opts);
		if (($result = $this->get_no_cache_data($print_data)) !== false) {
			$result = $this->get_data();
		}
		return $result;
	}

	public function get_request($params, $print_data) {
		$this->set_postfields(null);
		$params['api_key'] = self::LOCK;
		$params['format'] = 'json';
		$this->set_url(self::BASE_URL.'?'.http_build_query($params));
		if (($result = $this->get_cache_data($print_data)) !== false) {
			$result = $this->get_data();
		}
		return $result;
	}

	public function no_cache_get_request($params, $print_data) {
		$this->set_postfields(null);
		$params['api_key'] = self::LOCK;
		$params['format'] = 'json';
		$this->set_url(self::BASE_URL.'?'.http_build_query($params));
		if (($result = $this->get_no_cache_data($print_data)) !== false) {
			$result = $this->get_data();
		}
		return $result;
	}

	protected function check_return_code() {
		$retval = false;
		if ($this->rate_limit_timer > 0) {
			if (time() > $this->rate_limit_timer + self::RATE_LIMIT_TIME) {
				$this->rate_limit_timer = 0;
				$this->throttle_time = 0.25;
			}
		}
		if ($this->get_content_type() == JSON_TYPE) {
			$t = json_decode($this->get_data(), true);
			if (array_key_exists('error', $t)) {
				if ($t['error'] == 29) {
					logger::warn('LASTFM', "Rate limit exceeded");
					$this->rate_limit_timer = time();
					$this->throttle_time += 1;
				} else if (in_array($t['error'], self::LASTFM_FATAL_ERRORS)) {
					logger::warn("LASTDM", "LastFM Error Code", $t['error']);
					$retval = true;;
				}
			}
		}
		$this->timer = time();
		return $retval;
	}

	//
	// Convenince Methods below. These are for use direct from other PHP components.
	// The javascript calls get_reuqest directly because it's just easier that way.
	//

	public function scrobble($params, $print_data) {

		//
		// params:
		//		timestamp
		//		track
		//		artist
		//		album
		//		[albumArtist]
		//

		$params['method'] = 'track.scrobble';
		return $this->signed_request($params, $print_data);
	}

	public function update_nowplaying($params, $print_data) {

		//
		// params:
		//		timestamp
		//		track
		//		artist
		//		album
		//

		$params['method'] = 'track.updateNowPlaying';
		return $this->signed_request($params, $print_data);
	}

	public function album_getinfo($params, $print_data) {

		//
		// params:
		//		album
		//		artist
		//		[username]
		//		[lang]
		//		[autocorrect] (1/0)
		//

		$params['method'] = 'album.getInfo';
		return $this->get_request($params, $print_data);
	}

	public function get_recent_tracks($params) {

		//
		// params:
		//		limit: int
		//		from: timestamp to start from (UNIX)
		//		extended: 1 or 0
		//		page: page number
		//

		$params['method'] = 'user.getRecentTracks';
		$params['user'] = $this->user;
		if (($data = $this->no_cache_get_request($params, false)) !== false) {
			$decoded = json_decode($data, true);
			if (array_key_exists('recenttracks', $decoded) &&
				array_key_exists('track', $decoded['recenttracks']))
			{
				if (array_key_exists('artist', $decoded['recenttracks']['track'])) {
					// If theres' only one, Last.FM doesn't return an array.....
					return [$decoded['recenttracks']['track']];
				} else {
					return $decoded['recenttracks']['track'];
				}
			}
		}
		return [];

	}

	public function user_get_top_tracks($params) {
		//
		// params:
		//		period: valid value fo period - eg 7day
		//		page: page to get (starts at 1)

		logger::info('LFMTOPTRACKS', 'Getting page',$params['page'],'for period',$params['period']);
		$retval = [];
		$params['method'] = 'user.getTopTracks';
		$params['user'] = $this->user;
		$params['limit'] = 100;
		if (($data = $this->no_cache_get_request($params, false)) !== false) {
			$retval = json_decode($data, true);
		}
		return $retval;
	}

	public function user_get_top_artists($params) {
		//
		// params:
		//		period: valid value fo period - eg 7day
		//		page: page to get (starts at 1)

		logger::info('LFMTOPARTISTS', 'Getting page',$params['page'],'for period',$params['period']);
		$retval = [];
		$params['method'] = 'user.getTopArtists';
		$params['user'] = $this->user;
		$params['limit'] = 100;
		if (($data = $this->no_cache_get_request($params, false)) !== false) {
			$retval = json_decode($data, true);
		}
		return $retval;
	}

	public function track_get_similar($params) {
		//
		// params:
		//		track: Track Title
		//		artist: Artist name
		//		limit: Max number of tracks to return

		logger::info('LFMGETSIMILAR', 'Getting similar tracks for',$params['artist'],$params['track']);
		$retval = [];
		$params['method'] = 'track.getSimilar';
		if (($data = $this->get_request($params, false)) !== false) {
			$retval = json_decode($data, true);
		}
		return $retval;
	}

	public function artist_get_similar($params) {
		//
		// params:
		//		artist: Artist name
		//		limit: Max number of tracks to return
		logger::info('LFMGETSIMILAR', 'Getting similar artists for',$params['artist']);
		$retval = [];
		$params['method'] = 'artist.getSimilar';
		if (($data = self::get_request($params, false)) !== false) {
			$retval = json_decode($data, true);
		}
		return $retval;
	}

	//
	// Only for use by the UI for logging in
	//

	public function start_login($params, $print_data) {
		$params['method'] = 'auth.getToken';
		unset($params['cache']);
		if (($data = self::signed_request($params, false, false)) !== false) {
			$d = json_decode($data, true);
			if (array_key_exists('token', $d)) {
				$this->output_response(json_encode([
						'url' => 'http://www.last.fm/api/auth/?api_key='.self::LOCK.'&token='.$d['token'],
						'token' => $d['token']]),
					null,
					JSON_TYPE
				);
			} else {
				$this->output_response($d, 401);
			}
		} else {
			$this->output_response('');
		}
	}

	public function get_session($params, $print_data) {
		$params['method'] = 'auth.getSession';
		return $this->signed_request($params, $print_data, false);
	}

}