<?php

namespace App\DTOs;

use App\Models\User;
use Illuminate\Support\Carbon;

class UserResponseDTO extends BaseDTO
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?Carbon $email_verified_at,
        public readonly array $roles,
        public readonly array $permissions,
        public readonly ?array $staff = null,
        public readonly Carbon $created_at,
        public readonly Carbon $updated_at,
    ) {}

    /**
     * Create DTO from User model
     */
    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            email_verified_at: $user->email_verified_at,
            roles: $user->roles->pluck('name')->toArray(),
            permissions: $user->getAllPermissions()->pluck('name')->toArray(),
            staff: $user->staff ? [
                'id' => $user->staff->id,
                'full_name' => $user->staff->full_name,
                'position' => $user->staff->position,
                'department' => $user->staff->department,
                'status' => $user->staff->status,
            ] : null,
            created_at: $user->created_at,
            updated_at: $user->updated_at,
        );
    }

    /**
     * Create DTO collection from User models
     */
    public static function collection($users): array
    {
        return $users->map(fn(User $user) => self::fromModel($user))->toArray();
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'email_verified' => $this->email_verified_at !== null,
            'roles' => $this->roles,
            'permissions' => $this->permissions,
            'staff' => $this->staff,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }

    /**
     * Convert to array for public API (hide sensitive data)
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'staff' => $this->staff,
            'created_at' => $this->created_at->toISOString(),
        ];
    }

    /**
     * Check if user has role
     */
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles);
    }

    /**
     * Check if user has permission
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions);
    }

    /**
     * Check if user has any of the given roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return !empty(array_intersect($this->roles, $roles));
    }

    /**
     * Check if user is verified
     */
    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Check if user has staff profile
     */
    public function hasStaffProfile(): bool
    {
        return $this->staff !== null;
    }
}