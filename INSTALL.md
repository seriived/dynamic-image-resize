# Installation & Deployment Guide

## Quick Installation

### Method 1: Upload via WordPress Admin

1. Download or create a ZIP file of the plugin
2. Go to WordPress Admin → Plugins → Add New
3. Click "Upload Plugin"
4. Choose the `dynamic-image-resize.zip` file
5. Click "Install Now"
6. Click "Activate Plugin"

### Method 2: FTP/SFTP Upload

1. Upload the `dynamic-image-resize` folder to `/wp-content/plugins/`
2. Go to WordPress Admin → Plugins
3. Find "Dynamic Image Resize" and click "Activate"

### Method 3: WP-CLI

```bash
# Navigate to your WordPress installation
cd /path/to/wordpress

# Copy plugin to plugins directory
cp -r /path/to/dynamic-image-resize wp-content/plugins/

# Activate the plugin
wp plugin activate dynamic-image-resize
```

## Creating a ZIP for Distribution

```bash
cd /home/claude
zip -r dynamic-image-resize.zip dynamic-image-resize/ \
  -x "*.git*" \
  -x "*.DS_Store" \
  -x "*node_modules/*" \
  -x "*.idea/*"
```

Or using the provided script:

```bash
cd /home/claude/dynamic-image-resize
bash create-zip.sh
```

## Post-Installation Configuration

### 1. Access Settings

Navigate to: **WordPress Admin → Settings → Dynamic Image Resize**

### 2. Configure Options

- **Image Quality**: Set between 1-100 (default: 100)
- **Maximum Width**: Set max allowed width (default: 4000px)
- **Maximum Height**: Set max allowed height (default: 4000px)
- **Cache Duration**: Set cache expiration in days (default: 30)

### 3. Verify Installation

Check that ImageMagick is available (recommended):

```php
<?php
// Add this to a test page or use WP-CLI
if (extension_loaded('imagick')) {
    echo "ImageMagick is available ✓";
} else {
    echo "Using GD Library (ImageMagick not available)";
}
?>
```

Or via WP-CLI:

```bash
wp eval "echo extension_loaded('imagick') ? 'ImageMagick available' : 'GD only';"
```

## Server Requirements

### Minimum Requirements

- WordPress 5.8+
- PHP 7.4+
- Either GD Library OR ImageMagick (ImageMagick preferred)

### Recommended Requirements

- WordPress 6.0+
- PHP 8.0+
- ImageMagick extension
- Memory limit: 256MB+ (for large images)
- Max execution time: 60s+

### Checking Server Capabilities

```bash
# Check PHP version
php -v

# Check for ImageMagick
php -m | grep imagick

# Check for GD
php -m | grep gd

# Check memory limit
php -r "echo ini_get('memory_limit');"
```

## Server Configuration

### Nginx Configuration

If using Nginx, add to your server block:

```nginx
location ~ ^/wp-content/uploads/.*\.(jpg|jpeg|png|gif|webp)$ {
    # Allow query parameters
    try_files $uri $uri/ /index.php?$args;
}
```

### Apache Configuration

Should work out of the box with standard WordPress .htaccess

### PHP Configuration

Recommended `php.ini` settings for optimal performance:

```ini
memory_limit = 256M
max_execution_time = 60
upload_max_filesize = 64M
post_max_size = 64M
```

## Performance Optimization

### 1. Enable Object Cache (Optional)

For better caching performance, consider using Redis or Memcached:

```bash
wp plugin install redis-cache --activate
wp redis enable
```

### 2. CDN Integration

The plugin works with CDN solutions. Example with Cloudflare:

1. Ensure query string preservation is enabled in Cloudflare
2. Cache query string is respected
3. Page Rules: `*wp-content/uploads/*?width=*` → Cache Everything

### 3. Browser Caching

The plugin automatically sets cache headers. Verify with:

```bash
curl -I "https://yoursite.com/wp-content/uploads/2024/11/image.jpg?width=800&height=600"
```

Should show:
```
Cache-Control: public, max-age=2592000
Expires: [date 30 days in future]
```

## Development Setup

### For Plugin Development

