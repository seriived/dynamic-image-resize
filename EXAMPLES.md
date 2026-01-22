# Usage Examples

This document provides practical examples for using the Dynamic Image Resize plugin.

## Table of Contents

1. [Basic Usage](#basic-usage)
2. [Helper Functions](#helper-functions)
3. [Responsive Images](#responsive-images)
4. [In Theme Templates](#in-theme-templates)
5. [In Custom Post Types](#in-custom-post-types)
6. [Advanced Examples](#advanced-examples)

## Basic Usage

### Simple URL Parameter Method

```html
<!-- Original image -->
<img src="/wp-content/uploads/2024/11/photo.jpg" alt="Photo">

<!-- Resized to 800x600 -->
<img src="/wp-content/uploads/2024/11/photo.jpg?width=800&height=600" alt="Photo">
```

### Using PHP

```php
<?php
$image_url = '/wp-content/uploads/2024/11/photo.jpg';
$resized_url = add_query_arg([
    'width' => 600,
    'height' => 400
], $image_url);
?>
<img src="<?php echo esc_url($resized_url); ?>" alt="Photo">
```

## Helper Functions

### Get Resized Image URL

```php
<?php
// Using the helper function
$original_url = '/wp-content/uploads/2024/11/photo.jpg';
$resized_url = dir_get_resized_image_url($original_url, 800, 600);

echo '<img src="' . esc_url($resized_url) . '" alt="Photo">';
?>
```

### Get Attachment Image URL

```php
<?php
$attachment_id = 123;
$resized_url = dir_get_attachment_image_url($attachment_id, 600, 400);

if ($resized_url) {
    echo '<img src="' . esc_url($resized_url) . '" alt="Photo">';
}
?>
```

### Display Attachment Image

```php
<?php
$attachment_id = 123;

// Simple usage
echo dir_get_attachment_image($attachment_id, 800, 600);

// With custom attributes
echo dir_get_attachment_image($attachment_id, 800, 600, [
    'class' => 'my-custom-class',
    'loading' => 'lazy',
    'id' => 'hero-image'
]);
?>
```

## Responsive Images

### Using Srcset

```php
<?php
$attachment_id = 123;
$sizes = [
    400 => 300,   // 400w
    800 => 600,   // 800w
    1200 => 900,  // 1200w
];

$srcset = dir_get_responsive_srcset($attachment_id, $sizes);
$fallback = dir_get_attachment_image_url($attachment_id, 400, 300);
?>

<img 
    src="<?php echo esc_url($fallback); ?>" 
    srcset="<?php echo esc_attr($srcset); ?>"
    sizes="(max-width: 600px) 400px, (max-width: 1000px) 800px, 1200px"
    alt="Responsive Image">
```

### Using Picture Element

```php
<?php
$attachment_id = 123;

$sources = [
    [
        'media' => '(min-width: 1200px)',
        'width' => 1200,
        'height' => 800
    ],
    [
        'media' => '(min-width: 768px)',
        'width' => 800,
        'height' => 600
    ],
    [
        'media' => '(min-width: 480px)',
        'width' => 600,
        'height' => 400
    ],
];

echo dir_get_picture_element(
    $attachment_id,
    $sources,
    400,  // fallback width
    300,  // fallback height
    ['class' => 'responsive-image', 'loading' => 'lazy']
);
?>
```

## In Theme Templates

### Featured Image in Single Post

```php
<!-- single.php -->
<?php if (has_post_thumbnail()): ?>
    <div class="featured-image">
        <?php
        $thumbnail_id = get_post_thumbnail_id();
        echo dir_get_attachment_image($thumbnail_id, 1200, 600, [
            'class' => 'post-thumbnail',
            'loading' => 'eager'
        ]);
        ?>
    </div>
<?php endif; ?>
```

### Post Grid/Archive

```php
<!-- archive.php -->
<div class="post-grid">
    <?php while (have_posts()): the_post(); ?>
        <article class="post-card">
            <?php if (has_post_thumbnail()): ?>
                <a href="<?php the_permalink(); ?>">
                    <?php
                    echo dir_get_attachment_image(
                        get_post_thumbnail_id(),
                        400,
                        300,
                        ['class' => 'card-thumbnail']
                    );
                    ?>
                </a>
            <?php endif; ?>
            
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
        </article>
    <?php endwhile; ?>
</div>
```

### Hero Section

```php
<!-- header.php or hero section -->
<?php
$hero_image_id = get_theme_mod('hero_image');
if ($hero_image_id):
    $sources = [
        ['media' => '(min-width: 1920px)', 'width' => 1920, 'height' => 1080],
        ['media' => '(min-width: 1440px)', 'width' => 1440, 'height' => 810],
        ['media' => '(min-width: 1024px)', 'width' => 1280, 'height' => 720],
        ['media' => '(min-width: 768px)', 'width' => 1024, 'height' => 576],
    ];
?>
    <section class="hero">
        <?php echo dir_get_picture_element($hero_image_id, $sources, 640, 360); ?>
        <div class="hero-content">
            <!-- Your hero content -->
        </div>
    </section>
<?php endif; ?>
```

## In Custom Post Types

### Product Gallery

```php
<?php
// Get gallery images
$gallery_ids = get_post_meta(get_the_ID(), 'product_gallery', true);

if ($gallery_ids):
    $gallery_ids = explode(',', $gallery_ids);
?>
    <div class="product-gallery">
        <?php foreach ($gallery_ids as $image_id): ?>
            <div class="gallery-item">
                <a href="<?php echo wp_get_attachment_url($image_id); ?>" 
                   data-lightbox="gallery">
                    <?php
                    echo dir_get_attachment_image($image_id, 300, 300, [
                        'class' => 'gallery-thumbnail',
                        'loading' => 'lazy'
                    ]);
                    ?>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
```

### Team Members

```php
<?php
$team_query = new WP_Query([
    'post_type' => 'team_member',
    'posts_per_page' => -1
]);

if ($team_query->have_posts()):
?>
    <div class="team-grid">
        <?php while ($team_query->have_posts()): $team_query->the_post(); ?>
            <div class="team-member">
                <?php
                if (has_post_thumbnail()) {
                    echo dir_get_attachment_image(
                        get_post_thumbnail_id(),
                        300,
                        300,
                        ['class' => 'member-photo']
                    );
                }
                ?>
                <h3><?php the_title(); ?></h3>
                <p class="position"><?php echo get_post_meta(get_the_ID(), 'position', true); ?></p>
            </div>
        <?php endwhile; ?>
    </div>
<?php
    wp_reset_postdata();
endif;
?>
```

## Advanced Examples

### Dynamic Image Sizes Based on Device

```php
<?php
function get_device_optimized_image($attachment_id) {
    // Detect device type (simplified example)
    $is_mobile = wp_is_mobile();
    
    if ($is_mobile) {
        return dir_get_attachment_image($attachment_id, 640, 480);
    } else {
        return dir_get_attachment_image($attachment_id, 1920, 1080);
    }
}

// Usage
echo get_device_optimized_image(get_post_thumbnail_id());
?>
```

### Image in Widget

```php
<?php
class Custom_Image_Widget extends WP_Widget {
    
    public function widget($args, $instance) {
        echo $args['before_widget'];
        
        if (!empty($instance['image_id'])) {
            echo dir_get_attachment_image(
                $instance['image_id'],
                400,
                300,
                ['class' => 'widget-image']
            );
        }
        
        echo $args['after_widget'];
    }
}
?>
```

### REST API Endpoint

```php
<?php
add_action('rest_api_init', function() {
    register_rest_route('myapp/v1', '/posts-with-images', [
        'methods' => 'GET',
        'callback' => function($request) {
            $posts = get_posts([
                'post_type' => 'post',
                'posts_per_page' => 10
            ]);
            
            $result = [];
            foreach ($posts as $post) {
                $thumbnail_id = get_post_thumbnail_id($post->ID);
                
                $result[] = [
                    'id' => $post->ID,
                    'title' => $post->post_title,
                    'thumbnail' => [
                        'small' => dir_get_attachment_image_url($thumbnail_id, 300, 200),
                        'medium' => dir_get_attachment_image_url($thumbnail_id, 600, 400),
                        'large' => dir_get_attachment_image_url($thumbnail_id, 1200, 800),
                    ]
                ];
            }
            
            return $result;
        }
    ]);
});
?>
```

### WooCommerce Product Images

```php
<?php
// In functions.php
add_filter('woocommerce_single_product_image_thumbnail_html', function($html, $attachment_id) {
    $image = dir_get_attachment_image($attachment_id, 600, 600, [
        'class' => 'woocommerce-product-gallery__image'
    ]);
    
    return '<div class="woocommerce-product-gallery__image">' . $image . '</div>';
}, 10, 2);
?>
```

### ACF Image Field

```php
<?php
$image = get_field('custom_image'); // ACF image field

if ($image):
    echo dir_get_attachment_image($image['ID'], 800, 600, [
        'class' => 'acf-image',
        'alt' => $image['alt']
    ]);
endif;
?>
```

### Cache Management

```php
<?php
// Clear cache programmatically
if (isset($_GET['clear_image_cache']) && current_user_can('manage_options')) {
    $deleted = dir_clear_cache();
    echo "Cleared {$deleted} cached images.";
}

// Get cache statistics
$stats = dir_get_cache_stats();
echo "Cached images: {$stats['count']} ({$stats['size_formatted']})";
?>
```

## Tips and Best Practices

1. **Always use lazy loading for below-the-fold images:**
   ```php
   echo dir_get_attachment_image($id, 800, 600, ['loading' => 'lazy']);
   ```

2. **Use appropriate dimensions to avoid upscaling:**
   ```php
   // Get original dimensions first
   $metadata = wp_get_attachment_metadata($attachment_id);
   $max_width = min(800, $metadata['width']);
   $max_height = min(600, $metadata['height']);
   ```

3. **Combine with CSS for art direction:**
   ```css
   .hero-image {
       object-fit: cover;
       object-position: center;
   }
   ```

4. **Use picture element for art direction:**
   ```php
   // Different crops for different viewports
   $sources = [
       ['media' => '(min-width: 1024px)', 'width' => 1920, 'height' => 600],  // Wide
       ['media' => '(min-width: 768px)', 'width' => 1024, 'height' => 768],   // Square
       ['media' => '(max-width: 767px)', 'width' => 640, 'height' => 800],    // Portrait
   ];
   ```
