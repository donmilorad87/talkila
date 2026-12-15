import { Api } from '../lib/Api.js'
import { followFunction, followUnfollowUserOptions } from '../routeHelpers.js'
import { showMoreTalks } from '../loggedOut.js'

/** Public profile of a user (resources/views/frontend/pages/profile.blade.php). */
export default class ProfilePage {
    init() {
        window.loadScript('/frontend/assets/js/accordion.js' + version, function () {})
        followUnfollowUserOptions()
        showMoreTalks()
        this.#bindVideo()
        this.#bindBlocking()
        this.#bindShare()
        this.#bindCancelFollowRequest()
    }

    /** The play button puts the YouTube player into its popup; closing empties it so the sound stops. */
    #bindVideo() {
        const container = document.getElementById('profile-video-container')

        document.querySelector('.profile-info__play')?.addEventListener('click', () => {
            const holder = document.createElement('div')
            holder.innerHTML = document.getElementById('profile-video-embed').value
            const player = holder.querySelector('iframe')

            if (!player) {
                console.error('ProfilePage: the video embed holds no iframe')
                return
            }

            player.src = player.src.split(/[?&#]/)[0]
            container.replaceChildren(player)
            window.openPopup('profile-video-popup')
        })
        document.querySelector('.closinger')?.addEventListener('click', () => {
            window.closePopup('profile-video-popup')
            container.replaceChildren()
        })
    }

    /** "Block" / "Unblock" in the options menu; data-blocked on the item says which of the two it currently is. */
    #bindBlocking() {
        const items = document.getElementsByClassName('profile-info__block-user')

        for (const item of items) {
            item.addEventListener('click', async () => {
                const block = item.dataset.blocked !== '1'
                const response = await Api.post(block ? '/user-block' : '/user-unblock', { teacher_id: item.dataset.userId })
                if (response === null) return

                window.toastify(response.message)
                if (response.success !== true) return

                for (const each of items) {
                    each.dataset.blocked = block ? '1' : '0'
                    each.textContent = window.getPoTranslate(block ? 'UNBLOCK' : 'BLOCK')
                }
                document.querySelector('.thisUserIsBlocked')?.classList.toggle('dn', !block)
            })
        }
    }

    #bindShare() {
        for (const button of document.getElementsByClassName('profile-share__open')) {
            button.addEventListener('click', () => {
                window.sharePopupTakl = 1
                window.openPopup('shareProfilePopUpEr')
                for (const hidden of document.querySelectorAll('#shareProfilePopUpEr .k1ff')) hidden.classList.remove('dn')
            })
        }
    }

    /** Withdrawing a follow request turns every "pending" button back into "Follow". */
    #bindCancelFollowRequest() {
        for (const button of document.getElementsByClassName('follow-request__cancel')) {
            button.addEventListener('click', async (event) => {
                event.preventDefault()
                const response = await Api.post('/cancel-follow-request/' + encodeURIComponent(button.dataset.user))
                if (response === null) return

                window.toastify(response.message)
                if (response.success !== true) return

                for (const pending of Array.from(document.getElementsByClassName('profile-follow__pending'))) {
                    pending.replaceWith(this.#followButton(pending.dataset))
                }
                window.closePopup('follow-request-cancel-popup')
            })
        }
    }

    #followButton({ user, private: isPrivate }) {
        const button = document.createElement('button')
        button.className = 'hollow btn w-100 secondary profile-follow__follow mb0'
        button.dataset.user = user
        if (isPrivate !== undefined) button.dataset.private = isPrivate
        button.textContent = window.getPoTranslate('FOLLOW')
        button.addEventListener('click', followFunction)

        return button
    }
}
