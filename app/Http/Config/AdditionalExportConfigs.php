<?php

namespace App\Http\Config;

class AdditionalExportConfigs
{
    /**
     * Get export configuration for MarketingCampaign model
     */
   

    // Exchange Rates module removed: config intentionally deleted.

    private static $ethiopianCalendarDayConfig = null;

    public static function getEthiopianCalendarDayConfig(): array
    {
        if (self::$ethiopianCalendarDayConfig === null) {
            self::$ethiopianCalendarDayConfig = [
                'searchable_fields' => ['description', 'ethiopian_date'],
                'sortable_fields' => ['gregorian_date', 'ethiopian_date', 'description', 'is_holiday', 'region', 'created_at'],
                'csv_headers' => ['Gregorian Date', 'Ethiopian Date', 'Description', 'Is Holiday', 'Region'],
                'csv_fields' => ['gregorian_date', 'ethiopian_date', 'description', 'is_holiday', 'region'],
                'pdf_columns' => [
                    ['key' => 'gregorian_date', 'label' => 'Gregorian Date', 'printWidth' => '20%'],
                    ['key' => 'ethiopian_date', 'label' => 'Ethiopian Date', 'printWidth' => '20%'],
                    ['key' => 'description', 'label' => 'Description', 'printWidth' => '30%'],
                    ['key' => 'is_holiday', 'label' => 'Is Holiday', 'printWidth' => '15%'],
                    ['key' => 'region', 'label' => 'Region', 'printWidth' => '15%'],
                ],
                'field_transformations' => [
                    'gregorian_date' => fn($value) => $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : 'N/A',
                    'is_holiday' => fn($value) => $value ? 'Yes' : 'No',
                ],
                'print_layout' => [
                    'title' => 'Ethiopian Calendar Days List',
                    'document_title' => 'Ethiopian Calendar Days List',
                    'paper_size' => 'a4',
                    'orientation' => 'landscape',
                    'filename_prefix' => 'ethiopian_calendar_days',
                ],
                'single_print_layout' => [
                    'title' => 'Ethiopian Calendar Day Details',
                    'document_title' => 'Ethiopian Calendar Day Details',
                    'paper_size' => 'a4',
                    'orientation' => 'portrait',
                    'filename_prefix' => 'ethiopian_calendar_day',
                    'fields' => [
                        ['label' => 'Gregorian Date', 'key' => 'gregorian_date', 'transform' => fn($value) => $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : 'N/A'],
                        ['label' => 'Ethiopian Date', 'key' => 'ethiopian_date'],
                        ['label' => 'Description', 'key' => 'description'],
                        ['label' => 'Is Holiday', 'key' => 'is_holiday', 'transform' => fn($value) => $value ? 'Yes' : 'No'],
                        ['label' => 'Region', 'key' => 'region'],
                        ['label' => 'Created At', 'key' => 'created_at', 'transform' => fn($value) => $value ? \Carbon\Carbon::parse($value)->format('Y-m-d H:i') : 'N/A'],
                    ],
                ],
                'relationships' => [],
                'default_sort' => ['gregorian_date', 'desc'],
                'per_page' => 5,
            ];
        }

        return self::$ethiopianCalendarDayConfig;
    }

    

    
}
