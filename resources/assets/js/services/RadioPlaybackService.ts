import { BasePlaybackService } from '@/services/BasePlaybackService'
import { radioStationStore } from '@/stores/radioStationStore'
import { use } from '@/utils/helpers'
import { socketService } from '@/services/socketService'
import { useBranding } from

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
  }}

export const playbackService = new RadioPlaybackService()
