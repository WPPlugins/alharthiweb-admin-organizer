<?php

/**
 * Plugin Name: Alharthiweb Admin Organizer
 * Description: Give clients a clearer WordPress menu with practical, accessible groups.
 * Version: 1.3.7
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Moayad Alharthi
 * Author URI: https://alharthiweb.com/plugins/
 * License: GPL-3.0-only
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: alharthiweb-admin-organizer
 * Domain Path: /languages
 *
 * @package AlharthiwebAdminOrganizer
 */
namespace Alharthiweb\AdminOrganizer;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !class_exists( __NAMESPACE__ . '\\Language', false ) ) {
    require_once __DIR__ . '/includes/class-language.php';
}
Language::boot();
if ( defined( 'ALHWAO_FILE' ) ) {
    add_action( 'admin_notices', static function () {
        if ( current_user_can( 'activate_plugins' ) ) {
            echo '<div class="notice notice-warning"><p>' . esc_html__( 'Another Admin Organizer edition is active. Keep one edition active to organize your menu.', 'alharthiweb-admin-organizer' ) . '</p></div>';
        }
    } );
    return;
}
// Edition constants and the isolated module are supplied by the deterministic builder.
define( 'ALHWAO_VERSION', '1.3.7' );
define( 'ALHWAO_FILE', __FILE__ );
/**
 * Return the product-specific licensing instance.
 *
 * @return \Freemius
 */
function alhwao_fs() {
    static $instance;
    if ( !isset( $instance ) ) {
        require_once __DIR__ . '/vendor/freemius/start.php';
        $instance = fs_dynamic_init( array(
            'id'               => '41866',
            'slug'             => 'alharthiweb-admin-organizer',
            'premium_slug'     => 'alharthiweb-admin-organizer-premium',
            'type'             => 'plugin',
            'public_key'       => 'pk_ae87608f346c42aae55edef44759f',
            'is_premium'       => false,
            'premium_suffix'   => 'Pro',
            'has_addons'       => false,
            'has_paid_plans'   => true,
            'is_org_compliant' => true,
            'menu'             => array(
                'slug'           => 'mao-admin-organizer',
                'override_exact' => true,
                'contact'        => false,
                'support'        => false,
                'pricing'        => false,
                'affiliation'    => false,
                'addons'         => false,
                'parent'         => array(
                    'slug' => 'options-general.php',
                ),
            ),
            'is_live'          => true,
        ) );
    }
    return $instance;
}

require_once __DIR__ . '/includes/class-commerce.php';
Commerce::before_sdk();
alhwao_fs();
Commerce::boot();
do_action( 'alhwao_fs_loaded' );
add_action( 'plugins_loaded', static function () {
    if ( class_exists( __NAMESPACE__ . '\\Organizer', false ) || class_exists( 'MAO_Admin', false ) ) {
        add_action( 'admin_notices', static function () {
            if ( current_user_can( 'activate_plugins' ) ) {
                echo '<div class="notice notice-warning"><p>' . esc_html__( 'Another Admin Organizer edition is active. Keep one edition active to organize your menu.', 'alharthiweb-admin-organizer' ) . '</p></div>';
            }
        } );
        return;
    }
    require_once __DIR__ . '/includes/class-organizer.php';
    require_once __DIR__ . '/includes/class-submenus.php';
    Organizer::boot();
} );

if ( is_admin() ) {
    require_once __DIR__ . '/includes/class-more-plugins.php';
    \Alharthiweb\AdminOrganizer\More_Plugins::boot();
}
