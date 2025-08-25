<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\CreateUserDTO;
use App\DTOs\UpdateUserDTO;
use App\DTOs\UserResponseDTO;
use App\DTOs\ResponseDTO;
use App\Services\UserService;
use App\Services\Validation\Rules\UserRules;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserController extends BaseApiController
{
    public function __construct(UserService $userService)
    {
        parent::__construct();
        $this->service = $userService;
    }

    /**
     * Get authenticated user profile
     */
    public function profile(): JsonResponse
    {
        try {
            $user = $this->user()->load(['roles', 'permissions', 'staff']);
            $userResponse = UserResponseDTO::fromModel($user);
            
            return ResponseDTO::success($userResponse->toArray(), 'Profile retrieved successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Update authenticated user profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        try {
            $validatedData = $request->validate(UserRules::profileUpdateRules($this->user()->id));
            
            $dto = UpdateUserDTO::fromArray($validatedData, $this->user()->id);
            $user = $this->service->update($this->user()->id, $dto->toArray());
            
            $userResponse = UserResponseDTO::fromModel($user->load(['roles', 'permissions', 'staff']));
            
            return ResponseDTO::success($userResponse->toArray(), 'Profile updated successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        try {
            $validatedData = $request->validate(UserRules::passwordUpdateRules());
            
            // Verify current password
            if (!password_verify($validatedData['current_password'], $this->user()->password)) {
                return ResponseDTO::error('Current password is incorrect', null, 400)->toResponse();
            }
            
            $this->service->update($this->user()->id, [
                'password' => bcrypt($validatedData['password'])
            ]);
            
            return ResponseDTO::success(null, 'Password changed successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Get user permissions
     */
    public function permissions(): JsonResponse
    {
        try {
            $user = $this->user()->load(['roles', 'permissions']);
            
            $permissions = [
                'roles' => $user->roles->pluck('name')->toArray(),
                'permissions' => $user->getAllPermissions()->pluck('name')->toArray(),
                'is_super_admin' => $user->hasRole('Super Admin'),
                'is_admin' => $user->hasRole('Admin'),
                'is_staff' => $user->hasRole('Staff'),
            ];
            
            return ResponseDTO::success($permissions, 'Permissions retrieved successfully')->toResponse();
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
            'create' => $request->validate(UserRules::createRules()),
            'update' => $request->validate(UserRules::updateRules($model?->id)),
            default => $request->all()
        };
    }

    /**
     * Transform resource for API response
     */
    protected function transformResource($resource): array
    {
        return UserResponseDTO::fromModel($resource)->toArray();
    }
}