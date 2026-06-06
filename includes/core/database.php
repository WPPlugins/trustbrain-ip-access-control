<?php
/**
 * IP Access Control Database Management
 *
 * データベーステーブル管理
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * データベーステーブル作成
 *
 * プラグイン有効化時に全テーブルを作成
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_create_database_tables() {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	// IPブロックアクセスログテーブル作成
	tbipac_create_ip_block_access_logs_table();
}

/**
 * IPブロックアクセスログテーブル作成
 *
 * @since 1.0.0
 * @return void
 */
function tbipac_create_ip_block_access_logs_table() {
	$sql = tbipac_get_ip_block_access_logs_schema();
	dbDelta( $sql );
}
