<?php
declare(strict_types=1);

namespace App\Services;

use App\Dto\AuthResponseDTO;
use App\Models\User;
use App\Repository\Contracts\UserRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class AuthService
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}
    
    public function login(array $userData): AuthResponseDTO {
        
        $user = $this->userRepository->findByEmail($userData['email']);
    
        if (!$user || !Hash::check($userData['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Неверные учетные данные.'],
            ]);
        }
    
        $token = $user->createToken($userData['device'])->plainTextToken;

        return new AuthResponseDTO(
            user: $user,
            token: $token
        );
    }

    public function register(array $userData): AuthResponseDTO {
        
        $user = $this->userRepository->create($userData);
        $token = $user->createToken($userData['device'])->plainTextToken;
        
        return new AuthResponseDTO($user, $token);
    }
}