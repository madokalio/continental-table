<?php
/**
 * Continental Table — Simple Accounts
 * Front-end account area so visitors can sign in to comment and rate.
 *  - Login is the primary view; "Create an account" reveals registration (honeypot).
 *  - Logged-in: profile bar (photo + name) + edit display name + upload a small
 *    profile photo + log out. Saving returns the member to the home page.
 *  - Profile photos are auto-resized to a tiny 200x200 JPEG so they never bloat
 *    the site, and they appear on the member's comments and ratings.
 *  - New users are always Subscriber; the admin toolbar/dashboard are hidden
 *    from non-editors; the account page is excluded from full-page cache.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function ct_acc_flash( $msg, $type = 'err' ) { $GLOBALS['ct_acc_flash'] = array( 'm' => $msg, 't' => $type ); }

/** Keep the account page uncached (fresh nonces). */
add_action( 'template_redirect', function () {
	if ( is_page( 'account' ) && has_action( 'litespeed_control_set_nocache' ) ) {
		do_action( 'litespeed_control_set_nocache', 'ct account page' );
	}
} );

/* Hide the admin toolbar and keep the WP dashboard away from regular visitors
 * (anyone who can't edit posts — i.e. Subscribers). Admins/editors are unaffected. */
add_filter( 'show_admin_bar', function ( $show ) {
	return current_user_can( 'edit_posts' ) ? $show : false;
} );
add_action( 'admin_init', function () {
	if ( ! current_user_can( 'edit_posts' ) && ! wp_doing_ajax() ) {
		wp_safe_redirect( home_url( '/account/' ) );
		exit;
	}
} );

/** Remove a member's custom avatar file (and optionally its meta). */
function ct_delete_avatar( $uid, $clear_meta = true ) {
	$p = get_user_meta( $uid, 'ct_avatar_path', true );
	if ( $p && file_exists( $p ) ) { @unlink( $p ); }
	if ( $clear_meta ) {
		delete_user_meta( $uid, 'ct_avatar_url' );
		delete_user_meta( $uid, 'ct_avatar_path' );
	}
}

