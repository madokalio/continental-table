<?php
/* Continental Table - homepage card ratings (batched, no N+1) */
if (!defined('ABSPATH')) { return; }
add_action('template_redirect', function(){
  if (!is_front_page()) { return; }
  ob_start(function($html){
    $pattern = '#(<h3 [^>]*ct-card-title[^>]*><a href="https://continentaltable\.com/([a-z0-9-]+)/">[^<]*</a></h3>\s*<p class="ct-card-meta[^"]*">)([\s\S]*?)(</p>)#';
    if (!preg_match_all($pattern, $html, $all)) { return $html; }
    $slugs = array_values(array_unique($all[2]));
    if (!$slugs) { return $html; }
    $q = new WP_Query(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>-1,'post_name__in'=>$slugs,'fields'=>'ids','no_found_rows'=>true,'update_post_meta_cache'=>true,'update_post_term_cache'=>false));
    $slugToId = array();
    foreach ($q->posts as $pid) { $slugToId[get_post_field('post_name', $pid)] = $pid; }
    return preg_replace_callback($pattern, function($m) use ($slugToId) {
      if (!isset($slugToId[$m[2]])) { return $m[0]; }
      $pid = $slugToId[$m[2]];
      $c = (int) get_post_meta($pid, '_ct_rating_count', true);
      if ($c < 1) { return $m[0]; }
      $s = (float) get_post_meta($pid, '_ct_rating_sum', true);
      $avg = $s / $c;
      $full = (int) round($avg);
      $stars = str_repeat('&#9733;', $full) . str_repeat('&#9734;', 5 - $full);
      $badge = '<span class="ct-card-stars">' . $stars . ' <em>' . number_format($avg, 1) . ' (' . $c . ')</em></span>';
      return $m[1] . $m[3] . $badge . $m[4];
    }, $html);
  });
}, 1);
