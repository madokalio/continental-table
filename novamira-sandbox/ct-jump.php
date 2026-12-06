<?php
/* Continental Table - Jump to Recipe button */
if (!defined('ABSPATH')) { return; }
add_filter('the_content', function($content){
  static $done = false;
  if (is_admin() || $done) { return $content; }
  if (!is_singular('post') || !is_main_query()) { return $content; }
  if (strpos($content, 'ct-recipe-box') === false) { return $content; }
  $done = true;
  $content = preg_replace('/<div class="ct-recipe-box"/', '<div id="ct-recipe" class="ct-recipe-box"', $content, 1);
  $btn = '<div class="ct-jump-wrap"><a class="ct-jump" href="#ct-recipe">Jump to Recipe <span aria-hidden="true">&darr;</span></a></div>';
  return $btn . $content;
}, 4);
add_action('wp_head', function(){
  if (!is_singular('post')) { return; }
  echo '<style id="ct-jump-css">'
  .'.ct-jump-wrap{margin:0 0 1.7rem;}'
  .'.ct-jump{display:inline-flex;align-items:center;gap:.45rem;font-family:Inter,system-ui,sans-serif;font-weight:700;font-size:.72rem;letter-spacing:.09em;text-transform:uppercase;color:#fff;background:var(--ct-ember,#c0552c);padding:.6rem 1.4rem;border-radius:999px;text-decoration:none;transition:background .3s ease,transform .3s ease;box-shadow:0 6px 16px rgba(192,85,44,.22);}'
  .'.ct-jump:hover{background:var(--ct-olive,#4e6742);transform:translateY(-2px);}'
  .'html{scroll-behavior:smooth;}'
  .'#ct-recipe{scroll-margin-top:90px;}'
  .'</style>';
});