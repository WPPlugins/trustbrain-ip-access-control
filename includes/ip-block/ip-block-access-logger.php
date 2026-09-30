<?php
/**
 * IP Access Control IP Block Access Logger
 *
 * IPブロックアクセスログ記録関数
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * アクセスログテーブル名を取得
 *
 * @since 1.0.0
 * @return string テーブル名
 */
function tbipac_access_logger_get_table_name() {
	global $wpdb;
	return $wpdb->base_prefix . 'tbipac_ip_block_access_logs';
}

/**
 * アクセスログを記録
 *
 * @since 1.0.0
 * @param array $data ログデータ
 * @return int|false 挿入されたログID、失敗時false
 */
function tbipac_access_logger_log_access( $data ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$log_data = array(
		'blog_id'              => get_current_blog_id(),
		'timestamp'            => gmdate( 'Y-m-d H:i:s' ), // UTC で保存
		'ip_address'           => sanitize_text_field( $data['ip_address'] ?? '' ),
		'asn'                  => sanitize_key( $data['asn'] ?? '' ),
		'block_reason'         => sanitize_key( $data['block_reason'] ?? null ),
		'access_type'          => sanitize_key( $data['access_type'] ?? '' ),
		'country_code'         => sanitize_text_field( $data['country_code'] ?? '' ),
		'accessed_file'        => sanitize_text_field( $data['accessed_file'] ?? '' ),
		'http_method'          => sanitize_key( $data['http_method'] ?? '' ),
		'country_name'         => sanitize_text_field( $data['country_name'] ?? '' ),
		'country_name_ja'      => sanitize_text_field( $data['country_name_ja'] ?? '' ),
		'subdivisions_name'    => sanitize_text_field( $data['subdivisions_name'] ?? '' ),
		'subdivisions_name_ja' => sanitize_text_field( $data['subdivisions_name_ja'] ?? '' ),
		'city_name'            => sanitize_text_field( $data['city_name'] ?? '' ),
		'city_name_ja'         => sanitize_text_field( $data['city_name_ja'] ?? '' ),
		'request_uri'          => sanitize_text_field( $data['request_uri'] ?? '' ),
		'query_string'         => sanitize_text_field( $data['query_string'] ?? '' ),
		'user_agent'           => wp_strip_all_tags( $data['user_agent'] ?? '' ),
		'headers'              => wp_json_encode( $data['headers'] ?? array() ),
		'processing_time'      => floatval( $data['processing_time'] ?? 0 ),
		'is_cached'            => ! empty( $data['is_cached'] ) ? 1 : 0,
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- INSERT into a custom table; no WP API equivalent. No caching layer applies to the dedicated table. / カスタムテーブルへの INSERT のため WP API 代替不可。専用テーブルのためキャッシュ層は適用されない。
	$result = $wpdb->insert( $table_name, $log_data );

	if ( false === $result ) {
		return false;
	}

	return $wpdb->insert_id;
}

/**
 * ログを取得
 *
 * SQL 構築の安全性:
 *   - WHERE 句は $where_parts に静的 SQL 構文 + プレースホルダ (%d/%s) のみ追加
 *   - ユーザー入力値は $where_values に分けて prepare() 引数経由で渡す
 *   - $where_sql に文字列補間されるのは静的 SQL リテラルのみ
 *   - 8 種類のフィルタを任意組み合わせ可能なため、静的リテラル化による分岐展開は非現実的
 *   - カスタムログテーブル (tbipac_ip_block_access_logs) のためキャッシュ層なし
 *
 * @since 1.0.0
 * @param array $args 検索条件
 * @return array ログ配列
 */
function tbipac_access_logger_get_logs( $args = array() ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$defaults = array(
		'blog_id'       => null, // null: 現在のブログ, 0: 全サイト, 数値: 指定サイト
		'block_reason'  => '',
		'country_code'  => '',
		'access_type'   => '',
		'ip_address'    => '',
		'asn'           => '',
		'start_date'    => '',
		'end_date'      => '',
		'limit'         => 50,
		'offset'        => 0,
		'order'         => 'DESC',
	);

	$args = wp_parse_args( $args, $defaults );

	// WHERE句構築: 各フラグメントは「静的SQL構文 + %s/%d プレースホルダ」のみ。
	// ユーザー入力値は $where_values に分けて prepare へ渡す。
	$where_parts  = array( '1=1' );
	$where_values = array();

	// blog_id フィルター
	if ( null === $args['blog_id'] ) {
		// デフォルト: 現在のサイトのみ
		$where_parts[] = 'blog_id = %d';
		$where_values[] = get_current_blog_id();
	} elseif ( 0 !== $args['blog_id'] ) {
		// 特定のサイト
		$where_parts[] = 'blog_id = %d';
		$where_values[] = (int) $args['blog_id'];
	}
	// blog_id = 0 の場合は全サイト（フィルターなし）

	if ( ! empty( $args['block_reason'] ) ) {
		if ( 'blocked' === $args['block_reason'] ) {
			// ブロックのみ = post_request 以外
			$where_parts[]  = 'block_reason != %s';
			$where_values[] = 'post_request';
		} elseif ( 'is_cached' === $args['block_reason'] ) {
			// キャッシュヒットのみ
			$where_parts[]  = 'is_cached = %d';
			$where_values[] = 1;
		} else {
			$where_parts[]  = 'block_reason = %s';
			$where_values[] = $args['block_reason'];
		}
	}

	if ( ! empty( $args['country_code'] ) ) {
		$where_parts[]  = 'country_code = %s';
		$where_values[] = $args['country_code'];
	}

	if ( ! empty( $args['access_type'] ) ) {
		$where_parts[]  = 'access_type = %s';
		$where_values[] = $args['access_type'];
	}

	if ( ! empty( $args['ip_address'] ) ) {
		$where_parts[]  = 'ip_address = %s';
		$where_values[] = $args['ip_address'];
	}

	if ( ! empty( $args['asn'] ) ) {
		$where_parts[]  = 'asn = %s';
		$where_values[] = $args['asn'];
	}

	if ( ! empty( $args['start_date'] ) ) {
		$where_parts[]  = 'timestamp >= %s';
		$where_values[] = $args['start_date'];
	}

	if ( ! empty( $args['end_date'] ) ) {
		$where_parts[]  = 'timestamp <= %s';
		$where_values[] = $args['end_date'];
	}

	$where_sql = implode( ' AND ', $where_parts );

	$prepare_args = array_merge(
		array( $table_name ),
		$where_values,
		array( (int) $args['limit'], (int) $args['offset'] )
	);

	// ASC/DESC は静的SQLとして2分岐。動的キーワードを SQL に補間しない。
	if ( 'ASC' === strtoupper( $args['order'] ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic WHERE composed of static SQL fragments only; user values flow through prepare() args. See function docblock for full safety rationale. / 動的 WHERE 句は静的 SQL 構文のみ補間。ユーザー値は prepare() 引数経由。詳細は本関数 docblock 参照。
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY timestamp ASC LIMIT %d OFFSET %d", $prepare_args ) );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic WHERE composed of static SQL fragments only; user values flow through prepare() args. See function docblock for full safety rationale. / 動的 WHERE 句は静的 SQL 構文のみ補間。ユーザー値は prepare() 引数経由。詳細は本関数 docblock 参照。
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY timestamp DESC LIMIT %d OFFSET %d", $prepare_args ) );
}

/**
 * ログ件数を取得
 *
 * SQL 構築の安全性:
 *   - WHERE 句は $where に静的 SQL 構文 + プレースホルダ (%d/%s) のみ追加
 *   - ユーザー入力値は $where_values に分けて prepare() 引数経由で渡す
 *   - $where_clause に文字列補間されるのは静的 SQL リテラルのみ
 *   - 8 種類のフィルタを任意組み合わせ可能なため、静的リテラル化による分岐展開は非現実的
 *   - カスタムログテーブル (tbipac_ip_block_access_logs) のためキャッシュ層なし
 *
 * @since 1.0.0
 * @param array $args 検索条件
 * @return int ログ件数
 */
function tbipac_access_logger_get_logs_count( $args = array() ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$where = array( '1=1' );
	$where_values = array();

	// blog_id フィルター
	$blog_id = isset( $args['blog_id'] ) ? $args['blog_id'] : null;
	if ( null === $blog_id ) {
		// デフォルト: 現在のサイトのみ
		$where[] = 'blog_id = %d';
		$where_values[] = get_current_blog_id();
	} elseif ( 0 !== $blog_id ) {
		// 特定のサイト
		$where[] = 'blog_id = %d';
		$where_values[] = (int) $blog_id;
	}
	// blog_id = 0 の場合は全サイト（フィルターなし）

	if ( ! empty( $args['block_reason'] ) ) {
		if ( 'blocked' === $args['block_reason'] ) {
			// ブロックのみ = post_request 以外
			$where[]        = 'block_reason != %s';
			$where_values[] = 'post_request';
		} elseif ( 'is_cached' === $args['block_reason'] ) {
			// キャッシュヒットのみ
			$where[]        = 'is_cached = %d';
			$where_values[] = 1;
		} else {
			$where[]        = 'block_reason = %s';
			$where_values[] = $args['block_reason'];
		}
	}

	if ( ! empty( $args['country_code'] ) ) {
		$where[]        = 'country_code = %s';
		$where_values[] = $args['country_code'];
	}

	if ( ! empty( $args['access_type'] ) ) {
		$where[]        = 'access_type = %s';
		$where_values[] = $args['access_type'];
	}

	if ( ! empty( $args['ip_address'] ) ) {
		$where[]        = 'ip_address = %s';
		$where_values[] = $args['ip_address'];
	}

	if ( ! empty( $args['asn'] ) ) {
		$where[]        = 'asn = %s';
		$where_values[] = $args['asn'];
	}

	if ( ! empty( $args['start_date'] ) ) {
		$where[]        = 'timestamp >= %s';
		$where_values[] = $args['start_date'];
	}

	if ( ! empty( $args['end_date'] ) ) {
		$where[]        = 'timestamp <= %s';
		$where_values[] = $args['end_date'];
	}

	$where_clause = implode( ' AND ', $where );

	$prepare_args = array_merge( array( $table_name ), $where_values );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic WHERE composed of static SQL fragments only; user values flow through prepare() args. See function docblock for full safety rationale. / 動的 WHERE 句は静的 SQL 構文のみ補間。ユーザー値は prepare() 引数経由。詳細は本関数 docblock 参照。
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_clause}", $prepare_args ) );
}

/**
 * 古いログを削除
 *
 * @since 1.0.0
 * @param int $days 保持日数
 * @return int|false 削除された行数、失敗時false
 */
function tbipac_access_logger_cleanup_old_logs( $days = 90 ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();
	$date = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk DELETE on a custom table; no WP API equivalent. No caching layer applies to the dedicated table. / カスタムテーブルへの一括 DELETE のため WP API 代替不可。専用テーブルのためキャッシュ層は適用されない。
	return $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM %i WHERE timestamp < %s",
			$table_name,
			$date
		)
	);
}

