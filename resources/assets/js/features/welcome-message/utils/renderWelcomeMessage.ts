import DOMPurify from 'dompurify'
import type { WelcomeMessageVariable } from '@/features/welcome-message/types'

const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'a']
const ALLOWED_ATTRIBUTES = ['href', 'title']

const PLACEHOLDER_PATTERN = /\{([\w-]+)\}/g
const LINE_BREAK_PATTERN = /\r?\n/
const EXTERNAL_URL_PATTERN = /^https?:\/\//i

const resolveHref = (url: string | null): string | null => {
  const trimmed = url?.trim() ?? ''

  if (!trimmed) {
    return null
  }

  if (trimmed.startsWith('/') && !trimmed.startsWith('//')) {
    return trimmed
  }

  return EXTERNAL_URL_PATTERN.test(trimmed) ? trimmed : null
}

const buildVariableMap = (variables: WelcomeMessageVariable[]) =>
  new Map(variables.map(({ name, url }) => [name, resolveHref(url)]))

const appendText = (parent: Node, text: string) => {
  text.split(LINE_BREAK_PATTERN).forEach((line, index) => {
    if (index > 0) {
      parent.appendChild(document.createElement('br'))
    }

    if (line) {
      parent.appendChild(document.createTextNode(line))
    }
  })
}

const appendAnchor = (parent: Node, name: string, href: string) => {
  const anchor = document.createElement('a')

  anchor.setAttribute('href', href)
  anchor.textContent = name

  if (EXTERNAL_URL_PATTERN.test(href)) {
    anchor.setAttribute('target', '_blank')
    anchor.setAttribute('rel', 'noopener noreferrer')
  }

  parent.appendChild(anchor)
}

const buildTextNodes = (text: string, variables: Map<string, string | null>): DocumentFragment => {
  const fragment = document.createDocumentFragment()
  let lastIndex = 0

  for (const match of text.matchAll(PLACEHOLDER_PATTERN)) {
    const [placeholder, name] = match
    const index = match.index ?? 0

    appendText(fragment, text.slice(lastIndex, index))

    if (variables.has(name)) {
      const href = variables.get(name)

      if (href) {
        appendAnchor(fragment, name, href)
      } else {
        appendText(fragment, name)
      }
    } else {
      appendText(fragment, placeholder)
    }

    lastIndex = index + placeholder.length
  }

  appendText(fragment, text.slice(lastIndex))

  return fragment
}

const replaceTextNodes = (node: Node, variables: Map<string, string | null>) => {
  Array.from(node.childNodes).forEach(child => {
    if (child.nodeType === Node.TEXT_NODE) {
      child.replaceWith(buildTextNodes(child.textContent ?? '', variables))
      return
    }

    if (child.nodeType === Node.ELEMENT_NODE) {
      replaceTextNodes(child, variables)
    }
  })
}

const isInternalHref = (href: string) => href.startsWith('/') && !href.startsWith('//')

const normalizeAnchors = (container: HTMLElement) => {
  container.querySelectorAll<HTMLAnchorElement>('a[href]').forEach(anchor => {
    const href = anchor.getAttribute('href') ?? ''

    if (isInternalHref(href)) {
      anchor.removeAttribute('target')
      anchor.removeAttribute('rel')
      return
    }

    if (EXTERNAL_URL_PATTERN.test(href)) {
      anchor.setAttribute('target', '_blank')
      anchor.setAttribute('rel', 'noopener noreferrer')
      return
    }

    anchor.replaceWith(...Array.from(anchor.childNodes))
  })
}

export const renderWelcomeMessage = (body: string | null, variables: WelcomeMessageVariable[]): string | null => {
  if (!body?.trim()) {
    return null
  }

  const container = document.createElement('div')

  container.innerHTML = DOMPurify.sanitize(body, {
    ALLOWED_TAGS,
    ALLOWED_ATTR: ALLOWED_ATTRIBUTES,
  })

  replaceTextNodes(container, buildVariableMap(variables))
  normalizeAnchors(container)

  return container.textContent?.trim() ? container.innerHTML : null
}
