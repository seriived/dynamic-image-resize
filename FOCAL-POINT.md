# Focal Point Feature Guide

## Overview

The focal point feature allows you to control which part of an image remains visible when it's cropped to different dimensions. This is especially useful for:

- Portrait photos where faces should remain centered
- Product images where the main subject needs to stay visible
- Hero images with specific focal areas
- Responsive designs with different aspect ratios

## How It Works

Focal points are specified as percentages (0-100) on both X and Y axes:

- **X axis (focal_x)**: 0 = left edge, 50 = center, 100 = right edge
- **Y axis (focal_y)**: 0 = top edge, 50 = center, 100 = bottom edge

### Visual Guide

```
0,0 ────────── 50,0 ────────── 100,0
 │                                │
 │         Top Left Area          │
 │         (25,25)                │
 │                                │
0,50        CENTER (50,50)     100,50
 │                                │
 │       Bottom Right Area        │
 │         (75,75)                │
 │                                │
0,100 ───────── 50,100 ───────── 100,100
```

## Usage Methods

### 1. URL Parameters (Quick & Simple)

Add `focal_x` and `focal_y` to the image URL:

```html
<!-- Center crop (default) -->
<img src="image.jpg?width=800&height=600">

<!-- Focus on upper-left (face in portrait) -->
<img src="image.jpg?width=800&height=600&focal_x=30&focal_y=20">

<!-- Focus on bottom-right (product in corner) -->
<img src="image.jpg?width=800&height=600&focal_x=70&focal_y=80">
```

### 2. Helper Functions (Recommended)

```php
<?php
// Using helper function with inline focal point
$url = dir_get_attachment_image_url($attachment_id, 800, 600, 30, 20);
echo '<img src="' . esc_url($url) . '">';

// Display image with focal point
echo dir_get_attachment_image($attachment_id, 800, 600, [], 30, 20);
?>
```

### 3. Saved Focal Points (Best for CMS)

Save focal points as post meta, then they're automatically applied:

```php
<?php
// Set once (e.g., in media upload or custom interface)
dir_set_focal_point($attachment_id, 35, 25);

// Use everywhere - focal point automatically applied
echo dir_get_attachment_image($attachment_id, 800, 600);
echo dir_get_attachment_image($attachment_id, 400, 400);
echo dir_get_attachment_image($attachment_id, 1200, 300);
// All will maintain focus on the saved focal point

// Get current focal point
$focal = dir_get_focal_point($attachment_id);
echo "X: {$focal['x']}, Y: {$focal['y']}";

// Override saved focal point for specific use
echo dir_get_attachment_image($attachment_id, 800, 600, [], 50, 50);

// Remove focal point
dir_delete_focal_point($attachment_id);
?>
```

## Practical Examples

### Portrait Photos - Focus on Face

```php
<?php
// Face typically in upper-center area
$portrait_id = 123;
dir_set_focal_point($portrait_id, 50, 30); // Center horizontal, upper vertical

// Different crops maintain face visibility
echo dir_get_attachment_image($portrait_id, 300, 300); // Square
echo dir_get_attachment_image($portrait_id, 800, 400); // Wide
echo dir_get_attachment_image($portrait_id, 400, 800); // Tall
?>
```

### Product Images - Focus on Product

```php
<?php
// Product in left portion of image
$product_id = 456;
dir_set_focal_point($product_id, 35, 50); // Left-center

// Different layouts maintain product visibility
echo dir_get_attachment_image($product_id, 600, 600); // Square thumbnail
echo dir_get_attachment_image($product_id, 1200, 400); // Banner
?>
```

### Hero Images - Multiple Focal Points for Responsive

