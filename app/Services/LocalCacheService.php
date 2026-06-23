<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class LocalCacheService
{
    /**
     * STATEFUL: Application-level caching using local file system.
     * Cache is not shared across ECS tasks/containers.
     */
    public function getProductCatalog(): array
    {
        // STATEFUL: File cache - each container maintains its own copy
        return Cache::remember('product_catalog', 3600, function () {
            return $this->loadProducts();
        });
    }

    public function getUserProfile(int $userId): array
    {
        return Cache::remember("user_profile_{$userId}", 1800, function () use ($userId) {
            return ['id' => $userId, 'name' => "User {$userId}", 'loaded_at' => now()->toISOString()];
        });
    }

    /**
     * STATEFUL: Lock mechanism using local file - won't prevent race conditions across containers.
     */
    public function acquireProcessingLock(string $key): bool
    {
        $lockFile = storage_path("framework/cache/lock_{$key}");
        if (file_exists($lockFile)) {
            $lockTime = (int) file_get_contents($lockFile);
            if (time() - $lockTime < 300) {
                return false; // Lock still held
            }
        }
        file_put_contents($lockFile, time());
        return true;
    }

    public function releaseLock(string $key): void
    {
        $lockFile = storage_path("framework/cache/lock_{$key}");
        if (file_exists($lockFile)) {
            unlink($lockFile);
        }
    }

    private function loadProducts(): array
    {
        return [
            ['id' => 1, 'name' => 'Widget A', 'price' => 29.99],
            ['id' => 2, 'name' => 'Widget B', 'price' => 49.99],
            ['id' => 3, 'name' => 'Widget C', 'price' => 99.99],
        ];
    }
}
