const soundcloud = new class soundcloudgetter extends basehelper {

	medebug = "SOUNDCLOUD";
	module = "soundcloud";
	THROTTLE_TIME = 500;
	ERROR_TOKEN = 'error_soundcloud';

	getTrackInfo(mopidyURI, callback) {
		// "soundcloud:song/King Tubby meets Soul Rebel Uptown.92868852"
		debug.trace("SOUNDCLOUD","Trying to get track info from",mopidyURI);
		var a = mopidyURI.match(/\.(\d+)$/);
		var tracknum = a[1];
		var data = {
			method: 'track_info',
			params: {
				trackid: tracknum
			}
		};
		this.request(data, callback, callback);
	}

	getUserInfo(userid, callback) {
		debug.trace("SOUNDCLOUD","Getting soundcloud info for user",userid);
		var data = {
			method: 'user_info',
			params: {
				userid: userid
			}
		};
		this.request(data, callback, callback);
	}
};
