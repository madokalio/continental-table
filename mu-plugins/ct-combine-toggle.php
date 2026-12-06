<?php
/* Continental Table - Emergency CSS-combine revert
 * Visit /?ct_combine=off  (must be logged in as admin) to instantly turn CSS combine off.
 * Visit /?ct_combine=on   to turn it back on.
 */
if (!defined('ABSPATH')) { return; }
add_action('init', function(){
  if (!isset($_GET['ct_combine'])) { return; }
  if (!current_user_can('manage_options')) { return; }
  $v = $_GET['ct_combine'] === 'off' ? 0 : 1;
  update_option('litespeed.conf.optm-css_comb', $v);
  if (class_exists('\LiteSpeed\Purge')) { try { \LiteSpeed\Purge::purge_all('ct-combine-toggle'); } catch (\Throwable $e) {} }
  do_action('litespeed_purge_all');
  wp_die('CSS combine set to: ' . ($v ? 'ON' : 'OFF') . '. Cache purged. You can now revisit the site.', 'CT Combine Toggle', array('response'=>200,'back_link'=>true));
});