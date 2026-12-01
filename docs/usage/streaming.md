---
description: Streaming methods (PHP, x-accel-redirect, x-sendfile), transcoding with FFmpeg, cloud storage streaming, and crossfade.
---

# Streaming Music

## Streaming Methods

Koel supports three streaming methods which can be configured via the `STREAMING_METHOD` setting in `.env` file:

* `php`: Uses native PHP file reading. This is the default method.
* `x-accel-redirect`: Only applicable if your webserver is nginx. Uses
  nginx's [X-Accel](https://www.nginx.com/resources/wiki/start/topics/examples/x-accel/) module, designed for serving
  larger contents directly to the end user. Refer to [`nginx.conf.example`](https://github.com/koel/koel/blob/master/nginx.conf.example)
  for a sample nginx configuration file.
* `x-sendfile`: Only applicable if your webserver is Apache (with or without a proxy server like nginx). Uses
  Apache's [mod_xsendfile](https://tn123.org/mod_xsendfile/) module. You'll need to install and configure the module
  manually. A sample configuration is as follows:
    ```apache
    LoadModule xsendfile_module   libexec/apache2/mod_xsendfile.so

    # These configuration can be put in the VirtualHost directive as well
    <IfModule mod_xsendfile.c>
      XSendFile on
      XSendFilePath /mnt/media
    </IfModule>
    ```
  Note that although its home page denotes "Apache2/Apache2.2," the module itself is known to work with later versions
  of Apache as well.

When streaming from a cloud storage like S3 or Dropbox, Koel will simply use the presigned URL provided by the
storage service. A **pre-signed URL** is a secret, generated on-the-fly URL that provides temporary access to your
(private) files stored in the cloud. Koel sets the expiration time of these URLs to 1 hour.

## Lossless Transcoding

Koel supports transcoding your lossless audio to AAC, a format [widely supported](https://caniuse.com/?search=aac)
by modern browsers. This needs [FFmpeg](./ffmpeg).

The transcode quality can be controlled via `TRANSCODE_BIT_RATE`. The default value is `128`, which means the audio will
be transcoded to 128 kbps AAC. You can set it to a higher value, such as `192`, to improve the audio quality at the cost
of a larger file size. Practically, it's almost impossible to differentiate between 320 kbps AAC and lossless audio.

For better quality at the same bit rate, see [Better AAC Quality](./ffmpeg#better-aac-quality).

As transcoding can take some time (albeit typically several seconds) and resources, Koel will cache the transcoded
files for later use. You should also expect a slight delay when you first play a song that requires transcoding, as
Koel will need to do its transcoding magic first (which can involve downloading the file from your cloud storage if
necessary).

To skip that delay, set `TRANSCODE_ON_SCAN=true` in `.env`: Koel then transcodes songs as soon as they're scanned or
uploaded. Songs uploaded to cloud or remote storage are transcoded while the upload is processed, from the copy Koel
already has. Other songs are transcoded by a job, in the background if you've
[configured a queue](https://laravel.com/docs/queues#running-the-queue-worker); otherwise, Koel transcodes an applicable
song upon scanning or uploading it, which typically takes a couple of seconds.

### FLAC Transcoding

`/play/{songId}` always serves the stored file; `/play/{songId}/1` forces a transcode, which a client
uses to request a lower bit rate. `TRANSCODE_FLAC` still governs FLAC transcoding for Subsonic
requests that pass neither `maxBitRate` nor `format=raw`, and for `TRANSCODE_ON_SCAN`.

### Streaming Lossless When Supported

The play URL includes the lossless formats (FLAC, ALAC, WAV, AIFF) the browser reports it can play.
`/play/{songId}` serves the stored file as-is either way. Turning it off from the
[Preferences screen](./profile-preferences#preferences) removes those hints; it does not change the
bytes `/play/{songId}` returns.

Subsonic clients have their own path: `maxBitRate` requests a transcode, and `format=raw` asks for
the original file in any format.

### Forced Transcoding

`/play/{songId}` does not transcode by format, so a file in a format the browser cannot play, such as
APE or WMA, may not play in the web interface: the web client does not request a transcode for those
formats by default. A client can force one with `/play/{songId}/1` or Subsonic's `maxBitRate`. Make
sure [FFmpeg](./ffmpeg) is set up for those requests.

### Transcoding on Mobile

On a mobile device where data usage is a concern, the user might want to instruct Koel to transcode all songs
(regardless of their formats) to a lower bit rate to save bandwidth. This can be done via the
[Preferences screen](./profile-preferences#preferences).

## Crossfade

Koel supports crossfading between songs, where the currently playing track fades out while the next track fades in,
creating a seamless transition. The crossfade duration can be configured from 0 to 15 seconds via the
[Preferences screen](./profile-preferences#preferences). A value of 0 disables crossfade.

:::tip
Crossfade is automatically skipped for tracks shorter than twice the crossfade duration, and is not applied
when the repeat mode is set to "Repeat One" or during radio playback.
:::
