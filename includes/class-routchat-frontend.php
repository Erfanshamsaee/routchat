<?php
if (!defined('ABSPATH')) exit;
class Routchat_Frontend {
    public static function init() { add_shortcode('routchat', [__CLASS__, 'shortcode']); add_action('wp_enqueue_scripts', [__CLASS__, 'register_assets']); }
    public static function register_assets() {
        wp_register_style('routchat-style', ROUTCHAT_URL . 'assets/chat.css', [], ROUTCHAT_VERSION);
        wp_register_script('routchat-script', ROUTCHAT_URL . 'assets/chat.js', [], ROUTCHAT_VERSION, true);
    }
    public static function shortcode($atts = []) {
        wp_enqueue_style('routchat-style'); wp_enqueue_script('routchat-script');
        $id='routchat-'.wp_generate_password(7,false,false);
        wp_localize_script('routchat-script','RoutchatConfig',['api'=>esc_url_raw(rest_url('routchat/v1')),'botName'=>Routchat_DB::setting('bot_name','Routchat'),'welcome'=>Routchat_DB::setting('welcome_message','سلام! چطور می‌توانم کمکتان کنم؟'),'loggedIn'=>is_user_logged_in()]);
        ob_start(); ?>
        <div class="routchat-widget" id="<?php echo esc_attr($id); ?>" dir="rtl">
            <div class="routchat-header"><div class="routchat-avatar">R</div><div><strong><?php echo esc_html(Routchat_DB::setting('bot_name','Routchat')); ?></strong><small>پشتیبان هوشمند فروشگاه</small></div><span class="routchat-online"></span></div>
            <div class="routchat-messages" aria-live="polite"><div class="routchat-message assistant"><?php echo esc_html(Routchat_DB::setting('welcome_message','سلام! چطور می‌توانم کمکتان کنم؟')); ?></div></div>
            <div class="routchat-products" hidden></div>
            <form class="routchat-form"><textarea rows="1" maxlength="5000" placeholder="پیامتان را بنویسید..." aria-label="متن پیام"></textarea><button type="submit" aria-label="ارسال پیام">➤</button></form>
            <div class="routchat-footer">قدرت‌گرفته از Routchat</div>
        </div>
        <?php return ob_get_clean();
    }
}