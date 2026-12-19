<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Entity\Events;
use App\Events\ExtensionAccepted;
use App\Events\ExtensionCancelled;
use App\Events\ExtensionRejected;
use App\Events\ExtensionRequest;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesCallRoom;
use Tests\TestCase;

/** POST /api/socket-event: a call extension is asked for (and cancelled) by the student, answered by the call's teacher. */
class CallExtensionSenderTest extends TestCase
{
    use MakesCallRoom;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Event::fake([ExtensionAccepted::class, ExtensionRejected::class, ExtensionRequest::class, ExtensionCancelled::class]);
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student');
        $this->makeCallRoom($this->teacher, $this->student);
    }

    private function send(User $as, int $event): TestResponse
    {
        Passport::actingAs($as);

        return $this->postJson('/api/socket-event', ['event' => $event, 'client_id' => $this->student->id, 'minutes_increased' => 10]);
    }

    public function test_a_student_cannot_answer_an_extension(): void
    {
        $this->send($this->student, Events::EXTEND_CALL_ACCEPT)->assertForbidden();
        $this->send($this->student, Events::EXTEND_CALL_REJECT)->assertForbidden();

        Event::assertNotDispatched(ExtensionAccepted::class);
        Event::assertNotDispatched(ExtensionRejected::class);
    }

    public function test_the_teacher_cannot_ask_for_or_cancel_an_extension(): void
    {
        $this->send($this->teacher, Events::EXTEND_CALL_REQUEST)->assertForbidden();
        $this->send($this->teacher, Events::EXTEND_CALL_CANCELLED)->assertForbidden();

        Event::assertNotDispatched(ExtensionRequest::class);
        Event::assertNotDispatched(ExtensionCancelled::class);
    }

    public function test_the_student_asks_and_the_teacher_answers(): void
    {
        $this->send($this->student, Events::EXTEND_CALL_REQUEST)->assertOk();
        $this->send($this->teacher, Events::EXTEND_CALL_ACCEPT)->assertOk();
        $this->send($this->teacher, Events::EXTEND_CALL_REJECT)->assertOk();
        $this->send($this->student, Events::EXTEND_CALL_CANCELLED)->assertOk();

        Event::assertDispatched(ExtensionRequest::class);
        Event::assertDispatched(ExtensionAccepted::class, fn (ExtensionAccepted $e) => (string) $e->identity === (string) $this->student->id);
        Event::assertDispatched(ExtensionRejected::class);
        Event::assertDispatched(ExtensionCancelled::class);
    }
}
