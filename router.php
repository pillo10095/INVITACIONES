<?php
/**
 * Router for PHP Built-in Server
 * sasinvitacion - Digital Invitations SaaS
 * Handles routing for cliente/ and admin/ directories
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
error_log("Router URI: $uri");

// Cliente routes
if (str_starts_with($uri, '/cliente/')) {
    $file = __DIR__ . '/cliente' . substr($uri, 8); // /cliente = 8 chars, then add /
    error_log("Cliente file: $file, exists: " . (is_file($file) ? 'yes' : 'no'));
    if (is_file($file)) {
        return require $file;
    }
}

// Admin routes
if (str_starts_with($uri, '/admin/')) {
    $file = __DIR__ . '/admin' . substr($uri, 6); // /admin = 6 chars, then add /
    error_log("Admin file: $file, exists: " . (is_file($file) ? 'yes' : 'no'));
    if (is_file($file)) {
        return require $file;
    }
}

// API routes
if (str_starts_with($uri, '/api/')) {
    $file = __DIR__ . '/public' . $uri;
    if (is_file($file)) {
        return require $file;
    }
}

// Public assets — serve directly with proper MIME (docroot is the project
// root, not public/, so `return false` would 404; stream the file instead)
if (str_starts_with($uri, '/assets/') || str_starts_with($uri, '/uploads/')) {
    $file = __DIR__ . '/public' . $uri;
    if (is_file($file)) {
        $mimeTypes = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon', 'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8', 'mjs' => 'application/javascript; charset=utf-8',
            'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
            'mp4' => 'video/mp4', 'pdf' => 'application/pdf',
        ];
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}

// Public PHP endpoints (login, registro, webhook, etc.)
if (str_starts_with($uri, '/public/')) {
    $file = __DIR__ . $uri;
    if (is_file($file)) {
        return require $file;
    }
}

// Default to public/index.php for frontpage (only for non-client/admin routes)
$file = __DIR__ . '/public' . $uri;
if (is_file($file)) {
    return require $file;
}

// Fallback to frontpage
return require __DIR__ . '/public/index.php';