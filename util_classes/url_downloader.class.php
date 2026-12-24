<?php

class url_downloader {

	//--------------------------------------------------------------------------------------------------
	//
	// Class for downloading arbitrary internet content
	//
	// options:
	//		usergant 			User Agent string
	//		timeout 			download timeout
	//		connection_timeout 	try for this long to connect
	//		url 				URL to download
	//		header 				HTTP header fields, array('Header Name: Value', 'Header Name: Value' ... )
	//		postfields 			HTTP POST data
	//		cache 				Which cache dir to use under prefs/jsoncache
	//
	//--------------------------------------------------------------------------------------------------

	private $default_options = array(
		'useragent' => ROMPR_IDSTRING,
		'timeout' => 120,
		'connection_timeout' => 60,
		'url' => '',
		'header' => null,
		'postfields' => null,
		'jsondata' => null,
		'cache' => null,
	);

	private $ch;
	private $headerarray;
	private $content;
	private $info;
	private $cookies;

	protected $file;
	protected $from_cache;
	protected $options;

	public function __construct($options) {
		$this->options = array_merge($this->default_options, $options);
		$this->ch = curl_init();
		curl_setopt($this->ch, CURLOPT_ENCODING, '');
		if ($this->options['useragent']) {
			curl_setopt($this->ch, CURLOPT_USERAGENT, $this->options['useragent']);
		}
		curl_setopt($this->ch, CURLOPT_TRANSFER_ENCODING, 1);
		curl_setopt($this->ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($this->ch, CURLOPT_TIMEOUT, $this->options['timeout']);
		curl_setopt($this->ch, CURLOPT_CONNECTTIMEOUT, $this->options['connection_timeout']);
		if (prefs::get_pref('proxy_host') != "") {
			curl_setopt($this->ch, CURLOPT_PROXY, prefs::get_pref('proxy_host'));
		}
		if (prefs::get_pref('proxy_user') != "" && prefs::get_pref('proxy_password') != "") {
			curl_setopt($this->ch, CURLOPT_PROXYUSERPWD, prefs::get_pref('proxy_user').':'.prefs::get_pref('proxy_password'));
		}
		curl_setopt($this->ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($this->ch, CURLOPT_HEADERFUNCTION, [$this, 'handle_headers']);
	}

	private function init_request() {
		if ($this->options['header']) {
			curl_setopt($this->ch, CURLOPT_HTTPHEADER, $this->options['header']);
		}
		if (is_array($this->options['postfields']) && count($this->options['postfields']) > 0) {
			$fields_string = http_build_query($this->options['postfields']);
			curl_setopt($this->ch, CURLOPT_POST, count($this->options['postfields']));
			curl_setopt($this->ch, CURLOPT_POSTFIELDS, $fields_string);
		} else if ($this->options['jsondata'] !== null) {
			curl_setopt($this->ch, CURLOPT_POST, true);
			curl_setopt($this->ch, CURLOPT_POSTFIELDS, json_encode($this->options['jsondata']));
		} else {
			// logger::log("URL_DOWNLOADER", "Setting CURLOPT_POST to false");
			curl_setopt($this->ch, CURLOPT_POST, false);
		}
		curl_setopt($this->ch, CURLOPT_URL, $this->options['url']);

		$this->headerarray = [];
		$this->content = null;
		$this->info = [];
		$this->cookies = [];
		$this->from_cache = false;
	}

	public function set_url($url) {
		$this->options['url'] = $url;
	}

	public function set_headers($header) {
		$this->options['header'] = $header;
	}

	public function set_postfields($postfields) {
		$this->options['postfields'] = $postfields;
	}

	public function set_jsondata($jsondata) {
		$this->options['jsondata'] = $jsondata;
	}

	private function handle_headers($curl, $header) {
		$len = strlen($header);
		$header = explode(':', $header, 2);
		if (count($header) < 2) // ignore invalid headers
			return $len;

		$name = ($header[0]);
		$this->headerarray[$name] = trim($header[1]);
		if (preg_match('/^Set-Cookie:\s*([^;]*)/mi', $name, $cookie) == 1) {
			logger::log('URL_DOWNLOADER', 'Found Cookie', $cookie);
    		$this->cookies[] = $cookie;
		}
		return $len;
	}

	public function get_data_to_string() {

		//
		// get_data_to_string will always ignore the cache.
		// This function returns a boolean true if the download succeeded, false otherwise
		// It sets $this->content to the contents of the file, which can be retrievd by calling $this->get_data()
		//

		logger::debug("URL_DOWNLOADER", "Downloading",$this->options['url'],'to string');
		$this->init_request();
		curl_setopt($this->ch, CURLOPT_WRITEFUNCTION, null);
		curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, 1);
		$this->content = curl_exec($this->ch);
		return $this->get_final_info();
	}

	public function get_data_to_file($file = null, $binary = false) {

		//
		// This function downloads a remote URL and stores the result in a file
		// If cache is set in the options when the class is instantiated, the file will be
		// a file in the cache. Otherwise it will be $file, if $file is set.
		// If neither cache nor $file are set, this behaves like get_data_to_string, for some reason.
		// If downloading to the cache and the cache file already exists, nothing will be downloaded
		// $this->from_cache will be set to true if the data was already in the cache
		// This function returns a boolean true if the download succeeded, false otherwise
		//

		$this->file = $file;
		$this->from_cache = false;
		logger::debug("URL_DOWNLOADER", "Downloading",$this->options['url']);
		if ($this->file === null && $this->options['cache'] === null) {
			logger::warn('URL_DOWNLOADER', 'WARNING - get_data_to_file() called with no file and no cache. Returning a string');
			return $this->get_data_to_string();
		} else if ($this->options['cache'] !== null) {
			$this->file = $this->get_cache_filename();
			if ($this->check_cache($this->file)) {
				return true;
			}
		}
		logger::core("URL_DOWNLOADER", "Downloading to",$this->file);
		if (file_exists($this->file))
			unlink ($this->file);

		$this->init_request();
		curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, 0);
		$open_mode = $binary ? 'wb' : 'w';
		$fp = fopen($this->file, $open_mode);
		curl_setopt($this->ch, CURLOPT_WRITEFUNCTION, function($ch, $data) use ($fp) {
			return fwrite($fp, $data);
		});
		curl_exec($this->ch);
		fclose($fp);
		$i = $this->get_final_info();
		if ($this->get_status() != 200) {
			$this->content = file_get_contents($this->file);
			unlink($this->file);
		}
		return $i;
	}