/**
 * 統計情報を取得（国別アクセス数）
 *
 * @since 1.0.0
 * @param array $args 検索条件
 * @return array 統計配列
 */
function tbipac_access_logger_get_country_stats( $args = array() ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$defaults = array(
		'blog_id'    => null,
		'start_date' => '',
		'end_date'   => '',
		'limit'      => 20,
	);

	$args = wp_parse_args( $args, $defaults );

	// blog_id を skip-flag 整数に変換: 0 = 全サイト (フィルタ無効)、それ以外は対象 blog_id。
	if ( null === $args['blog_id'] ) {
		$blog_filter = (int) get_current_blog_id();
	} elseif ( 0 === $args['blog_id'] ) {
		$blog_filter = 0;
	} else {
		$blog_filter = (int) $args['blog_id'];
	}

	$start_date = (string) $args['start_date'];
	$end_date   = (string) $args['end_date'];
	$limit      = (int) $args['limit'];

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- For displaying a real-time admin statistics screen, caching is not used to avoid data latency. / 管理者向けリアルタイム統計画面表示のため、データ遅延回避の目的でキャッシュ未使用。
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT country_code, country_name, country_name_ja, COUNT(*) as access_count
			FROM %i
			WHERE (%d = 0 OR blog_id = %d)
			  AND (%s = '' OR timestamp >= %s)
			  AND (%s = '' OR timestamp <= %s)
			  AND country_code IS NOT NULL
			  AND country_code != ''
			  AND block_reason != %s
			GROUP BY country_code, country_name, country_name_ja
			ORDER BY access_count DESC
			LIMIT %d",
			$table_name,
			$blog_filter,
			$blog_filter,
			$start_date,
			$start_date,
			$end_date,
			$end_date,
			'post_request',
			$limit
		)
	);
}

