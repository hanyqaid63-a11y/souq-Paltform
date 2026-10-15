<?php

namespace App\Support;

use App\Models\LegalPage;
use Illuminate\Support\Facades\Cache;

class LegalPages
{
    public function published(string $slug): ?LegalPage
    {
        return Cache::rememberForever('legal-page:'.$slug, fn (): ?LegalPage => LegalPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first());
    }

    /**
     * @return array{terms: LegalPage, privacy: LegalPage}|null
     */
    public function publishedPair(): ?array
    {
        $terms = $this->published('terms');
        $privacy = $this->published('privacy');

        return $terms !== null && $privacy !== null
            ? ['terms' => $terms, 'privacy' => $privacy]
            : null;
    }
}
