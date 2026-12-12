# The Info Panel

The Info Panel will display information about the currently playing Artist, Album, and Track drawn from a choice of online sources.
You can also get Lyrics (works best with local files tagged with Lyrics), Soundcloud information (if you're playing a track from Mopidy-Soundcloud) and Youtube videos.

## Last.FM

The Last.FM panel gives you any biographical information that can be found for the current Artist, Album, and Track on Last.FM.

![](images/infopanel3.png)

![](images/infopanel4.png)

If you are [logged in to Last.FM](/RompR/LastFM) ADD TAGS adds tags to the track on Last.FM.

If you want to keep your Last.FM tagging in sync with your RompЯ Collection, there is an option to 'Keep Tags In Sync With Last.FM' in the Configuration panel. When this is enabled, using either RompЯ's tags or the Last.FM panel will add (or remove) those tags to the track both on Last.FM and in RompЯ's Collection.

![](images/lfmsync.png)

You can also use the option 'Last.FM Love Means' to automatically add a rating to tracks in the collection when you click the 'Love' button in RompЯ, and to automatically Love the track on Last.FM if you give it that Rating in RompЯ.

## Collection Information

This panel displays information about the file being played. The information includes format information from the player,
and information from the Music Collection.

You can add tags and ratings to tracks from here, or add the track to the collection if it is from an online source.

This panel will also display every album from your Collection that contains a track by the current Artist, you can add tracks directly
to the play queue from here.

![](images/trackinfo.png)

## Wikipedia

This panel displays information from Wikipedia. Links can be followed and will be added to the history.

## Musicbrainz and Discogs

These attempt to provide a way to navigate the vast amount of information these two sources provide

## Soundcloud

Will only be visible if your Mopidy player supports Soundcloud playback

## Bandcamp

Displays information about the current artist from Bandcamp, if that Artist has a Bandcamp page. Albums can be browsed and there are links to Bandcamp pages where you can buy the albums. If your Mopidy installation supports
Bandcamp playback you can play tracks directly from this page. You can also add the albums to your collection or whishlist. Streaming these tracks uses Bandcamp's free 128kBit streams.

## Lyrics

Lyrics for songs will be displayed if they can be found. Either they can be extracted if they are embedded in your local files and you have set the Path To Local Music correctly as explained for [Album Art](/RompR/Album-Art-Manager#using-local-images),
or if you use [Mopidy-Beets](/RompR/Rompr-And-Mopidy) along with the Lyrics plugin for Beets, they can be retrieved from your Beets server.

RompR can now also use LRCLib (an online lyrics source) to get lyrics for almost any song. Local lyrics will always be preferred unless you have set the 'Prefer Synced Lyrics' option in the Preferences - in this case RompR will always try
to find synced lyrics if your files don't contain them. Synced lyrics display a highligt on the line that is currently being sung. Note - I've found the quality of the timing of LRCLib lyrics to be variable. If the highlights aren't correct that's almost certainly the cause.

![](images/lyrics.png)

## AllMusic

Displays an artist biography and an album review from AllMusic, if one can be found

## Videos

Displays YouTube videos related to the current track, if any can be found


