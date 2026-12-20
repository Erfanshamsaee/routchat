<?php
if (!defined('ABSPATH')) exit;
class Routchat_REST {
    public static function init(){add_action('rest_api_init',[__CLASS__,'routes']);}
    public static function routes(){
        register_rest_route('routchat/v1','/session',['methods'=>'POST','callback'=>[__CLASS__,'create_session'],'permission_callback'=>'__return_true']);
        register_rest_route('routchat/v1','/conversation',['methods'=>'POST','callback'=>[__CLASS__,'create_conversation'],'permission_callback'=>'__return_true']);
        register_rest_route('routchat/v1','/messages',['methods'=>'GET','callback'=>[__CLASS__,'get_messages'],'permission_callback'=>'__return_true','args'=>['conversation_id'=>['required'=>true,'sanitize_callback'=>'absint']]]);
        register_rest_route('routchat/v1','/message',['methods'=>'POST','callback'=>[__CLASS__,'send_message'],'permission_callback'=>'__return_true']);
        register_rest_route('routchat/v1','/products',['methods'=>'GET','callback'=>[__CLASS__,'search_products'],'permission_callback'=>'__return_true']);
        register_rest_route('routchat/v1','/health',['methods'=>'GET','callback'=>function(){return rest_ensure_response(['ok'=>true,'version'=>ROUTCHAT_VERSION]);},'permission_callback'=>'__return_true']);
    }
    private static function client_rate_limit($bucket,$limit,$window=60){
        $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'unknown';$key='routchat_'.sanitize_key($bucket).'_'.hash('sha256',$ip);$count=(int)get_transient($key);
        if($count >= $limit)return new WP_Error('routchat_rate_limit','درخواست‌های زیادی ارسال شده است؛ کمی بعد دوباره تلاش کنید.',['status'=>429]);set_transient($key,$count+1,max(1,(int)$window));return true;
    }
    private static function token(WP_REST_Request $request){$token=$request->get_header('x-routchat-session');if(!$token)$token=$request->get_param('session_token');return is_string($token)?trim($token):'';}
    private static function session(WP_REST_Request $request){
        global $wpdb;$token=self::token($request);if(!$token||!preg_match('/^[a-f0-9]{64}$/i',$token))return new WP_Error('routchat_invalid_session','نشست معتبر نیست.',['status'=>401]);
        $t=Routchat_DB::tables();$hash=hash('sha256',$token);$session=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['sessions']} WHERE token_hash = %s",$hash));
        if(!$session)return new WP_Error('routchat_invalid_session','نشست پیدا نشد؛ دوباره تلاش کنید.',['status'=>401]);$wpdb->update($t['sessions'],['last_seen'=>Routchat_DB::now()],['id'=>$session->id]);return $session;
    }
    public static function create_session(WP_REST_Request $request){
        $limited=self::client_rate_limit('new_session',10);if(is_wp_error($limited))return $limited;global $wpdb;$t=Routchat_DB::tables();$token=bin2hex(random_bytes(32));$visitor=sanitize_text_field((string)$request->get_param('visitor_key'));$visitor=substr($visitor,0,80);
        $wpdb->insert($t['sessions'],['token_hash'=>hash('sha256',$token),'user_id'=>get_current_user_id(),'visitor_key'=>$visitor,'created_at'=>Routchat_DB::now(),'last_seen'=>Routchat_DB::now()]);
        if(!$wpdb->insert_id)return new WP_Error('routchat_session_error','ساخت نشست انجام نشد.',['status'=>500]);return rest_ensure_response(['session_token'=>$token,'session_id'=>(int)$wpdb->insert_id]);
    }
    public static function create_conversation(WP_REST_Request $request){
        global $wpdb;$session=self::session($request);if(is_wp_error($session))return $session;$t=Routchat_DB::tables();$title=sanitize_text_field($request->get_param('title')?:'گفتگوی جدید');
        $wpdb->insert($t['conversations'],['session_id'=>$session->id,'user_id'=>(int)$session->user_id,'title'=>mb_substr($title,0,190),'status'=>'open','created_at'=>Routchat_DB::now(),'updated_at'=>Routchat_DB::now()]);
        if(!$wpdb->insert_id)return new WP_Error('routchat_conversation_error','ساخت گفتگو انجام نشد.',['status'=>500]);return rest_ensure_response(['conversation_id'=>(int)$wpdb->insert_id,'title'=>$title]);
    }
    private static function owned_conversation($conversation_id,$session){global $wpdb;$t=Routchat_DB::tables();return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['conversations']} WHERE id = %d AND session_id = %d",absint($conversation_id),absint($session->id)));}
    public static function get_messages(WP_REST_Request $request){
        global $wpdb;$session=self::session($request);if(is_wp_error($session))return $session;$conversation_id=absint($request['conversation_id']);
        if(!self::owned_conversation($conversation_id,$session))return new WP_Error('routchat_forbidden','به این گفتگو دسترسی ندارید.',['status'=>403]);$t=Routchat_DB::tables();
        $rows=$wpdb->get_results($wpdb->prepare("SELECT id, role, content, created_at FROM {$t['messages']} WHERE conversation_id = %d ORDER BY id ASC LIMIT 200",$conversation_id),ARRAY_A);return rest_ensure_response(['messages'=>$rows]);
    }
    public static function send_message(WP_REST_Request $request){
        global $wpdb;$session=self::session($request);if(is_wp_error($session))return $session;$conversation_id=absint($request->get_param('conversation_id'));$content=trim(wp_strip_all_tags((string)$request->get_param('message')));
        if(!$conversation_id||!$content)return new WP_Error('routchat_bad_request','شناسه گفتگو و متن پیام الزامی است.',['status'=>400]);if(mb_strlen($content)>5000)return new WP_Error('routchat_too_long','پیام بیش از حد طولانی است.',['status'=>400]);
        $conversation=self::owned_conversation($conversation_id,$session);if(!$conversation)return new WP_Error('routchat_forbidden','به این گفتگو دسترسی ندارید.',['status'=>403]);
        $rate_key='routchat_rate_'.$session->id;$count=(int)get_transient($rate_key);if($count>=20)return new WP_Error('routchat_rate_limit','تعداد پیام‌ها زیاد است؛ کمی بعد دوباره تلاش کنید.',['status'=>429]);set_transient($rate_key,$count+1,MINUTE_IN_SECONDS);
        $t=Routchat_DB::tables();$inserted=$wpdb->insert($t['messages'],['conversation_id'=>$conversation_id,'role'=>'user','content'=>$content,'metadata'=>null,'created_at'=>Routchat_DB::now()]);
        if(!$inserted)return new WP_Error('routchat_storage_error','ذخیره پیام انجام نشد؛ دوباره تلاش کنید.',['status'=>500]);$user_message_id=(int)$wpdb->insert_id;$wpdb->update($t['conversations'],['updated_at'=>Routchat_DB::now()],['id'=>$conversation_id]);
        $products=[];if(Routchat_DB::setting('enable_product_search',1))$products=self::product_lookup($content,5);
        $history=$wpdb->get_results($wpdb->prepare("SELECT role, content FROM {$t['messages']} WHERE conversation_id = %d ORDER BY id DESC LIMIT 12",$conversation_id),ARRAY_A);$history=array_reverse($history?:[]);
        $reply=self::call_webhook($conversation_id,$content,$history,$products,$session);
        if(is_wp_error($reply)){Routchat_DB::log_event($conversation_id,'webhook_error',['message'=>$reply->get_error_message()]);$reply='پیام شما ثبت شد، اما در حال حاضر امکان دریافت پاسخ هوشمند وجود ندارد. لطفاً اتصال سرویس هوش مصنوعی را بررسی کنید یا کمی بعد دوباره تلاش کنید.';}
        $wpdb->insert($t['messages'],['conversation_id'=>$conversation_id,'role'=>'assistant','content'=>$reply,'metadata'=>wp_json_encode(['products'=>$products]),'created_at'=>Routchat_DB::now()]);
        Routchat_DB::log_event($conversation_id,'message_sent',['user_message_id'=>$user_message_id]);return rest_ensure_response(['reply'=>$reply,'products'=>$products]);
    }
    private static function call_webhook($conversation_id,$message,$history,$products,$session){
        $url=trim(Routchat_DB::setting('webhook_url'));if(!$url)return new WP_Error('routchat_no_webhook','Webhook تنظیم نشده است.');
        if(!wp_http_validate_url($url)||wp_parse_url($url,PHP_URL_SCHEME)!=='https')return new WP_Error('routchat_bad_webhook','آدرس Webhook باید یک URL معتبر HTTPS باشد.');
        $payload=['source'=>'routchat','conversation_id'=>(int)$conversation_id,'user_id'=>(int)get_current_user_id(),'message'=>$message,'history'=>$history,'products'=>Routchat_DB::setting('send_products_to_ai',1)?$products:[],'site'=>home_url()];
        $secret=Routchat_DB::setting('webhook_secret');$response=wp_safe_remote_post($url,['timeout'=>35,'redirection'=>0,'limit_response_size'=>65536,'headers'=>['Content-Type'=>'application/json','X-Routchat-Secret'=>$secret],'body'=>wp_json_encode($payload)]);
        if(is_wp_error($response))return $response;$code=wp_remote_retrieve_response_code($response);$body=json_decode(wp_remote_retrieve_body($response),true);
        if($code<200||$code>=300)return new WP_Error('routchat_webhook_http','Webhook پاسخ موفقی نداد. HTTP '.$code);if(!is_array($body))return new WP_Error('routchat_webhook_json','پاسخ Webhook باید JSON باشد.');
        $reply=$body['reply']??$body['output']??$body['text']??($body['data']['reply']??'');if(is_array($reply))$reply=wp_json_encode($reply,JSON_UNESCAPED_UNICODE);$reply=trim(wp_strip_all_tags((string)$reply));return $reply!==''?$reply:new WP_Error('routchat_empty_reply','پاسخ متنی در خروجی Webhook پیدا نشد.');
    }
    private static function product_lookup($query,$limit=5){
        if(!function_exists('wc_get_products'))return [];$products=wc_get_products(['status'=>'publish','limit'=>$limit,'s'=>$query,'orderby'=>'relevance']);$out=[];
        foreach($products as $product)$out[]=['id'=>$product->get_id(),'name'=>$product->get_name(),'price'=>wp_strip_all_tags(wc_price($product->get_price())),'permalink'=>get_permalink($product->get_id()),'image'=>wp_get_attachment_image_url($product->get_image_id(),'woocommerce_thumbnail')?:'','in_stock'=>$product->is_in_stock(),'sku'=>$product->get_sku()];return $out;
    }
    public static function search_products(WP_REST_Request $request){
        $limited=self::client_rate_limit('product_search',30);if(is_wp_error($limited))return $limited;$query=sanitize_text_field((string)$request->get_param('q'));if(mb_strlen($query)<2)return rest_ensure_response(['products'=>[]]);return rest_ensure_response(['products'=>self::product_lookup($query,10)]);
    }
}