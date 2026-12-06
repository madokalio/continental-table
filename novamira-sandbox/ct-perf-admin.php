<?php
if (!defined('ABSPATH')) { return; }
// Slow WP Heartbeat to reduce admin-ajax load
add_filter('heartbeat_settings', function ($s) { $s['interval'] = 60; return $s; });
