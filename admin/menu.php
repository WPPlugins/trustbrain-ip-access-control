<?php
/**
 * IP Access Control Admin Menu
 *
 * 管理画面メニュー構造
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 管理画面スタイルの読み込み
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_enqueue_admin_styles( $hook ) {
	// IP Access Controlの管理ページでのみCSSを読み込む
	if ( strpos( $hook, 'trustbrain-ip-access-control' ) === false ) {
		return;
	}

	wp_enqueue_style(
		'trustbrain-ip-access-control-admin-style',
		plugins_url( 'assets/admin-style.css', __FILE__ ),
		array(),
		tbipac_get_version()
	);

	// 統計ページでのみChart.jsとanalysis.js/cssを読み込む
	if ( strpos( $hook, 'trustbrain-ip-access-control-analysis' ) !== false ) {
		$version = tbipac_get_version();
		wp_enqueue_script(
			'chartjs',
			TBIPAC_PLUGIN_URL . 'admin/assets/chart.min.js',
			array(),
			'4.5.1',
			false
		);
		wp_enqueue_style(
			'trustbrain-ip-access-control-analysis',
			TBIPAC_PLUGIN_URL . 'admin/assets/analysis.css',
			array(),
			$version
		);
		wp_enqueue_script(
			'trustbrain-ip-access-control-analysis',
			TBIPAC_PLUGIN_URL . 'admin/assets/analysis.js',
			array( 'chartjs' ),
			$version,
			true
		);
		wp_localize_script(
			'trustbrain-ip-access-control-analysis',
			'tbipacAnalysis',
			array(
				'accessTrend'        => array(),
				'countryStats'       => array(),
				'accessTargetStats'  => array(),
				'hourlyStats'        => array(),
				'weekdayStats'       => array(),
				'i18n'               => array(
					'blockCount' => __( 'Block count', 'trustbrain-ip-access-control' ),
				),
			)
		);
	}

	// 設定ページ専用のCSS/JS
	$is_settings_page = (
		strpos( $hook, 'trustbrain-ip-access-control' ) !== false &&
		strpos( $hook, '-logs' ) === false &&
		strpos( $hook, '-analysis' ) === false &&
		strpos( $hook, '-maintenance' ) === false
	);
	if ( $is_settings_page ) {
		$version = tbipac_get_version();
		wp_enqueue_style(
			'trustbrain-ip-access-control-settings',
			TBIPAC_PLUGIN_URL . 'admin/assets/settings.css',
			array(),
			$version
		);
		wp_enqueue_script(
			'trustbrain-ip-access-control-settings',
			TBIPAC_PLUGIN_URL . 'admin/assets/settings.js',
			array( 'jquery' ),
			$version,
			true
		);
		wp_localize_script(
			'trustbrain-ip-access-control-settings',
			'tbipacSettings',
			array(
				'currentIp' => tbipac_ip_block_get_client_ip(),
				'adminEmail' => get_option( 'admin_email' ),
				'i18n' => array(
					'communicationError'    => __( 'A communication error occurred.', 'trustbrain-ip-access-control' ),
					'generalError'          => __( 'An error occurred.', 'trustbrain-ip-access-control' ),
					'emailSent'             => __( 'Email sent.', 'trustbrain-ip-access-control' ),
					'selectFile'            => __( 'Please select a file.', 'trustbrain-ip-access-control' ),
					'importing'             => __( 'Importing...', 'trustbrain-ip-access-control' ),
					'alreadyRegistered'     => __( 'This IP address is already registered.', 'trustbrain-ip-access-control' ),
					'added'                 => __( 'Added', 'trustbrain-ip-access-control' ),
					'copied'                => __( 'Copied', 'trustbrain-ip-access-control' ),
					'unsavedChanges'        => __( 'There are unsaved changes. Please save the settings first.', 'trustbrain-ip-access-control' ),
					'confirmRegenerate'     => __( 'Disable the current URL and issue a new one. Continue?', 'trustbrain-ip-access-control' ),
					'confirmRevoke'         => __( 'This will disable the emergency access URL. Continue?', 'trustbrain-ip-access-control' ),
					'enterEmail'            => __( 'Please enter an email address.', 'trustbrain-ip-access-control' ),
					'emailSendFailed'       => __( 'Failed to send email.', 'trustbrain-ip-access-control' ),
					'confirmReset'          => __( 'Initial settings will be applied to all settings. This operation cannot be undone. Continue?', 'trustbrain-ip-access-control' ),
					'applying'              => __( 'Applying...', 'trustbrain-ip-access-control' ),
					'resetFailed'           => __( 'Failed to apply initial settings.', 'trustbrain-ip-access-control' ),
					'warning'               => __( 'Note:', 'trustbrain-ip-access-control' ),
					'duplicateIps'          => __( 'The following IPs are in both the allow and deny lists (the allow list takes precedence):', 'trustbrain-ip-access-control' ),
					'invalidInputs'         => __( 'Invalid input value:', 'trustbrain-ip-access-control' ),
					'errInvalidIp'          => __( 'Invalid IP address', 'trustbrain-ip-access-control' ),
					'errInvalidIpOrAsn'     => __( 'Invalid IP address or ASN', 'trustbrain-ip-access-control' ),
					'errInvalidCountryCode' => __( 'Please enter a 2-letter country code', 'trustbrain-ip-access-control' ),
					'errInvalidInput'       => __( 'Invalid input value', 'trustbrain-ip-access-control' ),
					'saving'                => __( 'Saving...', 'trustbrain-ip-access-control' ),
					'saveFailed'            => __( 'Failed to save.', 'trustbrain-ip-access-control' ),
					'saveChanges'           => __( 'Save changes', 'trustbrain-ip-access-control' ),
					'confirmExport'         => __( 'There are unsaved changes. Export targets saved settings only. Continue?', 'trustbrain-ip-access-control' ),
					'unsavedLeaving'        => __( 'There are unsaved changes. Leave this page?', 'trustbrain-ip-access-control' ),
					'error'                 => __( 'Error', 'trustbrain-ip-access-control' ),
					'confirmClearBypass'    => __( 'Cancel the emergency bypass? After cancellation, IP restrictions will be applied.', 'trustbrain-ip-access-control' ),
					'clearing'              => __( 'Disabling...', 'trustbrain-ip-access-control' ),
					'clear'                 => __( 'Disable', 'trustbrain-ip-access-control' ),
					'bypassClearedBlocked'  => __( 'Bypass cancelled. Access will be blocked as IP restrictions are now applied.', 'trustbrain-ip-access-control' ),
				),
			)
		);
	}

	// メンテナンスページ専用のCSS/JS
	if ( strpos( $hook, 'trustbrain-ip-access-control-maintenance' ) !== false ) {
		$version = tbipac_get_version();
		wp_enqueue_style(
			'trustbrain-ip-access-control-maintenance',
			TBIPAC_PLUGIN_URL . 'admin/assets/maintenance.css',
			array(),
			$version
		);
		wp_enqueue_script(
			'trustbrain-ip-access-control-maintenance',
			TBIPAC_PLUGIN_URL . 'admin/assets/maintenance.js',
			array( 'jquery' ),
			$version,
			true
		);
		wp_localize_script(
			'trustbrain-ip-access-control-maintenance',
			'tbipacMaintenance',
			array(
				'unregisteredSchedules' => array(),
				'i18n' => array(
					'unregisteredSchedules' => __( 'There are unregistered schedules', 'trustbrain-ip-access-control' ),
					'confirmNavigate'       => __( 'Continue to navigate?', 'trustbrain-ip-access-control' ),
					'lastUpdated'           => __( 'Last updated:', 'trustbrain-ip-access-control' ),
					'geolite2Auto'          => __( 'GeoLite2 auto-update', 'trustbrain-ip-access-control' ),
					'logCleanup'            => __( 'Log cleanup', 'trustbrain-ip-access-control' ),
					'cacheCleanup'          => __( 'Cache cleanup', 'trustbrain-ip-access-control' ),
					'communicationError'   => __( 'A communication error occurred.', 'trustbrain-ip-access-control' ),
					'noJudgmentCache'       => __( 'No judgment cache.', 'trustbrain-ip-access-control' ),
				),
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'tbipac_enqueue_admin_styles' );

/**
 * IPブロック設定エクスポート処理
 *
 * admin_init フックで実行することで、HTMLが出力される前にheader()を送信可能
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_settings_export() {
	if ( ! isset( $_POST['tbipac_ip_block_export'] ) ) {
		return;
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// nonceチェック
	check_admin_referer( 'tbipac_ip_block_export', 'tbipac_ip_block_export_nonce' );

	$export_data = array(
		'export_type'                          => 'tbipac_ip_block',
		'version'                              => tbipac_get_version(),
		// IP許可/拒否リスト
		'ip_whitelist'                         => get_option( 'tbipac_ip_whitelist', array() ),
		'ip_blacklist'                         => get_option( 'tbipac_ip_blacklist', array() ),
		// 管理画面アクセス制限
		'backend_enabled'                      => get_option( 'tbipac_backend_enabled', 0 ),
		'backend_country_restriction_enabled'  => get_option( 'tbipac_backend_country_restriction_enabled', 1 ),
		'backend_country_mode'                 => get_option( 'tbipac_backend_country_mode', 'whitelist' ),
		'backend_countries'                    => get_option( 'tbipac_backend_countries', array() ),
		'backend_ip_whitelist_enabled'         => get_option( 'tbipac_backend_ip_whitelist_enabled', 0 ),
		'backend_ip_whitelist'                 => get_option( 'tbipac_backend_ip_whitelist', array() ),
		'backend_protect_xmlrpc'               => get_option( 'tbipac_backend_protect_xmlrpc', 0 ),
		'backend_protect_rest_api'             => get_option( 'tbipac_backend_protect_rest_api', 0 ),
		// ユーザー情報の保護
		'hide_user_info'                       => get_option( 'tbipac_hide_user_info', 0 ),
		// 管理者のアクセス制限
		'admin_ip_enabled'                     => get_option( 'tbipac_admin_ip_enabled', 0 ),
		'admin_ip_roles'                       => get_option( 'tbipac_admin_ip_roles', array( 'administrator' ) ),
		'admin_ip_country_restriction_enabled' => get_option( 'tbipac_admin_ip_country_restriction_enabled', 1 ),
		'admin_ip_countries'                   => get_option( 'tbipac_admin_ip_countries', array() ),
		'admin_ip_list_enabled'                => get_option( 'tbipac_admin_ip_list_enabled', 0 ),
		'admin_ip_list'                        => get_option( 'tbipac_admin_ip_list', array() ),
		// 公開ページアクセス制限
		'frontend_enabled'                     => get_option( 'tbipac_frontend_enabled', 0 ),
		'frontend_country_restriction_enabled' => get_option( 'tbipac_frontend_country_restriction_enabled', 1 ),
		'frontend_countries'                   => get_option( 'tbipac_frontend_countries', array() ),
		'frontend_ip_blacklist_enabled'        => get_option( 'tbipac_frontend_ip_blacklist_enabled', 0 ),
		'frontend_ip_blacklist'                => get_option( 'tbipac_frontend_ip_blacklist', array() ),
		'frontend_protect_targets'             => get_option( 'tbipac_frontend_protect_targets', array() ),
		'frontend_post_logging_enabled'        => get_option( 'tbipac_frontend_post_logging_enabled', 0 ),
		'frontend_post_logging_exclude_admin'  => get_option( 'tbipac_frontend_post_logging_exclude_admin', 1 ),
		// その他設定
		'block_response_code'                  => get_option( 'tbipac_block_response_code', '403' ),
		'block_message'                        => get_option( 'tbipac_block_message', 'Access Denied.' ),
		'ip_detection_method'                  => get_option( 'tbipac_ip_detection_method', 'remote_addr' ),
	);

	header( 'Content-Type: application/json' );
	header( 'Content-Disposition: attachment; filename="trustbrain-ip-access-control-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
	echo wp_json_encode( $export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
	exit;
}
add_action( 'admin_init', 'tbipac_ip_block_settings_export' );

/**
 * WordPressロケールから国コードを取得
 *
 * @since 1.0.0
 * @return string 国コード（2文字）または空文字
 */
