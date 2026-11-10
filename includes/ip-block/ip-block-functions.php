<?php
/**
 * IP Access Control IP Block Functions
 *
 * IPブロック制御関数
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// キャッシュ有効期限定数（秒）- 設定値から取得
if ( ! defined( 'TBIPAC_JUDGMENT_CACHE_EXPIRATION' ) ) {
	$tbipac_cache_expiration = is_multisite()
		? get_site_option( 'tbipac_cache_expiration', HOUR_IN_SECONDS )
		: get_option( 'tbipac_cache_expiration', HOUR_IN_SECONDS );
	define( 'TBIPAC_JUDGMENT_CACHE_EXPIRATION', (int) $tbipac_cache_expiration );
}

/**
 * 判定結果キャッシュのTransientキーのプレフィックス
 */
if ( ! defined( 'TBIPAC_JUDGMENT_CACHE_PREFIX' ) ) {
	define( 'TBIPAC_JUDGMENT_CACHE_PREFIX', 'tbipac_sec_judg_' );
}

/**
 * 公開ページ制限対象キャッシュのTransientキーのプレフィックス
 */
if ( ! defined( 'TBIPAC_PROTECTION_CACHE_PREFIX' ) ) {
	define( 'TBIPAC_PROTECTION_CACHE_PREFIX', 'tbipac_sec_prot_' );
}

/**
 * 判定結果をキャッシュから取得
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @param string $access_type アクセス種別（admin|xmlrpc|rest_api|restricted|unrestricted|comment|trackback|oembed）
 * @return string|false キャッシュ結果（'allow'|'block'）、キャッシュなしの場合false
 */
function tbipac_ip_block_get_judgment_cache( $ip, $access_type ) {
	// 同一リクエスト内キャッシュ（静的変数）
	static $request_cache = array();
	$cache_key = $ip . ':' . $access_type;

	if ( isset( $request_cache[ $cache_key ] ) ) {
		return $request_cache[ $cache_key ];
	}

	// Transientキャッシュをチェック
	$transient_key = TBIPAC_JUDGMENT_CACHE_PREFIX . md5( $cache_key );
	$cached_result = get_transient( $transient_key );

	if ( false !== $cached_result ) {
		$request_cache[ $cache_key ] = $cached_result;
		return $cached_result;
	}

	return false;
}

/**
 * 判定結果をキャッシュに保存
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @param string $access_type アクセス種別
 * @param string $result 判定結果（'allow'|'block:reason'）
 * @return void
 */
function tbipac_ip_block_set_judgment_cache( $ip, $access_type, $result ) {
	// 同一リクエスト内キャッシュ
	static $request_cache = array();
	$cache_key = $ip . ':' . $access_type;
	$request_cache[ $cache_key ] = $result;

	// Transientキャッシュに保存
	$md5_hash = md5( $cache_key );
	$transient_key = TBIPAC_JUDGMENT_CACHE_PREFIX . $md5_hash;
	set_transient( $transient_key, $result, TBIPAC_JUDGMENT_CACHE_EXPIRATION );

	// デバッグ用: MD5ハッシュと元のキーのマッピングを保存
	$cache_key_map = get_option( 'tbipac_cache_key_map', array() );
	$cache_key_map[ $md5_hash ] = $cache_key;
	update_option( 'tbipac_cache_key_map', $cache_key_map, false );
}

/**
 * 判定結果キャッシュをクリア
 *
 * 設定変更時に呼び出す
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_clear_judgment_cache() {
	global $wpdb;

	// 判定結果キャッシュを削除
	$prefix = TBIPAC_JUDGMENT_CACHE_PREFIX;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk deletion of transients; delete_transient() / delete_site_transient() support single keys only. / プレフィックス指定の transient 一括削除は WP API 代替なし。delete_transient() / delete_site_transient() は個別キーのみ対応。
	$wpdb->query(
		$wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
			$wpdb->options,
			'_transient_' . $wpdb->esc_like( $prefix ) . '%',
			'_transient_timeout_' . $wpdb->esc_like( $prefix ) . '%'
		)
	);
}

/**
 * 公開ページの制限対象判定をキャッシュから取得
 *
 * @since 1.0.0
 * @param string $target_key 対象キー（例: 'page:123', 'post_type:post', 'taxonomy:category'）
 * @return string|false キャッシュ結果（'restricted'|'unrestricted'）、キャッシュなしの場合false
 */
function tbipac_ip_block_get_protection_cache( $target_key ) {
	// 同一リクエスト内キャッシュ（静的変数）
	static $request_cache = array();

	if ( isset( $request_cache[ $target_key ] ) ) {
		return $request_cache[ $target_key ];
	}

	// Transientキャッシュをチェック
	$transient_key = TBIPAC_PROTECTION_CACHE_PREFIX . md5( $target_key );
	$cached_result = get_transient( $transient_key );

	if ( false !== $cached_result ) {
		$request_cache[ $target_key ] = $cached_result;
		return $cached_result;
	}

	return false;
}

/**
 * 公開ページの制限対象判定をキャッシュに保存
 *
 * @since 1.0.0
 * @param string $target_key 対象キー
 * @param string $result 判定結果（'restricted'|'unrestricted'）
 * @return void
 */
function tbipac_ip_block_set_protection_cache( $target_key, $result ) {
	// 同一リクエスト内キャッシュ
	static $request_cache = array();
	$request_cache[ $target_key ] = $result;

	// Transientキャッシュに保存
	$transient_key = TBIPAC_PROTECTION_CACHE_PREFIX . md5( $target_key );
	set_transient( $transient_key, $result, TBIPAC_JUDGMENT_CACHE_EXPIRATION );
}

/**
 * 公開ページ制限対象キャッシュをクリア
 *
 * 設定変更時に呼び出す
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_clear_protection_cache() {
	global $wpdb;

	// 制限対象キャッシュを削除
	$prefix = TBIPAC_PROTECTION_CACHE_PREFIX;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk deletion of transients; delete_transient() / delete_site_transient() support single keys only. / プレフィックス指定の transient 一括削除は WP API 代替なし。delete_transient() / delete_site_transient() は個別キーのみ対応。
	$wpdb->query(
		$wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
			$wpdb->options,
			'_transient_' . $wpdb->esc_like( $prefix ) . '%',
			'_transient_timeout_' . $wpdb->esc_like( $prefix ) . '%'
		)
	);
}

/**
 * 全てのIPブロック関連キャッシュをクリア
 *
 * 設定変更時に呼び出す
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_clear_all_cache() {
	tbipac_ip_block_clear_judgment_cache();
	tbipac_ip_block_clear_protection_cache();
}

/**
 * 期限切れキャッシュをクリーンアップ
 *
 * 定期実行で期限切れのtransientを削除し、DBの肥大化を防止
 *
 * @since 1.0.0
 * @return array 削除件数（キャッシュ種別ごと）
 */
