<?php

namespace App\DTOs;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class UpdateUserDTO extends BaseDTO
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $email = null,
        public readonly ?string $password = null,
        public readonly ?string $password_confirmation = null,
        public readonly ?array $roles = null,
        public readonly ?array $permissions = null,
        public readonly ?bool $email_verified = null,
        public readonly ?Carbon $email_verified_at = null,
        public readonly ?int $user_id = null, // For validation rules
    ) {}

    /**
     * Create DTO from HTTP request
     */
    public static function fromRequest(Request $request, ?int $userId = null): self
    {
        return new self(
            name: $request->input('name'),
            email: $request->input('email'),
            password: $request->input('password'),
            password_confirmation: $request->input('password_confirmation'),
            roles: $request->has('roles') ? $request->input('roles', []) : null,
            permissions: $request->has('permissions') ? $request->input('permissions', []) : null,
            email_verified: $request->has('email_verified') ? $request->boolean('email_verified') : null,
            email_verified_at: $request->has('email_verified') && $request->boolean('email_verified') ? now() : null,
            user_id: $userId,
        );
    }

    /**
     * Create DTO from array data
     */
    public static function fromArray(array $data, ?int $userId = null): self
    {
        return new self(
            name: $data['name'] ?? null,
            email: $data['email'] ?? null,
            password: $data['password'] ?? null,
            password_confirmation: $data['password_confirmation'] ?? null,
            roles: isset($data['roles']) ? $data['roles'] : null,
            permissions: isset($data['permissions']) ? $data['permissions'] : null,
            email_verified: isset($data['email_verified']) ? $data['email_verified'] : null,
            email_verified_at: isset($data['email_verified_at']) 
                ? Carbon::parse($data['email_verified_at']) 
                : null,
            user_id: $userId,
        );
    }

    /**
     * Convert DTO to array for model update
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->name !== null) {
            $data['name'] = $this->name;
        }

        if ($this->email !== null) {
            $data['email'] = $this->email;
        }

        if ($this->password !== null) {
            $data['password'] = bcrypt($this->password);
        }

        if ($this->email_verified_at !== null) {
            $data['email_verified_at'] = $this->email_verified_at;
        }

        return array_filter($data, fn($value) => $value !== null);
    }

    /**
     * Get validation rules
     */
    public function validationRules(): array
    {
        $rules = [
            'name' => 'sometimes|string|max:255',
            'password' => 'sometimes|string|min:8|confirmed',
            'roles' => 'sometimes|array',
            'roles.*' => 'string|exists:roles,name',
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
            'email_verified' => 'sometimes|boolean',
        ];

        // Handle email uniqueness for update
        if ($this->user_id) {
            $rules['email'] = ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user_id)];
        } else {
            $rules['email'] = 'sometimes|email|unique:users,email|max:255';
        }

        return $rules;
    }

    /**
     * Get roles for assignment (only if provided)
     */
    public function getRoles(): ?array
    {
        return $this->roles;
    }

    /**
     * Get permissions for assignment (only if provided)
     */
    public function getPermissions(): ?array
    {
        return $this->permissions;
    }

    /**
     * Check if roles should be updated
     */
    public function shouldUpdateRoles(): bool
    {
        return $this->roles !== null;
    }

    /**
     * Check if permissions should be updated
     */
    public function shouldUpdatePermissions(): bool
    {
        return $this->permissions !== null;
    }
}