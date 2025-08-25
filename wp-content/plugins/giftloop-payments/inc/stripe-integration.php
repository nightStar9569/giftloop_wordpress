<?php
// Stripe Payment Integration for GiftLoop

// Stripe integration for point purchases
class GiftLoopStripePayments {
    private $stripe_secret_key;
    private $stripe_public_key;
    private $webhook_secret;
    
    public function __construct() {
        $this->stripe_secret_key = get_option('giftloop_stripe_secret_key', '');
        $this->stripe_public_key = get_option('giftloop_stripe_public_key', '');
        $this->webhook_secret = get_option('giftloop_stripe_webhook_secret', '');
        
        if (!empty($this->stripe_secret_key)) {
            \Stripe\Stripe::setApiKey($this->stripe_secret_key);
        }
        
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_stripe_js']);
        add_action('rest_api_init', [$this, 'register_payment_endpoints']);
        add_action('init', [$this, 'handle_webhook']);
    }
    
    public function enqueue_stripe_js() {
        if (is_page('payment') || is_page('mypage')) {
            wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', [], null, true);
            wp_enqueue_script('giftloop-payments', 
                plugin_dir_url(__DIR__) . 'assets/payments.js', 
                ['stripe-js', 'jquery'], '1.0', true
            );
            
            wp_localize_script('giftloop-payments', 'giftloopPayments', [
                'publicKey' => $this->stripe_public_key,
                'currency' => 'jpy',
                'locale' => 'ja'
            ]);
        }
    }
    
    public function register_payment_endpoints() {
        // Create payment intent
        register_rest_route('giftloop/v1', '/payments/create-intent', [
            'methods' => 'POST',
            'callback' => [$this, 'create_payment_intent'],
            'permission_callback' => 'is_user_logged_in'
        ]);
        
        // Get payment history
        register_rest_route('giftloop/v1', '/payments/history', [
            'methods' => 'GET',
            'callback' => [$this, 'get_payment_history'],
            'permission_callback' => 'is_user_logged_in'
        ]);
        
        // Get payment packages
        register_rest_route('giftloop/v1', '/payments/packages', [
            'methods' => 'GET',
            'callback' => [$this, 'get_payment_packages'],
            'permission_callback' => '__return_true'
        ]);
    }
    
    public function create_payment_intent($request) {
        try {
            $user_id = get_current_user_id();
            $params = $request->get_params();
            
            $package_id = sanitize_text_field($params['package_id']);
            $package = $this->get_package_by_id($package_id);
            
            if (!$package) {
                return new WP_Error('invalid_package', 'Invalid payment package', ['status' => 400]);
            }
            
            // Create payment intent
            $intent = \Stripe\PaymentIntent::create([
                'amount' => $package['amount'], // Amount in cents (JPY)
                'currency' => 'jpy',
                'metadata' => [
                    'user_id' => $user_id,
                    'package_id' => $package_id,
                    'points' => $package['points'],
                    'tickets' => $package['tickets']
                ],
                'description' => "GiftLoop Points Purchase - {$package['name']}"
            ]);
            
            // Store payment record
            $this->store_payment_record($user_id, $intent->id, $package);
            
            return [
                'success' => true,
                'client_secret' => $intent->client_secret,
                'payment_intent_id' => $intent->id
            ];
            
        } catch (Exception $e) {
            return new WP_Error('payment_error', $e->getMessage(), ['status' => 500]);
        }
    }
    
    public function get_payment_packages($request) {
        $packages = [
            [
                'id' => 'basic',
                'name' => 'ベーシックパック',
                'description' => '100ポイント + 5チケット',
                'amount' => 100, // ¥100
                'points' => 100,
                'tickets' => 5,
                'popular' => false
            ],
            [
                'id' => 'standard',
                'name' => 'スタンダードパック',
                'description' => '500ポイント + 30チケット',
                'amount' => 480, // ¥480 (4% discount)
                'points' => 500,
                'tickets' => 30,
                'popular' => true,
                'savings' => 20
            ],
            [
                'id' => 'premium',
                'name' => 'プレミアムパック',
                'description' => '1000ポイント + 70チケット',
                'amount' => 900, // ¥900 (10% discount)
                'points' => 1000,
                'tickets' => 70,
                'popular' => false,
                'savings' => 100
            ],
            [
                'id' => 'mega',
                'name' => 'メガパック',
                'description' => '2500ポイント + 200チケット',
                'amount' => 2000, // ¥2000 (20% discount)
                'points' => 2500,
                'tickets' => 200,
                'popular' => false,
                'savings' => 500
            ]
        ];
        
        return [
            'success' => true,
            'packages' => $packages
        ];
    }
    
