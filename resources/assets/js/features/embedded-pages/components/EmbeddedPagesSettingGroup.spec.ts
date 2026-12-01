import { screen, waitFor } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { DialogBoxStub, MessageToasterStub } from '@/__tests__/stubs'
import { embeddedPageService } from '@/features/embedded-pages/services/embeddedPagesService'
import type { EmbeddedPage } from '@/features/embedded-pages/services/embeddedPagesService'

import Component from './EmbeddedPagesSettingGroup.vue'

const makePage = (overrides: Partial<EmbeddedPage> = {}): EmbeddedPage => ({
  title: 'Guide',
  slug: 'guide',
  embed_url: 'https://docs.google.com/document/d/guide/pub?embedded=true',
  back_url: null,
  ...overrides,
})

const h = createHarness({
  afterEach: () => {
    delete window.KOEL.clean_urls
  },
})

const click = async (name: string) => await h.user.click(screen.getByRole('button', { name }))

const fillForm = async (fields: { title?: string; slug?: string; embedUrl?: string; backUrl?: string }) => {
  if (fields.title !== undefined) {
    await h.type(screen.getByRole('textbox', { name: 'Page Title' }), fields.title)
  }

  if (fields.slug !== undefined) {
    await h.type(screen.getByRole('textbox', { name: 'URL Slug' }), fields.slug)
  }

  if (fields.embedUrl !== undefined) {
    await h.type(screen.getByRole('textbox', { name: 'Embed URL' }), fields.embedUrl)
  }

  if (fields.backUrl !== undefined) {
    await h.type(screen.getByRole('textbox', { name: 'Default Back URL' }), fields.backUrl)
  }
}

const renderLoaded = async (pages: EmbeddedPage[] = []) => {
  h.mock(embeddedPageService, 'getPages').mockResolvedValue(pages)
  h.render(Component)
  await screen.findByRole('button', { name: 'Add Page' })
}

