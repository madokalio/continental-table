<?php
/* Continental Table - Branded Sign In / Register page (/account/) */
if (!defined('ABSPATH')) { return; }

function ct_is_account_page(){ return is_page('account'); }

add_filter('the_content', function($content){
  if (!ct_is_account_page() || !in_the_loop() || !is_main_query()) { return $content; }
  if (is_user_logged_in()) {
    $u = wp_get_current_user();
    return '<div class="ct-auth-wrap"><div class="ct-auth-card" style="text-align:center">'
      .'<h2 class="ct-auth-title">You&rsquo;re signed in</h2>'
      .'<p class="ct-auth-sub">Welcome back, '.esc_html($u->display_name).'.</p>'
      .'<p style="margin-top:1.2rem"><a class="ct-auth-btn" href="'.esc_url(home_url('/')).'">Back to the Table</a></p>'
      .'<p class="ct-auth-alt"><a href="'.esc_url(wp_logout_url(home_url('/'))).'">Log out</a></p>'
      .'</div></div>';
  }
  $redirect = isset($_GET['redirect_to']) ? esc_url_raw(wp_unslash($_GET['redirect_to'])) : home_url('/');
  if (strpos($redirect, home_url()) !== 0) { $redirect = home_url('/'); }
  $login = wp_login_form(array('echo'=>false,'redirect'=>$redirect,'label_username'=>'Username or email','label_password'=>'Password','label_remember'=>'Remember me','label_log_in'=>'Log In','remember'=>true));
  $reg_action = esc_url(site_url('wp-login.php?action=register','login_post'));
  $checkemail = isset($_GET['checkemail']) && $_GET['checkemail']==='registered';
  $notice = $checkemail ? '<p class="ct-auth-notice">Registration complete &mdash; check your email to set your password.</p>' : '';
  $register = '<form class="ct-reg-form" action="'.$reg_action.'" method="post">'
    .'<p><label for="ct_user_login">Username</label><input type="text" name="user_login" id="ct_user_login" autocomplete="username" required></p>'
    .'<p><label for="ct_user_email">Email</label><input type="email" name="user_email" id="ct_user_email" autocomplete="email" required></p>'
    .'<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave this field empty<input type="text" name="ct_hp_reg" tabindex="-1" autocomplete="off" value=""></label></p>'
    .'<input type="hidden" name="ct_reg_ts" value="'.esc_attr(time()).'">'
    .'<p class="ct-auth-note">We&rsquo;ll email you a link to set your password.</p>'
    .'<p><button type="submit" class="ct-auth-btn">Create Account</button></p>'
    .'</form>';
  $show_reg = isset($_GET['register']);
  $page_url = get_permalink();
  $hl = $show_reg ? ' style="display:none"' : '';
  $hr = $show_reg ? '' : ' style="display:none"';
  $sw_login = '<p class="ct-auth-switch">New to Continental Table? <a href="'.esc_url(add_query_arg('register','1',$page_url)).'" class="ct-auth-toggle" data-target="reg">Create an account</a></p>';
  $sw_reg = '<p class="ct-auth-switch">Already have an account? <a href="'.esc_url($page_url).'" class="ct-auth-toggle" data-target="login">Log in</a></p>';
  $js = '<script>(function(){var w=document.querySelector(".ct-auth-wrap");if(!w)return;var lg=w.querySelector(".ct-auth-login"),rg=w.querySelector(".ct-auth-register");if(!lg||!rg)return;function s(t){var r=(t=="reg");lg.style.display=r?"none":"";rg.style.display=r?"":"none";}if(location.hash=="#register")s("reg");w.querySelectorAll(".ct-auth-toggle").forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();s(a.getAttribute("data-target"));});});})();</script>';
  return '<div class="ct-auth-wrap">'.$notice
    .'<div class="ct-auth-card ct-auth-login"'.$hl.'><h2 class="ct-auth-title">Log in</h2><p class="ct-auth-sub">Good to see you again.</p>'.$login.'<p class="ct-auth-alt"><a href="'.esc_url(wp_lostpassword_url()).'">Forgot your password?</a></p>'.$sw_login.'</div>'
    .'<div class="ct-auth-card ct-auth-register" id="register"'.$hr.'><h2 class="ct-auth-title">Create an account</h2><p class="ct-auth-sub">Join the conversation at the table.</p>'.$register.$sw_reg.'</div>'
    .'</div>'.$js;
}, 9);

