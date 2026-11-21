class basehelper {

	queue = new Array();
	current_req;

	async handle_response(req, response) {
		// We will get here if we've had a successful request OR if we've encountered
		// certain errors, because some errors return data and we want to use that data.
		var c = response.headers.get('Pragma');
		var ct = response.headers.get('Content-Type');
		var data = null;
		try {
			if (ct.includes('application/json')) {
				data = await response.json();
			} else {
				data = await response.text();
			}
		} catch (err) {
			debug.trace(this.medebug, "Couldn't decode response", err);
		}
		debug.debug(this.medebug,"Request complete",response.status,c,ct,data);
		var throttle = (c == "From Cache") ? 50 : this.THROTTLE_TIME;
		if (!data) {
			// Last ditch if we got nothing at all from the other end
			// eg in the case of an internal server error
			debug.warn(this.medebug, "No Data Received");
			data = {error: format_remote_api_error(
				this.ERROR_TOKEN,
				response.status+' '+response.statusText
			)};
		} else if (data.error) {
			this.check_error(data);
		}
		if (typeof req.reqid != 'undefined') {
			data.id = req.reqid;
		}

		if (data.error) {
			req.fail(data);
		} else {
			// debug.log('BASEHELPER', 'Calling req.success for', req);
			req.success(data);
		}
		return throttle;
	}

	handle_error(req, err) {
		// There aren't many errors that will make fetch come this way
		debug.error(this.medebug,"Request error",err);
		this.check_error(data);
		data = {error: format_remote_api_error(this.ERROR_TOKEN, err)};
		req.fail(data);
		return this.THROTTLE_TIME;
	}

	check_error(data) {
		return false;
	}

	async do_Request() {
		var throttle, response;
		while (this.current_req = this.queue.shift()) {
			debug.debug(this.medebug,"New request",this.current_req);
			try {
				response = await fetch(
					'browser/backends/api_handler.php',
					{
						signal: AbortSignal.timeout(90000),
						body: JSON.stringify(this.current_req.data),
						cache: 'no-store',
						method: 'POST',
						priority: 'low',
					}
				);
				// The promise will resolve here on errors like 404 and we might have
				// some data in our response with an error message
				throttle = this.handle_response(this.current_req, response);
			} catch (err) {
				throttle = this.handle_error(this.current_req, err);
			}
			await new Promise(t => setTimeout(t, throttle));
		}
	}

	request(data, success, fail, reqid) {
		data.module = this.module;
		this.queue.push({reqid: reqid, data: data, success: success, fail: fail});
		if (typeof this.current_req == 'undefined')
			this.do_Request();
	}

}