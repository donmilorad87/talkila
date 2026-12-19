<?php

use App\Entity\ParticipantStates;
use App\Models\SocketParticipant;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Call events for one user (end of call, extension answers, kicks): only that user.
Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Call events for one room (socket_rooms.id): only the room's participants (teacher and booked students), not kicked ones.
Broadcast::channel('room.{roomId}', function ($user, $roomId) {
    return SocketParticipant::query()->where('socket_room_id', (int) $roomId)->where('user_id', $user->id)
        ->where('is_active', '!=', ParticipantStates::KICKED)->exists();
});
