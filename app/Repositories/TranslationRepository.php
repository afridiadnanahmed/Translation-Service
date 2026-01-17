<?php

namespace App\Repositories;

use App\Models\Locale;
use App\Models\Translation;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TranslationRepository implements TranslationRepositoryInterface
{
    public function all(): Collection
    {
        return Translation::with(['locale', 'tags'])->get();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Translation::with(['locale', 'tags'])
            ->orderBy('updated_at', 'desc')
            ->paginate($perPage);
    }

    public function find(int $id): ?Translation
    {
        return Translation::with(['locale', 'tags'])->find($id);
    }

    public function create(array $data): Translation
    {
        $translation = Translation::create([
            'key' => $data['key'],
            'locale_id' => $data['locale_id'],
            'value' => $data['value'],
        ]);

        if (!empty($data['tags'])) {
            $translation->tags()->sync($data['tags']);
        }

        return $translation->load(['locale', 'tags']);
    }

    public function update(int $id, array $data): Translation
    {
        $translation = Translation::findOrFail($id);

        $translation->update([
            'key' => $data['key'] ?? $translation->key,
            'locale_id' => $data['locale_id'] ?? $translation->locale_id,
            'value' => $data['value'] ?? $translation->value,
        ]);

        if (isset($data['tags'])) {
            $translation->tags()->sync($data['tags']);
        }

        return $translation->fresh(['locale', 'tags']);
    }

    public function delete(int $id): bool
    {
        $translation = Translation::findOrFail($id);
        return $translation->delete();
    }

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Translation::with(['locale', 'tags']);

        if (!empty($filters['key'])) {
            $query->where('key', 'like', '%' . $filters['key'] . '%');
        }

        if (!empty($filters['value'])) {
            $query->where('value', 'like', '%' . $filters['value'] . '%');
        }

        if (!empty($filters['locale_id'])) {
            $query->where('locale_id', $filters['locale_id']);
        }

        if (!empty($filters['locale_code'])) {
            $query->whereHas('locale', function ($q) use ($filters) {
                $q->where('code', $filters['locale_code']);
            });
        }

        if (!empty($filters['tag_id'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->where('tags.id', $filters['tag_id']);
            });
        }

        if (!empty($filters['tag'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->where('tags.name', $filters['tag']);
            });
        }

        return $query->orderBy('updated_at', 'desc')->paginate($perPage);
    }

    public function getByLocale(int $localeId): Collection
    {
        return Translation::with('tags')
            ->where('locale_id', $localeId)
            ->get();
    }

    public function getByLocaleCode(string $localeCode, ?int $tagId = null): Collection
    {
        $locale = Locale::where('code', $localeCode)->first();

        if (!$locale) {
            return collect();
        }

        $query = Translation::select(['key', 'value'])
            ->where('locale_id', $locale->id);

        if ($tagId) {
            $query->whereHas('tags', function ($q) use ($tagId) {
                $q->where('tags.id', $tagId);
            });
        }

        return $query->get();
    }

    public function syncTags(Translation $translation, array $tagIds): void
    {
        $translation->tags()->sync($tagIds);
    }
}
