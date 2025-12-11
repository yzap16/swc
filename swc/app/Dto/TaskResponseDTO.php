<?php
declare(strict_types=1);

namespace App\Dto;

use App\Models\Task;

final class TaskResponseDTO
{
    public function __construct(
        public Task $task
    ) {}

    public function toArray(): array
    {
        return [
            'task' => [
                'id' => $this->task->id,
                'title' => $this->task->title,
                'description' => $this->task->description,
                'status' => $this->task->status,
                'due_date' => $this->task->due_date,
                'attachment_path' => $this->task->attachment_path,
            ]
        ];
    }
}