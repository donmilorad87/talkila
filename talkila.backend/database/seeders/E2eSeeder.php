<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Entity\CallTypes;
use App\Entity\TalkTypes;
use App\Models\Talk;
use App\Models\User;
use BlazingSun\Gdpr\GdprManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Accounts and a talk for the Playwright E2E tests (tests/e2e/global-setup.js runs it before every E2E run).
 * Idempotent; refuses to run outside local/testing, so the known password never exists on a server.
 */
class E2eSeeder extends Seeder
{
    public const PASSWORD = 'E2e-Passw0rd!';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('E2eSeeder creates accounts with a known password: local or testing only.');
        }

        $teacher = $this->user('e2e-teacher', 'Teacher', 2);
        $this->user('e2e-student', 'Student', 1, ['wallet_balance' => 1000]);
        $this->user('e2e-admin', 'Admin', 1);
        $this->talkOf($teacher);
        DB::table('user_verification_requests')->updateOrInsert(['user_id' => $teacher->id], // search lists verified teachers only
            ['name' => 'e2e-teacher', 'image' => 'e2e.jpg', 'status' => 1, 'request_date' => now(), 'approve_date' => now()]);
        DB::table('static_metrics')->insertOrIgnore(['user_id' => $teacher->id]); // created by the e-mail verification
        foreach (range(1, 7) as $weekday) { // available all day, every day: any future slot can be booked
            DB::table('availabilities')->updateOrInsert(['user_id' => $teacher->id, 'weekday' => $weekday],
                ['state' => 1, 'start_time' => '00:00:00', 'end_time' => '23:59:00', 'deleted_at' => null]);
        }

        if (! DB::table('oauth_clients')->where('grant_types', 'like', '%personal_access%')->where('revoked', false)->exists()) {
            Artisan::call('passport:client', ['--personal' => true, '--name' => 'E2E Personal Access Client',
                '--provider' => 'users', '--no-interaction' => true]); // a log-in issues an API token for the page scripts
        }
    }

    /** @param  int  $type  User::TYPE: 1 client, 2 supplier */
    private function user(string $name, string $role, int $type, array $attributes = []): User
    {
        $user = User::withTrashed()->firstOrNew(['email' => "{$name}@example.com"]);
        $user->forceFill($attributes + ['name' => ucwords(str_replace('-', ' ', $name)), 'username' => $name,
            'password' => bcrypt(self::PASSWORD), 'verified' => 1, 'approved' => 1, 'type' => $type, 'timezone' => 60,
            'last_language' => 'en', 'deleted_at' => null])->save();
        $user->roles()->sync([DB::table('roles')->where('title', $role)->value('id')]);
        if (app(GdprManager::class)->needsReconsent($user)) { // else every page opens the "terms have changed" dialog
            app(GdprManager::class)->recordAcceptance($user, request());
        }

        return $user;
    }

    private function talkOf(User $teacher): void
    {
        $subcategory = DB::table('talk_subcategories')->orderBy('id')->first();
        DB::table('talks')->updateOrInsert(['teacher_user_id' => $teacher->id, 'headline' => 'E2E Spanish chat'], [
            'description' => 'Practice Spanish with a native speaker.', 'price' => 15, 'duration' => 30,
            'state' => Talk::STATE['valid'], 'call_type' => CallTypes::ONE_TO_ONE, 'talk_type' => TalkTypes::VIDEO_CALL,
            'anonym_call' => 0, 'max_participiants' => 1, 'languages_id' => DB::table('languages')->orderBy('id')->value('id'),
            'finance_currencies_id' => DB::table('finance_currencies')->orderBy('id')->value('id'),
            'talk_categories_id' => $subcategory->talk_categories_id, 'talk_subcategories_id' => $subcategory->id,
        ]);
    }
}