```php
<?php
$hero_id = 789;

// Desktop: focus on right side (text on left)
$desktop_url = dir_get_attachment_image_url($hero_id, 1920, 600, 70, 50);

// Mobile: focus on center (text overlay)
$mobile_url = dir_get_attachment_image_url($hero_id, 800, 1000, 50, 40);
?>

<picture>
    <source media="(min-width: 1024px)" srcset="<?php echo esc_url($desktop_url); ?>">
    <img src="<?php echo esc_url($mobile_url); ?>" alt="Hero">
</picture>
```

### Dynamic Grid with Different Ratios

```php
<?php
$images = [123, 456, 789]; // Attachment IDs

// All use saved focal points
foreach ($images as $image_id) {
    // Set focal point once per image
    // dir_set_focal_point($image_id, $x, $y);
    
    echo '<div class="grid-item">';
    echo dir_get_attachment_image($image_id, 400, 300);
    echo '</div>';
}
?>
```

## Creating a Focal Point Picker UI

### Simple Admin Interface

```php
<?php
// Add to attachment edit screen
add_action('attachment_fields_to_edit', function($form_fields, $post) {
    $focal = dir_get_focal_point($post->ID);
    
    $form_fields['focal_point_x'] = [
        'label' => 'Focal Point X',
        'input' => 'text',
        'value' => $focal ? $focal['x'] : 50,
        'helps' => 'Horizontal position (0-100, 50 = center)'
    ];
    
    $form_fields['focal_point_y'] = [
        'label' => 'Focal Point Y',
        'input' => 'text',
        'value' => $focal ? $focal['y'] : 50,
        'helps' => 'Vertical position (0-100, 50 = center)'
    ];
    
    return $form_fields;
}, 10, 2);

// Save focal point
add_action('edit_attachment', function($attachment_id) {
    if (isset($_POST['attachments'][$attachment_id]['focal_point_x'], 
              $_POST['attachments'][$attachment_id]['focal_point_y'])) {
        
        $x = $_POST['attachments'][$attachment_id]['focal_point_x'];
        $y = $_POST['attachments'][$attachment_id]['focal_point_y'];
        
        dir_set_focal_point($attachment_id, $x, $y);
    }
});
?>
```

### Interactive Visual Picker (Advanced)

```javascript
// Add visual focal point picker with image preview
jQuery(document).ready(function($) {
    $('.focal-point-preview').on('click', function(e) {
        const rect = this.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width) * 100;
        const y = ((e.clientY - rect.top) / rect.height) * 100;
        
        $('input[name="focal_x"]').val(x.toFixed(1));
        $('input[name="focal_y"]').val(y.toFixed(1));
        
        // Update visual marker
        $('.focal-marker').css({
            left: x + '%',
            top: y + '%'
        });
    });
});
```

## Common Focal Point Presets

```php
<?php
// Define common presets
$focal_presets = [
    'center' => ['x' => 50, 'y' => 50],
    'top_left' => ['x' => 25, 'y' => 25],
    'top_center' => ['x' => 50, 'y' => 25],
    'top_right' => ['x' => 75, 'y' => 25],
    'middle_left' => ['x' => 25, 'y' => 50],
    'middle_right' => ['x' => 75, 'y' => 50],
    'bottom_left' => ['x' => 25, 'y' => 75],
    'bottom_center' => ['x' => 50, 'y' => 75],
    'bottom_right' => ['x' => 75, 'y' => 75],
    
    // Portrait presets
    'portrait_face' => ['x' => 50, 'y' => 30], // Face typically upper-center
    'portrait_full' => ['x' => 50, 'y' => 40], // Full body
    
    // Product presets
    'product_left' => ['x' => 30, 'y' => 50],
    'product_right' => ['x' => 70, 'y' => 50],
];

// Apply preset
function dir_apply_focal_preset($attachment_id, $preset) {
    global $focal_presets;
    if (isset($focal_presets[$preset])) {
        dir_set_focal_point(
            $attachment_id,
            $focal_presets[$preset]['x'],
            $focal_presets[$preset]['y']
        );
    }
}

// Usage
dir_apply_focal_preset($attachment_id, 'portrait_face');
?>
```

