---
description: Adding and listening to internet radio stations in Koel, with playback direct from the station's own address, ICY metadata for the current track, and no audio relay through the server.
---

# Radio

You can also add and listen to radio stations with Koel.
To manage radio stations, click on the "Radio" link from the sidebar to go to the "Radio Stations" page.
Here you will find the list of available radio stations — those you have added and those made public by other users.
You can mark radio stations as favorites and edit or delete the stations you own.

![Radio Stations screen](../assets/img/interface/radio-stations.avif)

::: info Information
When adding or editing a radio station, Koel checks the URL to ensure it is a valid radio stream,
i.e., it must have a content type of `audio/*`. An error will be thrown if it's not the case.
Koel also rejects a URL that points to a private network address, or that redirects to one.
:::

## Streaming Radio Stations

Koel plays a radio station **directly from the address the station publishes**. The browser connects
to the station itself; Koel does not relay, transcode or sign the audio. You click play and the
stream starts, the same way a radio player on any other site works.

Because there is no relay:

* The station sees your own IP address, not the server's. Koel sends no `Referer` and none of your
  Koel session goes to the station, but it cannot hide your IP from it.
* The station must be reachable from your browser. If it is down, refuses the connection, or sits
  behind a network the browser cannot reach, there is no server-side fallback and playback fails.
* A public `http://` station is accepted even when Koel is served over HTTPS. A browser still blocks
  `http://` audio on an HTTPS page as mixed content, so it will not play in the web interface there.
  The Android app plays the stream natively.

Streaming a radio station is not much different from streaming a song: you click the play button to
start listening. Volume control works as usual. However, there are a few differences:

* Radio playback has its own audio element, outside the queue player, so the equalizer and the
  visualizer are not available for radio.
* Radio stations do not use a queue, and therefore there are no next or previous buttons. Repeat and shuffle modes are also not available.
* You cannot rewind, fast-forward, or seek a radio stream.
* You cannot add radio stations to playlists.
* Inapplicable interface elements such as the side sheet (artist, albums, lyrics, etc.) will be hidden.
* Koel plays the formats your browser can play directly: MP3, AAC and OGG in current browsers, and HLS only where the browser supports it natively, such as Safari. There is no `hls.js` fallback.
* If the radio stream supports [ICY metadata](https://liquidsoap.readthedocs.io/en/stable/content/icy_metadata.html), Koel displays the currently playing song name in the footer, refreshed about every 15 seconds. When the station sends no metadata, the footer shows the station description instead.
* As of current, Koel doesn't maintain the "state" of radio stations. This means when you open Koel again, it will revert to the queued songs (or podcast episodes).
  This limitation applies to both the web interface and the [mobile apps](../mobile-apps.md) (which don't support radio stations yet).
