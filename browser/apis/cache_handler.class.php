<?php

class cache_handler extends url_downloader {

	//---------------------------------------------------------------------------------------------------------
	//
	// Class for handling locally cached data. options are a subset from url_downloader
	//
	// options:
	//		timeout 			download timeout (optional)
	//		connection_timeout 	try for this long to connect (optional)
	//		url 				URL to download
	//		header 				HTTP header fields, array('Header Name: Value', 'Header Name: Value' ... ) (optional)
	//		postfields 			HTTP POST data (optional)
	//		cache 				Which cache dir to use under prefs/jsoncache. Set to null to not use the cache
	//
	//		return_value 		false to print the response direct to STDOUT.
	//							The return value from get_cache_data will always be a boolean. If you want to do
	//							further processing on the data set return_value to true and call get_data() to
	//							retrieve the data. Call output_response to print your final response to STDOUT.
	//
	//---------------------------------------------------------------------------------------------------------

	protected const ERROR_TOKEN = 'label_generic_error';

	private const DONT_RETRY = [501, 505, 511];

	protected $throttle_time = 1;
	protected $timer = 0;

	public function get_cache_data($print_data = true, $retries = 3) {
		return $this->perform_request([$this, 'get_data_to_file'], $print_data, $retries);
	}

	public function get_no_cache_data($print_data = true, $retries = 3) {
		return $this->perform_request([$this, 'get_data_to_string'], $print_data, $retries);
	}

	private function check_timer() {
		while (time() < $this->timer + $this->throttle_time) {
			sleep(0.1);
		}
	}

	protected function check_return_code() {
		return false;
	}

	private function perform_request($fn, $print_data, $retries) {

		$this->check_timer();
		while ($retries > 0 && !call_user_func($fn)) {
			$this->check_timer();
			$status = $this->get_status();
			$retries--;
			$cd = http_status_code_message($status);
			if ($this->check_return_code() || ($status >= 400 && $status < 500) || in_array($status, self::DONT_RETRY)) {
				logger::warn("CACHE HANDLER", "There was an HTTP error $cd - not retrying");
				$retries = 0;
			} else {
				logger::warn("CACHE HANDLER", "There was an HTTP error $cd - $retries retries remaining");
			}
		}

		$this->check_return_code();
		$status = $this->get_status();
		$retcode = ($status == 200);
		if ($print_data) {
			// print it to stdout after first sending the headers
			if ($status == 0) {
				logger::warn("CACHE HANDLER", "Status was ZERO, setting it to 500");
				$status = 500;
			}
			$this->output_response($this->get_data(), $status, $this->get_content_type());
		}
		// Return true if the request was a success or false otherwise
		return $retcode;
	}

	// Error responses printed to STDOUT will be JSON of the form:
	// {"error": "error message"}

	protected function output_response($retval, $status = null, $content_type = null) {
		if (!$status) {
			$status = $this->get_status();
		}
		http_response_code($status);
		if ($status != 200 && $retval == '') {
			// In the case of an error the module can either provide its own
			// output (via $retval) or it can set that to '' and we'll create one
			$retval = json_encode($this->format_error_return_value(
				language::gettext(static::ERROR_TOKEN).'<br />'.http_status_code_message($status)
			));
			$content_type = 'application/json';
		}
		if ($this->from_cache) {
			header("Pragma: From Cache");
		} else {
			header("Pragma: Not Cached");
		}
		if ($content_type) {
			header('Content-Type: '.$content_type);
		}
		// logger::log("RESPONSE", $retval);
		print $retval;
	}

	protected function format_error_return_value($message) {
		return ['error' => $message];
	}

}

?>