function tbipac_get_country_from_locale() {
	$locale = get_locale();

	// ロケールに国コードが含まれている場合（例: en_US, de_DE, fr_FR）
	if ( strpos( $locale, '_' ) !== false ) {
		$parts = explode( '_', $locale );
		if ( isset( $parts[1] ) && preg_match( '/^[A-Z]{2}$/', $parts[1] ) ) {
			return $parts[1];
		}
	}

	// 言語コードのみの場合のマッピング（言語と国が1対1対応するもの）
	$language_to_country = array(
		'ja' => 'JP', // 日本語 → 日本
		'ko' => 'KR', // 韓国語 → 韓国
		'th' => 'TH', // タイ語 → タイ
		'vi' => 'VN', // ベトナム語 → ベトナム
		'id' => 'ID', // インドネシア語 → インドネシア
		'he' => 'IL', // ヘブライ語 → イスラエル
		'uk' => 'UA', // ウクライナ語 → ウクライナ
		'cs' => 'CZ', // チェコ語 → チェコ
		'el' => 'GR', // ギリシャ語 → ギリシャ
		'da' => 'DK', // デンマーク語 → デンマーク
		'sv' => 'SE', // スウェーデン語 → スウェーデン
		'nb' => 'NO', // ノルウェー語 → ノルウェー
		'fi' => 'FI', // フィンランド語 → フィンランド
	);

	$lang = substr( $locale, 0, 2 );
	return isset( $language_to_country[ $lang ] ) ? $language_to_country[ $lang ] : '';
}

/**
 * IPブロック設定に初期設定を適用（共通ロジック）
 *
 * @since 1.0.0
 * @return array デフォルト値の配列
 */
function tbipac_ip_block_do_reset() {
	// ベースとなる国コードを取得（IP優先、取得できない場合はロケールから補う）
	$base_country_code = '';

	// 1. 現在のIPアドレスから国コードを取得
	$client_ip = tbipac_ip_block_get_client_ip();
	$geo_info = tbipac_get_geo_info( $client_ip, 'country' );
	if ( ! empty( $geo_info['country_code'] ) ) {
		$base_country_code = $geo_info['country_code'];
	}

	// 2. IPから取得できなかった場合、WordPressロケールから補う
	if ( empty( $base_country_code ) ) {
		$locale_country = tbipac_get_country_from_locale();
		if ( ! empty( $locale_country ) ) {
			$base_country_code = $locale_country;
		}
	}

	// バックエンド許可国（取得した国コードのみ）
	$backend_countries = ! empty( $base_country_code ) ? array( $base_country_code ) : array();

	// フロントエンド許可国（取得した国コード + US:検索エンジンクローラー対策）
	$frontend_country_codes = array();
	if ( ! empty( $base_country_code ) ) {
		$frontend_country_codes[] = $base_country_code;
	}
	$frontend_country_codes[] = 'US';
	$frontend_countries = array_values( array_unique( $frontend_country_codes ) );

	$defaults = array(
		'ip_whitelist'                          => array(),
		'ip_blacklist'                          => array(),
		'backend_enabled'                       => 1,
		'backend_protect_xmlrpc'                => 0,
		'backend_country_mode'                  => 'whitelist',
		'backend_country_restriction_enabled'   => 1,
		'backend_countries'                     => $backend_countries,
		'backend_ip_whitelist_enabled'          => 0,
		'backend_ip_whitelist'                  => array(),
		'backend_protect_rest_api'              => 1,
		'hide_user_info'                        => 0,
		'admin_ip_enabled'                      => 0,
		'admin_ip_roles'                        => array( 'administrator' ),
		'admin_ip_country_restriction_enabled'  => 1,
		'admin_ip_countries'                    => $backend_countries,
		'admin_ip_list_enabled'                 => 0,
		'admin_ip_list'                         => array(),
		'frontend_enabled'                      => 1,
		'frontend_protect_targets'              => array( 'comment', 'trackback', 'oembed', 'rest_api' ),
		'frontend_country_restriction_enabled'  => 1,
		'frontend_countries'                    => $frontend_countries,
		'frontend_ip_blacklist_enabled'         => 0,
		'frontend_ip_blacklist'                 => array(),
		'frontend_post_logging_enabled'         => 0,
		'frontend_post_logging_exclude_admin'   => 1,
		'block_response_code'                   => '403',
		'block_message'                         => 'Access Denied.',
		'ip_detection_method'                   => 'remote_addr',
	);

	update_option( 'tbipac_ip_whitelist', $defaults['ip_whitelist'] );
	update_option( 'tbipac_ip_blacklist', $defaults['ip_blacklist'] );
	update_option( 'tbipac_backend_enabled', $defaults['backend_enabled'] );
	update_option( 'tbipac_backend_protect_xmlrpc', $defaults['backend_protect_xmlrpc'] );
	update_option( 'tbipac_backend_country_mode', $defaults['backend_country_mode'] );
	update_option( 'tbipac_backend_country_restriction_enabled', $defaults['backend_country_restriction_enabled'] );
	update_option( 'tbipac_backend_countries', $defaults['backend_countries'] );
	update_option( 'tbipac_backend_ip_whitelist_enabled', $defaults['backend_ip_whitelist_enabled'] );
	update_option( 'tbipac_backend_ip_whitelist', $defaults['backend_ip_whitelist'] );
	update_option( 'tbipac_backend_protect_rest_api', $defaults['backend_protect_rest_api'] );
	update_option( 'tbipac_hide_user_info', $defaults['hide_user_info'] );
	update_option( 'tbipac_admin_ip_enabled', $defaults['admin_ip_enabled'] );
	update_option( 'tbipac_admin_ip_roles', $defaults['admin_ip_roles'] );
	update_option( 'tbipac_admin_ip_country_restriction_enabled', $defaults['admin_ip_country_restriction_enabled'] );
	update_option( 'tbipac_admin_ip_countries', $defaults['admin_ip_countries'] );
	update_option( 'tbipac_admin_ip_list_enabled', $defaults['admin_ip_list_enabled'] );
	update_option( 'tbipac_admin_ip_list', $defaults['admin_ip_list'] );
	update_option( 'tbipac_frontend_enabled', $defaults['frontend_enabled'] );
	update_option( 'tbipac_frontend_protect_targets', $defaults['frontend_protect_targets'] );
	update_option( 'tbipac_frontend_country_restriction_enabled', $defaults['frontend_country_restriction_enabled'] );
	update_option( 'tbipac_frontend_countries', $defaults['frontend_countries'] );
	update_option( 'tbipac_frontend_blocked_countries', array() );
	update_option( 'tbipac_frontend_ip_blacklist_enabled', $defaults['frontend_ip_blacklist_enabled'] );
	update_option( 'tbipac_frontend_ip_blacklist', $defaults['frontend_ip_blacklist'] );
	update_option( 'tbipac_frontend_post_logging_enabled', $defaults['frontend_post_logging_enabled'] );
	update_option( 'tbipac_frontend_post_logging_exclude_admin', $defaults['frontend_post_logging_exclude_admin'] );
	update_option( 'tbipac_block_response_code', $defaults['block_response_code'] );
	update_option( 'tbipac_block_message', $defaults['block_message'] );
	update_option( 'tbipac_ip_detection_method', $defaults['ip_detection_method'] );

	tbipac_ip_block_get_settings( true );

	// 判定結果キャッシュと公開ページ制限対象キャッシュをクリア
	tbipac_ip_block_clear_all_cache();

	return $defaults;
}

/**
 * IPブロック初期設定適用処理（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_settings_reset_ajax() {
	if ( ! check_ajax_referer( 'tbipac_ip_block_reset', 'tbipac_ip_block_reset_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	$defaults = tbipac_ip_block_do_reset();

	wp_send_json_success( array(
		'message'  => __( 'Initial settings applied.', 'trustbrain-ip-access-control' ),
		'defaults' => array(
			'ip_whitelist'                         => implode( "\n", $defaults['ip_whitelist'] ),
			'ip_blacklist'                         => implode( "\n", $defaults['ip_blacklist'] ),
			'backend_enabled'                      => $defaults['backend_enabled'],
			'backend_protect_xmlrpc'               => $defaults['backend_protect_xmlrpc'],
			'backend_protect_rest_api'             => $defaults['backend_protect_rest_api'],
			'hide_user_info'                       => $defaults['hide_user_info'],
			'admin_ip_enabled'                     => $defaults['admin_ip_enabled'],
			'admin_ip_roles'                       => $defaults['admin_ip_roles'],
			'admin_ip_country_restriction_enabled' => $defaults['admin_ip_country_restriction_enabled'],
			'admin_ip_countries'                   => implode( ', ', $defaults['admin_ip_countries'] ),
			'admin_ip_list_enabled'                => $defaults['admin_ip_list_enabled'],
			'admin_ip_list'                        => implode( "\n", $defaults['admin_ip_list'] ),
			'backend_country_restriction_enabled'  => ! empty( $defaults['backend_countries'] ) ? 1 : 0,
			'backend_country_mode'                 => $defaults['backend_country_mode'],
			'backend_countries'                    => implode( ', ', $defaults['backend_countries'] ),
			'backend_ip_whitelist_enabled'         => $defaults['backend_ip_whitelist_enabled'],
			'backend_ip_whitelist'                 => implode( "\n", $defaults['backend_ip_whitelist'] ),
			'frontend_enabled'                     => $defaults['frontend_enabled'],
			'frontend_protect_targets'             => $defaults['frontend_protect_targets'],
			'frontend_country_restriction_enabled' => ! empty( $defaults['frontend_countries'] ) ? 1 : 0,
			'frontend_countries'                   => implode( ', ', $defaults['frontend_countries'] ),
			'frontend_ip_blacklist_enabled'        => $defaults['frontend_ip_blacklist_enabled'],
			'frontend_ip_blacklist'                => implode( "\n", $defaults['frontend_ip_blacklist'] ),
			'frontend_post_logging_enabled'         => $defaults['frontend_post_logging_enabled'],
			'frontend_post_logging_exclude_admin'   => $defaults['frontend_post_logging_exclude_admin'],
			'block_response_code'                  => $defaults['block_response_code'],
			'block_message'                        => $defaults['block_message'],
			'ip_detection_method'                  => $defaults['ip_detection_method'],
		),
	) );
}
add_action( 'wp_ajax_tbipac_ip_block_reset', 'tbipac_ip_block_settings_reset_ajax' );

/**
 * IP/CIDR/ASN リストのバリデーション（共通処理）
 *
 * @since 1.0.0
 * @param string $input 入力テキスト（改行区切り）
 * @return array ['entries' => 有効なエントリ配列, 'errors' => エラーエントリ配列]
 */
