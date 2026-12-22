<?php
/**
 * Plugin Name: Ultimate Member - reCAPTCHA
 * Plugin URI: https://ultimatemember.com/extensions/google-recaptcha/
 * Description: Protect your website from spam and integrate Google reCAPTCHA into your Ultimate Member forms
 * Version: 2.4.0
 * Author: Ultimate Member
 * Author URI: http://ultimatemember.com/
 * License: GPLv3
 * License URI: http://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: um-recaptcha
 * Domain Path: /languages
 * Requires at least: 6.9
 * Requires PHP: 7.2
 * Requires Plugins: ultimate-member
 * UM version: 2.15.0
 * UM Cross Extensions: um-messaging, um-social-login
 *
 * @package UM_reCAPTCHA
 */

// TODO Don't release until full review of the Messaging and Social Login with new UI.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';

$plugin_data = get_plugin_data( __FILE__, true, false );

define( 'UM_RECAPTCHA_URL', plugin_dir_url( __FILE__ ) );
define( 'UM_RECAPTCHA_PATH', plugin_dir_path( __FILE__ ) );
define( 'UM_RECAPTCHA_PLUGIN', plugin_basename( __FILE__ ) );
define( 'UM_RECAPTCHA_EXTENSION', $plugin_data['Name'] );
define( 'UM_RECAPTCHA_VERSION', $plugin_data['Version'] );
define( 'UM_RECAPTCHA_TEXTDOMAIN', 'um-recaptcha' );
define( 'UM_RECAPTCHA_REQUIRES', '2.15.0' );
define( 'UM_RECAPTCHA_REQUIRES_NEW_UI', '3.0.0-alpha-20250610' );

add_action( 'plugins_loaded', 'um_recaptcha_check_dependencies', -20 );

if ( ! function_exists( 'um_recaptcha_check_dependencies' ) ) {
	function um_recaptcha_check_dependencies() {
		if ( ! defined( 'UM_PATH' ) || ! file_exists( UM_PATH . 'includes/class-dependencies.php' ) ) {
			//UM is not installed
			function um_recaptcha_dependencies() {
				$allowed_html = array(
					'a'      => array(
						'href'   => array(),
						'target' => true,
					),
					'strong' => array(),
				);
				// translators: %s: Google reCAPTCHA extension name
				echo '<div class="error"><p>' . wp_kses( sprintf( __( 'The <strong>%s</strong> extension requires the Ultimate Member plugin to be activated to work properly. You can download it <a href="https://wordpress.org/plugins/ultimate-member">here</a>', 'um-recaptcha' ), UM_RECAPTCHA_EXTENSION ), $allowed_html ) . '</p></div>';
			}

			add_action( 'admin_notices', 'um_recaptcha_dependencies' );
		} else {

			if ( ! function_exists( 'UM' ) ) {
				require_once UM_PATH . 'includes/class-dependencies.php';
				$is_um_active = um\is_um_active();
			} else {
				$is_um_active = UM()->dependencies()->ultimatemember_active_check();
			}

			if ( ! $is_um_active ) {
				//UM is not active
				function um_recaptcha_dependencies() {
					$allowed_html = array(
						'a'      => array(
							'href'   => array(),
							'target' => true,
						),
						'strong' => array(),
					);
					// translators: %s: Google reCAPTCHA extension name
					echo '<div class="error"><p>' . wp_kses( sprintf( __( 'The <strong>%s</strong> extension requires the Ultimate Member plugin to be activated to work properly. You can download it <a href="https://wordpress.org/plugins/ultimate-member">here</a>', 'um-recaptcha' ), UM_RECAPTCHA_EXTENSION ), $allowed_html ) . '</p></div>';
				}

				add_action( 'admin_notices', 'um_recaptcha_dependencies' );

			} elseif ( ! UM()->is_new_ui() && true !== UM()->dependencies()->compare_versions( UM_RECAPTCHA_REQUIRES, UM_RECAPTCHA_VERSION, 'recaptcha', UM_RECAPTCHA_EXTENSION, true ) ) {
				// UM old version is active
				function um_recaptcha_dependencies() {
					$allowed_html = array(
						'a'      => array(
							'href'   => array(),
							'target' => true,
						),
						'strong' => array(),
						'br'     => array(),
					);
					echo '<div class="error"><p>' . wp_kses( UM()->dependencies()->compare_versions( UM_RECAPTCHA_REQUIRES, UM_RECAPTCHA_VERSION, 'recaptcha', UM_RECAPTCHA_EXTENSION ), $allowed_html ) . '</p></div>';
				}

				add_action( 'admin_notices', 'um_recaptcha_dependencies' );
			} elseif ( UM()->is_new_ui() && true !== UM()->dependencies()->compare_versions( UM_RECAPTCHA_REQUIRES_NEW_UI, UM_RECAPTCHA_VERSION, 'recaptcha', UM_RECAPTCHA_EXTENSION, true ) ) {
				// UM old version is active
				function um_recaptcha_dependencies() {
					$allowed_html = array(
						'a'      => array(
							'href'   => array(),
							'target' => true,
						),
						'strong' => array(),
						'br'     => array(),
					);
					echo '<div class="error"><p>' . wp_kses( UM()->dependencies()->compare_versions( UM_RECAPTCHA_REQUIRES_NEW_UI, UM_RECAPTCHA_VERSION, 'recaptcha', UM_RECAPTCHA_EXTENSION ), $allowed_html ) . '</p></div>';
				}

				add_action( 'admin_notices', 'um_recaptcha_dependencies' );
			} else {
				require_once UM_RECAPTCHA_PATH . 'includes/class-um-recaptcha.php';
				UM()->set_class( 'ReCAPTCHA', true );
			}
		}
	}
}

