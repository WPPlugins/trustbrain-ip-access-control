<?php
/**
 * Plugin Name: TrustBrain IP Access Control
 * Description: GeoIP-based access control plugin - country restrictions, IP allow/deny lists, and access logging.
 * Version: 1.3.0
 * Author: TrustBrain
 * Author URI: https://trustbrain.jp/
 * Text Domain: trustbrain-ip-access-control
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Network: true
 *
 * @package TBIPAC
 * @since 1.0.0
 */

/*
IP Access Control is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
any later version.

IP Access Control is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with IP Access Control. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
*/

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// プラグイン定数定義
if ( ! defined( 'TBIPAC_PLUGIN_DIR' ) ) {
	define( 'TBIPAC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'TBIPAC_PLUGIN_URL' ) ) {
	define( 'TBIPAC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'TBIPAC_PLUGIN_BASENAME' ) ) {
	define( 'TBIPAC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
}
if ( ! defined( 'TBIPAC_PLUGIN_FILE' ) ) {
	define( 'TBIPAC_PLUGIN_FILE', __FILE__ );
}

/**
 * プラグインバージョンをヘッダーから取得
 *
 * @since 1.0.0
 * @return string バージョン文字列
 */
function tbipac_get_version() {
	static $version = null;
	if ( null === $version ) {
		$data = get_file_data( TBIPAC_PLUGIN_FILE, array( 'Version' => 'Version' ) );
		$version = $data['Version'] ?? '0.0.0';
	}
	return $version;
}

/**
 * プラグイン有効化時の処理
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_activate() {
	// データベーステーブル作成
	tbipac_create_database_tables();

	// オプション初期化

	// IPブロックデフォルト設定（毎リクエスト参照するものは autoload: yes）
	add_option( 'tbipac_ip_block_enabled', 0 );
	add_option( 'tbipac_allowed_country_codes', array() );
	add_option( 'tbipac_ip_blacklist', array() );
	add_option( 'tbipac_ip_whitelist', array() );
	add_option( 'tbipac_log_retention_days', 90, '', false );

	// 緊急復旧用キャッシュクリアフラグ（DBから直接1に設定すると判定結果キャッシュがクリアされる）
	add_option( 'tbipac_cache_clear', '0', '', false );

	// cronスケジュール状態オプションの初期化（有効化/無効化時のみ参照 → autoload: false）
	$cron_events = array(
		'tbipac_ip_log_cleanup',
		'tbipac_geolite2_update',
		'tbipac_geolite2_update_2',
		'tbipac_cache_cleanup',
	);
	foreach ( $cron_events as $event ) {
		add_option( 'tbipac_cron_state_' . $event, 0, '', false );
	}

	// 無効化前のcronスケジュール状態を復元
	tbipac_restore_cron_schedules();
}
register_activation_hook( __FILE__, 'tbipac_activate' );

/**
 * cronスケジュールを復元
 *
 * 無効化前に保存された状態に基づいてcronスケジュールを再登録する
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_restore_cron_schedules() {
	$is_multisite = is_multisite();
	$get_fn       = $is_multisite ? 'get_site_option' : 'get_option';

	// IPログクリーンアップ
	if ( get_option( 'tbipac_cron_state_tbipac_ip_log_cleanup', 0 ) && ! wp_next_scheduled( 'tbipac_ip_log_cleanup' ) ) {
		$schedule = $get_fn( 'tbipac_ip_log_cleanup_schedule', 'daily' );
		$hour     = (int) $get_fn( 'tbipac_ip_log_cleanup_hour', 0 );
		$minute   = (int) $get_fn( 'tbipac_ip_log_cleanup_minute', 0 );
		$day      = (int) $get_fn( 'tbipac_ip_log_cleanup_day', 1 );
		$weekday  = (int) $get_fn( 'tbipac_ip_log_cleanup_weekday', 1 );

		$timestamp = tbipac_get_next_run_time_for_restore( $schedule, $hour, $minute, $day, $weekday );
		wp_schedule_event( $timestamp, $schedule, 'tbipac_ip_log_cleanup' );
	}

	// GeoLite2更新（2つのイベント）
	if ( get_option( 'tbipac_cron_state_tbipac_geolite2_update', 0 ) && ! wp_next_scheduled( 'tbipac_geolite2_update' ) ) {
		$weekday1 = (int) $get_fn( 'tbipac_geolite2_weekday1', 3 );
		$hour1    = (int) $get_fn( 'tbipac_geolite2_hour1', 3 );
		$minute1  = (int) $get_fn( 'tbipac_geolite2_minute1', 0 );

		$timestamp = tbipac_get_next_run_time_for_restore( 'weekly', $hour1, $minute1, 1, $weekday1 );
		wp_schedule_event( $timestamp, 'weekly', 'tbipac_geolite2_update' );
	}

	if ( get_option( 'tbipac_cron_state_tbipac_geolite2_update_2', 0 ) && ! wp_next_scheduled( 'tbipac_geolite2_update_2' ) ) {
		$weekday2 = (int) $get_fn( 'tbipac_geolite2_weekday2', 6 );
		$hour2    = (int) $get_fn( 'tbipac_geolite2_hour2', 3 );
		$minute2  = (int) $get_fn( 'tbipac_geolite2_minute2', 0 );

		$timestamp = tbipac_get_next_run_time_for_restore( 'weekly', $hour2, $minute2, 1, $weekday2 );
		wp_schedule_event( $timestamp, 'weekly', 'tbipac_geolite2_update_2' );
	}

	// キャッシュクリーンアップ
	if ( get_option( 'tbipac_cron_state_tbipac_cache_cleanup', 0 ) && ! wp_next_scheduled( 'tbipac_cache_cleanup' ) ) {
		$interval = $get_fn( 'tbipac_cache_cleanup_interval', 'hourly' );
		wp_schedule_event( time(), $interval, 'tbipac_cache_cleanup' );
	}
}

/**
 * 次回実行時刻を計算（有効化時の復元用）
 *
 * schedule-functions.php が読み込まれる前に呼ばれる可能性があるため、
 * 独立した関数として定義
 *
 * @since 1.0.0
 * @param string $schedule スケジュール
 * @param int    $hour     時
 * @param int    $minute   分
 * @param int    $day      日（月次の場合）
 * @param int    $weekday  曜日（週次の場合）
 * @return int UNIXタイムスタンプ
 */
function tbipac_get_next_run_time_for_restore( $schedule, $hour, $minute, $day = 1, $weekday = 1 ) {
	$timezone     = wp_timezone();
	$current_time = new DateTime( 'now', $timezone );
	$next_run     = clone $current_time;

	switch ( $schedule ) {
		case 'daily':
			$next_run->setTime( $hour, $minute, 0 );
			if ( $next_run <= $current_time ) {
				$next_run->modify( '+1 day' );
			}
			break;

		case 'weekly':
		case 'biweekly':
			$current_weekday = (int) $current_time->format( 'N' );
			$diff            = $weekday - $current_weekday;

			if ( $diff < 0 ) {
				$next_run->modify( '+' . ( 7 + $diff ) . ' days' );
			} elseif ( $diff > 0 ) {
				$next_run->modify( '+' . $diff . ' days' );
			}
			$next_run->setTime( $hour, $minute, 0 );
			if ( $diff === 0 && $next_run <= $current_time ) {
				$next_run->modify( '+7 days' );
			}
			break;

		case 'monthly':
			$next_run->setDate( (int) $next_run->format( 'Y' ), (int) $next_run->format( 'm' ), $day );
			$next_run->setTime( $hour, $minute, 0 );
			if ( $next_run <= $current_time ) {
				$next_run->modify( '+1 month' );
			}
			break;

		default:
			$next_run->setTime( $hour, $minute, 0 );
			if ( $next_run <= $current_time ) {
				$next_run->modify( '+1 day' );
			}
			break;
	}

	return $next_run->getTimestamp();
}

/**
 * プラグイン無効化時の処理
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_deactivate() {
	// cronイベント一覧
	$cron_events = array(
		'tbipac_ip_log_cleanup',
		'tbipac_geolite2_update',
		'tbipac_geolite2_update_2',
		'tbipac_cache_cleanup',
	);

	// 各cronの状態を保存してからクリア
	foreach ( $cron_events as $event ) {
		// 現在のスケジュール状態を保存（登録されていれば1、なければ0）
		update_option( 'tbipac_cron_state_' . $event, wp_next_scheduled( $event ) ? 1 : 0 );
		// スケジュールをクリア
		wp_clear_scheduled_hook( $event );
	}

	// キャッシュをクリア
	tbipac_clear_geoip_cache();

	// 判定結果・制限対象キャッシュをクリア（マルチサイトの場合は全サイト）
	if ( is_multisite() ) {
		$sites = get_sites( array( 'fields' => 'ids' ) );
		foreach ( $sites as $blog_id ) {
			switch_to_blog( $blog_id );
			tbipac_ip_block_clear_all_cache();
			restore_current_blog();
		}
	} else {
		tbipac_ip_block_clear_all_cache();
	}
}
register_deactivation_hook( __FILE__, 'tbipac_deactivate' );

/**
 * プラグイン削除時の処理
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_uninstall() {
	$is_multisite = is_multisite();

	// アンインストール設定を先に取得（削除前に参照するため）
	// デフォルト: GeoLite2のみ削除、他は残す
	$delete_geolite2 = $is_multisite
		? get_site_option( 'tbipac_delete_geolite2_on_uninstall', 1 )
		: get_option( 'tbipac_delete_geolite2_on_uninstall', 1 );
	$delete_options = $is_multisite
		? get_site_option( 'tbipac_delete_options_on_uninstall', 0 )
		: get_option( 'tbipac_delete_options_on_uninstall', 0 );
	$delete_tables = $is_multisite
		? get_site_option( 'tbipac_delete_tables_on_uninstall', 0 )
		: get_option( 'tbipac_delete_tables_on_uninstall', 0 );

	// cronスケジュールは常にクリア（設定に関係なく）
	$cron_events = array(
		'tbipac_ip_log_cleanup',
		'tbipac_geolite2_update',
		'tbipac_geolite2_update_2',
		'tbipac_cache_cleanup',
	);
	foreach ( $cron_events as $event ) {
		wp_clear_scheduled_hook( $event );
	}

	// GeoLite2データベース削除（設定に基づく）
	if ( $delete_geolite2 ) {
		// マルチサイトの場合、メインサイトでのみ削除（全サイト共通で使用）
		if ( ! $is_multisite || is_main_site() ) {
			$upload_dir = wp_upload_dir();
			$geoip_dir  = $upload_dir['basedir'] . '/.trustbrain-ip-access-control-geoip';
			if ( is_dir( $geoip_dir ) ) {
				tbipac_rmdir_recursive_uninstall( $geoip_dir );
			}
		}
	}

	// マルチサイトの場合、各サイトのデータを削除
	if ( $is_multisite ) {
		$sites = get_sites( array( 'fields' => 'ids' ) );
		foreach ( $sites as $blog_id ) {
			switch_to_blog( $blog_id );

			// 設定データ削除
			if ( $delete_options ) {
				tbipac_delete_site_options( $cron_events );
			}

			// テーブル削除
			if ( $delete_tables ) {
				tbipac_delete_site_tables();
			}

			restore_current_blog();
		}

		// ネットワーク全体のオプションも削除
		if ( $delete_options ) {
			tbipac_delete_network_options();
		}
	} else {
		// シングルサイトの場合
		if ( $delete_options ) {
			tbipac_delete_site_options( $cron_events );
		}

		if ( $delete_tables ) {
			tbipac_delete_site_tables();
		}
	}
}

/**
 * サイトごとのオプションを削除
 *
 * @since 1.0.0
 * @param array $cron_events cronイベント名の配列
 * @return void
 */
function tbipac_delete_site_options( $cron_events ) {
	// IPブロックオプション
	delete_option( 'tbipac_ip_block_enabled' );
	delete_option( 'tbipac_allowed_country_codes' );
	delete_option( 'tbipac_ip_blacklist' );
	delete_option( 'tbipac_ip_whitelist' );
	delete_option( 'tbipac_log_retention_days' );
	delete_option( 'tbipac_cache_clear' );
	delete_option( 'tbipac_auto_cleanup_enabled' ); // 旧オプション（残骸対応）

	// バックエンドアクセス制御設定
	delete_option( 'tbipac_backend_enabled' );
	delete_option( 'tbipac_backend_country_restriction_enabled' );
	delete_option( 'tbipac_backend_country_mode' );
	delete_option( 'tbipac_backend_countries' );
	delete_option( 'tbipac_backend_ip_whitelist_enabled' );
	delete_option( 'tbipac_backend_ip_whitelist' );
	delete_option( 'tbipac_backend_protect_xmlrpc' );
	delete_option( 'tbipac_backend_protect_rest_api' );

	// ユーザー情報の保護
	delete_option( 'tbipac_hide_user_info' );

	// 管理者のアクセス制限
	delete_option( 'tbipac_admin_ip_enabled' );
	delete_option( 'tbipac_admin_ip_roles' );
	delete_option( 'tbipac_admin_ip_country_restriction_enabled' );
	delete_option( 'tbipac_admin_ip_countries' );
	delete_option( 'tbipac_admin_ip_list_enabled' );
	delete_option( 'tbipac_admin_ip_list' );

	// フロントエンドアクセス制御設定
	delete_option( 'tbipac_frontend_enabled' );
	delete_option( 'tbipac_frontend_country_restriction_enabled' );
	delete_option( 'tbipac_frontend_countries' );
	delete_option( 'tbipac_frontend_blocked_countries' ); // 旧オプション名
	delete_option( 'tbipac_frontend_ip_blacklist_enabled' );
	delete_option( 'tbipac_frontend_ip_blacklist' );
	delete_option( 'tbipac_frontend_protect_targets' );
	delete_option( 'tbipac_frontend_post_logging_enabled' );
	delete_option( 'tbipac_frontend_post_logging_exclude_admin' );

	// 共通設定
	delete_option( 'tbipac_block_response_code' );
	delete_option( 'tbipac_block_message' );
	delete_option( 'tbipac_ip_detection_method' );

	// 緊急アクセス関連
	delete_option( 'tbipac_emergency_token' );
	delete_option( 'tbipac_emergency_bypass_sessions' );

	// GeoLite2関連オプション（サイトごとに保存される場合）
	delete_option( 'tbipac_maxmind_license_key' );
	delete_option( 'tbipac_geolite2_weekday1' );
	delete_option( 'tbipac_geolite2_weekday2' );
	delete_option( 'tbipac_geolite2_hour1' );
	delete_option( 'tbipac_geolite2_minute1' );
	delete_option( 'tbipac_geolite2_hour2' );
	delete_option( 'tbipac_geolite2_minute2' );
	delete_option( 'tbipac_geolite2_last_run' );

	// ログクリーンアップスケジュール関連
	delete_option( 'tbipac_ip_log_cleanup_schedule' );
	delete_option( 'tbipac_ip_log_cleanup_hour' );
	delete_option( 'tbipac_ip_log_cleanup_minute' );
	delete_option( 'tbipac_ip_log_cleanup_day' );
	delete_option( 'tbipac_ip_log_cleanup_weekday' );
	delete_option( 'tbipac_ip_log_cleanup_last_run' );

	// キャッシュクリーンアップ関連
	delete_option( 'tbipac_cache_expiration' );
	delete_option( 'tbipac_cache_cleanup_interval' );
	delete_option( 'tbipac_cache_cleanup_last_run' );
	delete_option( 'tbipac_cache_key_map' );

	// cronスケジュール状態オプション
	foreach ( $cron_events as $event ) {
		delete_option( 'tbipac_cron_state_' . $event );
	}

	// アンインストール設定（最後に削除）
	delete_option( 'tbipac_delete_geolite2_on_uninstall' );
	delete_option( 'tbipac_delete_options_on_uninstall' );
	delete_option( 'tbipac_delete_tables_on_uninstall' );
}

/**
 * ネットワーク全体のオプションを削除（マルチサイト用）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_delete_network_options() {
	// GeoLite2関連（ネットワーク全体で共有）
	delete_site_option( 'tbipac_maxmind_license_key' );
	delete_site_option( 'tbipac_geolite2_weekday1' );
	delete_site_option( 'tbipac_geolite2_weekday2' );
	delete_site_option( 'tbipac_geolite2_hour1' );
	delete_site_option( 'tbipac_geolite2_minute1' );
	delete_site_option( 'tbipac_geolite2_hour2' );
	delete_site_option( 'tbipac_geolite2_minute2' );
	delete_site_option( 'tbipac_geolite2_last_run' );

	// ログクリーンアップスケジュール関連
	delete_site_option( 'tbipac_log_retention_days' );
	delete_site_option( 'tbipac_ip_log_cleanup_schedule' );
	delete_site_option( 'tbipac_ip_log_cleanup_hour' );
	delete_site_option( 'tbipac_ip_log_cleanup_minute' );
	delete_site_option( 'tbipac_ip_log_cleanup_day' );
	delete_site_option( 'tbipac_ip_log_cleanup_weekday' );
	delete_site_option( 'tbipac_ip_log_cleanup_last_run' );

	// キャッシュクリーンアップ関連
	delete_site_option( 'tbipac_cache_expiration' );
	delete_site_option( 'tbipac_cache_cleanup_interval' );
	delete_site_option( 'tbipac_cache_cleanup_last_run' );

	// アンインストール設定
	delete_site_option( 'tbipac_delete_geolite2_on_uninstall' );
	delete_site_option( 'tbipac_delete_options_on_uninstall' );
	delete_site_option( 'tbipac_delete_tables_on_uninstall' );
}

/**
 * サイトごとのテーブルを削除
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_delete_site_tables() {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'tbipac_ip_block_access_logs' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Custom table deletion (DROP TABLE) during plugin uninstall; schema change with no WP API equivalent. No caching layer applies to the dedicated table. / プラグインアンインストール時のカスタムテーブル削除 (DROP TABLE)。スキーマ変更のため WP API 代替なし。専用テーブルのためキャッシュ層も適用されない。
}

/**
 * ディレクトリを再帰的に削除（アンインストール用）
 *
 * @since 1.0.0
 * @param string $dir 削除するディレクトリパス
 * @return bool 成功時true
 */
function tbipac_rmdir_recursive_uninstall( $dir ) {
	global $wp_filesystem;

	if ( ! is_dir( $dir ) ) {
		return false;
	}

	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	WP_Filesystem();

	if ( $wp_filesystem ) {
		return $wp_filesystem->rmdir( $dir, true );
	}

	// Fallback: manual recursive deletion.
	$files = array_diff( scandir( $dir ), array( '.', '..' ) );
	foreach ( $files as $file ) {
		$path = $dir . '/' . $file;
		if ( is_dir( $path ) ) {
			tbipac_rmdir_recursive_uninstall( $path );
		} else {
			wp_delete_file( $path );
		}
	}

	return rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Fallback when WP_Filesystem cannot initialize during plugin uninstall directory cleanup (e.g., environments without FTP credentials). When available, WP_Filesystem->rmdir() above takes precedence. / プラグインアンインストール時のディレクトリ削除で WP_Filesystem が初期化できない場合のフォールバック (FTP 認証情報なしの環境等)。利用可能時は上記の WP_Filesystem->rmdir() が優先される。
}

register_uninstall_hook( __FILE__, 'tbipac_uninstall' );

// コアファイル読み込み
require_once TBIPAC_PLUGIN_DIR . 'includes/core/functions.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/core/database.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/core/schedule-functions.php';

// IPブロック機能読み込み
require_once TBIPAC_PLUGIN_DIR . 'includes/ip-block/ip-block-database.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/ip-block/ip-block-context.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/ip-block/ip-block-geoip.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/ip-block/ip-block-access-logger.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/ip-block/ip-block-functions.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/ip-block/ip-block-user-info.php';
require_once TBIPAC_PLUGIN_DIR . 'includes/ip-block/ip-block-admin-ip.php';

// 管理画面の場合のみメニューを読み込み
if ( is_admin() ) {
	require_once TBIPAC_PLUGIN_DIR . 'admin/menu.php';
}

/**
 * プラグイン初期化
 *
 * IPブロック制御を初期化
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_init() {
	// IPブロック制御初期化
	tbipac_ip_block_init();
	// ユーザー情報の保護（IP・国による判定とは独立）
	tbipac_user_info_init();
	// 管理者のアクセス制限（IP・国による判定とは独立）
	tbipac_admin_ip_init();
}
add_action( 'plugins_loaded', 'tbipac_init' );

// テキストドメインの読み込みは WordPress 4.6+ が wordpress.org ホスト時に自動で行うため、
// load_plugin_textdomain() の手動呼び出しは不要。
// 参照: https://make.wordpress.org/core/2016/07/06/i18n-improvements-in-4-6/

/**
 * IPブロックログクリーンアップ実行
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_execute_ip_log_cleanup() {
	$is_multisite = is_multisite();
	$retention_days = $is_multisite
		? get_site_option( 'tbipac_log_retention_days', 90 )
		: get_option( 'tbipac_log_retention_days', 90 );
	tbipac_access_logger_cleanup_old_logs( $retention_days );

	// 最終実行時刻を更新
	tbipac_update_last_run_time( 'ip_log_cleanup_' );
}
add_action( 'tbipac_ip_log_cleanup', 'tbipac_execute_ip_log_cleanup' );

/**
 * GeoLite2データベース自動更新実行
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_execute_geolite2_update() {
	$is_multisite = is_multisite();
	$license_key = $is_multisite
		? get_site_option( 'tbipac_maxmind_license_key', '' )
		: get_option( 'tbipac_maxmind_license_key', '' );

	if ( empty( $license_key ) ) {
		return;
	}

	// 最終実行時刻を更新
	if ( $is_multisite ) {
		update_site_option( 'tbipac_geolite2_last_run', time() );
	} else {
		update_option( 'tbipac_geolite2_last_run', time() );
	}

	// GeoLite2データベースを更新
	tbipac_update_geolite2_databases( $license_key );
}
add_action( 'tbipac_geolite2_update', 'tbipac_execute_geolite2_update' );
add_action( 'tbipac_geolite2_update_2', 'tbipac_execute_geolite2_update' );

/**
 * 期限切れキャッシュクリーンアップ実行
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_execute_cache_cleanup() {
	// 期限切れキャッシュを削除
	$deleted_counts = tbipac_cleanup_expired_cache();

	// 最終実行時刻を更新
	$is_multisite = is_multisite();
	if ( $is_multisite ) {
		update_site_option( 'tbipac_cache_cleanup_last_run', time() );
	} else {
		update_option( 'tbipac_cache_cleanup_last_run', time() );
	}
}
add_action( 'tbipac_cache_cleanup', 'tbipac_execute_cache_cleanup' );

