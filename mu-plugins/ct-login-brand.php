<?php
/*
Plugin Name: CT Login Branding
Description: Brands wp-login.php to match The Continental Table.
*/
if (!defined('ABSPATH')) { return; }
add_action('login_enqueue_scripts', function(){
  echo '<style>'
  .'body.login{background:#fbf8f1;}'
  .'#login h1 a{background-image:none!important;text-indent:0!important;width:auto!important;height:auto!important;font-family:Georgia,serif!important;font-size:1.5rem!important;color:#3c5133!important;line-height:1.3!important;}'
  .'.login form{border:1px solid #e0dac9!important;border-radius:16px!important;box-shadow:0 10px 30px rgba(20,18,14,.08)!important;}'
  .'.login #backtoblog a,.login #nav a{color:#c0552c!important;}'
  .'.wp-core-ui .button-primary{background:#c0552c!important;border-color:#c0552c!important;border-radius:999px!important;text-transform:uppercase;font-weight:700;letter-spacing:.05em;}'
  .'.wp-core-ui .button-primary:hover{background:#4e6742!important;border-color:#4e6742!important;}'
  .'.login .message,.login .success{border-left-color:#4e6742!important;}'
  .'</style>';
});
add_filter('login_headerurl', function(){ return home_url('/'); });
add_filter('login_headertext', function(){ return 'The Continental Table'; });