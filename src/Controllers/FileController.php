<?php

namespace Controllers;

use Core\Request;
use Core\Response;

class FileController
{
    /**
     * Allowed MIME types for serving files
     */
    protected $allowedMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',
        'application/pdf'
    ];

    /**
     * Serve uploaded files
     * GET /data/uploads/{path}
     *
     * @param Request $request Request object
     * @return Response
     */
    public function serveUploadedFile(Request $request)
    {
        $path = $request->getRouteParam('path');

        // Debug logging
        error_log("=== FileController Debug ===");
        error_log("Request path: " . $request->getPath());
        error_log("Route param 'path': " . ($path ?? 'NULL'));

        if (!$path) {
            error_log("ERROR: No path parameter found");
            return new Response('No path specified', 404);
        }

        // Sanitize path
        $path = $this->sanitizePath($path);
        error_log("Sanitized path: " . $path);

        // Construct full file path
        $filePath = APP_ROOT . '/data/uploads/' . $path;
        error_log("Full file path: " . $filePath);

        // Check file exists
        if (!file_exists($filePath) || !is_file($filePath)) {
            error_log("ERROR: File not found: " . $filePath);

            // List directory contents for debugging
            $dir = dirname($filePath);
            if (is_dir($dir)) {
                $files = scandir($dir);
                error_log("Directory contents: " . implode(', ', array_slice($files, 2)));
            }

            return new Response('File not found', 404);
        }

        // Get MIME type
        $mimeType = $this->getMimeType($filePath);
        error_log("MIME type: " . $mimeType);

        // Check allowed MIME types
        if (!in_array($mimeType, $this->allowedMimeTypes)) {
            error_log("ERROR: MIME type not allowed: " . $mimeType);
            return new Response('Forbidden file type', 403);
        }

        // Read file content
        $content = file_get_contents($filePath);
        if ($content === false) {
            error_log("ERROR: Failed to read file");
            return new Response('Failed to read file', 500);
        }

        $fileSize = strlen($content);
        error_log("File size: " . $fileSize . " bytes");

        // CORRECTION PRINCIPALE: Utiliser Response au lieu d'exit
        $headers = [
            'Content-Type' => $mimeType,
            'Content-Length' => $fileSize,
            'Cache-Control' => 'public, max-age=31536000',
            'Accept-Ranges' => 'bytes'
        ];

        error_log("Returning Response with " . $fileSize . " bytes");
        error_log("=== End FileController Debug ===");

        return new Response($content, 200, $headers);
    }

    /**
     * Sanitize file path
     */
    protected function sanitizePath($path)
    {
        $path = str_replace("\0", '', $path);
        $path = str_replace('../', '', $path);
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#/+#', '/', $path);
        $path = ltrim($path, '/');
        return $path;
    }

    /**
     * Get MIME type
     */
    protected function getMimeType($filePath)
    {
        // Try multiple methods to get MIME type
        if (function_exists('finfo_file')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($filePath);
            if ($mimeType !== false) {
                return $mimeType;
            }
        }

        // Fallback to mime_content_type
        if (function_exists('mime_content_type')) {
            $mimeType = mime_content_type($filePath);
            if ($mimeType !== false) {
                return $mimeType;
            }
        }

        // Fallback based on extension
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf'
        ];

        return $mimeTypes[$extension] ?? 'application/octet-stream';
    }
}
