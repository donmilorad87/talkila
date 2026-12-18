<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Security notice: the payout destination changed (masked), and payouts wait until the hold ends. */
class PayoutDestinationChanged extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?string $language, public string $destination, public string $holdUntil)
    {
        $this->locale($language ?: config('app.locale'));
    }

    public function build(): self
    {
        return $this->markdown('emails.payout_destination_changed')
            ->from(config('mail.from.address'), 'Talkila')
            ->subject(__('Your payout destination was changed'))
            ->with(['payoutUrl' => config('app.frontend_url').'/settings/payout']);
    }
}
