<?php

namespace Core\Classes;

use Exception;

class Upload
{
    private $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
    private $maxSize = 10485760; // 10MB
    private $uploadPath = 'public/uploads/';
    private $errors = [];
    
    public function __construct()
    {
        $this->maxSize = $_ENV['MAX_UPLOAD_SIZE'] ?? 10485760;
        $allowedTypes = $_ENV['ALLOWED_FILE_TYPES'] ?? 'jpg,jpeg,png,pdf,doc,docx,xls,xlsx';
        $this->allowedTypes = explode(',', $allowedTypes);
    }
    
    public function handle($file, $path = null, $options = [])
    {
        $this->errors = [];
        
        if (!$this->isValidUpload($file)) {
            return false;
        }
        
        $path = $path ?: $this->uploadPath;
        $filename = $this->generateFilename($file, $options);
        $fullPath = $this->ensureUploadPath($path);
        $destination = $fullPath . '/' . $filename;
        
        if ($this->moveUploadedFile($file, $destination)) {
            $result = [
                'success' => true,
                'filename' => $filename,
                'path' => $path . '/' . $filename,
                'full_path' => $destination,
                'size' => $file['size'],
                'type' => $file['type'],
                'original_name' => $file['name'],
            ];
            
            // Process image if it's an image file
            if ($this->isImage($file)) {
                $result = array_merge($result, $this->processImage($destination, $options));
            }
            
            Logger::info('File uploaded successfully', $result);
            
            return $result;
        }
        
        return false;
    }
    
