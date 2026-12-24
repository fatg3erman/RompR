var info_lyrics = function() {

	var me = "lyrics";
	var displaytimer;
	var id;

	return {
		getRequirements: function(parent) {
			return ['file'];
		},

		collection: function(parent, artistmeta, albummeta, trackmeta) {

			debug.debug("LYRICS PLUGIN", "Creating data collection");

			var self = this;
			var synced = [];
			var syncing = false;

			function formatLyrics(data) {
				debug.trace("LYRICS PLUGIN","Formatting Lyrics", data);
				if (data.error) {
					return '<div class="lyrics"><h3 align=center>'+data.error+'</h3></div>';
				} else if (data.instrumental) {
					return '<h3 align=center>'+language.gettext("lyrics_instrumental")+'</h3>';
				} else if (
					(prefs.prefer_synced_lyrics && data.syncedLyrics && data.syncedLyrics.length > 0)
					|| (!data.plainLyrics && data.syncedLyrics && data.syncedLyrics.length > 0)
				) {
					let r = '<div id="'+self.id+'" class="lyrics"><h2 align="center">'+language.gettext("lyrics_lyrics")+'</h2>';
					data.syncedLyrics[0].line = data.syncedLyrics[0].line.replace(/^(\w)/, '<font size="120%">$1</font>');
					data.syncedLyrics.forEach(function(lyric, index) {
						r += '<p name="lyric_'+index+'">'+lyric.line+'</p>';
					});
					r += '</div>';
					self.synced = data.syncedLyrics;
					self.syncing = true;
					return r;
				} else if (data.plainLyrics) {
					l = data.plainLyrics.replace(/^(\w)/, '<font size="120%">$1</font>');
					l = l.replace(/\n/g, '<br>');
					return '<div class="lyrics"><h2 align="center">'+language.gettext("lyrics_lyrics")+'</h2><p>'+l+'</p></div>';
				}
			}

			function getSearchArtist() {
				return (albummeta.artist && albummeta.artist != "") ? albummeta.artist : parent.playlistinfo.trackartist;
			}

			this.startAfterSpecial = function() {
			}

			this.find_next_lyric = function() {
				clearTimeout(self.displaytimer);
				if (!trackmeta.lyrics.layout.visible()) {
					return;
				}
				if (!self.syncing) return;

				var progress = player.status.elapsed;
				if (player.status.state == 'play') {
					progress = (Date.now()/1000) - player.status.trackstarttime;
				}
				if (!progress || player.status.state != 'play') {
					self.displaytimer = setTimeout(self.find_next_lyric, 1000);
					return;
				}
				var interval = self.synced[0].time - progress;
				self.synced.forEach(function(l, i) {
					if (progress >= l.time && (i == self.synced.length-1 || progress < self.synced[i+1].time)) {

						debug.mark("LYRICS", "Displaying", progress, l.time, l.line)

						$(".currentlyric.playlistcurrentitem").removeClass("currentlyric playlistcurrentitem");
						$('#'+self.id).children('[name="lyric_'+i+'"]').addClass("currentlyric playlistcurrentitem");
						// uiHelper.scrollLyrics($('[name="lyric_'+i+'"]'));
						if (i < self.synced.length - 1) {
							interval = self.synced[i+1].time - progress;
						}
						return false;
					}
				});

				if (!interval || interval < 0) {
					interval = 1;
				}
				self.displaytimer = setTimeout(self.find_next_lyric, interval*1000);
			}

			this.get_lyrics = function() {
				lyrics.get_lyrics(player.status.file, getSearchArtist(), trackmeta.name, playlist.getCurrent('Time'), self.gotLyrics, self.gotLyrics)
			}

			this.gotLyrics = function(data) {
				debug.log("LYRICS", data);
				trackmeta.lyrics.lyrics = data;
				self.doBrowserUpdate();
			}

			this.populate = async function() {

				// info.file will populate the lyrics metadata. Don't do it here
				parent.updateData({
					lyrics: {
						lyrics: ''
					},
					triggers: {
						lyrics: {
							lyrics: self.do_lyrics
						}
					}
				}, trackmeta);

				parent.updateData({
						lyrics: {}
					},
					artistmeta
				);

				parent.updateData({
						lyrics: {}
					},
					albummeta
				);

				if (typeof artistmeta.lyrics.layout == 'undefined')
					artistmeta.lyrics.layout = new info_layout_empty();

				if (typeof albummeta.lyrics.layout == 'undefined')
					albummeta.lyrics.layout = new info_layout_empty();

				if (typeof trackmeta.lyrics.layout == 'undefined')
					trackmeta.lyrics.layout = new info_html_layout({title: trackmeta.name, type: 'track', source: me});

				self.id = hex_md5(artistmeta.name + trackmeta.name);
				self.do_lyrics();

			}

			this.do_lyrics = function() {
				if (trackmeta.lyrics.lyrics == '')
					return;

				if (trackmeta.lyrics.lyrics === null) {
					self.get_lyrics();
				} else {
					self.doBrowserUpdate();
				}
			}

			this.doBrowserUpdate = function() {
				if (trackmeta.name) {
					trackmeta.lyrics.layout.finish(null, trackmeta.name, formatLyrics(trackmeta.lyrics.lyrics));
					if (!trackmeta.lyrics.layout.visible()) {
						self.displaytimer = setTimeout(self.find_next_lyric, 1000);
					} else {
						self.find_next_lyric();
					}
				} else {
					trackmeta.lyrics.layout.finish(null, 'No Track');
				}
			}
		}

	}


}();

nowplaying.registerPlugin("lyrics", info_lyrics, "icon-doc-text-1", "button_lyrics");
