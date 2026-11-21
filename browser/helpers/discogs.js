const discogs = new class discogsgetter extends basehelper {

	medebug = "DISCOGS";
	module = "discogs";
	THROTTLE_TIME = 1500;
	ERROR_TOKEN = 'discogs_nonsense';
	baseURL = 'https://api.discogs.com/';

	verify_data(data, success, fail) {
		var params = {
			method: 'verify_data',
			params: data
		}
		this.request(params, success, fail, '');
	}

	artist_getInfo(reqid, id, success, fail) {
		var data = {
			method: 'artist_getinfo',
			params: {
				id: id
			}
		};
		this.request(data, success, fail, reqid);
	}

	artist_getReleases(name, page, reqid, success, fail) {
		var data = {
			method: 'artist_getreleases',
			params: {
				id: name,
				page: page
			}
		};
		this.request(data, success, fail, reqid);
	}

	album_getInfo(reqid, id, success, fail) {
		// NOTE id must be either releases/id or masters/id
		var data = {
			method: 'album_getinfo',
			params: {
				id: id,
			}
		};
		this.request(data, success, fail, reqid);
	}

	track_getInfo(reqid, id, success, fail) {
		// NOTE id must be either releases/id or masters/id
		// and this IS the same as album.getInfo
		var data = {
			method: 'album_getinfo',
			params: {
				id: id,
			}
		};
		this.request(data, success, fail, reqid);
	}

	label_getInfo(reqid, id, success, fail) {
		var data = {
			method: 'label_getinfo',
			params: {
				id: id,
			}
		};
		this.request(data, success, fail, reqid);
	}

};
