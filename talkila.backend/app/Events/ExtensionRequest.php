<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event that gets broadcasted when call extension is requested by the client
 */
class ExtensionRequest implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public $roomId;

    public $payment_amount;

    public $userIdentity;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($message, $roomId, $payment_amount, $userIdentity)
    {
        $this->message = $message;
        $this->roomId = $roomId;
        $this->payment_amount = $payment_amount;
        $this->userIdentity = $userIdentity;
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
