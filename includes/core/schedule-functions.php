<?php
/**
 * IP Access Control Schedule Functions
 *
 * スケジュール処理共通関数
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * カスタムスケジュール追加
 *
 * @since 1.0.0
 * @param array $schedules 既存スケジュール
 * @return array 更新されたスケジュール
 */
function tbipac_add_custom_schedules( $schedules ) {
	$schedules['biweekly'] = array(
		'interval' => 14 * DAY_IN_SECONDS,
		'display'  => __( 'Every 2 weeks', 'trustbrain-ip-access-control' ),
	);
	$schedules['monthly'] = array(
		'interval' => 30 * DAY_IN_SECONDS,
		'display'  => __( 'Monthly', 'trustbrain-ip-access-control' ),
	);
	$schedules['tbipac_15min'] = array(
		'interval' => 15 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every 15 minutes', 'trustbrain-ip-access-control' ),
	);
	$schedules['tbipac_30min'] = array(
		'interval' => 30 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every 30 minutes', 'trustbrain-ip-access-control' ),
	);
	$schedules['tbipac_6hours'] = array(
		'interval' => 6 * HOUR_IN_SECONDS,
		'display'  => __( 'Every 6 hours', 'trustbrain-ip-access-control' ),
	);
	return $schedules;
}
add_filter( 'cron_schedules', 'tbipac_add_custom_schedules' );

/**
 * スケジュールオプション取得
 *
 * @since 1.0.0
 * @param string $prefix オプションのプレフィックス (例: 'ip_log_cleanup_', 'update_log_cleanup_', 'geolite2_update_')
 * @return array スケジュール設定
 */
function tbipac_get_schedule_opt( $prefix ) {
	$is_multisite = is_multisite();
	$get_fn = $is_multisite ? 'get_site_option' : 'get_option';
	return array(
		'schedule' => $get_fn( 'tbipac_' . $prefix . 'schedule', 'daily' ),
		'hour'     => $get_fn( 'tbipac_' . $prefix . 'hour', 0 ),
		'minute'   => $get_fn( 'tbipac_' . $prefix . 'minute', 0 ),
		'day'      => $get_fn( 'tbipac_' . $prefix . 'day', 1 ),
		'weekday'  => $get_fn( 'tbipac_' . $prefix . 'weekday', 1 ),
		'last_run' => $get_fn( 'tbipac_' . $prefix . 'last_run', '' ),
	);
}

/**
 * スケジュールオプション一覧
 *
 * @since 1.0.0
 * @return array スケジュールオプション
 */
function tbipac_schedule_options() {
	return array(
		'daily'    => __( 'Daily', 'trustbrain-ip-access-control' ),
		'weekly'   => __( 'Weekly', 'trustbrain-ip-access-control' ),
		'biweekly' => __( 'Bi-weekly', 'trustbrain-ip-access-control' ),
		'monthly'  => __( 'Monthly', 'trustbrain-ip-access-control' ),
	);
}

/**
 * 曜日オプション一覧
 *
 * @since 1.0.0
 * @return array 曜日オプション
 */
function tbipac_weekday_options() {
	return array(
		1 => __( 'Monday', 'trustbrain-ip-access-control' ),
		2 => __( 'Tuesday', 'trustbrain-ip-access-control' ),
		3 => __( 'Wednesday', 'trustbrain-ip-access-control' ),
		4 => __( 'Thursday', 'trustbrain-ip-access-control' ),
		5 => __( 'Friday', 'trustbrain-ip-access-control' ),
		6 => __( 'Saturday', 'trustbrain-ip-access-control' ),
		7 => __( 'Sunday', 'trustbrain-ip-access-control' ),
	);
}

/**
 * スケジュール選択HTMLを出力
 *
 * @since 1.0.0
 * @param string $selected_schedule 選択されているスケジュール
 * @return void
 */
function tbipac_schedule_option_html( $selected_schedule ) {
	foreach ( tbipac_schedule_options() as $value => $label ) {
		printf(
			'<option value="%s" %s>%s</option>',
			esc_attr( $value ),
			selected( $selected_schedule, $value, false ),
			esc_html( $label )
		);
	}
}

/**
 * 曜日選択HTMLを出力
 *
 * @since 1.0.0
 * @param int $selected_weekday 選択されている曜日
 * @return void
 */