register_activation_hook( UM_RECAPTCHA_PLUGIN, 'um_recaptcha_activation_hook' );
function um_recaptcha_activation_hook() {
	//first install
	$version = get_option( 'um_recaptcha_version' );
	if ( ! $version ) {
		update_option( 'um_recaptcha_last_version_upgrade', UM_RECAPTCHA_VERSION );
	}

	if ( UM_RECAPTCHA_VERSION !== $version ) {
		update_option( 'um_recaptcha_version', UM_RECAPTCHA_VERSION );
	}

	//run setup
	if ( ! class_exists( 'um_ext\um_recaptcha\common\Setup' ) ) {
		require_once UM_RECAPTCHA_PATH . 'includes/common/class-setup.php';
	}

	$recaptcha_setup = new um_ext\um_recaptcha\common\Setup();
	$recaptcha_setup->run_setup();
}

if ( ! function_exists( 'um_recaptcha_maybe_version_upgrade' ) ) {
	/**
	 * Runs the extension setup once after the extension files were updated.
	 *
	 * WordPress doesn't fire the activation hook on plugin update (the plugin is re-activated silently),
	 * so new default settings and other changes of the activation routine would never be applied on existing sites.
	 * The check compares the stored `um_recaptcha_version` option with the current extension version and,
	 * on mismatch, re-runs the activation routine (only the missing default settings are added,
	 * the saved settings are not overwritten).
	 *
	 * The first install is handled by the activation hook, so an empty stored version is skipped here.
	 * Hooked on `init` because the setup uses translations and Ultimate Member options.
	 *
	 * @since 2.4.0
	 */
	function um_recaptcha_maybe_version_upgrade() {
		if ( ! function_exists( 'UM' ) ) {
			return;
		}

		$version = get_option( 'um_recaptcha_version' );
		if ( empty( $version ) || UM_RECAPTCHA_VERSION === $version ) {
			return;
		}

		// Avoid parallel runs right after update when many requests come at the same time. The lock expires after 1 minute.
		if ( false !== get_transient( 'um_recaptcha_version_upgrade_lock' ) ) {
			return;
		}
		set_transient( 'um_recaptcha_version_upgrade_lock', 1, MINUTE_IN_SECONDS );

		um_recaptcha_activation_hook();

		delete_transient( 'um_recaptcha_version_upgrade_lock' );
	}
}
add_action( 'init', 'um_recaptcha_maybe_version_upgrade', 1 );
