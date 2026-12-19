<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event that gets broadcasted when cron updates the duration it notifies the teacher with the updated time for all students
 */
class NotifyProvider implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $clients;

    public $roomId;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($clients, $roomId)
    {
        $this->clients = $clients;
        $this->roomId = $roomId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return PrivateChannel
     */
    public function broadcastOn()
    {
        // roomId carries the teacher's user id (payload key kept for existing clients).
        return new PrivateChannel('user.'.$this->roomId);
    }
}
