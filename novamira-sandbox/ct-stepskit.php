<?php
/* Continental Table - step-by-step image strip builder (agent tooling) */
if (!defined('ABSPATH')) { return; }

if (!function_exists('ct_step_desc')) {
  function ct_step_desc($ab, $aid) {
    try { $d = $ab->execute(array('attachment_id' => $aid)); if (is_wp_error($d)) return ''; return is_array($d) ? wp_json_encode($d) : (string) $d; }
    catch (Throwable $e) { return ''; }
  }
}
if (!function_exists('ct_find_step_att')) {
  function ct_find_step_att($slug, $n) {
    global $wpdb;
    $id = $wpdb->get_var($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_wp_attached_file' WHERE p.post_type='attachment' AND m.meta_value LIKE %s ORDER BY p.ID DESC LIMIT 1", '%' . $wpdb->esc_like($slug . '-step' . $n) . '%'));
    return $id ? array('id' => $id, 'url' => wp_get_attachment_url($id)) : null;
  }
}
if (!function_exists('ct_build_steps')) {
  /** $steps: [[prompt, alt, caption], ...]  $accept: keywords  */
  function ct_build_steps($slug, $steps, $accept, $reject = array('spaghetti','pasta','noodle','pizza')) {
    global $wpdb;
    $ab = wp_get_ability('ai/alt-text-generation'); $figs = ''; $log = array();
    foreach ($steps as $i => $st) {
      $ok = ct_find_step_att($slug, $i + 1); if ($ok) { $log[] = 's' . ($i + 1) . ' reused'; }
      if (!$ok) {
        for ($t = 0; $t < 2; $t++) {
          $img = ct_gen_jpg($st[0] . ' Photorealistic food photography, no hands, no people, warm dramatic side lighting, dark moody background, editorial style.', $st[1], $st[1], $slug . '-step' . ($i + 1) . ($t ? '-r' : ''));
          if (!empty($img['error'])) { $log[] = 'gen err'; continue; }
          $ds = ct_step_desc($ab, $img['id']); $hit = ($ds === '');
          if ($ds !== '') { foreach ($accept as $k) { if (stripos($ds, $k) !== false) { $hit = true; break; } } }
          $bad = false; if ($ds !== '') { foreach ($reject as $k) { if (stripos($ds, $k) !== false) { $bad = true; break; } } }
          if ($hit && !$bad) { $ok = $img; $log[] = 's' . ($i + 1) . ' ok'; break; }
          wp_delete_attachment($img['id'], true); $log[] = 's' . ($i + 1) . ' retry';
        }
      }
      if (!$ok) { return array('fail_step' => $i + 1, 'log' => $log); }
      $figs .= '<figure class="ct-step"><img src="' . esc_url($ok['url']) . '" alt="' . esc_attr($st[1]) . '" loading="lazy" decoding="async"><figcaption><b>Step ' . ($i + 1) . '</b>' . $st[2] . '</figcaption></figure>';
    }
    $block = '<!-- wp:heading --><h2 class="wp-block-heading">Step by Step in Pictures</h2><!-- /wp:heading --><!-- wp:html --><div class="ct-steps">' . $figs . '</div><!-- /wp:html -->';
    $p = get_page_by_path($slug, OBJECT, 'post'); if (!$p) { return array('no post'); }
    $c = $p->post_content; if (strpos($c, 'ct-steps') !== false) { return array('already' => true); }
    $anchor = '<!-- wp:heading --><h2 class="wp-block-heading">Watch It Made</h2>'; $pos = strpos($c, $anchor);
    if ($pos === false) { return array('anchor fail'); }
    $c = substr($c, 0, $pos) . $block . substr($c, $pos);
    $wpdb->update($wpdb->posts, array('post_content' => $c), array('ID' => $p->ID)); clean_post_cache($p->ID);
    return array('ok' => true, 'log' => $log);
  }
}
