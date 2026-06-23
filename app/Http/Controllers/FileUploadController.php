<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class FileUploadController
{
    /**
     * STATEFUL: Uploads stored to local filesystem.
     * In ECS with multiple tasks, files won't be shared across containers.
     */
    public function upload(Request $request)
    {
        $request->validate(['file' => 'required|file|max:10240']);

        $file = $request->file('file');
        // STATEFUL: Storing directly to local disk
        $path = $file->store('uploads', 'local');

        // STATEFUL: Caching file metadata in local file cache
        $cacheKey = 'upload_' . md5($path);
        Cache::put($cacheKey, [
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'uploaded_at' => now()->toISOString(),
            'path' => $path,
        ], 3600);

        return response()->json([
            'message' => 'File uploaded successfully',
            'path' => $path,
        ]);
    }

    /**
     * STATEFUL: Serving files from local storage.
     * Will fail if request hits a different container than the one that stored the file.
     */
    public function download(string $filename)
    {
        $path = storage_path('app/uploads/' . $filename);

        if (!file_exists($path)) {
            abort(404, 'File not found on this server instance');
        }

        return response()->download($path);
    }

    /**
     * STATEFUL: Lists files from local storage only - partial view in multi-container setup.
     */
    public function listFiles()
    {
        $files = Storage::disk('local')->files('uploads');

        $fileList = array_map(function ($file) {
            $cacheKey = 'upload_' . md5($file);
            $meta = Cache::get($cacheKey, []);
            return [
                'path' => $file,
                'meta' => $meta,
            ];
        }, $files);

        return response()->json($fileList);
    }
}
