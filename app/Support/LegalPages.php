<?php

namespace App\Support;

use App\Models\LegalPage;
use Illuminate\Support\Facades\Cache;

class LegalPages
{
    private const CACHE_KEY_PREFIX = 'legal-page:v2:';

    public function published(string $slug): ?LegalPage
    {
        $attributes = Cache::rememberForever(
            self::CACHE_KEY_PREFIX.$slug,
            fn (): ?array => LegalPage::query()
                ->where('slug', $slug)
                ->where('is_published', true)
                ->first()
                ?->getAttributes(),
        );

        return $attributes === null ? null : (new LegalPage)->newFromBuilder($attributes);
    }

    public function forget(string $slug): void
    {
        Cache::forget(self::CACHE_KEY_PREFIX.$slug);
        Cache::forget('legal-page:'.$slug);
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