function tbipac_weekday_option_html( $selected_weekday ) {
	foreach ( tbipac_weekday_options() as $value => $label ) {
		printf(
			'<option value="%d" %s>%s</option>',
			absint( $value ),
			selected( $selected_weekday, $value, false ),
			esc_html( $label )
		);
	}
}

/**
 * 日選択HTMLを出力
 *
 * @since 1.0.0
 * @param int $selected_day 選択されている日
 * @return void
 */
function tbipac_day_option_html( $selected_day ) {
	for ( $i = 1; $i <= 31; $i++ ) {
		printf(
			'<option value="%d" %s>%d日</option>',
			absint( $i ),
			selected( $selected_day, $i, false ),
			absint( $i )
		);
	}
}

/**
 * 時選択HTMLを出力
 *
 * @since 1.0.0
 * @param int $selected_hour 選択されている時
 * @return void
 */
function tbipac_hour_option_html( $selected_hour ) {
	for ( $i = 0; $i < 24; $i++ ) {
		printf(
			'<option value="%d" %s>%02d</option>',
			absint( $i ),
			selected( $selected_hour, $i, false ),
			absint( $i )
		);
	}
}

/**
 * 分選択HTMLを出力（5分刻み）
 *
 * @since 1.0.0
 * @param int $selected_minute 選択されている分
 * @return void
 */
function tbipac_minute_option_html( $selected_minute ) {
	for ( $i = 0; $i < 60; $i += 5 ) {
		printf(
			'<option value="%d" %s>%02d</option>',
			absint( $i ),
			selected( $selected_minute, $i, false ),
			absint( $i )
		);
	}
}

/**
 * スケジュール処理
 *
 * @since 1.0.0
 * @param string $prefix        オプションのプレフィックス
 * @param string $nonce_action  Nonceアクション名
 * @param string $nonce_name    Nonce名
 * @param string $event_name    イベント名
 * @return bool 処理成功したかどうか
 */
function tbipac_process_schedule( $prefix, $nonce_action, $nonce_name, $event_name ) {
	if ( ! isset( $_POST[ $prefix . 'schedule' ] ) ) {
		return false;
	}

	check_admin_referer( $nonce_action, $nonce_name );

	$schedule = sanitize_text_field( wp_unslash( $_POST[ $prefix . 'schedule' ] ) );
	$hour     = isset( $_POST[ $prefix . 'hour' ] ) ? intval( $_POST[ $prefix . 'hour' ] ) : 0;
	$minute   = isset( $_POST[ $prefix . 'minute' ] ) ? intval( $_POST[ $prefix . 'minute' ] ) : 0;
	$day      = isset( $_POST[ $prefix . 'day' ] ) ? intval( $_POST[ $prefix . 'day' ] ) : 1;
	$weekday  = isset( $_POST[ $prefix . 'weekday' ] ) ? intval( $_POST[ $prefix . 'weekday' ] ) : 1;

	// バリデーション
	$valid_schedules = array( 'daily', 'weekly', 'biweekly', 'monthly' );
	if ( ! in_array( $schedule, $valid_schedules, true ) ) {
		$schedule = 'daily';
	}

	$hour    = max( 0, min( 23, $hour ) );
	$minute  = max( 0, min( 59, $minute ) );
	$day     = max( 1, min( 31, $day ) );
	$weekday = max( 1, min( 7, $weekday ) );

	// オプション保存
	tbipac_update_schedule_options( $prefix, $schedule, $hour, $minute, $day, $weekday );

	// イベント再スケジュール
	tbipac_reschedule_event( $event_name, $schedule, $hour, $minute, $day, $weekday );

	return true;
}

/**
 * スケジュールオプション更新
 *
 * @since 1.0.0
 * @param string $prefix   オプションのプレフィックス
 * @param string $schedule スケジュール
 * @param int    $hour     時
 * @param int    $minute   分
 * @param int    $day      日
 * @param int    $weekday  曜日
 * @return void
 */
