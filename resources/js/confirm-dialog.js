/**
 * Confirmation as a real dialog whose buttons name the action (instead of the
 * browser's "OK"/"Cancel"). Resolves to true only when the action is chosen.
 * "Delete this? It cannot be undone." → heading up to the first "?", rest as text.
 */
export function confirmDialog({ message, action, danger = false }) {
    const labels = document.body.dataset
    const end = message.indexOf('?') + 1
    const [title, text] = end > 0 ? [message.slice(0, end), message.slice(end).trim()] : [message, '']

    const element = (tag, className, content = '') => {
        const node = document.createElement(tag)
        node.className = className
        node.textContent = content
        return node
    }

    const dialog = element('dialog', 'm-auto w-[calc(100%-2rem)] max-w-md rounded-lg border border-slate-200 bg-white p-5 text-slate-900 shadow-xl backdrop:bg-slate-900/40')
    const heading = element('h2', 'break-words text-lg font-semibold', title)
    heading.id = 'confirm-dialog-title'
    dialog.setAttribute('aria-labelledby', heading.id)
    dialog.append(heading)
    if (text) {
        const detail = element('p', 'mt-2 text-sm text-slate-600', text)
        detail.id = 'confirm-dialog-text'
        dialog.setAttribute('aria-describedby', detail.id)
        dialog.append(detail)
    }

    const cancel = element('button', 'btn-secondary', labels.labelCancel || 'Cancel')
    const confirm = element('button', danger ? 'btn-danger' : 'btn-primary', action || title)
    cancel.type = confirm.type = 'button'
    const buttons = element('div', 'mt-5 flex flex-wrap justify-end gap-2')
    buttons.append(cancel, confirm)
    dialog.append(buttons)
    document.body.append(dialog)

    return new Promise((resolve) => {
        let confirmed = false
        // Open menus and the inline editor listen on the document; they must
        // not react to what happens inside the dialog.
        dialog.addEventListener('keydown', (event) => event.stopPropagation())
        dialog.addEventListener('click', (event) => {
            event.stopPropagation()
            if (event.target === dialog) dialog.close() // backdrop
        })
        cancel.addEventListener('click', () => dialog.close())
        confirm.addEventListener('click', () => { confirmed = true; dialog.close() })
        dialog.addEventListener('close', () => {
            dialog.remove()
            resolve(confirmed)
        })
        dialog.showModal()
        cancel.focus()
    })
}
