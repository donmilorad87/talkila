//browserify socket.js | uglifyjs -cm > socketBundle.js
//browserify socket.js -o socketBundle.js


import { Realtime } from './src/assets/js/realtime/Realtime.js'
import { CALL_SIGNALS } from './src/assets/js/realtime/callSignals.js'
import TwilioVideo from 'twilio-video'

// Call events arrive over one Server-Sent Events stream (/realtime/stream); the web session authorizes each channel.
// The call signals table, for the classic talk/*.js listeners.
window.callSignals = CALL_SIGNALS
window.Realtime = new Realtime({ csrfToken: document.querySelector("meta[name='csrf-token']")?.content ?? '' })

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
