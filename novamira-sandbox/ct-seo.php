<?php
/**
 * Continental Table SEO
 *
 * Lightweight SEO for a custom block theme (no SEO plugin):
 *  - Meta description, Open Graph, Twitter Card (all pages)
 *  - JSON-LD WebSite + SearchAction + Organization (front page)
 *  - JSON-LD Article + WebPage + BreadcrumbList on single posts
 *  - JSON-LD FAQPage parsed from .ct-faq-item blocks
 *  - JSON-LD Recipe from the post meta `_ct_recipe` (set by the blog kit)
 *  - Improved front-page <title>
 * Self-contained. Remove this file to revert.
 */

namespace CT_SEO;

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HOME_DESCRIPTION = 'Bold, flavor-packed recipes from across the Americas — crispy street food, smoky grills, stuffed handhelds and hearty bowls, broken down so you can master them at home.';
const OG_HERO_ID = 8;

function description() {
	if ( is_front_page() ) { return HOME_DESCRIPTION; }
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof \WP_Post ) {
			$seo_d = get_post_meta( $post->ID, '_ct_seo_desc', true ); if ( $seo_d !== '' ) { return wp_strip_all_tags( $seo_d ); }
			if ( ! empty( $post->post_excerpt ) ) { return wp_strip_all_tags( $post->post_excerpt ); }
			$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ) );
			if ( $text !== '' ) { return rtrim( function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 155 ) : substr( $text, 0, 155 ) ); }
		}
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->description ) ) { return wp_strip_all_tags( $term->description ); }
	}
	$tagline = get_bloginfo( 'description' );
	return $tagline ? $tagline : HOME_DESCRIPTION;
}

function og_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$s = wp_get_attachment_image_src( get_post_thumbnail_id(), 'full' );
		if ( $s ) { return $s; }
	}
	$src = wp_get_attachment_image_src( OG_HERO_ID, 'full' );
	if ( $src ) { return $src; }
	$logo_id = get_theme_mod( 'custom_logo' );
	if ( $logo_id ) { $s = wp_get_attachment_image_src( $logo_id, 'full' ); if ( $s ) { return $s; } }
	return null;
}

function current_url() {
	if ( is_front_page() ) { return home_url( '/' ); }
	if ( is_singular() ) { return get_permalink(); }
	return home_url( add_query_arg( array(), $GLOBALS['wp']->request ? trailingslashit( $GLOBALS['wp']->request ) : '' ) );
}

function org_node() {
	$site    = get_bloginfo( 'name' );
	$logo_id = get_theme_mod( 'custom_logo' );
	$logo    = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : null;
	$org     = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => $site,
		'url'   => home_url( '/' ),
	);
	if ( $logo ) {
		$org['logo'] = array( '@type' => 'ImageObject', '@id' => home_url( '/#logo' ), 'url' => $logo[0], 'width' => (int) $logo[1], 'height' => (int) $logo[2] );
		$org['image'] = array( '@id' => home_url( '/#logo' ) );
	}
	return $org;
}

function clean( $html ) {
	return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
}

/** Parse FAQ Q&A pairs from .ct-faq-item blocks in the post content. */
function faq_items( $content ) {
	$items = array();
	if ( preg_match_all( '/<div class="ct-faq-item">\s*<h3>(.*?)<\/h3>\s*<p>(.*?)<\/p>/s', $content, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $pair ) {
			$q = clean( $pair[1] );
			$a = clean( $pair[2] );
			if ( $q !== '' && $a !== '' ) {
				$items[] = array(
					'@type'          => 'Question',
					'name'           => $q,
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ),
				);
			}
		}
	}
	return $items;
}

/** Build a Recipe node from the `_ct_recipe` post meta (JSON). */
function recipe_node( $post_id, $page_url, $img_url ) {
	$raw = get_post_meta( $post_id, '_ct_recipe', true );
	if ( ! $raw ) { return null; }
	$d = is_array( $raw ) ? $raw : json_decode( $raw, true );
	if ( ! is_array( $d ) || empty( $d['name'] ) ) { return null; }
	$node = array(
		'@type'       => 'Recipe',
		'@id'         => $page_url . '#recipe',
		'name'        => $d['name'],
		'url'         => $page_url,
		'author'      => array( '@id' => home_url( '/#organization' ) ),
		'publisher'   => array( '@id' => home_url( '/#organization' ) ),
		'datePublished' => get_post_time( 'c', false, $post_id ),
		'isPartOf'    => array( '@id' => $page_url . '#webpage' ),
		'mainEntityOfPage' => $page_url,
	);
	if ( $img_url ) { $node['image'] = array( $img_url ); }
	foreach ( array( 'description', 'recipeYield', 'recipeCategory', 'recipeCuisine', 'keywords', 'prepTime', 'cookTime', 'totalTime' ) as $k ) {
		if ( ! empty( $d[ $k ] ) ) { $node[ $k ] = $d[ $k ]; }
	}
	if ( ! empty( $d['ingredients'] ) && is_array( $d['ingredients'] ) ) { $node['recipeIngredient'] = array_values( $d['ingredients'] ); }
	if ( ! empty( $d['instructions'] ) && is_array( $d['instructions'] ) ) {
		$steps = array();
		foreach ( $d['instructions'] as $i => $st ) {
			if ( is_array( $st ) ) {
				$s = array( '@type' => 'HowToStep', 'text' => $st['text'] ?? '' );
				if ( ! empty( $st['name'] ) ) { $s['name'] = $st['name']; }
			} else {
				$s = array( '@type' => 'HowToStep', 'text' => (string) $st );
			}
			$steps[] = $s;
		}
		$node['recipeInstructions'] = $steps;
	}
	$rcnt=(int)get_post_meta($post_id,"_ct_rating_count",true);$rsum=(int)get_post_meta($post_id,"_ct_rating_sum",true);if($rcnt>0){$node["aggregateRating"]=array("@type"=>"AggregateRating","ratingValue"=>round($rsum/$rcnt,1),"ratingCount"=>$rcnt,"bestRating"=>5,"worstRating"=>1);}return $node;
}

