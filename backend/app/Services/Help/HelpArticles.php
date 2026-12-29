<?php

declare(strict_types=1);

namespace App\Services\Help;

/**
 * The help centre's articles (resources/help/{locale}/NN-slug.md) as sections the assistant can search.
 * One "## " block is one section. A line "@screen route.name | Screen name" links it to its page.
 */
final class HelpArticles
{
    private const HEADING_WEIGHT = 3;

    /** Words that say nothing about the subject. Normalised as in words(). */
    private const STOP_WORDS = ['ازاي', 'ازي', 'كيف', 'اعمل', 'عايز', 'عاوز', 'اقدر', 'ممكن', 'من', 'في', 'علي', 'الي', 'عن', 'مع', 'او', 'ايه', 'فين', 'the', 'how', 'do', 'to', 'can', 'my', 'an', 'in', 'on', 'of', 'for', 'and', 'is', 'where'];

    /** @return list<array{article: string, heading: string, text: string, screen: array{route: string, label: string}|null}> */
    public function sections(string $locale): array
    {
        $sections = [];
        foreach (glob(resource_path('help/'.($locale === 'en' ? 'en' : 'ar').'/*.md')) ?: [] as $file) {
            $blocks = preg_split('/^## /m', str_replace("\r\n", "\n", (string) file_get_contents($file))) ?: [];
            $title = trim((string) preg_replace('/^# (.*?)(\n.*)?$/s', '$1', ltrim((string) array_shift($blocks))));
            foreach ($blocks as $block) {
                [$heading, $body] = [...explode("\n", $block, 2), ''];
                $screen = preg_match('/^@screen ([a-z_.-]+) \| (.+)$/m', $body, $m) === 1 ? ['route' => $m[1], 'label' => trim($m[2])] : null;
                $sections[] = [
                    'article' => $title,
                    'heading' => trim((string) preg_replace('/^\d+\.\s*/', '', $heading)),
                    'text' => trim((string) preg_replace('/^@screen .*\n?/m', '', $body)),
                    'screen' => $screen,
                ];
            }
        }

        return $sections;
    }

    /**
     * Best matches first; empty when no word of the question is in the help. Both languages are searched,
     * whatever the one asked for: section N is the same subject in both (CopilotHelpApiTest).
     *
     * @return list<array{article: string, heading: string, text: string, screen: array{route: string, label: string}|null}>
     */
    public function search(string $question, string $locale, int $limit = 3): array
    {
        $sections = $this->sections($locale);
        $other = $this->sections($locale === 'en' ? 'ar' : 'en');
        $asked = array_values(array_unique(array_diff($this->words($question), self::STOP_WORDS)));
        $heads = array_map(fn (array $s, ?array $o): array => $this->words($s['article'].' '.$s['heading'].' '.($o['article'] ?? '').' '.($o['heading'] ?? '')), $sections, $other);
        $bodies = array_map(fn (array $s, ?array $o): array => $this->words($s['text'].' '.($o['text'] ?? '')), $sections, $other);

        $scores = array_fill(0, count($sections), 0.0);
        foreach ($asked as $word) {
            $inHead = array_keys(array_filter($heads, fn (array $words): bool => $this->has($words, $word)));
            $inBody = array_keys(array_filter($bodies, fn (array $words): bool => $this->has($words, $word)));
            $found = count(array_unique([...$inHead, ...$inBody]));
            // A word that is everywhere ("screen") says little; a rare one ("transfer") says a lot.
            $rarity = $found > 0 ? log(1 + count($sections) / $found) : 0.0;
            foreach ($inHead as $i) {
                $scores[$i] += self::HEADING_WEIGHT * $rarity;
            }
            foreach ($inBody as $i) {
                $scores[$i] += $rarity;
            }
        }
        arsort($scores);
        $best = array_slice(array_filter($scores, static fn (float $score): bool => $score > 0), 0, $limit, true);

        return array_map(static fn (int $i): array => $sections[$i], array_keys($best));
    }

    /** @param list<string> $words */
    private function has(array $words, string $wanted): bool
    {
        foreach ($words as $word) {
            if ($word === $wanted || (mb_strlen($wanted) >= 3 && mb_strlen($word) >= 3 && (str_starts_with($word, $wanted) || str_starts_with($wanted, $word)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lower case, one spelling per Arabic letter, without the article "ال" and a joined "و/ب/ل".
     *
     * @return list<string>
     */
    private function words(string $text): array
    {
        $text = (string) preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', mb_strtolower($text));
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
        preg_match_all('/[\p{L}\p{N}]{2,}/u', $text, $m);

        return array_map(static fn (string $word): string => (string) preg_replace('/^(?:[وفبك]?ال|لل)(?=\p{L}{3})/u', '', $word), $m[0]);
    }
}
