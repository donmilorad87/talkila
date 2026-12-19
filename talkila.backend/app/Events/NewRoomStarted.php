<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewRoomStarted implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    private $user_id;

    public $socket_room_id;

    public $user_type;

    public $start_time;

    public $end_time;

    public $total_time;

    public $room_type;

    public $call_type;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($participant, $room)
    {
        $this->user_id = $participant->user_id;
        $this->socket_room_id = $room->socket_room_id;
        $this->user_type = $participant->user_type;
        $this->start_time = $room->talk_start_time;
        $this->end_time = $room->talk_end_time;
        $this->total_time = $room->duration;
        $this->room_type = $room->talk_type;
        $this->call_type = $room->call_type;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return PrivateChannel
     */
    public function broadcastOn()
    {
        return new PrivateChannel('user.'.$this->user_id);
    }
}
