<?php
/**
 * IP Access Control User Info Protection
 *
 * REST API の経路判定と「ユーザー情報の保護」
 *
 * ユーザー情報の保護は、ログインしていないアクセスに対して、ユーザー名・ユーザー ID が
 * 表に出る次の 6 か所を塞ぐ。国・IP アドレス（許可 IP を含む）には関係なく適用する。
 * - REST API のユーザー情報（/wp/v2/users）
 * - ?author=数字 による投稿者ページへの転送（パーマリンク設定が「基本」の場合は対象外）
 * - oEmbed（埋め込み情報）の投稿者名・投稿者 URL
 * - サイトマップのユーザー一覧
 * - コメントの HTML に付く comment-author-ユーザー名 クラス
 * - ログイン画面のエラーメッセージ（ユーザー名の存在がわかる文面）
 *
 * @package TBIPAC
 * @since 1.1.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 現在のリクエストで WordPress が処理する REST の経路を取得
 *
 * URL の文字列ではなく、WordPress が解釈した後の rest_route クエリ変数を使う。
 * REST リクエストでない場合は空文字。
 *
 * @since 1.1.0
 * @return string
 */
function tbipac_get_current_rest_route() {
	global $wp;
	if ( ! isset( $wp ) || ! isset( $wp->query_vars['rest_route'] ) || ! is_string( $wp->query_vars['rest_route'] ) ) {
		return '';
	}
	$route = untrailingslashit( $wp->query_vars['rest_route'] );
	return '' === $route ? '/' : $route;
}

/**
 * REST の経路がユーザー情報エンドポイント（/wp/v2/users 配下）か
 *
 * @since 1.1.0
 * @param string $route REST の経路
 * @return bool
 */
function tbipac_is_user_info_rest_route( $route ) {
	return (bool) preg_match( '#^/+wp/v2/users(?:/|$)#i', (string) $route );
}

/**
 * REST の経路が「REST API も保護する」の対象（ユーザー情報・設定）か
 *
 * @since 1.1.0
 * @param string $route REST の経路
 * @return bool
 */
function tbipac_is_backend_rest_route( $route ) {
	return tbipac_is_user_info_rest_route( $route )
		|| (bool) preg_match( '#^/+wp/v2/settings/?$#i', (string) $route );
}

/**
 * REST リクエストが、ブラウザ等から直接届いたリクエストか
 *
 * _embed による埋め込みや rest_do_request() による内部呼び出しは false。
 *
 * @since 1.1.0
 * @param WP_REST_Request $request リクエスト
 * @return bool
 */
function tbipac_is_main_rest_request( $request ) {
	$current_route = tbipac_get_current_rest_route();
	if ( '' === $current_route ) {
		return false;
	}
	return untrailingslashit( $request->get_route() ) === $current_route;
}

/**
 * ユーザー情報の保護を適用するか（有効かつ未ログイン）
 *
 * @since 1.1.0
 * @return bool
 */
function tbipac_user_info_protection_applies() {
	$settings = tbipac_ip_block_get_settings();
	return $settings['hide_user_info'] && ! is_user_logged_in();
}

/**
 * ユーザー情報の保護 初期化
 *
 * IP・国による判定（tbipac_ip_block_init）とは独立して登録する。
 *
 * @since 1.1.0
 * @return void
 */
function tbipac_user_info_init() {
	$settings = tbipac_ip_block_get_settings();
	if ( ! $settings['hide_user_info'] ) {
		return;
	}

	add_filter( 'rest_pre_dispatch', 'tbipac_user_info_filter_rest', 10, 3 );
	add_action( 'template_redirect', 'tbipac_user_info_check_author_query', 1 );
	add_filter( 'oembed_response_data', 'tbipac_user_info_filter_oembed', 10, 1 );
	add_filter( 'wp_sitemaps_add_provider', 'tbipac_user_info_filter_sitemap_provider', 10, 2 );
	add_filter( 'comment_class', 'tbipac_user_info_filter_comment_class', 10, 4 );
	add_filter( 'authenticate', 'tbipac_user_info_filter_login_error', 100, 1 );
}

/**
 * REST API のユーザー情報を未ログインのアクセスに返さない
 *
 * 直接のリクエストはログに記録してエラーを返す。
 * _embed による埋め込みは、その部分だけをエラーに置き換え、元の応答（投稿一覧など）は返す。
 *
 * @since 1.1.0
 * @param mixed           $result  他のフィルターによる応答（null なら未処理）
 * @param WP_REST_Server  $server  REST サーバー
 * @param WP_REST_Request $request リクエスト
 * @return mixed
 */
