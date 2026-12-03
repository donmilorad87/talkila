<?php

namespace Tests\Feature\Web;

use App\Mail\BookingConfirmationClient;
use App\Mail\BookingConfirmationSupplier;
use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Booking confirmation e-mails are rendered by the queue worker, where nobody is logged in. They once failed there on
 * every booking ("Attempt to read property timezone on null"), so neither teacher nor student got an e-mail.
 */
class BookingEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_emails_render_without_a_logged_in_user(): void
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $teacher = User::forceCreate(['name' => 'Teacher', 'username' => 'teacher', 'email' => 'teacher@example.com', 'password' => bcrypt('secret-password'), 'timezone' => 60]);
        $student = User::forceCreate(['name' => 'Student', 'username' => 'student', 'email' => 'student@example.com', 'password' => bcrypt('secret-password'), 'timezone' => -300]);
        $this->assertNull(auth()->user());

        foreach ([[BookingConfirmationSupplier::class, $teacher], [BookingConfirmationClient::class, $student]] as [$mailClass, $recipient]) {
            $mail = new $mailClass('en', $recipient->email, $teacher->username, 1, 'Chat', '2026-11-27 13:00:00', '13:00', '13:15', 15, 2500, 'Video-Talk', 1, $teacher->billing, 19);
            $this->assertStringContainsString('Chat', $mail->render(), $mailClass);
        }
    }
}
