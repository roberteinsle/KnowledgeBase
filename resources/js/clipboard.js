import { toast } from './toast'

/** Text of one of our own URLs. A redirect means the session has ended (sign-in page), not content. */
export async function fetchText(url) {
    const response = await fetch(url, { headers: { Accept: 'text/plain' } })
    if (!response.ok || response.redirected) throw new Error(`HTTP ${response.status}`)
    return response.text()
}

/** Copies the text (or what the function returns); a failure is shown, never silent. Resolves to true on success. */
export async function copyText(text) {
    try {
        await navigator.clipboard.writeText(typeof text === 'function' ? await text() : text)
        return true
    } catch (error) {
        console.warn('Copy failed', error)
        toast(document.body.dataset.labelCopyFailed || 'Copying failed.', { error: true })
        return false
    }
}

/**
 * Menu entries that copy: data-copy-url copies the value, data-copy-fetch the
 * text behind the URL. data-copied-label replaces the text in [data-label].
 */
export function initCopyButtons() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest?.('[data-copy-url], [data-copy-fetch]')
        if (!button) return
        const { copyUrl, copyFetch, copiedLabel } = button.dataset
        if (!(await copyText(copyFetch ? () => fetchText(copyFetch) : copyUrl))) return
        button.querySelector('[data-label]').textContent = copiedLabel
        button.dispatchEvent(new CustomEvent('kb:copied', { bubbles: true }))
    })
}
