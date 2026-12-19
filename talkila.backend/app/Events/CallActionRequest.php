<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallActionRequest implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $action_state; // on or off

    public $action;       // voice or video

    public $user_id;

    public $room_id;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($action, $action_state, $user_id, $room_id)
    {
        $this->action_state = $action_state;
        $this->action = $action;
        $this->user_id = $user_id;
        $this->room_id = $room_id;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("room.{$this->room_id}");
    }
}