function tbipac_update_schedule_options( $prefix, $schedule, $hour, $minute, $day, $weekday ) {
	$is_multisite = is_multisite();
	$update_fn = $is_multisite ? 'update_site_option' : 'update_option';
	$update_fn( 'tbipac_' . $prefix . 'schedule', $schedule );
	$update_fn( 'tbipac_' . $prefix . 'hour', $hour );
	$update_fn( 'tbipac_' . $prefix . 'minute', $minute );
	$update_fn( 'tbipac_' . $prefix . 'day', $day );
	$update_fn( 'tbipac_' . $prefix . 'weekday', $weekday );
}

/**
 * イベント再スケジュール
 *
 * @since 1.0.0
 * @param string $event_name イベント名
 * @param string $schedule   スケジュール
 * @param int    $hour       時
 * @param int    $minute     分
 * @param int    $day        日
 * @param int    $weekday    曜日
 * @return void
 */
function tbipac_reschedule_event( $event_name, $schedule, $hour, $minute, $day, $weekday ) {
	// 既存スケジュールをクリア
	wp_clear_scheduled_hook( $event_name );

	// 次回実行時刻を計算
	$timestamp = tbipac_get_next_run_time( $schedule, $hour, $minute, $day, $weekday );

	// 新しいスケジュールを登録
	if ( $schedule === 'biweekly' ) {
		wp_schedule_event( $timestamp, 'biweekly', $event_name );
	} else {
		wp_schedule_event( $timestamp, $schedule, $event_name );
	}
}

/**
 * 次回実行時刻を取得
 *
 * @since 1.0.0
 * @param string $schedule スケジュール
 * @param int    $hour     時
 * @param int    $minute   分
 * @param int    $day      日（月次の場合）
 * @param int    $weekday  曜日（週次の場合）
 * @return int UNIXタイムスタンプ
 */
function tbipac_get_next_run_time( $schedule, $hour, $minute, $day = 1, $weekday = 1 ) {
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
			// 今週の指定曜日を計算（当日も含む）
			$current_weekday = (int) $current_time->format( 'N' ); // 1=月曜, 7=日曜
			$diff = $weekday - $current_weekday;

			if ( $diff < 0 ) {
				// 指定曜日が今週既に過ぎている → 来週
				$next_run->modify( '+' . ( 7 + $diff ) . ' days' );
			} elseif ( $diff > 0 ) {
				// 指定曜日が今週まだ来ていない → 今週のその曜日
				$next_run->modify( '+' . $diff . ' days' );
			}
			// $diff === 0 の場合は今日のまま

			$next_run->setTime( $hour, $minute, 0 );
			if ( $next_run <= $current_time ) {
				// 今日の指定時刻が過ぎている → 来週
				$next_run->modify( '+1 week' );
			}
			break;

		case 'monthly':
			$next_run->setDate( $next_run->format( 'Y' ), $next_run->format( 'm' ), $day );
			$next_run->setTime( $hour, $minute, 0 );
			if ( $next_run <= $current_time ) {
				$next_run->modify( '+1 month' );
			}
			break;
	}

	return $next_run->getTimestamp();
}

/**
 * 曜日番号から曜日名（英語）を取得
 *
 * @since 1.0.0
 * @param int $weekday 曜日番号（1=月曜, 7=日曜）
 * @return string 曜日名
 */
function tbipac_get_weekday_name( $weekday ) {
	$weekdays = array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' );
	return $weekdays[ $weekday - 1 ] ?? 'monday';
}

/**
 * 最終実行時間を更新
 *
 * @since 1.0.0
 * @param string $prefix オプションのプレフィックス
 * @return void
 */
function tbipac_update_last_run_time( $prefix ) {
	if ( is_multisite() ) {
		update_site_option( 'tbipac_' . $prefix . 'last_run', time() );
	} else {
		update_option( 'tbipac_' . $prefix . 'last_run', time() );
	}
}

/**
 * GeoLite2専用スケジュール設定取得
 *
 * @since 1.0.0
 * @return array スケジュール設定
 */