function tbipac_validate_ip_list( $input ) {
	$entries = array();
	$errors = array();
	$seen = array(); // 重複チェック用

	if ( empty( $input ) ) {
		return array( 'entries' => $entries, 'errors' => $errors );
	}

	// 入力は呼び出し側で sanitize_textarea_field 済（境界でサニタイズ）
	$lines = explode( "\n", $input );
	foreach ( $lines as $line ) {
		$line = trim( $line );
		// コメントのみの行、または空行はスキップ
		if ( empty( $line ) || $line[0] === '#' ) {
			continue;
		}
		// コメント部分を除去してエントリ部分を取得（バリデーション用）
		$entry = trim( explode( '#', $line, 2 )[0] );
		if ( empty( $entry ) ) {
			continue;
		}
		// ASN形式（AS12345）のチェック
		$entry_key = strtoupper( $entry ); // 重複チェック用（ASNは大文字統一）
		if ( preg_match( '/^AS\d+$/i', $entry ) ) {
			if ( ! in_array( $entry_key, $seen, true ) ) {
				$seen[] = $entry_key;
				// ASNは大文字に正規化してコメントを付け直す
				$raw_comment = isset( explode( '#', $line, 2 )[1] ) ? '#' . explode( '#', $line, 2 )[1] : '';
				$safe_comment = $raw_comment ? ' ' . sanitize_text_field( $raw_comment ) : '';
				$entries[] = strtoupper( $entry ) . $safe_comment;
			}
		} elseif ( filter_var( $entry, FILTER_VALIDATE_IP ) ) {
			// 単独 IP（IPv4 / IPv6 両対応）
			if ( ! in_array( $entry, $seen, true ) ) {
				$seen[] = $entry;
				// コメント付きの行を改めてサニタイズして保存（コメント部分の安全性を担保）
				$entries[] = sanitize_text_field( $line );
			}
		} elseif ( strpos( $entry, '/' ) !== false ) {
			// CIDR (IPv4: 0-32, IPv6: 0-128)
			$cidr_parts = explode( '/', $entry, 2 );
			if ( count( $cidr_parts ) === 2 && ctype_digit( $cidr_parts[1] ) ) {
				$cidr_ip     = $cidr_parts[0];
				$cidr_prefix = (int) $cidr_parts[1];
				$is_ipv4 = (bool) filter_var( $cidr_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 );
				$is_ipv6 = (bool) filter_var( $cidr_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 );
				if ( ( $is_ipv4 && $cidr_prefix >= 0 && $cidr_prefix <= 32 ) ||
					 ( $is_ipv6 && $cidr_prefix >= 0 && $cidr_prefix <= 128 ) ) {
					if ( ! in_array( $entry, $seen, true ) ) {
						$seen[] = $entry;
						$entries[] = sanitize_text_field( $line );
					}
				} else {
					$errors[] = $entry;
				}
			} else {
				$errors[] = $entry;
			}
		} else {
			$errors[] = $entry;
		}
	}

	return array( 'entries' => $entries, 'errors' => $errors );
}

/**
 * IPブロック設定保存処理（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_settings_save_ajax() {
	// nonceチェック
	if ( ! check_ajax_referer( 'tbipac_ip_block_settings', 'tbipac_ip_block_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	// バリデーションエラーを収集
	$validation_errors = array();

	// 共通ルール: IPホワイトリスト バリデーション（ASN・コメント対応）
	$ip_whitelist_result = tbipac_validate_ip_list( sanitize_textarea_field( wp_unslash( $_POST['ip_whitelist'] ?? '' ) ) );
	$ip_whitelist = $ip_whitelist_result['entries'];
	if ( ! empty( $ip_whitelist_result['errors'] ) ) {
		$validation_errors['ip_whitelist'] = array(
			'type'   => 'invalid_ip',
			'values' => $ip_whitelist_result['errors'],
		);
	}

	// 共通ルール: IPブラックリスト バリデーション（ASN・コメント対応）
	$ip_blacklist_result = tbipac_validate_ip_list( sanitize_textarea_field( wp_unslash( $_POST['ip_blacklist'] ?? '' ) ) );
	$ip_blacklist = $ip_blacklist_result['entries'];
	if ( ! empty( $ip_blacklist_result['errors'] ) ) {
		$validation_errors['ip_blacklist'] = array(
			'type'   => 'invalid_ip_or_asn',
			'values' => $ip_blacklist_result['errors'],
		);
	}

	// バックエンド国コード バリデーション
	$backend_countries = array();
	$backend_countries_errors = array();
	if ( ! empty( $_POST['backend_countries'] ) ) {
		$countries = explode( ',', sanitize_text_field( wp_unslash( $_POST['backend_countries'] ) ) );
		foreach ( $countries as $country ) {
			$country = trim( strtoupper( $country ) );
			if ( empty( $country ) ) {
				continue;
			}
			if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$backend_countries[] = $country;
			} else {
				$backend_countries_errors[] = $country;
			}
		}
	}
	if ( ! empty( $backend_countries_errors ) ) {
		$validation_errors['backend_countries'] = array(
			'type'   => 'invalid_country_code',
			'values' => $backend_countries_errors,
		);
	}

	// フロントエンド国コード バリデーション
	$frontend_countries = array();
	$frontend_countries_errors = array();
	if ( ! empty( $_POST['frontend_countries'] ) ) {
		$countries = explode( ',', sanitize_text_field( wp_unslash( $_POST['frontend_countries'] ) ) );
		foreach ( $countries as $country ) {
			$country = trim( strtoupper( $country ) );
			if ( empty( $country ) ) {
				continue;
			}
			if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$frontend_countries[] = $country;
			} else {
				$frontend_countries_errors[] = $country;
			}
		}
	}
	if ( ! empty( $frontend_countries_errors ) ) {
		$validation_errors['frontend_countries'] = array(
			'type'   => 'invalid_country_code',
			'values' => $frontend_countries_errors,
		);
	}

	// フロントエンド拒否IP バリデーション（ASN・コメント対応）
	$frontend_ip_blacklist_result = tbipac_validate_ip_list( sanitize_textarea_field( wp_unslash( $_POST['frontend_ip_blacklist'] ?? '' ) ) );
	$frontend_ip_blacklist = $frontend_ip_blacklist_result['entries'];
	if ( ! empty( $frontend_ip_blacklist_result['errors'] ) ) {
		$validation_errors['frontend_ip_blacklist'] = array(
			'type'   => 'invalid_ip',
			'values' => $frontend_ip_blacklist_result['errors'],
		);
	}

	// バックエンドIP制限（ホワイトリスト）バリデーション（ASN・コメント対応）
	$backend_ip_whitelist_result = tbipac_validate_ip_list( sanitize_textarea_field( wp_unslash( $_POST['backend_ip_whitelist'] ?? '' ) ) );
	$backend_ip_whitelist = $backend_ip_whitelist_result['entries'];
	if ( ! empty( $backend_ip_whitelist_result['errors'] ) ) {
		$validation_errors['backend_ip_whitelist'] = array(
			'type'   => 'invalid_ip',
			'values' => $backend_ip_whitelist_result['errors'],
		);
	}

	// 応答コードバリデーション (403/404 のみ許可)
	$block_response_code = sanitize_text_field( wp_unslash( $_POST['block_response_code'] ?? '403' ) );
	if ( ! in_array( $block_response_code, array( '403', '404' ), true ) ) {
		$validation_errors['block_response_code'] = array(
			'type'   => 'invalid_value',
			'values' => array( $block_response_code ),
		);
	}

	// IP検出方法バリデーション (ホワイトリスト)
	$ip_detection_method = sanitize_text_field( wp_unslash( $_POST['ip_detection_method'] ?? 'remote_addr' ) );
	if ( ! in_array( $ip_detection_method, array( 'remote_addr', 'cf_connecting_ip', 'x_forwarded_for', 'x_real_ip' ), true ) ) {
		$validation_errors['ip_detection_method'] = array(
			'type'   => 'invalid_value',
			'values' => array( $ip_detection_method ),
		);
	}

	// 国コード制限モードバリデーション (whitelist/blacklist のみ)
	$backend_country_mode = sanitize_text_field( wp_unslash( $_POST['backend_country_mode'] ?? 'whitelist' ) );
	if ( ! in_array( $backend_country_mode, array( 'whitelist', 'blacklist' ), true ) ) {
		$validation_errors['backend_country_mode'] = array(
			'type'   => 'invalid_value',
			'values' => array( $backend_country_mode ),
		);
	}

	// フロントエンド保護対象バリデーション (page/post_type/taxonomy/固定値)
	$frontend_protect_targets_validated = array();
	$frontend_protect_targets_invalid   = array();
	if ( isset( $_POST['frontend_protect_targets'] ) && is_array( $_POST['frontend_protect_targets'] ) ) {
		$raw_targets = array_map( 'sanitize_text_field', wp_unslash( $_POST['frontend_protect_targets'] ) );
		$existing_pages = get_pages( array( 'post_status' => 'publish' ) );
		$existing_page_ids = array_map( function( $p ) { return $p->ID; }, $existing_pages );
		$existing_post_types = get_post_types( array( 'public' => true ), 'names' );
		$existing_taxonomies = get_taxonomies( array( 'public' => true ), 'names' );

		foreach ( $raw_targets as $target ) {
			if ( in_array( $target, array( 'individual', 'comment', 'trackback', 'oembed', 'rest_api' ), true ) ) {
				$frontend_protect_targets_validated[] = $target;
			} elseif ( preg_match( '/^page:(\d+)$/', $target, $matches ) ) {
				if ( in_array( (int) $matches[1], $existing_page_ids, true ) ) {
					$frontend_protect_targets_validated[] = $target;
				} else {
					$frontend_protect_targets_invalid[] = $target;
				}
			} elseif ( preg_match( '/^post_type:([^:]+)$/', $target, $matches ) ) {
				if ( in_array( $matches[1], $existing_post_types, true ) ) {
					$frontend_protect_targets_validated[] = $target;
				} else {
					$frontend_protect_targets_invalid[] = $target;
				}
			} elseif ( preg_match( '/^taxonomy:([^:]+)$/', $target, $matches ) ) {
				if ( in_array( $matches[1], $existing_taxonomies, true ) ) {
					$frontend_protect_targets_validated[] = $target;
				} else {
					$frontend_protect_targets_invalid[] = $target;
				}
			} else {
				$frontend_protect_targets_invalid[] = $target;
			}
		}
	}
	if ( ! empty( $frontend_protect_targets_invalid ) ) {
		$validation_errors['frontend_protect_targets'] = array(
			'type'   => 'invalid_value',
			'values' => $frontend_protect_targets_invalid,
		);
	}

	// 遮断メッセージ文字数バリデーション (1000 文字以内)
	$block_message = sanitize_text_field( wp_unslash( $_POST['block_message'] ?? 'Access Denied.' ) );
	if ( strlen( $block_message ) > 1000 ) {
		$validation_errors['block_message'] = array(
			'type'   => 'too_long',
			'values' => array( substr( $block_message, 0, 100 ) . '...' ),
		);
	}

	// 管理者のアクセス制限: 許可する国コード バリデーション
	$admin_ip_countries        = array();
	$admin_ip_countries_errors = array();
	if ( ! empty( $_POST['admin_ip_countries'] ) ) {
		$countries = explode( ',', sanitize_text_field( wp_unslash( $_POST['admin_ip_countries'] ) ) );
		foreach ( $countries as $country ) {
			$country = trim( strtoupper( $country ) );
			if ( empty( $country ) ) {
				continue;
			}
			if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$admin_ip_countries[] = $country;
			} else {
				$admin_ip_countries_errors[] = $country;
			}
		}
	}
	if ( ! empty( $admin_ip_countries_errors ) ) {
		$validation_errors['admin_ip_countries'] = array(
			'type'   => 'invalid_country_code',
			'values' => $admin_ip_countries_errors,
		);
	}

	// 管理者のアクセス制限: 許可する IP バリデーション（ASN・コメント対応）
	$admin_ip_list_result = tbipac_validate_ip_list( sanitize_textarea_field( wp_unslash( $_POST['admin_ip_list'] ?? '' ) ) );
	$admin_ip_list        = $admin_ip_list_result['entries'];
	if ( ! empty( $admin_ip_list_result['errors'] ) ) {
		$validation_errors['admin_ip_list'] = array(
			'type'   => 'invalid_ip',
			'values' => $admin_ip_list_result['errors'],
		);
	}

	// 管理者のアクセス制限: 対象のロール（存在するロールのみ）
	$admin_ip_roles = array();
	if ( isset( $_POST['admin_ip_roles'] ) && is_array( $_POST['admin_ip_roles'] ) ) {
		$existing_roles = array_keys( wp_roles()->roles );
		foreach ( array_map( 'sanitize_key', wp_unslash( $_POST['admin_ip_roles'] ) ) as $role ) {
			if ( in_array( $role, $existing_roles, true ) ) {
				$admin_ip_roles[] = $role;
			}
		}
	}

	// バリデーションエラーがあれば保存せずにエラーを返す
	if ( ! empty( $validation_errors ) ) {
		wp_send_json_error( array(
			'message'           => __( 'There is a problem with your input. Please correct it.', 'trustbrain-ip-access-control' ),
			'validation_errors' => $validation_errors,
		) );
	}

	// 管理者のアクセス制限を有効にして保存する場合、操作している本人が締め出されないか確かめる
	$admin_ip_enabled = isset( $_POST['admin_ip_enabled'] ) ? 1 : 0;
	if ( $admin_ip_enabled ) {
		$admin_ip_check_settings = array(
			'admin_ip_roles'                     => $admin_ip_roles,
			'admin_ip_country_restriction_enabled' => isset( $_POST['admin_ip_country_restriction_enabled'] ),
			'admin_ip_countries'                   => $admin_ip_countries,
			'admin_ip_list_enabled'                => isset( $_POST['admin_ip_list_enabled'] ),
			'admin_ip_list'                        => $admin_ip_list,
		);
		$admin_ip_current_ip = tbipac_ip_block_get_client_ip();
		if ( tbipac_admin_ip_is_target_user( wp_get_current_user(), $admin_ip_check_settings )
			&& ! tbipac_admin_ip_is_allowed( $admin_ip_current_ip, $admin_ip_check_settings ) ) {
			wp_send_json_error( array(
				'message' => sprintf(
					/* translators: %s: current IP address */
					__( 'Your current IP address (%s) is not allowed by "Administrator access control". If you save as is, you will not be able to log in. Allow it before saving.', 'trustbrain-ip-access-control' ),
					$admin_ip_current_ip
				),
			) );
		}
	}

	// バリデーション通過: 保存処理
	update_option( 'tbipac_ip_whitelist', $ip_whitelist );
	update_option( 'tbipac_ip_blacklist', $ip_blacklist );
	update_option( 'tbipac_backend_enabled', isset( $_POST['backend_enabled'] ) ? 1 : 0 );
	update_option( 'tbipac_backend_protect_xmlrpc', isset( $_POST['backend_protect_xmlrpc'] ) ? 1 : 0 );
	update_option( 'tbipac_backend_country_mode', $backend_country_mode );
	// バックエンド国コード制限の有効/無効を保存
	update_option( 'tbipac_backend_country_restriction_enabled', isset( $_POST['backend_country_restriction_enabled'] ) ? 1 : 0 );
	// 国コードは常に保存（チェックボックスの状態に関わらず）
	update_option( 'tbipac_backend_countries', $backend_countries );

	// バックエンドIP制限の保存（バリデーション済みの $backend_ip_whitelist を使用）
	update_option( 'tbipac_backend_ip_whitelist_enabled', isset( $_POST['backend_ip_whitelist_enabled'] ) ? 1 : 0 );
	update_option( 'tbipac_backend_ip_whitelist', $backend_ip_whitelist );

	// REST API保護の保存
	update_option( 'tbipac_backend_protect_rest_api', isset( $_POST['backend_protect_rest_api'] ) ? 1 : 0 );

	// ユーザー情報の保護の保存
	update_option( 'tbipac_hide_user_info', isset( $_POST['hide_user_info'] ) ? 1 : 0 );

	// 管理者のアクセス制限の保存
	update_option( 'tbipac_admin_ip_enabled', $admin_ip_enabled );
	update_option( 'tbipac_admin_ip_roles', $admin_ip_roles );
	update_option( 'tbipac_admin_ip_country_restriction_enabled', isset( $_POST['admin_ip_country_restriction_enabled'] ) ? 1 : 0 );
	update_option( 'tbipac_admin_ip_countries', $admin_ip_countries );
	update_option( 'tbipac_admin_ip_list_enabled', isset( $_POST['admin_ip_list_enabled'] ) ? 1 : 0 );
	update_option( 'tbipac_admin_ip_list', $admin_ip_list );

	update_option( 'tbipac_frontend_enabled', isset( $_POST['frontend_enabled'] ) ? 1 : 0 );

	// フロントエンド保護対象の保存（バリデーション済みの値を使用）
	update_option( 'tbipac_frontend_protect_targets', $frontend_protect_targets_validated );

	// 国コード制限の有効/無効を保存
	update_option( 'tbipac_frontend_country_restriction_enabled', isset( $_POST['frontend_country_restriction_enabled'] ) ? 1 : 0 );
	// 国コードは常に保存（チェックボックスの状態に関わらず）
	update_option( 'tbipac_frontend_countries', $frontend_countries );
	update_option( 'tbipac_frontend_blocked_countries', $frontend_countries );

	// フロントエンド拒否IPの保存（バリデーション済みの $frontend_ip_blacklist を使用）
	update_option( 'tbipac_frontend_ip_blacklist_enabled', isset( $_POST['frontend_ip_blacklist_enabled'] ) ? 1 : 0 );
	update_option( 'tbipac_frontend_ip_blacklist', $frontend_ip_blacklist );

	// 投稿操作ログ取得の保存
	update_option( 'tbipac_frontend_post_logging_enabled', isset( $_POST['frontend_post_logging_enabled'] ) ? 1 : 0 );
	update_option( 'tbipac_frontend_post_logging_exclude_admin', isset( $_POST['frontend_post_logging_exclude_admin'] ) ? 1 : 0 );

	update_option( 'tbipac_block_response_code', $block_response_code );
	update_option( 'tbipac_block_message', $block_message );
	update_option( 'tbipac_ip_detection_method', $ip_detection_method );

	// 設定キャッシュをクリア
	tbipac_ip_block_get_settings( true );

	// 判定結果キャッシュと公開ページ制限対象キャッシュをクリア
	tbipac_ip_block_clear_all_cache();

	wp_send_json_success( array(
		'message'              => __( 'Settings saved.', 'trustbrain-ip-access-control' ),
		'ip_whitelist'         => implode( "\n", $ip_whitelist ),
		'ip_blacklist'         => implode( "\n", $ip_blacklist ),
		'frontend_ip_blacklist' => implode( "\n", $frontend_ip_blacklist ),
		'backend_ip_whitelist'  => implode( "\n", $backend_ip_whitelist ),
		'admin_ip_list'         => implode( "\n", $admin_ip_list ),
	) );
}
add_action( 'wp_ajax_tbipac_ip_block_save', 'tbipac_ip_block_settings_save_ajax' );

