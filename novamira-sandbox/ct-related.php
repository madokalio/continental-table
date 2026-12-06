<?php
/* Continental Table - Related Recipes (dynamic internal linking) */
if (!defined('ABSPATH')) { return; }

if (!function_exists('ct_related_recipes_html')) {
  function ct_related_recipes_html($post_id) {
    $cats = get_the_category($post_id);
    $catId = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->term_id : 0;
    $ids = array();
    if ($catId) {
      $q = new WP_Query(array(
        'post_type'=>'post','posts_per_page'=>3,'post__not_in'=>array($post_id),
        'category__in'=>array($catId),'orderby'=>'rand','no_found_rows'=>true,
        'ignore_sticky_posts'=>true,'fields'=>'ids','post_status'=>'publish',
      ));
      $ids = $q->posts;
    }
    if (count($ids) < 3) {
      $exclude = array_merge(array($post_id), $ids);
      $q2 = new WP_Query(array(
        'post_type'=>'post','posts_per_page'=>(3-count($ids)),'post__not_in'=>$exclude,
        'orderby'=>'rand','no_found_rows'=>true,'ignore_sticky_posts'=>true,
        'fields'=>'ids','post_status'=>'publish',
      ));
      $ids = array_merge($ids, $q2->posts);
    }
    if (empty($ids)) { return ''; }
    $cards = '';
    foreach ($ids as $rid) {
      $url = get_permalink($rid);
      $title = get_the_title($rid);
      $rc = get_the_category($rid);
      $catName = (!empty($rc)) ? $rc[0]->name : '';
      $thumb = get_the_post_thumbnail_url($rid, 'medium_large');
      if (!$thumb) { $thumb = get_the_post_thumbnail_url($rid, 'large'); }
      $img = $thumb ? '<span class="ct-related-thumb"><img src="'.esc_url($thumb).'" alt="'.esc_attr($title).'" loading="lazy" decoding="async"></span>' : '';
      $cards .= '<a class="ct-related-card" href="'.esc_url($url).'">'.$img.'<span class="ct-related-cat">'.esc_html($catName).'</span><span class="ct-related-name">'.esc_html($title).'</span></a>';
    }
    return '<div class="ct-related"><p class="ct-related-eyebrow">Keep Exploring</p><h2 class="ct-related-title">More Recipes to Try</h2><div class="ct-related-grid">'.$cards.'</div></div>';
  }
}

add_filter('the_content', function($content){
  static $done = false;
  if (is_admin() || $done) { return $content; }
  if (!is_singular('post') || !is_main_query()) { return $content; }
  $done = true;
  return $content . ct_related_recipes_html(get_the_ID());
}, 40);

add_action('wp_head', function(){
  if (!is_singular('post')) { return; }
  echo '<style id="ct-related-css">'
  .'.ct-related{max-width:var(--wp--style--global--content-size,760px);margin:3rem auto 0;padding-top:2rem;border-top:1px solid var(--ct-rule,#e0dac9);}'
  .'.ct-related-eyebrow{font-family:Inter,system-ui,sans-serif;font-size:.7rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--ct-ember,#c0552c);margin:0 0 .3rem;}'
  .'.ct-related-title{font-family:Fraunces,Georgia,serif;font-size:1.6rem;line-height:1.15;margin:0 0 1.4rem;color:var(--ct-charcoal,#1f1d18);}'
  .'.ct-related-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1.2rem;}'
  .'.ct-related-card{display:flex;flex-direction:column;text-decoration:none;background:var(--ct-surface,#fbf8f1);border:1px solid var(--ct-rule,#e0dac9);border-radius:14px;overflow:hidden;transition:transform .35s cubic-bezier(.22,1,.36,1),box-shadow .3s ease;}'
  .'.ct-related-card:hover{transform:translateY(-4px);box-shadow:0 12px 26px rgba(20,18,14,.13);}'
  .'.ct-related-thumb{display:block;aspect-ratio:16/10;overflow:hidden;}'
  .'.ct-related-thumb img{width:100%;height:100%;object-fit:cover;display:block;}'
  .'.ct-related-cat{font-family:Inter,system-ui,sans-serif;font-size:.6rem;letter-spacing:.13em;text-transform:uppercase;font-weight:700;color:var(--ct-ember,#c0552c);padding:.7rem .8rem .1rem;}'
  .'.ct-related-name{font-family:Fraunces,Georgia,serif;font-size:1rem;line-height:1.25;color:var(--ct-charcoal,#1f1d18);padding:0 .8rem .9rem;}'
  .'@media(max-width:680px){.ct-related-grid{grid-template-columns:1fr;gap:.9rem;}.ct-related-card{flex-direction:row;align-items:center;}.ct-related-thumb{width:120px;min-width:120px;aspect-ratio:1/1;}.ct-related-name{padding:.2rem .9rem .2rem 0;}.ct-related-cat{padding:.7rem .9rem .1rem 0;}}'
  .'</style>';
});