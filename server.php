<?php

/*
 * Router untuk `php -S` / `php artisan serve` (Range request untuk GLB besar).
 *
 * SECURITY: path dari URL TIDAK boleh dipercaya. Dulu `file_exists(public.$uri)`
 * tanpa normalisasi membuat `/%2e%2e%2f.env` (dan file privat lain) bisa dibaca
 * siapa pun. Sekarang path di-resolve lewat bootstrap/public-file-resolver.php
 * yang memaksa hasilnya berada di dalam folder `public/`.
 */

$resolvePublicFile = require __DIR__ . '/bootstrap/public-file-resolver.php';

$uri = rawurldecode(
    (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/')
);


$filePath = $resolvePublicFile(__DIR__ . '/public', $uri);

if ($filePath !== null) {
    $isGet  = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
    $isHead = ($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD';

    if ($isGet || $isHead) {
        $mtime = filemtime($filePath);
        $size  = filesize($filePath);

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $knownMimeTypes = [
            'css' => 'text/css; charset=utf-8',
            'glb' => 'model/gltf-binary',
            'gltf' => 'model/gltf+json',
            'bin' => 'application/octet-stream',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'js' => 'application/javascript; charset=utf-8',
            'mjs' => 'application/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
        ];
        $mimeType = $knownMimeTypes[$ext] ?? (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
        $mimeType = $mimeType ?: 'application/octet-stream';

        $lastModified = gmdate('D, d M Y H:i:s', $mtime ?: time()) . ' GMT';

        $rangeHeader = $_SERVER['HTTP_RANGE'] ?? '';
        $hasRange = is_string($rangeHeader) && str_starts_with(strtolower($rangeHeader), 'bytes=');

        header('Accept-Ranges: bytes');
        header('Last-Modified: ' . $lastModified);
        header('Content-Type: ' . $mimeType);
        header('X-Content-Type-Options: nosniff');

        $etag = '"' . dechex($size) . '-' . dechex($mtime) . '"';
        header('ETag: ' . $etag);

        $protocol = $_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1';
        if (!$hasRange) {
            // ⚠️ KHUSUS METHOD HEAD: JANGAN SET Content-Length (Chromium fetch HEAD anggap
            // server akan kirim body sebesar Content-Length → close tanpa body → ERR_ABORTED).
            // Accept-Ranges + ETag + Last-Modified sudah cukup utk GLTFLoader detect range-capable server.
            if ($isGet) {
                header('Content-Length: ' . $size);
            }
            header($protocol . ' 200 OK', true, 200);
            if ($isGet) {
                readfile($filePath);
            }
            return true;
        }

        $rangeSpec = substr($rangeHeader, strlen('bytes='));
        [$rangeStart, $rangeEnd] = array_pad(explode('-', $rangeSpec, 2), 2, '');

        if ($rangeStart === '' && $rangeEnd === '') {
            header($protocol . ' 416 Range Not Satisfiable', true, 416);
            if ($isGet) {
                header('Content-Range: bytes */' . $size);
            }
            return true;
        }

        if ($rangeStart === '') {
            $suffixLen = (int) $rangeEnd;
            if ($suffixLen <= 0) {
                header($protocol . ' 416 Range Not Satisfiable', true, 416);
                if ($isGet) {
                    header('Content-Range: bytes */' . $size);
                }
                return true;
            }
            $start = max(0, $size - $suffixLen);
            $end   = $size - 1;
        } else {
            $start = (int) $rangeStart;
            $end   = ($rangeEnd === '' || $rangeEnd === null) ? ($size - 1) : (int) $rangeEnd;
        }

        if ($start > $end || $start < 0 || $end >= $size) {
            header($protocol . ' 416 Range Not Satisfiable', true, 416);
            if ($isGet) {
                header('Content-Range: bytes */' . $size);
            }
            return true;
        }

        $length = $end - $start + 1;

        // KHUSUS METHOD HEAD dengan Range request:
        // JANGAN set 206 status / Content-Range / Content-Length → Chromium fetch HEAD
        // akan ABORT jika Content-Length di-set dan tidak ada body.
        // Cukup 200 OK dengan Accept-Ranges + ETag (server capability detected).
        if (!$isGet) {
            header($protocol . ' 200 OK', true, 200);
            return true;
        }

        header($protocol . ' 206 Partial Content', true, 206);
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        header('Content-Length: ' . $length);

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            header($protocol . ' 500 Internal Server Error', true, 500);
            return true;
        }

        if ($start > 0) {
            fseek($handle, $start);
        }

        $remaining = $length;
        $chunkSize = 1024 * 1024; // 1MB chunks
        while ($remaining > 0 && !feof($handle)) {
            $readSize = min($chunkSize, $remaining);
            $data = fread($handle, $readSize);
            if ($data === false) break;
            echo $data;
            flush();
            $remaining -= strlen($data);
        }
        fclose($handle);
        return true;
    }

    return false;
}

require_once __DIR__ . '/public/index.php';
