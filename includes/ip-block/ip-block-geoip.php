<?php
/**
 * IP Access Control IP Block GeoIP Functions
 *
 * GeoIP2を使用した地理情報取得機能
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// GeoIP2ライブラリのautoloadを読み込み（trustbrain-ip-access-control独自のvendorを使用）
$tbipac_autoload = TBIPAC_PLUGIN_DIR . 'vendor/autoload.php';
if ( file_exists( $tbipac_autoload ) ) {
	require_once $tbipac_autoload;
}

// GeoLite2データベースディレクトリのパス定義（uploads内の隠しディレクトリを使用）
if ( ! defined( 'TBIPAC_GEOIP_DIR' ) ) {
	$tbipac_upload_dir = wp_upload_dir();
	$tbipac_geoip_base_dir = $tbipac_upload_dir['basedir'];
	// マルチサイトの場合はメインサイトのuploadsを使用（DBを共有）
	if ( is_multisite() ) {
		switch_to_blog( get_main_site_id() );
		$tbipac_main_upload_dir = wp_upload_dir();
		$tbipac_geoip_base_dir = $tbipac_main_upload_dir['basedir'];
		restore_current_blog();
	}
	define( 'TBIPAC_GEOIP_DIR', trailingslashit( $tbipac_geoip_base_dir ) . '.trustbrain-ip-access-control-geoip/' );
}

// GeoLite2データベースファイルのパス定義
if ( ! defined( 'TBIPAC_GEOIP_COUNTRY_DB_PATH' ) ) {
	define( 'TBIPAC_GEOIP_COUNTRY_DB_PATH', TBIPAC_GEOIP_DIR . 'GeoLite2-Country.mmdb' );
}
if ( ! defined( 'TBIPAC_GEOIP_CITY_DB_PATH' ) ) {
	define( 'TBIPAC_GEOIP_CITY_DB_PATH', TBIPAC_GEOIP_DIR . 'GeoLite2-City.mmdb' );
}
if ( ! defined( 'TBIPAC_GEOIP_ASN_DB_PATH' ) ) {
	define( 'TBIPAC_GEOIP_ASN_DB_PATH', TBIPAC_GEOIP_DIR . 'GeoLite2-ASN.mmdb' );
}

use GeoIp2\Database\Reader;

// キャッシュ有効期限定数（秒）- 設定値から取得
if ( ! defined( 'TBIPAC_GEOIP_CACHE_EXPIRATION' ) ) {
	$tbipac_cache_expiration = is_multisite()
		? get_site_option( 'tbipac_cache_expiration', HOUR_IN_SECONDS )
		: get_option( 'tbipac_cache_expiration', HOUR_IN_SECONDS );
	define( 'TBIPAC_GEOIP_CACHE_EXPIRATION', (int) $tbipac_cache_expiration );
}

/**
 * GeoIPキャッシュのTransientキーのプレフィックス
 */
if ( ! defined( 'TBIPAC_GEOIP_CACHE_PREFIX' ) ) {
	define( 'TBIPAC_GEOIP_CACHE_PREFIX', 'tbipac_sec_geoip_' );
}

/**
 * GeoIPデータベースディレクトリを作成し、保護ファイルを配置
 *
 * @since 1.1.0
 * @return bool 成功した場合true
 */