    private function isValidUpload($file)
    {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $this->errors[] = 'No file was uploaded';
            return false;
        }
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->getUploadErrorMessage($file['error']);
            return false;
        }
        
        // Check file size
        if ($file['size'] > $this->maxSize) {
            $this->errors[] = 'File size exceeds maximum allowed size';
            return false;
        }
        
        // Check file type
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedTypes)) {
            $this->errors[] = 'File type not allowed';
            return false;
        }
        
        // Validate file content (security check)
        if (!$this->validateFileContent($file)) {
            $this->errors[] = 'File content validation failed';
            return false;
        }
        
        return true;
    }
    
    private function validateFileContent($file)
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        $allowedMimes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xls' => ['application/vnd.ms-excel'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ];
        
        if (isset($allowedMimes[$extension])) {
            return in_array($mimeType, $allowedMimes[$extension]);
        }
        
        return false;
    }
    
    private function getUploadErrorMessage($error)
    {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds the upload_max_filesize directive',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds the MAX_FILE_SIZE directive',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension',
        ];
        
        return $messages[$error] ?? 'Unknown upload error';
    }
    
    private function generateFilename($file, $options = [])
    {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (isset($options['filename'])) {
            return $options['filename'] . '.' . $extension;
        }
        
        if (isset($options['keep_original']) && $options['keep_original']) {
            return $this->sanitizeFilename($file['name']);
        }
        
        // Generate unique filename
        $timestamp = date('Y-m-d-H-i-s');
        $random = bin2hex(random_bytes(8));
        
        return $timestamp . '_' . $random . '.' . $extension;
    }
    
    private function sanitizeFilename($filename)
    {
        // Remove special characters and spaces
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        $filename = preg_replace('/_+/', '_', $filename);
        return trim($filename, '_');
    }
    
    private function ensureUploadPath($path)
    {
        $fullPath = rtrim($path, '/');
        
        if (!is_dir($fullPath)) {
            mkdir($fullPath, 0755, true);
        }
        
        return $fullPath;
    }
    
    private function moveUploadedFile($file, $destination)
    {
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            chmod($destination, 0644);
            return true;
        }
        
        $this->errors[] = 'Failed to move uploaded file';
        return false;
    }
    
    private function isImage($file)
    {
        $imageTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        return in_array($extension, $imageTypes);
    }
    
    private function processImage($imagePath, $options = [])
    {
        $result = [];
        
        // Generate thumbnails if requested
        if (isset($options['thumbnails']) && $options['thumbnails']) {
            $result['thumbnails'] = $this->generateThumbnails($imagePath, $options);
        }
        
        // Resize image if requested
        if (isset($options['resize'])) {
            $result['resized'] = $this->resizeImage($imagePath, $options['resize']);
        }
        
        // Optimize image
        if (isset($options['optimize']) && $options['optimize']) {
            $this->optimizeImage($imagePath);
        }
        
        return $result;
    }
    
    private function generateThumbnails($imagePath, $options)
    {
        $thumbnails = [];
        $sizes = $options['thumbnail_sizes'] ?? [
            'small' => [150, 150],
            'medium' => [300, 300],
            'large' => [600, 600],
        ];
        
        foreach ($sizes as $name => $size) {
            $thumbnailPath = $this->createThumbnail($imagePath, $size[0], $size[1], $name);
            if ($thumbnailPath) {
                $thumbnails[$name] = $thumbnailPath;
            }
        }
        
        return $thumbnails;
    }
    
    private function createThumbnail($imagePath, $width, $height, $suffix)
    {
        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) {
            return false;
        }
        
        $originalWidth = $imageInfo[0];
        $originalHeight = $imageInfo[1];
        $imageType = $imageInfo[2];
        
        // Calculate dimensions maintaining aspect ratio
        $ratio = min($width / $originalWidth, $height / $originalHeight);
        $newWidth = $originalWidth * $ratio;
        $newHeight = $originalHeight * $ratio;
        
        // Create image resources
        $originalImage = $this->createImageFromType($imagePath, $imageType);
        if (!$originalImage) {
            return false;
        }
        
        $thumbnail = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG and GIF
        if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
            imagecolortransparent($thumbnail, imagecolorallocatealpha($thumbnail, 0, 0, 0, 127));
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
        }
        
        // Resize image
        imagecopyresampled(
            $thumbnail, $originalImage,
            0, 0, 0, 0,
            $newWidth, $newHeight,
            $originalWidth, $originalHeight
        );
        
        // Generate thumbnail filename
        $pathInfo = pathinfo($imagePath);
        $thumbnailPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_' . $suffix . '.' . $pathInfo['extension'];
        
        // Save thumbnail
        $success = $this->saveImageByType($thumbnail, $thumbnailPath, $imageType);
        
        // Clean up memory
        imagedestroy($originalImage);
        imagedestroy($thumbnail);
        
        return $success ? $thumbnailPath : false;
    }
    
    private function createImageFromType($imagePath, $imageType)
    {
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($imagePath);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($imagePath);
            case IMAGETYPE_GIF:
                return imagecreatefromgif($imagePath);
            case IMAGETYPE_WEBP:
                return imagecreatefromwebp($imagePath);
            default:
                return false;
        }
    }
    
    private function saveImageByType($image, $path, $imageType, $quality = 85)
    {
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                return imagejpeg($image, $path, $quality);
            case IMAGETYPE_PNG:
                return imagepng($image, $path, 9);
            case IMAGETYPE_GIF:
                return imagegif($image, $path);
            case IMAGETYPE_WEBP:
                return imagewebp($image, $path, $quality);
            default:
                return false;
        }
    }
    
    private function resizeImage($imagePath, $dimensions)
    {
        $width = $dimensions['width'] ?? 800;
        $height = $dimensions['height'] ?? 600;
        
        return $this->createThumbnail($imagePath, $width, $height, 'resized');
    }
    
    private function optimizeImage($imagePath)
    {
        // Basic image optimization
        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) {
            return false;
        }
        
        $imageType = $imageInfo[2];
        
        if ($imageType == IMAGETYPE_JPEG) {
            $image = imagecreatefromjpeg($imagePath);
            imagejpeg($image, $imagePath, 85); // Optimize JPEG quality
            imagedestroy($image);
        }
        
        return true;
    }
    
    public function handleMultiple($files, $path = null, $options = [])
    {
        $results = [];
        
        // Normalize file array structure
        $normalizedFiles = $this->normalizeFileArray($files);
        
        foreach ($normalizedFiles as $index => $file) {
            $result = $this->handle($file, $path, $options);
            if ($result) {
                $results[] = $result;
            }
        }
        
        return $results;
    }
    
    private function normalizeFileArray($files)
    {
        $normalized = [];
        
        if (isset($files['name']) && is_array($files['name'])) {
            // Multiple files with same input name
            foreach ($files['name'] as $index => $name) {
                $normalized[] = [
                    'name' => $files['name'][$index],
                    'type' => $files['type'][$index],
                    'tmp_name' => $files['tmp_name'][$index],
                    'error' => $files['error'][$index],
                    'size' => $files['size'][$index],
                ];
            }
        } else {
            // Single file or array of files
            $normalized = is_array($files) ? $files : [$files];
        }
        
        return $normalized;
    }
    
    public function setAllowedTypes($types)
    {
        $this->allowedTypes = is_array($types) ? $types : explode(',', $types);
        return $this;
    }
    
    public function setMaxSize($size)
    {
        $this->maxSize = $size;
        return $this;
    }
    
    public function setUploadPath($path)
    {
        $this->uploadPath = $path;
        return $this;
    }
    
    public function getErrors()
    {
        return $this->errors;
    }
    
    public function hasErrors()
    {
        return !empty($this->errors);
    }
    
    public function delete($filePath)
    {
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        
        return false;
    }
    
    public function getFileInfo($filePath)
    {
        if (!file_exists($filePath)) {
            return false;
        }
        
        return [
            'name' => basename($filePath),
            'size' => filesize($filePath),
            'type' => mime_content_type($filePath),
            'modified' => filemtime($filePath),
            'extension' => pathinfo($filePath, PATHINFO_EXTENSION),
            'readable' => is_readable($filePath),
            'writable' => is_writable($filePath),
        ];
    }
    
    public function validateImage($file, $minWidth = null, $minHeight = null, $maxWidth = null, $maxHeight = null)
    {
        if (!$this->isImage($file)) {
            $this->errors[] = 'File is not a valid image';
            return false;
        }
        
        $imageInfo = getimagesize($file['tmp_name']);
        if (!$imageInfo) {
            $this->errors[] = 'Unable to read image dimensions';
            return false;
        }
        
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        
        if ($minWidth && $width < $minWidth) {
            $this->errors[] = "Image width must be at least {$minWidth}px";
            return false;
        }
        
        if ($minHeight && $height < $minHeight) {
            $this->errors[] = "Image height must be at least {$minHeight}px";
            return false;
        }
        
        if ($maxWidth && $width > $maxWidth) {
            $this->errors[] = "Image width must not exceed {$maxWidth}px";
            return false;
        }
        
        if ($maxHeight && $height > $maxHeight) {
            $this->errors[] = "Image height must not exceed {$maxHeight}px";
            return false;
        }
        
        return true;
    }
    
    public function crop($imagePath, $x, $y, $width, $height, $outputPath = null)
    {
        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) {
            return false;
        }
        
        $imageType = $imageInfo[2];
        $originalImage = $this->createImageFromType($imagePath, $imageType);
        
        if (!$originalImage) {
            return false;
        }
        
        $croppedImage = imagecreatetruecolor($width, $height);
        
        // Preserve transparency
        if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
            imagecolortransparent($croppedImage, imagecolorallocatealpha($croppedImage, 0, 0, 0, 127));
            imagealphablending($croppedImage, false);
            imagesavealpha($croppedImage, true);
        }
        
        imagecopyresampled(
            $croppedImage, $originalImage,
            0, 0, $x, $y,
            $width, $height, $width, $height
        );
        
        $outputPath = $outputPath ?: $imagePath;
        $success = $this->saveImageByType($croppedImage, $outputPath, $imageType);
        
        imagedestroy($originalImage);
        imagedestroy($croppedImage);
        
        return $success;
    }
    
    public function watermark($imagePath, $watermarkPath, $position = 'bottom-right', $opacity = 50)
    {
        $imageInfo = getimagesize($imagePath);
        $watermarkInfo = getimagesize($watermarkPath);
        
        if (!$imageInfo || !$watermarkInfo) {
            return false;
        }
        
        $image = $this->createImageFromType($imagePath, $imageInfo[2]);
        $watermark = $this->createImageFromType($watermarkPath, $watermarkInfo[2]);
        
        if (!$image || !$watermark) {
            return false;
        }
        
        // Calculate position
        $imageWidth = $imageInfo[0];
        $imageHeight = $imageInfo[1];
        $watermarkWidth = $watermarkInfo[0];
        $watermarkHeight = $watermarkInfo[1];
        
        [$x, $y] = $this->calculateWatermarkPosition(
            $position, $imageWidth, $imageHeight, $watermarkWidth, $watermarkHeight
        );
        
        // Apply watermark
        imagecopymerge(
            $image, $watermark,
            $x, $y, 0, 0,
            $watermarkWidth, $watermarkHeight,
            $opacity
        );
        
        $success = $this->saveImageByType($image, $imagePath, $imageInfo[2]);
        
        imagedestroy($image);
        imagedestroy($watermark);
        
        return $success;
    }
    
    private function calculateWatermarkPosition($position, $imageWidth, $imageHeight, $watermarkWidth, $watermarkHeight)
    {
        $margin = 10;
        
        switch ($position) {
            case 'top-left':
                return [$margin, $margin];
            case 'top-right':
                return [$imageWidth - $watermarkWidth - $margin, $margin];
            case 'bottom-left':
                return [$margin, $imageHeight - $watermarkHeight - $margin];
            case 'bottom-right':
                return [$imageWidth - $watermarkWidth - $margin, $imageHeight - $watermarkHeight - $margin];
            case 'center':
                return [
                    ($imageWidth - $watermarkWidth) / 2,
                    ($imageHeight - $watermarkHeight) / 2
                ];
            default:
                return [$imageWidth - $watermarkWidth - $margin, $imageHeight - $watermarkHeight - $margin];
        }
    }
    
    public function base64Upload($base64Data, $path = null, $filename = null)
    {
        // Extract file data from base64
        if (preg_match('/^data:([^;]+);base64,(.+)$/', $base64Data, $matches)) {
            $mimeType = $matches[1];
            $data = base64_decode($matches[2]);
            
            if ($data === false) {
                $this->errors[] = 'Invalid base64 data';
                return false;
            }
            
            // Determine file extension from MIME type
            $extension = $this->getExtensionFromMimeType($mimeType);
            if (!$extension) {
                $this->errors[] = 'Unsupported file type';
                return false;
            }
            
            // Generate filename
            $filename = $filename ?: (date('Y-m-d-H-i-s') . '_' . bin2hex(random_bytes(4)) . '.' . $extension);
            $path = $path ?: $this->uploadPath;
            $fullPath = $this->ensureUploadPath($path);
            $destination = $fullPath . '/' . $filename;
            
            // Save file
            if (file_put_contents($destination, $data)) {
                return [
                    'success' => true,
                    'filename' => $filename,
                    'path' => $path . '/' . $filename,
                    'full_path' => $destination,
                    'size' => strlen($data),
                    'type' => $mimeType,
                ];
            }
        }
        
        $this->errors[] = 'Failed to process base64 upload';
        return false;
    }
    
    private function getExtensionFromMimeType($mimeType)
    {
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        ];
        
        return $mimeMap[$mimeType] ?? null;
    }
    
    public function cleanup($directory, $olderThan = 86400)
    {
        $files = glob($directory . '/*');
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (is_file($file) && (time() - filemtime($file)) > $olderThan) {
                if (unlink($file)) {
                    $cleaned++;
                }
            }
        }
        
        return $cleaned;
    }
}