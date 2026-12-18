<?php

declare(strict_types=1);

namespace Tests\Feature\Architecture;

use App\Models\StaticProfession;
use Illuminate\Support\Arr;
use PHPUnit\Framework\TestCase;

/**
 * Every site language has every string: no missing key, no empty value (Laravel would show the key or English),
 * and the same :placeholders as English. Admin-only files (cruds, global, panel) stay English.
 */
class TranslationsCompleteTest extends TestCase
{
    private const LOCALES = ['en', 'sr', 'de', 'hr', 'pl'];

    private const PHP_FILES = ['auth', 'pagination', 'passwords', 'validation'];

    /** Where translation keys are used: PHP, Blade and the hand-written JS (getPoTranslate reads window.i18n = en.json). */
    private const SOURCE_DIRS = ['app', 'resources/views', 'resources/js', 'routes', 'public/frontend/src/assets/js', 'public/frontend/assets/js'];

    /** Built bundles and third-party scripts in those folders. */
    private const SKIPPED_SOURCES = '#/(chunks|lib)/|\\.min\\.js$|socketBundle\\.js$|jquery|moment#';

    /** A literal first argument of __(), trans(), trans_choice(), @lang(), Lang::get() or getPoTranslate(). */
    private const KEY_CALL = '/(?:\\b__|\\btrans|\\btrans_choice|@lang|Lang::get|getPoTranslate)\\(\\s*([\'"])((?:(?!\\1).)+)\\1\\s*[,)]/';

    public function test_every_app_json_key_is_translated_in_every_locale(): void
    {
        $files = array_map(fn (string $locale) => $this->json($this->lang("$locale.json")), array_combine(self::LOCALES, self::LOCALES));
        $keys = array_keys(array_merge(...array_values($files)));

        $this->assertNotEmpty($keys);
        foreach ($files as $locale => $strings) {
            $this->assertSame([], $this->untranslated($keys, $strings), "$locale.json");
        }
    }

    public function test_every_key_used_in_code_exists_in_en_json(): void
    {
        $english = $this->json($this->lang('en.json'));
        $used = $this->keysUsedInCode();
        $this->assertNotEmpty($used);

        $missing = array_values(array_filter($used, fn (string $key) => ! array_key_exists($key, $english) && ! $this->isPhpFileKey($key)));
        $this->assertSame([], $missing, 'keys used in code but missing from en.json (the page would show the raw key)');
    }

    public function test_translations_keep_the_english_placeholders(): void
    {
        $english = $this->json($this->lang('en.json'));
        $this->assertNotEmpty($english);

        foreach (array_diff(self::LOCALES, ['en']) as $locale) {
            $strings = $this->json($this->lang("$locale.json"));
            $wrong = array_keys(array_filter($english, fn (string $text, string $key) => isset($strings[$key])
                && $this->placeholders($text) !== $this->placeholders($strings[$key]), ARRAY_FILTER_USE_BOTH));
            $this->assertSame([], $wrong, "$locale.json placeholders differ from en.json");
        }
    }

    public function test_every_gdpr_package_string_is_translated_in_every_locale(): void
    {
        $package = dirname(__DIR__, 3).'/vendor/blazingsun/laravel-gdpr/lang';
        $keys = array_keys($this->json("$package/en.json"));
        $this->assertNotEmpty($keys);

        foreach (self::LOCALES as $locale) {
            // The app's copy (lang/vendor/gdpr) overrides the package's, as GdprServiceProvider loads it last.
            $strings = array_merge($this->json("$package/$locale.json"), $this->json($this->lang("vendor/gdpr/$locale.json")));
            $this->assertSame([], $this->untranslated($keys, $strings), "gdpr $locale.json");
        }
    }

    public function test_every_user_facing_php_file_is_translated_in_every_locale(): void
    {
        foreach (self::PHP_FILES as $file) {
            $keys = array_keys($this->flatPhp($this->lang("en/$file.php")));
            $this->assertNotEmpty($keys, "en/$file.php");

            foreach (self::LOCALES as $locale) {
                $strings = $this->flatPhp($this->lang("$locale/$file.php"));
                $this->assertSame([], $this->untranslated($keys, $strings), "$locale/$file.php");
            }
        }
    }

    public function test_every_locale_is_selectable_and_maps_to_database_content(): void
    {
        $menu = (require dirname(__DIR__, 3).'/config/menu_languages.php')['menuLanguages'];
        $this->assertIsArray($menu);

        foreach (self::LOCALES as $locale) {
            $this->assertNotEmpty($menu[$locale]['name'] ?? null, "menu_languages: $locale");
            $this->assertArrayHasKey($locale, StaticProfession::DATABASE_LANGUAGE);
        }
    }

    /** @return list<string> every literal translation key in the source folders, sorted and unique */
    private function keysUsedInCode(): array
    {
        $root = dirname(__DIR__, 3);
        $keys = [];
        foreach (self::SOURCE_DIRS as $dir) {
            $this->assertDirectoryExists("$root/$dir");
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$dir", \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $path = $file->getPathname();
                if (! preg_match('/\\.(php|js)$/', $path) || preg_match(self::SKIPPED_SOURCES, $path)) {
                    continue;
                }
                preg_match_all(self::KEY_CALL, (string) file_get_contents($path), $matches);
                array_push($keys, ...$matches[2]);
            }
        }
        // Interpolated keys ("{$x}", "$x") are dynamic; package keys (gdpr::) live in the package.
        $keys = array_filter(array_unique($keys), fn (string $key) => ! preg_match('/[$]|::/', $key));
        sort($keys);

        return $keys;
    }

    /** "validation.required" style keys resolve in resources/lang/en/<file>.php. */
    private function isPhpFileKey(string $key): bool
    {
        if (! preg_match('/^([a-z]+)\\.[\\w.-]+$/', $key, $match)) {
            return false;
        }
        $path = $this->lang("en/{$match[1]}.php");

        return is_file($path) && Arr::has(require $path, substr($key, strlen($match[1]) + 1));
    }

    /** @return list<string> keys that are missing or blank */
    private function untranslated(array $keys, array $strings): array
    {
        return array_values(array_filter($keys, fn ($key) => trim((string) ($strings[$key] ?? '')) === ''));
    }

    /** @return list<string> sorted :placeholders (a colon after a letter/digit/slash is ordinary text, e.g. 10:30, https:) */
    private function placeholders(string $text): array
    {
        preg_match_all('/(?<![\w\/:]):([a-z_]+)/i', $text, $matches);
        $names = array_unique(array_map('strtolower', $matches[1]));
        sort($names);

        return $names;
    }

    private function json(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($data, $path);

        return $data;
    }

    private function flatPhp(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }
        $strings = require $path;
        $this->assertIsArray($strings, $path);

        // Nested keys repeat (e.g. "numeric" under min and max), so compare by dotted path.
        // Empty groups (e.g. 'attributes' => []) have no strings to translate.
        return array_filter(Arr::dot($strings), fn ($value) => $value !== []);
    }

    private function lang(string $relative): string
    {
        return dirname(__DIR__, 3)."/resources/lang/$relative";
    }
}