/**
 * アクセス対象別の統計を取得
 *
 * @since 1.0.0
 * @param array $args 検索条件
 * @return array 統計配列
 */
function tbipac_access_logger_get_access_target_stats( $args = array() ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$defaults = array(
		'blog_id'    => null,
		'start_date' => '',
		'end_date'   => '',
	);

	$args = wp_parse_args( $args, $defaults );

	// blog_id を skip-flag 整数に変換: 0 = 全サイト (フィルタ無効)、それ以外は対象 blog_id。
	if ( null === $args['blog_id'] ) {
		$blog_filter = (int) get_current_blog_id();
	} elseif ( 0 === $args['blog_id'] ) {
		$blog_filter = 0;
	} else {
		$blog_filter = (int) $args['blog_id'];
	}

	$start_date = (string) $args['start_date'];
	$end_date   = (string) $args['end_date'];

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- For displaying a real-time admin statistics screen, caching is not used to avoid data latency. / 管理者向けリアルタイム統計画面表示のため、データ遅延回避の目的でキャッシュ未使用。
	$results = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT access_type, COUNT(*) as count
			FROM %i
			WHERE block_reason != %s
			  AND access_type IS NOT NULL
			  AND access_type != %s
			  AND (%d = 0 OR blog_id = %d)
			  AND (%s = '' OR timestamp >= %s)
			  AND (%s = '' OR timestamp <= %s)
			GROUP BY access_type
			ORDER BY count DESC",
			$table_name,
			'post_request',
			'',
			$blog_filter,
			$blog_filter,
			$start_date,
			$start_date,
			$end_date,
			$end_date
		)
	);

	// ラベルマッピング
	$labels = array(
		'admin'      => __( 'Backend', 'trustbrain-ip-access-control' ),
		'rest_api'   => 'REST API',
		'oembed'     => 'oEmbed',
		'comment'    => __( 'Comment', 'trustbrain-ip-access-control' ),
		'trackback'  => __( 'Trackback', 'trustbrain-ip-access-control' ),
		'restricted' => __( 'Restriction target', 'trustbrain-ip-access-control' ),
		'frontend'   => __( 'Frontend', 'trustbrain-ip-access-control' ),
	);

	$stats = array();
	foreach ( $results as $row ) {
		$stats[] = array(
			'key'   => $row->access_type,
			'label' => $labels[ $row->access_type ] ?? $row->access_type,
			'count' => (int) $row->count,
		);
	}

	return $stats;
}

