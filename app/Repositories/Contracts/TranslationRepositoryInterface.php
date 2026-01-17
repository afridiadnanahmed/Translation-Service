<?php

namespace App\Repositories\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TranslationRepositoryInterface
{
    public function all(): Collection;

    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function find(int $id): ?Translation;

    public function create(array $data): Translation;

    public function update(int $id, array $data): Translation;

    public function delete(int $id): bool;

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function getByLocale(int $localeId): Collection;

    public function getByLocaleCode(string $localeCode, ?int $tagId = null): Collection;

    public function syncTags(Translation $translation, array $tagIds): void;
}
