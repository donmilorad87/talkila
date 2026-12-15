/**
 * Calls to the application's own JSON endpoints: adds the session, CSRF and time zone headers, shows the
 * loading overlay while the call runs and reports failures (toast for the user, log and Sentry for us).
 *
 * Uses the page globals defined in assets/js/main.js (envAppBackendUrl, showLoading, toastify, ...).
 */
export class Api {
    static headers({ bearerToken, csrfToken, timezone }) {
        return {
            'Accept': 'application/json',
            'Content-Type': 'application/json;charset=UTF-8',
            'Authorization': bearerToken,
            'X-CSRF-TOKEN': csrfToken,
            'Time-Zone-Offset-UTC': timezone,
        }
    }

    /** POSTs `params` as JSON to `path` on the backend; resolves with the decoded response, or null if the call failed. */
    static async post(path, params = {}) {
        console.assert(typeof path === 'string' && path.startsWith('/'), 'Api.post: path must start with /')
        console.assert(params !== null && typeof params === 'object', 'Api.post: params must be an object')
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content
        const bearerToken = document.querySelector('meta[name="access_token"]').content

        window.showLoading()

        try {
            const response = await fetch(envAppBackendUrl + path, {
                method: 'POST',
                headers: Api.headers({ bearerToken, csrfToken, timezone: window.getCookie('timezone') }),
                body: JSON.stringify({ _token: csrfToken, ...params }),
            })

            if (!response.ok) throw new Error(`${response.status} ${response.statusText}`)

            return await response.json()
        } catch (error) {
            console.error(`Api.post ${path} failed`, error)
            window.Sentry?.captureException(error)
            window.toastify(window.getPoTranslate('SOMETHING_WENT_WRONG'))

            return null
        } finally {
            window.hideLoading()
        }
    }
}
