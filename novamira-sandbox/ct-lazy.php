<?php
/* Continental Table - Lazy load + eager first image + mobile hint */
if (!defined('ABSPATH')) { return; }

// Add loading=lazy and decoding=async to all content images that lack them
add_filter('the_content', function($content){
  if (is_admin() || strpos($content,'<img')===false) { return $content; }
  $first = true;
  $content = preg_replace_callback('/<img\b([^>]*)>/i', function($m) use (&$first) {
    $attrs = $m[1];
    // first image = eager (above-the-fold hero), rest = lazy
    if ($first) { $first = false;
      if (stripos($attrs,'loading=')===false) { $attrs .= ' loading="eager" fetchpriority="high"'; }
      if (stripos($attrs,'decoding=')===false) { $attrs .= ' decoding="async"'; }
    } else {
      if (stripos($attrs,'loading=')===false) { $attrs .= ' loading="lazy"'; }
      if (stripos($attrs,'decoding=')===false) { $attrs .= ' decoding="async"'; }
    }
    return '<img' . $attrs . '>';
  }, $content);
  return $content;
}, 3);

// tell browsers to eagerly prefetch DNS for third-party stuff we already use
add_action('wp_head', function(){
  echo '<link rel="dns-prefetch" href="//fonts.googleapis.com">' . "\n";
}, 1);

// Also catch featured images rendered by block templates (archive, category grids)
add_filter('wp_get_attachment_image_attributes', function($attrs, $attachment, $size){
  static $count = 0;
  $count++;
  // First 2 images in a page = eager (hero + first card), rest lazy
  if ($count <= 2) {
    $attrs['loading'] = 'eager';
    if (!isset($attrs['fetchpriority'])) { $attrs['fetchpriority'] = 'high'; }
  } else {
    $attrs['loading'] = 'lazy';
  }
  $attrs['decoding'] = 'async';
  return $attrs;
}, 10, 3);