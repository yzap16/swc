<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Requests\AuthRegisterRequest;
use App\Services\AuthService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PDOException;
use Throwable;

final class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    )
    { }
    
    public function register(AuthRegisterRequest $request): JsonResponse
    {
        try {
            $authResponseDTO = $this->authService->register($request->validated());
            return response()->json($authResponseDTO->toArray(), 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);
            
        } catch (QueryException | PDOException $e) {
            Log::error('Ошибка базы данных при регистрации' . $e->getMessage(), [
                'email' => $request->input('email'),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка базы данных. Пожалуйста, попробуйте позже.'
            ], 500);
            
        } catch (Throwable $e) {
            Log::error('Непредвиденная ошибка при регистрации ' . $e->getMessage(), [
                'email' => $request->input('email'),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Кажется что-то пошло не так... Пожалуйста, попробуйте позже.'
            ], 500);
        }
        
        
    }
    
    public function login(AuthLoginRequest $request): JsonResponse
    {
        try {
            $authResponseDTO = $this->authService->login($request->validated());
            return response()->json($authResponseDTO->toArray(), 200);
            
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Ошибка аутентификации',
                'errors' => $e->errors()
            ], 401);
            
        } catch (QueryException | PDOException $e) {
            Log::error('Database error during login: ' . $e->getMessage(), [
                'email' => $request->input('email'),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Ошибка при логине. Пожалуйста, попробуйте позже.'
            ], 500);
            
        } catch (Throwable $e) {
            Log::error('Unexpected error during login: ' . $e->getMessage(), [
                'email' => $request->input('email'),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Кажется что-то пошло не так... Пожалуйста, попробуйте позже.'
            ], 500);
        }
    }
    
    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();
            
            return response()->json(['message' => 'Вы вышли из системы']);
            
        } catch (Throwable $e) {
            Log::error('Error during logout: ' . $e->getMessage(), [
                'user_id' => $request->user()?->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Произошла ошибка при выходе из системы'
            ], 500);
        }
    }
}