/**
 * 統計情報を取得（ブロック理由別）
 *
 * @since 1.0.0
 * @param array $args 検索条件
 * @return array 統計配列
 */
function tbipac_access_logger_get_block_reason_stats( $args = array() ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$defaults = array(
		'blog_id'    => null,
		'start_date' => '',
		'end_date'   => '',
	);

	$args = wp_parse_args( $args, $defaults );

	// blog_id を skip-flag 整数に変換: 0 = 全サイト (フィルタ無効)、それ以外は対象 blog_id。
	if ( null === $args['blog_id'] ) {
		$blog_filter = (int) get_current_blog_id();
	} elseif ( 0 === $args['blog_id'] ) {
		$blog_filter = 0;
	} else {
		$blog_filter = (int) $args['blog_id'];
	}

	$start_date = (string) $args['start_date'];
	$end_date   = (string) $args['end_date'];

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- For displaying a real-time admin statistics screen, caching is not used to avoid data latency. / 管理者向けリアルタイム統計画面表示のため、データ遅延回避の目的でキャッシュ未使用。
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT block_reason, COUNT(*) as count
			FROM %i
			WHERE (%d = 0 OR blog_id = %d)
			  AND (%s = '' OR timestamp >= %s)
			  AND (%s = '' OR timestamp <= %s)
			  AND block_reason IS NOT NULL
			  AND block_reason != %s
			GROUP BY block_reason
			ORDER BY count DESC",
			$table_name,
			$blog_filter,
			$blog_filter,
			$start_date,
			$start_date,
			$end_date,
			$end_date,
			''
		)
	);
}

