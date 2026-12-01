import { screen } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import Component from './AuthFormCard.vue'

describe('authFormCard.vue', () => {
  const h = createHarness()

  it('renders the methods slot before the slotted body', () => {
    const { container } = h.render(Component, {
      slots: {
        methods: '<button data-testid="login-method" type="button">Method</button>',
        default: '<p>Body content</p>',
      },
    })

    const form = container.querySelector('form')!

    expect(form.children[0]).toBe(screen.getByTestId('login-method'))
    expect(form.children[1]).toBe(screen.getByText('Body content'))
  })

  it('no longer renders a floating brand logo inside the card', () => {
    h.render(Component, { slots: { default: '<p>Body content</p>' } })

    expect(screen.queryByAltText('Logo')).toBeNull()
  })
})
