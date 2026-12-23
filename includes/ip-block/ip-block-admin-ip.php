<?php
/**
 * IP Access Control Administrator Access Control
 *
 * 管理者のアクセス制限
 *
 * 選んだロール（初期値: 管理者）のユーザーは、許可した場所（IP・CIDR・ASN・国）からだけ
 * ログインして使えるようにする。ほかのユーザーには影響しない。
 * マルチサイトの特権管理者は、ロールに関係なく常に対象とする。
 *
 * 止める場所:
 * - ログイン（ログイン画面・XML-RPC）: authenticate フィルター。パスワードが正しくても拒否する
 * - ログイン済みのアクセス（画面・Ajax・REST・アプリケーションパスワード）: set_current_user アクション。
 *   対象ユーザーが許可外から使っていれば、そのセッションをログアウトさせて止める
 *
 * 判定しない: 緊急アクセス URL のクッキーがあるとき、WP-CLI、WP-Cron。
 *
 * @package TBIPAC
 * @since 1.2.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 管理者のアクセス制限 初期化
 *
 * IP・国によるほかの判定（tbipac_ip_block_init）とは独立して登録する。
 *
 * @since 1.2.0
 * @return void
 */
function tbipac_admin_ip_init() {
	$settings = tbipac_ip_block_get_settings();
	if ( ! $settings['admin_ip_enabled'] ) {
		return;
	}

	// 緊急アクセス URL は通常 tbipac_ip_block_init が受け付けるが、ほかの保護が全てオフだと
	// 受け付けずに終わる。この制限だけを使うサイトでも入れるよう、まだならここで受け付ける。
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Emergency-login token; verified in constant time via hash_equals. Nonce is not applicable without a user session. / 緊急ログイン用トークンを定数時間比較 (hash_equals) で検証。ユーザーセッションが無いため nonce は適用できない。
	if ( isset( $_GET['emergency_token'] ) && ! tbipac_ip_block_check_bypass_cookie() ) {
		tbipac_ip_block_validate_emergency_token();
	}

	add_filter( 'authenticate', 'tbipac_admin_ip_filter_authenticate', 99, 1 );
	add_action( 'set_current_user', 'tbipac_admin_ip_check_current_user' );

	// 他のプラグインがこれより先に現在のユーザーを調べていると、上のアクションはもう呼ばれない。
	// その場合はここで判定する。
	if ( did_action( 'set_current_user' ) ) {
		tbipac_admin_ip_check_current_user();
	}
}

/**
 * ユーザーが管理者のアクセス制限の対象か
 *
 * @since 1.2.0
 * @param WP_User $user     ユーザー
 * @param array   $settings アクセス制御設定
 * @return bool
 */
function tbipac_admin_ip_is_target_user( $user, $settings ) {
	if ( ! $user instanceof WP_User || ! $user->exists() ) {
		return false;
	}
	// マルチサイトの特権管理者はロールに関係なく常に対象
	if ( is_multisite() && is_super_admin( $user->ID ) ) {
		return true;
	}
	return (bool) array_intersect( (array) $user->roles, (array) $settings['admin_ip_roles'] );
}

/**
 * IPアドレスが管理者のアクセス制限で許可されているか
 *
 * 保存時・インポート時のチェックでも使うため、設定は引数で受け取る。
 * 画面上部の許可IP（ホワイトリスト）では許可しない。許可IPは場所を信頼する設定で、
 * その IP から誰が管理者権限を使ってもよいという意味ではないため。
 * IP 制限を設定している場合は IP 制限を優先し、国コード制限は見ない（管理画面アクセス制限と同じ）。
 *
 * @since 1.2.0
 * @param string $ip       IPアドレス
 * @param array  $settings 判定に使う設定（admin_ip_* キー）
 * @return bool
 */
function tbipac_admin_ip_is_allowed( $ip, $settings ) {
	// ローカルIP（127.0.0.1・プライベートIP）は内部アクセスとして許可（ほかの判定と同じ）
	if ( tbipac_is_local_ip( $ip ) ) {
		return true;
	}

	// IP 制限（ASN 対応）
	if ( $settings['admin_ip_list_enabled'] && ! empty( $settings['admin_ip_list'] ) ) {
		return tbipac_ip_block_ip_in_list( $ip, $settings['admin_ip_list'] );
	}

	// 国コード制限
	if ( $settings['admin_ip_country_restriction_enabled'] && ! empty( $settings['admin_ip_countries'] ) ) {
		$geo_info     = tbipac_get_geo_info( $ip, 'country' );
		$country_code = $geo_info['country_code'] ?? '';
		// 国コードが取得できない場合は許可（管理画面アクセス制限と同じ）
		if ( '' === $country_code ) {
			return true;
		}
		return in_array( $country_code, $settings['admin_ip_countries'], true );
	}

	// 許可する場所が設定されていなければ制限しない
	return true;
}

