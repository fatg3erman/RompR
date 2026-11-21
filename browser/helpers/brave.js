const brave = new class bravegetter extends basehelper {

	medebug = "BRAVE";
	module = "brave";
	THROTTLE_TIME = 1000;
	ERROR_TOKEN = 'albumart_googleproblem';

	#backofftimer = 0;

	image_search(query, success, fail) {
		var data = {
			method: 'image_search',
			params: {
				q: query
			}
		}
		this.request(data, success, fail);
	}

	check_error(data) {
		if (this.get_status() == 429) {
			logger.warn(medebug, "Too many requests, slowing down")
			this.setThrottling();
		}
	}

	speedBackUp() {
		this.THROTTLE_TIME = 1000;
	}

	setThrottling() {
		clearTimeout(this.#backofftimer);
		this.THROTTLE_TIME += 2000;
		this.#backofftimer = setTimeout(this.speedBackUp, 60000);
	}

}