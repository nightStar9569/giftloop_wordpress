# GiftLoop Authentication System

## Overview

The GiftLoop authentication system has been completely redesigned to fix the "Unexpected token '<'" error and provide a robust, secure authentication experience.

## Problem Solved

**Issue**: Users encountered "Unexpected token '<'" error during registration
**Root Cause**: PHP output before JSON responses, insufficient error handling, missing CSRF protection
**Solution**: Comprehensive authentication overhaul with proper JSON handling, security measures, and error management

## Key Features

### 🔐 Enhanced Security
- **CSRF Protection**: All authentication endpoints require valid WordPress nonces
- **Rate Limiting**: Prevents brute force attacks (5 attempts per 15 minutes per IP)
- **Input Validation**: Comprehensive validation for all user input
- **Password Strength**: Enforced minimum 8 characters with strength checking
- **SQL Injection Prevention**: All database queries use prepared statements
- **XSS Prevention**: All output is properly escaped

### 🚀 Robust Error Handling
- **JSON Response Validation**: Frontend validates JSON before parsing
- **Buffer Cleaning**: Prevents PHP output before JSON responses
- **Graceful Degradation**: Fallback error messages for network issues
- **Debug Logging**: Comprehensive error logging for troubleshooting
- **User-Friendly Messages**: Clear, actionable error messages in Japanese

### 📊 Audit & Monitoring
- **Authentication Logs**: Tracks all login attempts with IP and user agent
- **Security Events**: Logs suspicious activities and security events
- **Rate Limit Headers**: Provides rate limit information to clients
- **Database Rollback**: Automatic rollback on registration failures

## Authentication Endpoints

### Register
**POST** `/wp-json/giftloop/v1/auth/register`

**Headers:**
```
Content-Type: application/json
X-WP-Nonce: [WordPress REST nonce]
```

**Request:**
```json
{
  "username": "user@example.com",
  "email": "user@example.com", 
  "password": "securepassword123",
  "first_name": "太郎",
  "last_name": "田中",
  "birth_date": "1990-01-01",
  "avatar_url": "https://example.com/avatar.jpg"
}
```

**Success Response:**
```json
{
  "success": true,
  "message": "Registration successful",
  "user": {
    "id": 123,
    "username": "user@example.com",
    "display_name": "太郎 田中",
    "email": "user@example.com",
    "first_name": "太郎",
    "last_name": "田中",
    "birth_date": "1990-01-01",
    "avatar_url": "https://example.com/avatar.jpg",
    "points": 0,
    "tickets": 1,
    "daily_claim_date": null
  }
}
```

### Login
**POST** `/wp-json/giftloop/v1/auth/login`

**Headers:**
```
Content-Type: application/json
X-WP-Nonce: [WordPress REST nonce]
```

**Request:**
```json
{
  "username": "user@example.com",
  "password": "securepassword123"
}
```

**Success Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": 123,
    "username": "user@example.com",
    "display_name": "太郎 田中",
    "email": "user@example.com",
    "points": 150,
    "tickets": 3,
    "daily_claim_date": "2024-01-01"
  }
}
```

### Logout
**POST** `/wp-json/giftloop/v1/auth/logout`

**Headers:**
```
X-WP-Nonce: [WordPress REST nonce]
```

**Success Response:**
```json
{
  "success": true,
  "message": "Logout successful"
}
```

## Frontend Implementation

### JavaScript API Client

The `giftloop-api.js` provides a clean interface for all API interactions:

```javascript
// Registration
try {
  const result = await window.giftApi.auth.register({
    username: 'user@example.com',
    email: 'user@example.com',
    password: 'securepassword123',
    first_name: '太郎',
    last_name: '田中',
    birth_date: '1990-01-01'
  });
  
  console.log('Registration successful:', result.user);
} catch (error) {
  console.error('Registration failed:', error.message);
}

// Login
try {
  const result = await window.giftApi.auth.login('user@example.com', 'password');
  localStorage.setItem('userData', JSON.stringify(result.user));
  window.location.href = '/mypage';
} catch (error) {
  console.error('Login failed:', error.message);
}
```

### Error Handling

The frontend now includes comprehensive error handling:

```javascript
// Parse JSON safely
const responseText = await response.text();
let data;

