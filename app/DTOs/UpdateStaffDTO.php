<?php

namespace App\DTOs;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class UpdateStaffDTO extends BaseDTO
{
    public function __construct(
        public readonly ?string $first_name = null,
        public readonly ?string $last_name = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?string $position = null,
        public readonly ?string $department = null,
        public readonly ?string $role = null,
        public readonly ?string $status = null,
        public readonly ?float $hourly_rate = null,
        public readonly ?Carbon $hire_date = null,
        public readonly mixed $photo = null,
        public readonly ?int $user_id = null,
        public readonly ?int $staff_id = null, // For validation rules
    ) {}

    /**
     * Create DTO from HTTP request
     */
    public static function fromRequest(Request $request, ?int $staffId = null): self
    {
        return new self(
            first_name: $request->input('first_name'),
            last_name: $request->input('last_name'),
            email: $request->input('email'),
            phone: $request->input('phone'),
            position: $request->input('position'),
            department: $request->input('department'),
            role: $request->input('role'),
            status: $request->input('status'),
            hourly_rate: $request->input('hourly_rate') 
                ? (float) $request->input('hourly_rate') 
                : null,
            hire_date: $request->input('hire_date') 
                ? Carbon::parse($request->input('hire_date')) 
                : null,
            photo: $request->file('photo'),
            user_id: $request->input('user_id') ? (int) $request->input('user_id') : null,
            staff_id: $staffId,
        );
    }

    /**
     * Create DTO from array data
     */
    public static function fromArray(array $data, ?int $staffId = null): self
    {
        return new self(
            first_name: $data['first_name'] ?? null,
            last_name: $data['last_name'] ?? null,
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            position: $data['position'] ?? null,
            department: $data['department'] ?? null,
            role: $data['role'] ?? null,
            status: $data['status'] ?? null,
            hourly_rate: isset($data['hourly_rate']) 
                ? (float) $data['hourly_rate'] 
                : null,
            hire_date: isset($data['hire_date']) 
                ? Carbon::parse($data['hire_date']) 
                : null,
            photo: $data['photo'] ?? null,
            user_id: isset($data['user_id']) ? (int) $data['user_id'] : null,
            staff_id: $staffId,
        );
    }

    /**
     * Convert DTO to array for model update
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->first_name !== null) {
            $data['first_name'] = $this->first_name;
        }

        if ($this->last_name !== null) {
            $data['last_name'] = $this->last_name;
        }

        if ($this->email !== null) {
            $data['email'] = $this->email;
        }

        if ($this->phone !== null) {
            $data['phone'] = $this->phone;
        }

        if ($this->position !== null) {
            $data['position'] = $this->position;
        }

        if ($this->department !== null) {
            $data['department'] = $this->department;
        }

        if ($this->role !== null) {
            $data['role'] = $this->role;
        }

        if ($this->status !== null) {
            $data['status'] = $this->status;
        }

        if ($this->hourly_rate !== null) {
            $data['hourly_rate'] = $this->hourly_rate;
        }

        if ($this->hire_date !== null) {
            $data['hire_date'] = $this->hire_date->format('Y-m-d');
        }

        if ($this->photo !== null) {
            $data['photo'] = $this->photo;
        }

        if ($this->user_id !== null) {
            $data['user_id'] = $this->user_id;
        }

        return array_filter($data, fn($value) => $value !== null);
    }

    /**
     * Get validation rules
     */
    public function validationRules(): array
    {
        $rules = [
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'position' => 'sometimes|nullable|string|max:255',
            'department' => 'sometimes|nullable|string|max:255',
            'role' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|in:Active,Inactive',
            'hourly_rate' => 'sometimes|nullable|numeric|min:0|max:9999.99',
            'hire_date' => 'sometimes|nullable|date|before_or_equal:today',
            'photo' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'user_id' => 'sometimes|nullable|exists:users,id',
        ];

        // Handle email uniqueness for update
        if ($this->staff_id) {
            $rules['email'] = ['sometimes', 'email', 'max:255', Rule::unique('staff', 'email')->ignore($this->staff_id)];
        } else {
            $rules['email'] = 'sometimes|email|unique:staff,email|max:255';
        }

        return $rules;
    }

    /**
     * Get the full name combination
     */
    public function getFullName(): ?string
    {
        if ($this->first_name && $this->last_name) {
            return trim($this->first_name . ' ' . $this->last_name);
        }
        return null;
    }

    /**
     * Check if staff member is active
     */
    public function isActive(): ?bool
    {
        return $this->status === 'Active' ? true : ($this->status === 'Inactive' ? false : null);
    }

    /**
     * Get formatted hire date
     */
    public function getFormattedHireDate(): ?string
    {
        return $this->hire_date?->format('M d, Y');
    }
}