add_action('wp_head', function(){
  if (!ct_is_account_page()) { return; }
  echo '<style id="ct-auth-css">'
  .'.ct-auth-wrap{max-width:460px;margin:1rem auto 2.5rem;}'
  .'.ct-auth-switch{font-family:Inter,system-ui,sans-serif;font-size:.85rem;color:var(--ct-muted,#857c69);margin-top:1.1rem!important;padding-top:1rem;border-top:1px solid var(--ct-rule,#e0dac9);}.ct-auth-switch a{color:var(--ct-ember,#c0552c);text-decoration:none;font-weight:700;}.ct-auth-switch a:hover{text-decoration:underline;}'
  .'.ct-auth-notice{background:#eef3ea;border:1px solid var(--ct-olive,#4e6742);color:var(--ct-olive-deep,#3c5133);border-radius:12px;padding:.9rem 1.2rem;font-family:Inter,system-ui,sans-serif;font-size:.9rem;}'
  .'.ct-auth-card{background:#fff;border:1px solid var(--ct-rule,#e0dac9);border-radius:20px;padding:1.8rem 1.7rem 1.6rem;box-shadow:0 10px 30px rgba(20,18,14,.06);}'
  .'.ct-auth-title{font-family:Fraunces,Georgia,serif;font-size:1.45rem;margin:0 0 .25rem;color:var(--ct-charcoal,#1f1d18);}'
  .'.ct-auth-sub{font-family:Inter,system-ui,sans-serif;font-size:.86rem;color:var(--ct-muted,#857c69);margin:0 0 1.2rem;}'
  .'.ct-auth-card label{display:block;font-family:Inter,system-ui,sans-serif;font-size:.78rem;font-weight:700;letter-spacing:.04em;color:var(--ct-charcoal,#1f1d18);margin:0 0 .35rem;}'
  .'.ct-auth-card input[type=text],.ct-auth-card input[type=password],.ct-auth-card input[type=email]{width:100%;box-sizing:border-box;font-family:Inter,system-ui,sans-serif;font-size:.92rem;padding:.72rem 1rem;border:1px solid var(--ct-rule,#e0dac9);border-radius:12px;background:#fbfaf7;color:#1f1d18;}'
  .'.ct-auth-card input:focus{outline:none;border-color:var(--ct-ember,#c0552c);background:#fff;box-shadow:0 0 0 3px rgba(192,85,44,.12);}'
  .'.ct-auth-card p{margin:0 0 .95rem;}'
  .'.ct-auth-card .login-remember{font-family:Inter,system-ui,sans-serif;font-size:.8rem;color:var(--ct-muted,#857c69);}'
  .'.ct-auth-card .login-remember label{display:inline;font-weight:500;}'
  .'.ct-auth-btn,.ct-auth-card input[type=submit]{font-family:Inter,system-ui,sans-serif;font-weight:700;font-size:.76rem;letter-spacing:.07em;text-transform:uppercase;color:#fff!important;background:var(--ct-ember,#c0552c);border:none;padding:.8rem 2rem;border-radius:999px;cursor:pointer;text-decoration:none;display:inline-block;transition:background .3s ease,transform .3s ease;}'
  .'.ct-auth-btn:hover,.ct-auth-card input[type=submit]:hover{background:var(--ct-olive,#4e6742);transform:translateY(-2px);}'
  .'.ct-auth-alt{font-family:Inter,system-ui,sans-serif;font-size:.8rem;margin-top:.4rem;}'
  .'.ct-auth-alt a{color:var(--ct-ember,#c0552c);text-decoration:none;font-weight:600;}'
  .'.ct-auth-note{font-family:Inter,system-ui,sans-serif;font-size:.78rem;color:var(--ct-muted,#857c69);}'
  .'</style>';
});