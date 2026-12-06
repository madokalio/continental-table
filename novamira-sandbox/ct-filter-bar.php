<?php
/* Continental Table - Quick filter bar (time + craving) on the recipes archive */
if (!defined('ABSPATH')) { return; }

function ct_filter_bar_html() {
  $cached = get_transient('ct_filter_bar_v1');
  if ($cached !== false) { return $cached; }
  // slug => minutes map from recipe meta
  $q = new WP_Query(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>-1,'no_found_rows'=>true));
  $mins = array();
  foreach ($q->posts as $p) {
    $rec = get_post_meta($p->ID, '_ct_recipe', true);
    if (is_string($rec)) { $rec = json_decode($rec, true); }
    $m = null;
    if (is_array($rec) && !empty($rec['totalTime']) && preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?/', $rec['totalTime'], $mm)) {
      $m = (isset($mm[1]) && $mm[1] !== '' ? (int) $mm[1] * 60 : 0) + (isset($mm[2]) && $mm[2] !== '' ? (int) $mm[2] : 0);
    }
    $mins[$p->post_name] = $m;
  }
  $cats = get_categories(array('hide_empty' => true, 'exclude' => array(1)));
  $catbtns = '';
  foreach ($cats as $c) {
    $catbtns .= '<button type="button" class="ct-fb-pill" data-cat="' . esc_attr($c->slug) . '">' . esc_html(html_entity_decode($c->name)) . '</button>';
  }
  $html = '<div class="ct-fbar">'
    . '<div class="ct-fb-group"><span class="ct-fb-label">' . ct_icon('clock') . ' Time</span>'
    . '<button type="button" class="ct-fb-pill is-on" data-time="all">All</button>'
    . '<button type="button" class="ct-fb-pill" data-time="30">&#8804; 30 min</button>'
    . '<button type="button" class="ct-fb-pill" data-time="60">&#8804; 1 hr</button>'
    . '<button type="button" class="ct-fb-pill" data-time="slow">Slow-cook</button></div>'
    . '<div class="ct-fb-group"><span class="ct-fb-label">' . ct_icon('utensils') . ' Craving</span>'
    . '<button type="button" class="ct-fb-pill is-on" data-cat="all">All</button>' . $catbtns . '</div>'
    . '<span class="ct-fb-count" id="ct-fb-count"></span>'
    . '</div>'
    . '<style>'
    . '.ct-fbar{max-width:1180px;margin:0 auto 1.6rem;padding:1rem 1.2rem;background:var(--ct-surface,#fbf8f1);border:1px solid var(--ct-rule,#e0dac9);border-radius:16px;display:flex;flex-wrap:wrap;align-items:center;gap:.9rem 1.6rem;font-family:Inter,system-ui,sans-serif}'
    . '.ct-fb-group{display:flex;align-items:center;flex-wrap:wrap;gap:.45rem}'
    . '.ct-fb-label{font-size:.74rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--ct-muted,#857c69);margin-right:.3rem}'
    . '.ct-fb-pill{border:1px solid var(--ct-rule,#e0dac9);background:#fff;border-radius:999px;padding:.42rem .95rem;font:inherit;font-size:.85rem;font-weight:600;color:var(--ct-charcoal,#1f1d18);cursor:pointer;transition:all .22s cubic-bezier(.22,1,.36,1)}'
    . '.ct-fb-pill:hover{border-color:var(--ct-ember,#c0552c);transform:translateY(-1px)}'
    . '.ct-fb-pill.is-on{background:var(--ct-olive,#4e6742);border-color:var(--ct-olive,#4e6742);color:#fff}'
    . '.ct-fb-count{margin-left:auto;font-size:.78rem;font-weight:700;color:var(--ct-muted,#857c69);background:var(--ct-rule,#e0dac9);border-radius:999px;padding:.3rem .8rem;white-space:nowrap}'
    . '.ct-arch-grid>li.ct-fhide{display:none!important}'
    . '@media(max-width:640px){.ct-fbar{gap:.7rem}.ct-fb-count{margin-left:0}}'
    . '</style>'
    . '<script>(function(){var MINS=' . wp_json_encode($mins) . ';'
    . 'var bar=document.querySelector(".ct-fbar");if(!bar)return;var tSel="all",cSel="all";'
    . 'function slugOf(li){var a=li.querySelector("a[href]");if(!a)return null;var m=a.pathname.match(/^\\/([a-z0-9-]+)\\/?$/);return m?m[1]:null;}'
    . 'function catOf(li){var a=li.querySelector(".ct-card-loc a[href*=\'/category/\']");if(!a)return null;var m=a.pathname.match(/category\\/([a-z0-9-]+)/);return m?m[1]:null;}'
    . 'var busy=false;function apply(){busy=true;var n=0;document.querySelectorAll(".ct-arch-grid>li").forEach(function(li){var ok=true;'
    . 'if(cSel!=="all"&&catOf(li)!==cSel)ok=false;'
    . 'if(ok&&tSel!=="all"){var s=slugOf(li);var m=s&&(s in MINS)?MINS[s]:null;'
    . 'if(m===null)ok=false;else if(tSel==="30")ok=m<=30;else if(tSel==="60")ok=m<=60;else if(tSel==="slow")ok=m>60;}'
    . 'li.classList.toggle("ct-fhide",!ok);if(ok&&!li.classList.contains("ct-hide"))n++;});'
    . 'var c=document.getElementById("ct-fb-count");if(c)c.textContent=n+" dishes";requestAnimationFrame(function(){busy=false});}'
    . 'bar.addEventListener("click",function(e){var b=e.target.closest(".ct-fb-pill");if(!b)return;'
    . 'if(b.hasAttribute("data-time")){tSel=b.getAttribute("data-time");bar.querySelectorAll("[data-time]").forEach(function(x){x.classList.toggle("is-on",x===b)});}'
    . 'else{cSel=b.getAttribute("data-cat");bar.querySelectorAll("[data-cat]").forEach(function(x){x.classList.toggle("is-on",x===b)});}'
    . 'apply();});'
    . 'new MutationObserver(function(){if(busy)return;apply();}).observe(document.querySelector(".ct-arch-grid")||document.body,{attributes:true,subtree:true,attributeFilter:["class"]});'
    . 'apply();})();</script>';
  set_transient('ct_filter_bar_v1', $html, 12 * HOUR_IN_SECONDS);
  return $html;
}
add_action('template_redirect', function () {
  if (!is_home()) { return; }
  ob_start(function ($buffer) {
    $needle = '<div class="wp-block-query';
    $pos = strpos($buffer, $needle);
    if ($pos === false) { return $buffer; }
    return substr($buffer, 0, $pos) . ct_filter_bar_html() . substr($buffer, $pos);
  });
}, 2);
add_action('save_post_post', function () { delete_transient('ct_filter_bar_v1'); });
add_action('deleted_post', function () { delete_transient('ct_filter_bar_v1'); });
