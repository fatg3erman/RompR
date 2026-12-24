var emptyfunction = function() {

}

var themeManager = function() {

	return {

		init: function() {

		},

		teardown: function() {

		}

	}

}();

var sleepHelper = function() {

	var windowActivationTimer = null;
	var wakeHelpers = new Array();
	var sleepHelpers = new Array();
	var visibilityHidden;
	var visibilityChange;

	return {

		// Event handlers to assist with doing things when the device wakes or goes to sleep
		// addWakeHelper(callback) to add a function to call when the device wakes
		// addSleepHelper(callback) to add a function to call when the device sleeps
		// We react to online, offline, and visibility events but will only call the callback ONCE
		// even if both events occur

		init: function() {
			if (typeof document.hidden !== "undefined") { // Opera 12.10 and Firefox 18 and later support
				visibilityHidden = "hidden";
				visibilityChange = "visibilitychange";
			} else if (typeof document.msHidden !== "undefined") {
				visibilityHidden = "msHidden";
				visibilityChange = "msvisibilitychange";
			} else if (typeof document.webkitHidden !== "undefined") {
				visibilityHidden = "webkitHidden";
				visibilityChange = "webkitvisibilitychange";
			}
			document.addEventListener(visibilityChange, sleepHelper.deviceHasWoken);
			window.addEventListener('online', sleepHelper.deviceHasWoken);
			window.addEventListener('offline', sleepHelper.deviceHasWoken);
		},

		deviceHasWoken: function(event) {
			clearTimeout(windowActivationTimer);
			switch (event.type) {
				case 'visibilitychange':
					if (document[visibilityHidden]) {
						debug.log('SLEEPHELPER', 'Browser tab is hidden');
						windowActivationTimer = setTimeout(sleepHelper.goToSleepMode, 1000);
					} else {
						debug.log('SLEEPHELPER', 'Browser tab is visible');
						windowActivationTimer = setTimeout(sleepHelper.goToWakeMode, 1000);
					}
					break;

				case 'online':
					debug.log('SLEEPHELPER', 'Device is back online');
					windowActivationTimer = setTimeout(sleepHelper.goToWakeMode, 1000);
					break;

				case 'offline':
					debug.log('SLEEPHELPER', 'Device is offline');
					windowActivationTimer = setTimeout(sleepHelper.goToSleepMode, 1000);
					break;
			}
		},

		isVisible: function() {
			return !document[visibilityHidden];
		},

		goToWakeMode: function() {
			clearTimeout(windowActivationTimer);
			for (var f of wakeHelpers) {
				debug.trace('SLEEPHELPER', 'Calling Wake Mode Helper',f.name);
				f.call();
			}
		},

		goToSleepMode: function() {
			clearTimeout(windowActivationTimer);
			for (var f of sleepHelpers) {
				debug.trace('SLEEPHELPER', 'Calling Sleep Mode Helper',f.name);
				f.call();
			}
		},

		addWakeHelper: function(callback) {
			if (wakeHelpers.indexOf(callback) == -1) {
				debug.log('SLEEPHELPER', 'Adding Wake Helper', callback.name);
				wakeHelpers.push(callback);
			}
		},

		addSleepHelper: function(callback) {
			if (sleepHelpers.indexOf(callback) == -1) {
				sleepHelpers.push(callback);
			}
		},

		removeWakeHelper: function(callback) {
			var i = wakeHelpers.indexOf(callback);
			if (i > -1) {
				wakeHelpers.splice(i, 1);
			}
		},

		removeSleepHelper: function(callback) {
			var i = sleepHelpers.indexOf(callback);
			if (i > -1) {
				sleepHelpers.splice(i, 1);
			}
		}

	}

}();

