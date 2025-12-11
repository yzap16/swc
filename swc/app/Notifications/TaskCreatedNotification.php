<?php

namespace App\Notifications;

use App\Dto\TaskResponseDTO;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public TaskResponseDTO $task
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Новая задача: ' . $this->task->task->title)
            ->greeting('Здравствуйте!')
            ->line('Вам назначена новая задача.')
            ->line('**Название:** ' . $this->task->task->title)
            ->line('**Описание:** ' . ($this->task->task->description ?? 'Не указано'))
            ->line('**Срок выполнения:** ' . ($this->task->task->due_date ? $this->task->task->due_date->format('d.m.Y') : 'Не установлен'))
            ->line('**Статус:** ' . $this->task->task->status)
            ->action('Посмотреть задачу вы можете здесь: ', url('/tasks/' . $this->task->task->id));
    }
}