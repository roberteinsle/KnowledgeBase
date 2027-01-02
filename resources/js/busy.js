/**
 * Busy state of a button: shows the label ("Please wait …") in place of its
 * content, without changing its width. Icon buttons keep their icon. Returns a
 * function that puts everything back. Disabling is up to the caller, because a
 * submit button may only be disabled after the browser has read the form.
 */
const active = new Set()

export function busyButton(button, label) {
    const nodes = [...button.childNodes]
    const { minWidth } = button.style

    const iconOnly = button.querySelector('.sr-only') && button.innerText.trim().length <= 1
    if (!iconOnly) {
        button.style.minWidth = `${button.offsetWidth}px`
        button.textContent = label || document.body.dataset.labelBusy || '…'
    }

    const release = () => {
        if (!active.delete(release)) return
        button.replaceChildren(...nodes)
        button.style.minWidth = minWidth
        button.disabled = false
    }
    active.add(release)
    return release
}

// Back button: the page may come back from the cache in its busy state.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) [...active].forEach((release) => release())
})
