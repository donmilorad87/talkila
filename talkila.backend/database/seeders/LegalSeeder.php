<?php

namespace Database\Seeders;

use BlazingSun\Gdpr\Models\Policy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Version 1 of the privacy policy, terms and cookie policy as GDPR package policies (shown at /legal/{document}).
 * Privacy and terms come from the current "pages" rows (privacy-policy, terms-of-use, else agb) in the site language,
 * as plain text (the package prints policies as escaped text); the cookie policy from data/legal/cookies.txt.
 * Safe in production (php artisan db:seed --class=LegalSeeder --force): a document that already has a version is left
 * alone; later versions are published in Admin → GDPR → Policies.
 */
class LegalSeeder extends Seeder
{
    private const PAGES = ['privacy' => ['privacy-policy'], 'terms' => ['terms-of-use', 'agb']];

    public function run(): void
    {
        foreach (self::PAGES as $document => $slugs) {
            $page = $this->page($slugs);
            if ($page === null) {
                Log::warning("LegalSeeder: no page for the {$document} policy (slugs: ".implode(', ', $slugs).'); not published.');

                continue;
            }
            $this->publishOnce($document, $page->title, self::htmlToText($page->body));
        }
        $this->publishOnce('cookies', 'Cookie Policy', trim((string) file_get_contents(__DIR__.'/data/legal/cookies.txt')));
    }

    private function publishOnce(string $document, string $title, string $body): void
    {
        if (! Policy::where('document', $document)->exists()) {
            Policy::publish(['document' => $document, 'title' => $title, 'body' => $body, 'requires_reconsent' => false]);
        }
    }

    /** The page in the site's language (config app.locale), else the first one with that slug. */
    private function page(array $slugs): ?object
    {
        foreach ($slugs as $slug) {
            $page = DB::table('pages')->where('slug', $slug)->whereNull('deleted_at')
                ->orderByRaw('language = ? desc', [config('app.locale')])->orderBy('id')->first(['title', 'body']);
            if ($page !== null) {
                return $page;
            }
        }

        return null;
    }

    /** Editor HTML → readable text: paragraphs and headings become blank lines, lists "1." / "1.1." / "- ", scripts dropped. */
    public static function htmlToText(string $html): string
    {
        $text = preg_replace('#<(script|style)\b.*?</\1\s*>#is', '', $html);
        $text = preg_replace('/\s+/u', ' ', $text);
        $text = preg_replace('#<br\s*/?>#i', "\n", self::numberLists($text));
        $text = preg_replace('#</(p|h[1-6]|div|table|tr|blockquote|section)\s*>#i', "\n\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = implode("\n", array_map(fn (string $line) => trim($line, " \t"), explode("\n", $text)));

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /** <ol> items get "1.", nested "1.2."; <ul> items "- ". One pass over the list tags with a stack (no recursion). */
    private static function numberLists(string $html): string
    {
        $parts = preg_split('#<(/?)(ol|ul|li)\b[^>]*>#i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = $parts[0];
        $stack = []; // [tag, items so far]
        for ($i = 1; $i < count($parts); $i += 3) {
            [$closing, $tag, $after] = [$parts[$i] === '/', strtolower($parts[$i + 1]), $parts[$i + 2]];
            if ($tag !== 'li') {
                $closing ? array_pop($stack) : $stack[] = [$tag, 0];
                $out .= $closing && $stack === [] ? "\n\n" : ''; // a blank line after the outermost list only
            } elseif (! $closing && $stack !== []) {
                $stack[array_key_last($stack)][1]++;
                $out .= "\n".self::itemMarker($stack);
            }
            $out .= $after;
        }

        return $out;
    }

    private static function itemMarker(array $stack): string
    {
        if (end($stack)[0] === 'ul') {
            return '- ';
        }
        $numbers = array_column(array_filter($stack, fn (array $level) => $level[0] === 'ol'), 1);

        return implode('.', $numbers).'. ';
    }
}
