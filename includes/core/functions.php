<?php
/**
 * IP Access Control Core Functions
 *
 * 共通関数定義
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 権限がない場合にエラーを表示して終了
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_permission_denied() {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'trustbrain-ip-access-control' ) );
}

/**
 * 日付・時刻を WordPress 設定（一般 > 日付/時刻のフォーマット）に従って整形
 *
 * タイムゾーンも WordPress 設定に従う（wp_date 経由）。
 *
 * @since 1.0.0
 * @param int  $timestamp    UNIX タイムスタンプ
 * @param bool $with_seconds 秒まで表示する場合 true。time_format に s が含まれない場合のみ ":s" を付与
 * @return string
 */
function tbipac_format_datetime( $timestamp, $with_seconds = false ) {
	$date_format = get_option( 'date_format', 'Y-m-d' );
	$time_format = get_option( 'time_format', 'H:i' );
	if ( $with_seconds && false === strpos( $time_format, 's' ) ) {
		$time_format = str_replace( ':i', ':i:s', $time_format );
	}
	return wp_date( $date_format . ' ' . $time_format, $timestamp );
}

/**
 * 設定された時刻 (hour:minute) を WordPress 設定の time_format でフォーマット
 *
 * cron 登録時刻表示等の「時:分」のみを表示する場合に使用。
 * mktime で今日の日時として構築し wp_date でローカライズ。
 *
 * @since 1.0.0
 * @param int $hour   時 (0-23)
 * @param int $minute 分 (0-59)
 * @return string フォーマット済み時刻文字列
 */
function tbipac_format_time_setting( $hour, $minute ) {
	$time_format = get_option( 'time_format', 'H:i' );
	// WP タイムゾーンで「今日の hour:minute」として構築（mktime() は PHP のデフォルト
	// タイムゾーン (WP は UTC に設定する) で動くため、ローカル時刻と +9h 等のずれが
	// 発生する。wp_timezone() を介して構築することでタイムゾーン整合性を保つ。
	$tz       = wp_timezone();
	$datetime = new DateTime( 'now', $tz );
	$datetime->setTime( (int) $hour, (int) $minute, 0 );
	return wp_date( $time_format, $datetime->getTimestamp() );
}
