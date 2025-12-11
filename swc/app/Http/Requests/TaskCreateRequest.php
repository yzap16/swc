<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskCreateRequest extends FormRequest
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
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'string',
            ],
            'status' => [
                'in:planned,in_progress,done',
            ],
            'due_date' => [
                'nullable',
                'date',
            ],
            'user_id' => [
                'exists:users,id',
            ],
            'attachment' => [
                'nullable',
                'file',
                'max:5120',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Название задачи обязательно',
            'title.max' => 'Название задачи не должно превышать 255 символов',
            
            'description.string' => 'Описание должно быть строкой',
            
            'status.in' => 'Статус должен быть одним из: запланирована, в работе, выполнена',
            
            'due_date.date' => 'Дата выполнения должна быть в формате даты',
            
            'user_id.exists' => 'Выбранного пользователя не существует',
            
            'attachment.file' => 'Файл должен быть загружен корректно',
            'attachment.max' => 'Файл не должен превышать 5 МБ',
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
            'user_id' => 'пользователь',
            'attachment' => 'вложение',
        ];
    }
}
