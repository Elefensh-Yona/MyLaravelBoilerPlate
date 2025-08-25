<?php

namespace App\DTOs;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CreateStaffDTO extends BaseDTO
{
    public function __construct(
        public readonly string $first_name,
        public readonly string $last_name,
        public readonly string $email,
        public readonly ?string $phone = null,
        public readonly ?string $position = null,
        public readonly ?string $department = null,
        public readonly string $status = 'Active',
        public readonly ?Carbon $hire_date = null,
        public readonly mixed $photo = null,
        public readonly ?int $user_id = null,
        public readonly ?float $hourly_rate = null,
    ) {}

    /**
     * Create DTO from HTTP request
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            first_name: $request->input('first_name'),
            last_name: $request->input('last_name'),
            email: $request->input('email'),
            phone: $request->input('phone'),
            position: $request->input('position'),
            department: $request->input('department'),
            status: $request->input('status', 'Active'),
            hire_date: $request->input('hire_date') 
                ? Carbon::parse($request->input('hire_date')) 
                : null,
            photo: $request->file('photo'),
            user_id: $request->input('user_id') ? (int) $request->input('user_id') : null,
            hourly_rate: $request->input('hourly_rate') 
                ? (float) $request->input('hourly_rate') 
                : null,
        );
    }

    /**
     * Create DTO from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            first_name: $data['first_name'],
            last_name: $data['last_name'],
            email: $data['email'],
            phone: $data['phone'] ?? null,
            position: $data['position'] ?? null,
            department: $data['department'] ?? null,
            status: $data['status'] ?? 'Active',
            hire_date: isset($data['hire_date']) 
                ? Carbon::parse($data['hire_date']) 
                : null,
            photo: $data['photo'] ?? null,
            user_id: isset($data['user_id']) ? (int) $data['user_id'] : null,
            hourly_rate: isset($data['hourly_rate']) 
                ? (float) $data['hourly_rate'] 
                : null,
        );
    }

    /**
     * Convert DTO to array for model creation
     */
    public function toArray(): array
    {
        return [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'position' => $this->position,
            'department' => $this->department,
            'status' => $this->status,
            'hire_date' => $this->hire_date?->format('Y-m-d'),
            'photo' => $this->photo,
            'user_id' => $this->user_id,
            'hourly_rate' => $this->hourly_rate,
        ];
    }

    /**
     * Get validation rules for this DTO
     */
    public function validationRules(): array
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:staff,email|max:255',
            'phone' => 'nullable|string|max:20',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'status' => 'required|in:Active,Inactive',
            'hire_date' => 'nullable|date|before_or_equal:today',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'user_id' => 'nullable|exists:users,id',
            'hourly_rate' => 'nullable|numeric|min:0|max:9999.99',
        ];
    }

    /**
     * Get the full name combination
     */
    public function getFullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Check if staff member is active
     */
    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    /**
     * Get formatted hire date
     */
    public function getFormattedHireDate(): ?string
    {
        return $this->hire_date?->format('M d, Y');
    }
}