## Testing Focal Points

```php
<?php
// Test different crops with the same focal point
function dir_test_focal_point($attachment_id) {
    $focal = dir_get_focal_point($attachment_id);
    
    echo '<div class="focal-test">';
    echo '<h3>Focal Point: ' . ($focal ? "{$focal['x']}, {$focal['y']}" : 'Not set') . '</h3>';
    
    // Different aspect ratios
    $sizes = [
        ['width' => 400, 'height' => 400, 'label' => 'Square'],
        ['width' => 800, 'height' => 400, 'label' => 'Wide'],
        ['width' => 400, 'height' => 800, 'label' => 'Tall'],
        ['width' => 1200, 'height' => 300, 'label' => 'Banner'],
    ];
    
    foreach ($sizes as $size) {
        echo '<div class="test-item">';
        echo '<p>' . $size['label'] . ' (' . $size['width'] . 'x' . $size['height'] . ')</p>';
        echo dir_get_attachment_image($attachment_id, $size['width'], $size['height']);
        echo '</div>';
    }
    
    echo '</div>';
}

// Run test
dir_test_focal_point($attachment_id);
?>
```

## ACF Integration

```php
<?php
// Add focal point fields to ACF image field
add_filter('acf/load_value/type=image', function($value, $post_id, $field) {
    if ($value && is_numeric($value)) {
        $focal = dir_get_focal_point($value);
        if ($focal) {
            $value = [
                'ID' => $value,
                'focal_point' => $focal
            ];
        }
    }
    return $value;
}, 10, 3);

// Use in template
$image = get_field('hero_image');
if ($image) {
    $focal = $image['focal_point'] ?? null;
    echo dir_get_attachment_image(
        $image['ID'],
        1920,
        600,
        [],
        $focal['x'] ?? null,
        $focal['y'] ?? null
    );
}
?>
```

## WooCommerce Product Images

```php
<?php
// Set focal points for product images
add_action('woocommerce_process_product_meta', function($product_id) {
    $product = wc_get_product($product_id);
    $image_id = $product->get_image_id();
    
    if ($image_id && isset($_POST['product_focal_x'], $_POST['product_focal_y'])) {
        dir_set_focal_point($image_id, $_POST['product_focal_x'], $_POST['product_focal_y']);
    }
});

// Use in product template
$product = wc_get_product();
$image_id = $product->get_image_id();
echo dir_get_attachment_image($image_id, 600, 600); // Uses saved focal point
?>
```

## Best Practices

1. **Set focal points once** using `dir_set_focal_point()` - then all crops use it automatically
2. **Test different aspect ratios** to ensure the focal point works for all layouts
3. **Use presets for consistency** across similar image types
4. **Document your focal point strategy** for content editors
5. **Consider mobile vs desktop** - different focal points may be needed
6. **Validate input** - always ensure values are 0-100

## Migration: Adding Focal Points to Existing Images

```php
<?php
// Bulk set center focal point for all images
function dir_set_default_focal_points() {
    $attachments = get_posts([
        'post_type' => 'attachment',
        'post_mime_type' => 'image',
        'posts_per_page' => -1,
    ]);
    
    foreach ($attachments as $attachment) {
        // Only set if not already set
        if (!dir_get_focal_point($attachment->ID)) {
            dir_set_focal_point($attachment->ID, 50, 50);
        }
    }
}

// Run once via WP-CLI or admin action
// wp eval-file set-focal-points.php
?>
```

## Troubleshooting

### Focal point not applying?
- Check the attachment has focal point set: `dir_get_focal_point($id)`
- Verify you're using helper functions that support focal points
- Clear cache after changing focal points

### Image cutting off important content?
- Adjust focal point values
- Test with `dir_test_focal_point($id)` function
- Consider different focal points for different aspect ratios

### Performance concerns?
- Focal points are cached with the resized image
- No performance impact after first generation
- Cache includes focal point in key
