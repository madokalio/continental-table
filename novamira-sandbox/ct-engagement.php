<?php
/**
 * Continental Table — Engagement
 * A lightweight star-rating for recipe posts (no plugin, no external service).
 *  - Visitors tap a star; one vote per visitor (cookie-guarded).
 *  - Totals stored in post meta (_ct_rating_sum / _ct_rating_count).
 *  - The average is fed into the Recipe JSON-LD by ct-seo (aggregateRating),
 *    which makes the post eligible for star rich-results in search.
 * Comments use WordPress core (now shown by the single template).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Only recipe posts (those with recipe data) get the widget. */
function ct_is_recipe_post( $id = null ) {
	$id = $id ?: get_the_ID();
	return $id && get_post_type( $id ) === 'post' && get_post_meta( $id, '_ct_recipe', true );
}

function ct_rating_stats( $id ) {
	$sum = (int) get_post_meta( $id, '_ct_rating_sum', true );
	$cnt = (int) get_post_meta( $id, '_ct_rating_count', true );
	$avg = $cnt ? round( $sum / $cnt, 1 ) : 0;
	return array( 'sum' => $sum, 'count' => $cnt, 'avg' => $avg );
}

/** AJAX: record a vote. */
function ct_rate_handler() {
	check_ajax_referer( 'ct_rate', 'nonce' );
	$id = isset( $_POST['id'] ) ? intval( $_POST['id'] ) : 0;
	$v  = isset( $_POST['rating'] ) ? intval( $_POST['rating'] ) : 0;
	if ( ! $id || $v < 1 || $v > 5 || get_post_type( $id ) !== 'post' || get_post_status( $id ) !== 'publish' ) {
		wp_send_json_error( array( 'msg' => 'invalid' ) );
	}
	if ( isset( $_COOKIE[ 'ct_rated_' . $id ] ) ) {
		$s = ct_rating_stats( $id );
		wp_send_json_error( array( 'msg' => 'already', 'avg' => $s['avg'], 'count' => $s['count'] ) );
	}
	$sum = (int) get_post_meta( $id, '_ct_rating_sum', true ) + $v;
	$cnt = (int) get_post_meta( $id, '_ct_rating_count', true ) + 1;
	update_post_meta( $id, '_ct_rating_sum', $sum );
	update_post_meta( $id, '_ct_rating_count', $cnt );
	setcookie( 'ct_rated_' . $id, (string) $v, time() + YEAR_IN_SECONDS, '/' );
	wp_send_json_success( array( 'avg' => round( $sum / $cnt, 1 ), 'count' => $cnt ) );
}
add_action( 'wp_ajax_ct_rate', 'ct_rate_handler' );
add_action( 'wp_ajax_nopriv_ct_rate', 'ct_rate_handler' );

/** Append the rating widget to recipe post content. */
function ct_rating_widget( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || ! ct_is_recipe_post() ) {
		return $content;
	}
	$id    = get_the_ID();
	$s     = ct_rating_stats( $id );
	$rated = isset( $_COOKIE[ 'ct_rated_' . $id ] );
	$nonce = wp_create_nonce( 'ct_rate' );
	$on    = (int) round( $s['avg'] );
	$stars = '';
	for ( $i = 1; $i <= 5; $i++ ) {
		$cls = $i <= $on ? 'ct-star is-on' : 'ct-star';
		$stars .= '<button type="button" class="' . $cls . '" data-v="' . $i . '" aria-label="' . $i . ' stars">&#9733;</button>';
	}
	$meta = $s['count'] ? '<span class="ct-rate-meta"><strong>' . $s['avg'] . '</strong> / 5 &middot; ' . $s['count'] . ' rating' . ( $s['count'] === 1 ? '' : 's' ) . '</span>' : '<span class="ct-rate-meta">Be the first to rate</span>';
	$thanks = $rated ? '<span class="ct-rate-thanks">Thanks for rating!</span>' : '';
	$w = '<div class="ct-rate' . ( $rated ? ' is-rated' : '' ) . '" data-id="' . $id . '" data-nonce="' . esc_attr( $nonce ) . '">'
		. '<span class="ct-rate-label">' . ( $rated ? 'Your rating' : 'Rate this recipe' ) . '</span>'
		. '<div class="ct-stars">' . $stars . '</div>'
		. $meta . $thanks . '</div>';
	return $content . $w;
}
add_filter( 'the_content', 'ct_rating_widget', 30 );

/** Styles + script, only where the widget appears. */
function ct_rating_assets() {
	if ( ! is_singular( 'post' ) || ! ct_is_recipe_post() ) { return; }
	?>
<style>
.ct-rate{display:flex;align-items:center;gap:.7rem;flex-wrap:wrap;margin:2.4rem 0 .5rem;padding:1rem 1.2rem;border:1px solid var(--ct-rule,#e0dac9);border-radius:14px;background:var(--ct-surface,#fbf8f1);font-family:Inter,system-ui,sans-serif;}
.ct-rate-label{font-weight:700;font-size:.95rem;color:var(--ct-charcoal,#1f1d18);}
.ct-stars{display:inline-flex;}
.ct-star{background:none;border:0;cursor:pointer;font-size:1.6rem;line-height:1;color:#d8d2c4;padding:0 .06em;transition:color .12s ease,transform .12s ease;}
.ct-star.is-on{color:var(--ct-ember,#c0552c);}
.ct-star:hover{transform:scale(1.18);}
.ct-rate.is-rated .ct-stars{pointer-events:none;}
.ct-rate-meta{font-size:.9rem;color:var(--ct-muted,#857c69);}
.ct-rate-meta strong{color:var(--ct-charcoal,#1f1d18);}
.ct-rate-thanks{font-size:.88rem;font-weight:700;color:var(--ct-olive,#4e6742);}
</style>
<script>
(function(){
  var box=document.querySelector('.ct-rate'); if(!box) return;
  var stars=[].slice.call(box.querySelectorAll('.ct-star'));
  function paint(n){ stars.forEach(function(s,i){ s.classList.toggle('is-on', i < n); }); }
  var base=stars.filter(function(s){return s.classList.contains('is-on');}).length;
  if(box.classList.contains('is-rated')) return;
  stars.forEach(function(s){
    s.addEventListener('mouseenter',function(){ paint(parseInt(s.dataset.v,10)); });
    s.addEventListener('click',function(){
      var v=parseInt(s.dataset.v,10);
      box.classList.add('is-rated');
      var body='action=ct_rate&id='+box.dataset.id+'&rating='+v+'&nonce='+box.dataset.nonce;
      fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body,credentials:'same-origin'})
        .then(function(r){return r.json();}).then(function(d){
          if(d&&d.success){ paint(Math.round(d.data.avg)); var m=box.querySelector('.ct-rate-meta'); if(m){ m.innerHTML='<strong>'+d.data.avg+'</strong> / 5 &middot; '+d.data.count+' rating'+(d.data.count===1?'':'s'); } var l=box.querySelector('.ct-rate-label'); if(l){l.textContent='Your rating';} var t=document.createElement('span'); t.className='ct-rate-thanks'; t.textContent='Thanks for rating!'; box.appendChild(t); }
          else { paint(base); box.classList.remove('is-rated'); }
        }).catch(function(){ paint(base); box.classList.remove('is-rated'); });
    });
  });
  box.addEventListener('mouseleave',function(){ paint(base); });
})();
</script>
	<?php
}
add_action( 'wp_footer', 'ct_rating_assets' );
