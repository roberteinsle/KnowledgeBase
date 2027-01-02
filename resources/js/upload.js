/**
 * form[data-upload]: sends the files in the background and shows the progress
 * (<x-upload-progress>). A form with a file field that is hidden or empty is
 * submitted normally (import: pasted text instead of a file).
 * Without JavaScript the form is submitted normally. The server answers with
 * JSON: the URL to open next, or the validation errors.
 */
function send(form, onProgress) {
    return new Promise((resolve) => {
        const request = new XMLHttpRequest()
        request.open('POST', form.action)
        request.setRequestHeader('Accept', 'application/json')
        request.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) onProgress(Math.floor((event.loaded / event.total) * 100))
        })
        request.addEventListener('loadend', () => {
            let body = null
            try { body = JSON.parse(request.responseText) } catch { /* no JSON, e.g. an error page of the web server */ }
            resolve({ status: request.status, body })
        })
        request.send(new FormData(form))
    })
}

export function initUploads() {
    document.querySelectorAll('form[data-upload]').forEach((form) => {
        const field = form.querySelector('input[type="file"]')
        const button = form.querySelector('[type="submit"]')
        const box = form.querySelector('[data-upload-progress]')
        const bar = box.querySelector('progress')
        const text = box.querySelector('[data-upload-text]')
        const error = form.querySelector('[data-upload-error]')
        const d = form.dataset

        const showError = (message) => {
            error.querySelector('span').textContent = message
            error.hidden = false
            field.setAttribute('aria-invalid', 'true')
            field.setAttribute('aria-describedby', error.id)
            field.focus()
        }

        form.addEventListener('submit', async (event) => {
            if (!field.files.length || field.offsetParent === null) return
            event.preventDefault() // before forms.js, which leaves handled forms alone
            if (button.disabled) return
            button.disabled = true
            error.hidden = true
            document.getElementById(`${field.id}-error`)?.remove() // from an earlier submit without JavaScript
            field.removeAttribute('aria-invalid')
            field.removeAttribute('aria-describedby')
            box.hidden = false

            const progress = (percent) => {
                bar.value = percent
                // Everything sent: the server still checks and stores the files.
                text.textContent = percent < 100 ? d.msgProgress.replace(':percent', percent) : d.msgProcessing || document.body.dataset.labelBusy
            }
            progress(0)

            const { status, body } = await send(form, progress)
            if (status >= 200 && status < 300 && body?.url) {
                window.location.href = body.url
                return
            }

            box.hidden = true
            button.disabled = false
            const messages = status === 422 ? Object.values(body?.errors || {}).flat() : []
            if (messages.length) showError([...new Set(messages)].join(' '))
            else showError(status === 413 ? d.msgTooLarge : d.msgError)
        })
    })
}
