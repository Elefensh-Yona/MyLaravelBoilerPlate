<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Performance-Optimized Base Service for Laravel Boilerplate
 * 
 * Features:
 * - Advanced caching strategies
 * - Query optimization
 * - Bulk operations
 * - Export functionality
 * - Search and filtering
 * - Performance monitoring
 */
abstract class PerformanceOptimizedBaseService
{
    protected $model;
    protected $cachePrefix;
    protected $cacheTtl = 600; // 10 minutes
    protected $perPage = 15;
    protected $searchableFields = [];
    protected $filterableFields = [];
    protected $sortableFields = [];

    public function __construct($model)
    {
        $this->model = $model;
        $this->cachePrefix = Str::snake(class_basename($model));
        $this->setupSearchableFields();
        $this->setupFilterableFields();
        $this->setupSortableFields();
    }

    /**
     * Get all records with pagination, search, and filters
     */
    public function getAll(Request $request): LengthAwarePaginator
    {
        $cacheKey = $this->generateCacheKey('all', $request->all());
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($request) {
            $query = $this->model::query();
            
            // Apply eager loading
            $query = $this->applyEagerLoading($query);
            
            // Apply search
            if ($search = $request->input('search')) {
                $query = $this->applySearch($query, $search);
            }
            
            // Apply filters
            $query = $this->applyFilters($query, $request);
            
            // Apply sorting
            $query = $this->applySorting($query, $request);
            
            // Apply pagination
            $perPage = min($request->input('per_page', $this->perPage), 100);
            
            return $query->paginate($perPage)->appends($request->query());
        });
    }

    /**
     * Get a single record by ID
     */
    public function getById(int $id): Model
    {
        $cacheKey = $this->generateCacheKey('show', ['id' => $id]);
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($id) {
            $query = $this->model::query();
            $query = $this->applyEagerLoading($query);
            
            return $query->findOrFail($id);
        });
    }

    /**
     * Create a new record
     */
    public function create(array $data): Model
    {
        DB::beginTransaction();
        
        try {
            $data = $this->prepareDataForCreation($data);
            $record = $this->model::create($data);
            
            $this->afterCreate($record, $data);
            $this->clearCaches();
            
            DB::commit();
            
            return $record->fresh();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Service create error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing record
     */
    public function update(int $id, array $data): Model
    {
        DB::beginTransaction();
        
        try {
            $record = $this->getById($id);
            $data = $this->prepareDataForUpdate($data, $record);
            
            $record->update($data);
            
            $this->afterUpdate($record, $data);
            $this->clearCaches();
            
            DB::commit();
            
            return $record->fresh();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Service update error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete a record
     */
    public function delete(int $id): bool
    {
        DB::beginTransaction();
        
        try {
            $record = $this->getById($id);
            
            $this->beforeDelete($record);
            $result = $record->delete();
            $this->afterDelete($record);
            
            $this->clearCaches();
            
            DB::commit();
            
            return $result;
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Service delete error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Bulk operations
     */
    public function bulkAction(string $action, array $ids, array $data = []): array
    {
        DB::beginTransaction();
        
        try {
            $result = match($action) {
                'delete' => $this->bulkDelete($ids),
                'update' => $this->bulkUpdate($ids, $data),
                'export' => $this->bulkExport($ids),
                default => throw new \InvalidArgumentException("Unsupported bulk action: {$action}")
            };
            
            $this->clearCaches();
            DB::commit();
            
            return $result;
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Bulk action error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Bulk delete
     */
    protected function bulkDelete(array $ids): array
    {
        $count = $this->model::whereIn('id', $ids)->delete();
        
        return [
            'action' => 'delete',
            'affected_count' => $count,
            'ids' => $ids,
        ];
    }

    /**
     * Bulk update
     */
    protected function bulkUpdate(array $ids, array $data): array
    {
        $data = $this->prepareDataForBulkUpdate($data);
        $count = $this->model::whereIn('id', $ids)->update($data);
        
        return [
            'action' => 'update',
            'affected_count' => $count,
            'ids' => $ids,
            'data' => $data,
        ];
    }

    /**
     * Export functionality
     */
    public function export(Request $request): mixed
    {
        $query = $this->buildExportQuery($request);
        $data = $query->get();
        
        $format = $request->input('format', 'csv');
        
        return match($format) {
            'csv' => $this->exportToCsv($data, $request),
            'pdf' => $this->exportToPdf($data, $request),
            'excel' => $this->exportToExcel($data, $request),
            default => throw new \InvalidArgumentException("Unsupported export format: {$format}")
        };
    }

    /**
     * Quick search for dropdown/autocomplete
     */
    public function quickSearch(string $search, int $limit = 10): Collection
    {
        $cacheKey = $this->generateCacheKey('quick_search', compact('search', 'limit'));
        
        return Cache::remember($cacheKey, 300, function () use ($search, $limit) {
            $query = $this->model::query();
            
            if (!empty($this->searchableFields)) {
                $query->where(function ($q) use ($search) {
                    foreach ($this->searchableFields as $field) {
                        $q->orWhere($field, 'ilike', "%{$search}%");
                    }
                });
            }
            
            return $query->limit($limit)->get($this->getQuickSearchFields());
        });
    }

    /**
     * Get statistics/analytics
     */
    public function getStats(): array
    {
        $cacheKey = $this->generateCacheKey('stats');
        
        return Cache::remember($cacheKey, 3600, function () {
            return [
                'total' => $this->model::count(),
                'active' => $this->model::where('status', 'Active')->count(),
                'recent' => $this->model::where('created_at', '>=', now()->subDays(7))->count(),
                'today' => $this->model::whereDate('created_at', today())->count(),
            ];
        });
    }

    // =====================================
    // Abstract and Template Methods
    // =====================================

    /**
     * Apply search to query - must be implemented by child classes
     */
    abstract protected function applySearch(Builder $query, string $search): Builder;

    /**
     * Setup searchable fields
     */
    protected function setupSearchableFields(): void
    {
        // Override in child classes
    }

    /**
     * Setup filterable fields
     */
    protected function setupFilterableFields(): void
    {
        // Override in child classes
    }

    /**
     * Setup sortable fields
     */
    protected function setupSortableFields(): void
    {
        $this->sortableFields = ['id', 'created_at', 'updated_at'];
    }

    /**
     * Apply eager loading to query
     */
    protected function applyEagerLoading(Builder $query): Builder
    {
        // Override in child classes to define relationships to eager load
        return $query;
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters(Builder $query, Request $request): Builder
    {
        // Apply status filter if exists
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        
        // Apply date filters
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }
        
        // Apply active only filter
        if ($request->boolean('active_only')) {
            $query->where('status', 'Active');
        }
        
        return $query;
    }

    /**
     * Apply sorting to query
     */
    protected function applySorting(Builder $query, Request $request): Builder
    {
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        
        // Validate sort field
        if (in_array($sortBy, $this->sortableFields)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->latest();
        }
        
        return $query;
    }

    /**
     * Prepare data before creation
     */
    protected function prepareDataForCreation(array $data): array
    {
        return $data;
    }

    /**
     * Prepare data before update
     */
    protected function prepareDataForUpdate(array $data, Model $record): array
    {
        return $data;
    }

    /**
     * Prepare data for bulk update
     */
    protected function prepareDataForBulkUpdate(array $data): array
    {
        // Remove fields that shouldn't be bulk updated
        unset($data['id'], $data['created_at'], $data['updated_at']);
        return $data;
    }

    /**
     * Hook: After create
     */
    protected function afterCreate(Model $record, array $data): void
    {
        // Override in child classes
    }

    /**
     * Hook: After update
     */
    protected function afterUpdate(Model $record, array $data): void
    {
        // Override in child classes
    }

    /**
     * Hook: Before delete
     */
    protected function beforeDelete(Model $record): void
    {
        // Override in child classes
    }

    /**
     * Hook: After delete
     */
    protected function afterDelete(Model $record): void
    {
        // Override in child classes
    }

    /**
     * Get fields for quick search results
     */
    protected function getQuickSearchFields(): array
    {
        return ['id', 'name', 'title']; // Override in child classes
    }

    /**
     * Build query for export
     */
    protected function buildExportQuery(Request $request): Builder
    {
        $query = $this->model::query();
        
        if ($search = $request->input('search')) {
            $query = $this->applySearch($query, $search);
        }
        
        $query = $this->applyFilters($query, $request);
        $query = $this->applySorting($query, $request);
        
        return $query;
    }

    /**
     * Export to CSV
     */
    protected function exportToCsv(Collection $data, Request $request): mixed
    {
        // Implementation depends on your export package
        // This is a placeholder - implement based on your requirements
        throw new \BadMethodCallException('CSV export not implemented');
    }

    /**
     * Export to PDF
     */
    protected function exportToPdf(Collection $data, Request $request): mixed
    {
        // Implementation depends on your PDF package
        // This is a placeholder - implement based on your requirements
        throw new \BadMethodCallException('PDF export not implemented');
    }

    /**
     * Export to Excel
     */
    protected function exportToExcel(Collection $data, Request $request): mixed
    {
        // Implementation depends on your Excel package
        // This is a placeholder - implement based on your requirements
        throw new \BadMethodCallException('Excel export not implemented');
    }

    // =====================================
    // Utility Methods
    // =====================================

    /**
     * Generate cache key
     */
    protected function generateCacheKey(string $action, array $params = []): string
    {
        return $this->cachePrefix . '_' . $action . '_' . md5(serialize($params));
    }

    /**
     * Clear all related caches
     */
    protected function clearCaches(): void
    {
        Cache::tags([$this->cachePrefix])->flush();
        
        // Clear specific cache patterns
        $patterns = [
            $this->cachePrefix . '_all_*',
            $this->cachePrefix . '_show_*',
            $this->cachePrefix . '_quick_search_*',
            $this->cachePrefix . '_stats',
        ];
        
        foreach ($patterns as $pattern) {
            Cache::forget($pattern);
        }
    }

    /**
     * Performance monitoring
     */
    protected function logPerformance(string $operation, float $startTime): void
    {
        $duration = microtime(true) - $startTime;
        
        if ($duration > 1.0) { // Log slow operations (> 1 second)
            Log::warning("Slow operation detected", [
                'service' => static::class,
                'operation' => $operation,
                'duration' => $duration,
                'memory_usage' => memory_get_peak_usage(true),
            ]);
        }
    }
}