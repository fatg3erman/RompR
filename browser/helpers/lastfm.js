const lastfm = new class lastfmgetter extends basehelper {

	medebug = "LASTFM";
	module = "lastfm";
	THROTTLE_TIME = 250;
	ERROR_TOKEN = 'lastfm_error';

	username = '';

	#backofftimer = 0;
	#token = '';
	#reqid_counter = 100000;

	// --------------------------------------------------------------------------------------------------
	//
	// Functions for logging in / out of LastFM
	//
	// --------------------------------------------------------------------------------------------------

	startlogin() {
		this.#login($('#configpanel input[name="lfmuser"]').val());
	}

	logout() {
		prefs.save({
			lastfm_session_key: '',
			lastfm_user: '',
			lastfm_logged_in: false,
			sync_lastfm_playcounts: false,
			sync_lastfm_at_start: false,
			synctags: false
		});
		uiLoginBind();
		prefs.setPrefs();
	}

	#login(user) {
		if (user == '') return;
		// Note we have a 'cache' param because params cannot be empty
		this.username = user;
		this.request(
			{
				method: 'start_login',
				params: {
					cache: false
				}
			},
			this.do_login,
			this.loginError
		);
	}

	do_login(data) {
		this.#token = data.token;
		debug.core("LASTFM","Token",token);
		var lfmlog = new popup({
			width: 600,
			title: language.gettext("lastfm_loginwindow")
		});
		var mywin = lfmlog.create();
		mywin.addClass('textcentre');
		mywin.append($('<p>').html(language.gettext("lastfm_login1")));
		mywin.append($('<p>').html(language.gettext("lastfm_login2")));
		mywin.append($('<a>', {href: data.url, target: '_blank'}).html(language.gettext("lastfm_loginbutton")));
		mywin.append($('<p>').html(language.gettext("lastfm_login3")));
		lfmlog.addCloseButton('OK',lastfm.finishlogin);
		lfmlog.open();
	}

	loginError(data) {
		infobar.error(language.gettext("lastfm_loginfailed"));
		this.#token = '';
	}

	finishlogin() {
		debug.log("LAST.FM","Finishing login");
		this.request(
			{
				method: 'get_session',
				params: {
					token: this.#token
				}
			},
			function(data) {
				debug.debug("LASTFM","Got Session Key : ",data);
				prefs.save({
					lastfm_session_key: data.session.key,
					lastfm_user: this.username,
					lastfm_logged_in: true
				});
				uiLoginBind();
			},
			this.loginError
		);
		return true;
	}

	// --------------------------------------------------------------------------------------------------
	//
	// Useful Public Methods
	//
	// --------------------------------------------------------------------------------------------------

	isLoggedIn() {
		return prefs.lastfm_logged_in;
	}

	getLanguage() {
		switch (prefs.lastfmlang) {
			case "default":
				return null;
				break;
			case "interface":
				if (prefs.interface_language.substr(2,1) == '-') {
					// Just in case it's "pirate";
					return prefs.interface_language.substr(0,2);
				} else {
					return 'en';
				}
				break;
			case "browser":
				return browserLanguage;
				break;
			default:
				return prefs.lastfmlang;
				break;
		}
	}

	formatBio(bio, link) {
		debug.debug("LASTFM","    Formatting Bio");
		if (bio) {
			bio = bio.replace(/\n/g, "</p><p>");
			bio = bio.replace(/(<a .*?href="http:\/\/.*?")/g, '$1 target="_blank"');
			bio = bio.replace(/(<a .*?href="https:\/\/.*?")/g, '$1 target="_blank"');
			bio = bio.replace(/(<a .*?href=")(\/.*?")/g, '$1https://www.last.fm$2 target="_blank"');
			bio = bio.replace(/\[url=(.*?) .*?\](.*?)\[\/url\]/g, '<a href="$1" target="_blank">$2</a>');
			return bio.fixDodgyLinks();
		} else {
			return "";
		}
	}

	// --------------------------------------------------------------------------------------------------
	//
	// API Request Queue
	//
	// --------------------------------------------------------------------------------------------------

	request(data, success, fail, reqid) {
		data.module = this.module;
		if (!reqid && reqid !== 0) {
			reqid = this.#reqid_counter;
			this.#reqid_counter++;
		}
		debug.log("LASTFM", data);
		this.queue.push({reqid: reqid, data: data, success: success, fail: fail});
		if (typeof this.current_req == 'undefined')
			this.do_Request();
	}

	check_error(data) {
		debug.warn("LASTFM","Request error", data, typeof(data));
		if (data.error) {
			debug.error("LASTFM", 'Error Code',data.error,"Message",data.message);
			switch (data.error) {
				case 4:
				case 9:
				case 10:
				case 14:
				case 26:
					debug.error("LASTFM","We are not authenticated. Logging Out");
					logout();
					break;

				case 6:
					debug.warn('LAsTFM', 'Track not found');
					// Track not found
					break;

				case 29:
					debug.warn("LASTFM","Rate Limit Exceeded. Slowing Down");
					this.setThrottling();
					break;
			}
		}
	}

	speedBackUp() {
		this.THROTTLE_TIME = 250;
	}

	setThrottling() {
		clearTimeout(this.#backofftimer);
		this.THROTTLE_TIME += 1000;
		this.#backofftimer = setTimeout(this.speedBackUp, 90000);
	}

	// --------------------------------------------------------------------------------------------------
	//
	// LastFM API methods
	//
	// --------------------------------------------------------------------------------------------------

	track_love(options,callback) {
		if (!prefs.lastfm_logged_in) return;
		options.method = 'track.love';
		this.request(
			{
				method: 'signed_request',
				params: options
			},
			function() {
				infobar.notify(language.gettext("label_loved")+" "+options.track);
				callback(true);
			},
			function() {
				infobar.error(language.gettext("label_lovefailed"));
			}
		);
	}

	track_unlove(options,callback,callback2) {
		if (!prefs.lastfm_logged_in) return;
		options.method = 'track.unlove';
		this.request(
			{
				method: 'signed_request',
				params: options
			},
			function() {
				infobar.notify(language.gettext("label_unloved")+" "+options.track);
				callback(false);
			},
			function() {
				infobar.error(language.gettext("label_unlovefailed"));
			}
		);
	}


	#thing_getinfo(method, options, callback, failcallback, reqid) {
		// If we're logged in to Last.FM we don't use the cache for this request
		// because it contains 'userloved', which we might update
		if (prefs.lastfm_user != '')
			options.username = prefs.lastfm_user;
		if (this.getLanguage())
			options.lang = this.getLanguage();
		options.autocorrect = prefs.lastfm_autocorrect ? 1 : 0;
		options.method = method;
		this.request(
			{
				method: (prefs.lastfm_logged_in && method != 'artist_getInfo') ? 'no_cache_get_request' : 'get_request',
				params: options
			},
			callback,
			failcallback,
			reqid
		);
	}

	track_getInfo(options, callback, failcallback, reqid) {
		this.#thing_getinfo('track.getInfo', options, callback, failcallback, reqid);
	}

	album_getInfo(options, callback, failcallback) {
		this.#thing_getinfo('album.getInfo', options, callback, failcallback, null);
	}

	artist_getInfo(options, callback, failcallback) {
		this.#thing_getinfo('artist.getInfo', options, callback, failcallback, null);
	}


	#thing_getTags(method, options, callback, failcallback) {
		if (prefs.lastfm_user != '') {
			options.username = prefs.lastfm_user;
			options.method = method;
			this.request(
				{
					method: prefs.lastfm_logged_in ? 'no_cache_get_request' : 'get_request',
					params: options
				},
				callback,
				failcallback,
			);
		} else {
			failcallback(false);
		}
	}

	track_getTags(options, callback, failcallback) {
		this.#thing_getTags('track.getTags', options, callback, failcallback);
	}

	album_getTags(options, callback, failcallback) {
		this.#thing_getTags('album.getTags', options, callback, failcallback);
	}

	artist_getTags(options, callback, failcallback) {
		this.#thing_getTags('artist.getTags', options, callback, failcallback);
	}


	#thing_addTags(method, options, callback, failcallback) {
		if (!prefs.lastfm_logged_in) return;
		options.method = method;
		this.request(
			{
				method: 'signed_request',
				params: options
			},
			function() { callback("track", options.tags) },
			function() { failcallback("track", options.tags) }
		);
	}

	track_addTags(options, callback, failcallback) {
		this.#thing_addTags('track.addTags', options, callback, failcallback);
	}

	album_addTags(options, callback, failcallback) {
		this.#thing_addTags('album.addTags', options, callback, failcallback);
	}

	artist_addTags(options, callback, failcallback) {
		this.#thing_addTags('artist.addTags', options, callback, failcallback);
	}


	#thing_removeTag(method, options, callback, failcallback) {
		if (!prefs.lastfm_logged_in) return;
		options.method = method;
		this.request(
			{
				method: 'signed_request',
				params: options
			},
			function() { callback("track", options.tag) },
			function() { failcallback("track", options.tag) }
		);
	}

	track_removeTag(options, callback, failcallback) {
		this.#thing_removeTag('track.removeTag', options, callback, failcallback);
	}

	album_removeTag(options, callback, failcallback) {
		this.#thing_removeTag('album.removeTag', options, callback, failcallback);
	}

	artist_removeTag(options, callback, failcallback) {
		this.#thing_removeTag('artist.removeTag', options, callback, failcallback);
	}

}
