<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Base\BaseController;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\User;
use App\Models\Staff;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends BaseController
{
    /**
     * Display the admin dashboard with statistics and overview data
     */
    public function index(Request $request)
    {
        // Get key metrics for dashboard
        $stats = [
            'total_users' => User::count(),
            'active_staff' => Staff::where('status', 'Active')->count(),
            'total_staff' => Staff::count(),
            'recent_messages' => Message::count(),
        ];

        // Get recent activity
        $recentStaff = Staff::with('user')
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($staff) {
                return [
                    'id' => $staff->id,
                    'name' => $staff->full_name,
                    'position' => $staff->position,
                    'department' => $staff->department,
                    'status' => $staff->status,
                    'created_at' => $staff->created_at,
                ];
            });

        $recentUsers = User::with(['staff', 'roles'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name'),
                    'created_at' => $user->created_at,
                ];
            });

        // Staff distribution by department
        $staffByDepartment = Staff::select('department', DB::raw('count(*) as count'))
            ->whereNotNull('department')
            ->groupBy('department')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->department => $item->count];
            });

        // Staff distribution by status
        $staffByStatus = Staff::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->status => $item->count];
            });

        return Inertia::render('Admin/Dashboard/Index', [
            'stats' => $stats,
            'recentStaff' => $recentStaff,
            'recentUsers' => $recentUsers,
            'charts' => [
                'staffByDepartment' => $staffByDepartment,
                'staffByStatus' => $staffByStatus,
            ],
            'user' => Auth::user(),
        ]);
    }

    /**
     * Get dashboard data for AJAX requests
     */
    public function getData(Request $request)
    {
        $timeframe = $request->get('timeframe', '7'); // Default to 7 days

        $stats = [
            'total_users' => User::count(),
            'active_staff' => Staff::where('status', 'Active')->count(),
            'total_staff' => Staff::count(),
            'recent_messages' => Message::where('created_at', '>=', now()->subDays($timeframe))->count(),
        ];

        return response()->json([
            'stats' => $stats,
            'timeframe' => $timeframe,
        ]);
    }
}