/** Turn an uploaded image into a small square avatar. Returns ['url','path'] or WP_Error. */
function ct_make_avatar( $tmp, $uid ) {
	$info = @getimagesize( $tmp );
	if ( ! $info || empty( $info['mime'] ) ) { return new WP_Error( 'img', 'Please upload a valid image (JPG, PNG, or WebP).' ); }
	if ( ! in_array( $info['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return new WP_Error( 'img', 'Please use a JPG, PNG, or WebP image.' );
	}
	$size = 200;
	$up   = wp_upload_dir();
	$adir = $up['basedir'] . '/ct-avatars';
	wp_mkdir_p( $adir );
	$name = $uid . '-' . time() . '.jpg';
	$dest = $adir . '/' . $name;
	$url  = $up['baseurl'] . '/ct-avatars/' . $name;
	try {
		if ( class_exists( 'Imagick' ) ) {
			$im = new Imagick();
			$im->readImage( $tmp );
			if ( method_exists( $im, 'autoOrientImage' ) ) { try { $im->autoOrientImage(); } catch ( \Throwable $e ) {} }
			$im->setImageBackgroundColor( new ImagickPixel( 'white' ) );
			try { $im->setImageAlphaChannel( Imagick::ALPHACHANNEL_REMOVE ); } catch ( \Throwable $e ) {}
			$flat = $im->flattenImages();
			if ( $flat ) { $im->clear(); $im = $flat; }
			$im->cropThumbnailImage( $size, $size );
			$im->setImageFormat( 'jpeg' );
			$im->setImageCompressionQuality( 82 );
			$im->stripImage();
			$im->writeImage( $dest );
			$im->clear(); $im->destroy();
		} else {
			$src = @imagecreatefromstring( file_get_contents( $tmp ) );
			if ( ! $src ) { return new WP_Error( 'img', 'That image could not be read — try another.' ); }
			$w = imagesx( $src ); $h = imagesy( $src ); $s = min( $w, $h );
			$sx = (int) ( ( $w - $s ) / 2 ); $sy = (int) ( ( $h - $s ) / 2 );
			$dst = imagecreatetruecolor( $size, $size );
			$white = imagecolorallocate( $dst, 255, 255, 255 );
			imagefilledrectangle( $dst, 0, 0, $size, $size, $white );
			imagecopyresampled( $dst, $src, 0, 0, $sx, $sy, $size, $size, $s, $s );
			imagejpeg( $dst, $dest, 82 );
			imagedestroy( $src ); imagedestroy( $dst );
		}
	} catch ( \Throwable $e ) {
		return new WP_Error( 'img', 'Sorry, that photo could not be processed — try a different one.' );
	}
	return array( 'url' => $url, 'path' => $dest );
}

/** Serve the custom avatar wherever WordPress asks for one (comments, profile bar). */
add_filter( 'get_avatar_data', function ( $args, $id_or_email ) {
	$uid = 0;
	if ( is_numeric( $id_or_email ) ) { $uid = (int) $id_or_email; }
	elseif ( is_string( $id_or_email ) ) { $u = get_user_by( 'email', $id_or_email ); if ( $u ) { $uid = $u->ID; } }
	elseif ( $id_or_email instanceof WP_User ) { $uid = $id_or_email->ID; }
	elseif ( $id_or_email instanceof WP_Post ) { $uid = (int) $id_or_email->post_author; }
	elseif ( $id_or_email instanceof WP_Comment ) {
		if ( ! empty( $id_or_email->user_id ) ) { $uid = (int) $id_or_email->user_id; }
		elseif ( ! empty( $id_or_email->comment_author_email ) ) { $u = get_user_by( 'email', $id_or_email->comment_author_email ); if ( $u ) { $uid = $u->ID; } }
	}
	if ( $uid ) {
		$url = get_user_meta( $uid, 'ct_avatar_url', true );
		if ( $url ) { $args['url'] = $url; $args['found_avatar'] = true; }
	}
	return $args;
}, 10, 2 );


/** Header nav: show the member's name + photo instead of "Account" when logged in. */
add_filter( 'render_block', function ( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/navigation-link' ) { return $content; }
	if ( strpos( $block['attrs']['url'] ?? '', '/account/' ) === false ) { return $content; }
	if ( ! is_user_logged_in() ) { return $content; }
	$u     = wp_get_current_user();
	$ava   = get_avatar( $u->ID, 22, '', $u->display_name, array( 'class' => 'ct-nav-ava' ) );
	$label = '<span class="ct-nav-name">' . esc_html( $u->display_name ) . '</span>' . $ava;
	return preg_replace_callback(
		'/(<span class="wp-block-navigation-item__label">).*?(<\/span>)/s',
		function ( $m ) use ( $label ) { return $m[1] . $label . $m[2]; },
		$content, 1
	);
}, 10, 2 );

add_action( 'wp_head', function () {
	if ( ! is_user_logged_in() ) { return; }
	echo '<style>.ct-nav-ava{width:24px;height:24px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-left:.5rem;border:1px solid rgba(255,255,255,.55);} .ct-nav-account{margin-left:.4rem;} .ct-nav-name{max-width:8.5rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;vertical-align:middle;line-height:1.35;} .ct-nav-account .wp-block-navigation-item__content,.ct-nav-account>a{background:var(--ct-olive,#4e6742)!important;background-image:none!important;border-radius:999px!important;padding:.3rem .5rem .3rem .9rem!important;color:#fff!important;display:inline-flex!important;align-items:center!important;line-height:1!important;} .ct-nav-account .wp-block-navigation-item__label{color:#fff!important;text-transform:none;display:inline-flex;align-items:center;}</style>';
} );
/** Handle our front-end forms. */
add_action( 'template_redirect', 'ct_account_handle' );
function ct_account_handle() {
	if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' ) { return; }

	if ( isset( $_POST['ct_register'] ) ) {
		if ( ! empty( $_POST['ct_website_hp'] ) ) { return; } // honeypot: silently drop bots
		if ( ! get_option( 'users_can_register' ) ) { ct_acc_flash( 'Registration is currently closed.' ); return; }
		if ( ! isset( $_POST['ct_register_nonce'] ) || ! wp_verify_nonce( $_POST['ct_register_nonce'], 'ct_register' ) ) { ct_acc_flash( 'Your session expired — please try again.' ); return; }
		$user  = sanitize_user( $_POST['ct_user'] ?? '' );
		$email = sanitize_email( $_POST['ct_email'] ?? '' );
		$pass  = (string) ( $_POST['ct_pass'] ?? '' );
		$errs  = array();
		if ( strlen( $user ) < 3 )      { $errs[] = 'Choose a username of at least 3 characters.'; }
		if ( ! is_email( $email ) )     { $errs[] = 'Enter a valid email address.'; }
		if ( strlen( $pass ) < 8 )      { $errs[] = 'Use a password of at least 8 characters.'; }
		if ( $user && username_exists( $user ) ) { $errs[] = 'That username is already taken.'; }
		if ( $email && email_exists( $email ) )  { $errs[] = 'That email already has an account — try logging in.'; }
		if ( $errs ) { ct_acc_flash( implode( ' ', $errs ) ); return; }
		$uid = wp_create_user( $user, $pass, $email );
		if ( is_wp_error( $uid ) ) { ct_acc_flash( $uid->get_error_message() ); return; }
		( new WP_User( $uid ) )->set_role( 'subscriber' );
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true );
		wp_safe_redirect( add_query_arg( 'welcome', '1', get_permalink() ) );
		exit;
	}

	if ( isset( $_POST['ct_save_profile'] ) && is_user_logged_in() ) {
		if ( ! isset( $_POST['ct_profile_nonce'] ) || ! wp_verify_nonce( $_POST['ct_profile_nonce'], 'ct_profile' ) ) { ct_acc_flash( 'Your session expired — please try again.' ); return; }
		$uid = get_current_user_id();
		$dn  = sanitize_text_field( $_POST['ct_display'] ?? '' );
		if ( $dn !== '' ) {
			wp_update_user( array( 'ID' => $uid, 'display_name' => $dn, 'nickname' => $dn ) );
		}
		if ( ! empty( $_POST['ct_avatar_remove'] ) ) {
			ct_delete_avatar( $uid );
		}
		if ( ! empty( $_FILES['ct_avatar']['name'] ) && ( $_FILES['ct_avatar']['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_NO_FILE ) {
			if ( $_FILES['ct_avatar']['error'] !== UPLOAD_ERR_OK ) { ct_acc_flash( 'Photo upload failed — please try again.' ); return; }
			if ( $_FILES['ct_avatar']['size'] > 5 * 1024 * 1024 ) { ct_acc_flash( 'That photo is too large — please use one under 5 MB.' ); return; }
			$res = ct_make_avatar( $_FILES['ct_avatar']['tmp_name'], $uid );
			if ( is_wp_error( $res ) ) { ct_acc_flash( $res->get_error_message() ); return; }
			ct_delete_avatar( $uid, false ); // remove old file, keep going
			update_user_meta( $uid, 'ct_avatar_url', $res['url'] );
			update_user_meta( $uid, 'ct_avatar_path', $res['path'] );
		}
		wp_safe_redirect( home_url( '/' ) ); // back to home after saving
		exit;
	}
}

add_shortcode( 'ct_account', 'ct_account_sc' );
function ct_account_sc() {
	ob_start();
	$flash = $GLOBALS['ct_acc_flash'] ?? null;
	if ( $flash ) { echo '<div class="ct-acc-flash ' . ( $flash['t'] === 'ok' ? 'ok' : 'err' ) . '">' . esc_html( $flash['m'] ) . '</div>'; }
	if ( isset( $_GET['welcome'] ) ) { echo '<div class="ct-acc-flash ok">Welcome! Your account is ready — you can now comment and rate recipes.</div>'; }

	if ( is_user_logged_in() ) {
		$u   = wp_get_current_user();
		$has = (bool) get_user_meta( $u->ID, 'ct_avatar_url', true );
		echo '<div class="ct-acc ct-acc-single">';
		echo '<div class="ct-acc-card">';
		echo '<div class="ct-profilebar">' . get_avatar( $u->ID, 72, '', $u->display_name, array( 'class' => 'ct-avatar' ) )
			. '<div class="ct-pb-meta"><strong>' . esc_html( $u->display_name ) . '</strong><span>' . esc_html( $u->user_email ) . '</span></div></div>';
		echo '<form method="post" enctype="multipart/form-data" class="ct-acc-form">';
		wp_nonce_field( 'ct_profile', 'ct_profile_nonce' );
		echo '<label>Display name (shown on your comments and ratings)<input type="text" name="ct_display" value="' . esc_attr( $u->display_name ) . '" /></label>';
		echo '<label>Profile photo (optional)<input type="file" name="ct_avatar" accept="image/jpeg,image/png,image/webp" /></label>';
		echo '<p class="ct-acc-fine">Any JPG, PNG, or WebP under 5 MB — we shrink it to a small thumbnail automatically.</p>';
		if ( $has ) {
			echo '<label class="ct-acc-rm"><input type="checkbox" name="ct_avatar_remove" value="1" /> Remove my current photo</label>';
		}
		echo '<button type="submit" name="ct_save_profile" class="ct-acc-btn">Save</button>';
		echo '</form>';
		echo '<p class="ct-acc-links"><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Log out</a></p>';
		echo '</div></div>';
	} else {
		$can_reg  = get_option( 'users_can_register' );
		$show_reg = $can_reg && isset( $_GET['register'] );
		echo '<div class="ct-acc ct-acc-single">';

		echo '<div class="ct-acc-card ct-acc-login"' . ( $show_reg ? ' style="display:none"' : '' ) . '>';
		echo '<h3>Log in</h3>';
		wp_login_form( array( 'redirect' => get_permalink(), 'label_username' => 'Username or email', 'label_log_in' => 'Log in' ) );
		if ( $can_reg ) {
			echo '<p class="ct-acc-switch">New to Continental Table? <a href="' . esc_url( add_query_arg( 'register', '1', get_permalink() ) ) . '" class="ct-acc-toggle" data-target="reg">Create an account</a></p>';
		}
		echo '</div>';

		if ( $can_reg ) {
			echo '<div class="ct-acc-card ct-acc-register"' . ( $show_reg ? '' : ' style="display:none"' ) . '>';
			echo '<h3>Create an account</h3><form method="post" class="ct-acc-form">';
			wp_nonce_field( 'ct_register', 'ct_register_nonce' );
			echo '<label>Username<input type="text" name="ct_user" required autocomplete="username" /></label>';
			echo '<label>Email<input type="email" name="ct_email" required autocomplete="email" /></label>';
			echo '<label>Password<input type="password" name="ct_pass" required minlength="8" autocomplete="new-password" /></label>';
			echo '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="ct_website_hp" tabindex="-1" autocomplete="off" /></label></div>';
			echo '<button type="submit" name="ct_register" class="ct-acc-btn">Create account</button>';
			echo '<p class="ct-acc-fine">Your account just lets you comment and rate recipes. We only store your name and email.</p>';
			echo '<p class="ct-acc-switch">Already have an account? <a href="' . esc_url( get_permalink() ) . '" class="ct-acc-toggle" data-target="login">Log in</a></p>';
			echo '</form></div>';
		}
		echo '</div>';

		echo '<script>(function(){var root=document.querySelector(".ct-acc-single");if(!root)return;var login=root.querySelector(".ct-acc-login"),reg=root.querySelector(".ct-acc-register");if(!login||!reg)return;root.querySelectorAll(".ct-acc-toggle").forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();if(a.dataset.target==="reg"){login.style.display="none";reg.style.display="";}else{reg.style.display="none";login.style.display="";}var i=root.querySelector(".ct-acc-card:not([style*=none]) input:not([type=hidden])");if(i){i.focus();}});});})();</script>';
	}

	echo '<style>.ct-acc{max-width:480px;margin:1.4rem auto;font-family:Inter,system-ui,sans-serif;}.ct-acc-card{border:1px solid var(--ct-rule,#e0dac9);border-radius:14px;padding:1.5rem 1.6rem;background:var(--ct-surface,#fbf8f1);}.ct-acc-card h3{font-family:"Fraunces",Georgia,serif;margin:0 0 1rem;font-size:1.35rem;}.ct-profilebar{display:flex;align-items:center;gap:.95rem;padding-bottom:1.15rem;margin-bottom:.5rem;border-bottom:1px solid var(--ct-rule,#e0dac9);}.ct-profilebar img,.ct-profilebar .ct-avatar{width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 2px 8px rgba(20,18,14,.14);}.ct-pb-meta{display:flex;flex-direction:column;line-height:1.3;}.ct-pb-meta strong{font-family:"Fraunces",Georgia,serif;font-size:1.18rem;color:var(--ct-charcoal,#1f1d18);}.ct-pb-meta span{font-size:.8rem;color:var(--ct-muted,#857c69);word-break:break-all;}.ct-acc-form label,.ct-acc-card .login-username label,.ct-acc-card .login-password label{display:block;font-size:.84rem;font-weight:600;margin:.75rem 0 .3rem;color:var(--ct-charcoal,#1f1d18);}.ct-acc-card input[type=text],.ct-acc-card input[type=email],.ct-acc-card input[type=password]{display:block;width:100%;margin-top:.3rem;padding:.62rem .72rem;border:1px solid var(--ct-rule,#e0dac9);border-radius:9px;font-size:1rem;box-sizing:border-box;background:#fff;}.ct-acc-card input[type=file]{display:block;width:100%;margin-top:.4rem;font-size:.88rem;color:var(--ct-charcoal,#1f1d18);}.ct-acc-card input[type=file]::file-selector-button{margin-right:.7rem;border:1px solid var(--ct-rule,#e0dac9);background:#fff;border-radius:999px;padding:.4rem .9rem;font-weight:700;font-size:.82rem;cursor:pointer;color:var(--ct-olive,#4e6742);}.ct-acc-card .login-username,.ct-acc-card .login-password{margin:.75rem 0;}.ct-acc-card .login-remember{margin:.6rem 0;font-size:.85rem;}.ct-acc-card .login-remember label{display:inline;font-weight:500;}.ct-acc-card .login-remember input{margin-right:.4rem;}.ct-acc-rm{display:flex!important;align-items:center;gap:.45rem;font-size:.82rem!important;font-weight:500!important;color:var(--ct-muted,#857c69);margin-top:.7rem!important;}.ct-acc-rm input{width:auto!important;margin:0!important;}.ct-acc-btn,.ct-acc-card .login-submit input{margin-top:1rem;background:var(--ct-olive,#4e6742);color:#fff;border:0;border-radius:999px;padding:.62rem 1.6rem;font-weight:700;cursor:pointer;font-size:.94rem;-webkit-appearance:none;}.ct-acc-btn:hover,.ct-acc-card .login-submit input:hover{background:var(--ct-olive-deep,#3c5133);}.ct-acc-fine{font-size:.74rem;color:var(--ct-muted,#857c69);margin-top:.8rem;}.ct-acc-switch{margin-top:1.15rem;padding-top:1rem;border-top:1px solid var(--ct-rule,#e0dac9);font-size:.9rem;color:var(--ct-muted,#857c69);}.ct-acc-switch a{color:var(--ct-ember,#c0552c);font-weight:700;text-decoration:none;}.ct-acc-switch a:hover{text-decoration:underline;}.ct-acc-hi{font-size:1.1rem;margin-top:0;}.ct-acc-links{margin-top:1.1rem;}.ct-acc-links a{color:var(--ct-ember,#c0552c);font-weight:700;text-decoration:none;}.ct-acc-flash{max-width:480px;margin:1rem auto;padding:.75rem 1.1rem;border-radius:10px;font-family:Inter,system-ui,sans-serif;font-size:.92rem;}.ct-acc-flash.ok{background:#e3e7d6;color:#3c5133;}.ct-acc-flash.err{background:#f6e0d8;color:#a23a1c;}</style>';
	return ob_get_clean();
}
