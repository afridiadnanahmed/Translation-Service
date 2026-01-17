<?php

namespace App\Services;

use App\Models\Translation;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TranslationService
{
    public function __construct(
        protected TranslationRepositoryInterface $repository
    ) {}

    public function getAllPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage);
    }

    public function find(int $id): ?Translation
    {
        return $this->repository->find($id);
    }

    public function create(array $data): Translation
    {
        return $this->repository->create($data);
    }

    public function update(int $id, array $data): Translation
    {
        return $this->repository->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->repository->delete($id);
    }

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->search($filters, $perPage);
    }

    public function getByLocale(int $localeId): Collection
    {
        return $this->repository->getByLocale($localeId);
    }
}
