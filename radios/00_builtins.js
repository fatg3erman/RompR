var starRadios = function() {

	return {

		setup: function() {

			//
			// 1 star etc
			//
			for (var i = 1; i <= 5; i++) {
				$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', i+'stars', 'icon-'+i+'-stars', language.gettext('playlist_xstar', [i])));
			}

			//
			// All Tracks at random
			//
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'allrandom', 'newimages/randomtracks.png', language.gettext('label_allrandom')));

			//
			// All Albums at random
			//
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'randomalbums', 'newimages/randomalbums.png', language.gettext('label_randomalbums')));

			//
			// Never Played Tracks
			//
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'neverplayed', 'newimages/unlistened.png', language.gettext('label_neverplayed')));

			//
			// Recently Played Tracks
			//
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'recentlyplayed', 'newimages/calendar-icon.png', language.gettext('label_recentlyplayed')));

			//
			// Favourite Tracks
			//
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'mostplayed', 'newimages/fave-tracks.png', language.gettext('label_mostplayed')));

			//
			// Favourite Albums
			//
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'favealbums', 'newimages/fave-albums.svg', language.gettext('label_favealbums')));

			//
			// Recently Added Tracks
			//
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'recentlyadded_random', 'newimages/newtracks.png', language.gettext('label_recentlyadded_random')));
			$('#pluginplaylists').append(playlist.radioManager.standardBox('starRadios', 'recentlyadded_byalbum', 'newimages/newalbums.png', language.gettext('label_recentlyadded_byalbum')));

			//
			// Tag
			//
			var a = $('<div>', {class: "menuitem fullwidth"}).appendTo('#pluginplaylists');
			var c = $('<div>', {class: "containerbox expand spacer vertical-centre radio-dropdown diddlypiddly"}).
				appendTo(a).makeTagMenu({
				textboxname: 'cynthia',
				placeholder: 'Tag',
				labelhtml: '<img class="svg-square" src="newimages/tag-icon.png" />',
				populatefunction: tagAdder.populateTagMenu,
				buttontext: language.gettext('button_playradio'),
				buttonfunc: starHelpers.tagPopulate
			});

			//
			// Genre
			//
			var a = $('<div>', {class: "menuitem fullwidth"}).appendTo('#pluginplaylists');
			var c = $('<div>', {class: "containerbox expand spacer vertical-centre radio-dropdown diddlypiddly"}).
				appendTo(a).makeTagMenu({
				textboxname: 'farrago',
				placeholder: 'Genre',
				labelhtml: '<img class="svg-square" src="newimages/genre-icon.png" />',
				populatefunction: starHelpers.populateGenreMenu,
				buttontext: language.gettext('button_playradio'),
				buttonfunc: starHelpers.genrePopulate
			});

			//
			// Artist
			//
			var a = $('<div>', {class: "menuitem fullwidth"}).appendTo('#pluginplaylists');
			var c = $('<div>', {class: "containerbox expand spacer vertical-centre radio-dropdown diddlypiddly"}).
				appendTo(a).makeTagMenu({
				textboxname: 'bobblehat',
				placeholder: 'Tracks By Artist',
				labelhtml: '<img class="svg-square" src="newimages/artist-icon.png" />',
				populatefunction: starHelpers.populateArtistMenu,
				buttontext: language.gettext('button_playradio'),
				buttonfunc: starHelpers.artistPopulate
			});

		}

	}
}();

var starHelpers = function() {
	return {

		tagPopulate: function() {
			playlist.radioManager.load('starRadios', 'tag+'+$('[name="cynthia"]').val());
		},

		genrePopulate: function() {
			playlist.radioManager.load('starRadios', 'genre+'+$('[name="farrago"]').val());
		},


		artistPopulate: function() {
			playlist.radioManager.load('starRadios', 'artist+'+$('[name="bobblehat"]').val());
		},

		populateGenreMenu: function(callback) {
			metaHandlers.genericQuery(
				'getgenres',
				callback,
				metaHandlers.genericFail
			);
		},

		populateArtistMenu: function(callback) {
			metaHandlers.genericQuery(
				'getartists',
				callback,
				metaHandlers.genericFail
			);
		},

		populateAlbumArtistMenu: function(callback) {
			metaHandlers.genericQuery(
				'getalbumartists',
				callback,
				metaHandlers.genericFail
			);
		}

	}
}();

playlist.radioManager.register("starRadios", starRadios, 'radios/code/starRadios.js');