function head_tags() {
	$desc  = trim( (string) description() );
	$title = wp_get_document_title();
	$site  = get_bloginfo( 'name' );
	$url   = current_url();
	$img   = og_image();
	$type  = ( is_singular() && ! is_front_page() ) ? 'article' : 'website';

	echo "\n<!-- Continental Table SEO -->\n";
	if ( $desc !== '' ) { echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n"; }
	echo '<meta property="og:locale" content="en_US" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '" />' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site ) . '" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
	if ( $desc !== '' ) { echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n"; }
	echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
	if ( $img ) {
		echo '<meta property="og:image" content="' . esc_url( $img[0] ) . '" />' . "\n";
		if ( ! empty( $img[1] ) ) { echo '<meta property="og:image:width" content="' . (int) $img[1] . '" />' . "\n"; }
		if ( ! empty( $img[2] ) ) { echo '<meta property="og:image:height" content="' . (int) $img[2] . '" />' . "\n"; }
	}
	echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
	if ( $desc !== '' ) { echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '" />' . "\n"; }
	if ( $img ) { echo '<meta name="twitter:image" content="' . esc_url( $img[0] ) . '" />' . "\n"; }

	if ( is_front_page() ) {
		$graph = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				array(
					'@type'           => 'WebSite',
					'@id'             => home_url( '/#website' ),
					'url'             => home_url( '/' ),
					'name'            => $site,
					'description'     => get_bloginfo( 'description' ),
					'publisher'       => array( '@id' => home_url( '/#organization' ) ),
					'potentialAction' => array(
						'@type'       => 'SearchAction',
						'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => home_url( '/?s={search_term_string}' ) ),
						'query-input' => 'required name=search_term_string',
					),
				),
				org_node(),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	} elseif ( is_singular( 'post' ) ) {
		$post    = get_queried_object();
		$pid     = $post->ID;
		$purl    = get_permalink( $pid );
		$imgurl  = $img ? $img[0] : null;
		$cats    = get_the_category( $pid );
		$primary = ( $cats && isset( $cats[0] ) ) ? $cats[0] : null;

		$webpage = array(
			'@type'    => 'WebPage',
			'@id'      => $purl . '#webpage',
			'url'      => $purl,
			'name'     => $title,
			'isPartOf' => array( '@id' => home_url( '/#website' ) ),
			'inLanguage' => 'en-US',
		);
		if ( $imgurl ) { $webpage['primaryImageOfPage'] = array( 'url' => $imgurl ); }

		$article = array(
			'@type'            => 'Article',
			'@id'              => $purl . '#article',
			'headline'         => get_the_title( $pid ),
			'description'      => $desc,
			'mainEntityOfPage' => array( '@id' => $purl . '#webpage' ),
			'datePublished'    => get_post_time( 'c', false, $pid ),
			'dateModified'     => get_post_modified_time( 'c', false, $pid ),
			'author'           => array( '@id' => home_url( '/#organization' ) ),
			'publisher'        => array( '@id' => home_url( '/#organization' ) ),
			'isPartOf'         => array( '@id' => home_url( '/#website' ) ),
		);
		if ( $imgurl ) { $article['image'] = array( $imgurl ); }
		if ( $primary ) { $article['articleSection'] = $primary->name; }

		$crumbs = array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
		);
		$pos = 2;
		if ( $primary ) {
			$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $primary->name, 'item' => get_category_link( $primary->term_id ) );
		}
		$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title( $pid ), 'item' => $purl );
		$breadcrumb = array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $purl . '#breadcrumb',
			'itemListElement' => $crumbs,
		);
		$webpage['breadcrumb'] = array( '@id' => $purl . '#breadcrumb' );

		$graph_items = array(
			array(
				'@type'     => 'WebSite',
				'@id'       => home_url( '/#website' ),
				'url'       => home_url( '/' ),
				'name'      => $site,
				'publisher' => array( '@id' => home_url( '/#organization' ) ),
			),
			org_node(),
			$webpage,
			$article,
			$breadcrumb,
		);

		$recipe = recipe_node( $pid, $purl, $imgurl );
		if ( $recipe ) { $graph_items[] = $recipe; }

		$faqs = faq_items( $post->post_content );
		if ( count( $faqs ) > 1 ) {
			$graph_items[] = array(
				'@type'      => 'FAQPage',
				'@id'        => $purl . '#faq',
				'mainEntity' => $faqs,
			);
		}

		$graph = array( '@context' => 'https://schema.org', '@graph' => $graph_items );
		echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
	echo "<!-- /Continental Table SEO -->\n";
}
add_action( 'wp_head', __NAMESPACE__ . '\\head_tags', 5 );

add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_front_page() ) {
		return array( 'title' => 'The Continental Table – Recipes from Across the Americas' );
	}
	return $parts;
} );


add_filter( 'pre_get_document_title', function ( $t ) { if ( is_singular( 'post' ) ) { $st = get_post_meta( get_queried_object_id(), '_ct_seo_title', true ); if ( is_string( $st ) && $st !== '' ) { return $st; } } return $t; }, 20 );
