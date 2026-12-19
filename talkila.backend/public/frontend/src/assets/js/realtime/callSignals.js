/**
 * How a call event leaves the page (the one routing table). Only signals that change nothing on the server go straight
 * to the room as whispers (POST /realtime/whisper → hub, checked by RealtimeController::WHISPERS). Everything else —
 * kick, pick up, hang up, decline, extensions (prices and names come from the server) and the teacher's mic/camera
 * orders (kept in the call log, so a refresh cannot undo them) — is a POST to /api/socket-event, which checks it,
 * writes the call log and broadcasts at once.
 *
 * code → message: the sender's toast.
 */
export const CALL_SIGNALS = {
    160: { message: 'User has reconnected to room.' }, // RECONNECT_TO_ROOM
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
