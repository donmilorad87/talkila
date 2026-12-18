<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells the student an admin rejected their refund request, and why. */
class RefundRequestRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?string $language, public int $bookingId, public string $talkName, public string $note)
    {
        $this->locale($language ?: config('app.locale'));
    }

    public function build(): self
    {
        return $this->markdown('emails.refund_request_rejected')
            ->from(config('mail.from.address'), 'Talkila')
            ->subject(__('Your refund request was rejected'))
            ->with(['bookingUrl' => config('app.frontend_url').'/booking/'.$this->bookingId]);
    }
}
