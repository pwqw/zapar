export type Rgb = [red: number, green: number, blue: number]

/**
 * Returns the red, green and blue channels (0-255) of any CSS color, or null when it can't be parsed.
 * The probe-element trick lets the browser parse any CSS color syntax
 * (hex, rgb/rgba, hsl/hsla, oklch, named colors) and normalize it to rgb().
 */
export const cssColorToRgb = (cssColor: string): Rgb | null => {
  const probe = document.createElement('div')
  probe.style.color = cssColor
  document.body.appendChild(probe)
  const computed = window.getComputedStyle(probe).color
  document.body.removeChild(probe)

  const channels = computed.match(/\d+(?:\.\d+)?/g)

  if (!channels || channels.length < 3) {
    return null
  }

  const [red, green, blue] = channels.map(Number)

  return [red, green, blue]
}

export const isHexColor = (color: string) => /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(color)

const WCAG_AA_NORMAL_TEXT_CONTRAST = 4.5

const channelLuminance = (channel: number) => {
  const normalizedChannel = channel / 255

  return normalizedChannel <= 0.04045 ? normalizedChannel / 12.92 : ((normalizedChannel + 0.055) / 1.055) ** 2.4
}

export const relativeLuminance = ([red, green, blue]: Rgb) =>
  0.2126 * channelLuminance(red) + 0.7152 * channelLuminance(green) + 0.0722 * channelLuminance(blue)

/**
 * Returns the WCAG 2.1 contrast ratio between two colors, from 1 (identical) to 21 (black on white).
 * AA requires 4.5 for normal text and 3 for large text and UI components.
 */
export const contrastRatio = (first: Rgb, second: Rgb) => {
  const firstLuminance = relativeLuminance(first)
  const secondLuminance = relativeLuminance(second)
  const lighterLuminance = Math.max(firstLuminance, secondLuminance)
  const darkerLuminance = Math.min(firstLuminance, secondLuminance)

  return (lighterLuminance + 0.05) / (darkerLuminance + 0.05)
}

const LIGHT_TEXT = { css: '#ffffff', rgb: [255, 255, 255] as Rgb }
const DARK_TEXT = { css: '#111111', rgb: [17, 17, 17] as Rgb }
const BLACK_TEXT = { css: '#000000', rgb: [0, 0, 0] as Rgb }

export const pickReadableTextColor = (backgroundColor: string) => {
  const background = cssColorToRgb(backgroundColor)

  if (!background) {
    return LIGHT_TEXT.css
  }

  const lightTextContrast = contrastRatio(LIGHT_TEXT.rgb, background)
  const darkTextContrast = contrastRatio(DARK_TEXT.rgb, background)

  if (Math.max(lightTextContrast, darkTextContrast) >= WCAG_AA_NORMAL_TEXT_CONTRAST) {
    return lightTextContrast >= darkTextContrast ? LIGHT_TEXT.css : DARK_TEXT.css
  }

  return contrastRatio(BLACK_TEXT.rgb, background) >= lightTextContrast ? BLACK_TEXT.css : LIGHT_TEXT.css
}

const hslToRgb = (hue: number, saturation: number, lightness: number): Rgb => {
  if (saturation === 0) {
    const channel = Math.round(lightness * 255)

    return [channel, channel, channel]
  }

  const chroma = (1 - Math.abs(2 * lightness - 1)) * saturation
  const sector = hue / 60
  const secondary = chroma * (1 - Math.abs((sector % 2) - 1))
  const match = lightness - chroma / 2

  let channels: [number, number, number]

  if (sector < 1) {
    channels = [chroma, secondary, 0]
  } else if (sector < 2) {
    channels = [secondary, chroma, 0]
  } else if (sector < 3) {
    channels = [0, chroma, secondary]
  } else if (sector < 4) {
    channels = [0, secondary, chroma]
  } else if (sector < 5) {
    channels = [secondary, 0, chroma]
  } else {
    channels = [chroma, 0, secondary]
  }

  return channels.map(channel => Math.round((channel + match) * 255)) as Rgb
}

const rgbToHex = ([red, green, blue]: Rgb) =>
  `#${[red, green, blue].map(channel => Math.round(channel).toString(16).padStart(2, '0')).join('')}`

/**
 * Returns the accent color when it already meets AA as text on the background, or the closest
 * lightness variant of it (same hue and saturation) that does. Backgrounds above the light/dark
 * boundary are served by darkening the accent; darker ones by lightening it.
 */
export const accessibleHighlightColor = (accentColor: string, backgroundColor: string): string => {
  const accent = cssColorToRgb(accentColor)
  const background = cssColorToRgb(backgroundColor)

  if (!accent || !background) {
    return accentColor
  }

  if (contrastRatio(accent, background) >= WCAG_AA_NORMAL_TEXT_CONTRAST) {
    return accentColor
  }

  const targetLightness = relativeLuminance(background) > 0.1791 ? 0 : 1
  const { hue, saturation, lightness } = rgbToHsl(accent)

  let low = 0
  let high = 1
  let accessibleAccent = hslToRgb(hue, saturation, targetLightness)

  for (let i = 0; i < 20; i++) {
    const candidateLightness = (low + high) / 2
    const candidate = hslToRgb(hue, saturation, lightness + (targetLightness - lightness) * candidateLightness)

    if (contrastRatio(candidate, background) >= WCAG_AA_NORMAL_TEXT_CONTRAST) {
      high = candidateLightness
      accessibleAccent = candidate
    } else {
      low = candidateLightness
    }
  }

  return rgbToHex(accessibleAccent)
}

export const rgbToHsl = ([red, green, blue]: Rgb) => {
  const r = red / 255
  const g = green / 255
  const b = blue / 255
  const max = Math.max(r, g, b)
  const min = Math.min(r, g, b)
  const lightness = (max + min) / 2
  const delta = max - min

  if (delta === 0) {
    return { hue: 0, saturation: 0, lightness }
  }

  const saturation = delta / (1 - Math.abs(2 * lightness - 1))
  let hue: number

  if (max === r) {
    hue = ((g - b) / delta) % 6
  } else if (max === g) {
    hue = (b - r) / delta + 2
  } else {
    hue = (r - g) / delta + 4
  }

  return { hue: (hue * 60 + 360) % 360, saturation, lightness }
}
