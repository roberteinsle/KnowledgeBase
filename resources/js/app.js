import Alpine from 'alpinejs'
import { initPasskeys } from './passkeys'
import { initPageTrees } from './tree'
import { initCodeCopy } from './code-copy'
import { initForms } from './forms'
import { initSearchableSelects } from './searchable-select'
import { initCopyButtons } from './clipboard'
import { initUnsavedGuard } from './unsaved'
import { initUploads } from './upload'
import { busyToast, toast } from './toast'

window.Alpine = Alpine
Alpine.start()

// <select data-autosubmit> submits its form on change (language switch).
document.addEventListener('change', (event) => {
    if (event.target?.matches?.('[data-autosubmit]')) {
        event.target.form?.submit()
    }
})

// "/" focuses the search field, as in many web apps.
document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.target.closest('input, textarea, select, [contenteditable]')) return
    const field = document.querySelector('[data-shortcut="/"]')
    if (field && field.offsetParent !== null) {
        event.preventDefault()
        field.focus()
    }
})

// Downloads leave the page as it is; an archive takes a moment to build.
document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[data-download]')
    if (link) toast(link.dataset.download, { busy: true, seconds: 5 })
})

initPasskeys()
initPageTrees()
initCodeCopy()
initSearchableSelects()
initCopyButtons()
initUnsavedGuard()
initUploads()
initForms()

// Inline editing: a click into the page text (not on links or buttons) swaps
// it for the editor. The editor bundle is only loaded then. Not on phones and
// other touch screens: there a tap while reading must not start editing.
const touchScreen = window.matchMedia('(pointer: coarse), (width < 48rem)')
let openingEditor = false
document.addEventListener('click', async (event) => {
    const article = event.target.closest?.('[data-inline-edit]')
    if (touchScreen.matches) return
    if (!article || article.hidden || event.target.closest('a, button, input, summary, .kb-code button')) return
    if (window.getSelection()?.toString()) return // selecting text to copy is not editing
    if (openingEditor) return
    openingEditor = true
    const done = busyToast(article.dataset.msgOpening)
    try {
        const { startInlineEdit } = await import('./inline-editor')
        await startInlineEdit(article, event)
        done()
    } catch (error) {
        console.warn('Inline editor could not start', error)
        done()
        toast(article.dataset.msgOpenError, { error: true })
    } finally {
        openingEditor = false
    }
})

// The editor bundle is only loaded where it is needed.
const editorElement = document.querySelector('[data-editor]')
if (editorElement) {
    import('./editor').then(({ mountEditor }) => mountEditor(editorElement))
}
