<?php
/**
 * Setup notice template for non-activated GiftLoop
 */

if (!defined('ABSPATH')) exit;

// Check if GiftLoop is properly activated
function giftloop_is_activated() {
    return (
        is_plugin_active('giftloop-core/giftloop-core.php') &&
        is_plugin_active('giftloop-company/giftloop-company.php') &&
        is_plugin_active('giftloop-payments/giftloop-payments.php')
    );
}

// Only show notice if not activated
if (!giftloop_is_activated()): ?>

<div id="giftloop-setup-notice" style="
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.8);
    z-index: 999999;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
">
    <div style="
        background: white;
        padding: 40px;
        border-radius: 12px;
        max-width: 500px;
        text-align: center;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    ">
        <div style="font-size: 48px; margin-bottom: 20px;">🎁</div>
        
        <h2 style="margin: 0 0 20px 0; color: #333;">GiftLoop セットアップが必要です</h2>
        
        <p style="margin: 0 0 30px 0; color: #666; line-height: 1.6;">
            GiftLoopを使用するには、プラグインの有効化が必要です。<br>
            管理者の方は以下のボタンをクリックしてセットアップを完了してください。
        </p>
        
        <div style="margin: 20px 0;">
            <a href="<?php echo home_url('/wp-content/plugins/activate-giftloop.php'); ?>" 
               style="
                   display: inline-block;
                   background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                   color: white;
                   padding: 15px 30px;
                   text-decoration: none;
                   border-radius: 8px;
                   font-weight: 600;
                   margin: 10px;
                   transition: transform 0.2s;
               "
               onmouseover="this.style.transform='translateY(-2px)'"
               onmouseout="this.style.transform='translateY(0)'"
               target="_blank">
                🚀 自動セットアップ
            </a>
        </div>
        
        <div style="margin: 20px 0;">
            <a href="<?php echo admin_url('plugins.php'); ?>" 
               style="
                   display: inline-block;
                   background: #f8f9fa;
                   color: #333;
                   padding: 12px 24px;
                   text-decoration: none;
                   border-radius: 6px;
                   border: 1px solid #ddd;
                   margin: 10px;
               ">
                📋 WordPress管理画面
            </a>
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
            <p style="margin: 0; font-size: 14px; color: #888;">
                <strong>手動セットアップ:</strong> WordPress管理画面 → プラグイン → GiftLoop関連プラグインを有効化
            </p>
        </div>
    </div>
</div>

<script>
// Hide notice after successful setup
if (window.location.search.includes('giftloop_setup=complete')) {
    document.getElementById('giftloop-setup-notice').style.display = 'none';
}

// Test if API is working
async function testGiftLoopAPI() {
    try {
        const response = await fetch('/wp-json/giftloop/v1/auth/login', {
            method: 'OPTIONS'
        });
        
        if (response.ok || response.status === 405) {
            // API is working, hide notice
            document.getElementById('giftloop-setup-notice').style.display = 'none';
        }
    } catch (error) {
        // API not working, keep notice visible
    }
}

// Test API on page load
setTimeout(testGiftLoopAPI, 1000);

// Test API every 30 seconds
setInterval(testGiftLoopAPI, 30000);
</script>

<?php endif; ?>