```bash
# Clone or copy to WordPress plugins directory
cd /path/to/wordpress/wp-content/plugins
cp -r /home/claude/dynamic-image-resize .

# Enable debugging in wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);

# Watch the debug log
tail -f wp-content/debug.log
```

### Using Docker

```yaml
# docker-compose.yml
version: '3'
services:
  wordpress:
    image: wordpress:latest
    volumes:
      - ./dynamic-image-resize:/var/www/html/wp-content/plugins/dynamic-image-resize
    environment:
      WORDPRESS_DB_HOST: db
      WORDPRESS_DB_NAME: wordpress
```

## Troubleshooting

### Images Not Resizing

1. Check if query parameters are in URL
2. Verify file exists in uploads directory
3. Check file permissions (should be 644)
4. Check PHP error log for issues
5. Verify ImageMagick/GD is available

### Performance Issues

1. Check memory limit: `wp eval "echo WP_MEMORY_LIMIT;"`
2. Monitor cache size in admin settings
3. Clear cache and regenerate
4. Check server resources (CPU/RAM)

### Cache Not Working

1. Verify transients are supported
2. Check database permissions
3. Clear object cache if using Redis/Memcached
4. Check `wp_options` table size

### Permission Errors

```bash
# Fix file permissions
find /path/to/wordpress/wp-content/plugins/dynamic-image-resize -type f -exec chmod 644 {} \;
find /path/to/wordpress/wp-content/plugins/dynamic-image-resize -type d -exec chmod 755 {} \;
```

## WP-CLI Commands

### Useful Commands

```bash
# Check plugin status
wp plugin status dynamic-image-resize

# Activate plugin
wp plugin activate dynamic-image-resize

# Deactivate plugin
wp plugin deactivate dynamic-image-resize

# Clear all transients (clears cache)
wp transient delete --all

# Check cache statistics
wp eval "print_r(dir_get_cache_stats());"

# Clear plugin cache specifically
wp eval "echo dir_clear_cache() . ' items cleared';"
```

## Migration from Development to Production

1. **Export settings** from development:
   ```bash
   wp option get dir_settings --format=json > dir-settings.json
   ```

2. **Deploy plugin** to production:
   ```bash
   rsync -avz dynamic-image-resize/ user@production:/path/to/wp-content/plugins/dynamic-image-resize/
   ```

3. **Import settings** on production:
   ```bash
   wp option update dir_settings --format=json < dir-settings.json
   ```

4. **Activate**:
   ```bash
   wp plugin activate dynamic-image-resize
   ```

## Updating the Plugin

### Manual Update

1. Deactivate plugin in WordPress Admin
2. Delete old plugin folder
3. Upload new version
4. Activate plugin

### Via WP-CLI

```bash
# Assuming you have the new version as a zip
wp plugin install /path/to/dynamic-image-resize-new.zip --activate --force
```

## Security Considerations

1. **File Permissions**: Ensure proper permissions (644 for files, 755 for directories)
2. **Directory Traversal**: Plugin includes protection
3. **File Type Validation**: Only images are processed
4. **Dimension Limits**: Configure maximum dimensions to prevent abuse
5. **Regular Updates**: Keep WordPress and PHP updated

## Support & Debugging

### Enable Debug Mode

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('SCRIPT_DEBUG', true);
```

### Check Logs

```bash
tail -f wp-content/debug.log
```

### Get System Info

```bash
wp eval "
echo 'WordPress: ' . get_bloginfo('version') . PHP_EOL;
echo 'PHP: ' . PHP_VERSION . PHP_EOL;
echo 'ImageMagick: ' . (extension_loaded('imagick') ? 'Yes' : 'No') . PHP_EOL;
echo 'GD: ' . (extension_loaded('gd') ? 'Yes' : 'No') . PHP_EOL;
"
```

## Monitoring

### Monitor Cache Growth

```sql
-- Check cache size in database
SELECT 
    COUNT(*) as cache_count,
    ROUND(SUM(LENGTH(option_value))/1024/1024, 2) as size_mb
FROM wp_options 
WHERE option_name LIKE '_transient_dir_%';
```

### Monitor Performance

Add to your monitoring:
- Response time for resized images
- Cache hit ratio
- Memory usage during image processing
- Error rate in logs
