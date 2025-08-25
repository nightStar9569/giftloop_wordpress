# GiftLoop Deployment Guide

## Prerequisites

### Server Requirements
- **PHP**: 7.4 or higher (8.0+ recommended)
- **WordPress**: 5.0 or higher (6.0+ recommended)
- **MySQL**: 5.7 or higher (8.0+ recommended)
- **HTTPS**: SSL certificate required for payments and security
- **Memory**: Minimum 256MB PHP memory limit (512MB recommended)
- **Disk Space**: Minimum 500MB for uploads and cache

### External Services
- **Stripe Account**: For payment processing
- **SMTP Service**: For email notifications (optional but recommended)
- **CDN**: For better performance (optional)

## Installation Steps

### 1. WordPress Setup
1. Install fresh WordPress or use existing installation
2. Ensure WordPress is updated to latest version
3. Configure basic WordPress settings (site title, permalink structure)

### 2. Plugin Installation
1. Copy all GiftLoop plugins to `wp-content/plugins/`:
   - `giftloop-core/`
   - `giftloop-company/`
   - `giftloop-payments/`
   - `giftloop-analytics/`
   - `my-custom-user-data/`

2. Activate plugins in order:
   ```bash
   wp plugin activate giftloop-core
   wp plugin activate giftloop-company
   wp plugin activate giftloop-payments
   wp plugin activate giftloop-analytics
   wp plugin activate my-custom-user-data
   ```

### 3. Theme Installation
1. Copy `giftloop-theme/` to `wp-content/themes/`
2. Activate the theme:
   ```bash
   wp theme activate giftloop-theme
   ```

### 4. Database Setup
The database tables are automatically created when activating the core plugin. Verify tables exist:
- `wp_giftloop_users`
- `wp_giftloop_gifts`
- `wp_giftloop_company_gifts`
- `wp_giftloop_company_claims`
- `wp_giftloop_notifications`
- `wp_giftloop_transactions`
- `wp_giftloop_payments`

### 5. Payment Configuration

#### Stripe Setup
1. Create Stripe account and get API keys
2. Go to WordPress Admin → GiftLoop → Settings
3. Configure Stripe settings:
   - **Secret Key**: `sk_live_...` (or `sk_test_...` for testing)
   - **Public Key**: `pk_live_...` (or `pk_test_...` for testing)
   - **Webhook Secret**: From Stripe dashboard

#### Webhook Configuration
1. In Stripe dashboard, create webhook endpoint:
   - URL: `https://yoursite.com/?giftloop_stripe_webhook=1`
   - Events: `payment_intent.succeeded`, `payment_intent.payment_failed`
2. Copy webhook secret to WordPress settings

### 6. Create Required Pages
Create the following WordPress pages with specified slugs:

```bash
# Using WP-CLI
wp post create --post_type=page --post_title="Authentication" --post_name="auth" --post_status=publish
wp post create --post_type=page --post_title="Gift River" --post_name="river" --post_status=publish
wp post create --post_type=page --post_title="My Page" --post_name="mypage" --post_status=publish
wp post create --post_type=page --post_title="Send Gift" --post_name="gift-send" --post_status=publish
wp post create --post_type=page --post_title="Receive Gift" --post_name="gift-receive" --post_status=publish
wp post create --post_type=page --post_title="Shop" --post_name="shop" --post_status=publish
wp post create --post_type=page --post_title="Company Register" --post_name="company-register" --post_status=publish
wp post create --post_type=page --post_title="Company Dashboard" --post_name="company-gift" --post_status=publish
wp post create --post_type=page --post_title="Admin Dashboard" --post_name="admin" --post_status=publish
```

### 7. Configure Settings

#### WordPress Settings
```php
// wp-config.php additions
define('WP_DEBUG', false); // Set to true for development
define('WP_MEMORY_LIMIT', '512M');
define('DISABLE_WP_CRON', false); // Ensure cron jobs run
```

#### GiftLoop Settings
Go to WordPress Admin → GiftLoop → Settings and configure:
- Daily ticket amount: 1
- Lottery base probability: 0.15 (15%)
- Max gifts per user: 10
- Gift expiry days: 30
- Notification email: your-admin@email.com

### 8. Security Configuration