function tbipac_create_geoip_directory() {
	$dir = TBIPAC_GEOIP_DIR;

	// ディレクトリ作成
	if ( ! file_exists( $dir ) ) {
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}
	}

	// 保護ファイルの内容（HEREDOC/NOWDOC を避け、配列+implode で組み立て）
	$htaccess_content = implode( "\n", array(
		'# IP Access Control GeoIP Database Protection',
		'# Deny all direct access to this directory',
		'',
		'<IfModule mod_authz_core.c>',
		'    Require all denied',
		'</IfModule>',
		'<IfModule !mod_authz_core.c>',
		'    Order deny,allow',
		'    Deny from all',
		'</IfModule>',
	) );

	$webconfig_content = implode( "\n", array(
		'<?xml version="1.0" encoding="UTF-8"?>',
		'<configuration>',
		'    <system.webServer>',
		'        <authorization>',
		'            <deny users="*" />',
		'        </authorization>',
		'    </system.webServer>',
		'</configuration>',
	) );

	$index_content = '<?php // Silence is golden.';

	// 保護ファイル書き込み（WP_Filesystem 利用、初期化失敗時は file_put_contents へフォールバック）
	$htaccess_file  = $dir . '.htaccess';
	$webconfig_file = $dir . 'web.config';
	$index_file     = $dir . 'index.php';

	$wp_fs_ready = false;
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( WP_Filesystem() ) {
		global $wp_filesystem;
		if ( $wp_filesystem ) {
			$wp_fs_ready = true;
			if ( ! file_exists( $htaccess_file ) ) {
				$wp_filesystem->put_contents( $htaccess_file, $htaccess_content, FS_CHMOD_FILE );
			}
			if ( ! file_exists( $webconfig_file ) ) {
				$wp_filesystem->put_contents( $webconfig_file, $webconfig_content, FS_CHMOD_FILE );
			}
			if ( ! file_exists( $index_file ) ) {
				$wp_filesystem->put_contents( $index_file, $index_content, FS_CHMOD_FILE );
			}
		}
	}

	if ( ! $wp_fs_ready ) {
		// Fallback: WP_Filesystem 初期化失敗時の直接書込み（FTP 認証情報なしの環境等）
		if ( ! file_exists( $htaccess_file ) ) {
			file_put_contents( $htaccess_file, $htaccess_content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Fallback when WP_Filesystem cannot initialize during GeoIP directory protection file creation. / WP_Filesystem 初期化失敗時のフォールバック (FTP 認証情報なしの環境等)。
		}
		if ( ! file_exists( $webconfig_file ) ) {
			file_put_contents( $webconfig_file, $webconfig_content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Fallback when WP_Filesystem cannot initialize during GeoIP directory protection file creation. / WP_Filesystem 初期化失敗時のフォールバック (FTP 認証情報なしの環境等)。
		}
		if ( ! file_exists( $index_file ) ) {
			file_put_contents( $index_file, $index_content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Fallback when WP_Filesystem cannot initialize during GeoIP directory protection file creation. / WP_Filesystem 初期化失敗時のフォールバック (FTP 認証情報なしの環境等)。
		}
	}

	return true;
}

/**
 * サーバータイプを検出
 *
 * @since 1.1.0
 * @return string サーバータイプ (apache|nginx|litespeed|iis|unknown)
 */
function tbipac_get_server_type() {
	if ( ! isset( $_SERVER['SERVER_SOFTWARE'] ) ) {
		return 'unknown';
	}

	$server_software = strtolower( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) );

	if ( strpos( $server_software, 'apache' ) !== false ) {
		return 'apache';
	} elseif ( strpos( $server_software, 'nginx' ) !== false ) {
		return 'nginx';
	} elseif ( strpos( $server_software, 'litespeed' ) !== false ) {
		return 'litespeed';
	} elseif ( strpos( $server_software, 'iis' ) !== false || strpos( $server_software, 'microsoft' ) !== false ) {
		return 'iis';
	}

	return 'unknown';
}

/**
 * GeoIPディレクトリが保護されているかチェック
 *
 * @since 1.1.0
 * @return array 保護状態の情報
 */
function tbipac_check_geoip_protection() {
	$dir = TBIPAC_GEOIP_DIR;
	$server_type = tbipac_get_server_type();

	$status = array(
		'directory_exists' => file_exists( $dir ),
		'htaccess_exists'  => file_exists( $dir . '.htaccess' ),
		'webconfig_exists' => file_exists( $dir . 'web.config' ),
		'index_exists'     => file_exists( $dir . 'index.php' ),
		'server_type'      => $server_type,
		'is_protected'     => false,
		'needs_manual_config' => false,
	);

	if ( ! $status['directory_exists'] ) {
		return $status;
	}

	// サーバータイプに応じた保護状態判定
	switch ( $server_type ) {
		case 'apache':
		case 'litespeed':
			$status['is_protected'] = $status['htaccess_exists'];
			break;
		case 'iis':
			$status['is_protected'] = $status['webconfig_exists'];
			break;
		case 'nginx':
			// nginxは.htaccessが効かないため手動設定が必要
			$status['needs_manual_config'] = true;
			$status['is_protected'] = false; // 確認不可能
			break;
		default:
			$status['is_protected'] = $status['htaccess_exists'] || $status['webconfig_exists'];
			break;
	}

	return $status;
}

/**
 * GeoIP Readerを取得（キャッシュ付き）
 *
 * @since 1.0.0
 * @param string $db_type データベースタイプ (country|city|asn)
 * @return Reader|null
 */
function tbipac_get_geoip_reader( $db_type = 'country' ) {
	static $readers = array();

	if ( isset( $readers[ $db_type ] ) ) {
		return $readers[ $db_type ];
	}

	try {
		switch ( $db_type ) {
			case 'country':
				if ( file_exists( TBIPAC_GEOIP_COUNTRY_DB_PATH ) ) {
					$readers[ $db_type ] = new Reader( TBIPAC_GEOIP_COUNTRY_DB_PATH );
				}
				break;
			case 'city':
				if ( file_exists( TBIPAC_GEOIP_CITY_DB_PATH ) ) {
					$readers[ $db_type ] = new Reader( TBIPAC_GEOIP_CITY_DB_PATH );
				}
				break;
			case 'asn':
				if ( file_exists( TBIPAC_GEOIP_ASN_DB_PATH ) ) {
					$readers[ $db_type ] = new Reader( TBIPAC_GEOIP_ASN_DB_PATH );
				}
				break;
			default:
				return null;
		}
	} catch ( Exception $e ) {
		return null;
	}

	return $readers[ $db_type ] ?? null;
}

/**
 * IPアドレスから地理情報を取得（キャッシュ対応）
 *
 * 同一リクエスト内は静的変数でキャッシュ、
 * 異なるリクエスト間はTransient APIでキャッシュ
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @param string $info_type 情報タイプ (country|city|asn)
 * @return array 地理情報配列
 */
function tbipac_get_geo_info( $ip, $info_type = 'country' ) {
	// 同一リクエスト内キャッシュ（静的変数）
	static $request_cache = array();
	$cache_key = $ip . ':' . $info_type;

	if ( isset( $request_cache[ $cache_key ] ) ) {
		return $request_cache[ $cache_key ];
	}

	// プライベートIPアドレスやローカルIPの場合は空の配列を返す
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		$empty_result = array(
			'country_code'                   => '',
			'country_name'                   => '',
			'country_name_ja'                => '',
			'subdivisions_name'              => '',
			'subdivisions_name_ja'           => '',
			'city_name'                      => '',
			'city_name_ja'                   => '',
			'postal_code'                    => '',
			'latitude'                       => '',
			'longitude'                      => '',
			'continent_code'                 => '',
			'continent_name'                 => '',
			'is_in_european_union'           => '',
			'autonomous_system_number'       => '',
			'autonomous_system_organization' => '',
		);
		$request_cache[ $cache_key ] = $empty_result;
		return $empty_result;
	}

	// Transientキャッシュをチェック（異なるリクエスト間）
	// マルチサイトの場合はネットワーク共有キャッシュを使用
	$transient_key = TBIPAC_GEOIP_CACHE_PREFIX . md5( $cache_key );
	$cached_result = is_multisite() ? get_site_transient( $transient_key ) : get_transient( $transient_key );
	if ( false !== $cached_result ) {
		$request_cache[ $cache_key ] = $cached_result;
		return $cached_result;
	}

	// GeoIPデータベースから取得
	$result = tbipac_get_geo_info_from_db( $ip, $info_type );

	// キャッシュに保存（マルチサイトの場合はネットワーク共有）
	$request_cache[ $cache_key ] = $result;
	if ( is_multisite() ) {
		set_site_transient( $transient_key, $result, TBIPAC_GEOIP_CACHE_EXPIRATION );
	} else {
		set_transient( $transient_key, $result, TBIPAC_GEOIP_CACHE_EXPIRATION );
	}

	return $result;
}