var prefs = function() {

	var textSaveTimer = null;
	var deferredPrefs = null;
	var uichangetimer = null;

    const prefsInLocalStorage = data_from_source('browser_prefs');

	const menus_to_save_state_for = [
		'podcastbuttons',
		'advsearchoptions',
		'collectionbuttons',
		'abcollectionbuttons',
		'playlistbuttons'
	];

	const removed_themes = ['PlasmaPortrait.css', 'Storm.css', 'TheBlues.css', 'Kernsary.css', 'Leaves.css', 'NightClouds.css', 'Light.css'];

	var backgroundImages = false;
	var backgroundTimer;
	var portraitImage = new Image();
	var landscapeImage = new Image();
	var bgImagesLoaded = 0;

	function offerToTransferPlaylist() {
		var fnarkle = new popup({
			width: 360,
			title: language.gettext('label_transferplaylist'),
			hasclosebutton: false,
			button_min_width: '4em',
			modal: true
		});
		var mywin = fnarkle.create();

		var yes = fnarkle.add_button('left', 'label_yes');
		var no = fnarkle.add_button('right', 'label_no');

		fnarkle.useAsCloseButton(yes, transferPlaylist);
		fnarkle.useAsCloseButton(no, dontTransferPlaylist);
		fnarkle.open();
	}

	function dontTransferPlaylist() {
		prefs.save(deferredPrefs).then(reloadWindow);
	}

	async function transferPlaylist() {
		debug.mark("PREFS","Transferring Playlist from",prefs.currenthost,"to",deferredPrefs.currenthost);
		try {
			var response = await fetch(
				'player/transferplaylist.php',
				{
					signal: AbortSignal.timeout(120000),
					cache: 'no-store',
					method: 'POST',
					priority: 'high',
					body: JSON.stringify(deferredPrefs)
				}
			)
			if (response.ok) {
				prefs.save(deferredPrefs).then(reloadWindow);
			} else {
				var t = await response.text();
				msg = t ? t : response.statusText;
				throw new Error(msg);
			}
		} catch (err) {
			debug.error("PREFS","Playlist transfer failed",err);
			infobar.error(language.gettext('error_trfailed')+'<br>'+err);
			prefs.setPrefs();
		}
	}

	function doTheSave() {
		var felakuti = new Object;
		var callback = null;
		$(".saveotron").each( function() {
			if ($(this).hasClass("arraypref")) {
				felakuti[$(this).attr("id")] = $(this).val().split(',').map(f => f.trim());
			} else {
				felakuti[$(this).attr("id")] = $(this).val();
			}
			switch ($(this).attr("id")) {
				case "composergenrename":
					if (!arraycompare(felakuti.composergenrename, prefs.composergenrename)) {
						$('[name="donkeykong"]').makeFlasher({flashtime:0.5, repeats: 3});
					}
					break;

				case "artistsatstart":
					if (!arraycompare(felakuti.artistsatstart, prefs.artistsatstart)) {
						callback = collectionHelper.forceCollectionReload;
					}
					break;

				case "nosortprefixes":
					if (!arraycompare(felakuti.nosortprefixes, prefs.nosortprefixes)) {
						callback = collectionHelper.forceCollectionReload;
					}
					break;

				case "crossfade_duration":
					if (felakuti.crossfade_duration != player.status.xfade &&
						player.status.xfade !== undefined &&
						player.status.xfade !== null &&
						player.status.xfade > 0) {
						callback = function() { player.controller.setCrossfade(felakuti.crossfade_duration) }
					}
					break;

				case "wheelscrollspeed":
					if (felakuti.wheelscrollspeed != prefs.wheelscrollspeed) {
						callback = reloadWindow;
					}
					break;

				case 'snapcast_server':
				case 'snapcast_port':
					if (felakuti.snapcast_server != prefs.snapcast_server ||
						felakuti.snapcast_http != prefs.snapcast_http) {
							if (felakuti.snapcast_server == '') {
								snapcast.clearEverything();
							} else {
								snapsocket.close();
								callback = snapcast.updateStatus;
							}
					}
					break;

				case 'stupid_rounded_corner_buffer_size':
				case 'apple_are_twats_height':
					callback = uiHelper.set_rounded_corner_buffer_size;
					break;
			}
		});
		prefs.save(felakuti, callback);
	}

	function loadBackgroundImages() {
		clearTimeout(backgroundTimer);
		if (typeof(prefs.bgimgparms[prefs.theme]) == 'undefined') {
			debug.log("PREFS","Init bgimgparms for",prefs.theme);
			prefs.bgimgparms[prefs.theme] = {
				timeout: 60000,
				lastchange: Date.now(),
				random: false,
				position: 'top left'
			}
			prefs.save({bgimgparms: prefs.bgimgparms});
		} else if (typeof(prefs.bgimgparms[prefs.theme].position) == 'undefined') {
			prefs.bgimgparms[theme].position = 'top left';
			prefs.save({bgimgparms: prefs.bgimgparms});
		}
		backgroundImages = false;
		make_background_selector(prefs.theme);
		fetch(
			'api/userbackgrounds/?get_next_background='+prefs.theme+'&random='+prefs.bgimgparms[prefs.theme].random,
			{ cache: 'no-store', priority: 'low' }
		)
		.then(response => {
			if (response.ok) {
				return response.json();
			} else {
				throw new Error(response.statusText);
			}
		})
		.then(data => {
			debug.debug("PREFS","Custom Background Image",data);
			if (data.landscape) {
				portraitImage.onload = bgImageLoaded;
				landscapeImage.onload = bgImageLoaded;
				portraitImage.onerror = bgImageError;
				landscapeImage.onerror = bgImageError;
				sleepHelper.addWakeHelper(backOnline);
				sleepHelper.addSleepHelper(goneOffline);
				set_backimage_urls(data);
				$('#cusbgoptions').show();
			} else {
				$('#cusbgoptions').hide();
			}
		})
		.catch(err => {debug.error('BACKIMAGE', 'Load failed', err)});
	}

	function set_backimage_urls(images) {
		debug.log('BACKIMAGE',images.portrait,images.landscape);
		var bgp = prefs.bgimgparms[prefs.theme];
		bgp.lastchange = Date.now();
		prefs.save({bgimgparms: prefs.bgimgparms});
		backgroundImages = true;
		bgImagesLoaded = 0;
		// If they're both the same the onload event won't fire for both images
		if (images.landscape == images.portrait)
			bgImagesLoaded++;

		landscapeImage.src = images.landscape;
		portraitImage.src = images.portrait;
	}

	function goneOffline() {
		clearTimeout(backgroundTimer);
	}

	function backOnline() {
		if (backgroundImages !== false)
			setBackgroundCss();
	}

	function changeRandomMode() {
		if (typeof(prefs.bgimgparms[prefs.theme].random) == 'undefined') {
			prefs.bgimgparms[prefs.theme].random = false;
		}
		prefs.bgimgparms[prefs.theme].random = !prefs.bgimgparms[prefs.theme].random;
		prefs.save({bgimgparms: prefs.bgimgparms});
	}

	function changeBackgroundPosition() {
		var bgp = prefs.bgimgparms[prefs.theme];
		bgp.position = $('input[name="backgroundposition"]:checked').val();
		prefs.save({bgimgparms: prefs.bgimgparms});
		document.documentElement.style.setProperty('--background-position', prefs.bgimgparms[prefs.theme].position);
	}

	function make_background_selector(theme) {
		clearTimeout(backgroundTimer);
		var s = $('#changeeveryselector');
		s.val(prefs.bgimgparms[prefs.theme].timeout.toString());
		s.off('change').on('change', function() {
			prefs.bgimgparms[prefs.theme].timeout = parseInt(s.val());
			prefs.save({bgimgparms: prefs.bgimgparms});
			setBackgroundTimer();
		});

		var ran = $('#cus_bg_random');
		ran.prop('checked', prefs.bgimgparms[prefs.theme].random);
		ran.off(prefs.click_event).on(prefs.click_event, changeRandomMode);

		$('input[name="backgroundposition"][value="'+prefs.bgimgparms[theme].position+'"]').prop('checked', true);
		$('input[name="backgroundposition"]').off(prefs.click_event).on(prefs.click_event, changeBackgroundPosition);
	}

	function doNothing() {

	}

	function clearCustomBackground() {
		debug.log('PREFS', 'Clearing Custom background');
		// Clear the image onload/onerror handlers because we also need to
		// clear the image source, otherwise if we change some other aspect of
		// the theme - eg font, the background image load event doesn't fire
		// and the background images don't get loaded (at least on Safari)
		portraitImage.onload = doNothing;
		landscapeImage.onload = doNothing;
		portraitImage.onerror = doNothing;
		landscapeImage.onerror = doNothing;
		unset_css_variable('--landscape-bg-image');
		unset_css_variable('--portrait-bg-image');
		unset_css_variable('--background-position');
		portraitImage.src = '';
		landscapeImage.src = '';
	}

	function setBackgroundCss() {
		set_css_variable('--landscape-bg-image', 'url("'+landscapeImage.src+'")');
		set_css_variable('--portrait-bg-image', 'url("'+portraitImage.src+'")');
		set_css_variable('--background-position', prefs.bgimgparms[prefs.theme].position);
		prefs.updateImageManager();
		setBackgroundTimer();
	}

	function updateCustomBackground() {
		debug.info('PREFS', 'Updating custom background');
		clearTimeout(backgroundTimer);
		fetch(
			'api/userbackgrounds/?get_next_background='+prefs.theme+'&random='+prefs.bgimgparms[prefs.theme].random,
			{cache: 'no-store', priority: 'low'}
		)
		.then((response) => response.json())
		.then(data => { set_backimage_urls(data) })
		.catch()
	}

	function setBackgroundTimer() {
		clearTimeout(backgroundTimer);
		var bgp = prefs.bgimgparms[prefs.theme];
		var timeout = bgp.timeout + bgp.lastchange - Date.now();
		if (timeout > 0) {
			debug.trace("PREFS","Setting Slideshow Timeout For",timeout/1000,"seconds");
			backgroundTimer = setTimeout(updateCustomBackground, timeout);
		} else {
			updateCustomBackground();
		}
	}

	function bgImageLoaded() {
		debug.debug('PREFS', 'background Image Loaded');
		bgImagesLoaded++;
		if (bgImagesLoaded >= 2)
			setBackgroundCss();

	}

	function bgImageError() {
		debug.warn('PREFS', 'Background image failed to load', portraitImage.src,landscapeImage.src);
		updateCustomBackground();
	}

	function set_font_size(points) {
		set_css_variable('--font-size', points.toString()+'pt');
	}

	function set_cover_size(pixels) {
		set_css_variable('--cover-size', pixels.toString()+'px');
	}

	function update_old_style_prefs() {
		// Handle old-style fontsize paramter that was the name of a css script
		try {
			var test = prefs.fontsize.match(/\d\d-(.+)\.css/);
			if (test !== null) {
	    		var font_sizes = data_from_source('font_sizes');
	    		if (font_sizes.hasOwnProperty(test[1])) {
		    		debug.log('PREFS', 'Updating old font size from',prefs.fontsize,'to',font_sizes[test[1]]);
	    			prefs.fontsize = font_sizes[test[1]];
	    		} else {
	    			debug.warn('PREFS', 'Could not locate value',prefs.fontsize,'in',font_sizes);
	    			prefs.fontsize = 11;
	    		}
	    	}
	    } catch (err) {
	    	prefs.fontsize = 11;
	    }

		// Handle old-style coversize paramter that was the name of a css script
		try {
			var test = prefs.coversize.match(/\d\d-(.+)\.css/);
			if (test !== null) {
	    		var cover_sizes = data_from_source('cover_sizes');
	    		if (cover_sizes.hasOwnProperty(test[1])) {
		    		debug.log('PREFS', 'Updating old cover size from',prefs.coversize,'to',cover_sizes[test[1]]);
	    			prefs.coversize = cover_sizes[test[1]];
	    		} else {
	    			debug.warn('PREFS', 'Could not locate value',prefs.coversize,'in',cover_sizes);
	    			prefs.coversize = 48;
	    		}
	    	}
	    } catch (err) {
	    	prefs.coversize = 48;
	    }

	    try {
	    	if (prefs.infosource == "spotify") {
	    		prefs.infosource = "file";
	    	}
	    } catch (err) {
	    	prefs.infosource = "file";
	    }

	    // Swap browser_id from local storage to cookie
		if (localStorage.getItem('prefs.browser_id') != null && localStorage.getItem('prefs.browser_id') != '') {
			let bid = JSON.parse(localStorage.getItem('prefs.browser_id'));
			localStorage.removeItem('prefs.browser_id');
			prefs.save({browser_id: bid});
		}

		try {
			var to_remove = [];
			for (var i in localStorage) {
				if (i.indexOf('prefs') == 0) {
					let bits = i.split('.');
					if (bits.length == 2 && prefsInLocalStorage.indexOf(bits[1]) == -1) {
						to_remove.push(i);
					}
				}
			}
			for (let pref of to_remove) {
				debug.log('PREFS', 'Removing old pref',pref);
				localStorage.removeItem(pref);
			}
		} catch (err) {
			// Doesn't really matter if this fails, just nice to do it to keep things tidy
		}

	}

	return {

		click_event: 'click',
		use_mouse_interface: true,
		use_touch_interface: false,
		has_custom_scrollbars: true,

		quickhack: function() {
			updateCustomBackground();
		},

		loadPrefs: async function(callback) {
			var tags = {};
			try {
				var response = await fetch(
					'includes/loadprefs.php',
					{
						signal: AbortSignal.timeout(10000),
						cache: 'no-store',
						method: 'GET',
						priority: 'high',
					}
				);
				if (!response.ok) {
					var t = await response.text();
					var msg = t ? t : response.status+' '+response.statusText;
					throw new Error(msg)
				}
				tags = await response.json();
			} catch (err) {
				debug.error("PREFS", 'Failed to load prefs!', err);
				infobar.permerror('Failed to load preferences from backend<br />'+err);
			}

			for (var p in tags) {
				if (prefsInLocalStorage.indexOf(p) > -1) {
					if (localStorage.getItem("prefs."+p) != null && localStorage.getItem("prefs."+p) != "") {
						try {
							prefs[p] = JSON.parse(localStorage.getItem("prefs."+p));
						} catch (err) {
							prefs[p] = tags[p];
						}
					} else {
						prefs[p] = tags[p];
					}
				} else {
					prefs[p] = tags[p];
				}
			}

			update_old_style_prefs();

			prefs.fontfamily = prefs.fontfamily.replace('_', ' ');

			prefs.doClickCss();

			if (prefs.browser_id == null)
				prefs.save({browser_id: Date.now()});

			if (callback)
				callback();

		},

		// "Special Values" are for prefs that might be set eg by a plugin
		// but for which it's impossible to provide a default because you
		// don't know the exact name of thf pref. Eg the volumelock state for
		// a snapcast group.
		// to Get the value, call this. The second param should be the default value
		// and will be retured if the pref is not defined in localstorage.
		// Whatever sets a Special Value is responsible for it. It will not be
		// available as prefs.whatever
		get_special_value: function(pref, def) {
			let pn = hex_md5(pref);
			if (localStorage.getItem("sprefs."+pn) != null && localStorage.getItem("sprefs."+pn) != "") {
				return JSON.parse(localStorage.getItem("sprefs."+pn));
			} else {
				return def;
			}
		},

		set_special_value(pref, value) {
			localStorage.setItem('sprefs.'+hex_md5(pref), JSON.stringify(value));
		},

		get_player_param: function(param) {
			return prefs.multihosts[prefs.currenthost][param];
		},

		doClickCss: function() {
			$('style[id="click_double"]').remove();
			if (prefs.clickmode == 'double') {
				$('<style id="click_double">body.phone .timerspacer { display: none }</style>').appendTo('head');
			}

			if (prefs.touch_help) {
				$('body').removeClass('touchhelp').addClass('touchhelp');
			}
		},

		save: async function(options, callback) {
			var prefsToSave = {};
			for (var i in options) {
				prefs[i] = options[i];
				if (prefsInLocalStorage.indexOf(i) > -1) {
					debug.debug("PREFS", "Setting",i,"to",options[i],"in local storage");
					localStorage.setItem("prefs."+i, JSON.stringify(options[i]));
				} else {
					debug.debug("PREFS", "Setting",i,"to",options[i],"on backend");
					prefsToSave[i] = options[i];
				}
			}
			if (Object.keys(prefsToSave).length > 0) {
				debug.debug("PREFS",'Saving to backend', JSON.stringify(prefsToSave));
				try {
					var response = await fetch(
						'api/saveprefs/',
						{
							signal: AbortSignal.timeout(10000),
							body: JSON.stringify(prefsToSave),
							cache: 'no-store',
							method: 'POST',
							priority: 'high',
						}
					);
					if (!response.ok) {
						var t = await response.text();
						var msg = t ? t : response.status+' '+response.statusText;
						throw new Error(msg)
					}
				} catch (err) {
					debug.error("PREFS", 'Failed to save prefs!', err);
					infobar.permerror('Failed to save preferences to backend<br />'+err);
				}
			}
			if (callback) callback();
		},

		save_defaults: async function() {
			debug.trace('PREFS', 'Saving default frontend prefs');
			var to_send = {};
			$.each(prefs, function(i, v) {
				if (typeof(prefs[i]) != 'function') {
					to_send[i] = v;
				}
			});
			try {
				await fetch(
					'api/saveprefs/ui_defaults.php',
					{
						signal: AbortSignal.timeout(5000),
						body: JSON.stringify(to_send),
						cache: 'no-store',
						method: 'POST',
						priority: 'low',
					}
				);
				infobar.notify('Defaults Have Been Saved');
			} catch (err) {
				debug.error("PREFS", "Failed to save defaults", err);
				infobar.error('Failed to save defaults');
			}
		},

		power_off: async function() {
			$.post('api/power/?off=true');
		},

		power_restart: async function() {
			$.post('api/power/?restart=true');
		},

		togglePref: function(event) {
			debug.debug("PREFS","Toggling",event);
			var prefobj = new Object;
			var prefname = $(this).attr("id");
			if (event === null) {
				debug.warn('PREFS', 'Event is NULL');
				// Event will be null if we've called into this through
				// $.proxy - like we have to in a floatingMenu.
				// UPDATE - actually not sure if this is true any more
				prefobj[prefname] = !$(this).is(":checked");
			} else {
				prefobj[prefname] = $(this).is(":checked");
			}
			var callback = null;
			switch (prefname) {
				case 'downloadart':
					coverscraper.toggle($("#"+prefname).is(":checked"));
					break;

				case 'hide_albumlist':
					callback = function() { hidePanel('albumlist') }
					break;

				case 'hide_searcher':
					callback = function() { hidePanel('searcher') }
					break;

				case 'hide_filelist':
					callback = function() { hidePanel('filelist') }
					break;

				case 'hide_radiolist':
					callback = function() { hidePanel('radiolist') }
					break;

				case 'hide_podcastslist':
					callback = function() { hidePanel('podcastslist') }
					break;

				case 'hide_audiobooklist':
					callback = function() { hidePanel('audiobooklist') }
					break;

				case 'hide_playlistslist':
					callback = function() { hidePanel('playlistslist') }
					break;

				case 'hide_pluginplaylistslist':
					callback = function() { hidePanel('pluginplaylistslist') }
					break;

				case 'hidebrowser':
					callback = layoutProcessor.hideBrowser;
					break;

				case "tradsearch":
					callback = setAvailableSearchOptions;
					break;

				case 'sortbycomposer':
				case 'composergenre':
					$('[name="donkeykong"]').makeFlasher({flashtime: 0.5, repeats: 3});
					break;

				case 'displaycomposer':
					debug.log("PREFS","Display Composer Option was changed");
					callback = player.controller.doTheNowPlayingHack;
					break

				case "sortbydate":
				case "sort_ab_bydate":
				case "notvabydate":
					callback = layoutProcessor.changeCollectionSortMode;
					break;

				case 'player_in_titlebar':
					callback = infobar.forceTitleUpdate;
					break;

				case "hide_master_volume":
					callback = reloadWindow;
					break;

				case "use_albumart_in_playlist":
					callback = playlist.repopulate;
					break;

				case "touch_help":
					callback = prefs.set_touch_help;
					break;

			}
			prefs.save(prefobj, callback);
		},

		set_touch_help: function() {
			if (prefs.touch_help) {
				$('body').addClass('touchhelp');
			} else {
				$('body').removeClass('touchhelp');
			}
		},

		toggleRadio: function(event) {
			debug.trace('PREFS', 'Toggling radio', $(this));
			var defer = false;
			var prefobj = new Object;
			var prefname = $(this).attr("name");
			var prefsave = prefname.replace(/_duplicate\d+/, '');
			prefobj[prefsave] = $('[name='+prefname+']:checked').val();
			var callback = null;
			switch(prefsave) {
				case 'clickmode':
					callback = setPlayClickHandlers;
					break;

				case 'currenthost':
					defer = true;
					prefobj.player_backend = '';
					offerToTransferPlaylist();
					break;

			}
			if (defer) {
				deferredPrefs = structuredClone(prefobj);
			} else {
				prefs.save(prefobj, callback);
			}
		},

		setPrefs: async function() {

			$.each($('.autoset'), function() {
				debug.debug('SETPREFS','Checkbox',$(this).attr("id"), prefs[$(this).attr("id")]);
				$(this).prop("checked", prefs[$(this).attr("id")]);
			});

			$.each($('.autoset_player'), function() {
				debug.debug('SETPREFS','Checkbox',$(this).attr("id"), prefs.get_player_param($(this).attr("id")));
				$(this).prop("checked", prefs.get_player_param($(this).attr("id")));
			});

			$.each($('.saveotron'), function() {
				if ($(this).hasClass('arraypref')) {
					var a = prefs[$(this).attr("id")];
					$(this).val(a.join());
				} else {
					$(this).val(prefs[$(this).attr("id")]);
				}
			});

			$.each($('.saveomatic'), function() {
				var prefname = $(this).attr("id").replace(/selector/,'');
				$(this).val(prefs[prefname]);
			});

			$.each($('.savulon'), function() {
				var prefname = $(this).attr("name");
				var prefsave = prefname.replace(/_duplicate\d+/, '');
				if (prefs[prefsave]) {
					if (!$("[name="+prefname+"][value='"+prefs[prefsave]+"']").is(':checked')) {
						debug.log('SETPREFS','Radio',prefname,prefs[prefsave]);
						$("[name="+prefname+"][value='"+prefs[prefsave]+"']").prop("checked", true);
					}
				} else {
					debug.warn('SETPREFS', 'No Value for',prefsave);
				}
			});

			for (var menu of menus_to_save_state_for) {
				if (prefs[menu+'_isopen']) {
					$('#'+menu).show();
				}
			}

		},

		saveSelectBoxes: function(event) {
			var prefobj = new Object();
			var prefname = $(event.target).attr("id").replace(/selector/,'');
			prefobj[prefname] = $(event.target).val();
			var callback = null;

			switch(prefname) {
				case "skin":
					// Because some skins require the info panel
					prefobj.hidebrowser = false;
					prefobj.sourceswidthpercent = 25;
					prefobj.playlistwidthpercent = 25;
					callback = reloadWindow;
					break;

				case "theme":
				case "icontheme":
				case "fontfamily":
					callback = prefs.setTheme;
					break;

				case 'fontsize':
					set_font_size(prefobj.fontsize);
					callback = prefs.postUIChange;
					break;

				case 'coversize':prefs/
					set_cover_size(prefobj.coversize);
					callback = prefs.postUIChange;
					break;

				// case "lastfm_country_code":
				// 	prefobj.country_userset = true;
				// 	break;

				case 'podcast_sort_0':
				case 'podcast_sort_1':
				case 'podcast_sort_2':
				case 'podcast_sort_3':
					callback = podcasts.reloadList;
					break;

				case 'sortresultsby':
					prefobj.actuallysortresultsby = (prefobj.sortresultsby == 'sameas') ? prefs.sortcollectionby : prefobj.sortresultsby;
					callback = function() {
						layoutProcessor.changeCollectionSortMode();
						searchManager.search();
					}
					break;

				case 'sortcollectionby':
					prefobj.actuallysortresultsby = (prefs.sortresultsby == 'sameas') ? prefobj.sortcollectionby : prefs.actuallysortresultsby;
					callback = layoutProcessor.changeCollectionSortMode;
					break;

				case 'collectionrange':
				case 'collectiondomains':
					callback = layoutProcessor.changeCollectionSortMode;
					break;

				case 'interface_language':
					callback = reloadWindow;
					break;

				case 'headerbar_position':
					callback = prefs.change_headerbar;
					break;


			}
			prefs.save(prefobj, callback);
		},

		change_headerbar: function() {
			if (prefs.headerbar_position == 'top') {
				$('body').removeClass('headertop').removeClass('headerbottom').addClass('headertop');
			} else {
				$('body').removeClass('headertop').removeClass('headerbottom').addClass('headerbottom');
			}
		},

		saveTextBoxes: function() {
			clearTimeout(textSaveTimer);
			textSaveTimer = setTimeout(doTheSave, 1000);
		},

		setTheme: function() {
			// $('body').css('background-color', 'var(--apple-are-twats-colour');
			clearTimeout(uichangetimer);
			themeManager.teardown();
			themeManager.init = emptyfunction;
			themeManager.teardown = emptyfunction;
			var theme = prefs.theme;
			if (removed_themes.indexOf(theme) > -1) {
				theme = 'Numismatist.css';
				$("#themeselector").val(theme);
				prefs.save({theme: 'Numismatist.css'});
			}
			clearCustomBackground();
			// Use a different version every time to ensure the browser doesn't cache.
			// Browsers are funny about CSS.
			var t = Date.now();
			// Some browsers (Chrome, Safari) don't fire a load event on the theme element unless we delete and re-create it
			// Even then we have a fudge timer, just in case
			set_font_size(prefs.fontsize);
			set_cover_size(prefs.coversize);
			uichangetimer = setTimeout(prefs.postUIChange, 3000);
			$('#theme').remove();
			$(
				'<link>',
				{id: 'theme', rel: 'stylesheet', type: 'text/css', href: "gettheme.php?version="+t
				+'&theme='+theme+
				'&fontfamily='+prefs.fontfamily+
				'&icontheme='+prefs.icontheme}
			).on('load', prefs.postUIChange).appendTo('head');
			try {
				$.getScript('themes/'+theme+'.js')
					.done(function() {
						debug.log('PREFS','Loaded theme script for',theme);
						themeManager.init();
					})
					.fail(function(jqxhr, settings, exception) {
						debug.log('PREFS', 'Theme',theme,'does not have a manager script');
					});
			} catch(err) {
				debug.error('PREFS','Error loading theme script',err);
			}
			loadBackgroundImages();
			setTimeout(prefs.fuckoffapple, 1000);
		},

		fuckoffapple: function() {
			// $('body').css('background-color', 'unset');
		},

		postUIChange: function() {
			clearTimeout(uichangetimer);
			debug.debug('PREFS','Post UI Change actions');
			$('#theme').off('load');
			prefs.rgbs = null;
			prefs.maxrgbs = null;
			$('.rangechooser').rangechooser('fill');
			if (typeof charts !== 'undefined') {
				charts.reloadAll();
			}
			if (typeof(layoutProcessor) != 'undefined') {
				uiHelper.adjustLayout();
			}
			if ($('#backimunger').length > 0) {
				backimagemanager.populate();
			}
		},

		updateImageManager: function() {
			if ($('#backimunger').length > 0) {
				$('.back-image.highlighted').removeClass('highlighted');
				var u = portraitImage.src.substr(portraitImage.src.indexOf('prefs/'));
				$('input.back-filename[value="'+u+'"]').parent().addClass('highlighted');
				u = landscapeImage.src.substr(landscapeImage.src.indexOf('prefs/'));
				$('input.back-filename[value="'+u+'"]').parent().addClass('highlighted');
			}
		},

		setBgImage: function(orientation, url) {
			switch (orientation) {
				case 'portrait':
					portraitImage.src = url;
					break;

				case 'landscape':
					landscapeImage.src = url;
					break;
			}
		},

		removeCurrentBackground: function() {
			var ws = getWindowSize();
			var to_remove;
			if (ws.x > ws.y) {
				debug.log('PREFS', 'Deleting Landscape Background Image', landscapeImage.src);
				to_remove = landscapeImage.src;
			} else {
				debug.log('PREFS', 'Deleting Portrait Background Image', portraitImage.src);
				to_remove = portraitImage.src;
			}
			fetch('api/userbackgrounds/?deleteimage='+to_remove.substr(to_remove.indexOf('prefs/'))).then(updateCustomBackground)
		},

		clickBindType: function() {
			return prefs.clickmode == 'double' ? 'dblclick' : prefs.click_event;
		},

		save_prefs_for_open_menus: function(menu) {
			if (menus_to_save_state_for.indexOf(menu) != -1) {
				let tosave = {};
				tosave[menu+'_isopen'] = !prefs[menu+'_isopen'];
				prefs.save(tosave);
			}
		},

		manage_bg_images: function() {
			pluginManager.autoOpen(language.gettext("manage_bgs"));
		},

		rgbs: null

	}

}();


