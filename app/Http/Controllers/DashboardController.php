<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController
{
    /**
     * STATEFUL: Caches dashboard data in local file cache.
     * Each container builds its own cache - inconsistent data across instances.
     */
    public function index(Request $request)
    {
        $userId = session('user_id', 1);

        // STATEFUL: File-based cache per container
        $stats = Cache::remember("dashboard_stats_{$userId}", 300, function () use ($userId) {
            return $this->computeExpensiveStats($userId);
        });

        // STATEFUL: Storing user preferences in session file
        $preferences = session('dashboard_preferences', [
            'theme' => 'light',
            'widgets' => ['sales', 'orders', 'visitors'],
            'refresh_interval' => 30,
        ]);

        return response()->json([
            'stats' => $stats,
            'preferences' => $preferences,
            'server_instance' => gethostname(), // Shows which container served request
        ]);
    }

    /**
     * STATEFUL: Preferences stored in file session - lost on container restart.
     */
    public function updatePreferences(Request $request)
    {
        $prefs = $request->validate([
            'theme' => 'in:light,dark',
            'refresh_interval' => 'integer|min:5|max:300',
        ]);

        $current = session('dashboard_preferences', []);
        $merged = array_merge($current, $prefs);
        session()->put('dashboard_preferences', $merged);

        return response()->json(['preferences' => $merged]);
    }

    private function computeExpensiveStats(int $userId): array
    {
        sleep(1); // Simulate expensive computation
        return [
            'total_orders' => rand(100, 999),
            'revenue' => rand(10000, 99999),
            'active_users' => rand(50, 500),
            'computed_at' => now()->toISOString(),
        ];
    }
}
