# GiftLoop Testing Guide

## Overview
This document provides comprehensive testing procedures for the GiftLoop platform to ensure all functionality works correctly before deployment.

## Testing Environment Setup

### 1. Local Development Environment
```bash
# Clone/setup project
cd /path/to/wordpress
# Enable WordPress debug mode
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', true);
```

### 2. Test Data Setup
```sql
-- Create test users
INSERT INTO wp_users (user_login, user_email, user_pass, user_registered) VALUES
('testuser1', 'test1@example.com', MD5('password123'), NOW()),
('testuser2', 'test2@example.com', MD5('password123'), NOW()),
('company1', 'company1@example.com', MD5('password123'), NOW());

-- Create test company gifts
INSERT INTO wp_giftloop_company_gifts (company_id, title, description, category, delivery_type, total_quantity, daily_limit, start_date, end_date, status) VALUES
(1, 'Test Gift 1', 'Test Description', 'electronics', 'digital', 100, 10, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active'),
(1, 'Test Gift 2', 'Test Description 2', 'food', 'physical', 50, 5, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'active');
```

## Test Cases

### 1. User Authentication Tests

#### Registration Test
```javascript
// Test user registration
async function testUserRegistration() {
    const response = await fetch('/wp-json/giftloop/v1/auth/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            username: 'newuser',
            email: 'newuser@example.com',
            password: 'securepassword123',
            first_name: 'New',
            last_name: 'User'
        })
    });
    
    const data = await response.json();
    console.assert(data.success === true, 'Registration should succeed');
    console.assert(data.user.username === 'newuser', 'Username should match');
}
```

#### Login Test
```javascript
async function testUserLogin() {
    const response = await fetch('/wp-json/giftloop/v1/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            username: 'testuser1',
            password: 'password123'
        })
    });
    
    const data = await response.json();
    console.assert(data.success === true, 'Login should succeed');
    console.assert(data.user.username === 'testuser1', 'User data should be returned');
}
```

### 2. Gift System Tests

#### Gift Creation Test
```javascript
async function testGiftCreation() {
    const response = await fetch('/wp-json/giftloop/v1/gifts', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-WP-Nonce': wpNonce 
        },
        body: JSON.stringify({
            title: 'Test Gift',
            description: 'A test gift for testing',
            category: 'electronics',
            value: 1000,
            images: []
        })
    });
    
    const data = await response.json();
    console.assert(data.success === true, 'Gift creation should succeed');
    console.assert(typeof data.gift_id === 'number', 'Gift ID should be returned');
}
```

#### Gift Acceptance Test
```javascript
async function testGiftAcceptance(giftId) {
    const response = await fetch(`/wp-json/giftloop/v1/gifts/${giftId}/receive`, {
        method: 'POST',
        headers: { 'X-WP-Nonce': wpNonce }
    });
    
    const data = await response.json();
    console.assert(data.success === true, 'Gift acceptance should succeed');
    
    // Verify points were awarded
    const profileResponse = await fetch('/wp-json/giftloop/v1/user/profile');
    const profile = await profileResponse.json();
    console.assert(profile.points > 0, 'Points should be awarded');
}
```

### 3. Ticket System Tests

#### Daily Ticket Claim Test
```javascript
async function testDailyTicketClaim() {
    const response = await fetch('/wp-json/giftloop/v1/tickets/claim-daily', {
        method: 'POST',
        headers: { 'X-WP-Nonce': wpNonce }
    });
    
    const data = await response.json();
    console.assert(data.success === true, 'Daily ticket claim should succeed');
    console.assert(data.tickets > 0, 'Ticket count should increase');
    
    // Test duplicate claim fails
    const duplicateResponse = await fetch('/wp-json/giftloop/v1/tickets/claim-daily', {
        method: 'POST',
        headers: { 'X-WP-Nonce': wpNonce }
    });
    
    const duplicateData = await duplicateResponse.json();
    console.assert(duplicateData.success === false, 'Duplicate claim should fail');
}
```

### 4. Company Gift Lottery Tests