function tbipac_get_geolite2_schedule_opt() {
	$is_multisite = is_multisite();
	$get_fn = $is_multisite ? 'get_site_option' : 'get_option';
	return array(
		'weekday1' => $get_fn( 'tbipac_geolite2_weekday1', 3 ), // デフォルト：水曜
		'weekday2' => $get_fn( 'tbipac_geolite2_weekday2', 6 ), // デフォルト：土曜
		'hour1'    => $get_fn( 'tbipac_geolite2_hour1', 3 ),    // デフォルト：3時
		'minute1'  => $get_fn( 'tbipac_geolite2_minute1', 0 ),  // デフォルト：0分
		'hour2'    => $get_fn( 'tbipac_geolite2_hour2', 3 ),    // デフォルト：3時
		'minute2'  => $get_fn( 'tbipac_geolite2_minute2', 0 ),  // デフォルト：0分
		'last_run' => $get_fn( 'tbipac_geolite2_last_run', '' ),
	);
}

/**
 * GeoLite2専用スケジュール処理
 *
 * @since 1.0.0
 * @return bool 処理成功したかどうか
 */
function tbipac_process_geolite2_schedule() {
	if ( ! isset( $_POST['geolite2_weekday1'] ) ) {
		return false;
	}

	check_admin_referer( 'tbipac_geolite2_schedule', 'tbipac_geolite2_schedule_nonce' );

	$weekday1 = isset( $_POST['geolite2_weekday1'] ) ? intval( $_POST['geolite2_weekday1'] ) : 3;
	$weekday2 = isset( $_POST['geolite2_weekday2'] ) ? intval( $_POST['geolite2_weekday2'] ) : 6;
	$hour1    = isset( $_POST['geolite2_hour1'] ) ? intval( $_POST['geolite2_hour1'] ) : 3;
	$minute1  = isset( $_POST['geolite2_minute1'] ) ? intval( $_POST['geolite2_minute1'] ) : 0;
	$hour2    = isset( $_POST['geolite2_hour2'] ) ? intval( $_POST['geolite2_hour2'] ) : 3;
	$minute2  = isset( $_POST['geolite2_minute2'] ) ? intval( $_POST['geolite2_minute2'] ) : 0;

	// バリデーション
	$weekday1 = max( 1, min( 7, $weekday1 ) );
	$weekday2 = max( 1, min( 7, $weekday2 ) );
	$hour1    = max( 0, min( 23, $hour1 ) );
	$minute1  = max( 0, min( 59, $minute1 ) );
	$hour2    = max( 0, min( 23, $hour2 ) );
	$minute2  = max( 0, min( 59, $minute2 ) );

	// 同じ曜日チェック
	if ( $weekday1 === $weekday2 ) {
		return false;
	}

	// オプション保存
	$is_multisite = is_multisite();
	$update_fn = $is_multisite ? 'update_site_option' : 'update_option';
	$update_fn( 'tbipac_geolite2_weekday1', $weekday1 );
	$update_fn( 'tbipac_geolite2_weekday2', $weekday2 );
	$update_fn( 'tbipac_geolite2_hour1', $hour1 );
	$update_fn( 'tbipac_geolite2_minute1', $minute1 );
	$update_fn( 'tbipac_geolite2_hour2', $hour2 );
	$update_fn( 'tbipac_geolite2_minute2', $minute2 );

	// イベント再スケジュール
	tbipac_reschedule_geolite2_events( $weekday1, $weekday2, $hour1, $minute1, $hour2, $minute2 );

	return true;
}

/**
 * GeoLite2イベント再スケジュール（週2回）
 *
 * @since 1.0.0
 * @param int $weekday1 曜日1
 * @param int $weekday2 曜日2
 * @param int $hour1    時1
 * @param int $minute1  分1
 * @param int $hour2    時2
 * @param int $minute2  分2
 * @return void
 */
function tbipac_reschedule_geolite2_events( $weekday1, $weekday2, $hour1, $minute1, $hour2, $minute2 ) {
	// 既存スケジュールをクリア
	wp_clear_scheduled_hook( 'tbipac_geolite2_update' );
	wp_clear_scheduled_hook( 'tbipac_geolite2_update_2' );

	// 次回実行時刻を計算（曜日1）
	$timestamp1 = tbipac_get_next_weekday_time( $weekday1, $hour1, $minute1 );
	wp_schedule_event( $timestamp1, 'weekly', 'tbipac_geolite2_update' );

	// 次回実行時刻を計算（曜日2）
	$timestamp2 = tbipac_get_next_weekday_time( $weekday2, $hour2, $minute2 );
	wp_schedule_event( $timestamp2, 'weekly', 'tbipac_geolite2_update_2' );
}

