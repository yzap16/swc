<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $taskId = $this->route('task') ?? $this->route('id');

        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'required',
                'string',
            ],
            'status' => [
                'required',
                Rule::enum(TaskStatus::class),
            ],
            'due_date' => [
                'nullable',
                'date',
            ],
            'user_id' => [
                'required',
                'exists:users,id',
            ],
            'attachment' => [
                'nullable',
                'file',
                'max:10240',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => $this->description ?? null,
            'due_date' => $this->due_date ?? null,
            'attachment' => $this->attachment_path ?? null,
        ]);
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Название задачи обязательно',
            'title.max' => 'Название задачи не должно превышать 255 символов',
            
            'description.required' => 'Описание задачи обязательно',
            'description.string' => 'Описание должно быть строкой',
            
            'status.required' => 'Статус задачи обязателен',
            'status.enum' => 'Выбран некорректный статус задачи',
            
            'due_date.date' => 'Дата выполнения должна быть в формате даты',
            
            'user_id.required' => 'Исполнитель обязателен',
            'user_id.exists' => 'Выбранного пользователя не существует',
            
            'attachment.file' => 'Файл должен быть загружен корректно',
            'attachment.max' => 'Файл не должен превышать 10 МБ',
        ];
    }
    
    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'title' => 'название задачи',
            'description' => 'описание',
            'status' => 'статус',
            'due_date' => 'срок выполнения',
            'user_id' => 'исполнитель',
            'attachment' => 'вложение',
        ];
    }
}
