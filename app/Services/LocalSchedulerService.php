<?php

namespace App\Services;

class LocalSchedulerService
{
    /**
     * STATEFUL: Scheduler uses local file to track execution.
     * In multi-container ECS, each container runs its own scheduler - duplicating work.
     */
    public function shouldRun(string $taskName, int $intervalMinutes): bool
    {
        $stateFile = storage_path("framework/cache/scheduler_{$taskName}.json");

        if (!file_exists($stateFile)) {
            $this->markRun($taskName);
            return true;
        }

        $state = json_decode(file_get_contents($stateFile), true);
        $lastRun = strtotime($state['last_run'] ?? '2000-01-01');
        $elapsed = (time() - $lastRun) / 60;

        return $elapsed >= $intervalMinutes;
    }

    public function markRun(string $taskName): void
    {
        $stateFile = storage_path("framework/cache/scheduler_{$taskName}.json");
        file_put_contents($stateFile, json_encode([
            'last_run' => date('c'),
            'hostname' => gethostname(),
            'pid' => getmypid(),
        ]));
    }
}
