<?php
// Alias for backward compatibility
function handleFileUpload($file, $directory = 'products', $maxSize = 134217728) {
    return handleImageUpload($file, $directory, $maxSize);
}

function handleImageUpload($file, $directory = 'products', $maxSize = 134217728) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File melebihi upload_max_filesize di php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi MAX_FILE_SIZE di form',
            UPLOAD_ERR_PARTIAL => 'File hanya sebagian terupload',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ada',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh extension',
        ];
        $errorMsg = $errors[$file['error']] ?? 'Upload error occurred.';
        return ['success' => false, 'error' => $errorMsg];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File terlalu besar. Max 128MB. File size: ' . round($file['size']/1024/1024, 2) . 'MB'];
    }

    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowed)) {
        return ['success' => false, 'error' => 'Format file tidak didukung. Hanya JPG, PNG, GIF, WEBP.'];
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . strtolower($ext);
    $uploadDir = __DIR__ . '/../uploads/' . $directory . '/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $uploadPath = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        // 🚀 SMART AUTO-COMPRESS: Compress & optimize image after upload
        $optimizeResult = smartCompressImage($uploadPath, $directory);

        if ($optimizeResult['success']) {
            // Use optimized file path
            $relativePath = $optimizeResult['path'];
            $filename = $optimizeResult['filename'];
        } else {
            // Fallback to original if optimization fails
            $relativePath = $directory . '/' . $filename;
        }

        return [
            'success' => true,
            'path' => $relativePath,
            'file_path' => $relativePath,
            'filename' => $filename,
            'optimized' => $optimizeResult['success'] ?? false,
            'original_size' => $file['size'],
            'compressed_size' => $optimizeResult['size'] ?? $file['size'],
            'savings' => $optimizeResult['savings'] ?? '0%'
        ];
    }

    return ['success' => false, 'error' => 'Gagal upload file. Check folder permissions.'];
}

/**
 * 🎯 SMART IMAGE COMPRESSION (JPEG/PNG)
 * - Resize besar images (max 1920px width)
 * - Progressive JPEG untuk faster loading
 * - AUTO-CONVERT PNG → JPEG (no transparency)
 * - Quality 85% (optimal: tajam + kecil)
 *
 * 🚀 EXTREME OPTIMIZATION:
 * - PNG with no transparency → JPEG (10x smaller!)
 * - PNG with transparency → keep PNG (compressed)
 * - Result: 6MB → 200-500KB!
 */