/**
 * GeoIPデータベースから地理情報を直接取得（キャッシュなし）
 *
 * @since 1.0.0
 * @param string $ip IPアドレス
 * @param string $info_type 情報タイプ (country|city|asn)
 * @return array 地理情報配列
 */
function tbipac_get_geo_info_from_db( $ip, $info_type = 'country' ) {
	try {
		switch ( $info_type ) {
			case 'country':
				$reader = tbipac_get_geoip_reader( 'country' );
				if ( ! $reader ) {
					return array();
				}
				$record = $reader->country( $ip );
				return array(
					'country_code'         => $record->country->isoCode ?? '',
					'country_name'         => $record->country->name ?? '',
					'country_name_ja'      => $record->country->names['ja'] ?? '',
					'continent_code'       => $record->continent->code ?? '',
					'continent_name'       => $record->continent->name ?? '',
					'is_in_european_union' => $record->country->isInEuropeanUnion ?? false,
				);

			case 'city':
				$reader = tbipac_get_geoip_reader( 'city' );
				if ( ! $reader ) {
					return array();
				}
				$record       = $reader->city( $ip );
				$subdivisions = $record->subdivisions[0] ?? null;
				return array(
					'country_code'         => $record->country->isoCode ?? '',
					'country_name'         => $record->country->name ?? '',
					'country_name_ja'      => $record->country->names['ja'] ?? '',
					'subdivisions_name'    => $subdivisions ? ( $subdivisions->name ?? '' ) : '',
					'subdivisions_name_ja' => $subdivisions ? ( $subdivisions->names['ja'] ?? '' ) : '',
					'city_name'            => $record->city->name ?? '',
					'city_name_ja'         => $record->city->names['ja'] ?? '',
					'postal_code'          => $record->postal->code ?? '',
					'latitude'             => $record->location->latitude ?? '',
					'longitude'            => $record->location->longitude ?? '',
					'continent_code'       => $record->continent->code ?? '',
					'continent_name'       => $record->continent->name ?? '',
					'is_in_european_union' => $record->country->isInEuropeanUnion ?? false,
				);

			case 'asn':
				$reader = tbipac_get_geoip_reader( 'asn' );
				if ( ! $reader ) {
					return array();
				}
				$record = $reader->asn( $ip );
				return array(
					'autonomous_system_number'       => $record->autonomousSystemNumber ?? '',
					'autonomous_system_organization' => $record->autonomousSystemOrganization ?? '',
				);

			default:
				return array();
		}
	} catch ( Exception $e ) {
		return array();
	}
}

