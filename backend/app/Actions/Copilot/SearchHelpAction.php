<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use App\Services\Help\HelpArticles;

/** "How do I…?": the parts of the help centre that answer it. The same text every user can already read. */
final class SearchHelpAction
{
    public function __construct(private readonly HelpArticles $articles) {}

    /** @return array{sections: list<array<string, mixed>>, all_topics: list<string>} */
    public function execute(string $question, string $locale): array
    {
        return [
            'sections' => $this->articles->search($question, $locale),
            'all_topics' => array_column($this->articles->sections($locale), 'heading'),
        ];
    }
}