/**
 * 緊急アクセスURL発行処理（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_generate_emergency_url_ajax() {
	// nonceチェック
	if ( ! check_ajax_referer( 'tbipac_emergency_url', 'tbipac_emergency_url_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	// トークン生成（64文字のランダム文字列）
	$token = bin2hex( random_bytes( 32 ) );

	$token_data = array(
		'token'      => $token,
		'created_at' => time(),
	);

	update_option( 'tbipac_emergency_token', $token_data );

	wp_send_json_success( array(
		'message' => __( 'Emergency access URL has been issued.', 'trustbrain-ip-access-control' ),
		'url'     => admin_url( 'admin.php?page=trustbrain-ip-access-control&emergency_token=' . $token ),
	) );
}
add_action( 'wp_ajax_tbipac_generate_emergency_url', 'tbipac_generate_emergency_url_ajax' );

/**
 * 緊急アクセスURL無効化処理（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_revoke_emergency_url_ajax() {
	// nonceチェック
	if ( ! check_ajax_referer( 'tbipac_emergency_url', 'tbipac_emergency_url_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	delete_option( 'tbipac_emergency_token' );
	delete_option( 'tbipac_emergency_bypass_sessions' );

	// バイパスCookieも削除
	tbipac_ip_block_clear_bypass_cookie();

	wp_send_json_success( array(
		'message' => __( 'Emergency access URL has been disabled.', 'trustbrain-ip-access-control' ),
	) );
}
add_action( 'wp_ajax_tbipac_revoke_emergency_url', 'tbipac_revoke_emergency_url_ajax' );

/**
 * 緊急バイパス解除処理（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_clear_emergency_bypass_ajax() {
	// nonceチェック
	if ( ! check_ajax_referer( 'tbipac_emergency_url', 'tbipac_emergency_url_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	// バイパスCookieを削除
	tbipac_ip_block_clear_bypass_cookie();

	wp_send_json_success( array(
		'message' => __( 'Emergency bypass has been cancelled.', 'trustbrain-ip-access-control' ),
	) );
}
add_action( 'wp_ajax_tbipac_clear_emergency_bypass', 'tbipac_clear_emergency_bypass_ajax' );

/**
 * IP検出方法プレビュー処理（AJAX）
 *
 * 選択されたIP検出方法で検出されるIPアドレスと国コードを返す
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_preview_detected_ip_ajax() {
	// nonceチェック
	if ( ! check_ajax_referer( 'tbipac_ip_block_settings', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	$method = isset( $_POST['method'] ) ? sanitize_text_field( wp_unslash( $_POST['method'] ) ) : 'remote_addr';

	// 指定された方法でIPを取得
	$ip = tbipac_ip_block_get_client_ip_by_method( $method );

	// 国コードを取得
	$country_code = '';
	if ( ! empty( $ip ) ) {
		$geo_info = tbipac_get_geo_info( $ip, 'country' );
		$country_code = $geo_info['country_code'] ?? '';
	}

	wp_send_json_success( array(
		'ip'           => $ip,
		'country_code' => $country_code,
	) );
}
add_action( 'wp_ajax_tbipac_preview_detected_ip', 'tbipac_preview_detected_ip_ajax' );

/**
 * 緊急アクセスURLメール送信処理（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_send_emergency_url_email_ajax() {
	// nonceチェック
	if ( ! check_ajax_referer( 'tbipac_emergency_url', 'tbipac_emergency_url_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$email = str_replace( array( "\r", "\n" ), '', $email ); // ヘッダーインジェクション対策（改行除去）
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'trustbrain-ip-access-control' ) ) );
	}

	$token_data = get_option( 'tbipac_emergency_token', array() );
	if ( empty( $token_data['token'] ) ) {
		wp_send_json_error( array( 'message' => __( 'No emergency access URL has been issued.', 'trustbrain-ip-access-control' ) ) );
	}

	$emergency_url = admin_url( 'admin.php?page=trustbrain-ip-access-control&emergency_token=' . $token_data['token'] );
	$site_name = get_bloginfo( 'name' );

	$subject = sprintf(
		/* translators: %s: site name */
		__( '[%s] Emergency access URL', 'trustbrain-ip-access-control' ),
		$site_name
	);

	$message = sprintf(
		/* translators: 1: site name, 2: emergency URL */
		__(
			'Emergency access URL for %1$s.

Using the URL below, you can access the login screen while bypassing IP and country code restrictions.

Emergency access URL:
%2$s

[Important notes]
- Anyone who knows this URL can access the login screen.
- Please be careful not to leak the URL.
- Login itself still requires the usual ID and password.

This email was sent by the IP Access Control plugin.',
			'trustbrain-ip-access-control'
		),
		$site_name,
		$emergency_url
	);

	$sent = wp_mail( $email, $subject, $message );

	if ( $sent ) {
		wp_send_json_success( array(
			'message' => __( 'Email sent.', 'trustbrain-ip-access-control' ),
		) );
	} else {
		wp_send_json_error( array( 'message' => __( 'Failed to send email.', 'trustbrain-ip-access-control' ) ) );
	}
}
add_action( 'wp_ajax_tbipac_send_emergency_url_email', 'tbipac_send_emergency_url_email_ajax' );

