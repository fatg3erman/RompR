const musicbrainz = new class musicbrainzgetter extends basehelper {

	medebug = "MUSICBRAINZ";
	module = "musicbrainz";
	THROTTLE_TIME = 2000;
	ERROR_TOKEN = 'musicbrianz_error';

	verify_data(data, success, fail) {
		var params = {
			method: 'verify_data',
			params: data
		}
		this.request(params, success, fail)
	}

	artist_getInfo(mbid, success, fail) {
		var data = {
			method: 'artist_getinfo',
			params: {
				mbid: mbid
			}
		};
		this.request(data, success, fail);
	}

	artist_getReleases(mbid, reqid, success, fail) {
		var data = {
			method: 'artist_releases',
			params: {
				mbid: mbid,
			}
		};
		this.request(data, success, fail, reqid);
	}

	album_getInfo(mbid, success, fail) {
		var data = {
			method: 'album_getinfo',
			params: {
				mbid: mbid
			}
		};
		this.request(data, success, fail);
	}

	album_getCoverArt(id, success, fail) {
		var data = {
			method: 'album_getcover',
			params: {
				mbid: id
			}
		};
		this.request(data, success, fail);
	}

	releasegroup_getInfo(mbid, reqid, success, fail) {
		var data = {
			method: 'releasegroup_getinfo',
			params: {
				mbid: mbid
			}
		};
		this.request(data, success, fail, reqid);
	}

	track_getInfo(mbid, success, fail) {
		var data = {
			method: 'track_getinfo',
			params: {
				mbid: mbid
			}
		};
		var result = {};
		// For a track, although there might be some good stuff in the recording data, what we really want
		// is the associated work, if there is one, because that's where the wiki and discogs links will probably be.
		// Arrow functions don't create their own scope, unless function(), which is essential here because
		// 'this' in class context for these closures is not what we want it to be otherwise.
		this.request(
			data,
			(data) => {
				result.recording = data;
				debug.debug("MUSICBRAINZ","Scanning recording for work data");
				for (var i in data.relations) {
					if (data.relations[i].work) {
						debug.debug("MUSICBRAINZ","Found work data",data.relations[i].work.id);
						var newdata = {
							method: 'work_getinfo',
							params: {
								mbid: data.relations[i].work.id
							}
						};
						this.request(
							newdata,
							(workdata) => {
								debug.debug("MUSICBRAINZ","Got work data",workdata);
								result.work = workdata;
								success(result);
							},
							(workdata) => {
								debug.debug("MUSICBRAINZ","Got NO work data",workdata);
								success(result);
							},
							''
						);
						return;
					}
				}
				success(result);
			},
			fail,
			''
		);
	}
};
