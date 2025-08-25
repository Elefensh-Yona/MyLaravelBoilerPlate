<?php

namespace App\Services\Validation\Rules;

use Illuminate\Validation\Rule;

class StaffRules
{
    /**
     * Get validation rules for creating a staff member
     */
    public static function createRules(): array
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
     * Get validation rules for updating a staff member
     */
    public static function updateRules($staffId = null): array
    {
        $rules = self::createRules();
        
        // Make email unique except for current staff member
        if ($staffId) {
            $rules['email'] = 'required|email|max:255|' . Rule::unique('staff', 'email')->ignore($staffId);
        }
        
        // Make some fields optional for updates
        $rules['status'] = 'sometimes|in:Active,Inactive';
        
        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already taken.',
            'status.required' => 'Status is required.',
            'status.in' => 'Status must be either Active or Inactive.',
            'hire_date.date' => 'Please provide a valid hire date.',
            'hire_date.before_or_equal' => 'Hire date cannot be in the future.',
            'photo.image' => 'Photo must be an image file.',
            'photo.mimes' => 'Photo must be a jpeg, png, jpg, or gif file.',
            'photo.max' => 'Photo size must not exceed 2MB.',
            'user_id.exists' => 'Selected user does not exist.',
            'hourly_rate.numeric' => 'Hourly rate must be a number.',
            'hourly_rate.min' => 'Hourly rate cannot be negative.',
            'hourly_rate.max' => 'Hourly rate cannot exceed 9999.99.',
        ];
    }

    /**
     * Get attribute names for better error messages
     */
    public static function attributes(): array
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'email' => 'email address',
            'phone' => 'phone number',
            'position' => 'position',
            'department' => 'department',
            'status' => 'status',
            'hire_date' => 'hire date',
            'photo' => 'photo',
            'user_id' => 'user account',
            'hourly_rate' => 'hourly rate',
        ];
    }

    /**
     * Get common business validation rules
     */
    public static function businessRules(): array
    {
        return [
            // Add any custom business logic rules here
            'phone' => ['nullable', 'regex:/^[\+]?[1-9][\d]{0,15}$/'],
            'department' => ['nullable', 'string', Rule::in(config('hr.departments', []))],
            'position' => ['nullable', 'string', Rule::in(config('hr.positions', []))],
        ];
    }
}