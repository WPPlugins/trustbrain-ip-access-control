<?php
/**
 * IP Access Control IP Block Analysis Page
 *
 * IPブロック統計・分析ページ
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 権限チェック
if ( ! current_user_can( 'manage_options' ) ) {
	tbipac_permission_denied();
}

// マルチサイト判定
$tbipac_is_multisite = is_multisite();
$tbipac_is_network_admin = $tbipac_is_multisite && is_network_admin();

// blog_idフィルター取得
$tbipac_blog_id_filter = isset( $_GET['blog_id'] ) ? intval( $_GET['blog_id'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for retrieving blog ID; value is sanitized before use and this handler involves no data mutation. / ブログID取得用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。

// マルチサイトのネットワーク管理画面の場合のblog_id処理
if ( $tbipac_is_network_admin ) {
	// デフォルトは全サイト（0）
	if ( null === $tbipac_blog_id_filter ) {
		$tbipac_blog_id_filter = 0;
	}
} else {
	// 通常の管理画面では現在のサイトのみ
	$tbipac_blog_id_filter = null;
}

// マルチサイトの場合、サイト一覧を取得
$tbipac_sites_list = array();
if ( $tbipac_is_multisite ) {
	$tbipac_sites = get_sites( array( 'number' => 100 ) );
	foreach ( $tbipac_sites as $tbipac_site ) {
		$tbipac_sites_list[ $tbipac_site->blog_id ] = $tbipac_site->blogname ?: $tbipac_site->domain . $tbipac_site->path;
	}
}


// 期間フィルター（デフォルト: 過去30日間）
$tbipac_period = isset( $_GET['period'] ) ? sanitize_text_field( wp_unslash( $_GET['period'] ) ) : '30days'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for display filtering; value is sanitized before use and this handler involves no data mutation. / 表示絞り込み用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。

// 不正な値はデフォルトにフォールバック (空文字を SQL の DATETIME 比較に渡すと MySQL がエラーになるため)
$tbipac_valid_periods = array( '24hours', '7days', '30days', '90days', 'all' );
if ( ! in_array( $tbipac_period, $tbipac_valid_periods, true ) ) {
	$tbipac_period = '30days';
}

$tbipac_start_date = '';
$tbipac_end_date = gmdate( 'Y-m-d 23:59:59' );

switch ( $tbipac_period ) {
	case '24hours':
		$tbipac_start_date = gmdate( 'Y-m-d H:i:s', strtotime( '-24 hours' ) );
		break;
	case '7days':
		$tbipac_start_date = gmdate( 'Y-m-d 00:00:00', strtotime( '-7 days' ) );
		break;
	case '30days':
		$tbipac_start_date = gmdate( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
		break;
	case '90days':
		$tbipac_start_date = gmdate( 'Y-m-d 00:00:00', strtotime( '-90 days' ) );
		break;
	case 'all':
		$tbipac_start_date = '1000-01-01 00:00:00'; // MySQL DATETIME の最小値（実質「すべての期間」）。空文字を渡すと strict mode の MySQL で「Incorrect DATETIME value: ''」エラーになるため。
		break;
}

$tbipac_date_args = array(
	'blog_id'    => $tbipac_blog_id_filter,
	'start_date' => $tbipac_start_date,
	'end_date'   => $tbipac_end_date,
);

// wpdbとテーブル名を先に定義
global $wpdb;
$tbipac_table_name = $wpdb->base_prefix . 'tbipac_ip_block_access_logs';

// blog_id条件: 0 はフィルタなし(全サイト), それ以外は対象 blog_id。
// SQL内で `(%d = 0 OR blog_id = %d)` の skip-flag パターンとして扱い、
// 文字列補間を排除して prepare() の placeholder のみで完結させる。
if ( null === $tbipac_blog_id_filter ) {
	// 現在のサイトのみ
	$tbipac_blog_filter = (int) get_current_blog_id();
} elseif ( 0 === $tbipac_blog_id_filter ) {
	// 全サイト（条件なし）
	$tbipac_blog_filter = 0;
} else {
	// 特定のサイト
	$tbipac_blog_filter = (int) $tbipac_blog_id_filter;
}

// 統計データ取得
$tbipac_country_stats = tbipac_access_logger_get_country_stats( $tbipac_date_args );
$tbipac_block_reason_stats = tbipac_access_logger_get_block_reason_stats( $tbipac_date_args );
$tbipac_access_target_stats = tbipac_access_logger_get_access_target_stats( $tbipac_date_args );

// ブロック数計算（post_request以外 = 全ブロック）
// blog_filter は skip-flag パターン: 0 のときフィルタ無効、それ以外は対象 blog_id。
if ( ! empty( $tbipac_start_date ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_blocked_count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d) AND timestamp >= %s AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
} else {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_blocked_count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d) AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
}

// キャッシュ統計（ブロック時のみ）
if ( ! empty( $tbipac_start_date ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_hit_count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE is_cached = 1 AND (%d = 0 OR blog_id = %d) AND timestamp >= %s AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_miss_count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE is_cached = 0 AND block_reason != 'post_request' AND (%d = 0 OR blog_id = %d) AND timestamp >= %s AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_hit_avg_time = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT AVG(processing_time) FROM %i WHERE is_cached = 1 AND (%d = 0 OR blog_id = %d) AND processing_time IS NOT NULL AND timestamp >= %s AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_miss_avg_time = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT AVG(processing_time) FROM %i WHERE is_cached = 0 AND block_reason != 'post_request' AND (%d = 0 OR blog_id = %d) AND processing_time IS NOT NULL AND timestamp >= %s AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
} else {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_hit_count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE is_cached = 1 AND (%d = 0 OR blog_id = %d) AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_miss_count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE is_cached = 0 AND block_reason != 'post_request' AND (%d = 0 OR blog_id = %d) AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_hit_avg_time = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT AVG(processing_time) FROM %i WHERE is_cached = 1 AND (%d = 0 OR blog_id = %d) AND processing_time IS NOT NULL AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_cache_miss_avg_time = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT AVG(processing_time) FROM %i WHERE is_cached = 0 AND block_reason != 'post_request' AND (%d = 0 OR blog_id = %d) AND processing_time IS NOT NULL AND timestamp <= %s",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
}

// キャッシュヒット率計算
$tbipac_total_block_count = $tbipac_cache_hit_count + $tbipac_cache_miss_count;
$tbipac_cache_hit_rate = $tbipac_total_block_count > 0 ? ( $tbipac_cache_hit_count / $tbipac_total_block_count ) * 100 : 0;

// 期間に応じたグループ化（DATE_FORMAT書式は静的SQLとして埋め込む。
// prepare() 内では %% で % をエスケープ）。
$tbipac_interval_label = __( 'Daily', 'trustbrain-ip-access-control' );
if ( '24hours' === $tbipac_period ) {
	$tbipac_interval_label = __( 'Hourly', 'trustbrain-ip-access-control' );
}
$tbipac_is_hourly = ( '24hours' === $tbipac_period );

// アクセス推移
if ( ! empty( $tbipac_start_date ) ) {
	if ( $tbipac_is_hourly ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
		$tbipac_access_trend = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(timestamp, '%%Y-%%m-%%d %%H:00:00') as date_label, COUNT(*) as blocked_count
				FROM %i
				WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
				AND timestamp >= %s AND timestamp <= %s
				GROUP BY date_label ORDER BY date_label ASC",
				$tbipac_table_name,
				$tbipac_blog_filter,
				$tbipac_blog_filter,
				$tbipac_start_date,
				$tbipac_end_date
			)
		);
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
		$tbipac_access_trend = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(timestamp, '%%Y-%%m-%%d') as date_label, COUNT(*) as blocked_count
				FROM %i
				WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
				AND timestamp >= %s AND timestamp <= %s
				GROUP BY date_label ORDER BY date_label ASC",
				$tbipac_table_name,
				$tbipac_blog_filter,
				$tbipac_blog_filter,
				$tbipac_start_date,
				$tbipac_end_date
			)
		);
	}
} else {
	if ( $tbipac_is_hourly ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
		$tbipac_access_trend = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(timestamp, '%%Y-%%m-%%d %%H:00:00') as date_label, COUNT(*) as blocked_count
				FROM %i
				WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
				AND timestamp <= %s
				GROUP BY date_label ORDER BY date_label ASC",
				$tbipac_table_name,
				$tbipac_blog_filter,
				$tbipac_blog_filter,
				$tbipac_end_date
			)
		);
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
		$tbipac_access_trend = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(timestamp, '%%Y-%%m-%%d') as date_label, COUNT(*) as blocked_count
				FROM %i
				WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
				AND timestamp <= %s
				GROUP BY date_label ORDER BY date_label ASC",
				$tbipac_table_name,
				$tbipac_blog_filter,
				$tbipac_blog_filter,
				$tbipac_end_date
			)
		);
	}
}

// IPアドレス別ランキング（TOP20）- ブロックされたアクセスのみ
if ( ! empty( $tbipac_start_date ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_ip_ranking = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ip_address, asn, country_code, country_name, country_name_ja, subdivisions_name, subdivisions_name_ja, city_name, city_name_ja, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
			AND timestamp >= %s AND timestamp <= %s
			GROUP BY ip_address, asn, country_code, country_name, country_name_ja, subdivisions_name, subdivisions_name_ja, city_name, city_name_ja
			ORDER BY access_count DESC LIMIT 20",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
} else {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_ip_ranking = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ip_address, asn, country_code, country_name, country_name_ja, subdivisions_name, subdivisions_name_ja, city_name, city_name_ja, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
			AND timestamp <= %s
			GROUP BY ip_address, asn, country_code, country_name, country_name_ja, subdivisions_name, subdivisions_name_ja, city_name, city_name_ja
			ORDER BY access_count DESC LIMIT 20",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
}

// バックエンドPHP（TOP30）- ブロックされたPHPファイルへのアクセス
if ( ! empty( $tbipac_start_date ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_backend_php_files = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT accessed_file, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
			AND accessed_file IS NOT NULL AND accessed_file != ''
			AND timestamp >= %s AND timestamp <= %s
			GROUP BY accessed_file ORDER BY access_count DESC LIMIT 30",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
} else {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_backend_php_files = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT accessed_file, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
			AND accessed_file IS NOT NULL AND accessed_file != ''
			AND timestamp <= %s
			GROUP BY accessed_file ORDER BY access_count DESC LIMIT 30",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
}

// フロントURI（TOP30）- ブロックされたフロントエンドURIへのアクセス
if ( ! empty( $tbipac_start_date ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_frontend_uris = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT request_uri, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
			AND request_uri IS NOT NULL AND request_uri != ''
			AND (accessed_file IS NULL OR accessed_file = '')
			AND timestamp >= %s AND timestamp <= %s
			GROUP BY request_uri ORDER BY access_count DESC LIMIT 30",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_start_date,
			$tbipac_end_date
		)
	);
} else {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregation query on a custom log table; no WP API equivalent. Cache is not used for real-time admin screen display. / カスタムログテーブルへの集計クエリのためWP API代替不可。管理画面のリアルタイム表示のためキャッシュ未使用。
	$tbipac_frontend_uris = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT request_uri, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != 'post_request' AND (%d = 0 OR blog_id = %d)
			AND request_uri IS NOT NULL AND request_uri != ''
			AND (accessed_file IS NULL OR accessed_file = '')
			AND timestamp <= %s
			GROUP BY request_uri ORDER BY access_count DESC LIMIT 30",
			$tbipac_table_name,
			$tbipac_blog_filter,
			$tbipac_blog_filter,
			$tbipac_end_date
		)
	);
}

// 時間帯別アクセス統計（ブロックされたアクセスのみ）
$tbipac_hourly_stats = tbipac_access_logger_get_hourly_stats( $tbipac_date_args );

// 曜日別アクセス統計（ブロックされたアクセスのみ）
$tbipac_weekday_stats = tbipac_access_logger_get_weekday_stats( $tbipac_date_args );
?>

<div class="wrap trustbrain-ip-access-control-page">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<!-- 固定ナビゲーション -->
	<div id="tb-section-nav" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 10px 15px; margin: 0 0 15px 0; position: sticky; top: 32px; z-index: 100;">
		<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
			<div style="display: flex; flex-wrap: wrap; gap: 5px;">
				<a href="#section-summary" class="button button-small"><?php esc_html_e( 'Summary', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-trend" class="button button-small"><?php esc_html_e( 'Block trend', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-distribution" class="button button-small"><?php esc_html_e( 'Access distribution', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-hourly-weekday" class="button button-small"><?php esc_html_e( 'By hour / weekday', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-ip-ranking" class="button button-small"><?php esc_html_e( 'IP ranking', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-access-detail" class="button button-small"><?php esc_html_e( 'Access details', 'trustbrain-ip-access-control' ); ?></a>
			</div>
			<form method="get" action="" style="margin: 0; display: flex; gap: 10px; align-items: center;">
				<input type="hidden" name="page" value="trustbrain-ip-access-control-analysis">
				<?php if ( $tbipac_is_network_admin ) : ?>
				<select name="blog_id" onchange="this.form.submit()">
					<option value="0" <?php selected( $tbipac_blog_id_filter, 0 ); ?>><?php esc_html_e( 'All sites', 'trustbrain-ip-access-control' ); ?></option>
					<?php foreach ( $tbipac_sites_list as $tbipac_site_id => $tbipac_site_name ) : ?>
						<option value="<?php echo esc_attr( $tbipac_site_id ); ?>" <?php selected( $tbipac_blog_id_filter, $tbipac_site_id ); ?>>
							<?php echo esc_html( $tbipac_site_name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php endif; ?>
				<select name="period" onchange="this.form.submit()">
					<option value="24hours" <?php selected( $tbipac_period, '24hours' ); ?>><?php esc_html_e( 'Last 24 hours', 'trustbrain-ip-access-control' ); ?></option>
					<option value="7days" <?php selected( $tbipac_period, '7days' ); ?>><?php esc_html_e( 'Last 7 days', 'trustbrain-ip-access-control' ); ?></option>
					<option value="30days" <?php selected( $tbipac_period, '30days' ); ?>><?php esc_html_e( 'Last 30 days', 'trustbrain-ip-access-control' ); ?></option>
					<option value="90days" <?php selected( $tbipac_period, '90days' ); ?>><?php esc_html_e( 'Last 90 days', 'trustbrain-ip-access-control' ); ?></option>
					<option value="all" <?php selected( $tbipac_period, 'all' ); ?>><?php esc_html_e( 'All', 'trustbrain-ip-access-control' ); ?></option>
				</select>
			</form>
		</div>
	</div>

	<!-- サマリー -->
	<div id="section-summary">
	<div class="trustbrain-ip-access-control-summary-cards" style="display: flex; gap: 15px; flex-wrap: wrap;">
		<div class="card" style="flex: 1; min-width: 150px; margin: 0; text-align: center;">
			<h3 style="margin: 0 0 10px 0; font-size: 14px; color: #666;"><?php esc_html_e( 'Block count', 'trustbrain-ip-access-control' ); ?></h3>
			<p style="font-size: 48px; font-weight: bold; margin: 0; color: #dc3232;">
				<?php echo number_format( $tbipac_blocked_count ); ?>
			</p>
		</div>
		<div class="card" style="flex: 1; min-width: 150px; margin: 0; text-align: center;">
			<h3 style="margin: 0 0 10px 0; font-size: 14px; color: #666;">
				<?php esc_html_e( 'Without cache', 'trustbrain-ip-access-control' ); ?>
				<span style="display: block; font-size: 11px; font-weight: normal;"><?php esc_html_e( 'Average processing time', 'trustbrain-ip-access-control' ); ?></span>
			</h3>
			<p style="font-size: 32px; font-weight: bold; margin: 0; color: #23282d;">
				<?php echo $tbipac_cache_miss_avg_time !== null ? esc_html( number_format( $tbipac_cache_miss_avg_time * 1000, 1 ) ) : '-'; ?>
				<span style="font-size: 16px;">ms</span>
			</p>
		</div>
		<div class="card" style="flex: 1; min-width: 150px; margin: 0; text-align: center;">
			<h3 style="margin: 0 0 10px 0; font-size: 14px; color: #666;">
				<?php esc_html_e( 'Cache hit', 'trustbrain-ip-access-control' ); ?>
				<span style="display: block; font-size: 11px; font-weight: normal;"><?php esc_html_e( 'Average processing time', 'trustbrain-ip-access-control' ); ?></span>
			</h3>
			<p style="font-size: 32px; font-weight: bold; margin: 0; color: #23282d;">
				<?php echo $tbipac_cache_hit_avg_time !== null ? esc_html( number_format( $tbipac_cache_hit_avg_time * 1000, 1 ) ) : '-'; ?>
				<span style="font-size: 16px;">ms</span>
			</p>
		</div>
		<div class="card" style="flex: 1; min-width: 150px; margin: 0; text-align: center;">
			<h3 style="margin: 0 0 10px 0; font-size: 14px; color: #666;">
				<?php esc_html_e( 'Cache hit rate', 'trustbrain-ip-access-control' ); ?>
				<span style="display: block; font-size: 11px; font-weight: normal;">
					(<?php echo number_format( $tbipac_cache_hit_count ); ?> / <?php echo number_format( $tbipac_total_block_count ); ?>)
				</span>
			</h3>
			<p style="font-size: 32px; font-weight: bold; margin: 0; color: #23282d;">
				<?php echo esc_html( number_format( $tbipac_cache_hit_rate, 1 ) ); ?>
				<span style="font-size: 16px;">%</span>
			</p>
		</div>
	</div>
	</div>

	<!-- ブロック推移グラフ -->
	<div id="section-trend" class="card">
		<?php /* translators: %s: interval label (e.g. daily, weekly) */ ?>
	<h2><?php printf( esc_html__( 'Block trend (%s)', 'trustbrain-ip-access-control' ), esc_html( $tbipac_interval_label ) ); ?></h2>
		<?php if ( ! empty( $tbipac_access_trend ) ) : ?>
			<div style="position: relative; width: 100%; height: 350px;"><canvas id="block-trend-chart"></canvas></div>

			<!-- 詳細データテーブル -->
			<details style="margin-top: 20px;">
				<summary style="cursor: pointer; padding: 10px; background: #f0f0f1; border-radius: 3px;"><?php esc_html_e( 'Show detailed data', 'trustbrain-ip-access-control' ); ?></summary>
				<div style="margin-top: 10px; overflow-x: auto;">
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width: 200px;"><?php esc_html_e( 'Date/time', 'trustbrain-ip-access-control' ); ?></th>
								<th style="width: 120px;"><?php esc_html_e( 'Block count', 'trustbrain-ip-access-control' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $tbipac_access_trend as $tbipac_trend ) : ?>
								<tr>
									<td><?php echo esc_html( $tbipac_trend->date_label ); ?></td>
									<td style="color: #dc3232;"><?php echo number_format( $tbipac_trend->blocked_count ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</details>
		<?php else : ?>
			<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
		<?php endif; ?>
	</div>

	<!-- アクセス分布 -->
	<div id="section-distribution" class="card" style="margin-top: 20px;">
		<h2><?php esc_html_e( 'Access distribution', 'trustbrain-ip-access-control' ); ?></h2>
		<div style="display: flex; gap: 20px; flex-wrap: wrap;">
			<!-- 国別円グラフ -->
			<div style="flex: 1; min-width: 300px;">
				<h3><?php esc_html_e( 'By country', 'trustbrain-ip-access-control' ); ?></h3>
				<?php if ( ! empty( $tbipac_country_stats ) ) : ?>
					<div style="position: relative; width: 100%; height: 400px;"><canvas id="country-pie-chart"></canvas></div>
				<?php else : ?>
					<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- アクセス対象別円グラフ -->
			<div style="flex: 1; min-width: 300px;">
				<h3><?php esc_html_e( 'By access target', 'trustbrain-ip-access-control' ); ?></h3>
				<?php if ( ! empty( $tbipac_access_target_stats ) ) : ?>
					<div style="position: relative; width: 100%; height: 400px;"><canvas id="access-target-pie-chart"></canvas></div>
				<?php else : ?>
					<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- 時間帯別・曜日別アクセス分布 -->
	<div id="section-hourly-weekday" class="card" style="margin-top: 20px;">
		<h2><?php esc_html_e( 'Distribution by hour and weekday', 'trustbrain-ip-access-control' ); ?></h2>
		<div style="display: flex; gap: 20px; flex-wrap: wrap;">
			<!-- 時間帯別円グラフ -->
			<div style="flex: 1; min-width: 300px;">
				<h3><?php esc_html_e( 'By hour', 'trustbrain-ip-access-control' ); ?></h3>
				<?php if ( ! empty( $tbipac_hourly_stats ) ) : ?>
					<div style="position: relative; width: 100%; height: 400px;"><canvas id="hourly-pie-chart"></canvas></div>
				<?php else : ?>
					<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- 曜日別円グラフ -->
			<div style="flex: 1; min-width: 300px;">
				<h3><?php esc_html_e( 'By weekday', 'trustbrain-ip-access-control' ); ?></h3>
				<?php if ( ! empty( $tbipac_weekday_stats ) ) : ?>
					<div style="position: relative; width: 100%; height: 400px;"><canvas id="weekday-pie-chart"></canvas></div>
				<?php else : ?>
					<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- IPアドレス別ランキング -->
	<div id="section-ip-ranking" class="card" style="margin-top: 20px;">
		<h2><?php esc_html_e( 'Access ranking by IP address (TOP 20)', 'trustbrain-ip-access-control' ); ?></h2>
		<?php if ( ! empty( $tbipac_ip_ranking ) ) : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width: 40px;"><?php esc_html_e( '#', 'trustbrain-ip-access-control' ); ?></th>
						<th style="width: 120px;"><?php esc_html_e( 'IP address', 'trustbrain-ip-access-control' ); ?></th>
						<th style="width: 50px;"><?php esc_html_e( 'Country', 'trustbrain-ip-access-control' ); ?></th>
						<th style="width: 80px;"><?php esc_html_e( 'AS number', 'trustbrain-ip-access-control' ); ?></th>
						<th style="width: 100px;"><?php esc_html_e( 'Country name', 'trustbrain-ip-access-control' ); ?></th>
						<th style="width: 100px;"><?php esc_html_e( 'Region', 'trustbrain-ip-access-control' ); ?></th>
						<th style="width: 100px;"><?php esc_html_e( 'City', 'trustbrain-ip-access-control' ); ?></th>
						<th style="width: 80px;"><?php esc_html_e( 'Block count', 'trustbrain-ip-access-control' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$tbipac_rank = 1;
					foreach ( $tbipac_ip_ranking as $tbipac_ip_stat ) :
						?>
						<tr>
							<td><?php echo esc_html( $tbipac_rank ); ?></td>
							<td>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=trustbrain-ip-access-control-logs&ip_address=' . urlencode( $tbipac_ip_stat->ip_address ) ) ); ?>">
									<?php echo esc_html( $tbipac_ip_stat->ip_address ); ?>
								</a>
							</td>
							<td>
								<?php if ( ! empty( $tbipac_ip_stat->country_code ) ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=trustbrain-ip-access-control-logs&country_code=' . urlencode( $tbipac_ip_stat->country_code ) ) ); ?>">
										<?php echo esc_html( $tbipac_ip_stat->country_code ); ?>
									</a>
								<?php else : ?>
									-
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty( $tbipac_ip_stat->asn ) ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=trustbrain-ip-access-control-logs&asn=' . urlencode( $tbipac_ip_stat->asn ) ) ); ?>">
										<?php echo esc_html( $tbipac_ip_stat->asn ); ?>
									</a>
								<?php else : ?>
									-
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $tbipac_ip_stat->country_name_ja ?: $tbipac_ip_stat->country_name ?: '-' ); ?></td>
							<td><?php echo esc_html( $tbipac_ip_stat->subdivisions_name_ja ?: $tbipac_ip_stat->subdivisions_name ?: '-' ); ?></td>
							<td><?php echo esc_html( $tbipac_ip_stat->city_name_ja ?: $tbipac_ip_stat->city_name ?: '-' ); ?></td>
							<td style="text-align: right;"><?php echo number_format( $tbipac_ip_stat->access_count ); ?></td>
						</tr>
						<?php
						$tbipac_rank++;
					endforeach;
					?>
				</tbody>
			</table>
		<?php else : ?>
			<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
		<?php endif; ?>
	</div>

	<!-- バックエンドPHPとフロントURI -->
	<div id="section-access-detail" class="card" style="margin-top: 20px;">
		<h2><?php esc_html_e( 'Access detail statistics (TOP 30)', 'trustbrain-ip-access-control' ); ?></h2>

		<div style="display: flex; gap: 20px; flex-wrap: wrap;">
			<!-- バックエンドPHP -->
			<div style="flex: 1; min-width: 300px;">
				<h3><?php esc_html_e( 'Backend PHP', 'trustbrain-ip-access-control' ); ?></h3>
				<?php if ( ! empty( $tbipac_backend_php_files ) ) : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'PHP file', 'trustbrain-ip-access-control' ); ?></th>
								<th style="width: 100px;"><?php esc_html_e( 'Block count', 'trustbrain-ip-access-control' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $tbipac_backend_php_files as $tbipac_file ) : ?>
								<tr>
									<td><?php echo esc_html( $tbipac_file->accessed_file ); ?></td>
									<td style="text-align: right; font-family: monospace;"><?php echo number_format( $tbipac_file->access_count ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- フロントURI -->
			<div style="flex: 1; min-width: 300px;">
				<h3><?php esc_html_e( 'Frontend URI', 'trustbrain-ip-access-control' ); ?></h3>
				<?php if ( ! empty( $tbipac_frontend_uris ) ) : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'URI', 'trustbrain-ip-access-control' ); ?></th>
								<th style="width: 100px;"><?php esc_html_e( 'Block count', 'trustbrain-ip-access-control' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $tbipac_frontend_uris as $tbipac_uri ) : ?>
								<tr>
									<td style="word-break: break-all;"><?php echo esc_html( $tbipac_uri->request_uri ); ?></td>
									<td style="text-align: right; font-family: monospace;"><?php echo number_format( $tbipac_uri->access_count ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p><?php esc_html_e( 'No data available.', 'trustbrain-ip-access-control' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<?php
// チャートデータをJSに渡す
$tbipac_analysis_data = array();

if ( ! empty( $tbipac_access_trend ) ) {
	$tbipac_analysis_data['accessTrend'] = array_map(
		function( $tbipac_trend ) use ( $tbipac_period ) {
			$label = ( '24hours' === $tbipac_period )
				? wp_date( 'H:i', strtotime( $tbipac_trend->date_label . ' UTC' ) )
				: wp_date( 'm/d', strtotime( $tbipac_trend->date_label . ' UTC' ) );
			return array(
				'label' => $label,
				'count' => intval( $tbipac_trend->blocked_count ),
			);
		},
		$tbipac_access_trend
	);
}

if ( ! empty( $tbipac_country_stats ) ) {
	$tbipac_analysis_data['countryStats'] = array_map(
		function( $stat ) {
			return array(
				'label' => $stat->country_name_ja ?: $stat->country_name ?: $stat->country_code,
				'count' => intval( $stat->access_count ),
			);
		},
		$tbipac_country_stats
	);
}

if ( ! empty( $tbipac_access_target_stats ) ) {
	$tbipac_analysis_data['accessTargetStats'] = array_map(
		function( $stat ) {
			return array(
				'label' => $stat['label'],
				'count' => intval( $stat['count'] ),
			);
		},
		$tbipac_access_target_stats
	);
}

if ( ! empty( $tbipac_hourly_stats ) ) {
	$tbipac_analysis_data['hourlyStats'] = array_map(
		function( $stat ) {
			return array(
				'label' => $stat->hour . '時',
				'count' => intval( $stat->access_count ),
			);
		},
		$tbipac_hourly_stats
	);
}

if ( ! empty( $tbipac_weekday_stats ) ) {
	$tbipac_weekday_labels_for_js = array( '', '日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日' );
	$tbipac_analysis_data['weekdayStats'] = array_map(
		function( $stat ) use ( $tbipac_weekday_labels_for_js ) {
			return array(
				'label' => $tbipac_weekday_labels_for_js[ intval( $stat->day_of_week ) ] ?? '',
				'count' => intval( $stat->access_count ),
			);
		},
		$tbipac_weekday_stats
	);
}

if ( ! empty( $tbipac_analysis_data ) ) {
	$tbipac_inline_data_js = '';
	foreach ( $tbipac_analysis_data as $tbipac_key => $tbipac_value ) {
		$tbipac_inline_data_js .= 'tbipacAnalysis.' . $tbipac_key . ' = ' . wp_json_encode( $tbipac_value ) . ';';
	}
	wp_add_inline_script( 'trustbrain-ip-access-control-analysis', $tbipac_inline_data_js, 'before' );
}
?>

