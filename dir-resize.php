<?php
/**
 * Dynamic Image Resize - Standalone Handler
 * 
 * This file should be saved as: wp-content/dir-resize.php
 * 
 * Then add this to your .htaccess BEFORE WordPress rules:
 * 
 * # Dynamic Image Resize
 * RewriteCond %{REQUEST_URI} ^/wp-content/uploads/.*\.(jpg|jpeg|png|gif|webp)$ [NC]
 * RewriteCond %{QUERY_STRING} width=[0-9]+
 * RewriteCond %{QUERY_STRING} height=[0-9]+
 * RewriteRule .* wp-content/dir-resize.php [L]
 */

// Only process if we have width and height
if (!isset($_GET['width'], $_GET['height'])) {
    http_response_code(400);
    die('Missing width or height parameter');
}

// Get parameters
$width = (int) $_GET['width'];
$height = (int) $_GET['height'];
$focal_x = isset($_GET['focal_x']) ? min(100, max(0, (float) $_GET['focal_x'])) : 50;
$focal_y = isset($_GET['focal_y']) ? min(100, max(0, (float) $_GET['focal_y'])) : 50;

// Validate dimensions
if ($width <= 0 || $height <= 0 || $width > 4000 || $height > 4000) {
    http_response_code(400);
    die('Invalid dimensions');
}

// Get the image path from REQUEST_URI
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Security: Only allow uploads directory
if (strpos($path, '/wp-content/uploads/') === false) {
    http_response_code(403);
    die('Invalid path');
}

// Build the full file path
$doc_root = $_SERVER['DOCUMENT_ROOT'];
$image_path = $doc_root . $path;

// Security: Prevent directory traversal
$real_path = realpath($image_path);
$uploads_path = realpath($doc_root . '/wp-content/uploads');

if ($real_path === false || strpos($real_path, $uploads_path) !== 0) {
    http_response_code(403);
    die('Access denied');
}

// Check if file exists
if (!file_exists($real_path)) {
    http_response_code(404);
    die('Image not found');
}

// Check file type
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$mime_type = mime_content_type($real_path);

if (!in_array($mime_type, $allowed_types)) {
    http_response_code(400);
    die('Invalid file type');
}

// Generate cache key
$cache_key = 'dir_' . md5($real_path . $width . $height . $focal_x . $focal_y . filemtime($real_path));

// Try to load WordPress for transient cache
$wp_loaded = false;
$wp_load_path = dirname(dirname(dirname(__FILE__))) . '/wp-load.php';
if (file_exists($wp_load_path)) {
    require_once($wp_load_path);
    $wp_loaded = true;
    
    // Try cache
    $cached = get_transient($cache_key);
    if ($cached !== false) {
        header('Content-Type: ' . $mime_type);
        header('Cache-Control: public, max-age=2592000');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 2592000) . ' GMT');
        header('Content-Length: ' . strlen($cached));
        echo $cached;
        exit;
    }
}

// No cache, process image
if (!class_exists('WP_Image_Editor')) {
    if ($wp_loaded) {
        require_once(ABSPATH . 'wp-includes/class-wp-image-editor.php');
        require_once(ABSPATH . 'wp-includes/class-wp-image-editor-imagick.php');
        require_once(ABSPATH . 'wp-includes/class-wp-image-editor-gd.php');
    } else {
        // Fallback to GD if WordPress not loaded
        if (!extension_loaded('gd')) {
            http_response_code(500);
            die('Image processing not available');
        }
    }
}

// Create image editor
if ($wp_loaded && function_exists('wp_get_image_editor')) {
    $editor = wp_get_image_editor($real_path);
    if (is_wp_error($editor)) {
        http_response_code(500);
        die('Error creating image editor: ' . $editor->get_error_message());
    }
} else {
    // Fallback to basic GD processing
    $editor = process_with_gd($real_path, $width, $height, $focal_x, $focal_y, $mime_type);
    exit;
}

// Get original size
$original_size = $editor->get_size();
$orig_width = $original_size['width'];
$orig_height = $original_size['height'];

// Calculate crop with focal point
$target_ratio = $width / $height;
$orig_ratio = $orig_width / $orig_height;