function smartCompressImage($sourcePath, $directory = 'products') {
    try {
        // Get image info
        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) {
            return ['success' => false, 'error' => 'Invalid image'];
        }

        list($width, $height, $type) = $imageInfo;
        $originalSize = filesize($sourcePath);

        // Load image based on type
        switch ($type) {
            case IMAGETYPE_JPEG:
                $image = @imagecreatefromjpeg($sourcePath);
                break;
            case IMAGETYPE_PNG:
                $image = @imagecreatefrompng($sourcePath);
                break;
            case IMAGETYPE_GIF:
                $image = @imagecreatefromgif($sourcePath);
                break;
            case IMAGETYPE_WEBP:
                if (function_exists('imagecreatefromwebp')) {
                    $image = @imagecreatefromwebp($sourcePath);
                } else {
                    return ['success' => false, 'error' => 'WebP not supported'];
                }
                break;
            default:
                return ['success' => false, 'error' => 'Unsupported image type'];
        }

        if (!$image) {
            return ['success' => false, 'error' => 'Failed to load image'];
        }

        // 🔥 CHECK PNG TRANSPARENCY (SMART CONVERSION)
        $hasTransparency = false;
        $convertToJPEG = false;

        if ($type == IMAGETYPE_PNG) {
            // Check if PNG has actual transparency
            $hasTransparency = false;
            for ($x = 0; $x < min($width, 100); $x += 10) {
                for ($y = 0; $y < min($height, 100); $y += 10) {
                    $rgba = imagecolorat($image, $x, $y);
                    $alpha = ($rgba & 0x7F000000) >> 24;
                    if ($alpha > 0) {
                        $hasTransparency = true;
                        break 2;
                    }
                }
            }

            // 🚀 CONVERT PNG → JPEG if no transparency (HUGE savings!)
            if (!$hasTransparency) {
                $convertToJPEG = true;
            }
        }

        // Calculate new dimensions if too large (max 1920px width/height)
        $maxDimension = 1920;
        if ($width > $maxDimension || $height > $maxDimension) {
            $ratio = min($maxDimension / $width, $maxDimension / $height);
            $newWidth = round($width * $ratio);
            $newHeight = round($height * $ratio);
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        // Create optimized image
        $optimized = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency for PNG/GIF (only if needed)
        if (($type == IMAGETYPE_PNG && $hasTransparency) || $type == IMAGETYPE_GIF) {
            imagealphablending($optimized, false);
            imagesavealpha($optimized, true);
            $transparent = imagecolorallocatealpha($optimized, 0, 0, 0, 127);
            imagefill($optimized, 0, 0, $transparent);
        } else if ($convertToJPEG) {
            // Fill with white background for PNG → JPEG conversion
            $white = imagecolorallocate($optimized, 255, 255, 255);
            imagefill($optimized, 0, 0, $white);
        }

        // High-quality resampling
        imagecopyresampled($optimized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // 🔥 SAVE: Convert PNG → JPEG if no transparency
        $success = false;
        $finalPath = $sourcePath;

        if ($convertToJPEG) {
            // Change extension .png → .jpg
            $finalPath = preg_replace('/\.png$/i', '.jpg', $sourcePath);
            // Delete old PNG file
            if ($finalPath !== $sourcePath && file_exists($sourcePath)) {
                @unlink($sourcePath);
            }
            // Save as JPEG (progressive)
            imageinterlace($optimized, true);
            $success = imagejpeg($optimized, $finalPath, 85);

        } else {
            // Save in original format
            switch ($type) {
                case IMAGETYPE_JPEG:
                case IMAGETYPE_WEBP:
                    // Progressive JPEG for faster loading
                    imageinterlace($optimized, true);
                    $success = imagejpeg($optimized, $finalPath, 85);
                    break;
                case IMAGETYPE_PNG:
                    // PNG compression level 6 (good balance)
                    $success = imagepng($optimized, $finalPath, 6);
                    break;
                case IMAGETYPE_GIF:
                    $success = imagegif($optimized, $finalPath);
                    break;
            }
        }

        imagedestroy($image);
        imagedestroy($optimized);

        if (!$success) {
            return ['success' => false, 'error' => 'Failed to save optimized image'];
        }

        $compressedSize = filesize($finalPath);
        $savings = round((($originalSize - $compressedSize) / $originalSize) * 100, 1);

        return [
            'success' => true,
            'path' => $directory . '/' . basename($finalPath),
            'filename' => basename($finalPath),
            'size' => $compressedSize,
            'original_size' => $originalSize,
            'savings' => $savings . '%',
            'format' => $convertToJPEG ? 'PNG→JPEG (optimized)' : 'optimized',
            'converted' => $convertToJPEG
        ];

    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function deleteImage($imagePath) {
    if (empty($imagePath)) return true;

    $fullPath = __DIR__ . '/../' . ltrim($imagePath, '/');
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return true;
}

function resizeImage($source, $destination, $maxWidth = 1920, $maxHeight = 1080) {
    list($width, $height, $type) = getimagesize($source);

    if ($width <= $maxWidth && $height <= $maxHeight) {
        copy($source, $destination);
        return true;
    }

    $ratio = min($maxWidth / $width, $maxHeight / $height);
    $newWidth = round($width * $ratio);
    $newHeight = round($height * $ratio);

    $newImage = imagecreatetruecolor($newWidth, $newHeight);

    switch ($type) {
        case IMAGETYPE_JPEG:
            $image = imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_PNG:
            $image = imagecreatefrompng($source);
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            break;
        case IMAGETYPE_GIF:
            $image = imagecreatefromgif($source);
            break;
        default:
            return false;
    }

    imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($newImage, $destination, 85);
            break;
        case IMAGETYPE_PNG:
            imagepng($newImage, $destination, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($newImage, $destination);
            break;
    }

    imagedestroy($image);
    imagedestroy($newImage);

    return true;
}
?>
