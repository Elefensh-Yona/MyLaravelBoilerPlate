<?php

namespace App\DTOs;

use App\Models\Staff;
use Illuminate\Support\Carbon;

class StaffResponseDTO extends BaseDTO
{
    public function __construct(
        public readonly int $id,
        public readonly string $first_name,
        public readonly string $last_name,
        public readonly string $full_name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly ?string $position,
        public readonly ?string $department,
        public readonly ?string $role,
        public readonly string $status,
        public readonly ?float $hourly_rate,
        public readonly ?Carbon $hire_date,
        public readonly ?string $photo_url,
        public readonly ?array $user = null,
        public readonly Carbon $created_at,
        public readonly Carbon $updated_at,
    ) {}

    /**
     * Create DTO from Staff model
     */
    public static function fromModel(Staff $staff): self
    {
        return new self(
            id: $staff->id,
            first_name: $staff->first_name,
            last_name: $staff->last_name,
            full_name: $staff->full_name,
            email: $staff->email,
            phone: $staff->phone,
            position: $staff->position,
            department: $staff->department,
            role: $staff->role ?? null,
            status: $staff->status,
            hourly_rate: $staff->hourly_rate,
            hire_date: $staff->hire_date ? Carbon::parse($staff->hire_date) : null,
            photo_url: $staff->photo_url,
            user: $staff->user ? [
                'id' => $staff->user->id,
                'name' => $staff->user->name,
                'email' => $staff->user->email,
                'roles' => $staff->user->roles->pluck('name')->toArray(),
            ] : null,
            created_at: $staff->created_at,
            updated_at: $staff->updated_at,
        );
    }

    /**
     * Create DTO collection from Staff models
     */
    public static function collection($staff): array
    {
        return $staff->map(fn(Staff $s) => self::fromModel($s))->toArray();
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'position' => $this->position,
            'department' => $this->department,
            'role' => $this->role,
            'status' => $this->status,
            'hourly_rate' => $this->hourly_rate,
            'hire_date' => $this->hire_date?->format('Y-m-d'),
            'formatted_hire_date' => $this->hire_date?->format('M d, Y'),
            'photo_url' => $this->photo_url,
            'user' => $this->user,
            'is_active' => $this->status === 'Active',
            'years_of_service' => $this->getYearsOfService(),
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
            'full_name' => $this->full_name,
            'position' => $this->position,
            'department' => $this->department,
            'status' => $this->status,
            'photo_url' => $this->photo_url,
            'is_active' => $this->status === 'Active',
        ];
    }

    /**
     * Convert to array for dropdown/select options
     */
    public function toDropdownArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'label' => $this->full_name . ($this->position ? " - {$this->position}" : ''),
            'position' => $this->position,
            'department' => $this->department,
            'status' => $this->status,
            'is_active' => $this->status === 'Active',
        ];
    }

    /**
     * Check if staff member is active
     */
    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    /**
     * Check if staff has user account
     */
    public function hasUserAccount(): bool
    {
        return $this->user !== null;
    }

    /**
     * Get years of service
     */
    public function getYearsOfService(): ?int
    {
        if (!$this->hire_date) {
            return null;
        }

        return $this->hire_date->diffInYears(now());
    }

    /**
     * Get formatted hire date
     */
    public function getFormattedHireDate(): ?string
    {
        return $this->hire_date?->format('M d, Y');
    }

    /**
     * Get monthly rate (if hourly rate is available)
     */
    public function getMonthlyRate(int $hoursPerMonth = 160): ?float
    {
        if (!$this->hourly_rate) {
            return null;
        }

        return $this->hourly_rate * $hoursPerMonth;
    }

    /**
     * Get department badge color
     */
    public function getDepartmentColor(): string
    {
        return match($this->department) {
            'Medical' => 'blue',
            'Nursing' => 'green',
            'Administration' => 'purple',
            'IT' => 'orange',
            'Finance' => 'red',
            'HR' => 'pink',
            default => 'gray'
        };
    }

    /**
     * Get status badge color
     */
    public function getStatusColor(): string
    {
        return match($this->status) {
            'Active' => 'green',
            'Inactive' => 'red',
            default => 'gray'
        };
    }

    /**
     * Export format for CSV/Excel
     */
    public function toExportArray(): array
    {
        return [
            'ID' => $this->id,
            'First Name' => $this->first_name,
            'Last Name' => $this->last_name,
            'Email' => $this->email,
            'Phone' => $this->phone,
            'Position' => $this->position,
            'Department' => $this->department,
            'Status' => $this->status,
            'Hourly Rate' => $this->hourly_rate ? '$' . number_format($this->hourly_rate, 2) : null,
            'Hire Date' => $this->hire_date?->format('Y-m-d'),
            'Years of Service' => $this->getYearsOfService(),
            'Has User Account' => $this->hasUserAccount() ? 'Yes' : 'No',
            'Created At' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}