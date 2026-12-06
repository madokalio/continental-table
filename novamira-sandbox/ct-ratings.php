<?php
/* Continental Table - Recipe star ratings */
if (!defined('ABSPATH')) { return; }

// vote handler (front-end POST)
add_action('init', function(){
  if (empty($_POST['ct_rate_post'])) { return; }
  $pid = (int) $_POST['ct_rate_post'];
  $val = isset($_POST['ct_rate_val']) ? (int) $_POST['ct_rate_val'] : 0;
  header('Content-Type: application/json');
  if ($pid < 1 || $val < 1 || $val > 5 || get_post_type($pid) !== 'post') { echo json_encode(array('ok'=>false)); exit; }
  if (!empty($_COOKIE['ct_rated_' . $pid])) {
    $c=(int)get_post_meta($pid,'_ct_rating_count',true); $s=(float)get_post_meta($pid,'_ct_rating_sum',true);
    echo json_encode(array('ok'=>false,'dup'=>true,'avg'=>$c?round($s/$c,1):0,'count'=>$c)); exit;
  }
  $c = (int) get_post_meta($pid,'_ct_rating_count',true) + 1;
  $s = (float) get_post_meta($pid,'_ct_rating_sum',true) + $val;
  update_post_meta($pid,'_ct_rating_count',$c);
  update_post_meta($pid,'_ct_rating_sum',$s);
  setcookie('ct_rated_'.$pid,'1',time()+31536000,'/');
  if (class_exists('\LiteSpeed\Purge')) { try { \LiteSpeed\Purge::purge_post($pid); \LiteSpeed\Purge::purge_url('/'); } catch (\Throwable $e) {} }
  echo json_encode(array('ok'=>true,'avg'=>round($s/$c,1),'count'=>$c)); exit;
});

// widget after the recipe box
add_filter('the_content', function($content){
  if (!is_singular('post') || !in_the_loop() || !is_main_query()) { return $content; }
  if (strpos($content,'ct-recipe-box') === false || strpos($content,'ct-rate') !== false) { return $content; }
  $pid = get_the_ID();
  $c=(int)get_post_meta($pid,'_ct_rating_count',true); $s=(float)get_post_meta($pid,'_ct_rating_sum',true);
  $avg=$c?round($s/$c,1):0;
  $meta=$c ? sprintf('%s from %d rating%s',number_format($avg,1),$c,$c==1?'':'s') : 'Be the first to rate this recipe';
  $w='<div class="ct-rate" data-post="'.$pid.'" data-avg="'.$avg.'">'
    .'<p class="ct-rate-title">Rate this recipe</p>'
    .'<div class="ct-rate-stars">'
    .'<button type="button" data-v="1" aria-label="1 star"></button><button type="button" data-v="2" aria-label="2 stars"></button><button type="button" data-v="3" aria-label="3 stars"></button><button type="button" data-v="4" aria-label="4 stars"></button><button type="button" data-v="5" aria-label="5 stars"></button>'
    .'</div><p class="ct-rate-meta">'.esc_html($meta).'</p></div>';
  $anchor='<div class="ct-download">';
  if (strpos($content,$anchor)!==false){ $content=substr_replace($content,$w.$anchor,strpos($content,$anchor),strlen($anchor)); }
  else { $content.=$w; }
  return $content;
}, 41);

add_action('wp_footer', function(){
  if (!is_singular('post')) { return; }
  echo '<style>'
  .'.ct-rate{margin:1.4rem 0 2rem;text-align:center;background:#fff;border:1px solid var(--ct-rule,#e0dac9);border-radius:18px;padding:1.3rem 1rem 1.1rem;}'
  .'.ct-rate-title{font-family:Fraunces,Georgia,serif;font-size:1.15rem;color:#1f1d18;margin:0 0 .5rem;}'
  .'.ct-rate-stars button{background:none;border:none;cursor:pointer;font-size:1.9rem;line-height:1;padding:.1rem .15rem;color:#d8d2c2;transition:color .15s ease,transform .15s ease;}'
  .'.ct-rate-stars button:before{content:"\2605";}'
  .'.ct-rate-stars button.on{color:var(--ct-ember,#c0552c);}'
  .'.ct-rate-stars button:hover{transform:scale(1.15);}'
  .'.ct-rate-meta{font-family:Inter,system-ui,sans-serif;font-size:.8rem;color:var(--ct-muted,#857c69);margin:.4rem 0 0;}'
  .'</style>'
  .'<script>(function(){var r=document.querySelector(".ct-rate");if(!r)return;var pid=r.getAttribute("data-post"),btns=[].slice.call(r.querySelectorAll("button")),meta=r.querySelector(".ct-rate-meta");function paint(n){btns.forEach(function(b,i){b.classList.toggle("on",i<n);});}paint(Math.round(parseFloat(r.getAttribute("data-avg"))||0));if(localStorage.getItem("ct_rated_"+pid)){r.classList.add("done");}btns.forEach(function(b){b.addEventListener("click",function(){if(localStorage.getItem("ct_rated_"+pid)){meta.textContent="You already rated this recipe \u2014 thank you!";return;}var v=b.getAttribute("data-v");var fd=new FormData();fd.append("ct_rate_post",pid);fd.append("ct_rate_val",v);fetch("/",{method:"POST",body:fd,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(d){if(d&&d.ok){paint(Math.round(d.avg));meta.textContent=d.avg.toFixed?d.avg.toFixed(1)+" from "+d.count+" rating"+(d.count==1?"":"s")+" \u2014 thanks for rating!":"Thanks for rating!";localStorage.setItem("ct_rated_"+pid,"1");}else if(d&&d.dup){meta.textContent="You already rated this recipe \u2014 thank you!";localStorage.setItem("ct_rated_"+pid,"1");}});});});})();</script>';
});