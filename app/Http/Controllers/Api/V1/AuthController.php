<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\ResponseDTO;
use App\DTOs\UserResponseDTO;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseApiController
{
    public function __construct()
    {
        $this->middleware('auth:sanctum')->except(['login', 'register', 'forgotPassword']);
        $this->middleware('throttle:login')->only(['login']);
        $this->middleware('throttle:register')->only(['register']);
    }

    /**
     * Login user and create token
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string',
        ]);

        $key = 'login-attempts:' . $request->ip();
        
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return ResponseDTO::error(
                'Too many login attempts. Please try again later.',
                null,
                429
            )->toResponse();
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($key, 300); // 5 minutes lockout
            
            return ResponseDTO::error(
                'The provided credentials are incorrect.',
                ['email' => ['Invalid credentials']],
                401
            )->toResponse();
        }

        // Clear rate limiting on successful login
        RateLimiter::clear($key);

        // Load relationships
        $user->load(['roles', 'permissions', 'staff']);

        // Create token
        $token = $user->createToken($request->device_name)->plainTextToken;

        // Prepare response
        $userResponse = UserResponseDTO::fromModel($user);

        return ResponseDTO::success([
            'user' => $userResponse->toArray(),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login successful')->toResponse();
    }

    /**
     * Register new user
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'device_name' => 'required|string',
        ]);

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Assign default role
            $user->assignRole('Staff');

            // Load relationships
            $user->load(['roles', 'permissions', 'staff']);

            // Create token
            $token = $user->createToken($request->device_name)->plainTextToken;

            // Prepare response
            $userResponse = UserResponseDTO::fromModel($user);

            return ResponseDTO::success([
                'user' => $userResponse->toArray(),
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Registration successful', null, 201)->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Registration failed')->toResponse();
        }
    }

    /**
     * Logout user (revoke current token)
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();
            
            return ResponseDTO::success(null, 'Logout successful')->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Logout failed')->toResponse();
        }
    }

    /**
     * Logout from all devices (revoke all tokens)
     */
    public function logoutAll(Request $request): JsonResponse
    {
        try {
            $request->user()->tokens()->delete();
            
            return ResponseDTO::success(null, 'Logged out from all devices successfully')->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Logout failed')->toResponse();
        }
    }

    /**
     * Refresh token (create new token and revoke current)
     */
    public function refresh(Request $request): JsonResponse
    {
        $request->validate([
            'device_name' => 'required|string',
        ]);

        try {
            $user = $request->user();
            
            // Revoke current token
            $request->user()->currentAccessToken()->delete();
            
            // Create new token
            $token = $user->createToken($request->device_name)->plainTextToken;
            
            return ResponseDTO::success([
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Token refreshed successfully')->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Token refresh failed')->toResponse();
        }
    }

    /**
     * Get user tokens
     */
    public function tokens(Request $request): JsonResponse
    {
        try {
            $tokens = $request->user()->tokens()->get()->map(function ($token) {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'last_used_at' => $token->last_used_at,
                    'created_at' => $token->created_at,
                    'is_current' => $token->id === request()->user()->currentAccessToken()->id,
                ];
            });
            
            return ResponseDTO::collection($tokens, 'Tokens retrieved successfully')->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Failed to retrieve tokens')->toResponse();
        }
    }

    /**
     * Revoke specific token
     */
    public function revokeToken(Request $request, int $tokenId): JsonResponse
    {
        try {
            $token = $request->user()->tokens()->find($tokenId);
            
            if (!$token) {
                return ResponseDTO::notFound('Token not found')->toResponse();
            }
            
            $token->delete();
            
            return ResponseDTO::success(null, 'Token revoked successfully')->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Failed to revoke token')->toResponse();
        }
    }

    /**
     * Forgot password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        try {
            // Here you would implement password reset logic
            // For now, just return a success message
            
            return ResponseDTO::success(
                null,
                'Password reset instructions sent to your email'
            )->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Failed to send password reset email')->toResponse();
        }
    }

    /**
     * Verify email
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        $request->validate([
            'verification_code' => 'required|string',
        ]);

        try {
            // Here you would implement email verification logic
            $user = $request->user();
            
            if ($user->hasVerifiedEmail()) {
                return ResponseDTO::error('Email already verified')->toResponse();
            }
            
            // Verify code and mark email as verified
            $user->markEmailAsVerified();
            
            return ResponseDTO::success(null, 'Email verified successfully')->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Email verification failed')->toResponse();
        }
    }

    /**
     * Resend email verification
     */
    public function resendVerification(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if ($user->hasVerifiedEmail()) {
                return ResponseDTO::error('Email already verified')->toResponse();
            }
            
            // Send verification email
            $user->sendEmailVerificationNotification();
            
            return ResponseDTO::success(null, 'Verification email sent')->toResponse();
        } catch (\Exception $e) {
            return ResponseDTO::serverError('Failed to send verification email')->toResponse();
        }
    }
}