import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { http } from '@/services/http'
import { mySongsService } from './mySongs'

describe('mySongsService', () => {
  const h = createHarness()

  it('builds the paginated endpoint', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue({ data: [], meta: { next_cursor: null } })

    await mySongsService.paginateMySongs({ sort: 'title', order: 'asc', cursor: '' })

    expect(getMock).toHaveBeenCalledWith('my-songs?sort=title&order=asc&cursor=')
  })

  it('builds the summary endpoint', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue({ song_count: 0, song_length: 0 })

    await mySongsService.getMySongsSummary()

    expect(getMock).toHaveBeenCalledWith('my-songs/summary')
  })

  it('builds the random queue endpoint', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue([])

    await mySongsService.getMySongsQueue({ order: 'rand', limit: 500 })

    expect(getMock).toHaveBeenCalledWith('my-songs/queue?order=rand&limit=500')
  })

  it('builds the ordered queue endpoint', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue([])

    await mySongsService.getMySongsQueue({ sort: 'title', order: 'desc', limit: 500 })

    expect(getMock).toHaveBeenCalledWith('my-songs/queue?sort=title&order=desc&limit=500')
  })
})
