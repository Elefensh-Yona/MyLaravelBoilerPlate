<?php

namespace App\Services\Validation\CustomRules;

use Illuminate\Contracts\Validation\Rule;

class PhoneNumberRule implements Rule
{
    /**
     * Determine if the validation rule passes.
     */
    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true; // Allow null/empty values
        }

        // International phone number validation
        // Allows: +1234567890, 1234567890, +12-345-678-90, etc.
        return preg_match('/^[\+]?[1-9][\d\-\s\(\)]{7,15}$/', $value);
    }

    /**
     * Get the validation error message.
     */
    public function message(): string
    {
        return 'The :attribute must be a valid phone number.';
    }
}

class StrongPasswordRule implements Rule
{
    private int $minLength;
    private bool $requireUppercase;
    private bool $requireLowercase;
    private bool $requireNumbers;
    private bool $requireSpecialChars;

    public function __construct(
        int $minLength = 8,
        bool $requireUppercase = true,
        bool $requireLowercase = true,
        bool $requireNumbers = true,
        bool $requireSpecialChars = false
    ) {
        $this->minLength = $minLength;
        $this->requireUppercase = $requireUppercase;
        $this->requireLowercase = $requireLowercase;
        $this->requireNumbers = $requireNumbers;
        $this->requireSpecialChars = $requireSpecialChars;
    }

    public function passes($attribute, $value): bool
    {
        if (strlen($value) < $this->minLength) {
            return false;
        }

        if ($this->requireUppercase && !preg_match('/[A-Z]/', $value)) {
            return false;
        }

        if ($this->requireLowercase && !preg_match('/[a-z]/', $value)) {
            return false;
        }

        if ($this->requireNumbers && !preg_match('/\d/', $value)) {
            return false;
        }

        if ($this->requireSpecialChars && !preg_match('/[^A-Za-z0-9]/', $value)) {
            return false;
        }

        return true;
    }

    public function message(): string
    {
        $requirements = ["at least {$this->minLength} characters"];

        if ($this->requireUppercase) {
            $requirements[] = 'one uppercase letter';
        }

        if ($this->requireLowercase) {
            $requirements[] = 'one lowercase letter';
        }

        if ($this->requireNumbers) {
            $requirements[] = 'one number';
        }

        if ($this->requireSpecialChars) {
            $requirements[] = 'one special character';
        }

        return 'The :attribute must contain ' . implode(', ', $requirements) . '.';
    }
}

class UniqueEmailDomainRule implements Rule
{
    private array $blockedDomains;

    public function __construct(array $blockedDomains = [])
    {
        $this->blockedDomains = array_merge([
            'tempmail.com',
            '10minutemail.com',
            'guerrillamail.com',
            'mailinator.com',
        ], $blockedDomains);
    }

    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true;
        }

        $domain = strtolower(substr(strrchr($value, '@'), 1));
        
        return !in_array($domain, $this->blockedDomains);
    }

    public function message(): string
    {
        return 'The :attribute domain is not allowed.';
    }
}

class FileTypeRule implements Rule
{
    private array $allowedMimes;
    private array $allowedExtensions;

    public function __construct(array $allowedMimes = [], array $allowedExtensions = [])
    {
        $this->allowedMimes = $allowedMimes;
        $this->allowedExtensions = $allowedExtensions;
    }

    public function passes($attribute, $value): bool
    {
        if (!$value || !is_file($value)) {
            return true;
        }

        // Check MIME type
        if (!empty($this->allowedMimes)) {
            $mimeType = mime_content_type($value);
            if (!in_array($mimeType, $this->allowedMimes)) {
                return false;
            }
        }

        // Check extension
        if (!empty($this->allowedExtensions)) {
            $extension = strtolower(pathinfo($value->getClientOriginalName(), PATHINFO_EXTENSION));
            if (!in_array($extension, $this->allowedExtensions)) {
                return false;
            }
        }

        return true;
    }

    public function message(): string
    {
        return 'The :attribute must be a valid file type.';
    }
}

class BusinessHoursRule implements Rule
{
    private string $startTime;
    private string $endTime;
    private array $excludedDays;

    public function __construct(string $startTime = '09:00', string $endTime = '17:00', array $excludedDays = [])
    {
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->excludedDays = $excludedDays; // 0 = Sunday, 6 = Saturday
    }

    public function passes($attribute, $value): bool
    {
        try {
            $datetime = new \DateTime($value);
            $dayOfWeek = (int) $datetime->format('w');
            $time = $datetime->format('H:i');

            // Check if it's an excluded day
            if (in_array($dayOfWeek, $this->excludedDays)) {
                return false;
            }

            // Check if it's within business hours
            return $time >= $this->startTime && $time <= $this->endTime;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function message(): string
    {
        return 'The :attribute must be within business hours.';
    }
}

class ColorHexRule implements Rule
{
    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true;
        }

        return preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $value);
    }

    public function message(): string
    {
        return 'The :attribute must be a valid hex color code.';
    }
}

class SlugRule implements Rule
{
    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true;
        }

        return preg_match('/^[a-z0-9\-]+$/', $value);
    }

    public function message(): string
    {
        return 'The :attribute must be a valid slug (lowercase letters, numbers, and hyphens only).';
    }
}

class CurrencyRule implements Rule
{
    private int $decimalPlaces;
    private float $min;
    private float $max;

    public function __construct(int $decimalPlaces = 2, float $min = 0, float $max = 999999.99)
    {
        $this->decimalPlaces = $decimalPlaces;
        $this->min = $min;
        $this->max = $max;
    }

    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true;
        }

        // Check if it's a valid number
        if (!is_numeric($value)) {
            return false;
        }

        $floatValue = (float) $value;

        // Check range
        if ($floatValue < $this->min || $floatValue > $this->max) {
            return false;
        }

        // Check decimal places
        if ($this->decimalPlaces > 0) {
            $pattern = '/^\d+(\.\d{1,' . $this->decimalPlaces . '})?$/';
            return preg_match($pattern, $value);
        }

        return true;
    }

    public function message(): string
    {
        return "The :attribute must be a valid currency amount with up to {$this->decimalPlaces} decimal places.";
    }
}