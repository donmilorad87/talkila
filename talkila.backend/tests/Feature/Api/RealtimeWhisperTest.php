<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Entity\Events;
use App\Entity\ParticipantStates;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;
use App\Realtime\Hub;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesCallRoom;
use Tests\Fakes\FakeHub;
use Tests\TestCase;

/**
 * POST /realtime/whisper {channel, event, data}: a call signal that changes nothing on the server goes straight to the
 * hub as "client-<event>", without the queue. Only allow-listed events, only by who may send them.
 */
class RealtimeWhisperTest extends TestCase
{
    use MakesCallRoom;
    use RefreshDatabase;

    private FakeHub $hub;

    private User $teacher;

    private User $student;

    private User $stranger;

    private SocketRoom $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->hub = new FakeHub;
        $this->app->instance(Hub::class, $this->hub);
        config(['broadcasting.default' => 'hub']);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student');
        $this->stranger = $this->makeUser('stranger', 'Student');
        $this->room = $this->makeCallRoom($this->teacher, $this->student);
    }

    private function whisper(User $as, int|string $event, array $data = [], ?string $channel = null): TestResponse
    {
        Passport::actingAs($as);

        return $this->postJson('/api/realtime/whisper', ['channel' => $channel ?? 'private-room.'.$this->room->id, 'event' => $event, 'data' => $data]);
    }

    public function test_a_signal_reaches_the_room_topic_at_once_without_the_queue(): void
    {
        Queue::fake();

        $this->whisper($this->student, Events::RECONNECT_TO_ROOM, ['note' => 'back'])->assertOk();

        Queue::assertNothingPushed();
        $this->assertSame(['private-room.'.$this->room->id], $this->hub->topics());
        $message = $this->hub->published[0]['message'];
        $this->assertSame('client-'.Events::RECONNECT_TO_ROOM, $message['event']);
        $this->assertSame(['note' => 'back', 'from_user_id' => $this->student->id], $message['data'], 'the sender is stamped by the server');
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $message['id']);
    }

    public function test_the_sender_cannot_forge_who_sent_it(): void
    {
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM, ['from_user_id' => $this->teacher->id])->assertOk();

        $this->assertSame($this->student->id, $this->hub->published[0]['message']['data']['from_user_id']);
    }

    public function test_the_web_page_whispers_with_its_session(): void
    {
        $this->actingAs($this->student)->postJson('/realtime/whisper', ['channel' => 'private-room.'.$this->room->id,
            'event' => (string) Events::RECONNECT_TO_ROOM, 'data' => []])->assertOk();

        $this->assertCount(1, $this->hub->published);
    }

    public function test_only_the_teacher_may_send_mic_and_camera_orders_to_a_student_of_the_call(): void
    {
        foreach ([Events::SUPPLIER_SET_CLIENT_AUDIO_OFF, Events::SUPPLIER_SET_CLIENT_AUDIO_ON, Events::SUPPLIER_SET_CLIENT_TO_AUDIO_ON,
            Events::SUPPLIER_SET_CLIENT_VIDEO_OFF, Events::SUPPLIER_SET_CLIENT_VIDEO_ON] as $event) {
            $this->whisper($this->student, $event, ['user_id' => $this->student->id])->assertForbidden();
            $this->whisper($this->teacher, $event, ['user_id' => $this->stranger->id])->assertForbidden();
            $this->whisper($this->teacher, $event, [])->assertForbidden();
            $this->whisper($this->teacher, $event, ['user_id' => $this->student->id])->assertOk();
        }
        $this->assertCount(5, $this->hub->published);
    }

    public function test_extension_requests_come_from_the_student_and_answers_from_the_teacher(): void
    {
        foreach ([Events::EXTEND_CALL_REQUEST, Events::EXTEND_CALL_CANCELLED] as $event) {
            $this->whisper($this->teacher, $event)->assertForbidden();
            $this->whisper($this->student, $event)->assertOk();
        }
        foreach ([Events::EXTEND_CALL_ACCEPT, Events::EXTEND_CALL_REJECT] as $event) {
            $this->whisper($this->student, $event)->assertForbidden();
            $this->whisper($this->teacher, $event)->assertOk();
        }
    }

    public function test_state_changing_events_are_not_whispers(): void
    {
        foreach ([Events::KICK_PARTICIPANT, Events::EXTEND_CALL_SUCCESSFUL, Events::PICKUP, Events::HANGUP, Events::DECLINE, 'anything'] as $event) {
            $this->whisper($this->teacher, $event, ['user_id' => $this->student->id])->assertStatus(422);
        }
        $this->assertSame([], $this->hub->published);
    }

    public function test_someone_outside_the_room_or_kicked_cannot_whisper_to_it(): void
    {
        $this->whisper($this->stranger, Events::RECONNECT_TO_ROOM)->assertForbidden();
        SocketParticipant::query()->where('user_id', $this->student->id)->update(['is_active' => ParticipantStates::KICKED]);
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM)->assertForbidden();
        $this->assertSame([], $this->hub->published);
    }

    public function test_only_room_channels_take_whispers(): void
    {
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM, [], 'private-user.'.$this->student->id)->assertStatus(422);
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM, [], 'room.'.$this->room->id)->assertStatus(422);
    }

    public function test_the_data_is_limited_to_2_kb(): void
    {
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM, ['x' => str_repeat('a', 2100)])->assertStatus(422);
        $this->postJson('/api/realtime/whisper', ['channel' => 'private-room.'.$this->room->id, 'event' => Events::RECONNECT_TO_ROOM, 'data' => 'text'])
            ->assertStatus(422);
    }

    public function test_whispers_are_limited_to_20_in_10_seconds(): void
    {
        for ($sent = 0; $sent < 20; $sent++) {
            $this->whisper($this->student, Events::RECONNECT_TO_ROOM)->assertOk();
        }
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM)->assertStatus(429);
        $this->travel(11)->seconds();
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM)->assertOk();
    }

    public function test_a_guest_cannot_whisper_and_a_hub_that_is_down_answers_503(): void
    {
        $this->postJson('/api/realtime/whisper', ['channel' => 'private-room.'.$this->room->id, 'event' => Events::RECONNECT_TO_ROOM])->assertUnauthorized();
        $this->hub->down = true;
        $this->whisper($this->student, Events::RECONNECT_TO_ROOM)->assertStatus(503);
    }
}
