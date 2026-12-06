<?php
/* Continental Table - Pinterest save buttons on post images */
if (!defined('ABSPATH')) { return; }
add_action('wp_footer', function(){
  if (!is_singular('post')) { return; }
  $url = rawurlencode(get_permalink());
  $title = rawurlencode(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8'));
  echo '<style>'
  .'.ct-post-img{position:relative;}'
  .'.ct-pin{position:absolute;top:12px;left:12px;z-index:5;display:inline-flex;align-items:center;gap:.35rem;background:#e60023;color:#fff!important;font-family:Inter,system-ui,sans-serif;font-size:.72rem;font-weight:700;letter-spacing:.04em;padding:.45rem .85rem;border-radius:999px;text-decoration:none;opacity:0;transform:translateY(-4px);transition:opacity .25s ease,transform .25s ease;box-shadow:0 6px 16px rgba(0,0,0,.25);}'
  .'.ct-post-img:hover .ct-pin{opacity:1;transform:translateY(0);}'
  .'@media(hover:none){.ct-pin{opacity:.92;transform:none;}}'
  .'.ct-pin svg{width:13px;height:13px;fill:#fff;}'
  .'</style>'
  .'<script>(function(){var figs=document.querySelectorAll("figure.ct-post-img");if(!figs.length)return;var svg=\'<svg viewBox="0 0 24 24"><path d="M12 0C5.4 0 0 5.4 0 12c0 5.1 3.2 9.5 7.7 11.2-.1-1-.2-2.4 0-3.5.2-1 1.5-6.3 1.5-6.3s-.4-.8-.4-1.9c0-1.8 1-3.1 2.3-3.1 1.1 0 1.6.8 1.6 1.8 0 1.1-.7 2.7-1 4.2-.3 1.2.6 2.3 1.9 2.3 2.2 0 3.9-2.3 3.9-5.7 0-3-2.1-5.1-5.2-5.1-3.5 0-5.6 2.6-5.6 5.4 0 1.1.4 2.2.9 2.9.1.1.1.2.1.4-.1.4-.3 1.2-.4 1.4-.1.2-.2.3-.4.2-1.5-.7-2.4-2.9-2.4-4.6 0-3.8 2.7-7.2 7.9-7.2 4.2 0 7.4 3 7.4 6.9 0 4.2-2.6 7.5-6.3 7.5-1.2 0-2.4-.6-2.8-1.4l-.7 2.9c-.3 1-1 2.3-1.5 3.1 1.1.3 2.3.5 3.5.5 6.6 0 12-5.4 12-12S18.6 0 12 0z"/></svg>\';figs.forEach(function(f){var img=f.querySelector("img");if(!img||f.querySelector(".ct-pin"))return;var a=document.createElement("a");a.className="ct-pin";a.target="_blank";a.rel="noopener nofollow";a.href="https://www.pinterest.com/pin/create/button/?url='.$url.'&media="+encodeURIComponent(img.currentSrc||img.src)+"&description='.$title.'";a.innerHTML=svg+" Save";f.appendChild(a);});})();</script>';
});