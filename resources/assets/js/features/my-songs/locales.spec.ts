import { describe, expect, it } from 'vite-plus/test'
import en from './locales/en.json'
import es from './locales/es.json'

describe('my-songs locales', () => {
  it('keeps the English and Spanish catalogs in parity', () => {
    expect(Object.keys(es.mySongs).sort()).toEqual(Object.keys(en.mySongs).sort())

    expect(en.mySongs).toEqual({
      title: 'My Songs',
      empty: "You haven't uploaded any songs yet.",
      error: "We couldn't load your songs.",
      retry: 'Try again',
    })

    expect(es.mySongs).toEqual({
      title: 'Mis canciones',
      empty: 'Aún no has subido ninguna canción.',
      error: 'No pudimos cargar tus canciones.',
      retry: 'Reintentar',
    })
  })
})
