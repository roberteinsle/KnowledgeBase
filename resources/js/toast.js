/**
 * Short message at the bottom of the screen, for results of actions that do
 * not reload the page. Errors stay until closed, everything else disappears.
 * Like `role="alert"`/`status` boxes in <x-flash>, but for JavaScript.
 */
let region = null

export function toast(message, { error = false } = {}) {
    if (!region?.isConnected) {
        region = document.createElement('div')
        region.className = 'pointer-events-none fixed inset-x-4 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-50 flex flex-col items-center gap-2 md:bottom-6'
        document.body.append(region)
    }

    const box = document.createElement('div')
    box.className = `pointer-events-auto flex max-w-md items-center gap-3 rounded-md border px-4 py-2 text-sm shadow-lg ${error ? 'border-red-200 bg-red-50 text-red-800' : 'border-green-200 bg-green-50 text-green-800'}`
    box.setAttribute('role', error ? 'alert' : 'status')
    const text = document.createElement('span')
    const close = document.createElement('button')
    close.type = 'button'
    close.className = 'tap -mr-2 shrink-0 rounded px-2 py-1 text-lg leading-none hover:bg-black/5'
    close.textContent = '×'
    close.setAttribute('aria-label', document.body.dataset.labelClose || 'Close')
    close.addEventListener('click', () => box.remove())
    box.append(text, close)

    region.replaceChildren(box) // one message at a time
    text.textContent = message // after inserting, so screen readers announce it
    if (!error) setTimeout(() => box.remove(), 5000)
}
