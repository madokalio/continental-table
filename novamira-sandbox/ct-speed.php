<?php
/* Continental Table - Speed: resource hints */
if (!defined('ABSPATH')) { return; }
add_filter('wp_resource_hints', function($hints, $relation){
  if ($relation === 'preconnect') {
    $hints[] = array('href'=>'https://fonts.gstatic.com','crossorigin');
    $hints[] = 'https://fonts.googleapis.com';
  }
  if ($relation === 'dns-prefetch') {
    $hints[] = 'https://www.googletagmanager.com';
    $hints[] = 'https://fonts.googleapis.com';
  }
  return $hints;
}, 10, 2);