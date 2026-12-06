<?php
/* Continental Table - live tag links */
if (!defined('ABSPATH')) { return; }
add_filter('the_content', function ($content) {
  if (is_admin() || strpos($content, 'ct-tag') === false) { return $content; }
  $q = chr(34);
  $pattern = '#<a class=' . $q . 'ct-tag' . $q . ' href=' . $q . '[^' . $q . ']*' . $q . '>([^<]+)</a>#';
  return preg_replace_callback($pattern, function ($m) {
    $q = chr(34);
    $label = html_entity_decode(wp_strip_all_tags($m[1]), ENT_QUOTES, 'UTF-8');
    if (strcasecmp($label, 'Gluten Free') === 0) { $label = 'Gluten-Free'; }
    if (strcasecmp($label, 'Weeknight') === 0) { $label = 'Weeknight Cooking'; }
    $href = '';
    $term = get_term_by('name', $label, 'post_tag');
    if ($term && !is_wp_error($term)) {
      $link = get_term_link($term);
      if (!is_wp_error($link)) { $href = $link; }
    }
    if ($href === '') { $href = home_url('/?s=' . rawurlencode($label)); }
    return '<a class=' . $q . 'ct-tag' . $q . ' href=' . $q . esc_url($href) . $q . '>' . $m[1] . '</a>';
  }, $content);
});