/**
 * 次回指定曜日の実行時刻を取得
 *
 * @since 1.0.0
 * @param int $weekday 曜日（1=月曜, 7=日曜）
 * @param int $hour    時
 * @param int $minute  分
 * @return int UNIXタイムスタンプ
 */
function tbipac_get_next_weekday_time( $weekday, $hour, $minute ) {
	$timezone     = wp_timezone();
	$current_time = new DateTime( 'now', $timezone );
	$next_run     = clone $current_time;

	$weekday_name = tbipac_get_weekday_name( $weekday );
	$next_run->modify( 'next ' . $weekday_name );
	$next_run->setTime( $hour, $minute, 0 );

	// 今日がその曜日で、まだ時刻が過ぎていない場合は今日に設定
	$today_weekday = (int) $current_time->format( 'N' );
	if ( $today_weekday === $weekday ) {
		$today_run = clone $current_time;
		$today_run->setTime( $hour, $minute, 0 );
		if ( $today_run > $current_time ) {
			return $today_run->getTimestamp();
		}
	}

	return $next_run->getTimestamp();
}

/**
 * GeoLite2デフォルトスケジュール登録
 *
 * デフォルト値（水曜・土曜 3:00）でスケジュールを登録
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_register_geolite2_default_schedule() {
	// デフォルト値
	$weekday1 = 3; // 水曜
	$weekday2 = 6; // 土曜
	$hour1    = 3;
	$minute1  = 0;
	$hour2    = 3;
	$minute2  = 0;

	// オプション保存
	$is_multisite = is_multisite();
	$update_fn = $is_multisite ? 'update_site_option' : 'update_option';
	$update_fn( 'tbipac_geolite2_weekday1', $weekday1 );
	$update_fn( 'tbipac_geolite2_weekday2', $weekday2 );
	$update_fn( 'tbipac_geolite2_hour1', $hour1 );
	$update_fn( 'tbipac_geolite2_minute1', $minute1 );
	$update_fn( 'tbipac_geolite2_hour2', $hour2 );
	$update_fn( 'tbipac_geolite2_minute2', $minute2 );

	// イベントスケジュール
	tbipac_reschedule_geolite2_events( $weekday1, $weekday2, $hour1, $minute1, $hour2, $minute2 );
}

/**
 * キャッシュ有効期間オプション一覧
 *
 * @since 1.0.0
 * @return array キャッシュ有効期間オプション
 */
function tbipac_cache_expiration_options() {
	return array(
		1800  => __( '30 minutes', 'trustbrain-ip-access-control' ),
		3600  => __( '1 hour', 'trustbrain-ip-access-control' ),
		10800 => __( '3 hours', 'trustbrain-ip-access-control' ),
		21600 => __( '6 hours', 'trustbrain-ip-access-control' ),
	);
}

/**
 * キャッシュクリーンアップ間隔オプション一覧
 *
 * @since 1.0.0
 * @return array クリーンアップ間隔オプション
 */
function tbipac_cache_cleanup_interval_options() {
	return array(
		'tbipac_15min'  => __( 'Every 15 minutes', 'trustbrain-ip-access-control' ),
		'tbipac_30min'  => __( 'Every 30 minutes', 'trustbrain-ip-access-control' ),
		'hourly'         => __( 'Every hour', 'trustbrain-ip-access-control' ),
		'tbipac_6hours' => __( 'Every 6 hours', 'trustbrain-ip-access-control' ),
	);
}

/**
 * キャッシュクリーンアップ設定取得
 *
 * @since 1.0.0
 * @return array キャッシュクリーンアップ設定
 */
function tbipac_get_cache_cleanup_opt() {
	$is_multisite = is_multisite();
	return array(
		'cache_expiration'   => $is_multisite ? get_site_option( 'tbipac_cache_expiration', 3600 ) : get_option( 'tbipac_cache_expiration', 3600 ),
		'cleanup_interval'   => $is_multisite ? get_site_option( 'tbipac_cache_cleanup_interval', 'hourly' ) : get_option( 'tbipac_cache_cleanup_interval', 'hourly' ),
		'last_run'           => $is_multisite ? get_site_option( 'tbipac_cache_cleanup_last_run', '' ) : get_option( 'tbipac_cache_cleanup_last_run', '' ),
	);
}