try {
  data = JSON.parse(responseText);
} catch (parseError) {
  console.error('Response parse error:', parseError);
  console.error('Response text:', responseText);
  throw new Error('サーバーから無効な応答が返されました');
}

// Handle specific error types
if (error.message.includes('email_exists')) {
  showNotification("このメールアドレスは既に登録されています。", "error");
} else if (error.message.includes('rate_limit')) {
  showNotification("リクエストが多すぎます。しばらく待ってからやり直してください。", "error");
}
```

## Security Measures

### Rate Limiting
- **Limit**: 5 failed attempts per 15 minutes per IP address
- **Scope**: Applies to login and registration endpoints
- **Headers**: `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset`

### Password Security
- **Minimum Length**: 8 characters
- **Strength Check**: Validates character variety (uppercase, lowercase, numbers, symbols)
- **Secure Storage**: WordPress standard password hashing

### Data Validation
- **Email Validation**: RFC-compliant email validation
- **Username Validation**: WordPress username rules
- **Sanitization**: All input is sanitized before processing
- **Avatar URLs**: Validated for allowed image extensions

### Audit Logging
All authentication events are logged with:
- Username/email attempted
- Success/failure status
- IP address
- User agent
- Timestamp
- User ID (for successful logins)

## Database Schema

### Authentication Logs
```sql
CREATE TABLE wp_giftloop_auth_logs (
  id bigint(20) NOT NULL AUTO_INCREMENT,
  username_or_email varchar(255) NOT NULL,
  success tinyint(1) NOT NULL DEFAULT 0,
  user_id bigint(20) DEFAULT NULL,
  ip_address varchar(45) DEFAULT NULL,
  user_agent text DEFAULT NULL,
  created_at datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY success (success),
  KEY user_id (user_id),
  KEY created_at (created_at)
);
```

### Security Logs
```sql
CREATE TABLE wp_giftloop_security_logs (
  id bigint(20) NOT NULL AUTO_INCREMENT,
  event_type varchar(100) NOT NULL,
  details text DEFAULT NULL,
  ip_address varchar(45) DEFAULT NULL,
  user_agent text DEFAULT NULL,
  user_id bigint(20) DEFAULT NULL,
  created_at datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY event_type (event_type),
  KEY ip_address (ip_address),
  KEY user_id (user_id),
  KEY created_at (created_at)
);
```

## Setup Instructions

1. **Plugin Activation**: The MU plugin `giftloop-activator.php` will automatically activate all plugins
2. **Database Tables**: Tables are created automatically on plugin activation
3. **WordPress Admin**: Visit "GiftLoop Setup" in admin menu to verify configuration
4. **Test Authentication**: Use the built-in test tools in the setup page

## Troubleshooting

### Common Issues

**"Unexpected token '<'" Error**
- **Cause**: PHP output before JSON response
- **Solution**: This has been fixed with output buffer cleaning and proper headers

**Rate Limit Exceeded**
- **Cause**: Too many failed login attempts
- **Solution**: Wait 15 minutes or contact administrator to reset logs

**Nonce Verification Failed**
- **Cause**: Missing or invalid CSRF token
- **Solution**: Ensure `giftloopData.nonce` is available in frontend

### Debug Mode

Enable WordPress debug mode for detailed error logging:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Check logs in `/wp-content/debug.log` for detailed error information.

## Performance Considerations

- **Database Indexes**: All log tables have proper indexes for performance
- **Cleanup Jobs**: Old logs are automatically cleaned up (auth logs: 30 days, security logs: 90 days)
- **Rate Limit Caching**: Rate limits are checked efficiently with indexed queries
- **Session Management**: Uses WordPress standard session handling

## Security Best Practices

1. **HTTPS**: Always use HTTPS in production
2. **Regular Updates**: Keep WordPress and plugins updated
3. **Strong Passwords**: Enforce strong password policies
4. **Monitor Logs**: Regularly review authentication and security logs
5. **Backup Database**: Regular backups including log tables
6. **Firewall**: Use a web application firewall for additional protection

## API Integration

The authentication system is designed to integrate seamlessly with:
- **Frontend Frameworks**: React, Vue.js, Angular
- **Mobile Apps**: Native iOS/Android apps
- **Third-party Services**: OAuth providers, SSO systems
- **Webhooks**: Real-time notifications for security events

This comprehensive authentication system ensures secure, reliable user registration and login while providing excellent user experience and developer-friendly APIs.
