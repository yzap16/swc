<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskCreateRequest;
use App\Http\Requests\TaskUpdateRequest;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PDOException;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Throwable;

class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService,
    ) { }
    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $this->taskService->prepareFilters(
                $request->only(['status', 'user_id', 'due_date'])
            );
            
            $tasks = $this->taskService->getAll($filters);

            return response()->json(TaskResource::collection($tasks), 200);
            
        } catch (QueryException | PDOException $e) {
            Log::error('Database error fetching tasks: ' . $e->getMessage(), [
                'filters' => $request->only(['status', 'user_id', 'due_date']),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при получении задач',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
            
        } catch (Throwable $e) {
            Log::error('Unexpected error in TaskController::index: ' . $e->getMessage(), [
                'user_id' => $request->user()?->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Кажется что-то пошло не так...'
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TaskCreateRequest $request): JsonResponse
    {
        try {
            $validatedData = $request->validated();
    
            $file = $request->hasFile('attachment') 
                ? $request->file('attachment') 
                : null;

            $task = $this->taskService->create($validatedData, $file);
            
            return response()->json([
                'message' => 'Задача создана',
                'task' => $task
            ], 201);
            
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);
            
        } catch (FileException $e) {
            Log::error('File upload error in TaskController::store: ' . $e->getMessage(), [
                'original_name' => $request->file('attachment')?->getClientOriginalName(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при загрузке файла',
                'error' => 'Не удалось загрузить файл'
            ], 422);
            
        } catch (QueryException | PDOException $e) {
            Log::error('Database error creating task: ' . $e->getMessage(), [
                'user_id' => $validatedData['user_id'] ?? 'unknown',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при создании задачи'
            ], 500);
            
        } catch (Throwable $e) {
            Log::error('Unexpected error in TaskController::store: ' . $e->getMessage(), [
                'user_id' => $validatedData['user_id'] ?? 'unknown',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Кажется что-то пошло не так...'
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        try {
            $taskResponseDTO = $this->taskService->getOne($id);
            
            return response()->json($taskResponseDTO->toArray(), 200);
            
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Задача не найдена',
                'id' => $id
            ], 404);
            
        } catch (QueryException | PDOException $e) {
            Log::error('Database error fetching task: ' . $e->getMessage(), [
                'task_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при получении задачи'
            ], 500);
            
        } catch (Throwable $e) {
            Log::error('Unexpected error in TaskController::show: ' . $e->getMessage(), [
                'task_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Кажется что-то пошло не так...'
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TaskUpdateRequest $request, string $id): JsonResponse
    {
        try {
            $userId = $request->user()->id;
            
            $file = $request->hasFile('attachment') 
                ? $request->file('attachment') 
                : null;
            
            $updatedTask = $this->taskService->update($id, $request->validated(), $file, $userId);
        
            return response()->json([
                'message' => 'Задача успешно обновлена',
                'task' => $updatedTask
            ], 200);
            
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Задача не найдена',
                'id' => $id
            ], 404);
            
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);
            
        } catch (FileException $e) {
            Log::error('File upload error in TaskController::update: ' . $e->getMessage(), [
                'task_id' => $id,
                'original_name' => $request->file('attachment')?->getClientOriginalName(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при загрузке файла'
            ], 422);
            
        } catch (QueryException | PDOException $e) {
            Log::error('Database error updating task: ' . $e->getMessage(), [
                'task_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при обновлении задачи'
            ], 500);
            
        } catch (Throwable $e) {
            Log::error('Unexpected error in TaskController::update: ' . $e->getMessage(), [
                'task_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Кажется что-то пошло не так...'
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $userId = Auth::id();;
            
            $deleted = $this->taskService->delete($id, $userId);
            
            return response()->json([
                'message' => 'Задача удалена успешно',
                'id' => $id
            ], 200);
            
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Задача не найдена',
                'id' => $id
            ], 404);
            
        } catch (QueryException | PDOException $e) {
            Log::error('Database error deleting task: ' . $e->getMessage(), [
                'task_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при удалении задачи'
            ], 500);
            
        } catch (Throwable $e) {
            Log::error('Unexpected error in TaskController::destroy: ' . $e->getMessage(), [
                'task_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Кажется что-то пошло не так...'
            ], 500);
        }
    }
}