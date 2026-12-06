<?php
/* Continental Table - Archive & Category SEO (titles + canonical) */
if (!defined('ABSPATH')) { return; }

// keyword-rich titles for category / tag / taxonomy / posts-page archives
add_filter('pre_get_document_title', function($t){
  if (is_admin()) { return $t; }
  if (is_category() || is_tag() || is_tax()) {
    $term = get_queried_object();
    if ($term && !empty($term->name)) {
      return html_entity_decode($term->name) . ' – Recipes from Across the Americas';
    }
  }
  if (is_home()) { // the static posts page (All Recipes)
    return 'All Recipes – The Continental Table';
  }
  return $t;
}, 22);

// canonical link for non-singular views (core already handles singular)
add_action('wp_head', function(){
  if (is_singular()) { return; }
  $canon = '';
  if (is_category() || is_tag() || is_tax()) {
    $l = get_term_link(get_queried_object());
    if (!is_wp_error($l)) { $canon = $l; }
  } elseif (is_home()) {
    $pp = (int) get_option('page_for_posts');
    $canon = $pp ? get_permalink($pp) : home_url('/');
  }
  if ($canon) { echo '<link rel="canonical" href="' . esc_url($canon) . '" />' . "\n"; }
}, 1);