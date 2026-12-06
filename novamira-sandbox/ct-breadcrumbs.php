<?php
/* Continental Table - Visible Breadcrumbs on posts */
if (!defined('ABSPATH')) { return; }

add_filter('the_content', function($content){
  static $done = false;
  if (is_admin() || $done) { return $content; }
  if (!is_singular('post') || !is_main_query()) { return $content; }
  $done = true;
  $id = get_the_ID();
  $cats = get_the_category($id);
  $home = esc_url(home_url('/'));
  $crumb = '<nav class="ct-crumbs" aria-label="Breadcrumb"><a href="'.$home.'">Home</a>';
  if (!empty($cats)) {
    $c = $cats[0];
    $crumb .= ' <span aria-hidden="true">/</span> <a href="'.esc_url(get_category_link($c->term_id)).'">'.esc_html(html_entity_decode($c->name)).'</a>';
  }
  $crumb .= ' <span aria-hidden="true">/</span> <span class="ct-crumbs-current">'.esc_html(html_entity_decode(get_the_title($id))).'</span></nav>';
  return $crumb . $content;
}, 5);

add_action('wp_head', function(){
  if (!is_singular('post')) { return; }
  echo '<style id="ct-crumbs-css">'
  .'.ct-crumbs{font-family:Inter,system-ui,sans-serif;font-size:.72rem;letter-spacing:.02em;color:var(--ct-muted,#857c69);margin:0 0 1.6rem;text-transform:uppercase;line-height:1.5;}'
  .'.ct-crumbs a{color:var(--ct-ember,#c0552c);text-decoration:none;font-weight:600;}'
  .'.ct-crumbs a:hover{text-decoration:underline;}'
  .'.ct-crumbs span[aria-hidden]{opacity:.45;margin:0 .15rem;}'
  .'.ct-crumbs-current{color:var(--ct-muted,#857c69);font-weight:600;}'
  .'</style>';
});