#### Lottery Participation Test
```javascript
async function testLotteryParticipation(companyGiftId) {
    // Get random company gift
    const giftResponse = await fetch('/wp-json/giftloop/v1/company-gifts/random');
    const giftData = await giftResponse.json();
    
    if (giftData.gift) {
        const participationResponse = await fetch(`/wp-json/giftloop/v1/company-gifts/${giftData.gift.id}/lottery`, {
            method: 'POST',
            headers: { 'X-WP-Nonce': wpNonce }
        });
        
        const participationData = await participationResponse.json();
        console.assert(participationData.success === true, 'Lottery participation should succeed');
        console.assert(typeof participationData.won === 'boolean', 'Win status should be boolean');
    }
}
```

### 5. Payment System Tests

#### Payment Intent Creation Test
```javascript
async function testPaymentIntentCreation() {
    const response = await fetch('/wp-json/giftloop/v1/payments/create-intent', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-WP-Nonce': wpNonce 
        },
        body: JSON.stringify({
            package_id: 'basic'
        })
    });
    
    const data = await response.json();
    console.assert(data.success === true, 'Payment intent creation should succeed');
    console.assert(typeof data.client_secret === 'string', 'Client secret should be returned');
}
```

### 6. Notification System Tests

#### Notification Creation Test
```javascript
async function testNotificationSystem() {
    // Trigger an action that creates a notification
    await testGiftCreation();
    
    // Check notifications
    const response = await fetch('/wp-json/giftloop/v1/notifications');
    const data = await response.json();
    
    console.assert(Array.isArray(data.notifications), 'Notifications should be an array');
    console.assert(data.notifications.length > 0, 'Should have notifications');
}
```

## Load Testing

### 1. Concurrent User Test
```bash
# Using Apache Bench
ab -n 1000 -c 10 https://yoursite.com/
ab -n 100 -c 5 https://yoursite.com/wp-json/giftloop/v1/gifts
```

### 2. Database Performance Test
```sql
-- Test query performance
EXPLAIN SELECT * FROM wp_giftloop_gifts WHERE status = 'available' ORDER BY created_at DESC LIMIT 20;
EXPLAIN SELECT * FROM wp_giftloop_company_gifts WHERE status = 'active' AND start_date <= CURDATE() AND end_date >= CURDATE();
```

## Security Testing

### 1. Authentication Bypass Test
```bash
# Try to access protected endpoints without authentication
curl -X GET "https://yoursite.com/wp-json/giftloop/v1/user/profile"
# Should return 401 Unauthorized

curl -X POST "https://yoursite.com/wp-json/giftloop/v1/gifts" \
     -H "Content-Type: application/json" \
     -d '{"title":"Hack attempt"}'
# Should return 401 Unauthorized
```

### 2. SQL Injection Test
```javascript
// Test SQL injection in search parameters
async function testSQLInjection() {
    const response = await fetch("/wp-json/giftloop/v1/gifts?category='; DROP TABLE wp_giftloop_gifts; --");
    const data = await response.json();
    // Should not cause database errors
}
```

### 3. XSS Protection Test
```javascript
// Test XSS in gift creation
async function testXSSProtection() {
    const response = await fetch('/wp-json/giftloop/v1/gifts', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-WP-Nonce': wpNonce 
        },
        body: JSON.stringify({
            title: '<script>alert("XSS")</script>',
            description: '<img src=x onerror=alert("XSS")>',
            category: 'electronics',
            value: 1000
        })
    });
    
    // Check that script tags are sanitized
    const data = await response.json();
    console.assert(!data.title.includes('<script>'), 'Scripts should be sanitized');
}
```

## Browser Testing

### Supported Browsers
- Chrome 90+ ✓
- Firefox 85+ ✓
- Safari 14+ ✓
- Edge 90+ ✓
- Mobile Safari (iOS 13+) ✓
- Chrome Mobile (Android 8+) ✓

### Cross-Browser Test Cases
```javascript
// Test critical functionality in each browser
function runCrossBrowserTests() {
    testUserLogin();
    testGiftCreation();
    testGiftAcceptance();
    testLotteryParticipation();
    testPaymentIntentCreation();
    testNotificationSystem();
}
```

