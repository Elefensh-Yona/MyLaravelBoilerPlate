<?php

namespace App\Services\Validation\Rules;

abstract class BaseValidationRules
{
    /**
     * Common validation rules
     */
    public static function commonRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20|regex:/^[\+]?[1-9][\d]{0,15}$/',
            'status' => 'required|in:Active,Inactive',
            'description' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
            'date' => 'nullable|date',
            'datetime' => 'nullable|date_format:Y-m-d H:i:s',
            'amount' => 'nullable|numeric|min:0|max:999999.99',
            'percentage' => 'nullable|numeric|min:0|max:100',
            'url' => 'nullable|url|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'file' => 'nullable|file|max:10240', // 10MB
        ];
    }

    /**
     * Phone number validation rule
     */
    public static function phoneRule(): array
    {
        return ['nullable', 'string', 'max:20', 'regex:/^[\+]?[1-9][\d]{0,15}$/'];
    }

    /**
     * Email validation rule
     */
    public static function emailRule(bool $required = true): array
    {
        $rules = ['email', 'max:255'];
        
        if ($required) {
            array_unshift($rules, 'required');
        } else {
            array_unshift($rules, 'nullable');
        }
        
        return $rules;
    }

    /**
     * Unique email validation rule
     */
    public static function uniqueEmailRule(string $table, ?int $ignoreId = null): array
    {
        $rules = ['required', 'email', 'max:255'];
        
        if ($ignoreId) {
            $rules[] = "unique:{$table},email,{$ignoreId}";
        } else {
            $rules[] = "unique:{$table},email";
        }
        
        return $rules;
    }

    /**
     * Password validation rule
     */
    public static function passwordRule(bool $required = true): array
    {
        $rules = [
            'string',
            'min:8',
            'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', // At least one lowercase, uppercase, and number
            'confirmed'
        ];
        
        if ($required) {
            array_unshift($rules, 'required');
        } else {
            array_unshift($rules, 'nullable');
        }
        
        return $rules;
    }

    /**
     * Status validation rule
     */
    public static function statusRule(array $allowedStatuses = ['Active', 'Inactive']): array
    {
        return ['required', 'in:' . implode(',', $allowedStatuses)];
    }

    /**
     * File upload validation rule
     */
    public static function fileRule(array $mimes = [], int $maxSizeKb = 2048): array
    {
        $rules = ['nullable', 'file'];
        
        if (!empty($mimes)) {
            $rules[] = 'mimes:' . implode(',', $mimes);
        }
        
        if ($maxSizeKb > 0) {
            $rules[] = "max:{$maxSizeKb}";
        }
        
        return $rules;
    }

    /**
     * Image upload validation rule
     */
    public static function imageRule(int $maxSizeKb = 2048): array
    {
        return [
            'nullable',
            'image',
            'mimes:jpeg,png,jpg,gif',
            "max:{$maxSizeKb}"
        ];
    }

    /**
     * Currency amount validation rule
     */
    public static function currencyRule(float $min = 0, float $max = 999999.99): array
    {
        return [
            'nullable',
            'numeric',
            "min:{$min}",
            "max:{$max}",
            'regex:/^\d+(\.\d{1,2})?$/' // Allow up to 2 decimal places
        ];
    }

    /**
     * Date validation rule
     */
    public static function dateRule(bool $required = false, ?string $after = null, ?string $before = null): array
    {
        $rules = $required ? ['required', 'date'] : ['nullable', 'date'];
        
        if ($after) {
            $rules[] = "after:{$after}";
        }
        
        if ($before) {
            $rules[] = "before:{$before}";
        }
        
        return $rules;
    }

    /**
     * Foreign key validation rule
     */
    public static function foreignKeyRule(string $table, string $column = 'id', bool $required = true): array
    {
        $rules = $required ? ['required'] : ['nullable'];
        $rules[] = 'integer';
        $rules[] = "exists:{$table},{$column}";
        
        return $rules;
    }

    /**
     * Enum validation rule
     */
    public static function enumRule(string $enumClass, bool $required = true): array
    {
        if (!enum_exists($enumClass)) {
            throw new \InvalidArgumentException("Enum class {$enumClass} does not exist");
        }
        
        $values = array_map(fn($case) => $case->value, $enumClass::cases());
        $rules = $required ? ['required'] : ['nullable'];
        $rules[] = 'in:' . implode(',', $values);
        
        return $rules;
    }

    /**
     * JSON validation rule
     */
    public static function jsonRule(bool $required = false): array
    {
        return $required ? ['required', 'json'] : ['nullable', 'json'];
    }

    /**
     * Array validation rule
     */
    public static function arrayRule(bool $required = false, int $min = 0, int $max = 100): array
    {
        $rules = $required ? ['required', 'array'] : ['nullable', 'array'];
        
        if ($min > 0) {
            $rules[] = "min:{$min}";
        }
        
        if ($max > 0) {
            $rules[] = "max:{$max}";
        }
        
        return $rules;
    }

    /**
     * Slug validation rule
     */
    public static function slugRule(string $table, ?int $ignoreId = null): array
    {
        $rules = ['required', 'string', 'max:255', 'regex:/^[a-z0-9\-]+$/'];
        
        if ($ignoreId) {
            $rules[] = "unique:{$table},slug,{$ignoreId}";
        } else {
            $rules[] = "unique:{$table},slug";
        }
        
        return $rules;
    }

    /**
     * Color hex validation rule
     */
    public static function colorRule(): array
    {
        return ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'];
    }

    /**
     * Timezone validation rule
     */
    public static function timezoneRule(): array
    {
        return ['nullable', 'string', 'in:' . implode(',', timezone_identifiers_list())];
    }

    /**
     * Language code validation rule
     */
    public static function languageRule(): array
    {
        return ['nullable', 'string', 'in:en,es,fr,de,it,pt,ru,zh,ja,ko,ar'];
    }

    /**
     * Coordinates validation rule
     */
    public static function coordinatesRule(): array
    {
        return [
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Common error messages
     */
    public static function commonMessages(): array
    {
        return [
            'required' => 'The :attribute field is required.',
            'string' => 'The :attribute must be a valid string.',
            'email' => 'The :attribute must be a valid email address.',
            'unique' => 'The :attribute has already been taken.',
            'exists' => 'The selected :attribute is invalid.',
            'max' => 'The :attribute may not be greater than :max characters.',
            'min' => 'The :attribute must be at least :min characters.',
            'numeric' => 'The :attribute must be a number.',
            'integer' => 'The :attribute must be an integer.',
            'date' => 'The :attribute must be a valid date.',
            'image' => 'The :attribute must be an image.',
            'mimes' => 'The :attribute must be a file of type: :values.',
            'confirmed' => 'The :attribute confirmation does not match.',
            'in' => 'The selected :attribute is invalid.',
            'regex' => 'The :attribute format is invalid.',
            'between' => 'The :attribute must be between :min and :max.',
            'json' => 'The :attribute must be a valid JSON string.',
            'array' => 'The :attribute must be an array.',
        ];
    }

    /**
     * Common attribute names
     */
    public static function commonAttributes(): array
    {
        return [
            'name' => 'name',
            'email' => 'email address',
            'phone' => 'phone number',
            'password' => 'password',
            'password_confirmation' => 'password confirmation',
            'status' => 'status',
            'description' => 'description',
            'notes' => 'notes',
            'amount' => 'amount',
            'date' => 'date',
            'image' => 'image',
            'file' => 'file',
            'url' => 'URL',
        ];
    }
}