    public function get_payment_history($request) {
        $user_id = get_current_user_id();
        global $wpdb;
        
        $payments = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}giftloop_payments 
             WHERE user_id = %d 
             ORDER BY created_at DESC 
             LIMIT 50",
            $user_id
        ));
        
        return [
            'success' => true,
            'payments' => $payments
        ];
    }
    
    private function get_package_by_id($package_id) {
        $packages = $this->get_payment_packages(null)['packages'];
        
        foreach ($packages as $package) {
            if ($package['id'] === $package_id) {
                return $package;
            }
        }
        
        return null;
    }
    
    private function store_payment_record($user_id, $payment_intent_id, $package) {
        global $wpdb;
        
        $wpdb->insert($wpdb->prefix . 'giftloop_payments', [
            'user_id' => $user_id,
            'payment_intent_id' => $payment_intent_id,
            'package_id' => $package['id'],
            'amount' => $package['amount'],
            'points' => $package['points'],
            'tickets' => $package['tickets'],
            'status' => 'pending'
        ]);
    }
    
    public function handle_webhook() {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || 
            !isset($_GET['giftloop_stripe_webhook'])) {
            return;
        }
        
        $payload = @file_get_contents('php://input');
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        
        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload, $sig_header, $this->webhook_secret
            );
            
            switch ($event['type']) {
                case 'payment_intent.succeeded':
                    $this->handle_successful_payment($event['data']['object']);
                    break;
                    
                case 'payment_intent.payment_failed':
                    $this->handle_failed_payment($event['data']['object']);
                    break;
            }
            
            http_response_code(200);
            echo json_encode(['status' => 'success']);
            exit;
            
        } catch (\UnexpectedValueException $e) {
            // Invalid payload
            http_response_code(400);
            exit;
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            // Invalid signature
            http_response_code(400);
            exit;
        }
    }
    
    private function handle_successful_payment($payment_intent) {
        global $wpdb;
        
        $user_id = $payment_intent['metadata']['user_id'];
        $points = $payment_intent['metadata']['points'];
        $tickets = $payment_intent['metadata']['tickets'];
        
        // Update payment record
        $wpdb->update(
            $wpdb->prefix . 'giftloop_payments',
            ['status' => 'completed'],
            ['payment_intent_id' => $payment_intent['id']]
        );
        
        // Add points and tickets to user account
        giftloop_update_user_points($user_id, $points, 'purchase', 'Points purchased via Stripe');
        giftloop_update_user_tickets($user_id, $tickets, 'purchase', 'Tickets purchased via Stripe');
        
        // Send notification
        giftloop_create_notification(
            $user_id,
            'payment_success',
            'Payment Successful',
            "Successfully purchased {$points} points and {$tickets} tickets!"
        );
        
        // Log the transaction
        error_log("GiftLoop payment successful: User {$user_id}, Points {$points}, Tickets {$tickets}");
    }
    
    private function handle_failed_payment($payment_intent) {
        global $wpdb;
        
        $user_id = $payment_intent['metadata']['user_id'];
        
        // Update payment record
        $wpdb->update(
            $wpdb->prefix . 'giftloop_payments',
            ['status' => 'failed'],
            ['payment_intent_id' => $payment_intent['id']]
        );
        
        // Send notification
        giftloop_create_notification(
            $user_id,
            'payment_failed',
            'Payment Failed',
            'Your payment could not be processed. Please try again.'
        );
        
        error_log("GiftLoop payment failed: User {$user_id}, Intent {$payment_intent['id']}");
    }
}

// Initialize payment system
new GiftLoopStripePayments();

// Create payments table
function giftloop_create_payments_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'giftloop_payments';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        payment_intent_id varchar(255) NOT NULL,
        package_id varchar(50) NOT NULL,
        amount int(11) NOT NULL,
        points int(11) NOT NULL,
        tickets int(11) NOT NULL,
        status enum('pending','completed','failed','refunded') DEFAULT 'pending',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY user_id (user_id),
        KEY payment_intent_id (payment_intent_id),
        KEY status (status)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Apple Pay and Google Pay integration
