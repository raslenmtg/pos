<?php

namespace App\\Http\\Controllers;

use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Storage;

class OfflineUploadController extends Controller
{
    /**
     * Serve a file from the persistent uploads disk.
     *
     * This route is intentionally limited to business upload files; it never
     * exposes the rest of Laravel's storage directory.
     */
    public function show(string $path)
    {
        $path = str_replace('\\\\', '/', $path);
        $segments = explode('/', $path);

        if ($path === '' || str_contains($path, "\\0") || in_array('..', $segments, true) || in_array('.', $segments, true)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $blockedExtensions = ['php', 'phtml', 'phar', 'exe', 'com', 'bat', 'cmd', 'js', 'html', 'htm', 'svg'];

        if (in_array($extension, $blockedExtensions, true)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        $basePath = realpath(uploads_path());
        $filePath = realpath($disk->path($path));

        if (! $basePath || ! $filePath || ! is_file($filePath)) {
            abort(404);
        }

        $normalizedBase = rtrim(str_replace('\\\\', '/', $basePath), '/').'/';
        $normalizedFile = str_replace('\\\\', '/', $filePath);

        if (! str_starts_with(strtolower($normalizedFile), strtolower($normalizedBase))) {
            abort(404);
        }

        return response()->file($filePath, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
