const allmusic = new class allmusicgetter extends basehelper {

	medebug = "ALLMUSIC";
	module = "allmusic";
	THROTTLE_TIME = 1000;
	ERROR_TOKEN = 'error_allmusic';

	get_artist_bio(artisturl, success, fail) {
		var data = {
			method: 'get_artist_bio',
			params: {
				artisturl: artisturl
			}
		}
		debug.trace("ALLMUSIC", "Trying to find artist bio");
		this.request(data, success, fail);
	}

	get_album_bio(albumurl, success, fail) {
		var data = {
			method: 'get_album_bio',
			params: {
				albumurl: albumurl
			}
		}
		debug.trace("ALLMUSIC", "Trying to find album review");
		this.request(data, success, fail);
	}

	get_artist_image(artisturl, success, fail) {
		var data = {
			method: 'get_artist_image',
			params: {
				artisturl: artisturl
			}
		}
		debug.trace("ALLMUSIC", "Trying to find artist image", data);
		this.request(data, success, fail);
	}
}