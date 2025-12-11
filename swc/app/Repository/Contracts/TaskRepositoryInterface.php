<?php
declare(strict_types=1);

namespace App\Repository\Contracts;

use App\Dto\TaskResponseDTO;
use Illuminate\Support\Collection;

interface TaskRepositoryInterface
{
    public function create(array $taskData): TaskResponseDTO;

    public function update(string $id, array $taskData): ?TaskResponseDTO;

    public function delete(string $id): bool;

    public function findAll($filters): Collection;

    public function findById(string $id): ?TaskResponseDTO;
}