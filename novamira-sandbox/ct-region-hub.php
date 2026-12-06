<?php
if (!defined('ABSPATH')) { return; }
/**
 * Choose Your Country Dish — map (left) + dish CARDS (right, 15 default, filter by country)
 * + Trend of the Week. Map SVG: uploads/flags/americas-map.svg
 */
function ct_country_map() {
  return array(
    'mexico' => array('name'=>'Mexico','flag'=>'mx','items'=>array('tacos-al-pastor'=>'Tacos al Pastor','quesabirria-tacos'=>'Quesabirria Tacos','carne-asada'=>'Carne Asada','baja-style-fish-tacos'=>'Baja Fish Tacos','enchiladas'=>'Enchiladas','chilaquiles'=>'Chilaquiles','pozole'=>'Pozole','tamales'=>'Tamales','guacamole'=>'Guacamole','mangonada'=>'Mangonada','churros'=>'Churros','elote'=>'Elote')),
    'dominican-republic' => array('name'=>'Dominican Republic','flag'=>'do','items'=>array('mangu'=>'Mangu')),
    'chile' => array('name'=>'Chile','flag'=>'cl','items'=>array('pastel-de-choclo'=>'Pastel de Choclo')),
    'honduras' => array('name'=>'Honduras','flag'=>'hn','items'=>array('baleadas'=>'Baleadas')),
    'united-states' => array('name'=>'United States','flag'=>'us','items'=>array('philly-cheesesteak'=>'Philly Cheesesteak','classic-smashburger'=>'Smashburger','buffalo-wings'=>'Buffalo Wings','foldable-ny-pizza'=>'New York Pizza','crispy-chicken-wrap'=>'Crispy Chicken Wrap','gumbo'=>'Gumbo','new-england-clam-chowder'=>'Clam Chowder','smash-tacos'=>'Smash Tacos')),
    'el-salvador' => array('name'=>'El Salvador','flag'=>'sv','items'=>array('pupusas'=>'Pupusas','curtido'=>'Curtido')),
    'cuba' => array('name'=>'Cuba','flag'=>'cu','items'=>array('cuban-sandwich'=>'Cuban Sandwich','ropa-vieja'=>'Ropa Vieja')),
    'jamaica' => array('name'=>'Jamaica','flag'=>'jm','items'=>array('jerk-chicken'=>'Jerk Chicken')),
    'puerto-rico' => array('name'=>'Puerto Rico','flag'=>'pr','items'=>array('mofongo'=>'Mofongo')),
    'brazil' => array('name'=>'Brazil','flag'=>'br','items'=>array('feijoada'=>'Feijoada','pao-de-queijo'=>'P&atilde;o de Queijo')),
    'peru' => array('name'=>'Peru','flag'=>'pe','items'=>array('ceviche'=>'Ceviche','lomo-saltado'=>'Lomo Saltado')),
    'colombia' => array('name'=>'Colombia','flag'=>'co','items'=>array('arepas'=>'Arepas')),
    'venezuela' => array('name'=>'Venezuela','flag'=>'ve','items'=>array('arepas'=>'Arepas')),
    'argentina' => array('name'=>'Argentina','flag'=>'ar','items'=>array('beef-empanadas'=>'Beef Empanadas','backyard-asado'=>'Backyard Asado')),
    'canada' => array('name'=>'Canada','flag'=>'ca','items'=>array('poutine-after-dark'=>'Poutine')),
    'latin-america' => array('name'=>'Latin America','flag'=>'','items'=>array('tres-leches-cake'=>'Tres Leches Cake','flan'=>'Flan')),
  );
}
function ct_hub_time($iso) {
  if (!preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?/', (string) $iso, $m)) { return ''; }
  $h = isset($m[1]) && $m[1] !== '' ? (int) $m[1] : 0; $mi = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
  if ($h && $mi) return $h . 'h ' . $mi . 'm';
  if ($h) return $h . ($h > 1 ? ' hrs' : ' hr');
  return $mi ? $mi . ' min' : '';
}
function ct_region_hub_html() {
  $cached = get_transient('ct_region_hub_v5');
  if ($cached !== false) { return $cached; }
  $svg_file = WP_CONTENT_DIR . '/uploads/flags/americas-map.svg';
  $svg = file_exists($svg_file) ? file_get_contents($svg_file) : '';
  $map = ct_country_map();
  $flagbase = content_url('uploads/flags/');

  $all = array();
  foreach ($map as $key => $cfg) { foreach ($cfg['items'] as $slug => $label) { $all[$slug] = 1; } }
  $q = new WP_Query(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>-1,'post_name__in'=>array_keys($all),'orderby'=>'date','order'=>'DESC','no_found_rows'=>true));
  $posts_by_slug = array(); $order = array();
  foreach ($q->posts as $p) { $posts_by_slug[$p->post_name] = $p; $order[] = $p->post_name; }

  // country + flag per slug (first owner wins), counts
  $cinfo = array(); $counts = array(); $names = array(); $flags = array();
  foreach ($map as $key => $cfg) {
    $names[$key] = $cfg['name']; $flags[$key] = $cfg['flag']; $counts[$key] = 0;
    foreach ($cfg['items'] as $slug => $label) {
      if (!isset($posts_by_slug[$slug])) { continue; }
      $counts[$key]++;
      if (!isset($cinfo[$slug])) { $cinfo[$slug] = array('key'=>$key, 'country'=>$cfg['name'], 'flag'=>$cfg['flag'], 'label'=>$label); }
    }
  }
  $total = count($cinfo);

  // Cards: newest first; first 15 are the default set
  $cards = ''; $i = 0;
  foreach ($order as $slug) {
    if (!isset($cinfo[$slug])) { continue; }
    $i++;
    $p = $posts_by_slug[$slug]; $inf = $cinfo[$slug];
    $img = get_the_post_thumbnail_url($p->ID, 'medium');
    $rec = get_post_meta($p->ID, '_ct_recipe', true);
    if (is_string($rec)) { $rec = json_decode($rec, true); }
    $time = is_array($rec) ? ct_hub_time(isset($rec['totalTime']) ? $rec['totalTime'] : '') : '';
    $fl = $inf['flag'] !== ''
      ? '<img class="ct-dc-flag" src="' . esc_url($flagbase . $inf['flag'] . '.png') . '" alt="" width="18" height="13" loading="lazy">'
      : '<span class="ct-dc-flag ct-dc-globe">' . ct_icon('globe') . '</span>';
    $cards .= '<a class="ct-dcard' . ($i <= 15 ? ' is-def' : '') . '" data-c="' . $inf['key'] . '" href="' . esc_url(get_permalink($p->ID)) . '">'
      . ($img ? '<span class="ct-dc-img"><img src="' . esc_url($img) . '" alt="" loading="lazy" decoding="async"></span>' : '<span class="ct-dc-img ct-dc-noimg"></span>')
      . '<span class="ct-dc-body"><b>' . $inf['label'] . '</b>'
      . '<span class="ct-dc-meta">' . $fl . '<span>' . esc_html($inf['country']) . ($time ? ' &middot; ' . esc_html($time) : '') . '</span></span></span></a>';
  }

  // Trend of the Week (weekly rotation)
  $slugs_live = array_keys($cinfo); $trend_html = '';
  if ($slugs_live) {
    $pick = $slugs_live[abs(crc32('ct' . gmdate('oW'))) % count($slugs_live)];
    $tp = $posts_by_slug[$pick];
    $timg = get_the_post_thumbnail_url($tp->ID, 'medium_large');
    $trend_html = '<a class="ct-trendweek" href="' . esc_url(get_permalink($tp->ID)) . '">'
      . ($timg ? '<span class="ct-tw-imgwrap"><img src="' . esc_url($timg) . '" alt="" loading="lazy" decoding="async"></span>' : '')
      . '<span class="ct-tw-body"><span class="ct-tw-eyebrow">' . ct_icon('flame') . ' Trend of the Week</span>'
      . '<span class="ct-tw-title">' . esc_html(get_the_title($tp->ID)) . '</span>'
      . '<span class="ct-tw-meta">' . esc_html($cinfo[$pick]['country']) . ' &middot; See the recipe &#8594;</span></span></a>';
  }

  $html = '<div class="ct-maphub">'
    . '<p class="ct-maphub-eyebrow">Browse by Country</p>'
    . '<h2 class="ct-maphub-title">Choose Your Country Dish</h2>'
    . '<p class="ct-maphub-hint">Tap a highlighted country on the map &mdash; its dishes appear on the right</p>'
    . '<div class="ct-maphub-cols">'
    . '<div class="ct-maphub-map">' . $svg . '</div>'
    . '<div class="ct-maphub-side">'
    . $trend_html
    . '<div class="ct-dishpanel">'
    . '<div class="ct-dishhead"><span class="ct-dh-flag" id="ct-dh-flag">' . ct_icon('globe') . '</span><h3 class="ct-dh-name" id="ct-dh-name">Latest Dishes</h3><span class="ct-dh-count" id="ct-dh-count">15 of ' . $total . '</span><button type="button" class="ct-dh-reset" id="ct-dh-reset" hidden>&#10005; Back</button></div>'
    . '<div class="ct-dishcards">' . $cards . '</div>'
    . '<a class="ct-dh-all" href="' . esc_url(home_url('/recipes/')) . '">All Recipes <span>&#8594;</span></a>'
    . '</div></div></div></div>';

  $css = '<style>'
    . '.ct-maphub{max-width:1220px;margin:2.5rem auto 3rem;padding:0 1.2rem;font-family:Inter,system-ui,sans-serif}'
    . '.ct-maphub-eyebrow{text-align:center;letter-spacing:.18em;text-transform:uppercase;font-size:.78rem;color:var(--ct-muted,#857c69);margin:0 0 .4rem}'
    . '.ct-maphub-title{text-align:center;font-family:"Fraunces",Georgia,serif;font-size:clamp(1.6rem,3.4vw,2.3rem);margin:0 0 .3rem;color:var(--ct-charcoal,#1f1d18)}'
    . '.ct-maphub-hint{text-align:center;font-size:.86rem;color:var(--ct-muted,#857c69);margin:0 0 1.6rem}'
    . '.ct-maphub-cols{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:2.2rem;align-items:start}'
    . '@media(max-width:860px){.ct-maphub-cols{grid-template-columns:1fr;gap:1.4rem}}'
    . '.ct-maphub-map{animation:ctMapIn .9s ease both;position:sticky;top:1.5rem}'
    . '@media(max-width:860px){.ct-maphub-map{position:static}}'
    . '.ct-map-svg{width:100%;height:auto;display:block;max-height:660px}'
    . '@keyframes ctMapIn{from{opacity:0;transform:translateY(14px) scale(.985)}to{opacity:1;transform:none}}'
    . '.ct-map-bg .ct-map-c{fill:#ece5d3;stroke:#d9d1bc;stroke-width:.6}'
    . '.ct-map-data .ct-map-c{fill:#b9c4a5;stroke:#fbf8f1;stroke-width:.8;cursor:pointer;transition:fill .25s ease,filter .25s ease}'
    . '.ct-map-data .ct-map-c:hover{fill:var(--ct-ember,#c0552c);filter:drop-shadow(0 3px 6px rgba(20,18,14,.25))}'
    . '.ct-map-data .ct-map-c.is-active{fill:var(--ct-olive,#4e6742)}'
    . '.ct-map-dot{cursor:pointer}'
    . '.ct-dot-core{fill:var(--ct-ember,#c0552c);stroke:#fff;stroke-width:1.2}'
    . '.ct-dot-ring{fill:none;stroke:var(--ct-ember,#c0552c);stroke-width:1.5;opacity:.8;transform-origin:center;transform-box:fill-box;animation:ctPulse 2.2s ease-out infinite}'
    . '.ct-map-dot.is-active .ct-dot-core{fill:var(--ct-olive,#4e6742)}'
    . '.ct-map-dot.is-active .ct-dot-ring{stroke:var(--ct-olive,#4e6742)}'
    . '@keyframes ctPulse{0%{transform:scale(.55);opacity:.9}70%{transform:scale(1.9);opacity:0}100%{transform:scale(1.9);opacity:0}}'
    . '@media(prefers-reduced-motion:reduce){.ct-dot-ring{animation:none}.ct-maphub-map{animation:none}}'
    . '.ct-trendweek{display:flex;gap:1rem;align-items:center;background:#1c1a16;background-image:radial-gradient(ellipse 80% 90% at 90% 10%,rgba(192,85,44,.22),transparent 60%);border-radius:16px;padding:.9rem;margin-bottom:1.1rem;text-decoration:none;transition:transform .2s ease,box-shadow .2s ease}'
    . '.ct-trendweek:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(20,18,14,.28)}'
    . '.ct-tw-imgwrap{flex:none;width:110px;height:82px;border-radius:11px;overflow:hidden}'
    . '.ct-tw-imgwrap img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s ease}'
    . '.ct-trendweek:hover .ct-tw-imgwrap img{transform:scale(1.06)}'
    . '.ct-tw-body{display:flex;flex-direction:column;gap:.22rem;min-width:0}'
    . '.ct-tw-eyebrow{font-size:.7rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#e08a5e}'
    . '.ct-tw-title{font-family:"Fraunces",Georgia,serif;font-size:1.08rem;line-height:1.25;color:#f4efe4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}'
    . '.ct-tw-meta{font-size:.78rem;color:#b8b0a0}'
    . '.ct-dishpanel{background:var(--ct-surface,#fbf8f1);border:1px solid var(--ct-rule,#e0dac9);border-radius:18px;padding:1.2rem 1.25rem}'
    . '.ct-dishhead{display:flex;align-items:center;gap:.6rem;padding-bottom:.9rem;margin-bottom:.95rem;border-bottom:1px solid var(--ct-rule,#e0dac9);flex-wrap:wrap}'
    . '.ct-dh-flag{font-size:1.25rem;line-height:1;flex:none}'
    . '.ct-dh-flag img{width:34px;height:24px;object-fit:cover;border-radius:4px;box-shadow:0 1px 4px rgba(20,18,14,.25);display:block}'
    . '.ct-dh-name{font-family:"Fraunces",Georgia,serif;font-size:1.25rem;margin:0;flex:1;min-width:0}'
    . '.ct-dh-count{font-size:.74rem;font-weight:700;color:var(--ct-muted,#857c69);background:var(--ct-rule,#e0dac9);border-radius:999px;padding:.25rem .65rem;white-space:nowrap}'
    . '.ct-dh-reset{background:var(--ct-ember,#c0552c);border:0;border-radius:999px;color:#fff;font:inherit;font-size:.78rem;font-weight:700;padding:.4rem .9rem;cursor:pointer;transition:background .18s ease}'
    . '.ct-dh-reset:hover{background:#a5451f}'
    . '.ct-dishcards{display:grid;grid-template-columns:1fr 1fr;gap:.7rem;max-height:465px;overflow-y:auto;scrollbar-width:thin;padding-right:.25rem}'
    . '@media(max-width:560px){.ct-dishcards{grid-template-columns:1fr}}'
    . '.ct-dcard{display:flex;align-items:center;gap:.7rem;background:#fff;border:1px solid var(--ct-rule,#e0dac9);border-radius:13px;padding:.5rem;text-decoration:none;transition:all .18s ease;animation:ctFadeUp .3s ease both}'
    . '.ct-dcard:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(20,18,14,.13);border-color:var(--ct-ember,#c0552c)}'
    . '.ct-dcard.ct-off{display:none}'
    . '.ct-dc-img{flex:none;width:74px;height:56px;border-radius:9px;overflow:hidden;background:var(--ct-rule,#e0dac9)}'
    . '.ct-dc-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s ease}'
    . '.ct-dcard:hover .ct-dc-img img{transform:scale(1.08)}'
    . '.ct-dc-body{display:flex;flex-direction:column;gap:.18rem;min-width:0}'
    . '.ct-dc-body b{font-family:"Fraunces",Georgia,serif;font-weight:600;font-size:.98rem;line-height:1.2;color:var(--ct-charcoal,#1f1d18);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
    . '.ct-dc-meta{display:flex;align-items:center;gap:.4rem;font-size:.74rem;font-weight:600;color:var(--ct-muted,#857c69);white-space:nowrap;overflow:hidden}'
    . '.ct-dc-flag{width:18px;height:13px;object-fit:cover;border-radius:2.5px;box-shadow:0 0 0 1px rgba(20,18,14,.12);flex:none}'
    . '.ct-dc-globe{font-size:.85rem;line-height:1;width:auto;box-shadow:none}'
    . '.ct-dh-all{display:flex;justify-content:center;align-items:center;gap:.45rem;margin-top:.95rem;background:var(--ct-olive,#4e6742);color:#fff;text-decoration:none;font-weight:700;font-size:.92rem;padding:.7rem 1.4rem;border-radius:999px;transition:all .2s ease}'
    . '.ct-dh-all:hover{background:#3e5334;transform:translateY(-1px);color:#fff}'
    . '.ct-dh-all span{transition:transform .2s ease}'
    . '.ct-dh-all:hover span{transform:translateX(3px)}'
    . '@keyframes ctFadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}'
    . '.ct-arch-grid>li{transition:opacity .3s ease}'
    . '.ct-arch-grid>li.ct-hide,.ct-recipe-grid>*.ct-hide{display:none!important}'
    . '.ct-arch-grid>li.ct-show,.ct-recipe-grid>*.ct-show{animation:ctFadeUp .35s ease}'
    . '</style>';

  $js = '<script>(function(){var hub=document.querySelector(".ct-maphub");if(!hub)return;'
    . 'var NAMES=' . wp_json_encode($names) . ',FLAGS=' . wp_json_encode($flags) . ',COUNTS=' . wp_json_encode($counts) . ',TOTAL=' . (int) $total . ',FLAGBASE=' . wp_json_encode($flagbase) . ';'
    . 'var current=null;'
    . 'var dcards=hub.querySelectorAll(".ct-dcard");'
    . 'var slugsByC={};dcards.forEach(function(ch){var k=ch.getAttribute("data-c");(slugsByC[k]=slugsByC[k]||[]).push(ch.pathname.replace(/\\/+$/,""));});'
    . 'function cards(){return document.querySelectorAll(".ct-arch-grid>li,.ct-recipe-grid>*")}'
    . 'function filterGrid(k){cards().forEach(function(li){var a=li.querySelector("a[href]");var keep=true;if(k){keep=false;if(a){var p=a.pathname.replace(/\\/+$/,"");keep=(slugsByC[k]||[]).indexOf(p)>-1;}}li.classList.remove("ct-show");li.classList.toggle("ct-hide",!keep);if(keep&&k)li.classList.add("ct-show");});var pg=document.querySelector(".ct-pagination");if(pg)pg.style.display=k?"none":"";}'
    . 'function paint(k){hub.querySelectorAll(".ct-map-data .ct-map-c").forEach(function(c){c.classList.toggle("is-active",c.getAttribute("data-key")===k)});'
    . 'hub.querySelectorAll(".ct-map-dot").forEach(function(d){d.classList.toggle("is-active",d.getAttribute("data-key")===k)});'
    . 'dcards.forEach(function(ch){var show=k?ch.getAttribute("data-c")===k:ch.classList.contains("is-def");ch.classList.toggle("ct-off",!show)});'
    . 'var fe=document.getElementById("ct-dh-flag"),ne=document.getElementById("ct-dh-name"),ce=document.getElementById("ct-dh-count"),re=document.getElementById("ct-dh-reset");'
    . 'var GLOBE="<svg class=\'ct-ico\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'2\'><circle cx=\'12\' cy=\'12\' r=\'10\'/><path d=\'M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z\'/></svg>";'
    . 'if(k){fe.innerHTML=FLAGS[k]?\'<img src="\'+FLAGBASE+FLAGS[k]+\'.png" alt="">\':GLOBE;ne.textContent=NAMES[k];ce.textContent=COUNTS[k]+(COUNTS[k]===1?" recipe":" recipes");re.hidden=false;}'
    . 'else{fe.innerHTML=GLOBE;ne.textContent="Latest Dishes";ce.textContent="15 of "+TOTAL;re.hidden=true;}}'
    . 'function select(k){current=(current===k)?null:k;paint(current);filterGrid(current);}'
    . 'hub.addEventListener("click",function(e){if(e.target.closest("#ct-dh-reset")){select(null);return;}'
    . 'var t=e.target.closest(".ct-map-data .ct-map-c[data-key],.ct-map-dot[data-key]");if(!t)return;select(t.getAttribute("data-key"));});'
    . 'paint(null);})();</script>';

  $out = $html . $css . $js;
  set_transient('ct_region_hub_v5', $out, 12 * HOUR_IN_SECONDS);
  return $out;
}
add_action('template_redirect', function () {
  if (!is_home() && !is_front_page()) { return; }
  ob_start(function ($buffer) {
    $hub = ct_region_hub_html();
    foreach (array('<div class="wp-block-group alignfull ct-arch-body', '<section class="wp-block-group alignfull ct-recipes') as $needle) {
      $pos = strpos($buffer, $needle);
      if ($pos !== false) { return substr($buffer, 0, $pos) . $hub . substr($buffer, $pos); }
    }
    return $buffer;
  });
}, 1);
add_action('save_post_post', function () { delete_transient('ct_region_hub_v5'); });
add_action('deleted_post', function () { delete_transient('ct_region_hub_v5'); });
