import { BasePlaybackService } from '@/services/BasePlaybackService'
import { radioStationStore } from '@/stores/radioStationStore'
import { use } from '@/utils/helpers'
import { socketService } from '@/services/socketService'
import { useBranding } from '@/composables/useBranding'

const MEDIA_SESSION_ARTWORK_SIZES = [48, 64, 96, 128, 192, 256, 384, 512]

/** Mirrors MediaError.MEDIA_ERR_DECODE and MediaError.MEDIA_ERR_SRC_NOT_SUPPORTED, absent from some runtimes. */
const MEDIA_ERROR_DECODE = 3
const MEDIA_ERROR_SRC_NOT_SUPPORTED = 4

export class RadioPlaybackService extends BasePlaybackService {
  private latestPlayRequest = 0
  private audioElement: HTMLAudioElement | null = null

  /** Radio plays through its own element; the manager's element (the queue's `#audio-player`) is ignored. */
  public activate(_mediaElement?: HTMLMediaElement) {
    if (!this.audioElement) {
      this.audioElement = this.createAudioElement()
    }

    return super.activate(this.audioElement)
  }

  public async play(station: RadioStation) {
    use(radioStationStore.current, currentStation => (currentStation.playback_state = 'Stopped'))

    station.playback_state = 'Playing'

    const playRequest = ++this.latestPlayRequest
    let sourceUrl: string

    try {
      sourceUrl = await radioStationStore.resolveSourceUrl(station)
    } catch {
      station.playback_state = 'Stopped'
      return
    }

    if (playRequest !== this.latestPlayRequest || station.playback_state !== 'Playing') {
      return
    }

    this.setNowPlayingMetadata(station)

    this.media.src = sourceUrl

    await this.media.play().catch(() => this.handleFailure(this.classifyMediaError()))

    if (station.playback_state !== 'Playing') {
      return
    }

    if (navigator.mediaSession) {
      navigator.mediaSession.playbackState = 'playing'
    }

    radioStationStore.startPolling(station)
    socketService.broadcast('SOCKET_STREAMABLE', station)
  }

  public async stop() {
    return this.pause()
  }

  protected onError(): void {
    this.handleFailure(this.classifyMediaError())
  }

  public fastSeek(): void {
    // Not supported for radio playback
  }

  public forward(): void {
    // Not supported for radio playback
  }

  protected onEnded(): void {
    // Not supported for radio playback
  }

  protected onTimeUpdate(): void {
    // Not supported for radio playback
  }

  public async pause() {
    radioStationStore.stopPolling()

    use(radioStationStore.current, station => {
      station.playback_state = 'Paused'

      // Broadcast the updated station state.
      socketService.broadcast('SOCKET_STREAMABLE', station)
    })

    if (navigator.mediaSession) {
      navigator.mediaSession.playbackState = 'paused'
    }

    // For radio playback, we simply stop the player and reset the media source.
    if (this.media) {
      this.media.pause()
      this.media.currentTime = 0
      this.media.removeAttribute('src')
    }
  }

  public async playNext() {
    // Not supported for radio playback
  }

  public async playPrev() {
    // Not supported for radio playback
  }

  public async resume() {
    if (!radioStationStore.current) {
      throw new Error('Logic exception: no current radio station.')
    }

    return this.play(radioStationStore.current)
  }

  public rewind(): void {
    // Not supported for radio playback
  }

  public seekTo(): void {
    // Not supported for radio playback
  }

  public rotateRepeatMode(): void {
    // Not supported for radio playback
  }

  async toggle() {
    if (radioStationStore.current?.playback_state === 'Playing') {
      await this.stop()
    } else {
      await this.play(radioStationStore.current!)
    }
  }

  private createAudioElement(): HTMLAudioElement {
    const element = document.createElement('audio')

    element.preload = 'none'
    element.setAttribute('referrerpolicy', 'no-referrer')
    element.setAttribute('x-webkit-airplay', 'allow')
    element.addEventListener('stalled', () => this.onStalled())

    return element
  }

  private onStalled() {
    if (!this.media || this.media.paused) {
      return
    }

    this.handleFailure('network')
  }

  private classifyMediaError(): RadioPlaybackErrorCode {
    const code = this.media.error?.code

    return code === MEDIA_ERROR_DECODE || code === MEDIA_ERROR_SRC_NOT_SUPPORTED ? 'unsupported-format' : 'network'
  }

  private handleFailure(errorCode: RadioPlaybackErrorCode) {
    if (radioStationStore.current?.playback_state !== 'Playing') {
      return
    }

    radioStationStore.reportPlaybackError(errorCode)
    radioStationStore.stopPolling()

    use(radioStationStore.current, station => {
      station.playback_state = 'Stopped'
      socketService.broadcast('SOCKET_STREAMABLE', station)
    })

    if (navigator.mediaSession) {
      navigator.mediaSession.playbackState = 'none'
    }

    this.media.pause()
    this.media.removeAttribute('src')
    this.media.load()
  }

  private setNowPlayingMetadata(station: RadioStation) {
    if (!navigator.mediaSession) {
      return
    }

    const artwork = station.logo || useBranding().cover

    navigator.mediaSession.metadata = new MediaMetadata({
      title: station.name,
      artwork: MEDIA_SESSION_ARTWORK_SIZES.map(size => ({ src: artwork, sizes: `${size}x${size}` })),
    })
  }
}

export const playbackService = new RadioPlaybackService()
