import { describe, expect, it } from 'vite-plus/test'
import { renderWelcomeMessage } from './renderWelcomeMessage'
import type { WelcomeMessageVariable } from '@/features/welcome-message/types'

const renderIntoContainer = (body: string | null, variables: WelcomeMessageVariable[] = []) => {
  const container = document.createElement('div')

  container.innerHTML = renderWelcomeMessage(body, variables) ?? ''

  return container
}

describe('renderWelcomeMessage', () => {
  it('turns line breaks into br elements', () => {
    const container = renderIntoContainer('linea1\nlinea2')

    expect(container.querySelectorAll('br')).toHaveLength(1)
    expect(container.textContent).toBe('linea1linea2')
  })

  it('replaces a known variable that has a url with a link', () => {
    const container = renderIntoContainer('Escribe a {soporte}', [{ name: 'soporte', url: 'https://help.test' }])

    const anchor = container.querySelector('a')

    expect(anchor?.textContent).toBe('soporte')
    expect(anchor?.getAttribute('href')).toBe('https://help.test')
  })

  it('replaces a known variable without a url with plain text', () => {
    const container = renderIntoContainer('Escribe a {soporte}', [{ name: 'soporte', url: null }])

    expect(container.querySelector('a')).toBeNull()
    expect(container.textContent).toBe('Escribe a soporte')
  })

  it('leaves an unknown placeholder untouched', () => {
    const container = renderIntoContainer('Escribe a {desconocido}')

    expect(container.textContent).toBe('Escribe a {desconocido}')
  })

  it('opens external links in a new tab and keeps internal links in place', () => {
    const container = renderIntoContainer('{externo} y {interno}', [
      { name: 'externo', url: 'https://x.test' },
      { name: 'interno', url: '/ayuda' },
    ])

    const external = container.querySelector('a[href="https://x.test"]')
    const internal = container.querySelector('a[href="/ayuda"]')

    expect(external?.getAttribute('target')).toBe('_blank')
    expect(external?.getAttribute('rel')).toBe('noopener noreferrer')
    expect(internal?.hasAttribute('target')).toBe(false)
    expect(internal?.hasAttribute('rel')).toBe(false)
  })

  it('drops unsafe link schemes from the message body', () => {
    const container = renderIntoContainer('<a href="javascript:alert(1)">mal</a>')

    expect(container.innerHTML).not.toContain('javascript:')
    expect(container.querySelector('a')?.hasAttribute('href') ?? false).toBe(false)
    expect(container.textContent).toBe('mal')
  })

  it('removes scripts and event handlers while keeping basic formatting', () => {
    const container = renderIntoContainer(
      '<script>alert(1)</script><p onerror="alert(1)" style="color:red"><b>Hola</b> <em>mundo</em></p>',
    )

    expect(container.querySelector('script')).toBeNull()
    expect(container.querySelector('p')?.getAttribute('onerror')).toBeNull()
    expect(container.querySelector('p')?.getAttribute('style')).toBeNull()
    expect(container.querySelector('b')?.textContent).toBe('Hola')
    expect(container.querySelector('em')?.textContent).toBe('mundo')
  })

  it.each(['', '   ', '<p></p>', '<p><br></p>'])('returns null for empty content %j', body => {
    expect(renderWelcomeMessage(body, [])).toBeNull()
  })
})
