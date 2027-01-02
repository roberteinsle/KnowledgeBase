import { Passkeys } from '@laravel/passkeys'
import { busyButton } from './busy'

const show = (element) => element.removeAttribute('hidden')

const fail = (root, error) => {
    const target = root.querySelector('[data-passkey-error]')
    if (!target) return
    target.textContent = root.dataset.error
    target.classList.remove('hidden', 'text-green-700')
    target.classList.add('text-red-700')
    console.warn(error)
}

const isCancelled = (error) => error?.name === 'NotAllowedError' || error?.name === 'AbortError'

/**
 * Locked and busy while the browser dialog is open and the server answers, so
 * a second tap does not start another one. Stays busy when the action returns
 * true: the next page is already loading.
 */
const onClick = (root, selector, action) => {
    const button = root.querySelector(selector)
    button?.addEventListener('click', async () => {
        const release = busyButton(button)
        button.disabled = true
        root.querySelector('[data-passkey-error]')?.classList.add('hidden') // from an earlier attempt
        let leaving = false
        try {
            leaving = await action()
        } finally {
            if (!leaving) release()
        }
    })
}

export function initPasskeys() {
    if (!Passkeys.isSupported()) return

    // Sign-in page
    document.querySelectorAll('[data-passkey-login]').forEach((root) => {
        show(root)
        onClick(root, '[data-passkey-login-button]', async () => {
            try {
                const response = await Passkeys.verify()
                window.location.href = response?.redirect || '/'
                return true
            } catch (error) {
                if (!isCancelled(error)) fail(root, error)
            }
        })
    })

    // Re-confirmation for sensitive actions
    document.querySelectorAll('[data-passkey-confirm]').forEach((root) => {
        show(root)
        onClick(root, '[data-passkey-confirm-button]', async () => {
            try {
                const response = await Passkeys.verify({
                    routes: { options: '/passkeys/confirm/options', submit: '/passkeys/confirm' },
                })
                window.location.href = response?.redirect || '/'
                return true
            } catch (error) {
                if (!isCancelled(error)) fail(root, error)
            }
        })
    })

    // Add a passkey (security page and the offer after the first sign-in)
    document.querySelectorAll('[data-passkey-register]').forEach((root) => {
        show(root)
        onClick(root, '[data-passkey-register-button]', async () => {
            const name = (root.querySelector('[data-passkey-name]')?.value || '').trim() || 'Passkey'
            try {
                await Passkeys.register({ name: name.slice(0, 255) })
                window.location.href = root.dataset.redirect || window.location.href
                return true
            } catch (error) {
                // 423: the confirmation window has expired → confirm first.
                if (error?.status === 423 || error?.response?.status === 423) {
                    window.location.href = root.dataset.confirmUrl || '/confirm'
                    return true
                }
                if (!isCancelled(error)) fail(root, error)
            }
        })
    })
}