if ($orig_ratio > $target_ratio) {
    $crop_height = $orig_height;
    $crop_width = $orig_height * $target_ratio;
} else {
    $crop_width = $orig_width;
    $crop_height = $orig_width / $target_ratio;
}

// Calculate focal point position
$focal_x_px = ($focal_x / 100) * $orig_width;
$focal_y_px = ($focal_y / 100) * $orig_height;

// Calculate crop position
$crop_x = $focal_x_px - ($crop_width / 2);
$crop_y = $focal_y_px - ($crop_height / 2);

// Clamp to boundaries
$crop_x = max(0, min($crop_x, $orig_width - $crop_width));
$crop_y = max(0, min($crop_y, $orig_height - $crop_height));

// Apply crop
$crop_result = $editor->crop(
    round($crop_x),
    round($crop_y),
    round($crop_width),
    round($crop_height),
    $width,
    $height
);

if (is_wp_error($crop_result)) {
    http_response_code(500);
    die('Error cropping image: ' . $crop_result->get_error_message());
}

// Set quality
$editor->set_quality(100);

// Get image data
ob_start();
$stream_result = $editor->stream($mime_type);
$image_data = ob_get_clean();

if (is_wp_error($stream_result)) {
    http_response_code(500);
    die('Error generating image: ' . $stream_result->get_error_message());
}

// Cache it
if ($wp_loaded) {
    set_transient($cache_key, $image_data, 30 * DAY_IN_SECONDS);
}

// Output
header('Content-Type: ' . $mime_type);
header('Cache-Control: public, max-age=2592000');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 2592000) . ' GMT');
header('Content-Length: ' . strlen($image_data));
echo $image_data;
exit;

/**
 * Fallback GD processing
 */
function process_with_gd($image_path, $width, $height, $focal_x, $focal_y, $mime_type) {
    // Load image
    switch ($mime_type) {
        case 'image/jpeg':
        case 'image/jpg':
            $source = imagecreatefromjpeg($image_path);
            break;
        case 'image/png':
            $source = imagecreatefrompng($image_path);
            break;
        case 'image/gif':
            $source = imagecreatefromgif($image_path);
            break;
        case 'image/webp':
            $source = imagecreatefromwebp($image_path);
            break;
        default:
            http_response_code(400);
            die('Unsupported image type');
    }
    
    if (!$source) {
        http_response_code(500);
        die('Failed to load image');
    }
    
    $orig_width = imagesx($source);
    $orig_height = imagesy($source);
    
    // Calculate crop
    $target_ratio = $width / $height;
    $orig_ratio = $orig_width / $orig_height;
    
    if ($orig_ratio > $target_ratio) {
        $crop_height = $orig_height;
        $crop_width = $orig_height * $target_ratio;
    } else {
        $crop_width = $orig_width;
        $crop_height = $orig_width / $target_ratio;
    }
    
    $focal_x_px = ($focal_x / 100) * $orig_width;
    $focal_y_px = ($focal_y / 100) * $orig_height;
    
    $crop_x = $focal_x_px - ($crop_width / 2);
    $crop_y = $focal_y_px - ($crop_height / 2);
    
    $crop_x = max(0, min($crop_x, $orig_width - $crop_width));
    $crop_y = max(0, min($crop_y, $orig_height - $crop_height));
    
    // Create new image
    $dest = imagecreatetruecolor($width, $height);
    
    // Preserve transparency for PNG/GIF
    if ($mime_type === 'image/png' || $mime_type === 'image/gif') {
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
    }
    
    // Resample
    imagecopyresampled(
        $dest, $source,
        0, 0,
        round($crop_x), round($crop_y),
        $width, $height,
        round($crop_width), round($crop_height)
    );
    
    // Output
    header('Content-Type: ' . $mime_type);
    header('Cache-Control: public, max-age=2592000');
    
    switch ($mime_type) {
        case 'image/jpeg':
        case 'image/jpg':
            imagejpeg($dest, null, 100);
            break;
        case 'image/png':
            imagepng($dest, null, 0);
            break;
        case 'image/gif':
            imagegif($dest);
            break;
        case 'image/webp':
            imagewebp($dest, null, 100);
            break;
    }
    
    imagedestroy($source);
    imagedestroy($dest);
    exit;
}
