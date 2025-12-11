<?php
declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Dto\TaskResponseDTO;
use App\Models\Task;
use App\Repository\Contracts\TaskRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

final class TaskRepository implements TaskRepositoryInterface
{
    public function __construct(
        private Task $model
    ) { }
    
    public function create(array $taskData): TaskResponseDTO {
        
        $task = new Task();
        $task->title = $taskData['title'];
        $task->description = $taskData['description'];
        $task->status = $taskData['status'];
        $task->due_date = $taskData['due_date'];
        $task->user_id = $taskData['user_id'];
        $task->save();
        
        return new TaskResponseDTO($task);
    }

    public function update(string $id, array $taskData): ?TaskResponseDTO {
        
        $task = Task::find($id);
    
        if (!$task) {
            return null;
        }
        
        $task->title = $taskData['title'] ?? $task->title;
        $task->description = $taskData['description'] ?? $task->description;
        $task->status = $taskData['status'] ?? $task->status;
        $task->due_date = $taskData['due_date'] ?? $task->due_date;
        $task->user_id = $taskData['user_id'] ?? $task->user_id;
        $task->attachment_path = $taskData['attachment_path'] ?? $task->attachment_path;
        
        $task->save();
        
        return new TaskResponseDTO($task);
    }

    public function delete(string $id): bool {

        $task = Task::find($id);

        if (!$task) {
            return false;
        }

        if ($task->attachment_path) {
            $this->deleteAttachment($task->attachment_path);
        }
        
        return $task->deleteOrFail();

    }

    public function findAll($filters): Collection {
        
        $query = $this->buildBaseQuery($filters);
        
        return $query->get();
    }
    
    public function findById(string $id): ?TaskResponseDTO {
        return new TaskResponseDTO(Task::findOrFail($id));
    }
    
    private function buildBaseQuery(array $filters = []): Builder {
        
        $query = $this->model->query();

        $this->applyFilters($query, $filters);
        
        return $query;
    }

    private function applyFilters(Builder $query, array $filters): void {

        if (isset($filters['status'])) {
            if (is_array($filters['status'])) {
                $query->whereIn('status', $filters['status']);
            } else {
                $query->where('status', $filters['status']);
            }
        }
        
        if (isset($filters['user_id'])) {
            if (is_array($filters['user_id'])) {
                $query->whereIn('user_id', $filters['user_id']);
            } else {
                $query->where('user_id', $filters['user_id']);
            }
        }
        
        if (isset($filters['due_date'])) {
            $query->whereDate('due_date', $filters['due_date']);
        }
    }

    public function updateAttachment(string $taskId, UploadedFile $file, bool $needDelete): ?TaskResponseDTO
    {
        $task = Task::find($taskId);
    
        if (!$task) {
            return null;
        }

        if ($needDelete) {
            $this->deleteAttachment($task->attachment_path);
        }
    
        $media = $task->addMedia($file)->toMediaCollection('attachments');
        $task->attachment_path = $media->getUrl();
        $task->save();
    
        return new TaskResponseDTO($task);
    }

    private function deleteAttachment(string $attachmentPath): void 
    {
        try {
            if (!Storage::disk('public')->delete($attachmentPath)) {
                \Log::warning('Failed to delete attachment file', [
                    'path' => $attachmentPath,
                    'exists' => Storage::disk('public')->exists($attachmentPath)
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Error deleting attachment file', [
                'path' => $attachmentPath,
                'error' => $e->getMessage()
            ]);
        }
    }
}