function giftloop_init_mobile_payments() {
    // This would be called from JavaScript to initialize mobile payment methods
    return [
        'apple_pay_enabled' => true,
        'google_pay_enabled' => true,
        'merchant_id' => get_option('giftloop_apple_pay_merchant_id', ''),
        'merchant_name' => get_option('blogname', 'GiftLoop')
    ];
}

// Payment validation and security
function giftloop_validate_payment_amount($amount, $package_id) {
    $packages = (new GiftLoopStripePayments())->get_payment_packages(null)['packages'];
    
    foreach ($packages as $package) {
        if ($package['id'] === $package_id && $package['amount'] === $amount) {
            return true;
        }
    }
    
    return false;
}

// Refund functionality
function giftloop_process_refund($payment_intent_id, $reason = '') {
    try {
        global $wpdb;
        
        // Get payment record
        $payment = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}giftloop_payments WHERE payment_intent_id = %s",
            $payment_intent_id
        ));
        
        if (!$payment) {
            throw new Exception('Payment not found');
        }
        
        // Process refund with Stripe
        $refund = \Stripe\Refund::create([
            'payment_intent' => $payment_intent_id,
            'reason' => 'requested_by_customer'
        ]);
        
        // Deduct points and tickets from user account
        giftloop_update_user_points($payment->user_id, -$payment->points, 'refund', 'Refund processed');
        giftloop_update_user_tickets($payment->user_id, -$payment->tickets, 'refund', 'Refund processed');
        
        // Update payment record
        $wpdb->update(
            $wpdb->prefix . 'giftloop_payments',
            ['status' => 'refunded'],
            ['id' => $payment->id]
        );
        
        // Send notification
        giftloop_create_notification(
            $payment->user_id,
            'refund_processed',
            'Refund Processed',
            'Your refund has been processed successfully.'
        );
        
        return ['success' => true, 'refund_id' => $refund->id];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Subscription support for premium features
function giftloop_create_subscription($user_id, $price_id) {
    try {
        $customer = \Stripe\Customer::create([
            'metadata' => ['user_id' => $user_id]
        ]);
        
        $subscription = \Stripe\Subscription::create([
            'customer' => $customer->id,
            'items' => [['price' => $price_id]],
            'payment_behavior' => 'default_incomplete',
            'expand' => ['latest_invoice.payment_intent'],
        ]);
        
        return [
            'subscription_id' => $subscription->id,
            'client_secret' => $subscription->latest_invoice->payment_intent->client_secret
        ];
        
    } catch (Exception $e) {
        throw new Exception('Failed to create subscription: ' . $e->getMessage());
    }
}

// Currency conversion for international users
function giftloop_convert_currency($amount, $from_currency, $to_currency) {
    // This would integrate with a currency conversion API
    // For now, we'll just return the original amount
    return $amount;
}

// Payment analytics
function giftloop_get_payment_analytics($date_range = 30) {
    global $wpdb;
    
    $analytics = [
        'total_revenue' => 0,
        'total_transactions' => 0,
        'average_transaction' => 0,
        'popular_packages' => [],
        'daily_revenue' => []
    ];
    
    // Total revenue
    $analytics['total_revenue'] = $wpdb->get_var($wpdb->prepare(
        "SELECT SUM(amount) FROM {$wpdb->prefix}giftloop_payments 
         WHERE status = 'completed' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
        $date_range
    )) ?: 0;
    
    // Total transactions
    $analytics['total_transactions'] = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_payments 
         WHERE status = 'completed' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
        $date_range
    ));
    
    // Average transaction
    if ($analytics['total_transactions'] > 0) {
        $analytics['average_transaction'] = $analytics['total_revenue'] / $analytics['total_transactions'];
    }
    
    // Popular packages
    $analytics['popular_packages'] = $wpdb->get_results($wpdb->prepare(
        "SELECT package_id, COUNT(*) as count, SUM(amount) as revenue 
         FROM {$wpdb->prefix}giftloop_payments 
         WHERE status = 'completed' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
         GROUP BY package_id 
         ORDER BY count DESC",
        $date_range
    ));
    
    // Daily revenue
    $analytics['daily_revenue'] = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(created_at) as date, SUM(amount) as revenue, COUNT(*) as transactions 
         FROM {$wpdb->prefix}giftloop_payments 
         WHERE status = 'completed' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
         GROUP BY DATE(created_at) 
         ORDER BY date DESC",
        $date_range
    ));
    
    return $analytics;
}
