<?php

class sortby_tag extends sortby_base {

	const SORT_BY_ARTIST = false;

	public function root_sort_query() {
		$db = &prefs::$database;
		$result = prefs::$database->generic_sql_query(
			"SELECT DISTINCT Name, Tagindex
				FROM Tagtable
				JOIN TagListtable USING (Tagindex)
				JOIN Tracktable USING (TTindex)
			WHERE
				Uri IS NOT NULL
				AND Hidden = 0
				{$db->track_domain_check(prefs::get_pref('collectiondomains'), $this->why)}
				{$db->track_date_check(prefs::get_pref('collectionrange'), $this->why)}
				{$this->filter_root_on_why()}
			ORDER BY Name ASC",
			false, PDO::FETCH_ASSOC
		);

		foreach ($result as $tag) {
			yield $tag;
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
				Tracktable JOIN TagListtable USING (TTindex)
				WHERE Tagindex = ".$this->who." AND ";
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
		foreach ($this->root_sort_query() as $tag) {
			print uibits::artistHeader($this->why.'tag'.$tag['Tagindex'], $tag['Name']);
			$count++;
		}
		return $count;
	}

	public function output_root_fragment($tagindex) {
		logger::log('SORTBY_TAG','Generating tag fragment',$this->why,'tag',$tagindex);
		$singleheader = $this->initial_root_insert();
		foreach ($this->root_sort_query() as $tag) {
			if ($tag['Tagindex'] != $tagindex) {
				$singleheader['type'] = 'insertAfter';
				$singleheader['where'] = $this->why.'tag'.$tag['Tagindex'];
			} else {
				$singleheader['html'] = uibits::artistHeader($this->why.'tag'.$tag['Tagindex'], $tag['Name']);
				$singleheader['id'] = $this->why.'tag'.$tagindex;
				return $singleheader;
			}
		}
		logger::error('SORTBY_TAG','Did not find position for',$this->why,'tag',$tagindex);
	}

	public function output_album_list($unused = false, $do_controlheader = true) {
		logger::log("SORTBY_TAG", "Generating albums for",$this->why,$this->what,$this->who);
		$count = 0;
		if ($do_controlheader) {
			print uibits::albumControlHeader(false, $this->why, 'tag', $this->who, $this->getTagName());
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
		logger::log("SORTBY_TAG", "Generating album header fragment",$this->why,'album',$albumindex,$this->who);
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
					$temp['id'] = $this->why.'artist'.$album['AlbumArtistindex'].'_'.$this->who;
					$temp['html'] = $this->artistBanner(
						prefs::$database->simple_query('Artistname', 'Artisttable', 'Artistindex', $album['AlbumArtistindex'], 'Whoops'),
						$album['AlbumArtistindex'],
						$this->who
					);
					prefs::$database->returninfo['modifiedartists'][] = $temp;
					$singleheader['type'] = 'insertAfterArtist';
					$singleheader['where'] = $this->why.'artist'.$album['AlbumArtistindex'].'_'.$this->who;
				}
				return $singleheader;
			}
		}
	}

	private function getTagName() {
		return prefs::$database->simple_query('Name', 'Tagtable', 'Tagindex', $this->who,'');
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
			$retval .= " AND Tagindex = ".$this->when;
		}
		return $retval;
	}

	public function get_modified_root_items() {
		$result = prefs::$database->generic_sql_query(
			"SELECT DISTINCT Tagindex FROM Albumtable
			JOIN Tracktable USING (Albumindex)
			JOIN TagListtable USING (TTindex)
			WHERE justUpdated = 1 ".$this->filter_root_on_why());
		foreach ($result as $mod) {
			prefs::$database->returninfo['modifiedartists'][] = $this->output_root_fragment($mod['Tagindex']);
		}
		$result = prefs::$database->generic_sql_query(
			"SELECT Tagindex FROM Tagtable WHERE Tagindex NOT IN
			 	(SELECT DISTINCT Tagindex
			 		FROM
			 	TagListtable
			 	JOIN Tracktable USING (TTindex) WHERE Hidden = 0 ".$this->filter_root_on_why().")");
		foreach ($result as $mod) {
			prefs::$database->returninfo['deletedartists'][] = $this->why.'tag'.$mod['Tagindex'];
		}
	}

	public function get_modified_albums() {
		$result = prefs::$database->generic_sql_query('SELECT AlbumArtistindex, Albumindex FROM Albumtable WHERE justUpdated = 1');
		$tags = prefs::$database->sql_get_column("SELECT Tagindex FROM Tagtable", 0);
		foreach ($tags as $tag) {
			foreach ($result as $mod) {
				$tc = $this->album_tag_trackcount($mod['Albumindex'], $tag) ;
				if ($tc == 0) {
					prefs::$database->returninfo['deletedalbums'][] = $this->why.'album'.$mod['Albumindex'].'_'.$tag;
					if (static::SORT_BY_ARTIST && $this->artist_tag_trackcount($mod['AlbumArtistindex'], $tag) == 0) {
						prefs::$database->returninfo['deletedartists'][] = $this->why.'artist'.$mod['AlbumArtistindex'].'_'.$tag;
					}
				} else {
					$lister_class = 'sortby_'.$this->what;
					$lister = new $lister_class($this->why.$this->what.$tag);
					$r = $lister->output_album_fragment($mod['Albumindex']);
					$lister = new $lister_class($this->why.'album'.$mod['Albumindex'].'_'.$tag);
					$r['tracklist'] = $lister->output_track_list(true);
					prefs::$database->returninfo['modifiedalbums'][] = $r;
				}
			}
		}
	}

	private function album_tag_trackcount($albumindex, $tagindex) {
		return prefs::$database->sql_prepare_query(false, null, 'num', 0,
			"SELECT COUNT(TTindex) AS num
			FROM Tracktable JOIN TagListtable USING (TTindex)
			WHERE Albumindex = ? AND Tagindex = ?
			AND Hidden = 0 AND Uri IS NOT NULL
			{$this->filter_track_on_why()}",
			$albumindex,
			$tagindex
		);
	}

	private function artist_tag_trackcount($aai, $tagindex) {
		return prefs::$database->sql_prepare_query(false, null, 'num', 0,
			"SELECT COUNT(TTindex) AS num
			FROM Tracktable
				JOIN TagListtable USING (TTindex)
				JOIN Albumtable USING (Albumindex)
			WHERE AlbumArtistindex = ? AND Tagindex = ?
			AND Hidden = 0 AND Uri IS NOT NULL
			{$this->filter_track_on_why()}",
			$aai,
			$tagindex
		);
	}

	public function get_added_tracks() {
		$artistprefix = $this->why.'tag';
		$albumprefix = $this->why."album";
		prefs::$database->returninfo['addedtracks'] =
			prefs::$database->generic_sql_query(
				"SELECT
					CONCAT('$artistprefix', Tagindex) aS artistindex,
					CONCAT('$albumprefix', Albumindex, '_', Tagindex) AS albumindex,
					Uri AS trackuri,
					isAudioBook AS isaudiobook
				FROM
					Tracktable
					JOIN Albumtable USING (Albumindex)
					JOIN TagListtable USING (TTindex)
				WHERE
					justAdded = 1 AND Hidden = 0"
			);
	}

	public function initial_album_insert() {
		return array (
			'type' => 'insertAtStart',
			'where' => $this->why.'tag'.$this->who,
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
