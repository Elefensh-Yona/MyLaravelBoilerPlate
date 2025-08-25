<?php

namespace App\DTOs;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CreateUserDTO extends BaseDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
        public readonly ?string $password_confirmation = null,
        public readonly array $roles = [],
        public readonly array $permissions = [],
        public readonly bool $email_verified = false,
        public readonly ?Carbon $email_verified_at = null,
    ) {}

    /**
     * Create DTO from HTTP request
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            name: $request->input('name'),
            email: $request->input('email'),
            password: $request->input('password'),
            password_confirmation: $request->input('password_confirmation'),
            roles: $request->input('roles', []),
            permissions: $request->input('permissions', []),
            email_verified: $request->boolean('email_verified', false),
            email_verified_at: $request->boolean('email_verified') ? now() : null,
        );
    }

    /**
     * Create DTO from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            email: $data['email'],
            password: $data['password'],
            password_confirmation: $data['password_confirmation'] ?? null,
            roles: $data['roles'] ?? [],
            permissions: $data['permissions'] ?? [],
            email_verified: $data['email_verified'] ?? false,
            email_verified_at: isset($data['email_verified_at']) 
                ? Carbon::parse($data['email_verified_at']) 
                : null,
        );
    }

    /**
     * Convert DTO to array for model creation
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'password' => bcrypt($this->password),
            'email_verified_at' => $this->email_verified_at,
        ];
    }

    /**
     * Get validation rules
     */
    public function validationRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'sometimes|array',
            'roles.*' => 'string|exists:roles,name',
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
        ];
    }

    /**
     * Get roles for assignment
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    /**
     * Get permissions for assignment
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }
}