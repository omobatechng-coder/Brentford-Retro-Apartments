<?php
declare(strict_types=1);

class MediaManager
{
    public const MAX_BYTES = 8 * 1024 * 1024; // 8MB
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    public static function uploadDir(): string
    {
        $dir = PUBLIC_PATH . '/uploads/media';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function getById(?int $id): ?array
    {
        if (!$id) {
            return null;
        }
        return Database::fetch('SELECT * FROM media_library WHERE id = ?', [$id]);
    }

    public static function fallback(): array
    {
        $first = Database::fetch('SELECT * FROM media_library WHERE is_visible = 1 ORDER BY id ASC LIMIT 1');
        if ($first) {
            return $first;
        }
        return [
            'id'             => 0,
            'filename'       => 'room-studio.jpg',
            'webp_filename'  => 'room-studio.webp',
            'thumb_filename' => 'thumb_room-studio.jpg',
            'alt_text'       => Settings::get('hotel_name', 'Brentford Retro Apartments'),
            'width'          => 1024,
            'height'         => 571,
            'focal_x'        => 50,
            'focal_y'        => 50,
        ];
    }

    public static function url(?int $mediaId, bool $thumb = false): string
    {
        $m = self::getById($mediaId) ?? self::fallback();
        $file = $thumb && !empty($m['thumb_filename']) ? $m['thumb_filename'] : $m['filename'];
        $fullPath = self::uploadDir() . '/' . $file;
        if (!is_file($fullPath)) {
            $fb = self::fallback();
            $file = $fb['filename'];
            $fullPath = self::uploadDir() . '/' . $file;
        }
        $ver = is_file($fullPath) ? ('?v=' . filemtime($fullPath)) : '';
        return '/uploads/media/' . rawurlencode($file) . $ver;
    }

    public static function pictureTag(
        ?int $mediaId,
        string $altOverride = '',
        string $class = '',
        bool $lazy = true,
        bool $thumb = false
    ): string {
        $m = self::getById($mediaId) ?? self::fallback();
        $file = $thumb && !empty($m['thumb_filename']) ? $m['thumb_filename'] : $m['filename'];
        $fullPath = self::uploadDir() . '/' . $file;
        if (!is_file($fullPath)) {
            $m = self::fallback();
            $file = $m['filename'];
            $fullPath = self::uploadDir() . '/' . $file;
        }
        $webpPath = (!$thumb && !empty($m['webp_filename'])) ? (self::uploadDir() . '/' . $m['webp_filename']) : '';
        $webp = ($webpPath !== '' && is_file($webpPath))
            ? '/uploads/media/' . rawurlencode($m['webp_filename']) . '?v=' . filemtime($webpPath)
            : null;
        $src   = '/uploads/media/' . rawurlencode($file) . (is_file($fullPath) ? ('?v=' . filemtime($fullPath)) : '');
        $alt   = $altOverride !== '' ? $altOverride : ($m['alt_text'] ?: ($m['title'] ?: Settings::get('hotel_name', 'Brentford Retro Apartments')));
        $fx    = (int)($m['focal_x'] ?? 50);
        $fy    = (int)($m['focal_y'] ?? 50);
        $style = "object-position: {$fx}% {$fy}%;";
        $load  = $lazy ? 'loading="lazy" decoding="async"' : 'fetchpriority="high" decoding="async"';
        $dims  = (!empty($m['width']) && !empty($m['height'])) ? sprintf('width="%d" height="%d"', (int)$m['width'], (int)$m['height']) : '';

        $html = '<picture>';
        if ($webp) {
            $html .= '<source srcset="' . e($webp) . '" type="image/webp">';
        }
        $html .= sprintf(
            '<img src="%s" alt="%s" class="%s" style="%s" %s %s>',
            e($src),
            e($alt),
            e($class),
            e($style),
            $dims,
            $load
        );
        $html .= '</picture>';
        return $html;
    }

    /**
     * Securely validate, re-encode via GD, generate WebP + Thumbnail, and save to media_library.
     */
    public static function upload(array $file, string $sectionTag = 'general', string $title = '', string $altText = ''): array
    {
        $processed = self::processUploadedFile($file);
        if (!$processed['ok']) {
            return $processed;
        }

        $origName = basename((string)($file['name'] ?? 'upload.jpg'));
        $cleanTitle = trim($title) !== '' ? trim($title) : ucwords(str_replace(['-', '_'], ' ', pathinfo($origName, PATHINFO_FILENAME)));
        $cleanAlt   = trim($altText) !== '' ? trim($altText) : $cleanTitle . ' - ' . Settings::get('hotel_name', 'Brentford Retro Apartments');

        $maxSort = (int)Database::fetchColumn('SELECT COALESCE(MAX(sort_order), 0) FROM media_library', [], 0);
        $id = Database::insert('media_library', [
            'filename'       => $processed['filename'],
            'webp_filename'  => $processed['webp_filename'],
            'thumb_filename' => $processed['thumb_filename'],
            'original_name'  => substr($origName, 0, 250),
            'mime_type'      => $processed['mime'],
            'file_size'      => $processed['size'],
            'width'          => $processed['width'],
            'height'         => $processed['height'],
            'title'          => $cleanTitle,
            'alt_text'       => $cleanAlt,
            'section_tag'    => $sectionTag,
            'focal_x'        => 50,
            'focal_y'        => 50,
            'is_visible'     => 1,
            'sort_order'     => $maxSort + 1,
            'uploaded_by'    => Auth::id() ?: null,
        ]);

        Logger::activity('media_uploaded', 'media', $id, "Uploaded {$cleanTitle} ({$sectionTag})");
        return ['ok' => true, 'id' => $id, 'media' => self::getById($id)];
    }

    /**
     * Replace an existing media item's image file IN PLACE - preserves media_id so every
     * hero slide, room gallery, café item, or banner automatically shows the new photo!
     */
    public static function replace(int $mediaId, array $file): array
    {
        $existing = self::getById($mediaId);
        if (!$existing) {
            return ['ok' => false, 'error' => 'Media item not found.'];
        }
        $processed = self::processUploadedFile($file);
        if (!$processed['ok']) {
            return $processed;
        }

        $dir = self::uploadDir();
        // Remove old physical files safely
        foreach (['filename', 'webp_filename', 'thumb_filename'] as $col) {
            if (!empty($existing[$col]) && is_file($dir . '/' . $existing[$col])) {
                @unlink($dir . '/' . $existing[$col]);
            }
        }

        Database::update('media_library', [
            'filename'       => $processed['filename'],
            'webp_filename'  => $processed['webp_filename'],
            'thumb_filename' => $processed['thumb_filename'],
            'original_name'  => substr(basename((string)($file['name'] ?? 'replaced.jpg')), 0, 250),
            'mime_type'      => $processed['mime'],
            'file_size'      => $processed['size'],
            'width'          => $processed['width'],
            'height'         => $processed['height'],
        ], 'id = ?', [$mediaId]);

        Logger::activity('media_replaced', 'media', $mediaId, "Replaced media file #{$mediaId} in place");
        return ['ok' => true, 'id' => $mediaId, 'media' => self::getById($mediaId)];
    }

    /**
     * Safely delete a media item without causing broken images anywhere on the site.
     */
    public static function delete(int $mediaId): array
    {
        $existing = self::getById($mediaId);
        if (!$existing) {
            return ['ok' => false, 'error' => 'Media record not found.'];
        }

        $totalMedia = (int)Database::fetchColumn('SELECT COUNT(*) FROM media_library', [], 0);
        if ($totalMedia <= 1) {
            return ['ok' => false, 'error' => 'Cannot delete the last remaining image in the Media Library. Upload a replacement first.'];
        }

        Database::transaction(function () use ($mediaId): void {
            // Reassign room primary_media_id if this photo was primary
            $affectedRooms = Database::fetchAll('SELECT id FROM room_categories WHERE primary_media_id = ?', [$mediaId]);
            Database::delete('room_photos', 'media_id = ?', [$mediaId]);
            foreach ($affectedRooms as $r) {
                $nextPhoto = Database::fetchColumn(
                    'SELECT media_id FROM room_photos WHERE category_id = ? ORDER BY sort_order ASC LIMIT 1',
                    [$r['id']]
                );
                Database::update('room_categories', ['primary_media_id' => $nextPhoto ?: null], 'id = ?', [$r['id']]);
            }

            Database::delete('media_library', 'id = ?', [$mediaId]);
        });

        $dir = self::uploadDir();
        foreach (['filename', 'webp_filename', 'thumb_filename'] as $col) {
            if (!empty($existing[$col]) && is_file($dir . '/' . $existing[$col])) {
                @unlink($dir . '/' . $existing[$col]);
            }
        }

        Logger::activity('media_deleted', 'media', $mediaId, "Deleted media item: {$existing['title']}");
        return ['ok' => true];
    }

    private static function processUploadedFile(array $file): array
    {
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorMessage((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'Image file must be between 1 byte and 8 MB.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'error' => 'Unsupported image format. Allowed: JPG, PNG, WebP, GIF.'];
        }

        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return ['ok' => false, 'error' => 'File is not a valid image.'];
        }

        $srcImg = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png'  => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
            'image/gif'  => @imagecreatefromgif($file['tmp_name']),
            default      => false,
        };
        if (!$srcImg) {
            return ['ok' => false, 'error' => 'Unable to process image safely via GD.'];
        }

        $w = imagesx($srcImg);
        $h = imagesy($srcImg);
        $maxW = 1920;
        if ($w > $maxW) {
            $nw = $maxW;
            $nh = (int)round($h * ($maxW / $w));
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $srcImg, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($srcImg);
            $srcImg = $resized;
            $w = $nw;
            $h = $nh;
        }

        $dir  = self::uploadDir();
        $base = 'bra_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5));
        $ext  = self::ALLOWED_MIMES[$mime] === 'png' ? 'png' : 'jpg';
        $mainFile = $base . '.' . $ext;
        $mainPath = $dir . '/' . $mainFile;

        if ($ext === 'png') {
            imagealphablending($srcImg, false);
            imagesavealpha($srcImg, true);
            imagepng($srcImg, $mainPath, 7);
            $savedMime = 'image/png';
        } else {
            // Flatten transparency on cream white if converting from gif/webp to jpg
            $bg = imagecreatetruecolor($w, $h);
            $cream = imagecolorallocate($bg, 251, 247, 238);
            imagefill($bg, 0, 0, $cream);
            imagecopy($bg, $srcImg, 0, 0, 0, 0, $w, $h);
            imagejpeg($bg, $mainPath, 85);
            imagedestroy($bg);
            $savedMime = 'image/jpeg';
        }

        // Generate WebP variant for Core Web Vitals
        $webpFile = null;
        if (function_exists('imagewebp')) {
            $webpFile = $base . '.webp';
            @imagewebp($srcImg, $dir . '/' . $webpFile, 82);
        }

        // Generate 480px Thumbnail
        $tw = min(480, $w);
        $th = (int)max(1, round($h * ($tw / max(1, $w))));
        $thumbImg = imagecreatetruecolor($tw, $th);
        $cream = imagecolorallocate($thumbImg, 251, 247, 238);
        imagefill($thumbImg, 0, 0, $cream);
        imagecopyresampled($thumbImg, $srcImg, 0, 0, 0, 0, $tw, $th, $w, $h);
        $thumbFile = 'thumb_' . $base . '.jpg';
        imagejpeg($thumbImg, $dir . '/' . $thumbFile, 80);

        imagedestroy($thumbImg);
        imagedestroy($srcImg);

        return [
            'ok'             => true,
            'filename'       => $mainFile,
            'webp_filename'  => $webpFile,
            'thumb_filename' => $thumbFile,
            'mime'           => $savedMime,
            'size'           => (int)@filesize($mainPath),
            'width'          => $w,
            'height'         => $h,
        ];
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded image exceeds the maximum file size limit (8 MB).',
            UPLOAD_ERR_PARTIAL => 'Image upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No image file was selected.',
            default            => 'Upload failed due to a server error.',
        };
    }
}
