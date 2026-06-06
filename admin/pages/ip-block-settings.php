<?php
/**
 * IP Access Control IP Block Settings Page
 *
 * IPブロック設定ページ（シンプルUI版）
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

// フォーム処理
// - エクスポート: admin_init フック（admin/menu.php）
// - 初期設定適用: AJAX（admin/menu.php）
// - 保存: AJAX（admin/menu.php）
// - インポート: admin_init フック（admin/menu.php）

// 現在の設定を取得（配列であることを保証）
$tbipac_ip_whitelist = get_option( 'tbipac_ip_whitelist', array() );
$tbipac_ip_whitelist = is_array( $tbipac_ip_whitelist ) ? $tbipac_ip_whitelist : array();
$tbipac_ip_blacklist = get_option( 'tbipac_ip_blacklist', array() );
$tbipac_ip_blacklist = is_array( $tbipac_ip_blacklist ) ? $tbipac_ip_blacklist : array();
$tbipac_backend_enabled = get_option( 'tbipac_backend_enabled', 1 );
$tbipac_backend_protect_xmlrpc = get_option( 'tbipac_backend_protect_xmlrpc', 0 );
$tbipac_backend_country_mode = get_option( 'tbipac_backend_country_mode', 'whitelist' );
$tbipac_backend_countries = get_option( 'tbipac_backend_countries', array( 'JP' ) );
$tbipac_frontend_enabled = get_option( 'tbipac_frontend_enabled', 0 );
$tbipac_frontend_protect_targets = get_option( 'tbipac_frontend_protect_targets', array() );
$tbipac_frontend_protect_targets = is_array( $tbipac_frontend_protect_targets ) ? $tbipac_frontend_protect_targets : array();
$tbipac_frontend_countries = get_option( 'tbipac_frontend_countries', get_option( 'tbipac_frontend_blocked_countries', array() ) );
$tbipac_block_response_code = get_option( 'tbipac_block_response_code', '403' );
$tbipac_block_message = get_option( 'tbipac_block_message', 'Access Denied.' );
$tbipac_ip_detection_method = get_option( 'tbipac_ip_detection_method', 'remote_addr' );
// 旧バージョンの 'auto' 設定を 'remote_addr' にマイグレーション
if ( $tbipac_ip_detection_method === 'auto' ) {
	$tbipac_ip_detection_method = 'remote_addr';
	update_option( 'tbipac_ip_detection_method', 'remote_addr' );
}

// 現在のIPアドレスと国コードを取得
$tbipac_current_ip = tbipac_ip_block_get_client_ip();
$tbipac_current_geo_info = tbipac_get_geo_info( $tbipac_current_ip, 'country' );
$tbipac_current_country_code = $tbipac_current_geo_info['country_code'] ?? '';
$tbipac_current_country_name = $tbipac_current_geo_info['country_name'] ?? '';

// GeoLite2データベースの存在チェック
$tbipac_geolite2_country_exists = file_exists( TBIPAC_GEOIP_COUNTRY_DB_PATH );
$tbipac_geolite2_city_exists = file_exists( TBIPAC_GEOIP_CITY_DB_PATH );
$tbipac_geolite2_asn_exists = file_exists( TBIPAC_GEOIP_ASN_DB_PATH );
$tbipac_geolite2_all_exists = $tbipac_geolite2_country_exists && $tbipac_geolite2_city_exists && $tbipac_geolite2_asn_exists;
$tbipac_geolite2_none_exists = ! $tbipac_geolite2_country_exists && ! $tbipac_geolite2_city_exists && ! $tbipac_geolite2_asn_exists;

// メンテナンスページURL（マルチサイト対応）
if ( is_multisite() ) {
	if ( current_user_can( 'manage_network_options' ) ) {
		// ネットワーク管理者の場合はネットワーク管理画面へのリンク
		$tbipac_maintenance_page_url = network_admin_url( 'admin.php?page=trustbrain-ip-access-control-maintenance' );
		$tbipac_can_access_maintenance = true;
	} else {
		// サイト管理者の場合はリンクなし（アクセス権がないため）
		$tbipac_maintenance_page_url = '';
		$tbipac_can_access_maintenance = false;
	}
} else {
	// シングルサイトの場合は通常のadmin_url
	$tbipac_maintenance_page_url = admin_url( 'admin.php?page=trustbrain-ip-access-control-maintenance' );
	$tbipac_can_access_maintenance = true;
}

// バイパスモードの状態を確認（固定ナビで表示するため先に取得）
$tbipac_bypass_remaining = tbipac_ip_block_get_bypass_remaining_time();
?>

<div class="wrap trustbrain-ip-access-control-page">
	<h1 class="wp-heading-inline"><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<?php if ( $tbipac_geolite2_none_exists ) : ?>
	<!-- GeoLite2データベース未ダウンロード警告 -->
	<div class="notice notice-warning" style="margin: 15px 0;">
		<p>
			<?php
			if ( $tbipac_can_access_maintenance ) {
				printf(
					/* translators: 1: opening link tag, 2: closing link tag */
					esc_html__( '国別IP制限機能を利用するには、GeoLite2データベースのダウンロードが必要です。%1$sメンテナンス画面で設定%2$s', 'trustbrain-ip-access-control' ),
					'<a href="' . esc_url( $tbipac_maintenance_page_url ) . '">',
					'</a>'
				);
			} else {
				esc_html_e( '国別IP制限機能を利用するには、GeoLite2データベースのダウンロードが必要です。ネットワーク管理者にお問い合わせください。', 'trustbrain-ip-access-control' );
			}
			?>
		</p>
	</div>
	<?php elseif ( ! $tbipac_geolite2_all_exists ) : ?>
	<!-- GeoLite2データベース不完全警告 -->
	<div class="notice notice-warning" style="margin: 15px 0;">
		<p>
			<?php
			if ( $tbipac_can_access_maintenance ) {
				printf(
					/* translators: 1: opening link tag, 2: closing link tag */
					esc_html__( '国別IP制限機能を利用するためのGeoLite2データベースのダウンロードが不完全です。%1$sメンテナンス画面で確認%2$s', 'trustbrain-ip-access-control' ),
					'<a href="' . esc_url( $tbipac_maintenance_page_url ) . '">',
					'</a>'
				);
			} else {
				esc_html_e( '国別IP制限機能を利用するためのGeoLite2データベースのダウンロードが不完全です。ネットワーク管理者にお問い合わせください。', 'trustbrain-ip-access-control' );
			}
			?>
		</p>
	</div>
	<?php endif; ?>


	<!-- 固定ナビゲーション -->
	<div id="tb-section-nav" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 10px 15px; margin: 15px 0; position: sticky; top: 32px; z-index: 100;">
		<!-- メッセージ表示エリア（AJAX保存結果など） -->
		<div id="trustbrain-ip-access-control-message-area"></div>
		<!-- 上段: セクションジャンプ + IP情報 -->
		<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
			<div>
				<a href="#section-ip-list" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( 'IP許可/拒否リスト', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-backend" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( '管理画面アクセス制限', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-frontend" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( '公開ページアクセス制限', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-other" class="button button-small"><?php esc_html_e( 'その他設定', 'trustbrain-ip-access-control' ); ?></a>
			</div>
			<div>
				<?php esc_html_e( 'IP:', 'trustbrain-ip-access-control' ); ?> <code><?php echo esc_html( $tbipac_current_ip ); ?></code>
				<?php esc_html_e( '国:', 'trustbrain-ip-access-control' ); ?> <strong><?php echo esc_html( $tbipac_current_country_code ?: 'N/A' ); ?></strong>
			</div>
		</div>
		<!-- 下段: 操作ボタン -->
		<div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #ddd; padding-top: 10px;">
			<button type="button" id="trustbrain-ip-access-control-reset-nav-button" class="button button-secondary" style="color: #d63638; border-color: #d63638;"><?php esc_html_e( '初期設定を適用', 'trustbrain-ip-access-control' ); ?></button>
			<button type="button" id="trustbrain-ip-access-control-save-nav-button" class="button button-primary"><?php esc_html_e( '変更を保存', 'trustbrain-ip-access-control' ); ?></button>
		</div>
		<?php if ( $tbipac_bypass_remaining !== false ) :
			$tbipac_bypass_hours = floor( $tbipac_bypass_remaining / 3600 );
			$tbipac_bypass_minutes = floor( ( $tbipac_bypass_remaining % 3600 ) / 60 );
		?>
		<!-- 緊急バイパスモード表示 -->
		<div id="emergency-bypass-status" style="display: flex; justify-content: space-between; align-items: center; background: #e7f5ff; border-top: 1px solid #0073aa; margin-top: 10px; padding: 8px 0;">
			<span style="color: #0073aa; font-weight: 500;">
				🔓 <?php esc_html_e( '緊急バイパスモード有効', 'trustbrain-ip-access-control' ); ?>
				<span style="font-weight: normal; color: #666; margin-left: 8px;">
					<?php
					printf(
						/* translators: %1$d: hours, %2$d: minutes */
						esc_html__( '残り %1$d時間%2$d分', 'trustbrain-ip-access-control' ),
						absint( $tbipac_bypass_hours ),
						absint( $tbipac_bypass_minutes )
					);
					?>
				</span>
			</span>
			<button type="button" class="button button-small" id="clear-emergency-bypass" style="color: #d63638; border-color: #d63638;">
				<?php esc_html_e( '解除', 'trustbrain-ip-access-control' ); ?>
			</button>
		</div>
		<?php endif; ?>
	</div>

	<!-- 2カラムレイアウト -->
	<div style="display: flex; gap: 20px; align-items: flex-start;">
		<!-- メインコンテンツ（左） -->
		<div style="flex: 1; min-width: 0;">

	<form method="post" action="" id="trustbrain-ip-access-control-settings-form">
		<?php wp_nonce_field( 'tbipac_ip_block_settings', 'tbipac_ip_block_nonce' ); ?>

		<!-- 1. IP許可/拒否リスト -->
		<div id="section-ip-list" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( 'IP許可/拒否リスト', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( 'IPアドレスによる許可／拒否を、', 'trustbrain-ip-access-control' ); ?><strong style="color: blue;"><?php esc_html_e( '管理画面アクセス制限および公開ページアクセス制限よりも優先して適用します。', 'trustbrain-ip-access-control' ); ?></strong>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="ip_whitelist"><?php esc_html_e( '許可 IP（ホワイトリスト）', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<textarea name="ip_whitelist" id="ip_whitelist" rows="5" class="large-text code" placeholder="203.0.113.1&#13;&#10;192.168.1.0/24&#13;&#10;AS12345"><?php echo esc_textarea( implode( "\n", $tbipac_ip_whitelist ) ); ?></textarea>
							<div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
								<button type="button" class="button button-small" id="add-current-ip"><?php esc_html_e( '現在のIPを追加', 'trustbrain-ip-access-control' ); ?></button>
								<code style="font-size: 12px;"><?php echo esc_html( $tbipac_current_ip ); ?></code>
							</div>
							<p class="description" style="margin-top: 8px;">
								<?php esc_html_e( '管理者自身の IP アドレスや外部連携サーバーなど、無条件で許可する IP / CIDR / ASN（AS12345 形式）を指定できます。', 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( '1行に1つずつ入力してください。# 以降はコメントとして無視されます（例: 192.168.1.1 # 本社）。', 'trustbrain-ip-access-control' ); ?><br>
								<span style="color: blue;"><?php esc_html_e( '※ 設定を誤ると、管理者自身がアクセスできなくなる可能性がるため、必ず管理者の IP アドレスを登録することを推奨します。', 'trustbrain-ip-access-control' ); ?></span>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ip_blacklist"><?php esc_html_e( '拒否 IP（ブラックリスト）', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<textarea name="ip_blacklist" id="ip_blacklist" rows="3" class="large-text code" placeholder="1.2.3.4&#13;&#10;AS12345"><?php echo esc_textarea( implode( "\n", $tbipac_ip_blacklist ) ); ?></textarea>
							<p class="description">
								<?php esc_html_e( '特定の執拗な攻撃元や、不正アクセス元など、無条件で拒否（遮断）する IP / CIDR / ASN（AS12345 形式）を指定できます', 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( '1行に1つずつ入力してください。# 以降はコメントとして無視されます（例: AS12345 # 悪質ホスティング）。', 'trustbrain-ip-access-control' ); ?>
							</p>
						</td>
					</tr>
				</table>
				<!-- 重複IP警告エリア -->
				<div id="ip-duplicate-warning" style="display: none; margin-top: 10px; padding: 10px 12px; background: #fff8e5; border-left: 4px solid #ffb900; color: #826200;">
				</div>
			</div>
		</div>

		<!-- 2. 管理画面アクセス制限 -->
		<div id="section-backend" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( '管理画面アクセス制限', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( '管理画面へのアクセスに対して、アクセス制限を適用します。', 'trustbrain-ip-access-control' ); ?>
					<?php esc_html_e( '対象: /wp-admin/, wp-login.php, wp-signup.php', 'trustbrain-ip-access-control' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( '保護の有効化', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<fieldset>
								<label style="display:block;">
									<input type="checkbox" name="backend_enabled" value="1" <?php checked( $tbipac_backend_enabled, 1 ); ?> id="backend_enabled">
									<?php esc_html_e( '管理画面に、アクセス制限を適用する', 'trustbrain-ip-access-control' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '許可する国コード', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<input type="hidden" name="backend_country_mode" id="backend_country_mode" value="whitelist">
							<?php
							$tbipac_backend_country_restriction_enabled = (bool) get_option( 'tbipac_backend_country_restriction_enabled', true );
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="backend_country_restriction_enabled" value="1" <?php checked( $tbipac_backend_country_restriction_enabled ); ?> id="backend_country_restriction_enabled">
								<?php esc_html_e( '指定した国コードからのアクセスのみを許可する', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="backend_countries_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd; <?php echo $tbipac_backend_country_restriction_enabled ? '' : 'opacity: 0.5;'; ?>">
								<input type="text" name="backend_countries" id="backend_countries" value="<?php echo esc_attr( implode( ', ', $tbipac_backend_countries ) ); ?>" class="regular-text code" placeholder="JP" <?php echo $tbipac_backend_country_restriction_enabled ? '' : 'disabled'; ?>>
								<?php
								// 「IP制限」優先メッセージ表示判定（管理画面ON、国コード制限ON、IP制限ON の3条件すべて）
								$tbipac_backend_ip_whitelist_enabled_for_priority = (bool) get_option( 'tbipac_backend_ip_whitelist_enabled', false );
								$tbipac_show_country_priority_info = $tbipac_backend_enabled
									&& $tbipac_backend_country_restriction_enabled
									&& $tbipac_backend_ip_whitelist_enabled_for_priority;
								?>
								<div id="backend-country-priority-info" style="<?php echo $tbipac_show_country_priority_info ? '' : 'display:none;'; ?> margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
									<p style="margin: 0;">
										<?php esc_html_e( '「IP 制限」が設定されている場合、国コードの指定より優先されます', 'trustbrain-ip-access-control' ); ?>
									</p>
								</div>
								<p class="description">
									<?php esc_html_e( '管理画面は、日本（JP）など、利用が想定される国からのみアクセスを許可する方式が安全です。', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'IP 制限', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php
							$tbipac_backend_ip_whitelist_enabled = (bool) get_option( 'tbipac_backend_ip_whitelist_enabled', false );
							$tbipac_backend_ip_whitelist = get_option( 'tbipac_backend_ip_whitelist', array() );
							$tbipac_backend_ip_whitelist = is_array( $tbipac_backend_ip_whitelist ) ? $tbipac_backend_ip_whitelist : array();
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="backend_ip_whitelist_enabled" value="1" <?php checked( $tbipac_backend_ip_whitelist_enabled ); ?> id="backend_ip_whitelist_enabled">
								<?php esc_html_e( '指定した IP アドレス（CIDR 範囲）のみ許可する（推奨）', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="backend_ip_whitelist_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd; <?php echo $tbipac_backend_ip_whitelist_enabled ? '' : 'opacity: 0.5;'; ?>">
								<textarea name="backend_ip_whitelist" id="backend_ip_whitelist" rows="3" class="large-text code" placeholder="1.2.3.4&#13;&#10;10.0.0.0/8" <?php echo $tbipac_backend_ip_whitelist_enabled ? '' : 'disabled'; ?>><?php echo esc_textarea( implode( "\n", $tbipac_backend_ip_whitelist ) ); ?></textarea>
								<div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
									<button type="button" class="button button-small" id="add-current-ip-backend" <?php echo $tbipac_backend_ip_whitelist_enabled ? '' : 'disabled'; ?>><?php esc_html_e( '現在のIPを追加', 'trustbrain-ip-access-control' ); ?></button>
									<code style="font-size: 12px;"><?php echo esc_html( $tbipac_current_ip ); ?></code>
								</div>
								<p class="description" style="margin-top: 8px;">
									<?php esc_html_e( '管理画面へのアクセスを許可する IP / CIDR / ASN（AS12345 形式）を指定できます。', 'trustbrain-ip-access-control' ); ?><br>
									<?php esc_html_e( '1行に1つずつ入力してください。# 以降はコメントです。', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '追加保護', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php $tbipac_backend_protect_rest_api = (bool) get_option( 'tbipac_backend_protect_rest_api', false ); ?>
							<label style="display:block; margin-bottom: 8px;">
								<input type="checkbox" name="backend_protect_xmlrpc" value="1" <?php checked( $tbipac_backend_protect_xmlrpc, 1 ); ?> id="backend_protect_xmlrpc">
								<?php esc_html_e( 'XML-RPC（xmlrpc.php）にも、管理画面と同様のアクセス制限を適用する', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description" style="margin-left: 24px; margin-bottom: 16px;">
								<span style="color: blue;"><?php esc_html_e( '有効にすると、Jetpack・外部ツール等によるXML-RPC通信で接続エラーが発生する可能性があります。', 'trustbrain-ip-access-control' ); ?></span>
							</p>
							<label style="display:block; margin-bottom: 8px;">
								<input type="checkbox" name="backend_protect_rest_api" value="1" <?php checked( $tbipac_backend_protect_rest_api, 1 ); ?> id="backend_protect_rest_api">
								<?php esc_html_e( 'REST API のユーザー情報・設定エンドポイントにも、管理画面と同様のアクセス制限を適用する', 'trustbrain-ip-access-control' ); ?>
							</label>
							<?php
							$tbipac_backend_country_restriction_enabled_for_warning = (bool) get_option( 'tbipac_backend_country_restriction_enabled', true );
							$tbipac_backend_ip_whitelist_enabled_for_warning        = (bool) get_option( 'tbipac_backend_ip_whitelist_enabled', false );
							// チェックボックス ON かつ値が空でない場合のみ実質的な保護がある
							$tbipac_country_has_value = $tbipac_backend_country_restriction_enabled_for_warning && ! empty( $tbipac_backend_countries );
							$tbipac_ip_has_value      = $tbipac_backend_ip_whitelist_enabled_for_warning && ! empty( $tbipac_backend_ip_whitelist );
							$tbipac_show_backend_warning = $tbipac_backend_enabled
								&& ( $tbipac_backend_protect_xmlrpc || $tbipac_backend_protect_rest_api )
								&& ! $tbipac_country_has_value
								&& ! $tbipac_ip_has_value;
							?>
							<div id="backend-protection-warning" style="<?php echo $tbipac_show_backend_warning ? '' : 'display:none;'; ?> margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
								<p style="margin: 0;">
									<strong><?php esc_html_e( '警告:', 'trustbrain-ip-access-control' ); ?></strong>
									<?php esc_html_e( '「許可する国コード」または「IP 制限」のいずれかを有効にしないと、追加保護（XML-RPC / REST API）は実質的に機能しません。', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr id="emergency-url-section">
						<th scope="row"><?php esc_html_e( '緊急アクセスURL', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<p class="description" style="margin-bottom: 12px;">
								<?php esc_html_e( 'アクセス制限により管理画面にログインできなくなった場合に備えて、緊急アクセス用のURLを発行できます。', 'trustbrain-ip-access-control' ); ?>
							</p>
							<?php
							$tbipac_emergency_token_data = get_option( 'tbipac_emergency_token', array() );
							$tbipac_has_token = ! empty( $tbipac_emergency_token_data['token'] );
							$tbipac_show_url = isset( $_GET['show_emergency_url'] ) && $_GET['show_emergency_url'] === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for emergency access URL display toggle; value is only used in a strict equality check against '1' and is not stored, passed to SQL, or output. / 緊急アクセスURL表示トグル用GETパラメータ。値は '1' との一致判定にのみ使用し、変数への保存・SQL・出力には渡らない。
							?>
							<div id="emergency-url-container">
								<?php if ( $tbipac_has_token ) : ?>
									<!-- 発行済み：通常表示（URLは非表示） -->
									<div id="emergency-url-issued" style="<?php echo $tbipac_show_url ? 'display: none;' : ''; ?>">
										<p style="margin: 0 0 8px 0; color: #00a32a; font-weight: bold;">
											<?php esc_html_e( '✓ 緊急アクセスURLは発行済みです', 'trustbrain-ip-access-control' ); ?>
										</p>
										<p class="description" style="margin: 0 0 12px 0;">
											<?php
											printf(
												/* translators: %s: date */
												esc_html__( '発行日時: %s', 'trustbrain-ip-access-control' ),
												esc_html( tbipac_format_datetime( $tbipac_emergency_token_data['created_at'] ?? 0, true ) )
											);
											?>
										</p>
										<div style="display: flex; gap: 8px; flex-wrap: wrap;">
											<button type="button" class="button" id="show-emergency-url"><?php esc_html_e( 'URLを表示', 'trustbrain-ip-access-control' ); ?></button>
											<button type="button" class="button" id="resend-emergency-url-email"><?php esc_html_e( 'メールで再送信', 'trustbrain-ip-access-control' ); ?></button>
											<button type="button" class="button" id="regenerate-emergency-url"><?php esc_html_e( 'URLを無効化して再発行', 'trustbrain-ip-access-control' ); ?></button>
											<button type="button" class="button" id="revoke-emergency-url" style="color: #d63638;"><?php esc_html_e( 'URLを無効化', 'trustbrain-ip-access-control' ); ?></button>
										</div>
									</div>
									<!-- URL表示（発行直後または「URLを表示」クリック時） -->
									<div id="emergency-url-display" style="background: #fff8e5; border: 1px solid #ffb900; padding: 15px; margin-bottom: 12px; <?php echo $tbipac_show_url ? '' : 'display: none;'; ?>">
										<p style="margin: 0 0 8px 0; font-weight: bold; color: #826200;">
											<?php esc_html_e( '⚠️ このURLは安全な場所に保管してください', 'trustbrain-ip-access-control' ); ?>
										</p>
										<div style="display: flex; gap: 8px; margin-bottom: 12px;">
											<input type="text" id="emergency-url-text" value="<?php echo esc_url( admin_url( 'admin.php?page=trustbrain-ip-access-control&emergency_token=' . $tbipac_emergency_token_data['token'] ) ); ?>" class="large-text code" readonly style="flex: 1;">
											<button type="button" class="button" id="copy-emergency-url"><?php esc_html_e( 'コピー', 'trustbrain-ip-access-control' ); ?></button>
										</div>
										<div style="display: flex; gap: 8px; align-items: center; margin-bottom: 12px;">
											<span><?php esc_html_e( 'メールで送信:', 'trustbrain-ip-access-control' ); ?></span>
											<input type="email" id="emergency-url-email" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" class="regular-text">
											<button type="button" class="button" id="send-emergency-url-email"><?php esc_html_e( '送信', 'trustbrain-ip-access-control' ); ?></button>
										</div>
										<p class="description" style="margin: 0; color: #826200;">
											<?php esc_html_e( '※ このURLはページを離れると非表示になります', 'trustbrain-ip-access-control' ); ?>
										</p>
									</div>
								<?php else : ?>
									<div id="emergency-url-generate">
										<button type="button" class="button button-primary" id="generate-emergency-url"><?php esc_html_e( '緊急アクセスURLを発行', 'trustbrain-ip-access-control' ); ?></button>
									</div>
								<?php endif; ?>
							</div>
							<p class="description" style="margin-top: 8px;">
								<span style="color: #666;"><?php esc_html_e( '※ このURLを知っている人は誰でもログイン画面にアクセスできます。ログイン自体は通常通りID/パスワードが必要です。', 'trustbrain-ip-access-control' ); ?></span>
							</p>
							<p class="description">
								<span style="color: #666;"><?php esc_html_e( '※ 緊急URLでアクセスすると、6時間の間IP制限がバイパスされます。', 'trustbrain-ip-access-control' ); ?></span>
							</p>
							<?php wp_nonce_field( 'tbipac_emergency_url', 'tbipac_emergency_url_nonce' ); ?>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- 3. 公開ページアクセス制限 -->
		<div id="section-frontend" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( '公開ページアクセス制限', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( '公開ページへのアクセスに対して、アクセス制限を適用します。', 'trustbrain-ip-access-control' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( '保護の有効化', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<fieldset>
								<label style="display:block; margin-bottom: 12px;">
									<input type="checkbox" name="frontend_enabled" value="1" <?php checked( $tbipac_frontend_enabled, 1 ); ?> id="frontend_enabled">
									<?php esc_html_e( '公開ページに、アクセス制限を適用する', 'trustbrain-ip-access-control' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '許可する国コード', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php
							$tbipac_frontend_country_restriction_enabled = (bool) get_option( 'tbipac_frontend_country_restriction_enabled', true );
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="frontend_country_restriction_enabled" value="1" <?php checked( $tbipac_frontend_country_restriction_enabled ); ?> id="frontend_country_restriction_enabled">
								<?php esc_html_e( '指定した国コードからのアクセスのみを許可する', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="frontend_countries_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd; <?php echo $tbipac_frontend_country_restriction_enabled ? '' : 'opacity: 0.5;'; ?>">
								<input type="text" name="frontend_countries" id="frontend_countries" value="<?php echo esc_attr( implode( ', ', $tbipac_frontend_countries ) ); ?>" class="regular-text code" placeholder="JP, US" <?php echo $tbipac_frontend_country_restriction_enabled ? '' : 'disabled'; ?>>
								<p class="description">
									<?php esc_html_e( '例: JP, US（日本とアメリカのみ許可）', 'trustbrain-ip-access-control' ); ?><br>
									<?php esc_html_e( '日本国内向けサイトの場合、日本（JP）および米国（US）からのアクセスを許可する設定を推奨します。', 'trustbrain-ip-access-control' ); ?><br>
									<span style="color: blue;"><?php esc_html_e( '※ 米国（US）を許可せず、検索エンジンのIPのみをホワイトリストに設定した場合、検索エンジンからクローキングと判断される可能性があります。', 'trustbrain-ip-access-control' ); ?></span>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '拒否 IP', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php
							$tbipac_frontend_ip_blacklist_enabled = (bool) get_option( 'tbipac_frontend_ip_blacklist_enabled', false );
							$tbipac_frontend_ip_blacklist = get_option( 'tbipac_frontend_ip_blacklist', array() );
							$tbipac_frontend_ip_blacklist = is_array( $tbipac_frontend_ip_blacklist ) ? $tbipac_frontend_ip_blacklist : array();
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="frontend_ip_blacklist_enabled" value="1" <?php checked( $tbipac_frontend_ip_blacklist_enabled ); ?> id="frontend_ip_blacklist_enabled">
								<?php esc_html_e( '指定した IP アドレス（CIDR 範囲）を拒否する', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="frontend_ip_blacklist_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd; <?php echo $tbipac_frontend_ip_blacklist_enabled ? '' : 'opacity: 0.5;'; ?>">
								<textarea name="frontend_ip_blacklist" id="frontend_ip_blacklist" rows="3" class="large-text code" placeholder="1.2.3.4&#13;&#10;10.0.0.0/8" <?php echo $tbipac_frontend_ip_blacklist_enabled ? '' : 'disabled'; ?>><?php echo esc_textarea( implode( "\n", $tbipac_frontend_ip_blacklist ) ); ?></textarea>
								<p class="description">
									<?php esc_html_e( '公開ページへのアクセスを拒否する IP / CIDR / ASN（AS12345 形式）を指定できます。', 'trustbrain-ip-access-control' ); ?><br>
									<?php esc_html_e( '1行に1つずつ入力してください。# 以降はコメントです。', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr id="frontend_protect_targets_row">
						<th scope="row"><?php esc_html_e( '制限対象', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php
							// 固定ページ一覧を取得
							$pages = get_pages( array( 'post_status' => 'publish', 'sort_column' => 'menu_order,post_title' ) );

							// 投稿タイプ一覧を取得（page以外の公開投稿タイプ）
							$tbipac_post_types = get_post_types( array( 'public' => true ), 'objects' );
							unset( $tbipac_post_types['attachment'] );

							// タクソノミー一覧を取得（公開タクソノミー）
							$tbipac_taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );

							// 「個別指定」が選択されているか
							$tbipac_is_individual_selected = in_array( 'individual', $tbipac_frontend_protect_targets, true );

							// 警告表示用：国コード制限・拒否IP制限の状態
							$tbipac_frontend_country_enabled_for_warning      = (bool) get_option( 'tbipac_frontend_country_restriction_enabled', true );
							$tbipac_frontend_ip_blacklist_enabled_for_warning = (bool) get_option( 'tbipac_frontend_ip_blacklist_enabled', false );
							$tbipac_frontend_country_has_value                = $tbipac_frontend_country_enabled_for_warning && ! empty( $tbipac_frontend_countries );
							$tbipac_frontend_ip_has_value                     = $tbipac_frontend_ip_blacklist_enabled_for_warning && ! empty( $tbipac_frontend_ip_blacklist );
							$tbipac_frontend_no_restriction                   = ! $tbipac_frontend_country_has_value && ! $tbipac_frontend_ip_has_value;

							// 警告1: 「制限対象をページ毎に指定する」用
							$tbipac_show_frontend_individual_warning = $tbipac_frontend_enabled
								&& $tbipac_is_individual_selected
								&& $tbipac_frontend_no_restriction;

							// 警告2: 「コメント投稿/トラックバック/oEmbed/REST API」グループ用
							$tbipac_has_operation_target = in_array( 'comment', $tbipac_frontend_protect_targets, true )
								|| in_array( 'trackback', $tbipac_frontend_protect_targets, true )
								|| in_array( 'oembed', $tbipac_frontend_protect_targets, true )
								|| in_array( 'rest_api', $tbipac_frontend_protect_targets, true );
							$tbipac_show_frontend_operations_warning = $tbipac_frontend_enabled
								&& $tbipac_has_operation_target
								&& $tbipac_frontend_no_restriction;
							?>

							<div id="frontend_protect_targets" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd;">
								<!-- 制限対象をページ毎に指定する -->
								<div style="margin-bottom: 16px;">
									<label style="display: block; margin-bottom: 8px;">
										<input type="checkbox" name="frontend_protect_targets[]" value="individual" <?php checked( $tbipac_is_individual_selected ); ?> id="frontend_protect_individual_checkbox">
										<strong><?php esc_html_e( '制限対象をページ毎に指定する', 'trustbrain-ip-access-control' ); ?></strong>
									</label>
									<div id="frontend-protection-individual-warning" style="<?php echo $tbipac_show_frontend_individual_warning ? '' : 'display:none;'; ?> margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
										<p style="margin: 0;">
											<strong><?php esc_html_e( '警告:', 'trustbrain-ip-access-control' ); ?></strong>
											<?php esc_html_e( '「許可する国コード」または「拒否 IP」のいずれかを有効にしないと、この保護対象は実質的に機能しません。', 'trustbrain-ip-access-control' ); ?>
										</p>
									</div>
								</div>

								<div id="frontend_protect_individual_wrapper" style="<?php echo $tbipac_is_individual_selected ? '' : 'display: none;'; ?>">
									<div id="frontend_protect_individual">
									<!-- 固定ページ -->
									<div style="margin-bottom: 16px;">
										<strong style="display: block; margin-bottom: 8px;"><?php esc_html_e( '固定ページ', 'trustbrain-ip-access-control' ); ?></strong>
										<?php if ( ! empty( $pages ) ) : ?>
											<?php foreach ( $pages as $page ) : ?>
												<label style="display: block; margin-bottom: 4px;">
													<input type="checkbox" name="frontend_protect_targets[]" value="page:<?php echo esc_attr( $page->ID ); ?>" <?php checked( in_array( 'page:' . $page->ID, $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-individual">
													<?php echo esc_html( $page->post_title ); ?>
												</label>
											<?php endforeach; ?>
										<?php else : ?>
											<p class="description"><?php esc_html_e( '固定ページがありません。', 'trustbrain-ip-access-control' ); ?></p>
										<?php endif; ?>
									</div>

									<!-- 投稿タイプ -->
									<div style="margin-bottom: 16px;">
										<strong style="display: block; margin-bottom: 8px;"><?php esc_html_e( '投稿タイプ', 'trustbrain-ip-access-control' ); ?></strong>
										<?php foreach ( $tbipac_post_types as $post_type ) : ?>
											<?php if ( $post_type->name === 'page' ) continue; ?>
											<label style="display: block; margin-bottom: 4px;">
												<input type="checkbox" name="frontend_protect_targets[]" value="post_type:<?php echo esc_attr( $post_type->name ); ?>" <?php checked( in_array( 'post_type:' . $post_type->name, $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-individual">
												<?php echo esc_html( $post_type->labels->name ); ?>
											</label>
										<?php endforeach; ?>
									</div>

									<!-- タクソノミー -->
									<div style="margin-bottom: 16px;">
										<strong style="display: block; margin-bottom: 8px;"><?php esc_html_e( 'タクソノミー', 'trustbrain-ip-access-control' ); ?></strong>
										<?php foreach ( $tbipac_taxonomies as $taxonomy ) : ?>
											<?php if ( in_array( $taxonomy->name, array( 'nav_menu', 'link_category', 'post_format' ), true ) ) continue; ?>
											<label style="display: block; margin-bottom: 4px;">
												<input type="checkbox" name="frontend_protect_targets[]" value="taxonomy:<?php echo esc_attr( $taxonomy->name ); ?>" <?php checked( in_array( 'taxonomy:' . $taxonomy->name, $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-individual">
												<?php echo esc_html( $taxonomy->labels->name ); ?>
											</label>
										<?php endforeach; ?>
									</div>

									</div>
								</div>

								<p class="description" style="margin-top: 8px;">
									<?php esc_html_e( '選択した対象のページ表示に対してアクセス制限を適用します。', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr id="frontend_protect_operations_row">
						<th scope="row"></th>
						<td>
							<div style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd;">
								<label style="display: block; margin-bottom: 4px;">
									<input type="checkbox" name="frontend_protect_targets[]" value="comment" <?php checked( in_array( 'comment', $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-operation">
									<?php esc_html_e( 'コメント投稿', 'trustbrain-ip-access-control' ); ?>
								</label>
								<label style="display: block; margin-bottom: 4px;">
									<input type="checkbox" name="frontend_protect_targets[]" value="trackback" <?php checked( in_array( 'trackback', $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-operation">
									<?php esc_html_e( 'トラックバック', 'trustbrain-ip-access-control' ); ?>
								</label>
								<label style="display: block; margin-bottom: 4px;">
									<input type="checkbox" name="frontend_protect_targets[]" value="oembed" <?php checked( in_array( 'oembed', $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-operation">
									<?php esc_html_e( 'oEmbed（埋め込み情報）', 'trustbrain-ip-access-control' ); ?>
								</label>
								<label style="display: block; margin-bottom: 4px;">
									<input type="checkbox" name="frontend_protect_targets[]" value="rest_api" <?php checked( in_array( 'rest_api', $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-operation">
									<?php esc_html_e( 'REST API（プラグインのフォーム送信・AJAX 処理等）', 'trustbrain-ip-access-control' ); ?>
								</label>
								<div id="frontend-protection-operations-warning" style="<?php echo $tbipac_show_frontend_operations_warning ? '' : 'display:none;'; ?> margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
									<p style="margin: 0;">
										<strong><?php esc_html_e( '警告:', 'trustbrain-ip-access-control' ); ?></strong>
										<?php esc_html_e( '「許可する国コード」または「拒否 IP」のいずれかを有効にしないと、この保護対象は実質的に機能しません。', 'trustbrain-ip-access-control' ); ?>
									</p>
								</div>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '投稿操作ログ取得', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php $tbipac_frontend_post_logging_enabled = (bool) get_option( 'tbipac_frontend_post_logging_enabled', false ); ?>
							<label>
								<input type="checkbox" name="frontend_post_logging_enabled" value="1" <?php checked( $tbipac_frontend_post_logging_enabled ); ?>>
								<?php esc_html_e( '投稿操作のログを記録する', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description" style="margin-top: 8px;">
								<?php esc_html_e( 'フォーム送信、コメント投稿、トラックバック等のリクエスト情報（日時、IP、対象URL）を記録します。', 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( '攻撃傾向の分析やブラックリスト登録の判断に活用できます。', 'trustbrain-ip-access-control' ); ?>
							</p>
							<?php $tbipac_post_logging_exclude_admin = (bool) get_option( 'tbipac_frontend_post_logging_exclude_admin', 1 ); ?>
							<div style="margin-top: 8px; margin-left: 24px;">
								<label>
									<input type="checkbox" name="frontend_post_logging_exclude_admin" value="1" <?php checked( $tbipac_post_logging_exclude_admin ); ?>>
									<?php esc_html_e( '管理者としてログイン中のユーザーはログ対象外にする', 'trustbrain-ip-access-control' ); ?>
								</label>
								<p class="description" style="margin-top: 4px;">
									<?php esc_html_e( 'エディタの自動保存やブロック編集など、管理者の通常操作がログに記録されるのを防ぎます。', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- 4. その他設定 -->
		<div id="section-other" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( 'その他設定', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<table class="form-table">
					<tr>
						<th scope="row"><label for="ip_detection_method"><?php esc_html_e( 'アクセス元IPアドレスの取得方法', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<select name="ip_detection_method" id="ip_detection_method">
								<option value="remote_addr" <?php selected( $tbipac_ip_detection_method, 'remote_addr' ); ?>>REMOTE_ADDR (<?php esc_html_e( '通常環境', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="cf_connecting_ip" <?php selected( $tbipac_ip_detection_method, 'cf_connecting_ip' ); ?>>CF-Connecting-IP (<?php esc_html_e( 'Cloudflare経由', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="x_forwarded_for" <?php selected( $tbipac_ip_detection_method, 'x_forwarded_for' ); ?>>X-Forwarded-For (<?php esc_html_e( 'プロキシ/ロードバランサ経由', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="x_real_ip" <?php selected( $tbipac_ip_detection_method, 'x_real_ip' ); ?>>X-Real-IP (<?php esc_html_e( 'Nginx等', 'trustbrain-ip-access-control' ); ?>)</option>
							</select>
							<p class="description">
								<?php esc_html_e( '通常のサーバー環境では「REMOTE_ADDR」のままで問題ありません。', 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( 'Cloudflare、ロードバランサ、リバースプロキシを経由している場合は、実際のアクセス元IPを取得できる項目に変更してください。', 'trustbrain-ip-access-control' ); ?>
							</p>
							<p id="ip-detection-preview" class="description" style="margin-top: 8px; padding: 8px 12px; background: #f0f0f1; border-radius: 4px;">
								<strong><?php esc_html_e( '現在検出されているIP:', 'trustbrain-ip-access-control' ); ?></strong>
								<code id="ip-detection-preview-ip" style="background: #fff; padding: 2px 6px; margin-left: 4px;"><?php echo esc_html( $tbipac_current_ip ); ?></code>
								<span id="ip-detection-preview-country" style="margin-left: 8px;"><?php echo ! empty( $tbipac_current_country_code ) ? '(' . esc_html( $tbipac_current_country_code ) . ')' : ''; ?></span>
								<span id="ip-detection-preview-loading" style="display: none; margin-left: 8px; color: #666;"><?php esc_html_e( '読み込み中...', 'trustbrain-ip-access-control' ); ?></span>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="block_response_code"><?php esc_html_e( 'アクセス遮断時のHTTPステータスコード', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<select name="block_response_code" id="block_response_code">
								<option value="403" <?php selected( $tbipac_block_response_code, '403' ); ?>>403 Forbidden (<?php esc_html_e( '推奨：アクセス拒否を明示', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="404" <?php selected( $tbipac_block_response_code, '404' ); ?>>404 Not Found (<?php esc_html_e( '対象の存在を隠す', 'trustbrain-ip-access-control' ); ?>)</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="block_message"><?php esc_html_e( '遮断時に表示するメッセージ', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<input type="text" name="block_message" id="block_message" value="<?php echo esc_attr( $tbipac_block_message ); ?>" class="large-text" maxlength="1000">
							<p class="description"><?php esc_html_e( 'アクセスが遮断された際に、ユーザーの画面に表示されるメッセージです。', 'trustbrain-ip-access-control' ); ?></p>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<p class="submit">
			<input type="submit" name="tbipac_ip_block_save" id="submit" class="button button-primary button-hero" value="<?php esc_attr_e( '変更を保存', 'trustbrain-ip-access-control' ); ?>">
		</p>
	</form>

		</div><!-- /メインコンテンツ -->

		<!-- サイドバー（右） -->
		<div style="width: 280px; flex-shrink: 0; position: sticky; top: 130px;">

			<!-- 主要な国コード例 -->
			<div class="card" style="padding: 0; margin: 0;">
				<h3 id="country-code-toggle" style="padding: 12px 15px; margin: 0; background: #f9f9f9; font-size: 13px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
					<span><?php esc_html_e( '国コード例', 'trustbrain-ip-access-control' ); ?></span>
					<span class="dashicons dashicons-arrow-down-alt2" style="font-size: 16px; width: 16px; height: 16px;"></span>
				</h3>
				<div id="country-code-content" style="padding: 10px 15px; font-size: 12px; display: none; border-top: 1px solid #ddd;">
					<table style="width: 100%; border-collapse: collapse;">
						<tr><td><code>JP</code> <?php esc_html_e( '日本', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>US</code> <?php esc_html_e( 'アメリカ', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>GB</code> <?php esc_html_e( 'イギリス', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>CA</code> <?php esc_html_e( 'カナダ', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>AU</code> <?php esc_html_e( 'オーストラリア', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>CN</code> <?php esc_html_e( '中国', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>KR</code> <?php esc_html_e( '韓国', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>FR</code> <?php esc_html_e( 'フランス', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>DE</code> <?php esc_html_e( 'ドイツ', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>RU</code> <?php esc_html_e( 'ロシア', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>BR</code> <?php esc_html_e( 'ブラジル', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>IN</code> <?php esc_html_e( 'インド', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>SG</code> <?php esc_html_e( 'シンガポール', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>KP</code> <?php esc_html_e( '北朝鮮', 'trustbrain-ip-access-control' ); ?></td></tr>
					</table>
				</div>
			</div>

			<!-- 設定のエクスポート/インポート -->
			<div class="card" style="padding: 0; margin-top: 15px;">
				<h3 style="padding: 12px 15px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9; font-size: 13px;">
					<?php esc_html_e( 'エクスポート/インポート', 'trustbrain-ip-access-control' ); ?>
				</h3>
				<div style="padding: 15px;">
					<!-- エクスポート -->
					<form method="post" action="" style="margin-bottom: 15px;" id="trustbrain-ip-access-control-export-form">
						<?php wp_nonce_field( 'tbipac_ip_block_export', 'tbipac_ip_block_export_nonce' ); ?>
						<input type="submit" name="tbipac_ip_block_export" class="button button-secondary" style="width: 100%;" value="<?php esc_attr_e( '設定をエクスポート', 'trustbrain-ip-access-control' ); ?>">
					</form>

					<!-- インポート -->
					<form id="trustbrain-ip-access-control-import-form" method="post" enctype="multipart/form-data">
						<?php wp_nonce_field( 'tbipac_ip_block_import', 'tbipac_ip_block_import_nonce' ); ?>
						<input type="file" name="import_file" id="import_file" accept=".json" style="width: 100%; margin-bottom: 8px; font-size: 11px;">
						<button type="submit" id="trustbrain-ip-access-control-import-button" class="button button-secondary" style="width: 100%;"><?php esc_html_e( '設定をインポート', 'trustbrain-ip-access-control' ); ?></button>
						<p class="description" style="font-size: 11px; margin-top: 5px;">
							<?php esc_html_e( '※ 現在の設定は上書きされます', 'trustbrain-ip-access-control' ); ?>
						</p>
					</form>
					<!-- インポートメッセージエリア -->
					<div id="trustbrain-ip-access-control-import-message" style="margin-top: 15px; margin-bottom: 0; display: none;"></div>
				</div>
			</div>

			<!-- 初期設定 -->
			<div class="card" style="padding: 0; margin-top: 15px;">
				<h3 style="padding: 12px 15px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9; font-size: 13px;">
					<?php esc_html_e( '初期設定', 'trustbrain-ip-access-control' ); ?>
				</h3>
				<div style="padding: 15px;">
					<?php wp_nonce_field( 'tbipac_ip_block_reset', 'tbipac_ip_block_reset_nonce' ); ?>
					<button type="button" class="button button-secondary" style="width: 100%; color: #d63638; border-color: #d63638;" id="trustbrain-ip-access-control-reset-button"><?php esc_html_e( '初期設定を適用', 'trustbrain-ip-access-control' ); ?></button>
					<p class="description" style="font-size: 11px; margin-top: 5px;">
						<?php esc_html_e( '※ すべての設定に初期設定を適用します', 'trustbrain-ip-access-control' ); ?>
					</p>
				</div>
			</div>

		</div><!-- /サイドバー -->
	</div><!-- /2カラムレイアウト -->
</div>


