<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Illuminate\Mail\Markdown;
use Tests\TestCase;

/**
 * E-mails print translations raw ({!! __() !!}) so the translations may hold markup. Text that users typed (names,
 * messages, reviews, billing addresses) must still arrive escaped, or a student could put HTML into a teacher's mail.
 */
class EmailUserTextEscapedTest extends TestCase
{
    private const EVIL = '<img src=x onerror=alert(1)>';

    public function test_user_text_in_emails_is_escaped(): void
    {
        $views = [
            'emails.booking_message' => ['teacher_name' => self::EVIL, 'talk_headline' => self::EVIL, 'student_name' => self::EVIL, 'booking_start_call' => '2026-12-18 10:00:00', 'booking_end_call' => '2026-12-18 10:30:00', 'booking_message' => self::EVIL],
            'emails.app_feedback' => ['username' => self::EVIL, 'created' => '18.12.2026', 'rating' => 5, 'comment' => self::EVIL],
            'emails.account_blocked' => ['username' => self::EVIL, 'block_reason' => self::EVIL],
            'emails.account_image_verified' => ['username' => self::EVIL],
        ];
        $this->assertNotEmpty($views);

        foreach ($views as $view => $data) {
            $html = (string) app(Markdown::class)->render($view, $data);
            $this->assertStringNotContainsString(self::EVIL, $html, $view);
            $this->assertStringContainsString('&lt;img src=x', $html, $view);
        }
    }
}