function tbipac_cleanup_expired_cache() {
	global $wpdb;
	$is_multisite = is_multisite();
	$current_time = time();
	$deleted_counts = array(
		'geoip'      => 0,
		'judgment'   => 0,
		'protection' => 0,
	);

	// 1. GeoIPキャッシュ（マルチサイト: sitemeta、シングルサイト: options）
	$geoip_prefix = TBIPAC_GEOIP_CACHE_PREFIX;

	if ( $is_multisite ) {
		// sitemetaテーブルから期限切れを削除
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk cleanup of expired transients. / プレフィックス指定の期限切れ transient 一括クリーンアップは WP API 代替なし。
		$expired_geoip = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT meta_key FROM %i
				 WHERE meta_key LIKE %s
				 AND CAST(meta_value AS UNSIGNED) < %d',
				$wpdb->sitemeta,
				'_site_transient_timeout_' . $wpdb->esc_like( $geoip_prefix ) . '%',
				$current_time
			)
		);

		foreach ( $expired_geoip as $timeout_key ) {
			$transient_key = str_replace( '_site_transient_timeout_', '_site_transient_', $timeout_key );
			$wpdb->delete( $wpdb->sitemeta, array( 'meta_key' => $timeout_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Indexed meta_key exact-match delete on the core sitemeta table; the keys were just retrieved by a direct SELECT, so wrapping in a WP API call would be redundant. / コア sitemeta テーブルへのインデックス付き meta_key 完全一致削除。直前の SELECT で取得した raw key を直接削除するため WP API 経由は冗長。
			$wpdb->delete( $wpdb->sitemeta, array( 'meta_key' => $transient_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Indexed meta_key exact-match delete on the core sitemeta table; the keys were just retrieved by a direct SELECT, so wrapping in a WP API call would be redundant. / コア sitemeta テーブルへのインデックス付き meta_key 完全一致削除。直前の SELECT で取得した raw key を直接削除するため WP API 経由は冗長。
			$deleted_counts['geoip']++;
		}
	} else {
		// optionsテーブルから期限切れを削除
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk cleanup of expired transients. / プレフィックス指定の期限切れ transient 一括クリーンアップは WP API 代替なし。
		$expired_geoip = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT option_name FROM %i
				 WHERE option_name LIKE %s
				 AND CAST(option_value AS UNSIGNED) < %d',
				$wpdb->options,
				'_transient_timeout_' . $wpdb->esc_like( $geoip_prefix ) . '%',
				$current_time
			)
		);

		foreach ( $expired_geoip as $timeout_key ) {
			$transient_key = str_replace( '_transient_timeout_', '_transient_', $timeout_key );
			$wpdb->delete( $wpdb->options, array( 'option_name' => $timeout_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- option_name exact-match delete on the core options table; the keys were just retrieved by a direct SELECT, so wrapping in a WP API call would be redundant. / コア options テーブルへの option_name 完全一致削除。直前の SELECT で取得した raw key を直接削除するため WP API 経由は冗長。
			$wpdb->delete( $wpdb->options, array( 'option_name' => $transient_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- option_name exact-match delete on the core options table; the keys were just retrieved by a direct SELECT, so wrapping in a WP API call would be redundant. / コア options テーブルへの option_name 完全一致削除。直前の SELECT で取得した raw key を直接削除するため WP API 経由は冗長。
			$deleted_counts['geoip']++;
		}
	}

	// 2. 判定結果キャッシュ（各サイトのoptionsテーブル）
	$judgment_prefix = TBIPAC_JUDGMENT_CACHE_PREFIX;

	if ( $is_multisite ) {
		// マルチサイト: 各サイトのキャッシュをクリーンアップ
		$sites = get_sites( array( 'number' => 0 ) );
		foreach ( $sites as $site ) {
			switch_to_blog( $site->blog_id );
			$deleted_counts['judgment'] += tbipac_cleanup_expired_transients_by_prefix( $judgment_prefix );
			restore_current_blog();
		}
	} else {
		$deleted_counts['judgment'] = tbipac_cleanup_expired_transients_by_prefix( $judgment_prefix );
	}

	// 3. 保護対象キャッシュ（各サイトのoptionsテーブル）
	$protection_prefix = TBIPAC_PROTECTION_CACHE_PREFIX;

	if ( $is_multisite ) {
		$sites = get_sites( array( 'number' => 0 ) );
		foreach ( $sites as $site ) {
			switch_to_blog( $site->blog_id );
			$deleted_counts['protection'] += tbipac_cleanup_expired_transients_by_prefix( $protection_prefix );
			restore_current_blog();
		}
	} else {
		$deleted_counts['protection'] = tbipac_cleanup_expired_transients_by_prefix( $protection_prefix );
	}

	return $deleted_counts;
}

/**
 * 全キャッシュを削除（手動クリーンアップ用）
 *
 * 期限に関係なく全てのキャッシュを削除する。
 * 「今すぐクリーンアップを実行」ボタンから呼び出される。
 *
 * @since 1.0.0
 * @return array 削除件数（キャッシュ種別ごと）
 */
function tbipac_cleanup_all_cache() {
	global $wpdb;
	$is_multisite = is_multisite();
	$deleted_counts = array(
		'geoip'      => 0,
		'judgment'   => 0,
		'protection' => 0,
	);

	// 1. GeoIPキャッシュ（マルチサイト: sitemeta、シングルサイト: options）
	$geoip_prefix = TBIPAC_GEOIP_CACHE_PREFIX;

	if ( $is_multisite ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk deletion of transients; delete_transient() / delete_site_transient() support single keys only. / プレフィックス指定の transient 一括削除は WP API 代替なし。delete_transient() / delete_site_transient() は個別キーのみ対応。
		$deleted_counts['geoip'] = (int) $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE meta_key LIKE %s OR meta_key LIKE %s',
				$wpdb->sitemeta,
				'_site_transient_' . $wpdb->esc_like( $geoip_prefix ) . '%',
				'_site_transient_timeout_' . $wpdb->esc_like( $geoip_prefix ) . '%'
			)
		) / 2; // transient + timeout で2レコードなので件数は半分
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk deletion of transients; delete_transient() / delete_site_transient() support single keys only. / プレフィックス指定の transient 一括削除は WP API 代替なし。delete_transient() / delete_site_transient() は個別キーのみ対応。
		$deleted_counts['geoip'] = (int) $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				'_transient_' . $wpdb->esc_like( $geoip_prefix ) . '%',
				'_transient_timeout_' . $wpdb->esc_like( $geoip_prefix ) . '%'
			)
		) / 2;
	}

	// 2. 判定結果キャッシュ（各サイトのoptionsテーブル）
	$judgment_prefix = TBIPAC_JUDGMENT_CACHE_PREFIX;

	if ( $is_multisite ) {
		$sites = get_sites( array( 'number' => 0 ) );
		foreach ( $sites as $site ) {
			switch_to_blog( $site->blog_id );
			$deleted_counts['judgment'] += tbipac_delete_all_transients_by_prefix( $judgment_prefix );
			restore_current_blog();
		}
	} else {
		$deleted_counts['judgment'] = tbipac_delete_all_transients_by_prefix( $judgment_prefix );
	}

	// 3. 保護対象キャッシュ（各サイトのoptionsテーブル）
	$protection_prefix = TBIPAC_PROTECTION_CACHE_PREFIX;

	if ( $is_multisite ) {
		$sites = get_sites( array( 'number' => 0 ) );
		foreach ( $sites as $site ) {
			switch_to_blog( $site->blog_id );
			$deleted_counts['protection'] += tbipac_delete_all_transients_by_prefix( $protection_prefix );
			restore_current_blog();
		}
	} else {
		$deleted_counts['protection'] = tbipac_delete_all_transients_by_prefix( $protection_prefix );
	}

	return $deleted_counts;
}

/**
 * 指定プレフィックスのtransientを全て削除（期限に関係なく）
 *
 * @since 1.0.0
 * @param string $prefix transientのプレフィックス
 * @return int 削除件数
 */
function tbipac_delete_all_transients_by_prefix( $prefix ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk deletion of transients; delete_transient() / delete_site_transient() support single keys only. / プレフィックス指定の transient 一括削除は WP API 代替なし。delete_transient() / delete_site_transient() は個別キーのみ対応。
	$deleted = $wpdb->query(
		$wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
			$wpdb->options,
			'_transient_' . $wpdb->esc_like( $prefix ) . '%',
			'_transient_timeout_' . $wpdb->esc_like( $prefix ) . '%'
		)
	);

	return (int) ( $deleted / 2 ); // transient + timeout で2レコード
}

/**
 * 指定プレフィックスの期限切れtransientを削除
 *
 * @since 1.0.0
 * @param string $prefix transientのプレフィックス
 * @return int 削除件数
 */
