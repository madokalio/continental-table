<?php
/* Continental Table - "Trending Now" redesigned: dark editorial feature band (auto-features newest recipe) */
if (!defined('ABSPATH')) { return; }

add_filter('render_block', function($content, $block){
  if (is_admin() || $content === '') { return $content; }
  $cls = isset($block['attrs']['className']) ? $block['attrs']['className'] : '';
  if (strpos($cls, 'ct-trending') === false) { return $content; }
  if (strpos($content, 'ct-trending-title') === false) { return $content; }

  $latest = get_posts(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>1,'orderby'=>'date','order'=>'DESC','meta_key'=>'_thumbnail_id','fields'=>'ids'));
  if (empty($latest)) { return $content; }
  $pid = $latest[0];
  $url = get_permalink($pid);
  $title = get_the_title($pid);
  $excerpt = has_excerpt($pid) ? get_the_excerpt($pid) : get_post_meta($pid, '_ct_seo_desc', true);
  if (!$excerpt) { $excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $pid)), 30); }
  $img = get_the_post_thumbnail_url($pid, 'large');
  if (!$img) { $img = get_the_post_thumbnail_url($pid, 'full'); }
  $cats = get_the_category($pid);
  $badge = $cats ? $cats[0]->name : 'Featured';

  $chips = array(
    'quesabirria-tacos' => 'Quesabirria Tacos',
    'tacos-al-pastor'   => 'Tacos al Pastor',
    'jerk-chicken'      => 'Jerk Chicken',
    'carne-asada'       => 'Carne Asada',
    'backyard-asado'    => 'Backyard Asado',
    'classic-smashburger' => 'Smashburger',
  );
  $strip = ''; $i = 0;
  foreach ($chips as $slug => $label) {
    $p = get_page_by_path($slug, OBJECT, 'post');
    if (!$p || $p->post_status !== 'publish') { continue; }
    $i++;
    $strip .= '<a class="ct-tr-chip" href="' . esc_url(home_url('/' . $slug . '/')) . '"><span class="ct-tr-num">0' . $i . '</span>' . esc_html($label) . '</a>';
  }

  $inner = '<div class="ct-tr-wrap">'
    . '<div class="ct-tr-grid">'
    . '<div class="ct-tr-copy">'
    . '<p class="ct-tr-eyebrow">' . (function_exists('ct_icon') ? ct_icon('flame') : '') . ' Trending Now</p>'
    . '<h2 class="ct-tr-title">' . esc_html($title) . '</h2>'
    . '<p class="ct-tr-text">' . esc_html($excerpt) . '</p>'
    . '<a class="ct-tr-cta" href="' . esc_url($url) . '">Get the Recipe <span aria-hidden="true">&#8594;</span></a>'
    . '</div>'
    . '<div class="ct-tr-media"><span class="ct-tr-badge">' . esc_html($badge) . '</span>'
    . ($img ? '<img src="' . esc_url($img) . '" alt="' . esc_attr($title) . '" loading="lazy" decoding="async">' : '')
    . '</div></div>'
    . ($strip !== '' ? '<div class="ct-tr-striplabel">What everyone&rsquo;s cooking</div><div class="ct-tr-strip">' . $strip . '</div>' : '')
    . '</div>'
    . '<style>'
    . '.ct-trending{background:#1c1a16;background-image:radial-gradient(ellipse 90% 70% at 85% 20%,rgba(192,85,44,.16),transparent 60%),radial-gradient(ellipse 60% 50% at 10% 90%,rgba(192,85,44,.08),transparent 55%)}'
    . '.ct-tr-wrap{max-width:1180px;margin:0 auto;padding:0 1.4rem}'
    . '.ct-tr-grid{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,6fr);gap:3rem;align-items:center}'
    . '@media(max-width:820px){.ct-tr-grid{grid-template-columns:1fr;gap:1.6rem}}'
    . '.ct-tr-eyebrow{letter-spacing:.18em;text-transform:uppercase;font-size:.78rem;font-weight:700;color:#e08a5e;margin:0 0 .9rem;font-family:Inter,system-ui,sans-serif}'
    . '.ct-tr-title{font-family:"Fraunces",Georgia,serif;font-size:clamp(1.7rem,3.4vw,2.6rem);line-height:1.12;color:#f4efe4;margin:0 0 1rem}'
    . '.ct-tr-text{font-family:Inter,system-ui,sans-serif;font-size:1rem;line-height:1.65;color:#b8b0a0;margin:0 0 1.5rem;max-width:46ch}'
    . '.ct-tr-cta{display:inline-flex;align-items:center;gap:.5rem;background:var(--ct-ember,#c0552c);color:#fff;text-decoration:none;font-family:Inter,system-ui,sans-serif;font-weight:700;font-size:.95rem;padding:.72rem 1.5rem;border-radius:999px;transition:all .2s ease}'
    . '.ct-tr-cta:hover{background:#d4643a;transform:translateY(-2px);box-shadow:0 8px 22px rgba(192,85,44,.35);color:#fff}'
    . '.ct-tr-cta span{transition:transform .2s ease}'
    . '.ct-tr-cta:hover span{transform:translateX(3px)}'
    . '.ct-tr-media{position:relative}'
    . '.ct-tr-media img{display:block;width:100%;height:auto;border-radius:18px;box-shadow:0 18px 50px rgba(0,0,0,.5);transition:transform .4s ease}'
    . '.ct-tr-media:hover img{transform:scale(1.015)}'
    . '.ct-tr-badge{position:absolute;top:1rem;left:1rem;z-index:2;background:rgba(28,26,22,.82);backdrop-filter:blur(4px);color:#f4efe4;font-family:Inter,system-ui,sans-serif;font-size:.74rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:.42rem .85rem;border-radius:999px;border:1px solid rgba(244,239,228,.18)}'
    . '.ct-tr-striplabel{margin:2.6rem 0 .9rem;text-align:center;font-family:Inter,system-ui,sans-serif;font-size:.78rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#857c69}'
    . '.ct-tr-strip{display:flex;flex-wrap:wrap;justify-content:center;gap:.6rem}'
    . '.ct-tr-chip{display:inline-flex;align-items:center;gap:.55rem;font-family:Inter,system-ui,sans-serif;font-size:.9rem;font-weight:600;color:#e5ded0;text-decoration:none;border:1px solid rgba(244,239,228,.16);border-radius:999px;padding:.5rem 1.05rem;transition:all .2s ease}'
    . '.ct-tr-chip:hover{border-color:var(--ct-ember,#c0552c);background:rgba(192,85,44,.14);color:#fff;transform:translateY(-2px)}'
    . '.ct-tr-num{font-size:.72rem;font-weight:800;color:#e08a5e}'
    . '</style>';

  return preg_replace('#(<section\b[^>]*>).*(</section>)#s', '$1' . str_replace(array('\\','$'), array('\\\\','\\$'), $inner) . '$2', $content, 1);
}, 20, 2);