/**
 * GeoIPキャッシュをクリア
 *
 * GeoIPデータベース更新時に呼び出す
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_clear_geoip_cache() {
	global $wpdb;

	$prefix = TBIPAC_GEOIP_CACHE_PREFIX;

	if ( is_multisite() ) {
		// マルチサイト: sitemetaテーブルから削除
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based bulk deletion of transients; delete_transient() / delete_site_transient() support single keys only. / プレフィックス指定の transient 一括削除は WP API 代替なし。delete_transient() / delete_site_transient() は個別キーのみ対応。
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE meta_key LIKE %s OR meta_key LIKE %s',
				$wpdb->sitemeta,
				'_site_transient_' . $wpdb->esc_like( $prefix ) . '%',
				'_site_transient_timeout_' . $wpdb->esc_like( $prefix ) . '%'
			)
		);
	} else {
		// シングルサイト: optionsテーブルから削除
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
}

/**
 * 現在のリクエストからアクセスログデータを生成
 *
 * @since 1.0.0
 * @param string $ip_address IPアドレス
 * @param string $block_reason ブロック理由 (null|blacklisted_ip|country_not_allowed)
 * @param string $access_type アクセスタイプ (admin|rest_api|oembed|comment|trackback|restricted|frontend)
 * @return array ログデータ配列
 */
