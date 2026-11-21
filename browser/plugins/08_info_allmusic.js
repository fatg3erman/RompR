var info_allmusic = function() {

	var me = "allmusic";
	var medebug = "ALLMUSIC PLUGIN";

	return {

		getRequirements: function(parent) {
			return ['musicbrainz'];
		},

		collection: function(parent, artistmeta, albummeta, trackmeta) {

			debug.debug(medebug, "Creating data collection");

			var self = this;

			this.populate = function() {
				parent.updateData({
					allmusic: {
						done_bio: false
					},
					triggers: {
						allmusic: {
							link: self.artist.tryForAllMusicBio
						}
					}
				}, artistmeta);

				parent.updateData({
					allmusic: {
						done_bio: false,
					},
					triggers: {
						allmusic: {
							link: self.album.tryForAllMusicBio
						}
					}
				}, albummeta);

				parent.updateData({
					allmusic: {}
				}, trackmeta);

				if (typeof artistmeta.allmusic.layout == 'undefined')
					self.artist.populate();

				if (typeof albummeta.allmusic.layout == 'undefined')
					self.album.populate();

				if (typeof trackmeta.allmusic.layout == 'undefined')
					trackmeta.allmusic.layout = new info_layout_empty();

			}

			this.handleClick = function(source, element, event) {

			}

			this.artist = function() {
				return {

					populate: function() {
						if (artistmeta.name == '') {
							artistmeta.allmusic.layout = new info_layout_empty();
						} else {
							artistmeta.allmusic.layout = new info_html_layout({title: artistmeta.name, type: 'artist', source: me});
							self.artist.tryForAllMusicBio();
						}

					},

					got_bio: function(data) {
						artistmeta.allmusic.layout.finish(artistmeta.allmusic.link, null, data);
					},

					gotnobio: function() {
						artistmeta.allmusic.layout.finish(artistmeta.allmusic.link, null, 'Could not find an Allmusic Biography');
					},

					tryForAllMusicBio: async function() {
						if (artistmeta.allmusic.done_bio || artistmeta.allmusic.link === '') {
							return;
						}
						artistmeta.allmusic.done_bio = true;
						debug.debug(medebug,"Getting allmusic bio from",artistmeta.allmusic.link);
						try {
							allmusic.get_artist_bio(artistmeta.allmusic.link, self.artist.got_bio, self.artist.gotnobio);
						} catch (err) {
							debug.log(medebug,"Didn't Get Allmusic Bio",data);
							self.artist.gotnobio();
						}
					}
				}
			}();

			this.album = function() {
				return {

					populate: function() {
						if (albummeta.name == '') {
							albummeta.allmusic.layout = new info_layout_empty();
						} else {
							albummeta.allmusic.layout = new info_html_layout({title: albummeta.name, type: 'album', source: me});
							self.album.tryForAllMusicBio();
						}
					},

					got_bio: function(data) {
						albummeta.allmusic.layout.finish(albummeta.allmusic.link, null, data);
					},

					gotnobio: function() {
						albummeta.allmusic.layout.finish(albummeta.allmusic.link, null, 'Could not find an Allmusic Review');
					},

					tryForAllMusicBio: async function() {
						if (albummeta.allmusic.done_bio || albummeta.allmusic.link === '') {
							return;
						}
						albummeta.allmusic.done_bio = true;
						debug.debug(medebug,"Getting allmusic review from",albummeta.allmusic.link);
						try {
							allmusic.get_album_bio(albummeta.allmusic.link, self.album.got_bio, self.album.gotnobio);
						} catch (err) {
							debug.log(medebug,"Didn't Get Allmusic Review",data);
							self.album.gotnobio();
						}
					}
				}
			}();
		}
	}
}();

nowplaying.registerPlugin("allmusic", info_allmusic, "icon-allmusic", "button_infoallmusic");