/**
 * IPブロック設定インポート処理（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_settings_import_ajax() {
	// nonceチェック
	if ( ! check_ajax_referer( 'tbipac_ip_block_import', 'tbipac_ip_block_import_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	// 権限チェック
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	if ( empty( $_FILES['import_file']['tmp_name'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Please select a file.', 'trustbrain-ip-access-control' ) ) );
	}

	// ファイルサイズ上限チェック（1MB）
	if ( isset( $_FILES['import_file']['size'] ) && $_FILES['import_file']['size'] > 1 * 1024 * 1024 ) {
		wp_send_json_error( array( 'message' => __( 'File size is too large (limit: 1MB).', 'trustbrain-ip-access-control' ) ) );
	}

	$file_content = file_get_contents( sanitize_text_field( $_FILES['import_file']['tmp_name'] ) );
	$import_data = json_decode( $file_content, true );

	if ( ! is_array( $import_data ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid file format.', 'trustbrain-ip-access-control' ) ) );
	}

	// エクスポートタイプのチェック
	if ( ! isset( $import_data['export_type'] ) || $import_data['export_type'] !== 'tbipac_ip_block' ) {
		wp_send_json_error( array( 'message' => __( 'This is not an export file for this plugin.', 'trustbrain-ip-access-control' ) ) );
	}

	// 管理者のアクセス制限: 読み込んだ後の設定で、操作している本人が締め出されないか確かめる（何も書き込む前に判定）
	$admin_ip_check_settings = tbipac_ip_block_get_settings();
	foreach ( array( 'admin_ip_enabled', 'admin_ip_country_restriction_enabled', 'admin_ip_list_enabled' ) as $admin_ip_key ) {
		if ( isset( $import_data[ $admin_ip_key ] ) ) {
			$admin_ip_check_settings[ $admin_ip_key ] = (bool) (int) $import_data[ $admin_ip_key ];
		}
	}
	if ( isset( $import_data['admin_ip_roles'] ) && is_array( $import_data['admin_ip_roles'] ) ) {
		$admin_ip_check_settings['admin_ip_roles'] = array_values( array_intersect( array_map( 'sanitize_key', $import_data['admin_ip_roles'] ), array_keys( wp_roles()->roles ) ) );
	}
	if ( isset( $import_data['admin_ip_countries'] ) && is_array( $import_data['admin_ip_countries'] ) ) {
		$admin_ip_check_settings['admin_ip_countries'] = array_values( array_filter(
			array_map( function( $c ) { return trim( strtoupper( sanitize_text_field( $c ) ) ); }, $import_data['admin_ip_countries'] ),
			function( $c ) { return (bool) preg_match( '/^[A-Z]{2}$/', $c ); }
		) );
	}
	if ( isset( $import_data['admin_ip_list'] ) && is_array( $import_data['admin_ip_list'] ) ) {
		$admin_ip_check_settings['admin_ip_list'] = tbipac_validate_ip_list( implode( "\n", array_map( 'sanitize_text_field', $import_data['admin_ip_list'] ) ) )['entries'];
	}
	if ( $admin_ip_check_settings['admin_ip_enabled'] ) {
		$admin_ip_current_ip = tbipac_ip_block_get_client_ip();
		if ( tbipac_admin_ip_is_target_user( wp_get_current_user(), $admin_ip_check_settings )
			&& ! tbipac_admin_ip_is_allowed( $admin_ip_current_ip, $admin_ip_check_settings ) ) {
			wp_send_json_error( array(
				'message' => sprintf(
					/* translators: %s: current IP address */
					__( 'Your current IP address (%s) is not allowed by "Administrator access control" in this file. If you import it, you will not be able to log in. The file was not imported.', 'trustbrain-ip-access-control' ),
					$admin_ip_current_ip
				),
			) );
		}
	}

	// IPリストのインポート（コメント対応）
	if ( isset( $import_data['ip_whitelist'] ) && is_array( $import_data['ip_whitelist'] ) ) {
		$validated_ips = array();
		foreach ( $import_data['ip_whitelist'] as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( empty( $line ) || $line[0] === '#' ) {
				continue;
			}
			// コメント部分を除去してIP部分を取得（バリデーション用）
			$ip = trim( explode( '#', $line, 2 )[0] );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) || preg_match( '/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\/\d{1,2}$/', $ip ) ) {
				$validated_ips[] = $line; // コメント付きの行をそのまま保存
			}
		}
		update_option( 'tbipac_ip_whitelist', $validated_ips );
	}
	if ( isset( $import_data['ip_blacklist'] ) && is_array( $import_data['ip_blacklist'] ) ) {
		$validated_entries = array();
		foreach ( $import_data['ip_blacklist'] as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( empty( $line ) || $line[0] === '#' ) {
				continue;
			}
			// コメント部分を除去してエントリ部分を取得（バリデーション用）
			$entry = trim( explode( '#', $line, 2 )[0] );
			// ASN形式（AS12345）のチェック
			if ( preg_match( '/^AS\d+$/i', $entry ) ) {
				// ASNは大文字に正規化してコメントを付け直す
				$comment = isset( explode( '#', $line, 2 )[1] ) ? ' #' . explode( '#', $line, 2 )[1] : '';
				$validated_entries[] = strtoupper( $entry ) . $comment;
			} elseif ( filter_var( $entry, FILTER_VALIDATE_IP ) || preg_match( '/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\/\d{1,2}$/', $entry ) ) {
				$validated_entries[] = $line; // コメント付きの行をそのまま保存
			}
		}
		update_option( 'tbipac_ip_blacklist', $validated_entries );
	}

	// バックエンド設定のインポート
	if ( isset( $import_data['backend_enabled'] ) ) {
		update_option( 'tbipac_backend_enabled', (int) $import_data['backend_enabled'] );
	}
	if ( isset( $import_data['backend_country_restriction_enabled'] ) ) {
		update_option( 'tbipac_backend_country_restriction_enabled', (int) $import_data['backend_country_restriction_enabled'] );
	}
	if ( isset( $import_data['backend_country_mode'] ) ) {
		$mode = sanitize_text_field( $import_data['backend_country_mode'] );
		if ( in_array( $mode, array( 'whitelist', 'blacklist' ), true ) ) {
			update_option( 'tbipac_backend_country_mode', $mode );
		}
	}
	if ( isset( $import_data['backend_countries'] ) && is_array( $import_data['backend_countries'] ) ) {
		$validated_countries = array();
		foreach ( $import_data['backend_countries'] as $country ) {
			$country = trim( strtoupper( sanitize_text_field( $country ) ) );
			if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$validated_countries[] = $country;
			}
		}
		update_option( 'tbipac_backend_countries', $validated_countries );
	}
	if ( isset( $import_data['backend_ip_whitelist_enabled'] ) ) {
		update_option( 'tbipac_backend_ip_whitelist_enabled', (int) $import_data['backend_ip_whitelist_enabled'] );
	}
	if ( isset( $import_data['backend_ip_whitelist'] ) && is_array( $import_data['backend_ip_whitelist'] ) ) {
		$validated_ips = array();
		foreach ( $import_data['backend_ip_whitelist'] as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( empty( $line ) || $line[0] === '#' ) {
				continue;
			}
			$ip = trim( explode( '#', $line, 2 )[0] );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) || preg_match( '/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\/\d{1,2}$/', $ip ) ) {
				$validated_ips[] = $line;
			}
		}
		update_option( 'tbipac_backend_ip_whitelist', $validated_ips );
	}
	if ( isset( $import_data['backend_protect_xmlrpc'] ) ) {
		update_option( 'tbipac_backend_protect_xmlrpc', (int) $import_data['backend_protect_xmlrpc'] );
	}
	if ( isset( $import_data['backend_protect_rest_api'] ) ) {
		update_option( 'tbipac_backend_protect_rest_api', (int) $import_data['backend_protect_rest_api'] );
	}

	// ユーザー情報の保護のインポート
	if ( isset( $import_data['hide_user_info'] ) ) {
		update_option( 'tbipac_hide_user_info', (int) $import_data['hide_user_info'] ? 1 : 0 );
	}

	// 管理者のアクセス制限のインポート
	if ( isset( $import_data['admin_ip_enabled'] ) ) {
		update_option( 'tbipac_admin_ip_enabled', (int) $import_data['admin_ip_enabled'] ? 1 : 0 );
	}
	if ( isset( $import_data['admin_ip_roles'] ) && is_array( $import_data['admin_ip_roles'] ) ) {
		$existing_roles = array_keys( wp_roles()->roles );
		$validated_roles = array();
		foreach ( $import_data['admin_ip_roles'] as $role ) {
			$role = sanitize_key( $role );
			if ( in_array( $role, $existing_roles, true ) ) {
				$validated_roles[] = $role;
			}
		}
		update_option( 'tbipac_admin_ip_roles', $validated_roles );
	}
	if ( isset( $import_data['admin_ip_country_restriction_enabled'] ) ) {
		update_option( 'tbipac_admin_ip_country_restriction_enabled', (int) $import_data['admin_ip_country_restriction_enabled'] ? 1 : 0 );
	}
	if ( isset( $import_data['admin_ip_countries'] ) && is_array( $import_data['admin_ip_countries'] ) ) {
		$validated_countries = array();
		foreach ( $import_data['admin_ip_countries'] as $country ) {
			$country = trim( strtoupper( sanitize_text_field( $country ) ) );
			if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$validated_countries[] = $country;
			}
		}
		update_option( 'tbipac_admin_ip_countries', $validated_countries );
	}
	if ( isset( $import_data['admin_ip_list_enabled'] ) ) {
		update_option( 'tbipac_admin_ip_list_enabled', (int) $import_data['admin_ip_list_enabled'] ? 1 : 0 );
	}
	if ( isset( $import_data['admin_ip_list'] ) && is_array( $import_data['admin_ip_list'] ) ) {
		$admin_ip_list_import = tbipac_validate_ip_list( implode( "\n", array_map( 'sanitize_text_field', $import_data['admin_ip_list'] ) ) );
		update_option( 'tbipac_admin_ip_list', $admin_ip_list_import['entries'] );
	}

	// フロントエンド設定のインポート
	$skipped_targets = array();
	if ( isset( $import_data['frontend_enabled'] ) ) {
		update_option( 'tbipac_frontend_enabled', (int) $import_data['frontend_enabled'] );
	}
	if ( isset( $import_data['frontend_protect_targets'] ) && is_array( $import_data['frontend_protect_targets'] ) ) {
		$validated_targets = array();
		$existing_pages = get_pages( array( 'post_status' => 'publish' ) );
		$existing_page_ids = array_map( function( $p ) { return $p->ID; }, $existing_pages );
		$existing_post_types = get_post_types( array( 'public' => true ), 'names' );
		$existing_taxonomies = get_taxonomies( array( 'public' => true ), 'names' );

		foreach ( $import_data['frontend_protect_targets'] as $target ) {
			$target = sanitize_text_field( $target );
			// individual, comment, trackback, oembed, rest_api はそのまま許可（旧形式のallもindividualに変換）
			if ( $target === 'all' ) {
				$validated_targets[] = 'individual';
				continue;
			}
			if ( in_array( $target, array( 'individual', 'comment', 'trackback', 'oembed', 'rest_api' ), true ) ) {
				$validated_targets[] = $target;
				continue;
			}
			// page:ID 形式
			if ( preg_match( '/^page:(\d+)$/', $target, $matches ) ) {
				if ( in_array( (int) $matches[1], $existing_page_ids, true ) ) {
					$validated_targets[] = $target;
				} else {
					$skipped_targets[] = $target;
				}
				continue;
			}
			// post_type:name 形式（新形式）
			if ( preg_match( '/^post_type:([^:]+)$/', $target, $matches ) ) {
				if ( in_array( $matches[1], $existing_post_types, true ) ) {
					$validated_targets[] = $target;
				} else {
					$skipped_targets[] = $target;
				}
				continue;
			}
			// post_type:name:archive|single 形式（旧形式 - 互換性のため残す）
			if ( preg_match( '/^post_type:([^:]+):(archive|single)$/', $target, $matches ) ) {
				// 旧形式は新形式に変換
				$new_target = 'post_type:' . $matches[1];
				if ( in_array( $matches[1], $existing_post_types, true ) && ! in_array( $new_target, $validated_targets, true ) ) {
					$validated_targets[] = $new_target;
				}
				continue;
			}
			// taxonomy:name 形式
			if ( preg_match( '/^taxonomy:([^:]+)$/', $target, $matches ) ) {
				if ( in_array( $matches[1], $existing_taxonomies, true ) ) {
					$validated_targets[] = $target;
				} else {
					$skipped_targets[] = $target;
				}
				continue;
			}
			// 不明な形式はスキップ
			$skipped_targets[] = $target;
		}
		update_option( 'tbipac_frontend_protect_targets', $validated_targets );
	} elseif ( isset( $import_data['comment_protect_enabled'] ) ) {
		// 旧形式（comment_protect_enabled）からの移行
		$targets = array();
		if ( (int) $import_data['comment_protect_enabled'] ) {
			$targets = array( 'comment', 'trackback' );
		}
		update_option( 'tbipac_frontend_protect_targets', $targets );
	}
	if ( isset( $import_data['frontend_country_restriction_enabled'] ) ) {
		update_option( 'tbipac_frontend_country_restriction_enabled', (int) $import_data['frontend_country_restriction_enabled'] );
	}
	if ( isset( $import_data['frontend_countries'] ) && is_array( $import_data['frontend_countries'] ) ) {
		$validated_countries = array();
		foreach ( $import_data['frontend_countries'] as $country ) {
			$country = trim( strtoupper( sanitize_text_field( $country ) ) );
			if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$validated_countries[] = $country;
			}
		}
		update_option( 'tbipac_frontend_countries', $validated_countries );
	}
	if ( isset( $import_data['frontend_ip_blacklist_enabled'] ) ) {
		update_option( 'tbipac_frontend_ip_blacklist_enabled', (int) $import_data['frontend_ip_blacklist_enabled'] );
	}
	if ( isset( $import_data['frontend_ip_blacklist'] ) && is_array( $import_data['frontend_ip_blacklist'] ) ) {
		$validated_entries = array();
		foreach ( $import_data['frontend_ip_blacklist'] as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( empty( $line ) || $line[0] === '#' ) {
				continue;
			}
			$entry = trim( explode( '#', $line, 2 )[0] );
			if ( preg_match( '/^AS\d+$/i', $entry ) ) {
				$comment = isset( explode( '#', $line, 2 )[1] ) ? ' #' . explode( '#', $line, 2 )[1] : '';
				$validated_entries[] = strtoupper( $entry ) . $comment;
			} elseif ( filter_var( $entry, FILTER_VALIDATE_IP ) || preg_match( '/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\/\d{1,2}$/', $entry ) ) {
				$validated_entries[] = $line;
			}
		}
		update_option( 'tbipac_frontend_ip_blacklist', $validated_entries );
	}
	if ( isset( $import_data['frontend_post_logging_enabled'] ) ) {
		update_option( 'tbipac_frontend_post_logging_enabled', (int) $import_data['frontend_post_logging_enabled'] );
	}
	if ( isset( $import_data['frontend_post_logging_exclude_admin'] ) ) {
		update_option( 'tbipac_frontend_post_logging_exclude_admin', (int) $import_data['frontend_post_logging_exclude_admin'] );
	}

	// システム設定のインポート
	if ( isset( $import_data['block_response_code'] ) ) {
		$code = sanitize_text_field( $import_data['block_response_code'] );
		if ( in_array( $code, array( '403', '404' ), true ) ) {
			update_option( 'tbipac_block_response_code', $code );
		}
	}
	if ( isset( $import_data['block_message'] ) ) {
		update_option( 'tbipac_block_message', sanitize_text_field( $import_data['block_message'] ) );
	}
	if ( isset( $import_data['ip_detection_method'] ) ) {
		$method = sanitize_text_field( $import_data['ip_detection_method'] );
		if ( in_array( $method, array( 'remote_addr', 'cf_connecting_ip', 'x_forwarded_for', 'x_real_ip' ), true ) ) {
			update_option( 'tbipac_ip_detection_method', $method );
		}
	}

	// 設定キャッシュをクリア
	tbipac_ip_block_get_settings( true );

	// 判定結果キャッシュと公開ページ制限対象キャッシュをクリア
	tbipac_ip_block_clear_all_cache();

	// 成功レスポンス
	$response = array(
		'message' => __( 'Settings imported.', 'trustbrain-ip-access-control' ),
	);
	if ( ! empty( $skipped_targets ) ) {
		$response['skipped'] = $skipped_targets;
		$response['message'] .= ' ' . sprintf(
			/* translators: %s: list of skipped items */
			__( 'The following protection targets do not exist and were skipped: %s', 'trustbrain-ip-access-control' ),
			implode( ', ', $skipped_targets )
		);
		$response['type'] = 'warning';
	}
	wp_send_json_success( $response );
}
add_action( 'wp_ajax_tbipac_ip_block_import', 'tbipac_ip_block_settings_import_ajax' );

