//browserify socket.js | uglifyjs -cm > socketBundle.js
//browserify socket.js -o socketBundle.js


import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import TwilioVideo from 'twilio-video'

window.Pusher = Pusher

window.Echo = new Echo({
    broadcaster: 'pusher',
    wsHost: document.getElementById('socketServerUrlShort').textContent.trim(),
    wssPort: document.getElementById('socketServerPort').value,
    forceTLS: true,
    // From .env via configuration_parameters.blade.php: Reverb locally, Pusher Channels in production.
    key: document.getElementById('pusherAppKey').value,
    cluster: document.getElementById('pusherAppCluster').value,
    enabledTransports: ['ws', 'wss'],
    // Call channels are private: the API token (meta access_token, "Bearer …") signs each subscription.
    authEndpoint: '/api/broadcasting/auth',
    auth: { headers: { Authorization: document.querySelector("meta[name='access_token']")?.content ?? '' } }
});

const {
    connect,
    createLocalTracks,
    createLocalVideoTrack,
    createLocalAudioTrack,
    LocalVideoTrack
} = TwilioVideo


function startSockets() {
    if (document.body.className === "video_conference") {

        loadScript('/frontend/assets/js/talk/socketEventFunctions.js' + version, function () {
            loadScript('/frontend/assets/js/talk/videoCallBase.js' + version, function () {



                // loadScript('/frontend/assets/js/optionButton.js' + version, function () { })
                // option button sghould be implemented in the socket bundle for video talk - now is inside route controller but it shouldnt be


                loadScript('/frontend/assets/js/talk/reviewLogics.js' + version, function () {
                    loadScript('/frontend/assets/js/talk/socketListenFunctions.js' + version, function () {
                        loadScript('/frontend/assets/js/talk/videoCallExtendLogics.js' + version, function () {

                            loadScript('/frontend/assets/js/talk/videoTalkMuteUnmuteFunctions.js' + version, function () {

                                loadScript('/frontend/assets/js/talk/videoCallErrorFunctions.js' + version, function () {
                                    loadScript('/frontend/assets/js/talk/participantsConnectDisconect.js' + version, function () {
                                        loadScript('/frontend/assets/js/talk/trackSubscribed.js' + version, function () {
                                            loadScript('/frontend/assets/js/talk/screenShare.js' + version, function () {
                                                loadScript('/frontend/assets/js/talk/videoCall.js' + version, function () {
                                                    connectToSocket(connect, createLocalTracks, createLocalVideoTrack, createLocalAudioTrack, LocalVideoTrack)
                                                    loadScript('/frontend/assets/js/talk/reviewLogics.js' + version, function () {

                                                    })
                                                })
                                            })
                                        })
                                    })
                                })
                            })
                        })
                    })
                })


            })
        })
    }
}


startSockets()
