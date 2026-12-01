export {}

declare global {
  interface Album {
    is_shareable: boolean
  }

  interface Artist {
    is_shareable: boolean
  }

  interface ScreenNames {
    'Radio.Station': true
  }

  interface RouteNames {
    'radio-stations.show': true
  }
}
