<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class OfflineUploadController extends Controller
{
    /**
     * Serve a file from the persistent uploads disk.
     *
     * This route is limited to business upload files and never exposes the
     * rest of Laravel's storage directory.
     */
    public function show(string $path)
    {
        $path = str_replace('\\', '/', $path);
        $segments = explode('/', $path);

        if ($path === '' || strpos($path, chr(0)) !== false || in_array('..', $segments, true) || in_array('.', $segments, true)) {
            abort(404);
        }

        // Temporary imports, generated PDF work files and backups are not
        // public upload assets and must never be served by this route.
        if (in_array(strtolower($segments[0]), ['temp', 'private', 'backups', 'logs'], true)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $blockedExtensions = ['php', 'phtml', 'phar', 'exe', 'com', 'bat', 'cmd', 'js', 'html', 'htm', 'svg'];

        if (in_array($extension, $blockedExtensions, true)) {
            abort(404);
        }

        $basePath = realpath(ensure_uploads_directory());
        $disk = Storage::disk('local');
        $filePath = realpath($disk->path($path));

        if (! $basePath || ! $filePath || ! is_file($filePath)) {
            abort(404);
        }

        $normalizedBase = rtrim(str_replace('\\', '/', $basePath), '/').'/';
        $normalizedFile = str_replace('\\', '/', $filePath);

        if (! str_starts_with(strtolower($normalizedFile), strtolower($normalizedBase))) {
            abort(404);
        }

        return response()->file($filePath, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
