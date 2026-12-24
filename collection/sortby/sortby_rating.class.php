<?php

class sortby_rating extends sortby_base {

	const SORT_BY_ARTIST = false;

	public function root_sort_query() {
		$db = &prefs::$database;
		$result = prefs::$database->generic_sql_query(
			"SELECT DISTINCT Rating
				FROM Ratingtable
				JOIN Tracktable USING (TTindex)
			WHERE
				Uri IS NOT NULL
				AND Hidden = 0
				AND Rating > 0
				{$db->track_domain_check(prefs::get_pref('collectiondomains'), $this->why)}
				{$db->track_date_check(prefs::get_pref('collectionrange'), $this->why)}
				{$this->filter_root_on_why()}
			ORDER BY Rating ASC",
		false, PDO::FETCH_ASSOC);
		foreach ($result as $rating) {
			yield $rating;
		}
	}

	public function album_sort_query($unused) {
		$sflag = $this->filter_album_on_why();
		$qstring =
		"SELECT Albumtable.*, Artisttable.Artistname, '{$this->why}' AS why
			FROM Albumtable
			JOIN Artisttable ON (Albumtable.AlbumArtistindex = Artisttable.Artistindex)
			WHERE Albumindex IN
				(SELECT DISTINCT Albumindex FROM
				Tracktable JOIN Ratingtable USING (TTindex)
				WHERE Rating = ".$this->who." AND ";
		$qstring .= "Tracktable.Uri IS NOT NULL AND Tracktable.Hidden = 0 ".
		prefs::$database->track_domain_check(prefs::get_pref('collectiondomains'), $this->why)." ".
		prefs::$database->track_date_check(prefs::get_pref('collectionrange'), $this->why)." ".
		$sflag.")";
		$qstring .= " ORDER BY ";
		$qstring .= $this->album_artist_sort(static::SORT_BY_ARTIST);
		$qstring .= $this->year_sort();
		$qstring .= $this->album_sort(true);
		$result = prefs::$database->generic_sql_query($qstring, false, PDO::FETCH_ASSOC);
		foreach ($result as $album) {
			$album['why'] = $this->why;
			$album['id'] = $this->why.'album'.$album['Albumindex'].'_'.$this->who;
			$album['class'] = 'album';
			yield $album;
		}
	}

	public function output_root_list() {
		$count = 0;
		foreach ($this->root_sort_query() as $rating) {
			print uibits::artistHeader($this->why.'rating'.$rating['Rating'], '<i class="rating-icon-big icon-'.$rating['Rating'].'-stars"></i>');
			$count++;
		}
		return $count;
	}

	public function output_root_fragment($rat) {
		logger::log('SORTBY_RATING','Generating rating fragment',$this->why,'rating',$rat);
		$singleheader = $this->initial_root_insert();
		foreach ($this->root_sort_query() as $rating) {
			if ($rating['Rating'] != $rat) {
				$singleheader['type'] = 'insertAfter';
				$singleheader['where'] = $this->why.'rating'.$rating['Rating'];
			} else {
				$singleheader['html'] = uibits::artistHeader($this->why.'rating'.$rating['Rating'], '<i class="rating-icon-big icon-'.$rating['Rating'].'-stars"></i>');
				$singleheader['id'] = $this->why.'rating'.$rat;
				return $singleheader;
			}
		}
		logger::error('SORTBY_RATING','Did not find position for',$this->why,'rating',$rating);
	}

	public function output_album_list($unused = false, $do_controlheader = true) {
		logger::log("SORTBY_RATING", "Generating albums for",$this->why,$this->what,$this->who);
		$count = 0;
		if ($do_controlheader) {
			print uibits::albumControlHeader(false, $this->why, 'rating', $this->who, '<i class="rating-icon-big icon-'.$this->who.'-stars"></i>');
		}
		$current_artist = null;
		uibits::pre_radio();
		foreach ($this->album_sort_query($unused) as $album) {
			if (static::SORT_BY_ARTIST && $album['Artistname'] != $current_artist) {
				$current_artist = $album['Artistname'];
				uibits::end_section();
				print $this->artistBanner($current_artist, $album['AlbumArtistindex'], $this->who);
			}
			print uibits::albumHeader($album);
			$count++;
		}
		uibits::end_section();
		if ($count == 0 && $this->why != 'a') {
			uibits::noAlbumsHeader();
		}
		uibits::post_radio();
		return $count;
	}

	public function output_album_fragment($albumindex, $unused = true, $do_controlheader = true) {
		logger::log("SORTBY_RATING", "Generating album header fragment",$this->why,'album',$albumindex,$this->who);
		$singleheader = $this->initial_album_insert($this->why);
		$artistindex = null;
		foreach ($this->album_sort_query($unused) as $album) {
			if ($album['Albumindex'] != $albumindex) {
				$singleheader['where'] = $this->why.'album'.$album['Albumindex'].'_'.$this->who;
				$singleheader['type'] = 'insertAfter';
				$artistindex = $album['AlbumArtistindex'];
			} else {
				$singleheader['html'] = uibits::albumHeader($album);
				$singleheader['id'] = $this->why.'album'.$albumindex.'_'.$this->who;
				if (static::SORT_BY_ARTIST && $artistindex != $album['AlbumArtistindex']) {
					$temp = $singleheader;
					$temp['id'] = $this->why.'artist'.$album['AlbumArtistindex'].'_'.$this->who;;
					$temp['html'] = $this->artistBanner(
						prefs::$database->simple_query('Artistname', 'Artisttable', 'Artistindex', $album['AlbumArtistindex'], 'Whoops'),
						$album['AlbumArtistindex'],
						$this->who
					);
					prefs::$database->returninfo['modifiedartists'][] = $temp;
					$singleheader['type'] = 'insertAfterArtist';
					$singleheader['where'] = $this->why.'artist'.$album['AlbumArtistindex'].'_'.$this->who;;
				}
				return $singleheader;
			}
		}
	}

	public function filter_track_on_why() {
		$retval = '';
		switch ($this->why) {
			case 'a':
				// Tracks from Collection //
				$retval = "AND isSearchResult < 2 AND isAudiobook = 0";
				break;

			case 'b':
				// Tracks from Search Results //
				$retval = "AND isSearchResult > 0";
				break;

			case 'r':
				// Only Tracks with Ratings //
				$retval = "AND isSearchResult < 2 AND r.TTindex IS NOT NULL";
				break;

			case 't':
				// Only Tracks with Tags //
				$retval = "AND isSearchResult < 2 AND tl.TTindex IS NOT NULL";
				break;

			case 'y':
				// Only Tracks with Tags and Ratings //
				$retval = "AND isSearchResult < 2 AND tl.TTindex IS NOT NULL AND r.TTindex IS NOT NULL";
				break;

			case 'u':
				// Only Tracks with Tags or Ratings //
				$retval = "AND isSearchResult < 2 AND (tl.TTindex IS NOT NULL OR r.TTindex IS NOT NULL)";
				break;

			case 'z':
				// Audiobooks //
				$retval = "AND isSearchResult < 2 AND isAudiobook > 0";
				break;

			default:
				logger::error('SORTBY', 'Unknown WHY :',$this->why);
				break;
		}
		if ($this->when) {
			$retval .= " AND Rating = ".$this->when;
		}
		return $retval;
	}

	public function get_modified_root_items() {
		$result = prefs::$database->generic_sql_query(
			"SELECT DISTINCT Rating FROM Albumtable
			JOIN Tracktable USING (Albumindex)
			JOIN Ratingtable USING (TTindex)
			WHERE justUpdated = 1 ".$this->filter_root_on_why());
		foreach ($result as $mod) {
			prefs::$database->returninfo['modifiedartists'][] = $this->output_root_fragment($mod['Rating']);
		}
		for ($i = 1; $i < 6; $i++) {
			$qstring = "SELECT COUNT(TTindex) AS num FROM Tracktable JOIN Ratingtable USING (TTindex) WHERE Rating = ".$i." ".$this->filter_root_on_why();
			$count = prefs::$database->generic_sql_query($qstring, false, null, 'num', 0);
			if ($count == 0) {
				logger::log('SORTBY_RATING', 'Rating',$i,'is empty');
				prefs::$database->returninfo['deletedartists'][] = $this->why.'rating'.$i;
			}
		}
	}

	public function get_modified_albums() {
		$result = prefs::$database->generic_sql_query('SELECT Albumindex, AlbumArtistindex FROM Albumtable WHERE justUpdated = 1');
		foreach ($result as $mod) {
			// Need to consider every value of rating, otherwise empty ones don't get removed
			foreach (array(1,2,3,4,5) as $rating) {
				$numtracks = $this->album_rating_trackcount($mod['Albumindex'], $rating);
				logger::log('SORTBY_RATING', $this->why.'album'.$mod['Albumindex'].'_'.$rating,'has',$numtracks,'tracks of interest');
				if ($numtracks == 0) {
					prefs::$database->returninfo['deletedalbums'][] = $this->why.'album'.$mod['Albumindex'].'_'.$rating;
					if (static::SORT_BY_ARTIST) {
						$atc = $this->artist_rating_albumcount($mod['AlbumArtistindex'], $rating);
						if ($atc == 0) {
							prefs::$database->returninfo['deletedartists'][] = $this->why.'artist'.$mod['AlbumArtistindex'].'_'.$rating;
						}
					}
				} else {
					$lister_class = 'sortby_'.$this->what;
					$lister = new $lister_class($this->why.$this->what.$rating);
					$r = $lister->output_album_fragment($mod['Albumindex']);
					$lister = new $lister_class($this->why.'album'.$mod['Albumindex'].'_'.$rating);
					$r['tracklist'] = $lister->output_track_list(true);
					prefs::$database->returninfo['modifiedalbums'][] = $r;
				}
			}
		}
	}

	public function get_added_tracks() {
		$artistprefix = $this->why."rating";
		$albumprefix = $this->why."album";
		prefs::$database->returninfo['addedtracks'] =
			prefs::$database->generic_sql_query(
				"SELECT
					CONCAT('$artistprefix', Rating) aS artistindex,
					CONCAT('$albumprefix', Albumindex, '_', Rating) AS albumindex,
					Uri AS trackuri,
					isAudioBook AS isaudiobook
				FROM
					Tracktable
					JOIN Albumtable USING (Albumindex)
					JOIN Ratingtable USING (TTindex)
				WHERE
					justAdded = 1 AND Hidden = 0"
			);
	}

	private function artist_rating_albumcount($aai, $rating) {
		return prefs::$database->sql_prepare_query(false, null, 'num', 0,
			"SELECT COUNT(TTindex) AS num
			FROM Tracktable
			JOIN Albumtable USING (Albumindex)
			JOIN Ratingtable USING (TTindex)
			WHERE AlbumArtistindex = ? AND Rating = ?
			AND Hidden = 0 AND Uri IS NOT NULL AND Rating > 0
			{$this->filter_track_on_why()}",
			$aai,
			$rating
		);
	}

	private function album_rating_trackcount($albumindex, $rating) {
		return prefs::$database->sql_prepare_query(false, null, 'num', 0,
			"SELECT COUNT(TTindex) AS num
			FROM Tracktable JOIN Ratingtable USING (TTindex)
			WHERE Albumindex = ? AND Rating = ?
			AND Hidden = 0 AND Uri IS NOT NULL AND Rating > 0
			{$this->filter_track_on_why()}",
			$albumindex,
			$rating
		);
	}

	public function initial_album_insert() {
		// $what = prefs::get_sort_mode($this->why);
		return array (
			'type' => 'insertAtStart',
			'where' => $this->why.'rating'.$this->who,
			'why' => $this->why
		);
	}

	public function albums_for_artist() {
		// Usd when adding all tracks for artist to eg the Play Queue
		// Does not filter on r,t,y, or u
		foreach ($this->album_sort_query(false) as $album) {
			yield $this->why.'album'.$album['Albumindex'].'_'.$this->who;
		}
	}

}

?>
