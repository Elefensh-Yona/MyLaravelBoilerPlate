<?php

namespace App\Services\Validation\Rules;

use Illuminate\Validation\Rule;

class UserRules
{
    /**
     * Get validation rules for creating a user
     */
    public static function createRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string|min:8',
            'roles' => 'sometimes|array',
            'roles.*' => 'string|exists:roles,name',
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
            'email_verified' => 'sometimes|boolean',
        ];
    }

    /**
     * Get validation rules for updating a user
     */
    public static function updateRules($userId = null): array
    {
        $rules = [
            'name' => 'sometimes|string|max:255',
            'password' => 'sometimes|string|min:8|confirmed',
            'password_confirmation' => 'required_with:password|string|min:8',
            'roles' => 'sometimes|array',
            'roles.*' => 'string|exists:roles,name',
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
            'email_verified' => 'sometimes|boolean',
        ];

        // Handle email uniqueness for update
        if ($userId) {
            $rules['email'] = ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)];
        } else {
            $rules['email'] = 'sometimes|email|unique:users,email|max:255';
        }

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'name.string' => 'Name must be a valid string.',
            'name.max' => 'Name must not exceed 255 characters.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already taken.',
            'email.max' => 'Email must not exceed 255 characters.',
            'password.required' => 'Password is required.',
            'password.string' => 'Password must be a valid string.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
            'password_confirmation.required' => 'Password confirmation is required.',
            'password_confirmation.required_with' => 'Password confirmation is required when setting password.',
            'roles.array' => 'Roles must be an array.',
            'roles.*.string' => 'Each role must be a valid string.',
            'roles.*.exists' => 'Selected role does not exist.',
            'permissions.array' => 'Permissions must be an array.',
            'permissions.*.string' => 'Each permission must be a valid string.',
            'permissions.*.exists' => 'Selected permission does not exist.',
            'email_verified.boolean' => 'Email verified must be true or false.',
        ];
    }

    /**
     * Get attribute names for better error messages
     */
    public static function attributes(): array
    {
        return [
            'name' => 'full name',
            'email' => 'email address',
            'password' => 'password',
            'password_confirmation' => 'password confirmation',
            'roles' => 'roles',
            'permissions' => 'permissions',
            'email_verified' => 'email verification status',
        ];
    }

    /**
     * Get business validation rules
     */
    public static function businessRules(): array
    {
        return [
            // Password complexity rules
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/',
                'confirmed'
            ],
            
            // Email format validation
            'email' => [
                'required',
                'email:rfc,dns',
                'max:255'
            ],
            
            // Role validation
            'roles' => [
                'sometimes',
                'array',
                'max:5' // Limit to 5 roles maximum
            ],
        ];
    }

    /**
     * Get rules for bulk operations
     */
    public static function bulkUpdateRules(): array
    {
        return [
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|exists:users,id',
            'data' => 'required|array',
            'data.roles' => 'sometimes|array',
            'data.roles.*' => 'string|exists:roles,name',
            'data.status' => 'sometimes|in:active,inactive',
            'data.email_verified' => 'sometimes|boolean',
        ];
    }

    /**
     * Get rules for password reset
     */
    public static function passwordResetRules(): array
    {
        return [
            'email' => 'required|email|exists:users,email',
        ];
    }

    /**
     * Get rules for password update
     */
    public static function passwordUpdateRules(): array
    {
        return [
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed|different:current_password',
            'password_confirmation' => 'required|string|min:8',
        ];
    }

    /**
     * Get rules for profile update
     */
    public static function profileUpdateRules($userId = null): array
    {
        $rules = [
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20|regex:/^[\+]?[1-9][\d]{0,15}$/',
            'avatar' => 'sometimes|nullable|image|mimes:jpeg,png,jpg|max:2048',
            'timezone' => 'sometimes|string|in:' . implode(',', timezone_identifiers_list()),
            'language' => 'sometimes|string|in:en,es,fr,de,it',
        ];

        // Handle email uniqueness for profile update
        if ($userId) {
            $rules['email'] = ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)];
        } else {
            $rules['email'] = 'sometimes|email|unique:users,email|max:255';
        }

        return $rules;
    }
}