/**
 * 時間帯別の統計を取得
 *
 * @since 1.0.0
 * @param array $args 検索条件
 * @return array 統計配列
 */
function tbipac_access_logger_get_hourly_stats( $args = array() ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$defaults = array(
		'blog_id'    => null,
		'start_date' => '',
		'end_date'   => '',
	);

	$args = wp_parse_args( $args, $defaults );

	// blog_id を skip-flag 整数に変換: 0 = 全サイト (フィルタ無効)、それ以外は対象 blog_id。
	if ( null === $args['blog_id'] ) {
		$blog_filter = (int) get_current_blog_id();
	} elseif ( 0 === $args['blog_id'] ) {
		$blog_filter = 0;
	} else {
		$blog_filter = (int) $args['blog_id'];
	}

	$start_date = (string) $args['start_date'];
	$end_date   = (string) $args['end_date'];

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- For displaying a real-time admin statistics screen, caching is not used to avoid data latency. / 管理者向けリアルタイム統計画面表示のため、データ遅延回避の目的でキャッシュ未使用。
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT HOUR(timestamp) as hour, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != %s
			  AND (%d = 0 OR blog_id = %d)
			  AND (%s = '' OR timestamp >= %s)
			  AND (%s = '' OR timestamp <= %s)
			GROUP BY HOUR(timestamp)
			ORDER BY hour",
			$table_name,
			'post_request',
			$blog_filter,
			$blog_filter,
			$start_date,
			$start_date,
			$end_date,
			$end_date
		)
	);
}

/**
 * 曜日別の統計を取得
 *
 * @since 1.0.0
 * @param array $args 検索条件
 * @return array 統計配列
 */
function tbipac_access_logger_get_weekday_stats( $args = array() ) {
	global $wpdb;

	$table_name = tbipac_access_logger_get_table_name();

	$defaults = array(
		'blog_id'    => null,
		'start_date' => '',
		'end_date'   => '',
	);

	$args = wp_parse_args( $args, $defaults );

	// blog_id を skip-flag 整数に変換: 0 = 全サイト (フィルタ無効)、それ以外は対象 blog_id。
	if ( null === $args['blog_id'] ) {
		$blog_filter = (int) get_current_blog_id();
	} elseif ( 0 === $args['blog_id'] ) {
		$blog_filter = 0;
	} else {
		$blog_filter = (int) $args['blog_id'];
	}

	$start_date = (string) $args['start_date'];
	$end_date   = (string) $args['end_date'];

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- For displaying a real-time admin statistics screen, caching is not used to avoid data latency. / 管理者向けリアルタイム統計画面表示のため、データ遅延回避の目的でキャッシュ未使用。
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT DAYOFWEEK(timestamp) as day_of_week, COUNT(*) as access_count
			FROM %i
			WHERE block_reason != %s
			  AND (%d = 0 OR blog_id = %d)
			  AND (%s = '' OR timestamp >= %s)
			  AND (%s = '' OR timestamp <= %s)
			GROUP BY DAYOFWEEK(timestamp)
			ORDER BY day_of_week",
			$table_name,
			'post_request',
			$blog_filter,
			$blog_filter,
			$start_date,
			$start_date,
			$end_date,
			$end_date
		)
	);
}
