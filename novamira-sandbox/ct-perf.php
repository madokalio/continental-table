<?php
/**
 * Continental Table — performance helpers (LCP)
 *
 * The post hero is a Cover block using the featured image. WordPress renders
 * that background as a bare, full-size <img> with no srcset, no priority hints,
 * and (with the theme reveal animation) an opacity gate — all of which hurt the
 * Largest Contentful Paint on throttled mobile.
 *
 * This makes the first cover image on a singular post:
 *   - eager (never lazy) and fetchpriority="high"
 *   - responsive: adds srcset + sizes from the featured image so phones load
 *     a smaller variant instead of the full 1408px file
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'render_block', function ( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/cover' ) { return $content; }
	if ( ! is_singular() ) { return $content; }
	static $done = false;
	if ( $done ) { return $content; }
	if ( strpos( $content, 'wp-block-cover__image-background' ) === false ) { return $content; }
	$done = true;

	$fid = get_post_thumbnail_id();

	$content = preg_replace_callback(
		'/<img\b[^>]*wp-block-cover__image-background[^>]*>/i',
		function ( $m ) use ( $fid ) {
			$tag = $m[0];
			// Drop any existing loading / fetchpriority / decoding so we can set our own.
			$tag = preg_replace( '/\s(?:loading|fetchpriority|decoding)="[^"]*"/i', '', $tag );
			// Add responsive srcset + sizes from the featured image if missing.
			if ( $fid && strpos( $tag, 'srcset=' ) === false ) {
				$srcset = wp_get_attachment_image_srcset( $fid, 'full' );
				$sizes  = wp_get_attachment_image_sizes( $fid, 'full' );
				if ( $srcset ) {
					$tag = str_replace( '<img ', '<img srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $sizes ? $sizes : '100vw' ) . '" ', $tag );
				}
			}
			$tag = str_replace( '<img ', '<img loading="eager" fetchpriority="high" decoding="async" ', $tag );
			return $tag;
		},
		$content,
		1
	);

	return $content;
}, 9, 2 );

/**
 * Preload the LCP hero (featured image) high in <head> so the browser starts
 * fetching it immediately — in parallel with render-blocking CSS — instead of
 * after discovering the cover <img>. Biggest win for mobile LCP on throttled 4G.
 * imagesrcset/imagesizes mirror the cover img so the SAME variant is reused (no
 * double download), and the phone still pulls a smaller size, not the full file.
 */
add_action( 'wp_head', function () {
	$fid = 0;
	if ( is_singular( 'post' ) ) { $fid = get_post_thumbnail_id(); }
	elseif ( is_front_page() ) { $fid = ct_front_hero_id(); }
	if ( ! $fid ) { return; }
	$src = wp_get_attachment_image_url( $fid, 'full' );
	if ( ! $src ) { return; }
	$srcset = wp_get_attachment_image_srcset( $fid, 'full' );
	$sizes  = wp_get_attachment_image_sizes( $fid, 'full' );
	echo "\n<link rel=\"preload\" as=\"image\" href=\"" . esc_url( $src ) . "\"";
	if ( $srcset ) {
		echo " imagesrcset=\"" . esc_attr( $srcset ) . "\"";
		if ( $sizes ) { echo " imagesizes=\"" . esc_attr( $sizes ) . "\""; }
	}
	echo " fetchpriority=\"high\" />\n";
}, 1 );

function ct_front_hero_id() {
	static $id = null;
	if ( $id !== null ) { return $id; }
	$id  = 0;
	$tpl = get_block_template( get_stylesheet() . '//front-page', 'wp_template' );
	if ( $tpl && ! empty( $tpl->content ) && preg_match( '/wp:cover\s*\{[^}]*"id":(\d+)/', $tpl->content, $m ) ) {
		$id = (int) $m[1];
	}
	return $id;
}
