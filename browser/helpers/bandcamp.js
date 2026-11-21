const bandcamp = new class bandcampgetter extends basehelper {

	medebug = "BANDCAMP";
	module = "bandcamp";
	THROTTLE_TIME = 1500;
	ERROR_TOKEN = 'bandcamp_error';

	get_artist(artist, albumuri, success, fail) {
		debug.trace("BANDCAMP", "Trying to find artst", artist);
		var data = {
			method: 'get_artist',
			params: {
				artistname: artist,
				albumuri: albumuri
			}
		}
		this.request(data, success, fail);
	}

	get_album(id, success, fail) {
		debug.trace("BANDCAMP", "Getting album", id);
		var data = {
			method: 'get_album',
			params: {
				albumid: id
			}
		}
		this.request(data, success, fail);
	}

}
