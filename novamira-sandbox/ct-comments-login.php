<?php
/* Continental Table - Login-to-comment prompt */
if (!defined('ABSPATH')) { return; }
add_filter('comment_form_defaults', function($defaults){
  if (is_user_logged_in()) { return $defaults; }
  $login = home_url('/account/?redirect_to=' . rawurlencode(get_permalink()));
  $register = home_url('/account/#register');
  $html = '<div class="ct-login-prompt">'
    . '<p class="ct-login-prompt-title">Join the conversation</p>'
    . '<p class="ct-login-prompt-text">You need an account to leave a comment.</p>'
    . '<div class="ct-login-prompt-actions">'
    . '<a class="ct-login-btn" href="' . esc_url($login) . '">Log in</a>'
    . '<a class="ct-register-link" href="' . esc_url($register) . '">New here? Create an account</a>'
    . '</div></div>';
  $defaults['must_log_in'] = $html;
  return $defaults;
}, 20);