/**
 * キャッシュクリーンアップスケジュール処理
 *
 * @since 1.0.0
 * @return bool 処理成功したかどうか
 */
function tbipac_process_cache_cleanup_schedule() {
	if ( ! isset( $_POST['tbipac_cache_expiration'] ) ) {
		return false;
	}

	check_admin_referer( 'tbipac_cache_cleanup_settings', 'tbipac_cache_cleanup_settings_nonce' );

	$cache_expiration = isset( $_POST['tbipac_cache_expiration'] ) ? intval( $_POST['tbipac_cache_expiration'] ) : 3600;
	$cleanup_interval = isset( $_POST['tbipac_cache_cleanup_interval'] ) ? sanitize_text_field( wp_unslash( $_POST['tbipac_cache_cleanup_interval'] ) ) : 'hourly';

	// バリデーション
	$valid_expirations = array_keys( tbipac_cache_expiration_options() );
	if ( ! in_array( $cache_expiration, $valid_expirations, true ) ) {
		$cache_expiration = 3600;
	}

	$valid_intervals = array_keys( tbipac_cache_cleanup_interval_options() );
	if ( ! in_array( $cleanup_interval, $valid_intervals, true ) ) {
		$cleanup_interval = 'hourly';
	}

	// オプション保存
	$is_multisite = is_multisite();
	if ( $is_multisite ) {
		update_site_option( 'tbipac_cache_expiration', $cache_expiration );
		update_site_option( 'tbipac_cache_cleanup_interval', $cleanup_interval );
	} else {
		update_option( 'tbipac_cache_expiration', $cache_expiration );
		update_option( 'tbipac_cache_cleanup_interval', $cleanup_interval );
	}

	// イベント再スケジュール
	tbipac_reschedule_cache_cleanup( $cleanup_interval );

	return true;
}

/**
 * キャッシュクリーンアップイベント再スケジュール
 *
 * @since 1.0.0
 * @param string $interval クリーンアップ間隔
 * @return void
 */
function tbipac_reschedule_cache_cleanup( $interval ) {
	// 既存スケジュールをクリア
	wp_clear_scheduled_hook( 'tbipac_cache_cleanup' );

	// 新しいスケジュールを登録
	wp_schedule_event( time(), $interval, 'tbipac_cache_cleanup' );
}

/**
 * キャッシュクリーンアップデフォルトスケジュール登録
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_register_cache_cleanup_default_schedule() {
	$is_multisite = is_multisite();

	// デフォルト値を保存
	if ( $is_multisite ) {
		if ( false === get_site_option( 'tbipac_cache_expiration', false ) ) {
			update_site_option( 'tbipac_cache_expiration', 3600 );
		}
		if ( false === get_site_option( 'tbipac_cache_cleanup_interval', false ) ) {
			update_site_option( 'tbipac_cache_cleanup_interval', 'hourly' );
		}
	} else {
		if ( false === get_option( 'tbipac_cache_expiration', false ) ) {
			update_option( 'tbipac_cache_expiration', 3600 );
		}
		if ( false === get_option( 'tbipac_cache_cleanup_interval', false ) ) {
			update_option( 'tbipac_cache_cleanup_interval', 'hourly' );
		}
	}

	// スケジュール登録
	if ( ! wp_next_scheduled( 'tbipac_cache_cleanup' ) ) {
		wp_schedule_event( time(), 'hourly', 'tbipac_cache_cleanup' );
	}
}

/**
 * IPブロックログクリーンアップデフォルトスケジュール登録
 *
 * デフォルト値（毎日 0:00）でスケジュールを登録
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_register_ip_log_cleanup_default_schedule() {
	// デフォルト値
	$schedule = 'daily';
	$hour     = 0;
	$minute   = 0;
	$day      = 1;
	$weekday  = 1;

	// オプション保存
	tbipac_update_schedule_options( 'ip_log_cleanup_', $schedule, $hour, $minute, $day, $weekday );

	// イベントスケジュール
	tbipac_reschedule_event( 'tbipac_ip_log_cleanup', $schedule, $hour, $minute, $day, $weekday );
}
