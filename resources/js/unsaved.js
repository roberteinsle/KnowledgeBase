/**
 * Warns before leaving a form[data-unsaved-guard] with unsaved changes in any
 * field. The state is data-unsaved on the form: the server sets it when saving
 * failed and the input is shown again, the editor for changes without an
 * "input" event.
 */
export function initUnsavedGuard() {
    document.querySelectorAll('form[data-unsaved-guard]').forEach((form) => {
        form.addEventListener('input', () => { form.dataset.unsaved = '1' })
        form.addEventListener('submit', () => { delete form.dataset.unsaved })
        window.addEventListener('beforeunload', (event) => { if (form.dataset.unsaved) event.preventDefault() })
    })
}
