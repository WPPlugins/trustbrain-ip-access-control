<?php
/**
 * IP Access Control IP Block Database
 *
 * IPブロックアクセスログテーブルのスキーマ定義
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IPブロックアクセスログテーブルのスキーマ取得
 *
 * @since 1.0.0
 * @return string テーブル作成SQL
 */
function tbipac_get_ip_block_access_logs_schema() {
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();
	$table_name = $wpdb->base_prefix . 'tbipac_ip_block_access_logs';

	return "CREATE TABLE $table_name (
		id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		blog_id bigint(20) UNSIGNED DEFAULT 1 NOT NULL COMMENT 'Multisite blog ID',
		timestamp datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		ip_address varchar(45) NOT NULL COMMENT 'IPv4 or IPv6 address',
		asn varchar(16) DEFAULT NULL COMMENT 'Autonomous System Number',
		block_reason varchar(45) DEFAULT NULL COMMENT 'blacklisted_ip|country_not_allowed|null',
		access_type varchar(45) DEFAULT NULL,
		country_code char(2) DEFAULT NULL COMMENT 'ISO 3166-1 alpha-2 country code',
		accessed_file varchar(255) DEFAULT NULL COMMENT 'Accessed PHP file name',
		http_method varchar(10) NOT NULL,
		country_name varchar(100) DEFAULT NULL,
		country_name_ja varchar(100) DEFAULT NULL,
		subdivisions_name varchar(100) DEFAULT NULL,
		subdivisions_name_ja varchar(100) DEFAULT NULL,
		city_name varchar(100) DEFAULT NULL,
		city_name_ja varchar(100) DEFAULT NULL,
		request_uri varchar(255) NOT NULL COMMENT 'URI path without query string',
		query_string text DEFAULT NULL,
		user_agent varchar(255) DEFAULT NULL,
		headers text DEFAULT NULL,
		processing_time float DEFAULT NULL,
		is_cached tinyint(1) UNSIGNED DEFAULT 0 NOT NULL COMMENT '1 if served from judgment cache',
		PRIMARY KEY (id),
		KEY idx_blog_id (blog_id),
		KEY idx_blog_id_timestamp (blog_id, timestamp),
		KEY idx_timestamp (timestamp),
		KEY idx_timestamp_ip_address (timestamp, ip_address),
		KEY idx_timestamp_asn (timestamp, asn),
		KEY idx_timestamp_access_type (timestamp, access_type),
		KEY idx_timestamp_country_code (timestamp, country_code),
		KEY idx_timestamp_accessed_file (timestamp, accessed_file),
		KEY idx_timestamp_country_name (timestamp, country_name),
		KEY idx_timestamp_subdivisions_name (timestamp, subdivisions_name),
		KEY idx_timestamp_city_name (timestamp, city_name),
		KEY idx_timestamp_access_sources (timestamp, country_code, country_name, subdivisions_name, city_name),
		KEY idx_timestamp_block_reason (timestamp, block_reason),
		KEY idx_timestamp_block_reason_ip_address (timestamp, block_reason, ip_address),
		KEY idx_timestamp_block_reason_asn (timestamp, block_reason, asn),
		KEY idx_timestamp_block_reason_access_type (timestamp, block_reason, access_type),
		KEY idx_timestamp_block_reason_country_code (timestamp, block_reason, country_code),
		KEY idx_timestamp_block_reason_accessed_file (timestamp, block_reason, accessed_file),
		KEY idx_timestamp_block_reason_country_name (timestamp, block_reason, country_name),
		KEY idx_timestamp_block_reason_subdivisions_name (timestamp, block_reason, subdivisions_name),
		KEY idx_timestamp_block_reason_city_name (timestamp, block_reason, city_name),
		KEY idx_timestamp_block_reason_access_sources (timestamp, block_reason, country_code, country_name, subdivisions_name, city_name)
	) $charset_collate;";
}
