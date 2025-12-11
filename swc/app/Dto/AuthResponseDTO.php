<?php
declare(strict_types=1);

namespace App\Dto;

use App\Models\User;

final class AuthResponseDTO
{
    public function __construct(
        public User $user,
        public string $token,
        public int $expiresIn = 3600
    ) {}

    public function toArray(): array
    {
        return [
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ],
            'token' => $this->token,
        ];
    }
}