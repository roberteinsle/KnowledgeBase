import { confirmDialog } from './confirm-dialog'

/** Forms: confirmation, busy state (no double submit), focus on the first error. */
const busyForms = new Map()

function setBusy(form, button) {
    form.dataset.busy = '1'
    form.setAttribute('aria-busy', 'true')
    if (!button) return
    busyForms.set(form, { button, nodes: [...button.childNodes], minWidth: button.style.minWidth })

    const iconOnly = button.querySelector('.sr-only') && button.innerText.trim().length <= 1
    if (!iconOnly) {
        button.style.minWidth = `${button.offsetWidth}px`
        button.textContent = form.dataset.busyLabel || document.body.dataset.labelBusy || '…'
    }
    // Only after the browser has collected the form data (a disabled button is left out).
    setTimeout(() => { if (form.dataset.busy) button.disabled = true })
}

function release(form) {
    delete form.dataset.busy
    form.removeAttribute('aria-busy')
    const state = busyForms.get(form)
    if (!state) return
    state.button.replaceChildren(...state.nodes)
    state.button.style.minWidth = state.minWidth
    state.button.disabled = false
    busyForms.delete(form)
}

export function initForms() {
    document.addEventListener('submit', async (event) => {
        const form = event.target
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return

        if (form.dataset.busy) {
            event.preventDefault()
            return
        }

        if (form.dataset.confirm && !form.dataset.confirmed) {
            event.preventDefault()
            const { submitter } = event
            const confirmed = await confirmDialog({
                message: form.dataset.confirm,
                action: form.dataset.confirmAction,
                danger: 'confirmDanger' in form.dataset,
            })
            if (!confirmed) return
            // The page menu may have closed meanwhile; a detached form cannot be sent.
            if (!form.isConnected) {
                form.hidden = true
                document.body.append(form)
            }
            form.dataset.confirmed = '1'
            form.requestSubmit(submitter)
            delete form.dataset.confirmed
            return
        }

        if (form.method === 'post') setBusy(form, event.submitter)
    })

    // Back button: the page may come back from the cache in its busy state.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) [...document.querySelectorAll('form[data-busy]')].forEach(release)
    })

    document.querySelector('main [aria-invalid="true"], body > div [aria-invalid="true"]')?.focus()
}
