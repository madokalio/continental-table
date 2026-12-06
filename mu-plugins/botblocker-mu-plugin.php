<?php
/*
Plugin Name: BotBlocker (MU Loader)
Description: Loads BotBlocker early as an MU plugin.
Author: GLOBUS.studio
Version: 1.6.21
*/

if ( defined('WP_PLUGIN_DIR') && file_exists( WP_PLUGIN_DIR . '/botblocker-security/botblocker-mu.php' ) ) {
    require_once WP_PLUGIN_DIR . '/botblocker-security/botblocker-mu.php';
    if ( class_exists( 'BotBlockerMu' ) ) {
        $botBlocker = new BotBlockerMu();
        $botBlocker->run();
    }
}
