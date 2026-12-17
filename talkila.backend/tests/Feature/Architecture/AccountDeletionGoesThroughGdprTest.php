<?php

namespace Tests\Feature\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * User::deactivate() only anonymises the account row and a few tables. Every deletion must run the full GDPR erasure
 * (Gdpr::erase: Talkila's data sources in config/gdpr.php, then deactivate() as the account deleter), so the only
 * caller allowed is App\Gdpr\DeactivateAccount.
 */
class AccountDeletionGoesThroughGdprTest extends TestCase
{
    public function test_deactivate_is_called_only_by_the_gdpr_account_deleter(): void
    {
        $root = dirname(__DIR__, 3);
        $callers = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/app")) as $file) {
            if ($file->getExtension() === 'php' && preg_match('/->deactivate\(\)/', file_get_contents($file->getPathname())) === 1) {
                $callers[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }

        $this->assertSame(['app/Gdpr/DeactivateAccount.php'], $callers, 'Delete accounts with Gdpr::erase($user), not $user->deactivate().');
    }
}
