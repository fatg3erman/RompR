<?php

class sortby_genre extends sortby_base {

	const SORT_BY_ARTIST = false;

	public function root_sort_query() {
		$db = &prefs::$database;
		// This query gives us album artists only. It also makes sure we only get artists for whom we
		// have actual tracks (no album artists who appear only on the wishlist or who have only hidden tracks)
		// Using GROUP BY is faster than using SELECT DISTINCT
		// USING IN is faster than the double JOIN
		$result = prefs::$database->generic_sql_query(
			"SELECT Genre, Genreindex
				FROM Genretable AS g
				WHERE
				Genreindex IN
					(SELECT Genreindex FROM Tracktable
					WHERE Uri IS NOT NULL
					AND Hidden = 0
					{$db->track_domain_check(prefs::get_pref('collectiondomains'), $this->why)}
					{$db->track_date_check(prefs::get_pref('collectionrange'), $this->why)}
					{$this->filter_root_on_why()}
					)
				ORDER BY Genre ASC",
			false, PDO::FETCH_ASSOC
		);
		foreach ($result as $genre) {
			yield $genre;
		}
	}

	public function album_sort_query($force_artistname) {
		$sflag = $this->filter_album_on_why();

		$qstring =
		"SELECT Albumtable.*, Artisttable.Artistname, '{$this->why}' AS why
			FROM Albumtable
			JOIN Artisttable ON (Albumtable.AlbumArtistindex = Artisttable.Artistindex)
			WHERE Albumindex IN
			(SELECT DISTINCT Albumindex FROM Tracktable WHERE
			    Tracktable.Uri IS NOT NULL AND Tracktable.Hidden = 0
			    AND Tracktable.Genreindex = ".$this->who." ".
			prefs::$database->track_domain_check(prefs::get_pref('collectiondomains'), $this->why)." ".
			prefs::$database->track_date_check(prefs::get_pref('collectionrange'), $this->why)." ".
			$sflag.") ORDER BY ";
		$qstring .= $this->album_artist_sort(static::SORT_BY_ARTIST);
		$qstring .= $this->year_sort(true);
		$qstring .= $this->album_sort(true);
		$result = prefs::$database->generic_sql_query($qstring, false, PDO::FETCH_ASSOC);
		foreach ($result as $album) {
			// $album['why'] = $this->why;
			$album['id'] = $this->why.'album'.$album['Albumindex'];
			$album['class'] = 'album';
			yield $album;
		}
	}

	public function output_root_list() {
		logger::debug('SORTBY_GENRE', 'Generating Artist Root List');
		$count = 0;
		foreach ($this->root_sort_query() as $genre) {
			print uibits::artistHeader($this->why.$this->what.$genre['Genreindex'], $genre['Genre']);
			$count++;
		}
		return $count;
	}

	public function output_root_fragment($genreindex) {
		logger::log('SORTBY_GENRE','Generating genre fragment',$this->why,$this->what,$genreindex);
		$singleheader = $this->initial_root_insert();
		foreach ($this->root_sort_query() as $genre) {
			if ($genre['Genreindex'] != $genreindex) {
				$singleheader['type'] = 'insertAfter';
				$singleheader['where'] = $this->why.$this->what.$genre['Genreindex'];
			} else {
				$singleheader['html'] = uibits::artistHeader($this->why.$this->what.$genre['Genreindex'], $genre['Genre']);
				$singleheader['id'] = $this->why.$this->what.$genreindex;
				return $singleheader;
			}
		}
	}

	public function output_album_list($force_artistname = true, $do_controlheader = true) {
		logger::log("SORTBY_GENRE", "Generating albums for",$this->why,$this->what,$this->who);
		$count = 0;
		if ($do_controlheader) {
			print uibits::albumControlHeader(false, $this->why, $this->what, $this->who, $this->getGenreName());
		}
		$current_artist = null;
		uibits::pre_radio();
		foreach ($this->album_sort_query($force_artistname) as $album) {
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

	public function output_album_fragment($albumindex, $force_artistname = true, $do_controlheader = true) {
		logger::log("SORTBY_GENRE", "Generating album header fragment",$this->why,'album',$albumindex, $this->what);
		$singleheader = $this->initial_album_insert($this->why);
		$artistindex = null;
		foreach ($this->album_sort_query($force_artistname) as $album) {
			if ($album['Albumindex'] != $albumindex) {
				$singleheader['where'] = $this->why.'album'.$album['Albumindex'];
				$singleheader['type'] = 'insertAfter';
				$artistindex = $album['AlbumArtistindex'];
			} else {
				$singleheader['html'] = uibits::albumHeader($album);
				$singleheader['id'] = $this->why.'album'.$albumindex;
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

	public function get_modified_root_items() {
		logger::log("GENRE", 'Getting modded genres', $this->why, $this->what);
		$result = prefs::$database->generic_sql_query('SELECT DISTINCT Genreindex FROM Albumtable JOIN Tracktable USING (Albumindex) WHERE justUpdated = 1 AND Genreindex IS NOT NULL');
		foreach ($result as $mod) {
			logger::log("SORTBY_GENRE", "  Genre",$mod['Genreindex'],"has modified",$this->why,"albums");
			prefs::$database->returninfo['modifiedartists'][] = $this->output_root_fragment($mod['Genreindex']);
		}
		$result = prefs::$database->get_genre_bits();
		foreach ($result as $mod) {
			logger::log("GENREBITS_A",$mod['Albumindex'], $mod['Genreindex']);
			$atc = $this->genre_albumcount($mod['Genreindex']);
			if ($atc == 0) {
				logger::log("SORTBY_GENRE", "  Genre",$mod['Genreindex'],"has",$atc,$this->why,"albums");
				prefs::$database->returninfo['deletedartists'][] = $this->why.$this->what.$mod['Genreindex'];
			}
		}
	}

	public function get_modified_albums() {
		logger::log("GENRE", 'Getting modded albums', $this->why, $this->what);
		$result = prefs::$database->generic_sql_query('SELECT DISTINCT Albumindex, AlbumArtistindex, Genreindex FROM Albumtable JOIN Tracktable USING (Albumindex) WHERE justUpdated = 1 AND Genreindex IS NOT NULL');
		foreach ($result as $mod) {
			logger::log("SORTBY_GENRE", $this->why,"Album",$mod['Albumindex'],"genre",$mod['Genreindex'],"has been modified");
			$lister_class = 'sortby_'.$this->what;
			logger::log("SORTBY_GENRE", "Lister class is", $lister_class, $this->why.$this->what.$mod['Genreindex']);
			$lister = new $lister_class($this->why.$this->what.$mod['Genreindex']);
			$r = $lister->output_album_fragment($mod['Albumindex']);
			$lister = new $lister_class($this->why.'album'.$mod['Albumindex']);
			$r['tracklist'] = $lister->output_track_list(true);
			prefs::$database->returninfo['modifiedalbums'][] = $r;
		}
		// Get the list of Genres that have had tracks deleted from them, we need the ModifiedGenres table because the above JOIN doesn't work for this
		$result = prefs::$database->get_genre_bits();
		foreach ($result as $mod) {
			logger::log("GENREBITS",$mod['Albumindex'], $mod['Genreindex']);
			$atc = $this->album_genre_trackcount($mod['Albumindex'], $mod['Genreindex']);
			if ($atc == 0) {
				logger::log("SORTBY_GENRE", "  Album",$mod['Albumindex'],"genre",$mod['Genreindex'],"has",$atc,$this->why,"tracks");
				prefs::$database->returninfo['deletedalbums'][] = $this->why.'album'.$mod['Albumindex'];
				if (static::SORT_BY_ARTIST) {
					$aai = prefs::$database->simple_query("AlbumArtistindex", 'Albumtable', 'Albumindex', $mod['Albumindex'], null);
					$atc = $this->artist_genre_albumcount($aai, $mod['Genreindex']);
					if ($atc == 0) {
						logger::log("SORTBY_GENRE", "  Artist", $aai, "has no",$this->why,"tracks");
						prefs::$database->returninfo['deletedartists'][] = $this->why.'artist'.$aai.'_'.$mod['Genreindex'];
					}
				}
			}
		}
	}

	public function get_added_tracks() {
		$artistprefix = $this->why.$this->what;
		$albumprefix = $this->why."album";
		prefs::$database->returninfo['addedtracks'] =
			prefs::$database->generic_sql_query(
				"SELECT
					CONCAT('$artistprefix', Genreindex) aS artistindex,
					CONCAT('$albumprefix', Albumindex) AS albumindex,
					Uri AS trackuri,
					isAudioBook AS isaudiobook
				FROM
					Tracktable JOIN Albumtable USING (Albumindex)
				WHERE
					justAdded = 1 AND Hidden = 0"
			);
	}

	private function getGenreName() {
		return prefs::$database->simple_query('Genre', 'Genretable', 'Genreindex', $this->who,'');
	}

	public function initial_album_insert() {
		return array (
			'type' => 'insertAtStart',
			'where' => $this->why.$this->what.$this->who,
			'why' => $this->why
		);
	}

	private function genre_albumcount($genreindex) {
		return prefs::$database->sql_prepare_query(false, null, 'num', 0,
			"SELECT
				COUNT(Albumindex) AS num
			FROM
				Albumtable LEFT JOIN Tracktable USING (Albumindex)
			WHERE
				Genreindex = ?
				AND Hidden = 0
				AND Uri IS NOT NULL
				{$this->filter_track_on_why()}",
			$genreindex
		);
	}

	private function album_genre_trackcount($albumindex, $genreindex) {
		return prefs::$database->sql_prepare_query(false, null, 'num', 0,
			"SELECT
				COUNT(TTindex) AS num
			FROM
				Tracktable
			WHERE
				Albumindex = ?
				AND Genreindex = ?
				AND Hidden = 0
				AND Uri IS NOT NULL
				{$this->filter_track_on_why()}",
			$albumindex,
			$genreindex
		);
	}

	private function artist_genre_albumcount($aai, $genreindex) {
		return prefs::$database->sql_prepare_query(false, null, 'num', 0,
			"SELECT
				COUNT(Albumindex) AS num
			FROM
				Albumtable LEFT JOIN Tracktable USING (albumindex)
			WHERE
				AlbumArtistindex = ?
				AND Genreindex = ?
				AND Hidden = 0
				AND Uri IS NOT NULL
				{$this->filter_track_on_why()}",
			$aai,
			$genreindex
		);

	}

}

?>
