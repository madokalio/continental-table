<?php
/*
Plugin Name: CT Spam Guard
Description: Lightweight honeypot + time-trap spam protection for comments and registration.
*/
if (!defined('ABSPATH')) { return; }

// ---- Registration protection (runs on wp-login.php via mu-plugin) ----
add_action('register_form', function(){
  echo '<p style="position:absolute;left:-9999px;" aria-hidden="true"><label>Leave this field empty<input type="text" name="ct_hp_reg" tabindex="-1" autocomplete="off" value=""></label></p>';
  echo '<input type="hidden" name="ct_reg_ts" value="' . esc_attr(time()) . '">';
});
add_filter('registration_errors', function($errors){
  if (!empty($_POST['ct_hp_reg'])) { $errors->add('ct_spam','Registration blocked.'); }
  $ts = isset($_POST['ct_reg_ts']) ? (int) $_POST['ct_reg_ts'] : 0;
  if ($ts && (time() - $ts) < 3) { $errors->add('ct_spam','Please take a moment and try again.'); }
  return $errors;
}, 10, 1);

// ---- Comment protection ----
if (!function_exists('ct_comment_hp')) {
  function ct_comment_hp(){
    echo '<p style="position:absolute;left:-9999px;" aria-hidden="true"><label>Leave this field empty<input type="text" name="ct_hp_c" tabindex="-1" autocomplete="off" value=""></label></p>';
    echo '<input type="hidden" name="ct_c_ts" value="' . esc_attr(time()) . '">';
  }
}
add_action('comment_form_after_fields', 'ct_comment_hp');
add_action('comment_form_logged_in_after', 'ct_comment_hp');
add_filter('preprocess_comment', function($commentdata){
  if (!empty($_POST['ct_hp_c'])) { wp_die('Your comment could not be posted.', 'Comment blocked', array('response'=>403,'back_link'=>true)); }
  $ts = isset($_POST['ct_c_ts']) ? (int) $_POST['ct_c_ts'] : 0;
  if ($ts && (time() - $ts) < 3) { wp_die('Please take a moment before posting.', 'Slow down', array('response'=>403,'back_link'=>true)); }
  return $commentdata;
});