function tbipac_user_info_filter_rest( $result, $server, $request ) {
	if ( null !== $result ) {
		return $result;
	}
	if ( ! tbipac_is_user_info_rest_route( $request->get_route() ) || ! tbipac_user_info_protection_applies() ) {
		return $result;
	}

	if ( tbipac_is_main_rest_request( $request ) ) {
		tbipac_ip_block_log_access( tbipac_ip_block_get_client_ip(), 'user_info_protected', 'rest_api' );
	}

	return new WP_Error(
		'rest_forbidden',
		__( 'Sorry, you are not allowed to view user information.', 'trustbrain-ip-access-control' ),
		array( 'status' => rest_authorization_required_code() )
	);
}

/**
 * ?author=数字 による投稿者ページへの転送を止める
 *
 * パーマリンク設定が「基本」の場合は ?author=数字 が投稿者ページそのものの URL で、
 * ユーザー名を含む URL への転送も起きないため対象外とする。
 *
 * @since 1.1.0
 * @return void
 */
function tbipac_user_info_check_author_query() {
	global $wp;
	if ( ! get_option( 'permalink_structure' ) ) {
		return;
	}
	// WP_Query が補完した値ではなく、リクエストで指定された値だけを見る（/author/名前/ は対象外）
	if ( ! isset( $wp->query_vars['author'] ) || '' === $wp->query_vars['author'] ) {
		return;
	}
	if ( ! tbipac_user_info_protection_applies() ) {
		return;
	}

	tbipac_ip_block_log_access( tbipac_ip_block_get_client_ip(), 'user_info_protected', 'frontend' );
	tbipac_ip_block_block_access();
}

/**
 * oEmbed の応答から投稿者名・投稿者 URL を取り除く
 *
 * @since 1.1.0
 * @param array $data oEmbed の応答データ
 * @return array
 */
function tbipac_user_info_filter_oembed( $data ) {
	if ( ! is_array( $data ) || ! tbipac_user_info_protection_applies() ) {
		return $data;
	}
	unset( $data['author_name'], $data['author_url'] );
	return $data;
}

/**
 * サイトマップからユーザー一覧を取り除く
 *
 * @since 1.1.0
 * @param WP_Sitemaps_Provider|false $provider プロバイダー
 * @param string                     $name     プロバイダー名
 * @return WP_Sitemaps_Provider|false
 */
function tbipac_user_info_filter_sitemap_provider( $provider, $name ) {
	if ( 'users' === $name && tbipac_user_info_protection_applies() ) {
		return false;
	}
	return $provider;
}

/**
 * コメントの HTML から comment-author-ユーザー名 クラスを取り除く
 *
 * @since 1.1.0
 * @param string[]   $classes    クラスの配列
 * @param string[]   $css_class  追加指定されたクラス
 * @param int|string $comment_id コメント ID
 * @param WP_Comment $comment    コメント
 * @return string[]
 */
function tbipac_user_info_filter_comment_class( $classes, $css_class, $comment_id, $comment ) {
	if ( ! $comment instanceof WP_Comment || ! $comment->user_id || ! tbipac_user_info_protection_applies() ) {
		return $classes;
	}
	$user = get_userdata( $comment->user_id );
	if ( ! $user ) {
		return $classes;
	}
	// WordPress 本体（comment_class）と同じ組み立て方で、該当するクラスだけを取り除く
	$author_class = 'comment-author-' . sanitize_html_class( $user->user_nicename, $comment->user_id );
	return array_values( array_diff( $classes, array( $author_class ) ) );
}

/**
 * ログイン失敗時のエラーを、ユーザー名の存在がわからない文面に統一する
 *
 * @since 1.1.0
 * @param WP_User|WP_Error|null $user 認証結果
 * @return WP_User|WP_Error|null
 */
function tbipac_user_info_filter_login_error( $user ) {
	if ( ! is_wp_error( $user ) ) {
		return $user;
	}
	$code = $user->get_error_code();
	if ( ! in_array( $code, array( 'invalid_username', 'invalid_email', 'incorrect_password' ), true ) ) {
		return $user;
	}

	// エラーコードは残す（ログイン失敗を数える他のプラグインがコードを見ているため）。文面だけを統一する
	return new WP_Error(
		$code,
		sprintf(
			/* translators: %s: URL of the lost password page */
			__( '<strong>Error:</strong> The username, email address or password you entered is incorrect. <a href="%s">Lost your password?</a>', 'trustbrain-ip-access-control' ),
			esc_url( wp_lostpassword_url() )
		)
	);
}