## Mobile Testing

### Responsive Design Tests
- [ ] Navigation menu works on mobile
- [ ] Gift river displays correctly
- [ ] Slot machine animation works
- [ ] Forms are usable on mobile
- [ ] Notifications display properly
- [ ] Payment flow works on mobile

### Touch Interaction Tests
- [ ] Gift selection works with touch
- [ ] Slot machine lever responds to touch
- [ ] Modal dialogs work on mobile
- [ ] Swipe gestures work where implemented

## Performance Testing

### Page Load Speed Tests
```bash
# Test critical pages
curl -w "@curl-format.txt" -o /dev/null -s "https://yoursite.com/"
curl -w "@curl-format.txt" -o /dev/null -s "https://yoursite.com/river/"
curl -w "@curl-format.txt" -o /dev/null -s "https://yoursite.com/mypage/"
```

### API Response Time Tests
```javascript
async function testAPIPerformance() {
    const start = Date.now();
    await fetch('/wp-json/giftloop/v1/gifts');
    const end = Date.now();
    
    console.assert((end - start) < 1000, 'API should respond within 1 second');
}
```

## Accessibility Testing

### Screen Reader Compatibility
- [ ] All images have alt text
- [ ] Form fields have labels
- [ ] Navigation is keyboard accessible
- [ ] ARIA labels are present where needed

### Keyboard Navigation
- [ ] Tab order is logical
- [ ] All interactive elements are focusable
- [ ] Escape key closes modals
- [ ] Enter key activates buttons

## Test Automation

### Unit Tests (PHPUnit)
```php
<?php
class GiftLoopTest extends WP_UnitTestCase {
    public function test_gift_creation() {
        $user_id = $this->factory->user->create();
        wp_set_current_user($user_id);
        
        $gift_data = [
            'title' => 'Test Gift',
            'description' => 'Test Description',
            'category' => 'electronics',
            'value' => 1000
        ];
        
        $request = new WP_REST_Request('POST', '/giftloop/v1/gifts');
        $request->set_body_params($gift_data);
        
        $response = giftloop_rest_gift_create($request);
        $this->assertTrue($response['success']);
    }
}
```

### Integration Tests
```bash
#!/bin/bash
# run-tests.sh

# Run PHP unit tests
vendor/bin/phpunit

# Run JavaScript tests
npm test

# Run end-to-end tests
npx cypress run

# Run security scan
wp-scan --url https://yoursite.com
```

## Error Handling Tests

### Database Connection Failure
```php
// Simulate database failure
add_filter('wp_db_connection_error', function() {
    return true;
});

// Test graceful degradation
$response = wp_remote_get('/wp-json/giftloop/v1/gifts');
// Should return appropriate error message
```

### Payment Gateway Failure
```javascript
// Test Stripe failure scenarios
async function testPaymentFailure() {
    // Use test card that always fails
    const cardElement = stripe.elements().create('card');
    const result = await stripe.confirmCardPayment(clientSecret, {
        payment_method: {
            card: { number: '4000000000000002' } // Declined card
        }
    });
    
    console.assert(result.error, 'Should handle payment failure gracefully');
}
```

## Test Reports

### Test Execution Checklist
- [ ] All unit tests pass
- [ ] All integration tests pass
- [ ] Security tests pass
- [ ] Performance benchmarks met
- [ ] Cross-browser tests pass
- [ ] Mobile tests pass
- [ ] Accessibility tests pass

### Known Issues Log
Document any known issues and their workarounds:

1. **Issue**: Lottery animation lag on older devices
   - **Workaround**: Reduce animation complexity on slow devices
   - **Status**: Monitoring

2. **Issue**: Payment webhook delay during high traffic
   - **Workaround**: Implement retry mechanism
   - **Status**: Fixed

### Test Coverage Report
Generate coverage report to ensure comprehensive testing:
```bash
# PHP coverage
vendor/bin/phpunit --coverage-html coverage/

# JavaScript coverage
npm run coverage
```

This testing guide ensures comprehensive validation of the GiftLoop platform before production deployment.
