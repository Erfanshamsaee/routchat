<?php
if (!defined('ABSPATH')) exit;
class Routchat_DB {
    public static function tables() {
        global $wpdb;
        return ['sessions'=>$wpdb->prefix.'routchat_sessions','conversations'=>$wpdb->prefix.'routchat_conversations','messages'=>$wpdb->prefix.'routchat_messages','events'=>$wpdb->prefix.'routchat_events'];
    }
    public static function activate() {
        global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php'; $t=self::tables(); $charset=$wpdb->get_charset_collate();
        $sql1="CREATE TABLE {$t['sessions']} (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,token_hash char(64) NOT NULL,user_id bigint(20) unsigned NOT NULL DEFAULT 0,visitor_key varchar(80) NOT NULL DEFAULT '',created_at datetime NOT NULL,last_seen datetime NOT NULL,PRIMARY KEY  (id),UNIQUE KEY token_hash (token_hash),KEY user_id (user_id),KEY visitor_key (visitor_key)) $charset;";
        $sql2="CREATE TABLE {$t['conversations']} (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,session_id bigint(20) unsigned NOT NULL,user_id bigint(20) unsigned NOT NULL DEFAULT 0,title varchar(190) NOT NULL DEFAULT 'گفتگوی جدید',status varchar(20) NOT NULL DEFAULT 'open',created_at datetime NOT NULL,updated_at datetime NOT NULL,PRIMARY KEY  (id),KEY session_id (session_id),KEY user_id (user_id),KEY updated_at (updated_at)) $charset;";
        $sql3="CREATE TABLE {$t['messages']} (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,conversation_id bigint(20) unsigned NOT NULL,role varchar(20) NOT NULL,content longtext NOT NULL,metadata longtext NULL,created_at datetime NOT NULL,PRIMARY KEY  (id),KEY conversation_id (conversation_id),KEY created_at (created_at)) $charset;";
        $sql4="CREATE TABLE {$t['events']} (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,conversation_id bigint(20) unsigned NOT NULL DEFAULT 0,event_type varchar(80) NOT NULL,payload longtext NULL,created_at datetime NOT NULL,PRIMARY KEY  (id),KEY conversation_id (conversation_id),KEY event_type (event_type)) $charset;";
        dbDelta($sql1);dbDelta($sql2);dbDelta($sql3);dbDelta($sql4);update_option('routchat_db_version',ROUTCHAT_VERSION);
        if(get_option('routchat_settings',null)===null)add_option('routchat_settings',['webhook_url'=>'','webhook_secret'=>wp_generate_password(40,false,false),'bot_name'=>'Routchat','welcome_message'=>'سلام! چطور می‌توانم کمکتان کنم؟','enable_product_search'=>1,'send_products_to_ai'=>1,'retention_days'=>0]);
    }
    public static function maybe_upgrade(){if(get_option('routchat_db_version')!==ROUTCHAT_VERSION)self::activate();}
    public static function now(){return current_time('mysql',true);}
    public static function log_event($conversation_id,$type,$payload=[]){global $wpdb;$t=self::tables();$wpdb->insert($t['events'],['conversation_id'=>absint($conversation_id),'event_type'=>sanitize_key($type),'payload'=>wp_json_encode($payload),'created_at'=>self::now()]);}
    public static function cleanup_expired_data(){
        global $wpdb;$days=absint(self::setting('retention_days',0));if(!$days)return;$t=self::tables();$cutoff=gmdate('Y-m-d H:i:s',time()-($days*DAY_IN_SECONDS));
        $old_ids=$wpdb->get_col($wpdb->prepare("SELECT id FROM {$t['conversations']} WHERE updated_at < %s",$cutoff));
        if($old_ids){$ids=implode(',',array_map('absint',$old_ids));$wpdb->query("DELETE FROM {$t['messages']} WHERE conversation_id IN ({$ids})");$wpdb->query("DELETE FROM {$t['events']} WHERE conversation_id IN ({$ids})");$wpdb->query("DELETE FROM {$t['conversations']} WHERE id IN ({$ids})");}
        $wpdb->query($wpdb->prepare("DELETE FROM {$t['sessions']} WHERE last_seen < %s AND id NOT IN (SELECT session_id FROM {$t['conversations']})",$cutoff));
    }
    public static function setting($key,$default=''){$settings=get_option('routchat_settings',[]);return isset($settings[$key])?$settings[$key]:$default;}
}