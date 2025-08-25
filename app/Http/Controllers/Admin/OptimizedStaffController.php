<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Base\BaseController;
use App\Services\StaffService;
use App\Models\Staff;
use App\Services\Validation\Rules\StaffRules;
use App\DTOs\CreateStaffDTO;
use App\DTOs\UpdateStaffDTO;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OptimizedStaffController extends BaseController
{
    public function __construct(StaffService $staffService)
    {
        parent::__construct(
            $staffService,
            StaffRules::class,
            'Admin/Staff',
            'staff',
            Staff::class,
            CreateStaffDTO::class
        );
    }

    /**
     * Display a listing of staff with performance optimizations
     */
    public function index(Request $request)
    {
        // Cache key for staff listing based on request parameters
        $cacheKey = 'staff_listing_' . md5(serialize($request->all()));
        
        $data = Cache::remember($cacheKey, 300, function () use ($request) {
            return $this->service->getAll($request);
        });

        // Get dropdown data with caching
        $departments = Cache::remember('staff_departments', 600, function () {
            return config('hr.departments', []);
        });

        $positions = Cache::remember('staff_positions', 600, function () {
            return config('hr.positions', []);
        });

        return Inertia::render('Admin/Staff/Index', [
            'staff' => $data,
            'filters' => $request->only([
                'search', 'sort', 'direction', 'per_page',
                'sort_by', 'sort_order', 'active_only',
                'department', 'position', 'status'
            ]),
            'departments' => $departments,
            'positions' => $positions,
        ]);
    }

    /**
     * Show the form for creating a new staff member
     */
    public function create()
    {
        return Inertia::render('Admin/Staff/Create', [
            'departments' => Cache::remember('hr_departments', 600, fn() => config('hr.departments', [])),
            'positions' => Cache::remember('hr_positions', 600, fn() => config('hr.positions', [])),
        ]);
    }

    /**
     * Store a newly created staff member
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate(StaffRules::createRules());
        
        $dto = CreateStaffDTO::fromArray($validatedData);
        $staff = $this->service->create($dto->toArray());

        // Clear relevant caches
        $this->clearStaffCaches();

        return redirect()
            ->route('admin.staff.index')
            ->with('banner', 'Staff member created successfully.')
            ->with('bannerStyle', 'success');
    }

    /**
     * Display the specified staff member
     */
    public function show($id)
    {
        $cacheKey = "staff_detail_{$id}";
        
        $staff = Cache::remember($cacheKey, 600, function () use ($id) {
            return $this->service->getById($id);
        });

        return Inertia::render('Admin/Staff/Show', [
            'staff' => $staff,
        ]);
    }

    /**
     * Show the form for editing the specified staff member
     */
    public function edit($id)
    {
        $staff = $this->service->getById($id);
        
        return Inertia::render('Admin/Staff/Edit', [
            'staff' => $staff,
            'departments' => Cache::remember('hr_departments', 600, fn() => config('hr.departments', [])),
            'positions' => Cache::remember('hr_positions', 600, fn() => config('hr.positions', [])),
        ]);
    }

    /**
     * Update the specified staff member
     */
    public function update(Request $request, $id)
    {
        $staff = $this->service->getById($id);
        $validatedData = $request->validate(StaffRules::updateRules($id));

        $dto = UpdateStaffDTO::fromArray($validatedData);
        $this->service->update($id, $dto->toArray());

        // Clear relevant caches
        $this->clearStaffCaches();
        Cache::forget("staff_detail_{$id}");

        return redirect()
            ->route('admin.staff.index')
            ->with('banner', 'Staff member updated successfully.')
            ->with('bannerStyle', 'success');
    }

    /**
     * Remove the specified staff member
     */
    public function destroy(Request $request, $id)
    {
        $this->service->delete($id);
        
        // Clear relevant caches
        $this->clearStaffCaches();
        Cache::forget("staff_detail_{$id}");

        return redirect()
            ->route('admin.staff.index')
            ->with('banner', 'Staff member deleted successfully.')
            ->with('bannerStyle', 'danger');
    }

    /**
     * Export staff data
     */
    public function export(Request $request)
    {
        return $this->service->export($request);
    }

    /**
     * Print all staff members
     */
    public function printAll()
    {
        return $this->service->printAll(request());
    }

    /**
     * Print current filtered staff list
     */
    public function printCurrent()
    {
        return $this->service->printCurrent(request());
    }

    /**
     * Print a single staff member
     */
    public function printSingle(Staff $staff)
    {
        return $this->service->printSingle($staff, request());
    }

    /**
     * Quick search for staff members (AJAX endpoint)
     */
    public function quickSearch(Request $request)
    {
        $search = $request->get('q', '');
        $limit = $request->get('limit', 10);

        $cacheKey = "staff_quick_search_" . md5($search . $limit);
        
        $results = Cache::remember($cacheKey, 300, function () use ($search, $limit) {
            return Staff::where(function ($query) use ($search) {
                $query->where('first_name', 'ilike', "%{$search}%")
                      ->orWhere('last_name', 'ilike', "%{$search}%")
                      ->orWhere('email', 'ilike', "%{$search}%");
            })
            ->select('id', 'first_name', 'last_name', 'email', 'position', 'department', 'status')
            ->limit($limit)
            ->get()
            ->map(function ($staff) {
                return [
                    'id' => $staff->id,
                    'name' => $staff->full_name,
                    'email' => $staff->email,
                    'position' => $staff->position,
                    'department' => $staff->department,
                    'status' => $staff->status,
                ];
            });
        });

        return response()->json($results);
    }

    /**
     * Get available staff members (AJAX endpoint)
     */
    public function availableStaff(Request $request)
    {
        $date = $request->get('date');
        $cacheKey = "available_staff_" . md5($date);
        
        $staff = Cache::remember($cacheKey, 300, function () use ($date) {
            return Staff::where('status', 'Active')
                ->select('id', 'first_name', 'last_name', 'position', 'department')
                ->get()
                ->map(function ($staff) {
                    return [
                        'id' => $staff->id,
                        'name' => $staff->full_name,
                        'position' => $staff->position,
                        'department' => $staff->department,
                    ];
                });
        });

        return response()->json($staff);
    }

    /**
     * Bulk update staff members
     */
    public function bulkUpdate(Request $request)
    {
        $staffIds = $request->input('staff_ids', []);
        $updateData = $request->input('update_data', []);

        $validatedUpdateData = $request->validate([
            'status' => 'sometimes|in:Active,Inactive',
            'department' => 'sometimes|string|max:255',
            'position' => 'sometimes|string|max:255',
        ]);

        DB::transaction(function () use ($staffIds, $validatedUpdateData) {
            Staff::whereIn('id', $staffIds)->update($validatedUpdateData);
        });

        // Clear relevant caches
        $this->clearStaffCaches();

        return response()->json([
            'message' => 'Staff members updated successfully.',
            'updated_count' => count($staffIds),
        ]);
    }

    /**
     * Clear staff-related caches
     */
    private function clearStaffCaches(): void
    {
        // Clear listing caches
        Cache::tags(['staff'])->flush();
        
        // Clear specific cache keys
        $cacheKeys = [
            'staff_listing_*',
            'staff_quick_search_*',
            'available_staff_*',
            'hr_departments',
            'hr_positions',
        ];

        foreach ($cacheKeys as $pattern) {
            if (str_contains($pattern, '*')) {
                // For wildcard patterns, we'd need to implement cache tag strategy
                // For now, clear common variations
                continue;
            }
            Cache::forget($pattern);
        }
    }
}