const lyrics = new class lyricsgetter extends basehelper {

	medebug = "LYRICS";
	module = "lyrics";
	THROTTLE_TIME = 1000;
	ERROR_TOKEN = 'lyrics_nonefound';

	get_lyrics(file, artist, song, duration, success, fail) {
		var data = {
			method: 'get_lyrics',
			params: {
				file: file,
				artist_name: artist,
				track_name: song,
				duration: duration
			}
		}
		debug.trace("LYRICS", "Trying to find lyrics", data);
		this.request(data, success, fail);
	}
}
