<?php

namespace App\Services;

use App\Models\Locale;
use App\Models\Tag;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class ExportService
{
    private const CACHE_TTL = 3600; // 1 hour

    public function __construct(
        protected TranslationRepositoryInterface $repository
    ) {}

    public function exportByLocale(string $localeCode, ?string $tagName = null): array
    {
        $cacheKey = $this->getCacheKey($localeCode, $tagName);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($localeCode, $tagName) {
            $tagId = null;

            if ($tagName) {
                $tag = Tag::where('name', $tagName)->first();
                $tagId = $tag?->id;

                if (!$tag) {
                    return [];
                }
            }

            $translations = $this->repository->getByLocaleCode($localeCode, $tagId);

            return $translations->pluck('value', 'key')->toArray();
        });
    }

    public function getLastModified(string $localeCode): ?string
    {
        $locale = Locale::where('code', $localeCode)->first();

        if (!$locale) {
            return null;
        }

        $lastTranslation = $locale->translations()
            ->orderBy('updated_at', 'desc')
            ->first();

        return $lastTranslation?->updated_at?->toRfc7231String();
    }

    public function invalidateCache(string $localeCode): void
    {
        $pattern = "export:{$localeCode}:*";
        $keys = Cache::get($pattern);

        // Clear all cache keys for this locale
        Cache::forget("export:{$localeCode}:");
        Cache::forget("export:{$localeCode}:*");

        // Clear cache for all possible tag combinations
        $tags = Tag::all();
        foreach ($tags as $tag) {
            Cache::forget($this->getCacheKey($localeCode, $tag->name));
        }

        // Clear the base locale cache
        Cache::forget($this->getCacheKey($localeCode, null));
    }

    public function invalidateAllCache(): void
    {
        $locales = Locale::all();

        foreach ($locales as $locale) {
            $this->invalidateCache($locale->code);
        }
    }

    private function getCacheKey(string $localeCode, ?string $tagName): string
    {
        $key = "export:{$localeCode}:";

        if ($tagName) {
            $key .= $tagName;
        }

        return $key;
    }
}
