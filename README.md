# Dynamic Image Resize

A WordPress plugin that dynamically resizes images on-the-fly with high-quality output using URL query parameters.

## Features

- **On-the-fly Image Resizing**: Resize images dynamically by adding width and height parameters to image URLs
- **Focal Point Support**: Control which part of the image to focus on when cropping
- **High-Quality Output**: Uses maximum quality settings (100) for both ImageMagick and GD
- **Smart Caching**: Caches resized images for 30 days to improve performance
- **Security**: Prevents directory traversal and validates file types
- **Performance**: Prefers ImageMagick over GD for better quality and performance
- **Caching Headers**: Sets proper browser caching headers for optimized delivery

## Installation

1. Upload the `dynamic-image-resize` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. That's it! No configuration needed.

## Usage

Simply add `width` and `height` query parameters to any image URL in your uploads directory:

```
Original image:
https://example.com/wp-content/uploads/2024/11/my-image.jpg

Resized to 800x600:
https://example.com/wp-content/uploads/2024/11/my-image.jpg?width=800&height=600

Resized with focal point (focus on top-left):
https://example.com/wp-content/uploads/2024/11/my-image.jpg?width=800&height=600&focal_x=25&focal_y=25

Resized with focal point (focus on bottom-right):
https://example.com/wp-content/uploads/2024/11/my-image.jpg?width=400&height=300&focal_x=75&focal_y=75
```

### Focal Point Parameters

- `focal_x`: Horizontal focal point (0-100, where 0 = left, 50 = center, 100 = right)
- `focal_y`: Vertical focal point (0-100, where 0 = top, 50 = center, 100 = bottom)
- Default: Both are 50 (center) if not specified

### Example in HTML

```html
<img src="/wp-content/uploads/2024/11/photo.jpg?width=600&height=400" alt="Resized Photo">
```

### Example in PHP/WordPress

```php
$image_url = wp_get_attachment_url($attachment_id);

// Basic resize
$resized_url = add_query_arg([
    'width' => 800,
    'height' => 600
], $image_url);

// With focal point (focus on face in upper-left area)
$resized_url = add_query_arg([
    'width' => 800,
    'height' => 600,
    'focal_x' => 30,
    'focal_y' => 20
], $image_url);

echo '<img src="' . esc_url($resized_url) . '" alt="Resized Image">';

// Or use helper functions
$url = dir_get_attachment_image_url($attachment_id, 800, 600, 30, 20);
echo '<img src="' . esc_url($url) . '" alt="Resized Image">';
```

### Setting Focal Points

```php
// Set focal point for an attachment (saved as post meta)
dir_set_focal_point($attachment_id, 35, 25); // Focus on upper-left area

// Get attachment image - automatically uses saved focal point
echo dir_get_attachment_image($attachment_id, 800, 600);

// Override saved focal point
echo dir_get_attachment_image($attachment_id, 800, 600, [], 50, 50);

// Get focal point data
$focal = dir_get_focal_point($attachment_id);
// Returns: ['x' => 35, 'y' => 25]

// Delete focal point
dir_delete_focal_point($attachment_id);
```

## Technical Details

### Supported Image Formats

- JPEG/JPG
- PNG
- GIF
- WebP

### Image Quality

- Default quality: **100** (maximum)
- Uses ImageMagick when available for best quality
- Falls back to GD library if ImageMagick is not available

### Caching

- Resized images are cached as WordPress transients for 30 days
- Cache key is based on: image path, dimensions, and file modification time
- Proper browser caching headers (30 days) for optimal performance

### Security Features

- **Path Validation**: Prevents directory traversal attacks
- **File Type Checking**: Only allows image MIME types
- **Dimension Limits**: Maximum 4000x4000 pixels (configurable)
- **Upload Directory Only**: Only processes images in wp-content/uploads

### Performance Considerations

1. **First Request**: Image is processed and cached
2. **Subsequent Requests**: Served from cache (very fast)
3. **Browser Caching**: 30-day cache headers reduce server requests
4. **Automatic Cleanup**: Cache is cleared on plugin deactivation

## Customization

### Modify Maximum Dimensions

Edit the plugin file and change the `$max_dimensions` property:

```php
private $max_dimensions = [
    'width' => 4000,
    'height' => 4000
];
```

### Modify Image Quality

Change the `$image_quality` property:

```php
private $image_quality = 100; // 1-100
```

### Modify Cache Duration

In the `cache_image` method, change the transient expiration:

```php
// Cache for 7 days instead of 30
set_transient($key, $data, 60 * 60 * 24 * 7);
```

## Filters and Hooks

The plugin uses standard WordPress image filters:

- `jpeg_quality` - Set JPEG quality
- `wp_editor_set_quality` - Set editor quality
- `wp_image_editors` - Set preferred image editor order

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- GD Library or ImageMagick (ImageMagick recommended)

## FAQ

### Q: Does this work with external CDN images?
A: No, the plugin only works with images in your WordPress uploads directory.

### Q: What happens if ImageMagick is not installed?
A: The plugin automatically falls back to GD library.

### Q: Can I use this for responsive images?
A: Yes! Perfect for generating different sizes for responsive design.

### Q: Does it support crop?
A: Yes, images are cropped to maintain the exact dimensions specified.

### Q: Will this slow down my site?
A: First request processes the image, but subsequent requests are served from cache. Browser caching also helps.

### Q: How do I clear the cache?
A: Deactivate and reactivate the plugin, or delete transients with prefix `dir_`

## Changelog

### 1.0.0
- Initial release
- Dynamic image resizing with query parameters
- High-quality output with ImageMagick/GD
- Smart caching system
- Security features

## License

GPL v2 or later

## Author

Seriived

## Support

For support, please open an issue on GitHub or contact the plugin author.