function tbipac_build_access_log_data( $ip_address, $block_reason = null, $access_type = 'frontend', $is_cached = false ) {
	// 地理情報取得
	$geo_info = tbipac_get_geo_info( $ip_address, 'city' );
	$asn_info = tbipac_get_geo_info( $ip_address, 'asn' );

	// リクエスト情報取得
	$request_uri = '/' . trim( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$query_string = sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ?? '' ) );
	$http_method = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );

	// ヘッダー取得
	$all_headers = function_exists( 'getallheaders' ) ? getallheaders() : array();

	// アクセスされたPHPファイル名抽出
	$accessed_file = '';
	if ( preg_match( '/([^\/]+\.php)($|\?)/', $request_uri, $matches ) ) {
		$accessed_file = $matches[1];
	}

	// 関連ヘッダーのみ抽出
	$relevant_headers = array( 'X-Forwarded-For', 'X-Real-IP', 'CF-Connecting-IP' );
	$headers = array();
	foreach ( $relevant_headers as $header ) {
		if ( isset( $all_headers[ $header ] ) ) {
			$headers[ $header ] = $all_headers[ $header ];
		}
	}

	// IP判定処理時間を取得
	// 各 check_times は「リクエスト開始からの累積経過時間」(microtime(true) - $current_start) のため、
	// 最大値が総処理時間を表す（array_sum だと累積時間を足し合わせて過大評価になるため不適切）
	$check_times     = $GLOBALS['tbipac_check_times'] ?? array();
	$processing_time = ! empty( $check_times ) ? max( $check_times ) : 0;

	return array(
		'ip_address'           => $ip_address,
		'asn'                  => $asn_info['autonomous_system_number'] ?? '',
		'block_reason'         => $block_reason,
		'access_type'          => $access_type,
		'country_code'         => $geo_info['country_code'] ?? '',
		'accessed_file'        => $accessed_file,
		'http_method'          => $http_method,
		'country_name'         => $geo_info['country_name'] ?? '',
		'country_name_ja'      => $geo_info['country_name_ja'] ?? '',
		'subdivisions_name'    => $geo_info['subdivisions_name'] ?? '',
		'subdivisions_name_ja' => $geo_info['subdivisions_name_ja'] ?? '',
		'city_name'            => $geo_info['city_name'] ?? '',
		'city_name_ja'         => $geo_info['city_name_ja'] ?? '',
		'request_uri'          => $request_uri,
		'query_string'         => $query_string,
		'user_agent'           => sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ),
		'headers'              => $headers,
		'processing_time'      => $processing_time,
		'is_cached'            => $is_cached,
	);
}

/**
 * GeoLite2データベースを更新
 *
 * @since 1.0.0
 * @param string $license_key MaxMind ライセンスキー
 * @return array 更新結果
 */
