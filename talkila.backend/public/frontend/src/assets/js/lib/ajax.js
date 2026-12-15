/**
 * Small XMLHttpRequest wrapper with the option names the code base already uses (it replaced jQuery.ajax):
 * type|method, url, data, headers, beforeSend, success, error, complete.
 */

/** Same encoding as the old jQuery.param(): a[]=1, user[name]=Pat. */
export function toQuery(data, prefix = '') {
    const pairs = []

    for (const [key, value] of Object.entries(data)) {
        const name = prefix ? `${prefix}[${Array.isArray(data) && (value === null || typeof value !== 'object') ? '' : key}]` : key

        if (value !== null && typeof value === 'object') {
            const nested = toQuery(value, name)
            if (nested) pairs.push(nested)
        } else {
            pairs.push(`${encodeURIComponent(name)}=${encodeURIComponent(value ?? '')}`)
        }
    }

    return pairs.join('&')
}

function parseBody(xhr) {
    const type = xhr.getResponseHeader('Content-Type') || ''

    return type.includes('json') && xhr.responseText !== '' ? JSON.parse(xhr.responseText) : xhr.responseText
}

export function ajax(options) {
    console.assert(options && typeof options.url === 'string', 'ajax: url is required')
    const method = (options.type || options.method || 'GET').toUpperCase()
    const hasBody = method !== 'GET' && method !== 'HEAD'
    const raw = options.data
    const isPlainObject = raw !== null && typeof raw === 'object' && !(raw instanceof FormData) && !(raw instanceof Blob)
    const data = isPlainObject ? toQuery(raw) : raw
    const headers = { ...options.headers }
    const xhr = new XMLHttpRequest()
    let url = options.url

    if (!hasBody && data) url += (url.includes('?') ? '&' : '?') + data

    xhr.open(method, url, true)

    // Laravel's $request->ajax() looks for this; cross-origin it would force a preflight, so same-origin only.
    if (new URL(url, location.href).origin === location.origin) headers['X-Requested-With'] ??= 'XMLHttpRequest'
    if (hasBody && typeof data === 'string') headers['Content-Type'] ??= 'application/x-www-form-urlencoded; charset=UTF-8'

    for (const [name, value] of Object.entries(headers)) xhr.setRequestHeader(name, value)

    xhr.onload = () => {
        if ((xhr.status >= 200 && xhr.status < 300) || xhr.status === 304) {
            let body

            try {
                body = parseBody(xhr)
            } catch (parseError) {
                console.error('ajax: invalid JSON from ' + url, parseError)
                options.error?.call(options, xhr, 'parsererror', parseError)
                return
            }

            xhr.responseJSON = typeof body === 'object' ? body : undefined
            options.success?.call(options, body, 'success', xhr)
            return
        }

        try { xhr.responseJSON = parseBody(xhr) } catch { xhr.responseJSON = undefined }
        options.error?.call(options, xhr, 'error', xhr.statusText)
    }
    xhr.onerror = () => options.error?.call(options, xhr, 'error', '')
    xhr.onloadend = () => options.complete?.call(options, xhr, xhr.status >= 200 && xhr.status < 300 ? 'success' : 'error')

    if (options.beforeSend?.call(options, xhr, options) === false) return xhr

    xhr.send(hasBody ? data ?? null : null)

    return xhr
}
