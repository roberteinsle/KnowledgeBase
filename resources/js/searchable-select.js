/**
 * <select data-searchable> becomes a field to type and scroll in (combobox).
 * The select stays in the form as the source of truth and is what gets
 * submitted; without JavaScript, or with few options, it is used as it is.
 */
const MIN_OPTIONS = 8

const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')

function enhance(select) {
    if (select.options.length <= MIN_OPTIONS) return

    const wrapper = document.createElement('div')
    wrapper.className = 'relative'
    const input = document.createElement('input')
    input.type = 'text'
    input.className = 'input pr-10'
    input.autocomplete = 'off'
    input.placeholder = select.dataset.searchPlaceholder || ''
    const arrow = document.createElement('span')
    arrow.className = 'pointer-events-none absolute right-4 top-3.5 size-2 rotate-45 border-b-2 border-r-2 border-slate-400 touch:top-4'
    arrow.setAttribute('aria-hidden', 'true')
    const list = document.createElement('ul')
    list.className = 'absolute inset-x-0 z-20 mt-1 max-h-72 overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg'
    list.hidden = true

    // The label and the error text keep pointing at the visible field.
    input.id = select.id
    select.id = `${input.id}-select`
    list.id = `${input.id}-list`
    list.setAttribute('role', 'listbox')
    for (const [name, value] of Object.entries({ role: 'combobox', 'aria-expanded': 'false', 'aria-controls': list.id, 'aria-autocomplete': 'list' })) {
        input.setAttribute(name, value)
    }
    for (const name of ['aria-invalid', 'aria-describedby']) {
        if (select.hasAttribute(name)) input.setAttribute(name, select.getAttribute(name))
    }
    select.removeAttribute('aria-invalid')
    select.hidden = true
    select.before(wrapper)
    wrapper.append(input, arrow, list)

    const plain = (option) => option.text.replace(/^(— )+/, '')
    const showSelected = () => { input.value = select.selectedOptions[0] ? plain(select.selectedOptions[0]) : '' }
    let active = -1
    const items = () => [...list.querySelectorAll('[role="option"]')]

    const highlight = (index) => {
        const all = items()
        active = all.length ? (index + all.length) % all.length : -1
        all.forEach((item, i) => item.classList.toggle('bg-slate-100', i === active))
        if (active >= 0) {
            input.setAttribute('aria-activedescendant', all[active].id)
            all[active].scrollIntoView({ block: 'nearest' })
        } else {
            input.removeAttribute('aria-activedescendant')
        }
    }

    const render = (term) => {
        const needle = normalize(term.trim())
        list.replaceChildren()
        let group = null
        for (const option of select.options) {
            if (needle && !normalize(plain(option)).includes(needle)) continue
            const parent = option.parentElement
            if (parent.tagName === 'OPTGROUP' && parent !== group) {
                group = parent
                const title = document.createElement('li')
                title.setAttribute('role', 'presentation')
                title.className = 'px-3 pb-1 pt-2 text-xs font-medium text-slate-500'
                title.textContent = parent.label
                list.append(title)
            }
            const item = document.createElement('li')
            item.id = `${list.id}-${option.index}`
            item.dataset.index = option.index
            item.setAttribute('role', 'option')
            item.setAttribute('aria-selected', option.selected ? 'true' : 'false')
            item.className = `cursor-pointer px-3 py-2 text-sm touch:py-3 hover:bg-slate-50${option.selected ? ' font-semibold text-indigo-700' : ''}`
            item.textContent = needle ? plain(option) : option.text
            list.append(item)
        }
        if (!items().length) {
            const empty = document.createElement('li')
            empty.setAttribute('role', 'presentation')
            empty.className = 'px-3 py-2 text-sm text-slate-500'
            empty.textContent = select.dataset.searchEmpty || '–'
            list.append(empty)
        }
    }

    const open = (term = '') => {
        render(term)
        list.hidden = false
        input.setAttribute('aria-expanded', 'true')
        highlight(term ? 0 : items().findIndex((item) => item.getAttribute('aria-selected') === 'true'))
    }
    const close = () => {
        list.hidden = true
        input.setAttribute('aria-expanded', 'false')
        input.removeAttribute('aria-activedescendant')
        showSelected()
    }
    const choose = (item) => {
        select.selectedIndex = Number(item.dataset.index)
        select.dispatchEvent(new Event('change', { bubbles: true }))
        close()
    }

    input.addEventListener('focus', () => input.select())
    input.addEventListener('click', () => { if (list.hidden) open() })
    input.addEventListener('input', () => open(input.value))
    input.addEventListener('blur', close)
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault()
            if (list.hidden) open()
            else highlight(active + (event.key === 'ArrowDown' ? 1 : -1))
        } else if (event.key === 'Enter' && !list.hidden) {
            event.preventDefault()
            if (items()[active]) choose(items()[active])
        } else if (event.key === 'Escape' && !list.hidden) {
            event.stopPropagation()
            close()
        }
    })
    // Keep the focus in the field, otherwise blur closes the list before the click.
    list.addEventListener('mousedown', (event) => event.preventDefault())
    list.addEventListener('click', (event) => {
        const item = event.target.closest('[role="option"]')
        if (item) choose(item)
    })

    showSelected()
}

export function initSearchableSelects() {
    document.querySelectorAll('select[data-searchable]').forEach(enhance)
}
