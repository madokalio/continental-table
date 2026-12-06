<?php
/*
Plugin Name: CT Newsletter
Description: Simple first-party newsletter signup. Stores subscribers in a DB table. Admin can view at /?ct_subscribers=1
*/
if (!defined('ABSPATH')) { return; }

register_activation_hook(__FILE__, 'ct_nl_table');
function ct_nl_table(){
  global $wpdb;
  $wpdb->query("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ct_subscribers (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, created DATETIME NOT NULL) DEFAULT CHARSET=utf8mb4");
}
add_action('init', function(){
  // ensure table exists (mu-plugins don't fire activation hooks)
  static $done=false; if(!$done){ ct_nl_table(); $done=true; }
  // handle signup POST
  if (isset($_POST['ct_nl_email'])) {
    $back = home_url('/#newsletter');
    // honeypot + time trap
    if (!empty($_POST['ct_hp_nl'])) { wp_safe_redirect($back); exit; }
    $ts = isset($_POST['ct_nl_ts']) ? (int)$_POST['ct_nl_ts'] : 0;
    if ($ts && (time() - $ts) < 3) { wp_safe_redirect($back); exit; }
    $email = sanitize_email(wp_unslash($_POST['ct_nl_email']));
    if (!is_email($email)) { wp_safe_redirect(add_query_arg('nl','bad',$back)); exit; }
    global $wpdb;
    $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ct_subscribers WHERE email=%s",$email));
    if (!$exists) { $wpdb->insert($wpdb->prefix.'ct_subscribers', array('email'=>$email,'created'=>current_time('mysql'))); }
    wp_safe_redirect(add_query_arg('nl', $exists?'dup':'ok', $back)); exit;
  }
  // admin: view subscribers
  if (isset($_GET['ct_subscribers']) && current_user_can('manage_options')) {
    global $wpdb; $rows=$wpdb->get_results("SELECT email,created FROM {$wpdb->prefix}ct_subscribers ORDER BY created DESC");
    $out='<h1>Newsletter subscribers ('.count($rows).')</h1><table border=1 cellpadding=6><tr><th>Email</th><th>Date</th></tr>';
    foreach($rows as $r){ $out.='<tr><td>'.esc_html($r->email).'</td><td>'.esc_html($r->created).'</td></tr>'; }
    wp_die($out.'</table>','Subscribers',array('response'=>200));
  }
});