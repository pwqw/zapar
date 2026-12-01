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

* Radio stations do not use a queue, and therefore there are no next or previous buttons. Repeat and shuffle modes are also not available.
* You cannot rewind, fast-forward, or seek a radio stream.
* You cannot add radio stations to playlists.
* Inapplicable interface elements such as the side sheet (artist, albums, lyrics, etc.) will be hidden.
* As of current, Koel doesn't maintain the "state" of radio stations. This means when you open Koel again, it will revert to the queued songs (or podcast episodes).
  This limitation applies to both the web interface and the [mobile apps](../mobile-apps.md) (which don't support radio stations yet).
