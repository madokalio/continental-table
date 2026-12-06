<?php
/*
Plugin Name: CT No Self Pings
Description: Stops the site from sending pingbacks to its own posts (internal links no longer create comment noise). External pingbacks still work.
*/
if (!defined('ABSPATH')) { exit; }
add_action('pre_ping', function (&$links) {
  $home = home_url();
  foreach ($links as $i => $link) {
    if (is_string($link) && strpos($link, $home) === 0) {
      unset($links[$i]);
    }
  }
});