#### File Permissions
```bash
# Set correct permissions
find wp-content/themes/giftloop-theme/ -type f -exec chmod 644 {} \;
find wp-content/plugins/giftloop-*/ -type f -exec chmod 644 {} \;
find wp-content/themes/giftloop-theme/ -type d -exec chmod 755 {} \;
find wp-content/plugins/giftloop-*/ -type d -exec chmod 755 {} \;
```

#### Security Headers
Add to `.htaccess` or server configuration:
```apache
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
</IfModule>
```

## Testing

### 1. Functional Testing

#### User Registration & Authentication
- [ ] User can register with email
- [ ] User can login/logout
- [ ] Password reset works
- [ ] User profile updates work

#### Gift System
- [ ] Users can create gifts
- [ ] Gifts appear in river
- [ ] Users can accept/reject gifts
- [ ] Points are awarded correctly
- [ ] Tickets are awarded correctly

#### Company Gift Lottery
- [ ] Company gifts appear in slot machine
- [ ] Lottery system works correctly
- [ ] Win/lose logic functions properly
- [ ] Tickets are consumed correctly

#### Payment System
- [ ] Point packages display correctly
- [ ] Stripe payment flow works
- [ ] Points are added after successful payment
- [ ] Failed payments are handled correctly

#### Admin Dashboard
- [ ] Statistics display correctly
- [ ] User management functions work
- [ ] Gift management functions work
- [ ] Analytics reports are accurate

### 2. Performance Testing
```bash
# Test page load times
curl -w "@curl-format.txt" -o /dev/null -s "https://yoursite.com/"

# Test API endpoints
curl -X GET "https://yoursite.com/wp-json/giftloop/v1/gifts"
```

### 3. Security Testing
- [ ] SQL injection protection
- [ ] XSS protection
- [ ] CSRF protection
- [ ] Authentication bypass protection
- [ ] File upload restrictions

## Production Deployment

### 1. Environment Configuration
```bash
# Production wp-config.php
define('WP_DEBUG', false);
define('WP_DEBUG_LOG', false);
define('WP_DEBUG_DISPLAY', false);
define('SCRIPT_DEBUG', false);
```

### 2. Caching Setup
Install and configure caching plugin:
- **W3 Total Cache** or **WP Rocket**
- Enable page caching, object caching, and browser caching
- Configure CDN if available

### 3. Backup Strategy
Set up automated backups:
- Database backups (daily)
- File backups (weekly)
- Store backups offsite

### 4. Monitoring
Set up monitoring for:
- Server performance
- Error logs
- Payment processing
- User activity
- Security threats

### 5. SSL Certificate
Ensure SSL is properly configured:
```bash
# Check SSL
curl -I https://yoursite.com/
```

## Maintenance

### Daily Tasks
- Monitor error logs
- Check payment processing
- Review user activity
- Backup verification

### Weekly Tasks
- Update WordPress core and plugins
- Review analytics reports
- Check security logs
- Performance optimization

### Monthly Tasks
- Full site backup
- Security scan
- Database optimization
- Review and update documentation

## Troubleshooting

### Common Issues

#### Database Connection Errors
```bash
# Check database connection
wp db check
```

#### Permission Issues
```bash
# Fix file permissions
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
```

#### Cron Job Issues
```bash
# Test cron jobs
wp cron test
wp cron event list
```

#### Payment Issues
- Verify Stripe API keys
- Check webhook configuration
- Review Stripe dashboard for errors

### Log Files
Monitor these log files:
- WordPress debug log: `/wp-content/debug.log`
- Server error log: `/var/log/apache2/error.log` or `/var/log/nginx/error.log`
- Payment logs: Check Stripe dashboard

### Support Contacts
- WordPress Support: https://wordpress.org/support/
- Stripe Support: https://support.stripe.com/
- Hosting Provider Support

## Advanced Configuration

### Redis Cache (Optional)
```php
// wp-config.php
define('WP_REDIS_HOST', '127.0.0.1');
define('WP_REDIS_PORT', 6379);
define('WP_REDIS_DATABASE', 0);
```

### Multisite Setup (If Needed)
```php
// wp-config.php
define('WP_ALLOW_MULTISITE', true);
```

### Custom Domain for API
```apache
# .htaccess
RewriteRule ^api/(.*)$ /wp-json/giftloop/v1/$1 [QSA,L]
```

This completes the deployment guide for GiftLoop. Follow these steps carefully and test thoroughly before going live.
