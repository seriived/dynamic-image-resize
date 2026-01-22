=== Dynamic Image Resize - Smart Cropping with Focal Points ===
Contributors: seriived
Tags: image optimization, focal point, smart cropping, FSE, full site editing, featured images, aspect ratio, block themes, twenty twenty-five, performance
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Smart image optimization built for Full Site Editing. Automatic focal points, aspect ratios, and server-side processing for modern block themes.

== Description ==

**The ONLY WordPress image plugin built specifically for Full Site Editing!** 🎉

Dynamic Image Resize brings intelligent image processing to modern WordPress, with native support for Twenty Twenty-Five and all block themes. Set focal points once, and they automatically apply everywhere - featured images, galleries, responsive layouts, and more!

= 🌟 Built for Modern WordPress =

* **Featured Image Support** - Focal points work on post-featured-image blocks
* **Automatic Aspect Ratios** - Perfect for Twenty Twenty-Five (16:9, 3:2, 1:1, etc.)
* **Block Theme Optimized** - Works seamlessly with FSE themes
* **Zero Configuration** - Just activate and it works!

= ✨ Key Features =

* **Visual Focal Point Picker** - Drag and drop interface in media library
* **Server-Side Processing** - Actually generates optimized images (not CSS tricks)
* **Smart Cropping** - Keeps important content visible at any size
* **70-90% File Size Reduction** - Faster page loads, better performance
* **Universal Compatibility** - Works with ALL WordPress themes (classic + block)
* **Automatic Caching** - Regenerates only when images change

= 🎯 Perfect For =

* Modern blog themes with featured images
* Magazine and news sites
* Portfolio and photography sites
* E-commerce product images
* Performance-focused websites
* Mobile-first responsive designs

= 💎 Premium Features =

* Focal points on featured images ✅
* Automatic aspect ratio detection ✅
* CSS dimension parsing ("800px" → 800) ✅
* Multiple image formats (JPEG, PNG, GIF, WebP) ✅
* Imagick + GD Library support ✅
* Smart cache invalidation ✅

= 🚀 How It Works =

1. **Set Focal Point** - Click any image in media library, drag the marker
2. **Use Featured Images** - Add to your posts/pages as normal
3. **Automatic Processing** - Plugin handles everything automatically!

No shortcodes. No configuration. Just works! ✨

= 📐 Aspect Ratio Examples =

**Twenty Twenty-Five Featured Images:**
```
<!-- wp:post-featured-image {"aspectRatio":"16/9"} /-->
```
Plugin automatically:
- Detects 16:9 aspect ratio
- Calculates dimensions (e.g., 900×506)
- Applies your focal point
- Generates optimized image

**Result:** Perfect crops, every time! 🎯

= ⚡ Performance Benefits =

**Before:**
- Original image: 3946×1781 (2.1 MB)
- CSS crops to 800×600
- Browser downloads: Full 2.1 MB ❌

**After:**
- Server generates: 800×600 (180 KB)
- Browser downloads: Only 180 KB ✅
- **91% bandwidth savings!** ⚡

= 🎨 Supported Themes =

* Twenty Twenty-Five ⭐ (Optimized!)
* Twenty Twenty-Four
* Twenty Twenty-Three
* All other block themes (FSE)
* All classic themes

= 💻 Developer Friendly =

```php
// Get resized image
$url = wp_get_attachment_url($id);
$resized = add_query_arg([
    'width' => 800,
    'height' => 600
], $url);

// With focal point
$focal = get_post_meta($id, '_focal_point', true);
if ($focal) {
    $resized = add_query_arg([
        'width' => 800,
        'height' => 600,
        'focal_x' => $focal['x'],
        'focal_y' => $focal['y']
    ], $url);
}
```

= 🔧 Technical Details =

* Server-side image generation
* Automatic .htaccess configuration (Apache)
* Manual config guides (Nginx, LiteSpeed)
* Imagick or GD Library processing
* Smart dimension detection
* Cache management
* Clean, semantic HTML output

== Installation ==

1. Upload plugin files to `/wp-content/plugins/dynamic-image-resize/`
2. Activate the plugin through WordPress 'Plugins' menu
3. Server automatically configures (Apache) or see Settings for manual config
4. Go to Media Library, click any image, set focal point!
5. That's it! Featured images now use focal points automatically ✨

== Frequently Asked Questions ==

= Does this work with Twenty Twenty-Five? =

Yes! The plugin is specifically optimized for Twenty Twenty-Five and handles all its aspect ratio and featured image features automatically.

= Do I need to configure anything? =

No! Just activate the plugin. It automatically configures itself on Apache servers. For Nginx/other servers, see Settings → Dynamic Image Resize → Server Configuration for simple copy-paste instructions.

= Will this slow down my site? =

No, the opposite! Images are generated once and cached. Subsequent requests serve the cached file directly. Plus, smaller file sizes mean faster page loads.

= Does this work with classic themes? =

Yes! While optimized for modern block themes, it works perfectly with any WordPress theme (classic or block).

= Can I use this with CDN? =

Yes! The query parameters work with most CDNs. Generated images are static files that can be cached and served by CDN.

= What happens if I deactivate the plugin? =

Images return to their original URLs without query parameters. No data is lost. Cached resized images remain until manually deleted.

== Screenshots ==

1. Visual focal point picker in media library - drag and drop interface
2. Featured images with automatic focal point application
3. Settings page with FSE examples and documentation
4. Server configuration status and manual instructions
5. Before/After comparison showing file size reduction

== Changelog ==

= 1.2.0 =
* Added: Full Site Editing (FSE) support
* Added: Featured image block support with focal points
* Added: Automatic aspect ratio detection and calculation
* Added: CSS dimension parsing ("800px" → 800)
* Added: Figure style extraction for block themes
* Added: Twenty Twenty-Five theme optimization
* Improved: Dimension extraction priority logic
* Improved: Admin documentation with FSE examples
* Improved: Clean HTML output without CSS fallbacks
* Fixed: Query parameter encoding issues
* Fixed: Dimension extraction from various sources

= 1.1.0 =
* Added: Automatic .htaccess configuration
* Added: Server configuration page with instructions
* Added: Nginx and LiteSpeed manual configuration guides
* Added: One-click server setup for Apache
* Improved: Server-side image processing
* Improved: Cache management

= 1.0.0 =
* Initial release
* Visual focal point picker
* Server-side image processing
* Smart cropping algorithm
* Automatic caching
* Imagick/GD support

== Upgrade Notice ==

= 1.2.0 =
Major update with Full Site Editing support! Now works perfectly with Twenty Twenty-Five and all modern block themes. Featured images automatically use focal points, aspect ratios are detected automatically, and performance is significantly improved. Highly recommended upgrade for anyone using block themes!
