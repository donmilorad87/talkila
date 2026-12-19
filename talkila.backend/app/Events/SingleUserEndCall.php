<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event that gets broadcasted when call is ended for a specific user
 */
class SingleUserEndCall implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public $identity;

    /** The teacher removed this user: their page leaves the room channel. */
    public bool $is_kicked;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($message, $identity, bool $isKicked = false)
    {
        $this->message = $message;
        $this->identity = $identity;
        $this->is_kicked = $isKicked;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return PrivateChannel
     */
    public function broadcastOn()
    {
        return new PrivateChannel('user.'.$this->identity);
    }
}
