<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TrackUserActivity
{
    /**
     * STATEFUL: Tracks user activity in local file.
     * Activity log is per-container and lost on restart.
     */
    public function handle(Request $request, Closure $next)
    {
        $activity = [
            'timestamp' => now()->toISOString(),
            'ip' => $request->ip(),
            'path' => $request->path(),
            'method' => $request->method(),
            'session_id' => session()->getId(),
            'server' => gethostname(),
        ];

        // STATEFUL: Writing activity to local file
        $logFile = storage_path('logs/user_activity.log');
        file_put_contents($logFile, json_encode($activity) . "\n", FILE_APPEND | LOCK_EX);

        // STATEFUL: Incrementing request count in file session
        $count = session('request_count', 0);
        session()->put('request_count', $count + 1);
        session()->put('last_activity', now()->toISOString());

        return $next($request);
    }
}
