<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\CreateStaffDTO;
use App\DTOs\UpdateStaffDTO;
use App\DTOs\StaffResponseDTO;
use App\DTOs\ResponseDTO;
use App\Services\StaffService;
use App\Services\Validation\Rules\StaffRules;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StaffController extends BaseApiController
{
    public function __construct(StaffService $staffService)
    {
        parent::__construct();
        $this->service = $staffService;
    }

    /**
     * Get staff members for dropdowns/selection
     */
    public function dropdown(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'active_only' => 'sometimes|boolean',
                'department' => 'sometimes|string',
                'position' => 'sometimes|string',
            ]);

            $staff = $this->service->getDropdownData($request->all());
            $staffData = StaffResponseDTO::collection($staff)->map(fn($s) => $s['toDropdownArray']());
            
            return ResponseDTO::collection(collect($staffData), 'Staff dropdown data retrieved successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Get available staff for assignments
     */
    public function available(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'date' => 'sometimes|date',
                'time_slot' => 'sometimes|string',
                'service_type' => 'sometimes|string',
            ]);

            $availableStaff = $this->service->getAvailableStaff($request->all());
            $staffData = StaffResponseDTO::collection($availableStaff);
            
            return ResponseDTO::collection(collect($staffData), 'Available staff retrieved successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Get staff statistics
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = [
                'total_staff' => $this->service->getTotalCount(),
                'active_staff' => $this->service->getActiveCount(),
                'by_department' => $this->service->getStaffByDepartment(),
                'by_position' => $this->service->getStaffByPosition(),
                'recent_hires' => $this->service->getRecentHires(30),
            ];
            
            return ResponseDTO::success($stats, 'Staff statistics retrieved successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Get staff schedule
     */
    public function schedule(Request $request, int $staffId): JsonResponse
    {
        try {
            $request->validate([
                'date_from' => 'sometimes|date',
                'date_to' => 'sometimes|date|after_or_equal:date_from',
            ]);

            $staff = $this->service->getById($staffId);
            $schedule = $this->service->getSchedule($staffId, $request->all());
            
            return ResponseDTO::success([
                'staff' => StaffResponseDTO::fromModel($staff)->toPublicArray(),
                'schedule' => $schedule,
            ], 'Staff schedule retrieved successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Upload staff photo
     */
    public function uploadPhoto(Request $request, int $staffId): JsonResponse
    {
        try {
            $request->validate([
                'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048'
            ]);

            $staff = $this->service->getById($staffId);
            $updatedStaff = $this->service->updatePhoto($staffId, $request->file('photo'));
            
            return ResponseDTO::success([
                'photo_url' => $updatedStaff->photo_url,
                'staff' => StaffResponseDTO::fromModel($updatedStaff)->toArray(),
            ], 'Photo uploaded successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Validate request data
     */
    protected function validateRequest(Request $request, string $action, $model = null): array
    {
        return match($action) {
            'create' => $request->validate(StaffRules::createRules()),
            'update' => $request->validate(StaffRules::updateRules($model?->id)),
            default => $request->all()
        };
    }

    /**
     * Transform resource for API response
     */
    protected function transformResource($resource): array
    {
        return StaffResponseDTO::fromModel($resource)->toArray();
    }
}