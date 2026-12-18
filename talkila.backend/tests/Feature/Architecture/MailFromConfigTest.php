<?php

declare(strict_types=1);

namespace Tests\Feature\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * Mails were sent "from mail@talkila.com", which the SMTP account (MAIL_USERNAME) may not send as: the server refused
 * them ("553 Sender address rejected"), e-mail verifications included. The sender is config('mail.from.address').
 */
class MailFromConfigTest extends TestCase
{
    public function test_no_mail_has_a_hard_coded_sender(): void
    {
        $offenders = array_filter(glob(dirname(__DIR__, 3).'/app/Mail/*.php'),
            fn (string $file) => preg_match('/[\'"][\w.+-]+@talkila\.com[\'"]/', (string) file_get_contents($file)) === 1);

        $this->assertSame([], array_map('basename', array_values($offenders)));
    }
}
