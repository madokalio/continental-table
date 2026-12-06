<?php
/**
 * Continental Table theme functions.
 *
 * @package continental-table
 */

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'continental-table-style',
		get_parent_theme_file_uri( 'style.css' ),
		array(),
		wp_get_theme()->get( 'Version' )
	);
} );

add_action( 'after_setup_theme', function () {
	add_editor_style( 'style.css' );
} );

add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

add_filter( 'upload_mimes', function ( $mimes ) {
	$mimes['svg'] = 'image/svg+xml';
	return $mimes;
} );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'custom-logo', array( 'unlink-homepage-logo' => true ) );
} );

// Disable lazy-loading on the front page and single posts so recipe and section photos always paint.


// Decode content images synchronously so they paint immediately (no async decode pop-in).
add_filter( 'wp_content_img_tag', function ( $filtered_image ) {
	if ( false !== strpos( $filtered_image, 'decoding="async"' ) ) {
		$filtered_image = str_replace( 'decoding="async"', 'decoding="sync"', $filtered_image );
	} elseif ( false === strpos( $filtered_image, 'decoding=' ) ) {
		$filtered_image = str_replace( '<img ', '<img decoding="sync" ', $filtered_image );
	}
	return $filtered_image;
} );

// Force the ingredients-PDF button link to download instead of opening in the browser.
add_filter( 'render_block', function ( $content, $block ) {
	if ( 'core/button' === ( $block['blockName'] ?? '' ) && false !== strpos( $content, 'ingredients.pdf' ) ) {
		$content = preg_replace( '/(<a\b)(?![^>]*\bdownload\b)/', '$1 download', $content, 1 );
	}
	return $content;
}, 10, 2 );

add_action( 'wp_footer', function () {
	?>
<script>
(function () {
	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	if (!('IntersectionObserver' in window)) return;
	var els = document.querySelectorAll('.ct-reveal, .ct-stagger');
	if (!els.length) return;
	els.forEach(function (el) { el.classList.add('is-pending'); });
	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (e) {
			if (!e.isIntersecting) return;
			var el = e.target;
			el.classList.remove('is-pending');
			if (el.classList.contains('ct-stagger')) {
				el.classList.add('is-revealing');
			}
			io.unobserve(el);
		});
	}, { rootMargin: '0px 0px -8% 0px', threshold: 0.01 });
	els.forEach(function (el) { io.observe(el); });
	setTimeout(function () {
		document.querySelectorAll('.ct-reveal.is-pending, .ct-stagger.is-pending').forEach(function (el) {
			el.classList.remove('is-pending');
			el.classList.add('is-revealing');
		});
	}, 4000);
})();
</script>
	<?php
} );