// ============================================================================
// メンテナンス（統一AJAXハンドラ）
// ============================================================================

/**
 * メンテナンス操作（AJAX）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_maintenance_save_ajax() {
	if ( ! check_ajax_referer( 'tbipac_maintenance', false, false ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'trustbrain-ip-access-control' ) ) );
	}

	$is_multisite = is_multisite();
	$required_capability = $is_multisite ? 'manage_network_options' : 'manage_options';
	if ( ! current_user_can( $required_capability ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustbrain-ip-access-control' ) ) );
	}

	$action_type = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : '';

	switch ( $action_type ) {
		case 'save_license_key':
			$license_key = isset( $_POST['maxmind_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['maxmind_license_key'] ) ) : '';

			// バリデーション
			if ( empty( $license_key ) ) {
				wp_send_json_error( array( 'message' => __( 'Please enter a license key.', 'trustbrain-ip-access-control' ) ) );
			}
			if ( strlen( $license_key ) > 100 || ! preg_match( '/^[A-Za-z0-9_-]+$/', $license_key ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid setting value.', 'trustbrain-ip-access-control' ) ) );
			}

			$messages = array();

			if ( $is_multisite ) {
				update_site_option( 'tbipac_maxmind_license_key', $license_key );
			} else {
				update_option( 'tbipac_maxmind_license_key', $license_key );
			}
			$messages[] = __( 'License key saved.', 'trustbrain-ip-access-control' );

			$db_update_success = false;
			if ( ! empty( $license_key ) ) {
				$update_results = tbipac_update_geolite2_databases( $license_key );
				if ( $update_results['success'] ) {
					$messages[] = $update_results['message'];
					$db_update_success = true;
				} else {
					$messages[] = $update_results['message'];
				}
			}

			$registered = array(
				'geolite2' => false,
				'ip_log'   => false,
				'cache'    => false,
			);

			if ( $db_update_success ) {
				if ( isset( $_POST['enable_geolite2_schedule'] ) ) {
					tbipac_register_geolite2_default_schedule();
					$registered['geolite2'] = true;
					$next_event1 = wp_next_scheduled( 'tbipac_geolite2_update' );
					$next_event2 = wp_next_scheduled( 'tbipac_geolite2_update_2' );
					$next_events = array_filter( array( $next_event1, $next_event2 ) );
					$messages[] = sprintf(
						/* translators: %s: next scheduled date */
						__( 'GeoLite2 auto-update schedule registered. Next scheduled run: %s', 'trustbrain-ip-access-control' ),
						! empty( $next_events ) ? tbipac_format_datetime( min( $next_events ) ) : __( 'Not configured', 'trustbrain-ip-access-control' )
					);
				}
				if ( isset( $_POST['enable_ip_log_cleanup_schedule'] ) ) {
					tbipac_register_ip_log_cleanup_default_schedule();
					$registered['ip_log'] = true;
					$next_event = wp_next_scheduled( 'tbipac_ip_log_cleanup' );
					$messages[] = sprintf(
						/* translators: %s: next scheduled date */
						__( 'Log cleanup schedule registered. Next scheduled run: %s', 'trustbrain-ip-access-control' ),
						$next_event ? tbipac_format_datetime( $next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' )
					);
				}
				if ( isset( $_POST['enable_cache_cleanup_schedule'] ) ) {
					tbipac_register_cache_cleanup_default_schedule();
					$registered['cache'] = true;
					$next_event = wp_next_scheduled( 'tbipac_cache_cleanup' );
					$messages[] = sprintf(
						/* translators: %s: next scheduled date */
						__( 'Cache cleanup schedule registered. Next scheduled run: %s', 'trustbrain-ip-access-control' ),
						$next_event ? tbipac_format_datetime( $next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' )
					);
				}
			}

			$file_info = array();
			$db_paths = array(
				'GeoLite2-Country.mmdb' => defined( 'TBIPAC_GEOIP_COUNTRY_DB_PATH' ) ? TBIPAC_GEOIP_COUNTRY_DB_PATH : '',
				'GeoLite2-City.mmdb'    => defined( 'TBIPAC_GEOIP_CITY_DB_PATH' ) ? TBIPAC_GEOIP_CITY_DB_PATH : '',
				'GeoLite2-ASN.mmdb'     => defined( 'TBIPAC_GEOIP_ASN_DB_PATH' ) ? TBIPAC_GEOIP_ASN_DB_PATH : '',
			);
			foreach ( $db_paths as $name => $path ) {
				if ( ! empty( $path ) && file_exists( $path ) ) {
					$file_info[ $name ] = tbipac_format_datetime( filemtime( $path ), true );
				}
			}
			wp_send_json_success( array(
				'message'    => implode( ' / ', $messages ),
				'file_info'  => $file_info,
				'registered' => $registered,
			) );
			break;

		case 'geolite2_schedule':
			$result = tbipac_process_geolite2_schedule_ajax();
			if ( $result ) {
				$next_event1 = wp_next_scheduled( 'tbipac_geolite2_update' );
				$next_event2 = wp_next_scheduled( 'tbipac_geolite2_update_2' );
				$next_events = array_filter( array( $next_event1, $next_event2 ) );
				$next_event = ! empty( $next_events ) ? min( $next_events ) : false;
				$opt = tbipac_get_geolite2_schedule_opt();
				$weekday_labels = tbipac_weekday_options();
				wp_send_json_success( array(
					'message' => sprintf(
						/* translators: %s: next scheduled date */
						__( 'GeoLite2 auto-update schedule settings saved. Next scheduled run: %s', 'trustbrain-ip-access-control' ),
						$next_event ? tbipac_format_datetime( $next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' )
					),
					'schedule1' => sprintf( '%s %s', $weekday_labels[ $opt['weekday1'] ] ?? '', tbipac_format_time_setting( $opt['hour1'], $opt['minute1'] ) ),
					'schedule2' => sprintf( '%s %s', $weekday_labels[ $opt['weekday2'] ] ?? '', tbipac_format_time_setting( $opt['hour2'], $opt['minute2'] ) ),
					'next'      => $next_event ? tbipac_format_datetime( $next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' ),
				) );
			} else {
				wp_send_json_error( array( 'message' => __( 'Invalid setting value. Please check that days of week are not duplicated and each value is within the allowed range.', 'trustbrain-ip-access-control' ) ) );
			}
			break;

		case 'update_databases':
			$license_key = $is_multisite ? get_site_option( 'tbipac_maxmind_license_key', '' ) : get_option( 'tbipac_maxmind_license_key', '' );
			if ( empty( $license_key ) ) {
				wp_send_json_error( array( 'message' => __( 'Please set a license key.', 'trustbrain-ip-access-control' ) ) );
			}
			$update_results = tbipac_update_geolite2_databases( $license_key );
			if ( $update_results['success'] ) {
				// 最終実行時刻を更新
				if ( $is_multisite ) {
					update_site_option( 'tbipac_geolite2_last_run', time() );
				} else {
					update_option( 'tbipac_geolite2_last_run', time() );
				}

				$file_info = array();
				$db_paths = array(
					'GeoLite2-Country.mmdb' => defined( 'TBIPAC_GEOIP_COUNTRY_DB_PATH' ) ? TBIPAC_GEOIP_COUNTRY_DB_PATH : '',
					'GeoLite2-City.mmdb'    => defined( 'TBIPAC_GEOIP_CITY_DB_PATH' ) ? TBIPAC_GEOIP_CITY_DB_PATH : '',
					'GeoLite2-ASN.mmdb'     => defined( 'TBIPAC_GEOIP_ASN_DB_PATH' ) ? TBIPAC_GEOIP_ASN_DB_PATH : '',
				);
				foreach ( $db_paths as $name => $path ) {
					if ( ! empty( $path ) && file_exists( $path ) ) {
						$file_info[ $name ] = tbipac_format_datetime( filemtime( $path ), true );
					}
				}
				wp_send_json_success( array(
					'message'   => $update_results['message'],
					'file_info' => $file_info,
					'lastrun'   => tbipac_format_datetime( time(), true ),
				) );
			} else {
				wp_send_json_error( array( 'message' => $update_results['message'] ) );
			}
			break;

		case 'ip_log_cleanup_schedule':
			$retention_days = isset( $_POST['ip_log_retention_days'] ) ? intval( $_POST['ip_log_retention_days'] ) : 90;
			$schedule  = isset( $_POST['ip_log_cleanup_schedule'] ) ? sanitize_text_field( wp_unslash( $_POST['ip_log_cleanup_schedule'] ) ) : 'daily';
			$hour      = isset( $_POST['ip_log_cleanup_hour'] ) ? intval( $_POST['ip_log_cleanup_hour'] ) : 0;
			$minute    = isset( $_POST['ip_log_cleanup_minute'] ) ? intval( $_POST['ip_log_cleanup_minute'] ) : 0;
			$day       = isset( $_POST['ip_log_cleanup_day'] ) ? intval( $_POST['ip_log_cleanup_day'] ) : 1;
			$weekday   = isset( $_POST['ip_log_cleanup_weekday'] ) ? intval( $_POST['ip_log_cleanup_weekday'] ) : 1;

			// バリデーション: 範囲外なら拒否
			$valid_schedules = array( 'daily', 'weekly', 'biweekly', 'monthly' );
			$valid_hours     = range( 0, 23 );
			$valid_minutes   = range( 0, 55, 5 );
			$valid_days      = range( 1, 31 );
			$valid_weekdays  = range( 1, 7 );

			if ( $retention_days < 1 ||
				 ! in_array( $schedule, $valid_schedules, true ) ||
				 ! in_array( $hour, $valid_hours, true ) ||
				 ! in_array( $minute, $valid_minutes, true ) ||
				 ! in_array( $day, $valid_days, true ) ||
				 ! in_array( $weekday, $valid_weekdays, true ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid setting value. Please verify each value is within the allowed range.', 'trustbrain-ip-access-control' ) ) );
			}

			tbipac_update_schedule_options( 'ip_log_cleanup_', $schedule, $hour, $minute, $day, $weekday );
			tbipac_reschedule_event( 'tbipac_ip_log_cleanup', $schedule, $hour, $minute, $day, $weekday );

			if ( $is_multisite ) {
				update_site_option( 'tbipac_log_retention_days', $retention_days );
			} else {
				update_option( 'tbipac_log_retention_days', $retention_days );
			}

			$next_event = wp_next_scheduled( 'tbipac_ip_log_cleanup' );
			$schedule_labels = tbipac_schedule_options();
			$weekday_labels  = tbipac_weekday_options();
			wp_send_json_success( array(
				'message'   => sprintf(
					/* translators: %s: next scheduled date */
					__( 'Log cleanup settings saved. Next scheduled run: %s', 'trustbrain-ip-access-control' ),
					$next_event ? tbipac_format_datetime( $next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' )
				),
				'retention' => $retention_days,
				'schedule'  => $schedule_labels[ $schedule ] ?? $schedule,
				'weekday'   => $weekday_labels[ $weekday ] ?? '',
				'day'       => $day,
				'time'      => sprintf( '%s (%s)', tbipac_format_time_setting( $hour, $minute ), wp_timezone_string() ),
				'next'      => $next_event ? tbipac_format_datetime( $next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' ),
				'schedule_type' => $schedule,
			) );
			break;

		case 'manual_ip_log_cleanup':
			$retention_days = $is_multisite ? get_site_option( 'tbipac_log_retention_days', 90 ) : get_option( 'tbipac_log_retention_days', 90 );
			$deleted_count = tbipac_access_logger_cleanup_old_logs( $retention_days );
			tbipac_update_last_run_time( 'ip_log_cleanup_' );

			if ( $deleted_count !== false ) {
				wp_send_json_success( array(
					/* translators: %d: number of deleted log entries */
					'message' => sprintf( __( 'Deleted %d IP block log entries.', 'trustbrain-ip-access-control' ), $deleted_count ),
					'lastrun' => tbipac_format_datetime( time(), true ),
				) );
			} else {
				wp_send_json_error( array( 'message' => __( 'Log cleanup failed.', 'trustbrain-ip-access-control' ) ) );
			}
			break;

		case 'cache_cleanup_schedule':
			$result = tbipac_process_cache_cleanup_schedule_ajax();
			if ( $result ) {
				$cache_next_event = wp_next_scheduled( 'tbipac_cache_cleanup' );
				$exp_options = tbipac_cache_expiration_options();
				$int_options = tbipac_cache_cleanup_interval_options();
				$saved_exp = isset( $_POST['tbipac_cache_expiration'] ) ? intval( $_POST['tbipac_cache_expiration'] ) : 3600;
				$saved_int = isset( $_POST['tbipac_cache_cleanup_interval'] ) ? sanitize_text_field( wp_unslash( $_POST['tbipac_cache_cleanup_interval'] ) ) : 'hourly';
				wp_send_json_success( array(
					'message'    => sprintf(
						/* translators: %s: next scheduled date */
						__( 'Cache cleanup settings saved. Next scheduled run: %s', 'trustbrain-ip-access-control' ),
						$cache_next_event ? tbipac_format_datetime( $cache_next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' )
					),
					'expiration' => $exp_options[ $saved_exp ] ?? $saved_exp . '秒',
					'interval'   => $int_options[ $saved_int ] ?? $saved_int,
					'next'       => $cache_next_event ? tbipac_format_datetime( $cache_next_event ) : __( 'Not configured', 'trustbrain-ip-access-control' ),
				) );
			} else {
				wp_send_json_error( array( 'message' => __( 'Invalid setting value. Please verify each value is within the allowed range.', 'trustbrain-ip-access-control' ) ) );
			}
			break;

		case 'manual_cache_cleanup':
			$deleted_counts = tbipac_cleanup_all_cache();
			if ( $is_multisite ) {
				update_site_option( 'tbipac_cache_cleanup_last_run', time() );
			} else {
				update_option( 'tbipac_cache_cleanup_last_run', time() );
			}
			wp_send_json_success( array(
				'message' => sprintf(
					/* translators: 1: GeoIP cache count, 2: judgment cache count, 3: protection cache count */
					__( 'Expired caches deleted. (GeoIP: %1$d, judgment: %2$d, protection target: %3$d)', 'trustbrain-ip-access-control' ),
					$deleted_counts['geoip'],
					$deleted_counts['judgment'],
					$deleted_counts['protection']
				),
				'lastrun' => tbipac_format_datetime( time(), true ),
			) );
			break;

		case 'uninstall_settings':
			$delete_geolite2 = isset( $_POST['delete_geolite2_on_uninstall'] ) ? 1 : 0;
			$delete_options  = isset( $_POST['delete_options_on_uninstall'] ) ? 1 : 0;
			$delete_tables   = isset( $_POST['delete_tables_on_uninstall'] ) ? 1 : 0;

			if ( $is_multisite ) {
				update_site_option( 'tbipac_delete_geolite2_on_uninstall', $delete_geolite2 );
				update_site_option( 'tbipac_delete_options_on_uninstall', $delete_options );
				update_site_option( 'tbipac_delete_tables_on_uninstall', $delete_tables );
			} else {
				update_option( 'tbipac_delete_geolite2_on_uninstall', $delete_geolite2 );
				update_option( 'tbipac_delete_options_on_uninstall', $delete_options );
				update_option( 'tbipac_delete_tables_on_uninstall', $delete_tables );
			}

			wp_send_json_success( array( 'message' => __( 'Uninstall settings saved.', 'trustbrain-ip-access-control' ) ) );
			break;

		default:
			wp_send_json_error( array( 'message' => __( 'Unknown operation.', 'trustbrain-ip-access-control' ) ) );
			break;
	}
}
add_action( 'wp_ajax_tbipac_maintenance_save', 'tbipac_maintenance_save_ajax' );

/**
 * GeoLite2スケジュール保存（AJAXラッパー）
 *
 * 呼び出し動線:
 *   - 唯一の呼び出し元: tbipac_maintenance_save_ajax() @ admin/menu.php:1135
 *   - AJAX action:      wp_ajax_tbipac_maintenance_save (admin-ajax.php 経由)
 *   - nonce action:     'tbipac_maintenance'
 *                       呼び出し元冒頭で check_ajax_referer( 'tbipac_maintenance' ) により検証済み
 *   - 呼び出し箇所:     admin/menu.php:1221 (switch case 'save_geolite2_schedule' 内)
 *
 * 上記により、本関数では nonce 再検証を行わない。
 *
 * @since 1.0.0
 * @return bool
 */
function tbipac_process_geolite2_schedule_ajax() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$weekday1 = isset( $_POST['geolite2_weekday1'] ) ? intval( $_POST['geolite2_weekday1'] ) : 3;
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$weekday2 = isset( $_POST['geolite2_weekday2'] ) ? intval( $_POST['geolite2_weekday2'] ) : 6;
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$hour1    = isset( $_POST['geolite2_hour1'] ) ? intval( $_POST['geolite2_hour1'] ) : 3;
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$minute1  = isset( $_POST['geolite2_minute1'] ) ? intval( $_POST['geolite2_minute1'] ) : 0;
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$hour2    = isset( $_POST['geolite2_hour2'] ) ? intval( $_POST['geolite2_hour2'] ) : 3;
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$minute2  = isset( $_POST['geolite2_minute2'] ) ? intval( $_POST['geolite2_minute2'] ) : 0;

	// バリデーション: 範囲外なら拒否
	$valid_weekdays = range( 1, 7 );
	$valid_hours    = range( 0, 23 );
	$valid_minutes  = range( 0, 55, 5 );

	if ( ! in_array( $weekday1, $valid_weekdays, true ) ||
		 ! in_array( $weekday2, $valid_weekdays, true ) ||
		 ! in_array( $hour1, $valid_hours, true ) ||
		 ! in_array( $minute1, $valid_minutes, true ) ||
		 ! in_array( $hour2, $valid_hours, true ) ||
		 ! in_array( $minute2, $valid_minutes, true ) ) {
		return false;
	}

	if ( $weekday1 === $weekday2 ) {
		return false;
	}

	$is_multisite = is_multisite();
	$update_fn = $is_multisite ? 'update_site_option' : 'update_option';
	$update_fn( 'tbipac_geolite2_weekday1', $weekday1 );
	$update_fn( 'tbipac_geolite2_weekday2', $weekday2 );
	$update_fn( 'tbipac_geolite2_hour1', $hour1 );
	$update_fn( 'tbipac_geolite2_minute1', $minute1 );
	$update_fn( 'tbipac_geolite2_hour2', $hour2 );
	$update_fn( 'tbipac_geolite2_minute2', $minute2 );

	tbipac_reschedule_geolite2_events( $weekday1, $weekday2, $hour1, $minute1, $hour2, $minute2 );

	return true;
}

/**
 * キャッシュクリーンアップスケジュール保存（AJAXラッパー）
 *
 * 呼び出し動線:
 *   - 唯一の呼び出し元: tbipac_maintenance_save_ajax() @ admin/menu.php:1135
 *   - AJAX action:      wp_ajax_tbipac_maintenance_save (admin-ajax.php 経由)
 *   - nonce action:     'tbipac_maintenance'
 *                       呼び出し元冒頭で check_ajax_referer( 'tbipac_maintenance' ) により検証済み
 *   - 呼び出し箇所:     admin/menu.php:1338 (switch case 'save_cache_cleanup_schedule' 内)
 *
 * 上記により、本関数では nonce 再検証を行わない。
 *
 * @since 1.0.0
 * @return bool
 */
function tbipac_process_cache_cleanup_schedule_ajax() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$expiration = isset( $_POST['tbipac_cache_expiration'] ) ? intval( $_POST['tbipac_cache_expiration'] ) : 3600;
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller; see function docblock for invocation chain. / nonce は呼び出し元で検証済み。動線詳細は本関数の docblock 参照。
	$interval   = isset( $_POST['tbipac_cache_cleanup_interval'] ) ? sanitize_text_field( wp_unslash( $_POST['tbipac_cache_cleanup_interval'] ) ) : 'hourly';

	// バリデーション: 範囲外なら拒否
	$valid_expirations = array_keys( tbipac_cache_expiration_options() );
	$valid_intervals   = array_keys( tbipac_cache_cleanup_interval_options() );

	if ( ! in_array( $expiration, $valid_expirations, true ) ||
		 ! in_array( $interval, $valid_intervals, true ) ) {
		return false;
	}

	$is_multisite = is_multisite();
	if ( $is_multisite ) {
		update_site_option( 'tbipac_cache_expiration', $expiration );
		update_site_option( 'tbipac_cache_cleanup_interval', $interval );
	} else {
		update_option( 'tbipac_cache_expiration', $expiration );
		update_option( 'tbipac_cache_cleanup_interval', $interval );
	}

	tbipac_reschedule_cache_cleanup( $interval );

	return true;
}

/**
 * 管理メニュー追加
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_add_admin_menu() {
	// メインメニュー（プラグイン領域 100+ に配置してWPコアと競合しないようにする）
	add_menu_page(
		__( 'IP Access Control', 'trustbrain-ip-access-control' ),
		__( 'IP Access Control', 'trustbrain-ip-access-control' ),
		'manage_options',
		'trustbrain-ip-access-control',
		'tbipac_ip_block_settings_page',
		'dashicons-shield',
		100
	);

	// アクセス制御設定
	add_submenu_page(
		'trustbrain-ip-access-control',
		__( 'Access Control Settings', 'trustbrain-ip-access-control' ),
		__( 'Access Control Settings', 'trustbrain-ip-access-control' ),
		'manage_options',
		'trustbrain-ip-access-control',
		'tbipac_ip_block_settings_page'
	);

	// ブロックログ
	add_submenu_page(
		'trustbrain-ip-access-control',
		__( 'Block log', 'trustbrain-ip-access-control' ),
		__( 'Block log', 'trustbrain-ip-access-control' ),
		'manage_options',
		'trustbrain-ip-access-control-logs',
		'tbipac_ip_block_logs_page'
	);

	// ブロック統計
	add_submenu_page(
		'trustbrain-ip-access-control',
		__( 'Block statistics', 'trustbrain-ip-access-control' ),
		__( 'Block statistics', 'trustbrain-ip-access-control' ),
		'manage_options',
		'trustbrain-ip-access-control-analysis',
		'tbipac_ip_block_analysis_page'
	);

	// メンテナンス（マルチサイトでない場合のみ各サイトに表示）
	if ( ! is_multisite() ) {
		add_submenu_page(
			'trustbrain-ip-access-control',
			__( 'Maintenance', 'trustbrain-ip-access-control' ),
			__( 'Maintenance', 'trustbrain-ip-access-control' ),
			'manage_options',
			'trustbrain-ip-access-control-maintenance',
			'tbipac_maintenance_page'
		);
	}

	/**
	 * 管理メニュー登録完了後に実行されるアクション
	 *
	 * @since 1.1.0
	 * @param string $parent_slug 親メニュースラッグ
	 */
	do_action( 'tbipac_admin_menu_registered', 'trustbrain-ip-access-control' );
}
add_action( 'admin_menu', 'tbipac_add_admin_menu' );

/**
 * ネットワーク管理メニュー追加（マルチサイト用）
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_add_network_admin_menu() {
	// メインメニュー（プラグイン領域 100+ に配置してWPコアと競合しないようにする）
	// スラッグをシングルサイトと統一するため trustbrain-ip-access-control-logs を使用
	add_menu_page(
		__( 'IP Access Control', 'trustbrain-ip-access-control' ),
		__( 'IP Access Control', 'trustbrain-ip-access-control' ),
		'manage_network_options',
		'trustbrain-ip-access-control-logs',
		'tbipac_ip_block_logs_page',
		'dashicons-shield',
		100
	);

	// ブロックログ
	add_submenu_page(
		'trustbrain-ip-access-control-logs',
		__( 'Block log', 'trustbrain-ip-access-control' ),
		__( 'Block log', 'trustbrain-ip-access-control' ),
		'manage_network_options',
		'trustbrain-ip-access-control-logs',
		'tbipac_ip_block_logs_page'
	);

	// ブロック統計
	add_submenu_page(
		'trustbrain-ip-access-control-logs',
		__( 'Block statistics', 'trustbrain-ip-access-control' ),
		__( 'Block statistics', 'trustbrain-ip-access-control' ),
		'manage_network_options',
		'trustbrain-ip-access-control-analysis',
		'tbipac_ip_block_analysis_page'
	);

	// メンテナンス
	add_submenu_page(
		'trustbrain-ip-access-control-logs',
		__( 'Maintenance', 'trustbrain-ip-access-control' ),
		__( 'Maintenance', 'trustbrain-ip-access-control' ),
		'manage_network_options',
		'trustbrain-ip-access-control-maintenance',
		'tbipac_maintenance_page'
	);

	/**
	 * ネットワーク管理メニュー登録完了後に実行されるアクション
	 *
	 * @since 1.1.0
	 * @param string $parent_slug 親メニュースラッグ
	 */
	do_action( 'tbipac_network_admin_menu_registered', 'trustbrain-ip-access-control-logs' );
}
if ( is_multisite() ) {
	add_action( 'network_admin_menu', 'tbipac_add_network_admin_menu' );
}

/**
 * プラグイン一覧に「設定」リンクを追加
 *
 * @since 1.2.0
 * @param array $links プラグインアクションリンク
 * @return array
 */
function tbipac_plugin_action_links( $links ) {
	$url = admin_url( 'admin.php?page=trustbrain-ip-access-control' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'trustbrain-ip-access-control' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . TBIPAC_PLUGIN_BASENAME, 'tbipac_plugin_action_links' );

function tbipac_network_plugin_action_links( $links ) {
	$url = network_admin_url( 'admin.php?page=trustbrain-ip-access-control-maintenance' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'trustbrain-ip-access-control' ) . '</a>' );
	return $links;
}
if ( is_multisite() ) {
	add_filter( 'network_admin_plugin_action_links_' . TBIPAC_PLUGIN_BASENAME, 'tbipac_network_plugin_action_links' );
}

/**
 * IPブロック設定ページ
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_settings_page() {
	require_once TBIPAC_PLUGIN_DIR . 'admin/pages/ip-block-settings.php';
}

/**
 * IPブロックログページ
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_logs_page() {
	require_once TBIPAC_PLUGIN_DIR . 'admin/pages/ip-block-logs.php';
}

/**
 * IPブロック統計ページ
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_ip_block_analysis_page() {
	require_once TBIPAC_PLUGIN_DIR . 'admin/pages/ip-block-analysis.php';
}

/**
 * メンテナンスページ
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_maintenance_page() {
	require_once TBIPAC_PLUGIN_DIR . 'admin/pages/ip-block-maintenance.php';
}