	private function get_cache_filename() {
		$cache = $this->options['cache'];
		$fname = $this->options['url'];
		if ($this->options['postfields'] !== null) {
			$fname .= implode('', $this->options['postfields']);
		} else if ($this->options['jsondata'] !== null) {
			$fname .= json_encode($this->options['jsondata']);
		}
		return 'prefs/jsoncache/'.$cache.'/'.md5($fname);
	}

	private function check_cache($file) {
		if (is_file($file)) {
			logger::debug("URL_DOWNLOADER", 'File', $file, 'exists in cache');
			$this->from_cache = true;
			$this->info['content_type'] = mime_content_type($file);
			logger::debug("URL_DOWNLOADER", 'Content-Type is', $this->info['content_type']);
			$this->info['http_code'] = 200;
			return true;
		} else {
			return false;
		}
	}

	private function get_final_info() {
		$this->info = curl_getinfo($this->ch);
		if ($this->get_status() == '200') {
			logger::debug("URL_DOWNLOADER", "  ..  Download Success");
			return true;
		} else {
			logger::warn("URL_DOWNLOADER", "  ..  Download Failed With Status Code",$this->get_status());
			return false;
		}
	}

	public function get_data() {
		if ($this->file && is_file($this->file)) {
			return file_get_contents($this->file);
		}
		return $this->content;
	}

	public function get_headers() {
		return $this->headerarray;
	}

	public function get_cookies() {
		return $this->cookies;
	}

	public function get_header($h) {
		if (array_key_exists($h, $this->headerarray)) {
			logger::trace("URL_DOWNLOADER", 'Header', $h, 'is', $this->headerarray[$h]);
			return $this->headerarray[$h];
		} else {
			return false;
		}
	}

	public function get_info() {
		return $this->info;
	}

	public function get_status() {
		return isset ($this->info['http_code']) ? $this->info['http_code'] : 0;
	}

	public function get_content_type() {
		return isset($this->info['content_type']) ? $this->info['content_type'] : false;
	}

	public function get_cache_status() {
		return $this->from_cache;
	}

	public function delete_cache_file() {
		unlink($this->file);
	}

}

?>