function tbipac_cleanup_expired_transients_by_prefix( $prefix ) {
	global $wpdb;
	$current_time = time();
	$deleted_count = 0;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk cleanup of expired transients. / プレフィックス指定の期限切れ transient 一括クリーンアップは WP API 代替なし。
	$expired_transients = $wpdb->get_col(
		$wpdb->prepare(
			'SELECT option_name FROM %i
			 WHERE option_name LIKE %s
			 AND CAST(option_value AS UNSIGNED) < %d',
			$wpdb->options,
			'_transient_timeout_' . $wpdb->esc_like( $prefix ) . '%',
			$current_time
		)
	);

	foreach ( $expired_transients as $timeout_key ) {
		$transient_key = str_replace( '_transient_timeout_', '_transient_', $timeout_key );
		$wpdb->delete( $wpdb->options, array( 'option_name' => $timeout_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- option_name exact-match delete on the core options table; the keys were just retrieved by a direct SELECT, so wrapping in a WP API call would be redundant. / コア options テーブルへの option_name 完全一致削除。直前の SELECT で取得した raw key を直接削除するため WP API 経由は冗長。
		$wpdb->delete( $wpdb->options, array( 'option_name' => $transient_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- option_name exact-match delete on the core options table; the keys were just retrieved by a direct SELECT, so wrapping in a WP API call would be redundant. / コア options テーブルへの option_name 完全一致削除。直前の SELECT で取得した raw key を直接削除するため WP API 経由は冗長。
		$deleted_count++;
	}

	return $deleted_count;
}

/**
 * IPブロック設定を取得（キャッシュ付き）
 *
 * @since 1.0.0
 * @param bool $force_reload 強制的に再読み込みするか
 * @return array 設定配列
 */
function tbipac_ip_block_get_settings( $force_reload = false ) {
	static $settings = null;

	// キャッシュクリアフラグをチェック（緊急復旧用）
	$cache_clear = get_option( 'tbipac_cache_clear', '0' );
	if ( '1' === $cache_clear ) {
		$settings = null;
		$force_reload = true;
		// 判定結果キャッシュをクリア
		tbipac_ip_block_clear_judgment_cache();
		// フラグを 0 に戻す
		update_option( 'tbipac_cache_clear', '0' );
	}

	if ( null !== $settings && ! $force_reload ) {
		return $settings;
	}

	// 配列であることを保証するヘルパー
	$ensure_array = function( $value ) {
		return is_array( $value ) ? $value : array();
	};

	$settings = array(
		// Global rules
		'ip_whitelist'                 => $ensure_array( get_option( 'tbipac_ip_whitelist', array() ) ),
		'ip_blacklist'                 => $ensure_array( get_option( 'tbipac_ip_blacklist', array() ) ),

		// Backend protection
		'backend_enabled'                       => (bool) get_option( 'tbipac_backend_enabled', false ),
		'backend_protect_xmlrpc'                => (bool) get_option( 'tbipac_backend_protect_xmlrpc', false ),
		'backend_country_mode'                  => get_option( 'tbipac_backend_country_mode', 'whitelist' ),
		'backend_country_restriction_enabled'   => (bool) get_option( 'tbipac_backend_country_restriction_enabled', true ),
		'backend_countries'                     => $ensure_array( get_option( 'tbipac_backend_countries', array() ) ),
		'backend_ip_whitelist_enabled'          => (bool) get_option( 'tbipac_backend_ip_whitelist_enabled', false ),
		'backend_ip_whitelist'                  => $ensure_array( get_option( 'tbipac_backend_ip_whitelist', array() ) ),
		'backend_protect_rest_api'              => (bool) get_option( 'tbipac_backend_protect_rest_api', false ),

		// User info protection
		'hide_user_info'                        => (bool) get_option( 'tbipac_hide_user_info', false ),

		// Administrator access control
		'admin_ip_enabled'                      => (bool) get_option( 'tbipac_admin_ip_enabled', false ),
		'admin_ip_roles'                        => $ensure_array( get_option( 'tbipac_admin_ip_roles', array( 'administrator' ) ) ),
		'admin_ip_country_restriction_enabled'  => (bool) get_option( 'tbipac_admin_ip_country_restriction_enabled', true ),
		'admin_ip_countries'                    => $ensure_array( get_option( 'tbipac_admin_ip_countries', array() ) ),
		'admin_ip_list_enabled'                 => (bool) get_option( 'tbipac_admin_ip_list_enabled', false ),
		'admin_ip_list'                         => $ensure_array( get_option( 'tbipac_admin_ip_list', array() ) ),

		// Frontend protection
		'frontend_enabled'                      => (bool) get_option( 'tbipac_frontend_enabled', false ),
		'frontend_protect_targets'              => $ensure_array( get_option( 'tbipac_frontend_protect_targets', array() ) ),
		'frontend_country_restriction_enabled'  => (bool) get_option( 'tbipac_frontend_country_restriction_enabled', true ),
		'frontend_countries'                    => $ensure_array( get_option( 'tbipac_frontend_countries', get_option( 'tbipac_frontend_blocked_countries', array() ) ) ),
		'frontend_ip_blacklist_enabled'         => (bool) get_option( 'tbipac_frontend_ip_blacklist_enabled', false ),
		'frontend_ip_blacklist'                 => $ensure_array( get_option( 'tbipac_frontend_ip_blacklist', array() ) ),
		'frontend_post_logging_enabled'         => (bool) get_option( 'tbipac_frontend_post_logging_enabled', false ),

		// System settings
		'block_response_code'          => get_option( 'tbipac_block_response_code', '403' ),
		'block_message'                => get_option( 'tbipac_block_message', '' ),
		'ip_detection_method'          => get_option( 'tbipac_ip_detection_method', 'remote_addr' ),
	);

	/**
	 * アクセス制御設定をフィルター
	 *
	 * @since 1.1.0
	 * @param array $settings アクセス制御設定
	 */
	$settings = apply_filters( 'tbipac_settings', $settings );

	return $settings;
}

/**
 * IPブロック初期化 - アクセス制御を実行
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_init() {
	// 初期化
	$GLOBALS['tbipac_check_times'] = array();
	// 開始時刻記録
	$GLOBALS['tbipac_current_start'] = microtime( true );

	$settings = tbipac_ip_block_get_settings();

	// バックエンド/フロントエンド保護、または投稿操作ログが有効な場合のみアクセス制御を実行
	if ( ! $settings['backend_enabled'] && ! $settings['frontend_enabled'] && ! $settings['frontend_post_logging_enabled'] ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['init_disabled'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	// plugins_loadedで直接アクセス制御を実行（最速でブロック）
	// ホワイトリスト/ブラックリストで判定完了した場合は後続処理不要
	if ( tbipac_ip_block_access_control() ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['init_access_control'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	// フロントエンド保護対象のページベースブロック（wpフックで判定）
	// 「制限対象をページ毎に指定する」がOFFの場合は全ページ保護（L1419仕様）が適用されるため、
	// targets が空でも restrictions が設定されていればフック登録する。
	// restrictions が無ければ判定しても何もブロックされないため、フック登録をスキップ（性能対策）。
	$tbipac_has_country_restriction = $settings['frontend_country_restriction_enabled']
		&& ! empty( $settings['frontend_countries'] );
	$tbipac_has_ip_restriction = $settings['frontend_ip_blacklist_enabled']
		&& ! empty( $settings['frontend_ip_blacklist'] );
	if ( $settings['frontend_enabled']
		&& ( $tbipac_has_country_restriction || $tbipac_has_ip_restriction ) ) {
		add_action( 'wp', 'tbipac_ip_block_check_frontend_page_access' );
		// フロント REST API（プラグインのフォーム送信・AJAX 処理等）にも国コード/拒否IP制限を適用。
		// 「制限対象」で rest_api がチェックされている場合のみ登録。
		// oEmbed、/wp/v2/users・/wp/v2/settings は新ハンドラ内でスキップし既存ハンドラに委譲。
		if ( in_array( 'rest_api', $settings['frontend_protect_targets'], true ) ) {
			add_action( 'rest_api_init', 'tbipac_ip_block_check_frontend_rest_access', 1 );
		}
	}

	// REST API保護（rest_pre_dispatchフィルターで判定）
	// WordPress が実際に処理する経路で判定する
	if ( $settings['backend_enabled'] && $settings['backend_protect_rest_api'] ) {
		add_filter( 'rest_pre_dispatch', 'tbipac_ip_block_check_rest_api_access', 5, 3 );
	}

	// oEmbed保護（rest_api_initフックで判定）
	if ( $settings['frontend_enabled'] && in_array( 'oembed', $settings['frontend_protect_targets'], true ) ) {
		add_action( 'rest_api_init', 'tbipac_ip_block_check_oembed_access', 1 );
	}

	/**
	 * アクセス制御の初期化完了後に実行されるアクション
	 *
	 * @since 1.1.0
	 * @param array $settings アクセス制御設定
	 */
	do_action( 'tbipac_after_access_control_init', $settings );

	// 終了時処理
	$GLOBALS['tbipac_check_times']['init_complete'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
}

/**
 * アクセス制御メイン処理
 *
 * @since 1.0.0
 * @return bool ホワイトリスト/ブラックリスト/バイパスで判定完了した場合true（後続処理不要）
 */
function tbipac_ip_block_access_control() {
	$settings = tbipac_ip_block_get_settings();

	// -------------------------------------------------------------------------
	// 0. 緊急アクセストークン/バイパスCookieの検証（最優先）
	// -------------------------------------------------------------------------
	// URLパラメータに緊急トークンがある場合
	if ( isset( $_GET['emergency_token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Emergency-login token; verified in constant time via hash_equals. Nonce is not applicable without a user session. / 緊急ログイン用トークンを定数時間比較 (hash_equals) で検証。ユーザーセッションが無いため nonce は適用できない。
		// トークンを検証
		if ( tbipac_ip_block_validate_emergency_token() ) {
			// トークンが有効ならバイパス有効
			return true;
		}
		// 無効/空のトークン - バイパスCookieをクリアして通常のアクセス制御へ進む
		tbipac_ip_block_clear_bypass_cookie();
	} else {
		// トークンパラメータなし - バイパスCookieをチェック
		if ( tbipac_ip_block_check_bypass_cookie() ) {
			// Cookieが有効でログイン済み、またはログインページへのアクセスの場合バイパス有効
			if ( is_user_logged_in() || tbipac_is_login_page() ) {
				return true;
			}
			// ログインしていない状態かつログインページ以外ではバイパス無効
		}
	}

	// クライアントのIPアドレスを取得
	$client_ip = tbipac_ip_block_get_client_ip();

	// -------------------------------------------------------------------------
	// 1. 共通のホワイトリスト/ブラックリスト判定（最優先）
	// -------------------------------------------------------------------------
	// ホワイトリストIPは無条件で許可（ただしログ取得は行う）
	$is_whitelisted = tbipac_ip_block_is_whitelisted_ip( $client_ip );

	// -------------------------------------------------------------------------
	// 2. リクエストコンテキストの判定
	// -------------------------------------------------------------------------
	$context = tbipac_get_request_context( $settings['backend_protect_xmlrpc'], $settings['backend_protect_rest_api'] );

	// ignoreコンテキスト（静的ファイル、WP-Cron等）はスキップ
	if ( $context === 'ignore' ) {
		return true; // 後続処理不要
	}

	// ローカルIP（127.0.0.1、::1、プライベートIP）は内部アクセスとしてスキップ
	if ( tbipac_is_local_ip( $client_ip ) ) {
		return true; // ローカルIP許可 - 後続処理不要
	}

	// ホワイトリストIPは許可（フロントエンドPOSTログは記録）
	if ( $is_whitelisted ) {
		if ( $context === 'frontend' && $settings['frontend_post_logging_enabled'] && 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) && ! tbipac_should_skip_post_log() ) {
			tbipac_ip_block_log_access( $client_ip, 'post_request', 'frontend' );
		}
		return true; // ホワイトリスト許可 - 後続処理不要
	}

	/**
	 * 拒否するIPかを判定するフィルター（アドオンの拒否リスト用）
	 *
	 * 緊急トークン・ローカルIP・ホワイトリストの判定の後、ブラックリストの判定の直前に、
	 * 公開ページ・管理画面のどちらへのアクセスでも呼ばれる。
	 * 拒否する場合はログに記録するブロック理由を返す。拒否しない場合は空文字を返す。
	 *
	 * @since 1.3.0
	 * @param string $block_reason ブロック理由（初期値: 空文字）
	 * @param string $client_ip    クライアントIPアドレス
	 * @param string $context      リクエストコンテキスト（frontend|backend）
	 */
	$tbipac_addon_block_reason = apply_filters( 'tbipac_ip_block_reason', '', $client_ip, $context );
	if ( is_string( $tbipac_addon_block_reason ) && '' !== $tbipac_addon_block_reason ) {
		$access_type_for_log = ( $context === 'backend' ) ? 'admin' : 'frontend';
		tbipac_ip_block_log_access( $client_ip, sanitize_key( $tbipac_addon_block_reason ), $access_type_for_log );
		tbipac_ip_block_block_access();
		return true; // アドオンによるブロック - 後続処理不要（実際にはここに到達しない）
	}

	// ブラックリストIPは無条件でブロック
	if ( tbipac_ip_block_is_blacklisted_ip( $client_ip ) ) {
		$access_type_for_log = ( $context === 'backend' ) ? 'admin' : 'frontend';
		$GLOBALS['tbipac_check_times']['init_blacklisted_ip'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		tbipac_ip_block_log_access( $client_ip, 'blacklisted_ip', $access_type_for_log );
		tbipac_ip_block_block_access();
		return true; // ブラックリストブロック - 後続処理不要（実際にはここに到達しない）
	}

	// -------------------------------------------------------------------------
	// 4. バックエンド保護
	// -------------------------------------------------------------------------
	if ( $context === 'backend' && $settings['backend_enabled'] ) {
		tbipac_ip_block_check_backend_access( $client_ip );
		return true; // バックエンド処理完了 - 後続処理不要
	}

	// -------------------------------------------------------------------------
	// 5. フロントエンド保護
	// -------------------------------------------------------------------------
	if ( $context === 'frontend' && $settings['frontend_enabled'] ) {
		tbipac_ip_block_check_frontend_access( $client_ip );
		// REST API かつ「制限対象」で rest_api が選択されている場合、
		// POSTログ記録は新ハンドラ tbipac_ip_block_check_frontend_rest_access に委ねるため、
		// ここではスキップ（二重記録防止）。
		// plugins_loaded 時点では REST_REQUEST 定数が未定義のため、URI から判定する。
		$tbipac_request_uri_for_rest = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$tbipac_rest_prefix = function_exists( 'rest_get_url_prefix' ) ? rest_get_url_prefix() : 'wp-json';
		$tbipac_is_rest_request_url = ( strpos( $tbipac_request_uri_for_rest, '/' . $tbipac_rest_prefix . '/' ) !== false )
			|| ( strpos( $tbipac_request_uri_for_rest, '?rest_route=' ) !== false );
		$tbipac_skip_post_log_for_rest = $tbipac_is_rest_request_url
			&& in_array( 'rest_api', $settings['frontend_protect_targets'], true );
		// ブロックされなかった場合のみPOSTログ記録（ブロック時はexitするため到達しない）
		if ( ! $tbipac_skip_post_log_for_rest && $settings['frontend_post_logging_enabled'] && 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) && ! tbipac_should_skip_post_log() ) {
			tbipac_ip_block_log_access( $client_ip, 'post_request', 'frontend' );
		}
		return false; // フロントエンド処理へ - wpフックでの追加チェックが必要
	}

	// フロントエンド保護無効時のPOSTログ記録
	if ( $context === 'frontend' && $settings['frontend_post_logging_enabled'] && 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) && ! tbipac_should_skip_post_log() ) {
		tbipac_ip_block_log_access( $client_ip, 'post_request', 'frontend' );
	}

	// 許可されたアクセス（判定未完了）- wpフックでの追加チェックが必要な場合あり
	return false;
}

/**
 * ログイン画面かどうか判定
 *
 * @since 1.0.0
 * @return bool ログイン画面の場合true
 */
function tbipac_is_login_page() {
	global $pagenow;
	// wp-login.php または wp-register.php
	if ( in_array( $pagenow, array( 'wp-login.php', 'wp-register.php' ), true ) ) {
		return true;
	}
	// REQUEST_URIでもチェック（$pagenowが未設定の場合）
	$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
	return ( strpos( $request_uri, 'wp-login.php' ) !== false );
}

/**
 * 緊急アクセストークンの検証
 *
 * URLパラメータに有効な緊急トークンが含まれている場合、バイパスCookieを設定してIP制限をバイパスする
 *
 * @since 1.0.0
 * @return bool トークンが有効な場合true
 */
function tbipac_ip_block_validate_emergency_token() {
	// URLパラメータからトークンを取得
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Emergency-login token; verified in constant time via hash_equals. Nonce is not applicable without a user session. / 緊急ログイン用トークンを定数時間比較 (hash_equals) で検証。ユーザーセッションが無いため nonce は適用できない。
	if ( ! isset( $_GET['emergency_token'] ) ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Emergency-login token; verified in constant time via hash_equals. Nonce is not applicable without a user session. / 緊急ログイン用トークンを定数時間比較 (hash_equals) で検証。ユーザーセッションが無いため nonce は適用できない。
	$provided_token = sanitize_text_field( wp_unslash( $_GET['emergency_token'] ) );
	if ( empty( $provided_token ) ) {
		return false;
	}

	// 保存されているトークンを取得
	$token_data = get_option( 'tbipac_emergency_token', array() );
	if ( empty( $token_data['token'] ) ) {
		return false;
	}

	// トークン比較（タイミング攻撃対策）
	if ( ! hash_equals( $token_data['token'], $provided_token ) ) {
		return false;
	}

	// 有効なトークン - バイパスCookieを設定（6時間有効）
	tbipac_ip_block_set_bypass_cookie();

	return true;
}

/**
 * 緊急バイパスCookieを設定
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_set_bypass_cookie() {
	$token_data = get_option( 'tbipac_emergency_token', array() );
	if ( empty( $token_data['token'] ) ) {
		return;
	}

	// トークンのハッシュをCookieに保存（トークン自体は保存しない）
	$bypass_hash = hash( 'sha256', $token_data['token'] . wp_salt( 'auth' ) );
	$expiration = time() + HOUR_IN_SECONDS; // 1時間

	// Cookie設定（HTTPOnlyでセキュア）
	setcookie(
		'tbipac_emergency_bypass',
		$bypass_hash,
		$expiration,
		COOKIEPATH,
		COOKIE_DOMAIN,
		is_ssl(),
		true // HTTPOnly
	);

	// 現在のリクエストでも使えるように$_COOKIEにも設定
	$_COOKIE['tbipac_emergency_bypass'] = $bypass_hash;

	// バイパス情報をオプションに保存（有効期限確認用）
	$bypass_data = get_option( 'tbipac_emergency_bypass_sessions', array() );
	$bypass_data[ $bypass_hash ] = array(
		'created_at' => time(),
		'expires_at' => $expiration,
		'ip'         => tbipac_ip_block_get_client_ip(),
	);
	update_option( 'tbipac_emergency_bypass_sessions', $bypass_data );
}

/**
 * 緊急バイパスCookieの検証
 *
 * @since 1.0.0
 * @return bool バイパスCookieが有効な場合true
 */
function tbipac_ip_block_check_bypass_cookie() {
	if ( ! isset( $_COOKIE['tbipac_emergency_bypass'] ) ) {
		return false;
	}

	$cookie_hash = sanitize_text_field( wp_unslash( $_COOKIE['tbipac_emergency_bypass'] ) );
	if ( empty( $cookie_hash ) ) {
		return false;
	}

	// バイパスセッション情報を確認（必須）
	$bypass_data = get_option( 'tbipac_emergency_bypass_sessions', array() );
	if ( ! isset( $bypass_data[ $cookie_hash ] ) ) {
		// セッション情報がない = 正規の緊急URLアクセスを経由していない
		return false;
	}

	// 有効期限を確認
	if ( $bypass_data[ $cookie_hash ]['expires_at'] < time() ) {
		// 期限切れ - Cookieを削除
		tbipac_ip_block_clear_bypass_cookie();
		return false;
	}

	// 保存されているトークンを取得して検証
	$token_data = get_option( 'tbipac_emergency_token', array() );
	if ( empty( $token_data['token'] ) ) {
		// トークンが無効化されている
		tbipac_ip_block_clear_bypass_cookie();
		return false;
	}

	// ハッシュを検証
	$expected_hash = hash( 'sha256', $token_data['token'] . wp_salt( 'auth' ) );
	if ( ! hash_equals( $expected_hash, $cookie_hash ) ) {
		// トークンが再発行されてハッシュが変わった場合
		tbipac_ip_block_clear_bypass_cookie();
		return false;
	}

	return true;
}

/**
 * 緊急バイパスCookieを削除
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_clear_bypass_cookie() {
	if ( isset( $_COOKIE['tbipac_emergency_bypass'] ) ) {
		$cookie_hash = sanitize_text_field( wp_unslash( $_COOKIE['tbipac_emergency_bypass'] ) );

		// セッション情報を削除
		$bypass_data = get_option( 'tbipac_emergency_bypass_sessions', array() );
		if ( isset( $bypass_data[ $cookie_hash ] ) ) {
			unset( $bypass_data[ $cookie_hash ] );
			update_option( 'tbipac_emergency_bypass_sessions', $bypass_data );
		}
	}

	// Cookieを削除
	setcookie(
		'tbipac_emergency_bypass',
		'',
		time() - 3600,
		COOKIEPATH,
		COOKIE_DOMAIN,
		is_ssl(),
		true
	);
	unset( $_COOKIE['tbipac_emergency_bypass'] );
}

/**
 * 緊急バイパスの残り時間を取得
 *
 * @since 1.0.0
 * @return int|false 残り秒数、無効な場合false
 */
function tbipac_ip_block_get_bypass_remaining_time() {
	if ( ! isset( $_COOKIE['tbipac_emergency_bypass'] ) ) {
		return false;
	}

	$cookie_hash = sanitize_text_field( wp_unslash( $_COOKIE['tbipac_emergency_bypass'] ) );
	$bypass_data = get_option( 'tbipac_emergency_bypass_sessions', array() );

	if ( ! isset( $bypass_data[ $cookie_hash ] ) ) {
		return false;
	}

	$remaining = $bypass_data[ $cookie_hash ]['expires_at'] - time();
	return $remaining > 0 ? $remaining : false;
}

/**
 * クライアントIPアドレスを取得
 *
 * @since 1.0.0
 * @return string IPアドレス
 */
function tbipac_ip_block_get_client_ip() {
	$settings = tbipac_ip_block_get_settings();
	$method = $settings['ip_detection_method'] ?? 'remote_addr';

	return tbipac_ip_block_get_client_ip_by_method( $method );
}

/**
 * 指定された方法でクライアントIPアドレスを取得
 *
 * 設定を参照せず、直接指定された方法でIPを取得する
 * プレビュー機能用
 *
 * @since 1.0.0
 * @param string $method IP検出方法（remote_addr|cf_connecting_ip|x_forwarded_for|x_real_ip）
 * @return string IPアドレス
 */
function tbipac_ip_block_get_client_ip_by_method( $method ) {
	$ip = '';

	// 指定された方法でIP取得
	switch ( $method ) {
		case 'x_forwarded_for':
			if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
				// 末尾を使う。末尾はサーバー直前の中継が書き足す値で、先頭はアクセス元が自由に書けるため
				$ip_list = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
				$ip = trim( end( $ip_list ) );
				if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
				}
			} else {
				$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
			}
			break;

		case 'cf_connecting_ip':
			if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
				if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
				}
			} else {
				$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
			}
			break;

		case 'x_real_ip':
			if ( ! empty( $_SERVER['HTTP_X_REAL_IP'] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REAL_IP'] ) );
				if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
				}
			} else {
				$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
			}
			break;

		case 'remote_addr':
		default:
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
			break;
	}

	/**
	 * 検出されたIPアドレスをフィルタリング
	 *
	 * テスト目的でIPアドレスを上書きするために使用可能
	 * 例: add_filter( 'tbipac_detected_ip', function( $ip ) { return '8.8.8.8'; } );
	 *
	 * @since 1.0.0
	 * @param string $ip 検出されたIPアドレス
	 * @param string $method 使用されたIP検出方法
	 */
	return apply_filters( 'tbipac_detected_ip', $ip, $method );
}

/**
 * ローカルIPアドレスかどうかを判定
 *
 * ローカルIP（127.0.0.1、::1、プライベートIP）は内部アクセスとして
 * WP-Cron、ヘルスチェック、ループバックリクエスト等で使用されるため
 * IP制限の対象外とする
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @return bool ローカルIPの場合true
 */
function tbipac_is_local_ip( $ip ) {
	// 有効なIPアドレスでなければfalse
	if ( filter_var( $ip, FILTER_VALIDATE_IP ) === false ) {
		return false;
	}

	// プライベートIPアドレス・予約済みIPアドレスをチェック
	// FILTER_FLAG_NO_PRIV_RANGE: プライベートIP（10.x.x.x, 172.16-31.x.x, 192.168.x.x, fc00::/7）
	// FILTER_FLAG_NO_RES_RANGE: 予約済みIP（127.x.x.x, ::1, 0.0.0.0/8, 169.254.x.x, 224.0.0.0/4 など）
	// これらに該当する場合、filter_var は false を返す
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
		return true;
	}

	return false;
}

