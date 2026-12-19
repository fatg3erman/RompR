var faveArtistRadio = function() {

	return {

		setup: function() {
			//
			// Favourite Artists (Music from Everywhere)
			//
			if (player.hasOnlineSources()) {
				$('#pluginplaylists_everywhere').append(playlist.radioManager.standardBox('faveArtistRadio', null, 'newimages/fave-artists.png', language.gettext('label_radio_fartist')));
			} else {
				$('#pluginplaylists_everywhere').prev().remove();
				$('#pluginplaylists_everywhere').prev().remove();
			}
		}
	}
}();

var singleArtistRadio = function() {

	var tuner;
	var artist;

	return {

		setup: function() {
			//
			// Tracks By Artist (Music from Everywhere)
			//
			if (player.hasOnlineSources()) {
				$('#pluginplaylists_everywhere').append(playlist.radioManager.textEntry('newimages/artist-icon.png', language.gettext('label_singleartistradio'), 'singart_radio'));
				$('button[name="singart_radio"]').on(prefs.click_event, function() {
					var v = $('#singart_radio').val();
					if (v != '') {
						playlist.radioManager.load('faveArtistRadio', v);
					}
				});
			}
		}
	}
}();

var lastFMTrackRadio = function() {

	return {
		setup: function() {
			if (lastfm.isLoggedIn && player.hasOnlineSources()) {
				//
				// Last.FM Mix Radio (Music from Everywhere). Uses favourite tracks to get recommendations
				//
				var holder = $("#pluginplaylists_everywhere");
				['7day', '1month', '12month', 'overall'].forEach(function(l) {
					holder.append(playlist.radioManager.standardBox('lastFMTrackRadio', l, 'newimages/lastfm-icon.png', language.gettext('label_lastfm_mix_'+l), 'lastfmlogin-required notenabled'));
				});
			}
		}
	}
}();

var lastFMArtistRadio = function() {

	return {

		setup: function() {
			if (lastfm.isLoggedIn && player.hasOnlineSources()) {
				//
				// Last.FM Lucky Dip (Music from Everywhere). Uses favourite artists to get recommendations
				//
				var holder = $("#pluginplaylists_everywhere");
				['7day', '1month', '12month', 'overall'].forEach(function(l) {
					holder.append(playlist.radioManager.standardBox('lastFMArtistRadio', l, 'newimages/lastfm-icon.png', language.gettext('label_lastfm_dip_'+l), 'lastfmlogin-required notenabled'));
				});
			}
		}
	}
}();

var mixRadio = function() {

	return {

		setup: function() {

			if (player.hasOnlineSources()) {
				//
				// Favourite Artists and Related Artists (using Spotify API)
				//
				$('#pluginplaylists_everywhere').append(playlist.radioManager.standardBox('mixRadio', null, 'newimages/fave-artists-and-related.png', language.gettext('label_radio_mix')));
			}
		}
	}
}();

var recommendationsRadio = function() {

	return {

		setup: function() {

			if (player.hasOnlineSources()) {
				//
				// Recommendations For You
				//
				$('#pluginplaylists_everywhere').append(playlist.radioManager.standardBox('recommendationsRadio', null, 'newimages/recc.png', language.gettext('label_radio_recommended')));
			}
		}
	}
}();

var yourMixRadio = function() {

	return {

		setup: function() {

			if (player.hasOnlineSources()) {
				//
				// Recommendations For You
				//
				$('#pluginplaylists_everywhere').append(playlist.radioManager.standardBox('yourMixRadio', null, 'newimages/monthlymix.png', language.gettext('label_radio_yourmix')));
			}
		}
	}
}();


playlist.radioManager.register("recommendationsRadio", recommendationsRadio, 'radios/code/recommendationsradio.js');
playlist.radioManager.register("yourMixRadio", yourMixRadio, 'radios/code/yourmixradio.js');
playlist.radioManager.register("faveArtistRadio", faveArtistRadio, 'radios/code/faveartistradio.js');
playlist.radioManager.register("mixRadio", mixRadio, 'radios/code/mixradio.js');
playlist.radioManager.register("singleArtistRadio", singleArtistRadio, 'radios/code/singleartistradio.js');
playlist.radioManager.register("lastFMTrackRadio", lastFMTrackRadio, 'radios/code/lastfmtrackradio.js');
playlist.radioManager.register("lastFMArtistRadio", lastFMArtistRadio, 'radios/code/lastfmartistradio.js');
