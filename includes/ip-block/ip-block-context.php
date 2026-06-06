<?php
/**
 * IP Access Control IP Block Context
 *
 * リクエストコンテキスト判定（バックエンド/フロントエンド）
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 現在のリクエストコンテキストを判定
 *
 * @since 1.0.0
 * @param bool $backend_protect_xmlrpc XML-RPCをバックエンド扱いするか
 * @param bool $backend_protect_rest_api REST APIをバックエンド扱いするか
 * @return string 'backend'|'frontend'|'ignore'
 */
function tbipac_get_request_context( $backend_protect_xmlrpc = false, $backend_protect_rest_api = false ) {
	global $pagenow;

	// -------------------------------------------------------------------------
	// 0. WP-Cron（内部処理）は判定対象外
	// -------------------------------------------------------------------------
	if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
		return 'ignore';
	}

	// -------------------------------------------------------------------------
	// 1. 静的ファイル（画像・CSS・JS）の除外
	// -------------------------------------------------------------------------
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	// クエリ文字列を除去してパス部分のみで判定
	$request_path = strtok( $request_uri, '?' );
	if ( preg_match( '/\.(jpg|jpeg|png|gif|webp|svg|ico|css|js|woff|woff2|ttf|eot|pdf|zip)$/i', $request_path ) ) {
		return 'ignore';
	}

	// -------------------------------------------------------------------------
	// 2. XML-RPC の特殊分岐
	// -------------------------------------------------------------------------
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		// バックエンド保護対象の場合、全てのXML-RPCをバックエンド扱い
		if ( $backend_protect_xmlrpc ) {
			return 'backend';
		} else {
			// バックエンド保護対象外の場合は、全てignore扱い（他のプラグインに委ねる）
			return 'ignore';
		}
	}

	// -------------------------------------------------------------------------
	// 3. REST API
	// -------------------------------------------------------------------------
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		// バックエンド保護対象の場合、特定エンドポイントのみバックエンド扱い
		if ( $backend_protect_rest_api ) {
			$rest_route = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			// クエリパラメータを除去してパス部分のみで判定
			$rest_route_path = strtok( $rest_route, '?' );
			// /wp/v2/users と /wp/v2/settings のみバックエンド扱い
			if ( preg_match( '#/wp/v2/users(/\d+)?$#i', $rest_route_path ) ||
			     preg_match( '#/wp/v2/settings$#i', $rest_route_path ) ) {
				return 'backend';
			}
		}
		// 上記以外のREST APIはフロントエンド扱い
		return 'frontend';
	}

	// -------------------------------------------------------------------------
	// 4. AJAX（admin-ajax.php）
	// -------------------------------------------------------------------------
	if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
		// リファラーで管理画面からのAJAXかどうかを判定
		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		if ( strpos( $referer, '/wp-admin/' ) !== false ) {
			return 'backend';
		}
		return 'frontend';
	}

	// -------------------------------------------------------------------------
	// 5. コメント投稿
	// -------------------------------------------------------------------------
	if ( $pagenow === 'wp-comments-post.php' ) {
		return 'frontend';
	}

	// -------------------------------------------------------------------------
	// 6. トラックバック（$pagenow または パーマリンク形式 /trackback/）
	// -------------------------------------------------------------------------
	if ( $pagenow === 'wp-trackback.php' || preg_match( '#/trackback/?$#', $request_uri ) ) {
		return 'frontend';
	}

	// -------------------------------------------------------------------------
	// 7. バックエンド（管理領域）
	// -------------------------------------------------------------------------
	// 管理画面
	if ( is_admin() ) {
		return 'backend';
	}

	// ログイン・登録画面
	if ( in_array( $pagenow, array( 'wp-login.php', 'wp-signup.php' ), true ) ) {
		return 'backend';
	}

	// -------------------------------------------------------------------------
	// 8. その他はすべてフロントエンド
	// -------------------------------------------------------------------------
	return 'frontend';
}