/**
 * 判定を行う状況か（操作する人がいない経路・緊急アクセス中は判定しない）
 *
 * @since 1.2.0
 * @return bool
 */
function tbipac_admin_ip_should_check() {
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return false;
	}
	if ( tbipac_ip_block_check_bypass_cookie() ) {
		return false;
	}
	if ( tbipac_admin_ip_is_wp_self_check() ) {
		return false;
	}
	return true;
}

/**
 * WordPress 自身の確認の通信か
 *
 * プラグインの自動更新後やファイル編集後に、WordPress はログイン中の人の Cookie を付けて
 * サイト自身へ問い合わせる。送り元はサーバーなので、これを判定するとその人のログインが消える。
 * 一時保存された合言葉と一致するときだけ WordPress 自身の通信とみなす。
 *
 * @since 1.3.2
 * @return bool
 */
function tbipac_admin_ip_is_wp_self_check() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- WordPress のコアと同じ確かめ方（一時保存の値との一致）
	if ( empty( $_GET['wp_scrape_key'] ) || empty( $_GET['wp_scrape_nonce'] ) ) {
		return false;
	}
	$key   = substr( sanitize_key( wp_unslash( $_GET['wp_scrape_key'] ) ), 0, 32 );
	$nonce = sanitize_text_field( wp_unslash( $_GET['wp_scrape_nonce'] ) );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( '' === $key ) {
		return false;
	}
	$saved = get_transient( 'scrape_key_' . $key );
	return false !== $saved && (string) $saved === $nonce;
}

/**
 * ユーザーが今のアクセス元から使えないか（対象かつ許可外）
 *
 * @since 1.2.0
 * @param WP_User $user      ユーザー
 * @param string  $client_ip クライアントIP
 * @return bool
 */
function tbipac_admin_ip_is_denied( $user, $client_ip ) {
	$settings = tbipac_ip_block_get_settings();
	if ( ! $settings['admin_ip_enabled'] || ! tbipac_admin_ip_should_check() ) {
		return false;
	}
	return tbipac_admin_ip_is_target_user( $user, $settings ) && ! tbipac_admin_ip_is_allowed( $client_ip, $settings );
}

/**
 * ログイン時の判定
 *
 * パスワードが正しくても、対象ユーザーが許可外からログインしようとしたら拒否する。
 * パスワードが正しかったことを伝えないよう、ログイン失敗と同じ文面を返す。
 *
 * @since 1.2.0
 * @param WP_User|WP_Error|null $user 認証結果
 * @return WP_User|WP_Error|null
 */
function tbipac_admin_ip_filter_authenticate( $user ) {
	if ( ! $user instanceof WP_User ) {
		return $user;
	}

	$client_ip = tbipac_ip_block_get_client_ip();
	if ( ! tbipac_admin_ip_is_denied( $user, $client_ip ) ) {
		return $user;
	}

	tbipac_ip_block_log_access( $client_ip, 'admin_ip_not_allowed', 'admin' );

	return new WP_Error(
		'tbipac_admin_ip_not_allowed',
		sprintf(
			/* translators: %s: URL of the lost password page */
			__( '<strong>Error:</strong> The username, email address or password you entered is incorrect. <a href="%s">Lost your password?</a>', 'trustbrain-ip-access-control' ),
			esc_url( wp_lostpassword_url() )
		)
	);
}

/**
 * ログイン済みのアクセスの判定
 *
 * 現在のユーザーが決まった時点で、対象ユーザーが許可外から使っていれば、
 * そのセッションをログアウトさせて止める。
 *
 * @since 1.2.0
 * @return void
 */
function tbipac_admin_ip_check_current_user() {
	static $tbipac_checking = false;
	if ( $tbipac_checking ) {
		return;
	}

	$user = wp_get_current_user();
	if ( ! $user->exists() ) {
		return;
	}

	$client_ip = tbipac_ip_block_get_client_ip();
	if ( ! tbipac_admin_ip_is_denied( $user, $client_ip ) ) {
		return;
	}

	// ログアウト処理の中で set_current_user が再び呼ばれるため、再入を防ぐ
	$tbipac_checking = true;
	wp_destroy_current_session();
	wp_clear_auth_cookie();
	wp_set_current_user( 0 );

	tbipac_ip_block_log_access( $client_ip, 'admin_ip_not_allowed', 'admin' );
	tbipac_ip_block_block_access();
}
