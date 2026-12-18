<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells the teacher a payout failed and the amount is back on their balance. */
class PayoutFailed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?string $language, public string $amount)
    {
        $this->locale($language ?: config('app.locale'));
    }

    public function build(): self
    {
        return $this->markdown('emails.payout_failed')
            ->from(config('mail.from.address'), 'Talkila')
            ->subject(__('Your payout failed'))
            ->with(['payoutUrl' => config('app.frontend_url').'/settings/payout']);
    }
}
