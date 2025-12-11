<?php
declare(strict_types=1);

namespace App\Services;

use App\Dto\TaskResponseDTO;
use App\Repository\Contracts\TaskRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Http\UploadedFile;

final class TaskService
{
    public function __construct(
        private TaskRepositoryInterface $taskRepository,
    ) {}

    public function create(array $taskData, UploadedFile $file = null): TaskResponseDTO {

        $taskDTO =  $this->taskRepository->create($taskData);
        
        if ($file) {
            $taskDTO = $this->taskRepository->updateAttachment((string)$taskDTO->task->id, $file, false);
        }

        $this->sendTaskCreatedNotification($taskDTO);

        return $taskDTO;
    }

    public function update(string $id, array $taskData, UploadedFile $file = null, int $userId): ?TaskResponseDTO {

        if ($userId !== null) {
            $this->checkOwnership($id, $userId);
        }
        
        $taskDTO = $this->taskRepository->update($id, $taskData);
        
        if ($file) {
            $taskDTO = $this->taskRepository->updateAttachment($id, $file, true);
        }
        
        return $taskDTO;
    }

    public function delete(string $id, int $userId): bool {
        
        if ($userId !== null) {
            $this->checkOwnership($id, $userId);
        }
        
        return $this->taskRepository->delete($id);
    }

    public function getAll(array $filters = []): Collection {

        return $this->taskRepository->findAll($filters);
    }
    
    public function getOne(string $id): ?TaskResponseDTO {

        return $this->taskRepository->findById($id);
    }

    public function prepareFilters(array $filtersData): array
    {
        $filters = [];

        if (!empty($filtersData['status'])) {
            $filters['status'] = $filtersData['status'];
        }

        if (!empty($filtersData['user_id'])) {
            $filters['user_id'] = $filtersData['user_id'];
        }

        if (!empty($filtersData['due_date'])) {
            $filters['due_date'] = $filtersData['due_date'];
        }

        return $filters;
    }

    private function checkOwnership(string $taskId, int $userId): void
    {
        $taskDTO = $this->taskRepository->findById($taskId);
        
        if (!$taskDTO || $taskDTO->task->user_id !== $userId) {
            throw new AuthorizationException('Вы не можете проводить операции с этой задачей');
        }
    }

    private function sendTaskCreatedNotification(TaskResponseDTO $taskDTO): void
    {
        try {
            $user = User::find($taskDTO->task->user_id);
            
            if ($user && $user->email) {
                
                $user->notify(new TaskCreatedNotification($taskDTO));
                
                \Log::info('Отправлено уведомление пользователю', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'task_id' => $taskDTO->task->id,
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Ошибка при отправке уведомления: ' . $e->getMessage(), [
                'task_id' => $taskDTO->task->id,
                'user_id' => $taskDTO->task->user_id,
            ]);
        }
    }
}