/**
 * POSTログ記録をスキップすべきかどうか
 *
 * 管理者除外オプションが有効で、ログイン済み管理者の場合はスキップ。
 *
 * @since 1.0.0
 * @return bool スキップする場合true
 */
function tbipac_should_skip_post_log() {
	if ( (bool) get_option( 'tbipac_frontend_post_logging_exclude_admin', 1 ) ) {
		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * バックエンドアクセスチェック
 *
 * @since 1.0.0
 * @param string $client_ip クライアントIP
 * @return void
 */
function tbipac_ip_block_check_backend_access( $client_ip ) {
	// キャッシュをチェック
	$cached = tbipac_ip_block_get_judgment_cache( $client_ip, 'admin' );
	if ( false !== $cached ) {
		if ( strpos( $cached, 'block' ) === 0 ) {
			$cached_reason = strpos( $cached, ':' ) !== false ? substr( $cached, 6 ) : 'cached_block';
			$GLOBALS['tbipac_check_times']['admin_cached_block'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, $cached_reason, 'admin', true );
			tbipac_ip_block_block_access();
		}
		return; // 'allow' の場合はそのまま通過
	}

	$settings = tbipac_ip_block_get_settings();

	// ホワイトリスト/ブラックリスト判定は tbipac_ip_block_access_control() で実施済み

	// -------------------------------------------------------------------------
	// バックエンドIP制限（ホワイトリスト方式、ASN対応）
	// -------------------------------------------------------------------------
	if ( $settings['backend_ip_whitelist_enabled'] && ! empty( $settings['backend_ip_whitelist'] ) ) {
		// 許可リストに含まれていない場合はブロック
		if ( ! tbipac_ip_block_ip_in_list( $client_ip, $settings['backend_ip_whitelist'] ) ) {
			tbipac_ip_block_set_judgment_cache( $client_ip, 'admin', 'block:ip_not_allowed' );
			$GLOBALS['tbipac_check_times']['admin_ip_not_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, 'ip_not_allowed', 'admin' );
			tbipac_ip_block_block_access();
		}
		// IP制限を通過した場合、国コード制限はスキップ（IP制限が優先）
		tbipac_ip_block_set_judgment_cache( $client_ip, 'admin', 'allow' );
		return;
	}

	// -------------------------------------------------------------------------
	// 国コード制限
	// -------------------------------------------------------------------------
	// 国コード制限が無効な場合はスキップ
	if ( ! $settings['backend_country_restriction_enabled'] ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'admin', 'allow' );
		return;
	}

	$countries = $settings['backend_countries'];

	// 国コードが設定されていない場合はすべて許可
	if ( empty( $countries ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'admin', 'allow' );
		return;
	}

	// 国コード取得
	$geo_info = tbipac_get_geo_info( $client_ip, 'country' );
	$country_code = $geo_info['country_code'] ?? '';

	// 国コードが取得できない場合（ローカルIPなど）は許可
	if ( empty( $country_code ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'admin', 'allow' );
		return;
	}

	// ホワイトリスト方式: 指定国以外をブロック
	if ( ! in_array( $country_code, $countries, true ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'admin', 'block:country_not_allowed' );
		$GLOBALS['tbipac_check_times']['admin_country_not_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		tbipac_ip_block_log_access( $client_ip, 'country_not_allowed', 'admin' );
		tbipac_ip_block_block_access();
	}

	tbipac_ip_block_set_judgment_cache( $client_ip, 'admin', 'allow' );
}

/**
 * REST APIアクセスチェック（ユーザー情報・設定エンドポイント）
 *
 * rest_pre_dispatch フィルターで実行され、バックエンドと同様の制限を適用する。
 * URL の文字列ではなく、WordPress が実際に処理する経路で判定する。
 *
 * @since 1.0.0
 * @since 1.1.0 rest_api_init から rest_pre_dispatch に移動し、経路で判定するよう変更。
 * @param mixed           $result  他のフィルターによる応答（null なら未処理）
 * @param WP_REST_Server  $server  REST サーバー
 * @param WP_REST_Request $request リクエスト
 * @return mixed
 */
function tbipac_ip_block_check_rest_api_access( $result, $server, $request ) {
	if ( null !== $result ) {
		return $result;
	}

	// 開始時刻記録
	$GLOBALS['tbipac_current_start'] = microtime( true );

	$settings = tbipac_ip_block_get_settings();

	// REST API保護が無効な場合はスキップ
	if ( ! $settings['backend_enabled'] || ! $settings['backend_protect_rest_api'] ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_disabled'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return $result;
	}

	// 保護対象エンドポイントのチェック（/wp/v2/users 配下と /wp/v2/settings のみ）
	if ( ! tbipac_is_backend_rest_route( $request->get_route() ) ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_not_target'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return $result; // 保護対象外のエンドポイントはスキップ
	}

	$client_ip = tbipac_ip_block_get_client_ip();
	$judgment  = tbipac_ip_block_judge_rest_api_access( $client_ip, $settings );
	if ( null === $judgment ) {
		return $result;
	}

	// 直接のリクエストは従来どおりブロック（ここで終了）
	if ( tbipac_is_main_rest_request( $request ) ) {
		tbipac_ip_block_log_access( $client_ip, $judgment['reason'], 'rest_api', $judgment['cached'] );
		tbipac_ip_block_block_access();
		return $result;
	}

	// _embed 等の内部リクエストは、その部分だけをエラーに置き換えて元の応答は返す。
	// ログは 1 リクエストにつき 1 件だけ記録する
	static $tbipac_embed_logged = false;
	if ( ! $tbipac_embed_logged ) {
		$tbipac_embed_logged = true;
		tbipac_ip_block_log_access( $client_ip, $judgment['reason'], 'rest_api', $judgment['cached'] );
	}
	return new WP_Error(
		'rest_forbidden',
		__( 'Sorry, you are not allowed to view user information.', 'trustbrain-ip-access-control' ),
		array( 'status' => 403 )
	);
}

/**
 * REST APIアクセスの判定（ユーザー情報・設定エンドポイント）
 *
 * 管理画面と同様の規則（拒否IP・IP制限・国コード制限）で判定し、判定結果キャッシュを更新する。
 *
 * @since 1.1.0
 * @param string $client_ip クライアントIP
 * @param array  $settings  アクセス制御設定
 * @return array|null ブロックする場合 array( 'reason' => ブロック理由, 'cached' => キャッシュ由来か )、許可の場合 null
 */
function tbipac_ip_block_judge_rest_api_access( $client_ip, $settings ) {
	// バイパスCookieが有効な場合はスキップ
	if ( tbipac_ip_block_check_bypass_cookie() ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_bypass'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return null;
	}

	// ホワイトリストIPは許可
	if ( tbipac_ip_block_is_whitelisted_ip( $client_ip ) ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_whitelist'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return null;
	}

	// ブラックリストIPはブロック
	if ( tbipac_ip_block_is_blacklisted_ip( $client_ip ) ) {
		$GLOBALS['tbipac_check_times']['rest_api_blacklisted_ip'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return array(
			'reason' => 'blacklisted_ip',
			'cached' => false,
		);
	}

	// キャッシュをチェック
	$cached = tbipac_ip_block_get_judgment_cache( $client_ip, 'rest_api' );
	if ( false !== $cached ) {
		if ( strpos( $cached, 'block' ) === 0 ) {
			$cached_reason = strpos( $cached, ':' ) !== false ? substr( $cached, 6 ) : 'cached_block';
			$GLOBALS['tbipac_check_times']['rest_api_cached_block'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			return array(
				'reason' => $cached_reason,
				'cached' => true,
			);
		}
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_cache_allow'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return null; // 'allow' の場合はそのまま通過
	}

	// -------------------------------------------------------------------------
	// バックエンドIP制限（ホワイトリスト方式、ASN対応）
	// -------------------------------------------------------------------------
	if ( $settings['backend_ip_whitelist_enabled'] && ! empty( $settings['backend_ip_whitelist'] ) ) {
		// 許可リストに含まれていない場合はブロック
		if ( ! tbipac_ip_block_ip_in_list( $client_ip, $settings['backend_ip_whitelist'] ) ) {
			tbipac_ip_block_set_judgment_cache( $client_ip, 'rest_api', 'block:ip_not_allowed' );
			$GLOBALS['tbipac_check_times']['rest_api_ip_not_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			return array(
				'reason' => 'ip_not_allowed',
				'cached' => false,
			);
		}
		// IP制限を通過した場合、国コード制限はスキップ（IP制限が優先）
		tbipac_ip_block_set_judgment_cache( $client_ip, 'rest_api', 'allow' );
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_ip_whitelist_pass'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return null;
	}

	// -------------------------------------------------------------------------
	// 国コード制限
	// -------------------------------------------------------------------------
	// 国コード制限が無効な場合はスキップ
	if ( ! $settings['backend_country_restriction_enabled'] ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'rest_api', 'allow' );
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_country_disabled'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return null;
	}

	$countries = $settings['backend_countries'];

	// 国コードが設定されていない場合はすべて許可
	if ( empty( $countries ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'rest_api', 'allow' );
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_no_countries'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return null;
	}

	// 国コード取得
	$geo_info = tbipac_get_geo_info( $client_ip, 'country' );
	$country_code = $geo_info['country_code'] ?? '';

	// 国コードが取得できない場合（ローカルIPなど）は許可
	if ( empty( $country_code ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'rest_api', 'allow' );
		// 終了時処理
		$GLOBALS['tbipac_check_times']['rest_api_no_country_code'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return null;
	}

	// ホワイトリスト方式: 指定国以外をブロック
	if ( ! in_array( $country_code, $countries, true ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'rest_api', 'block:country_not_allowed' );
		$GLOBALS['tbipac_check_times']['rest_api_country_not_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return array(
			'reason' => 'country_not_allowed',
			'cached' => false,
		);
	}

	tbipac_ip_block_set_judgment_cache( $client_ip, 'rest_api', 'allow' );
	// 終了時処理
	$GLOBALS['tbipac_check_times']['rest_api_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
	return null;
}

/**
 * oEmbedアクセスチェック
 *
 * rest_api_initフックで実行され、oEmbedエンドポイントへのアクセスを制限
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_check_oembed_access() {
	// 開始時刻記録
	$GLOBALS['tbipac_current_start'] = microtime( true );

	// oEmbedエンドポイントのチェック（/wp-json/oembed/1.0/embed）
	$rest_route = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	if ( ! preg_match( '#/oembed/1\.0/embed#i', $rest_route ) ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times'][] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return; // oEmbedエンドポイント以外はスキップ
	}

	$settings = tbipac_ip_block_get_settings();

	// バイパスCookieが有効な場合はスキップ
	if ( tbipac_ip_block_check_bypass_cookie() ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times'][] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	$client_ip = tbipac_ip_block_get_client_ip();

	// ホワイトリストIPは許可
	if ( tbipac_ip_block_is_whitelisted_ip( $client_ip ) ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['oembed_whitelist'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	// ブラックリストIPはブロック
	if ( tbipac_ip_block_is_blacklisted_ip( $client_ip ) ) {
		$GLOBALS['tbipac_check_times']['oembed_blacklisted_ip'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		tbipac_ip_block_log_access( $client_ip, 'blacklisted_ip', 'oembed' );
		tbipac_ip_block_block_access();
	}

	// キャッシュをチェック
	$cached = tbipac_ip_block_get_judgment_cache( $client_ip, 'oembed' );
	if ( false !== $cached ) {
		if ( strpos( $cached, 'block' ) === 0 ) {
			$cached_reason = strpos( $cached, ':' ) !== false ? substr( $cached, 6 ) : 'cached_block';
			$GLOBALS['tbipac_check_times']['oembed_cached_block'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, $cached_reason, 'oembed', true );
			tbipac_ip_block_block_access();
		}
		// 終了時処理
		$GLOBALS['tbipac_check_times']['oembed_cache_allow'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return; // 'allow' の場合はそのまま通過
	}

	// -------------------------------------------------------------------------
	// フロントエンドIP制限（ブラックリスト方式、ASN対応）
	// -------------------------------------------------------------------------
	if ( $settings['frontend_ip_blacklist_enabled'] && ! empty( $settings['frontend_ip_blacklist'] ) ) {
		// 拒否リストに含まれている場合はブロック
		if ( tbipac_ip_block_ip_in_list( $client_ip, $settings['frontend_ip_blacklist'] ) ) {
			tbipac_ip_block_set_judgment_cache( $client_ip, 'oembed', 'block:blacklisted_ip' );
			$GLOBALS['tbipac_check_times']['oembed_ip_blacklisted'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, 'blacklisted_ip', 'oembed' );
			tbipac_ip_block_block_access();
		}
	}

	// -------------------------------------------------------------------------
	// 国コード制限
	// -------------------------------------------------------------------------
	if ( ! $settings['frontend_country_restriction_enabled'] ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'oembed', 'allow' );
		// 終了時処理
		$GLOBALS['tbipac_check_times']['oembed_country_disabled'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	// 国コードを取得
	$geo_info = tbipac_get_geo_info( $client_ip, 'country' );
	$country_code = $geo_info['country_code'] ?? '';
	$countries = $settings['frontend_countries'];

	// 国コードが取得できない場合は許可（安全側に倒す）
	if ( empty( $country_code ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'oembed', 'allow' );
		// 終了時処理
		$GLOBALS['tbipac_check_times']['oembed_no_country_code'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	// 許可リストにない場合はブロック
	if ( ! in_array( $country_code, $countries, true ) ) {
		tbipac_ip_block_set_judgment_cache( $client_ip, 'oembed', 'block:country_not_allowed' );
		$GLOBALS['tbipac_check_times']['oembed_country_not_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		tbipac_ip_block_log_access( $client_ip, 'country_not_allowed', 'oembed' );
		tbipac_ip_block_block_access();
	}

	tbipac_ip_block_set_judgment_cache( $client_ip, 'oembed', 'allow' );
	// 終了時処理
	$GLOBALS['tbipac_check_times']['oembed_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
}

/**
 * フロントエンド REST API アクセスチェック
 *
 * rest_api_init フックで実行され、CF7・WooCommerce 等のフロント REST エンドポイントに
 * フロントエンド拒否IP（CIDR/ASN）および国コード制限を適用する。
 *
 * oEmbed およびバックエンド扱いの REST（/wp/v2/users, /wp/v2/settings）は既存の
 * 専用ハンドラに委譲するためスキップする。
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_check_frontend_rest_access() {
	// 開始時刻記録
	$GLOBALS['tbipac_current_start'] = microtime( true );

	$settings = tbipac_ip_block_get_settings();

	$rest_route_path = tbipac_get_current_rest_route();

	// /wp/v2/users 配下と /wp/v2/settings は backend_protect_rest_api 設定の専管。一律スキップ。
	// 当該設定 ON 時は既存 tbipac_ip_block_check_rest_api_access が backend 規則で判定。
	// 当該設定 OFF 時はユーザーが意図的に保護を外しているため、フロント REST 制限も適用しない。
	if ( tbipac_is_backend_rest_route( $rest_route_path ) ) {
		$GLOBALS['tbipac_check_times']['frontend_rest_skip_backend'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}
	// oEmbed はスキップ（既存 check_oembed_access に委譲）
	if ( preg_match( '#/oembed/#i', $rest_route_path ) ) {
		$GLOBALS['tbipac_check_times']['frontend_rest_skip_oembed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	$client_ip = tbipac_ip_block_get_client_ip();

	// ホワイトリスト/ブラックリスト判定は tbipac_ip_block_access_control() で実施済み

	// キャッシュをチェック
	$cached = tbipac_ip_block_get_judgment_cache( $client_ip, 'frontend' );
	if ( false !== $cached ) {
		if ( strpos( $cached, 'block' ) === 0 ) {
			$cached_reason = strpos( $cached, ':' ) !== false ? substr( $cached, 6 ) : 'cached_block';
			$GLOBALS['tbipac_check_times']['frontend_rest_cached_block'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, $cached_reason, 'frontend', true );
			tbipac_ip_block_block_access();
		}
		// 'allow' の場合はそのまま通過
	} else {
		// 拒否IP（CIDR/ASN）+ 国コード制限を一括判定。ブロック時は内部で exit。
		tbipac_ip_block_check_frontend_restrictions_with_cache( $client_ip, 'frontend' );
	}

	// 通過時のみ POSTログ記録
	if ( $settings['frontend_post_logging_enabled']
		&& 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) )
		&& ! tbipac_should_skip_post_log() ) {
		tbipac_ip_block_log_access( $client_ip, 'post_request', 'frontend' );
	}

	// 終了時処理
	$GLOBALS['tbipac_check_times']['frontend_rest_allowed'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
}

/**
 * フロントエンドアクセスチェック（コメント・トラックバック用）
 *
 * plugins_loadedタイミングで実行される初期チェック
 * ページベースのブロックはtemplate_redirectで別途実行
 *
 * @since 1.0.0
 * @param string $client_ip クライアントIP
 * @return void
 */
function tbipac_ip_block_check_frontend_access( $client_ip ) {
	$settings = tbipac_ip_block_get_settings();
	$targets = $settings['frontend_protect_targets'];

	// コメント投稿のチェック
	global $pagenow;
	$is_comment_post = ( $pagenow === 'wp-comments-post.php' );

	// トラックバック判定（$pagenow または パーマリンク形式 /trackback/）
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$is_trackback = ( $pagenow === 'wp-trackback.php' ) || preg_match( '#/trackback/?$#', $request_uri );

	// コメント・トラックバック以外はtemplate_redirectで処理
	if ( ! $is_comment_post && ! $is_trackback ) {
		return;
	}

	// アクセス種別を決定
	$access_type = $is_comment_post ? 'comment' : 'trackback';

	// ホワイトリスト/ブラックリスト判定は tbipac_ip_block_access_control() で実施済み

	// コメント・トラックバックが保護対象でなければスキップ
	if ( $is_comment_post && ! in_array( 'comment', $targets, true ) ) {
		return;
	}
	if ( $is_trackback && ! in_array( 'trackback', $targets, true ) ) {
		return;
	}

	// キャッシュをチェック
	$cached = tbipac_ip_block_get_judgment_cache( $client_ip, $access_type );
	if ( false !== $cached ) {
		if ( strpos( $cached, 'block' ) === 0 ) {
			$cached_reason = strpos( $cached, ':' ) !== false ? substr( $cached, 6 ) : 'cached_block';
			$GLOBALS['tbipac_check_times'][ $access_type . '_cached_block' ] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, $cached_reason, $access_type, true );
			tbipac_ip_block_block_access();
		}
		return; // 'allow' の場合はそのまま通過
	}

	// 以下、コメント・トラックバックのブロック処理（制限対象にチェックがある場合のみ）
	tbipac_ip_block_check_frontend_restrictions_with_cache( $client_ip, $access_type );
}

/**
 * フロントエンドページアクセスチェック
 *
 * wpフックで実行され、
 * 保護対象の固定ページ・投稿タイプ・タクソノミーをブロック
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_check_frontend_page_access() {
	// 開始時刻記録
	$GLOBALS['tbipac_current_start'] = microtime( true );

	$settings = tbipac_ip_block_get_settings();
	$targets = $settings['frontend_protect_targets'];

	// targets が空でも「individual 未選択 = 全ページ保護」仕様（L1419-1425）に従って判定を継続する。

	$client_ip = tbipac_ip_block_get_client_ip();

	// ホワイトリスト/ブラックリスト判定は tbipac_ip_block_access_control() で実施済み

	// 現在のページが保護対象かチェック（キャッシュ利用）
	$protection_result = tbipac_ip_block_check_page_protection( $targets );
	$is_protected = $protection_result['is_protected'];

	// 保護対象でなければスキップ
	if ( ! $is_protected ) {
		// 終了時処理
		$GLOBALS['tbipac_check_times']['frontend_page_not_protected'] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return;
	}

	// アクセス種別を決定（個別指定 → restricted, 全ページ → frontend）
	$access_type = in_array( 'individual', $targets, true ) ? 'restricted' : 'frontend';

	// キャッシュをチェック
	$cached = tbipac_ip_block_get_judgment_cache( $client_ip, $access_type );
	if ( false !== $cached ) {
		if ( strpos( $cached, 'block' ) === 0 ) {
			$cached_reason = strpos( $cached, ':' ) !== false ? substr( $cached, 6 ) : 'cached_block';
			$GLOBALS['tbipac_check_times'][ $access_type . '_cached_block' ] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, $cached_reason, $access_type, true );
			tbipac_ip_block_block_access();
		}
		// 終了時処理
		$GLOBALS['tbipac_check_times'][ $access_type . '_cache_allow' ] = microtime( true ) - $GLOBALS['tbipac_current_start'];
		return; // 'allow' の場合はそのまま通過
	}

	// 以下、制限対象にチェックがある場合のみ実行
	tbipac_ip_block_check_frontend_restrictions_with_cache( $client_ip, $access_type );
	// 終了時処理
	$GLOBALS['tbipac_check_times'][ $access_type . '_checked' ] = microtime( true ) - $GLOBALS['tbipac_current_start'];
}

/**
 * ページの保護対象判定（キャッシュ対応）
 *
 * @since 1.0.0
 * @param array $targets 保護対象設定
 * @return array ['is_protected' => bool, 'reason' => string, 'target_key' => string]
 */
function tbipac_ip_block_check_page_protection( $targets ) {
	$target_key = '';

	// 「個別指定」が選択されていない場合はすべてのページを保護
	if ( ! in_array( 'individual', $targets, true ) ) {
		return array(
			'is_protected' => true,
			'reason'       => 'protected_all',
			'target_key'   => 'all',
		);
	}

	// 固定ページチェック（page:ID 形式）
	if ( is_page() ) {
		$page_id = get_queried_object_id();
		$target_key = 'page:' . $page_id;

		// キャッシュをチェック
		$cached = tbipac_ip_block_get_protection_cache( $target_key );
		if ( false !== $cached ) {
			return array(
				'is_protected' => ( 'restricted' === $cached ),
				'reason'       => 'protected_page',
				'target_key'   => $target_key,
			);
		}

		if ( in_array( $target_key, $targets, true ) ) {
			tbipac_ip_block_set_protection_cache( $target_key, 'restricted' );
			return array(
				'is_protected' => true,
				'reason'       => 'protected_page',
				'target_key'   => $target_key,
			);
		}
		tbipac_ip_block_set_protection_cache( $target_key, 'unrestricted' );
	}

	// 投稿タイプチェック（post_type:name 形式 - アーカイブ）
	if ( is_post_type_archive() ) {
		$post_type = get_query_var( 'post_type' );
		if ( is_array( $post_type ) ) {
			$post_type = reset( $post_type );
		}
		$target_key = 'post_type:' . $post_type;

		// キャッシュをチェック
		$cached = tbipac_ip_block_get_protection_cache( $target_key );
		if ( false !== $cached ) {
			return array(
				'is_protected' => ( 'restricted' === $cached ),
				'reason'       => 'protected_post_type',
				'target_key'   => $target_key,
			);
		}

		if ( in_array( $target_key, $targets, true ) ) {
			tbipac_ip_block_set_protection_cache( $target_key, 'restricted' );
			return array(
				'is_protected' => true,
				'reason'       => 'protected_post_type',
				'target_key'   => $target_key,
			);
		}
		tbipac_ip_block_set_protection_cache( $target_key, 'unrestricted' );
	}

	// 投稿タイプチェック（個別記事）
	if ( is_singular() && ! is_page() ) {
		$post_type = get_post_type();
		$target_key = 'post_type:' . $post_type;

		// キャッシュをチェック
		$cached = tbipac_ip_block_get_protection_cache( $target_key );
		if ( false !== $cached ) {
			return array(
				'is_protected' => ( 'restricted' === $cached ),
				'reason'       => 'protected_post_type',
				'target_key'   => $target_key,
			);
		}

		if ( in_array( $target_key, $targets, true ) ) {
			tbipac_ip_block_set_protection_cache( $target_key, 'restricted' );
			return array(
				'is_protected' => true,
				'reason'       => 'protected_post_type',
				'target_key'   => $target_key,
			);
		}
		tbipac_ip_block_set_protection_cache( $target_key, 'unrestricted' );
	}

	// タクソノミーアーカイブチェック（taxonomy:name 形式）
	if ( is_category() || is_tag() || is_tax() ) {
		$queried_object = get_queried_object();
		if ( $queried_object && isset( $queried_object->taxonomy ) ) {
			$target_key = 'taxonomy:' . $queried_object->taxonomy;

			// キャッシュをチェック
			$cached = tbipac_ip_block_get_protection_cache( $target_key );
			if ( false !== $cached ) {
				return array(
					'is_protected' => ( 'restricted' === $cached ),
					'reason'       => 'protected_taxonomy',
					'target_key'   => $target_key,
				);
			}

			if ( in_array( $target_key, $targets, true ) ) {
				tbipac_ip_block_set_protection_cache( $target_key, 'restricted' );
				return array(
					'is_protected' => true,
					'reason'       => 'protected_taxonomy',
					'target_key'   => $target_key,
				);
			}
			tbipac_ip_block_set_protection_cache( $target_key, 'unrestricted' );
		}
	}

	return array(
		'is_protected' => false,
		'reason'       => '',
		'target_key'   => $target_key,
	);
}

/**
 * フロントエンドのブロック判定（キャッシュ対応版）
 *
 * @since 1.0.0
 * @param string $client_ip クライアントIP
 * @param string $access_type アクセス種別（restricted|unrestricted|comment|trackback|oembed）
 * @return void
 */
function tbipac_ip_block_check_frontend_restrictions_with_cache( $client_ip, $access_type ) {
	$settings = tbipac_ip_block_get_settings();

	// フロントエンド用IPブラックリストチェック（ASN対応）
	if ( $settings['frontend_ip_blacklist_enabled'] && ! empty( $settings['frontend_ip_blacklist'] ) ) {
		if ( tbipac_ip_block_ip_in_list( $client_ip, $settings['frontend_ip_blacklist'] ) ) {
			tbipac_ip_block_set_judgment_cache( $client_ip, $access_type, 'block:blacklisted_ip' );
			$GLOBALS['tbipac_check_times'][ $access_type . '_blacklisted_ip' ] = microtime( true ) - $GLOBALS['tbipac_current_start'];
			tbipac_ip_block_log_access( $client_ip, 'blacklisted_ip', $access_type );
			tbipac_ip_block_block_access();
		}
	}

	// 国コード制限チェック
	if ( $settings['frontend_country_restriction_enabled'] ) {
		$countries = $settings['frontend_countries'];

		if ( ! empty( $countries ) ) {
			$geo_info = tbipac_get_geo_info( $client_ip, 'country' );
			$country_code = $geo_info['country_code'] ?? '';

			// 国コードが取得でき、許可リストにない場合はブロック
			if ( ! empty( $country_code ) && ! in_array( $country_code, $countries, true ) ) {
				/**
				 * フロントエンド国コード制限によるブロックをスキップするかフィルター
				 *
				 * ブロック対象と判定された後に実行されます。
				 * trueを返すとブロックをスキップしてアクセスを許可します。
				 *
				 * @since 1.2.0
				 * @param bool   $skip        スキップするか（デフォルト: false）
				 * @param string $client_ip   クライアントIPアドレス
				 * @param string $access_type アクセス種別
				 */
				if ( apply_filters( 'tbipac_skip_frontend_country_block', false, $client_ip, $access_type ) ) {
					tbipac_ip_block_set_judgment_cache( $client_ip, $access_type, 'allow' );
					return;
				}

				tbipac_ip_block_set_judgment_cache( $client_ip, $access_type, 'block:country_not_allowed' );
				$GLOBALS['tbipac_check_times'][ $access_type . '_country_not_allowed' ] = microtime( true ) - $GLOBALS['tbipac_current_start'];
				tbipac_ip_block_log_access( $client_ip, 'country_not_allowed', $access_type );
				tbipac_ip_block_block_access();
			}
		}
	}

	// ブロックされなかった場合は許可をキャッシュ
	tbipac_ip_block_set_judgment_cache( $client_ip, $access_type, 'allow' );
}

/**
 * IPがホワイトリストに含まれているかチェック（CIDR対応）
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @return bool
 */
function tbipac_ip_block_is_whitelisted_ip( $ip ) {
	$settings = tbipac_ip_block_get_settings();
	return tbipac_ip_block_ip_in_list( $ip, $settings['ip_whitelist'] );
}

/**
 * IPがブラックリストに含まれているかチェック（CIDR対応）
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @return bool
 */
function tbipac_ip_block_is_blacklisted_ip( $ip ) {
	$settings = tbipac_ip_block_get_settings();
	return tbipac_ip_block_ip_in_list( $ip, $settings['ip_blacklist'] );
}

/**
 * IPがリスト内に含まれているかチェック（CIDR・ASN対応）
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @param array  $list IP/CIDR/ASNリスト
 * @param array  $asn_info ASN情報（キャッシュ用、null の場合は内部で取得）
 * @return bool
 */
function tbipac_ip_block_ip_in_list( $ip, $list, $asn_info = null ) {
	if ( empty( $list ) ) {
		return false;
	}

	// ASNエントリがあるかチェック（コメントを除去して判定）
	$has_asn_entries = false;
	foreach ( $list as $entry ) {
		// コメント部分を除去（# 以降を無視）
		$entry_clean = trim( explode( '#', $entry, 2 )[0] );
		if ( preg_match( '/^AS\d+$/i', $entry_clean ) ) {
			$has_asn_entries = true;
			break;
		}
	}

	// ASNエントリがある場合のみASN情報を取得
	$client_asn = null;
	if ( $has_asn_entries ) {
		if ( $asn_info === null ) {
			$asn_info = tbipac_get_geo_info( $ip, 'asn' );
		}
		$client_asn = $asn_info['autonomous_system_number'] ?? null;
	}

	foreach ( $list as $entry ) {
		// コメント部分を除去（# 以降を無視）
		$entry_clean = trim( explode( '#', $entry, 2 )[0] );
		if ( empty( $entry_clean ) ) {
			continue;
		}

		// ASN表記の場合（AS12345 形式）
		if ( preg_match( '/^AS(\d+)$/i', $entry_clean, $matches ) ) {
			if ( $client_asn !== null && (int) $client_asn === (int) $matches[1] ) {
				return true;
			}
			continue;
		}

		// CIDR表記の場合
		if ( strpos( $entry_clean, '/' ) !== false ) {
			if ( tbipac_ip_block_ip_in_cidr( $ip, $entry_clean ) ) {
				return true;
			}
		} else {
			// 完全一致
			if ( $ip === $entry_clean ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * IPが指定された範囲内かチェック（単一IPまたはCIDR）
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @param string $range 単一IPまたはCIDR表記
 * @return bool
 */
function tbipac_ip_block_ip_in_range( $ip, $range ) {
	// コメント部分を除去（# 以降）
	$range_clean = trim( explode( '#', $range )[0] );
	if ( empty( $range_clean ) ) {
		return false;
	}

	// CIDR表記の場合
	if ( strpos( $range_clean, '/' ) !== false ) {
		return tbipac_ip_block_ip_in_cidr( $ip, $range_clean );
	}
	// 単一IP の場合は完全一致
	return $ip === $range_clean;
}

/**
 * IPがCIDR範囲内かチェック
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @param string $cidr CIDR表記 (例: 192.168.1.0/24)
 * @return bool
 */
function tbipac_ip_block_ip_in_cidr( $ip, $cidr ) {
	if ( strpos( $cidr, '/' ) === false ) {
		return false;
	}
	list( $subnet, $mask ) = explode( '/', $cidr, 2 );
	if ( ! ctype_digit( $mask ) ) {
		return false;
	}
	$mask = (int) $mask;

	// IPv4
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) &&
	     filter_var( $subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
		if ( $mask < 0 || $mask > 32 ) {
			return false;
		}
		$ip_long     = ip2long( $ip );
		$subnet_long = ip2long( $subnet );
		$mask_long   = ( 0 === $mask ) ? 0 : ( -1 << ( 32 - $mask ) );
		// 左右両方にマスクを適用 (subnet 側が末尾非ゼロでも正しく判定)
		return ( $ip_long & $mask_long ) === ( $subnet_long & $mask_long );
	}

	// IPv6
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) &&
	     filter_var( $subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		if ( $mask < 0 || $mask > 128 ) {
			return false;
		}
		$ip_bin     = inet_pton( $ip );
		$subnet_bin = inet_pton( $subnet );
		if ( false === $ip_bin || false === $subnet_bin ) {
			return false;
		}
		// 完全に一致すべきバイト数と、残りビット数を算出
		$full_bytes     = intdiv( $mask, 8 );
		$remaining_bits = $mask % 8;
		// 完全バイト部分を比較
		if ( $full_bytes > 0 && substr( $ip_bin, 0, $full_bytes ) !== substr( $subnet_bin, 0, $full_bytes ) ) {
			return false;
		}
		// 残りビット部分をマスク比較
		if ( $remaining_bits > 0 ) {
			$byte_mask = chr( ( 0xff << ( 8 - $remaining_bits ) ) & 0xff );
			return ( $ip_bin[ $full_bytes ] & $byte_mask ) === ( $subnet_bin[ $full_bytes ] & $byte_mask );
		}
		return true;
	}

	return false;
}

/**
 * アクセスログを記録
 *
 * @since 1.0.0
 * @param string      $ip_address IPアドレス
 * @param string|null $block_reason ブロック理由
 * @param string      $access_type アクセスタイプ (admin|rest_api|oembed|comment|trackback|restricted|frontend)
 * @return void
 */
function tbipac_ip_block_log_access( $ip_address, $block_reason = null, $access_type = 'frontend', $is_cached = false ) {
	$log_data = tbipac_build_access_log_data( $ip_address, $block_reason, $access_type, $is_cached );

	tbipac_access_logger_log_access( $log_data );

	/**
	 * アクセスログ記録後に実行されるアクション
	 *
	 * @since 1.1.0
	 * @param string      $ip_address  IPアドレス
	 * @param string|null $block_reason ブロック理由
	 * @param string      $access_type アクセス種別
	 * @param array       $log_data    記録されたログデータ
	 */
	do_action( 'tbipac_after_log_access', $ip_address, $block_reason, $access_type, $log_data );
}

/**
 * アクセスをブロック
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_block_access() {
	/**
	 * ブロック処理の実行前にフィルター
	 *
	 * trueを返すとデフォルトのブロック処理をスキップします（呼び出し側で代替処理を実行済みの場合）。
	 *
	 * @since 1.1.0
	 * @param bool|null $override nullでデフォルト処理続行、trueでスキップ
	 */
	$override = apply_filters( 'tbipac_before_block_access', null );
	if ( true === $override ) {
		return;
	}

	$settings = tbipac_ip_block_get_settings();
	$response_code = $settings['block_response_code'];
	$custom_message = $settings['block_message'];

	// レスポンスコード設定
	$code = ( $response_code === '404' ) ? 404 : 403;

	// メッセージ設定（カスタムメッセージは必須、デフォルト値は設定画面で保証）
	$message = ! empty( $custom_message ) ? $custom_message : 'Access Denied.';
	$title = ( $code === 404 ) ? '404 Not Found' : '403 Forbidden';

	// 早期タイミング（plugins_loaded等）でのブロックはシンプルなレスポンスで終了
	// wp_die()はWordPress内部で条件タグ（is_page等）を使用するためNoticeが発生する
	global $wp_query;
	if ( ! isset( $wp_query ) || ! $wp_query instanceof WP_Query ) {
		// HTTPキャッシュ制御ヘッダーを送信し、ブロック応答がキャッシュされないようにする
		// （wp_die() 経路は内部で nocache_headers() を呼ぶため、ここは早期タイミング専用）
		nocache_headers();
		http_response_code( $code );
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!DOCTYPE html><html><head><title>' . esc_html( $title ) . '</title></head>';
		echo '<body><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $message ) . '</p></body></html>';
		exit;
	}

	// 通常のタイミング（template_redirect等）ではwp_die()を使用
	wp_die(
		$message, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block message is set by administrators only (unfiltered_html capability). Consistent with WordPress core wp_die() usage. / ブロックメッセージは管理者のみ (unfiltered_html 権限) が設定。WordPress コアの wp_die() の慣例に整合。
		esc_html( $title ),
		array(
			'response'  => (int) $code,
			'back_link' => false,
		)
	);
}

/**
 * IPをブラックリストに追加
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @return bool
 */
function tbipac_ip_block_add_to_blacklist( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		return false;
	}

	$settings = tbipac_ip_block_get_settings();
	$blacklist = $settings['ip_blacklist'];

	if ( ! in_array( $ip, $blacklist, true ) ) {
		$blacklist[] = $ip;
		update_option( 'tbipac_ip_blacklist', $blacklist );
		// 設定キャッシュをクリア
		tbipac_ip_block_get_settings( true );
		return true;
	}

	return false;
}

/**
 * IPをブラックリストから削除
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @return bool
 */
function tbipac_ip_block_remove_from_blacklist( $ip ) {
	$settings = tbipac_ip_block_get_settings();
	$blacklist = $settings['ip_blacklist'];
	$key = array_search( $ip, $blacklist, true );

	if ( false !== $key ) {
		unset( $blacklist[ $key ] );
		$blacklist = array_values( $blacklist );
		update_option( 'tbipac_ip_blacklist', $blacklist );
		// 設定キャッシュをクリア
		tbipac_ip_block_get_settings( true );
		return true;
	}

	return false;
}

/**
 * ログアウト時に緊急バイパスCookieを削除
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_on_logout() {
	tbipac_ip_block_clear_bypass_cookie();
}
add_action( 'wp_logout', 'tbipac_ip_block_on_logout' );