function tbipac_update_geolite2_databases( $license_key ) {
	$databases = array(
		'GeoLite2-Country' => TBIPAC_GEOIP_COUNTRY_DB_PATH,
		'GeoLite2-City'    => TBIPAC_GEOIP_CITY_DB_PATH,
		'GeoLite2-ASN'     => TBIPAC_GEOIP_ASN_DB_PATH,
	);

	$success_count = 0;
	$error_messages = array();

	// GeoIPディレクトリを作成（保護ファイル含む）
	if ( ! tbipac_create_geoip_directory() ) {
		return array(
			'success' => false,
			'message' => __( 'Failed to create the GeoIP database directory.', 'trustbrain-ip-access-control' ),
		);
	}

	// 一時ディレクトリを作成（uploads内）
	$upload_dir = wp_upload_dir();
	$temp_base_dir = $upload_dir['basedir'] . '/.trustbrain-ip-access-control-temp';
	if ( ! file_exists( $temp_base_dir ) ) {
		wp_mkdir_p( $temp_base_dir );
	}

	foreach ( $databases as $db_name => $db_path ) {
		// MaxMind Download URL (permalink format)
		$download_url = sprintf(
			'https://download.maxmind.com/app/geoip_download?edition_id=%s&license_key=%s&suffix=tar.gz',
			$db_name,
			$license_key
		);

		// 一時ファイルパス
		$temp_file = $temp_base_dir . '/' . $db_name . '.tar.gz';

		// ダウンロード
		$response = wp_remote_get(
			$download_url,
			array(
				'timeout'  => 300,
				'stream'   => true,
				'filename' => $temp_file,
			)
		);

		if ( is_wp_error( $response ) ) {
			$error_messages[] = sprintf(
				/* translators: 1: database name, 2: error message */
				__( 'Failed to download %1$s: %2$s', 'trustbrain-ip-access-control' ),
				$db_name,
				$response->get_error_message()
			);
			continue;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $response_code ) {
			$error_messages[] = sprintf(
				/* translators: 1: database name, 2: response code */
				__( 'Failed to download %1$s (HTTP %2$d)', 'trustbrain-ip-access-control' ),
				$db_name,
				$response_code
			);
			wp_delete_file( $temp_file );
			continue;
		}

		// tar.gzを展開
		try {
			$phar = new PharData( $temp_file );
			$extract_dir = $temp_base_dir . '/' . $db_name;

			// ディレクトリ作成
			if ( ! file_exists( $extract_dir ) ) {
				wp_mkdir_p( $extract_dir );
			}

			// 展開
			$phar->extractTo( $extract_dir, null, true );

			// .mmdbファイルを探す
			$mmdb_file = null;
			$files = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $extract_dir ),
				RecursiveIteratorIterator::LEAVES_ONLY
			);

			foreach ( $files as $file ) {
				if ( $file->isFile() && 'mmdb' === $file->getExtension() ) {
					$mmdb_file = $file->getPathname();
					break;
				}
			}

			if ( $mmdb_file && file_exists( $mmdb_file ) ) {
				// 既存ファイルをバックアップ
				if ( file_exists( $db_path ) ) {
					$backup_path = $db_path . '.backup';
					@copy( $db_path, $backup_path );
				}

				// 新しいファイルをコピー
				if ( copy( $mmdb_file, $db_path ) ) {
					$success_count++;
					// バックアップ削除
					if ( isset( $backup_path ) && file_exists( $backup_path ) ) {
						wp_delete_file( $backup_path );
					}
				} else {
					$error_messages[] = sprintf(
						/* translators: %s: database name */
						__( 'Failed to copy file for %s.', 'trustbrain-ip-access-control' ),
						$db_name
					);
				}
			} else {
				$error_messages[] = sprintf(
					/* translators: %s: database name */
					__( 'File for %s not found.', 'trustbrain-ip-access-control' ),
					$db_name
				);
			}

			// 一時ファイル削除
			tbipac_rmdir_recursive( $extract_dir );

		} catch ( Exception $e ) {
			$error_messages[] = sprintf(
				/* translators: 1: database name, 2: error message */
				__( 'Failed to extract %1$s: %2$s', 'trustbrain-ip-access-control' ),
				$db_name,
				$e->getMessage()
			);
		}

		// 一時ファイル削除
		wp_delete_file( $temp_file );
	}

	// 一時ディレクトリ全体をクリーンアップ
	if ( file_exists( $temp_base_dir ) ) {
		tbipac_rmdir_recursive( $temp_base_dir );
	}

	// データベース更新成功時にキャッシュをクリア
	if ( $success_count > 0 ) {
		tbipac_clear_geoip_cache();

		// マルチサイトの場合は全サイトの判定結果キャッシュをクリア
		if ( is_multisite() ) {
			$sites = get_sites( array( 'fields' => 'ids' ) );
			foreach ( $sites as $blog_id ) {
				switch_to_blog( $blog_id );
				tbipac_ip_block_clear_judgment_cache();
				restore_current_blog();
			}
		} else {
			tbipac_ip_block_clear_judgment_cache();
		}
	}

	if ( $success_count === count( $databases ) ) {
		return array(
			'success' => true,
			'message' => __( 'All databases have been successfully updated.', 'trustbrain-ip-access-control' ),
		);
	} elseif ( $success_count > 0 ) {
		return array(
			'success' => false,
			'message' => sprintf(
				/* translators: 1: success count, 2: total count, 3: error messages */
				__( 'Updated %1$d/%2$d databases. Errors: %3$s', 'trustbrain-ip-access-control' ),
				$success_count,
				count( $databases ),
				implode( ', ', $error_messages )
			),
		);
	} else {
		return array(
			'success' => false,
			'message' => sprintf(
				/* translators: %s: error messages */
				__( 'Failed to update the database: %s', 'trustbrain-ip-access-control' ),
				implode( ', ', $error_messages )
			),
		);
	}
}

/**
 * ディレクトリを再帰的に削除
 *
 * @since 1.0.0
 * @param string $dir ディレクトリパス
 * @return bool
 */
function tbipac_rmdir_recursive( $dir ) {
	global $wp_filesystem;

	if ( ! file_exists( $dir ) ) {
		return true;
	}

	if ( ! is_dir( $dir ) ) {
		wp_delete_file( $dir );
		return ! file_exists( $dir );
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
			tbipac_rmdir_recursive( $path );
		} else {
			wp_delete_file( $path );
		}
	}

	return rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Fallback when WP_Filesystem cannot initialize during temporary directory cleanup of GeoLite2 database updates (e.g., environments without FTP credentials). When available, WP_Filesystem->rmdir() above takes precedence. / GeoLite2 データベース更新時の一時ディレクトリ削除で WP_Filesystem が初期化できない場合のフォールバック (FTP 認証情報なしの環境等)。利用可能時は上記の WP_Filesystem->rmdir() が優先される。
}