describe('embeddedPagesSettingGroup.vue', () => {
  it.each(['guide', 'GUIDE'])('refuses to add a page with the duplicate slug %s', async slug => {
    const updateMock = h.mock(embeddedPageService, 'updatePages')

    await renderLoaded([makePage()])
    await click('Add Page')

    await fillForm({ title: 'Other', slug })
    await click('Add')

    await screen.findByText('This slug is already used.')
    expect(screen.getAllByRole('listitem')).toHaveLength(1)
    expect(updateMock).not.toHaveBeenCalled()
  })

  it('refuses to take the slug of another page while editing', async () => {
    await renderLoaded([makePage(), makePage({ title: 'Terms', slug: 'terms' })])

    await click('Edit Page: Terms')
    await fillForm({ slug: 'Guide' })
    await click('Update')

    await screen.findByText('This slug is already used.')
    expect(screen.getByRole('textbox', { name: 'Page Title' })).toHaveProperty('value', 'Terms')
  })

  it('refuses to add a page with a non http(s) embed url', async () => {
    const updateMock = h.mock(embeddedPageService, 'updatePages')

    await renderLoaded([])
    await click('Add Page')

    await fillForm({ title: 'Docs', slug: 'docs', embedUrl: 'ftp://files.example.com/doc' })
    await click('Add')

    await screen.findByText('Enter a valid http(s) URL.')
    expect(updateMock).not.toHaveBeenCalled()

    await fillForm({ embedUrl: 'https://docs.google.com/document/d/docs/pub?embedded=true' })
    await click('Add')

    await screen.findByText('Docs')
  })

  it('adds, edits and removes pages before saving the whole list', async () => {
    const updateMock = h.mock(embeddedPageService, 'updatePages')
    const confirmMock = h.mock(DialogBoxStub.value, 'confirm').mockResolvedValue(true)

    await renderLoaded([makePage()])

    await click('Add Page')
    await fillForm({
      title: 'Docs',
      slug: 'docs',
      embedUrl: 'https://docs.google.com/document/d/docs/pub?embedded=true',
    })
    await click('Add')

    await screen.findByText('Docs')

    await click('Edit Page: Docs')
    expect(screen.getByRole('textbox', { name: 'Page Title' })).toHaveProperty('value', 'Docs')
    await fillForm({ title: 'Docs v2' })
    await click('Update')

    await screen.findByText('Docs v2')

    await click('Remove Page: Guide')
    await waitFor(() => expect(screen.queryByText('Guide')).toBeNull())

    expect(confirmMock).toHaveBeenCalledWith('Remove this page?')
    expect(updateMock).not.toHaveBeenCalled()

    await click('Save')

    await waitFor(() =>
      expect(updateMock).toHaveBeenCalledWith([
        {
          title: 'Docs v2',
          slug: 'docs',
          embed_url: 'https://docs.google.com/document/d/docs/pub?embedded=true',
          back_url: null,
        },
      ]),
    )
  })

  it('opens the form in a modal dialog, focuses the first field and closes on escape', async () => {
    await renderLoaded([])

    const trigger = screen.getByRole('button', { name: 'Add Page' })
    await h.user.click(trigger)

    const dialog = screen.getByRole('dialog', { name: 'Add Page' }) as HTMLDialogElement
    const titleField = screen.getByRole('textbox', { name: 'Page Title' })

    expect(dialog.open).toBe(true)
    expect(dialog.getAttribute('aria-modal')).toBe('true')
    expect(document.activeElement).toBe(titleField)

    const cancelEvent = new Event('cancel', { cancelable: true })
    dialog.dispatchEvent(cancelEvent)

    expect(cancelEvent.defaultPrevented).toBe(true)
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
    expect(document.activeElement).toBe(trigger)
  })

  it('labels the edit dialog and returns focus to its trigger after updating', async () => {
    await renderLoaded([makePage()])

    const trigger = screen.getByRole('button', { name: 'Edit Page: Guide' })
    await h.user.click(trigger)

    expect(screen.getByRole('dialog', { name: 'Edit Page' })).toBeTruthy()
    expect(document.activeElement).toBe(screen.getByRole('textbox', { name: 'Page Title' }))

    await fillForm({ title: 'Guide v2' })
    await click('Update')

    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
    expect(document.activeElement).toBe(trigger)
  })

  it('saves an empty list to unpublish every slug', async () => {
    const updateMock = h.mock(embeddedPageService, 'updatePages').mockResolvedValue(undefined)

    await renderLoaded([])
    expect(screen.getByText('No embedded pages yet.')).toBeTruthy()

    await click('Save')

    await waitFor(() => expect(updateMock).toHaveBeenCalledWith([]))
  })

  it('asks for confirmation before saving and keeps the list untouched when cancelled', async () => {
    const confirmMock = h.mock(DialogBoxStub.value, 'confirm').mockResolvedValue(false)
    const updateMock = h.mock(embeddedPageService, 'updatePages').mockResolvedValue(undefined)

    await renderLoaded([makePage()])
    await click('Save')

    await waitFor(() => expect(confirmMock).toHaveBeenCalledWith('Saving replaces the whole list. Continue?'))
    expect(updateMock).not.toHaveBeenCalled()

    confirmMock.mockResolvedValue(true)
    await click('Save')

    await waitFor(() => expect(updateMock).toHaveBeenCalledWith([makePage()]))
  })

  it('disables the save button while the list is being saved', async () => {
    const toastMock = h.mock(MessageToasterStub.value, 'success')

    let resolveUpdate: (value?: unknown) => void = () => {}
    const updateMock = h
      .mock(embeddedPageService, 'updatePages')
      .mockReturnValue(new Promise(resolve => (resolveUpdate = resolve)))

    await renderLoaded([makePage()])
    await click('Save')

    const savingButton = await screen.findByRole('button', { name: 'Saving…' })

    expect((savingButton as HTMLButtonElement).disabled).toBe(true)
    expect(savingButton.getAttribute('aria-busy')).toBe('true')
    expect(updateMock).toHaveBeenCalledTimes(1)

    resolveUpdate()

    await waitFor(() => expect(screen.getByRole('button', { name: 'Save' })).toHaveProperty('disabled', false))
    expect(toastMock).toHaveBeenCalledWith('Embedded pages saved.')
  })

  it('previews the public url in hash mode', async () => {
    await renderLoaded([])
    await click('Add Page')
    await fillForm({ slug: 'My-Doc' })

    expect(screen.getByText('http://test/#/document/my-doc')).toBeTruthy()
  })

  it('previews the public url with clean urls', async () => {
    window.KOEL.clean_urls = true

    await renderLoaded([])
    await click('Add Page')
    await fillForm({ slug: 'my-doc' })

    expect(screen.getByText('http://test/document/my-doc')).toBeTruthy()
  })
})
