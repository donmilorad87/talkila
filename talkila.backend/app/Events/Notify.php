<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event that gets broadcasted when cron updates the duration
 */
class Notify implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public $roomId;

    public $total_duration;

    public $end_time;

    public $start_time;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($message, $total_duration, $start_time, $end_time, $roomId)
    {
        $this->message = $message;
        $this->total_duration = $total_duration;
        $this->end_time = $end_time;
        $this->start_time = $start_time;
        $this->roomId = $roomId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return PrivateChannel
     */
    public function broadcastOn()
    {
        return new PrivateChannel('room.'.$this->roomId);
    }
}
