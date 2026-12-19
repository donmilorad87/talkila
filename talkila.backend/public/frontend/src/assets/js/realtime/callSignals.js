/**
 * How a call event leaves the page (the one routing table). Signals that change nothing on the server go straight to
 * the room as whispers (POST /realtime/whisper → hub); the server still checks who may send each one
 * (RealtimeController::WHISPERS). Everything else — kick, pick up, hang up, decline, and every extension step, whose
 * prices and names must come from the server — is a POST to /api/socket-event, which writes the call log and
 * broadcasts at once.
 *
 * code → { action_on, action } tells the receiving page what to switch (null: no switch), message is the sender's toast.
 */
export const CALL_SIGNALS = {
    160: { message: 'User has reconnected to room.' }, // RECONNECT_TO_ROOM
    104: { action_on: 'voice', action: 'off', message: 'User muted.' }, // SUPPLIER_SET_CLIENT_AUDIO_OFF
    105: { action_on: 'voice', action: 'on', message: 'User unmuted.' }, // SUPPLIER_SET_CLIENT_AUDIO_ON
    106: { action_on: 'video', action: 'off', message: 'User camera off.' }, // SUPPLIER_SET_CLIENT_VIDEO_OFF
    107: { action_on: 'video', action: 'on', message: 'User camera on.' }, // SUPPLIER_SET_CLIENT_VIDEO_ON
}

/**
 * Sends one call event. deps: realtime (window.Realtime), post(data) → Promise of the API's JSON, toast(message),
 * report(error). Resolves when it is sent or reported; never rejects.
 */
export function sendCallEvent(event, options, call, { realtime, post, toast, report }) {
    console.assert(call && call.socket_room_id != null, 'sendCallEvent: call without socket_room_id')
    const data = { ...options }
    if (!data.user_id) data.user_id = call.user_id
    data.event = event

    const signal = Object.hasOwn(CALL_SIGNALS, event) ? CALL_SIGNALS[event] : null
    const sending = signal
        ? realtime.private('room.' + call.socket_room_id).whisper(event, data).then(() => signal.message)
        : post(data).then((response) => response.message)

    return sending.then(toast).catch(report)
}
