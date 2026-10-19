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
$tbipac_hide_user_info = (bool) get_option( 'tbipac_hide_user_info', false );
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
					esc_html__( 'The GeoLite2 database must be downloaded to use the country-based IP restriction feature. %1$sConfigure on the Maintenance page%2$s', 'trustbrain-ip-access-control' ),
					'<a href="' . esc_url( $tbipac_maintenance_page_url ) . '">',
					'</a>'
				);
			} else {
				esc_html_e( 'The GeoLite2 database must be downloaded to use the country-based IP restriction feature. Please contact the network administrator.', 'trustbrain-ip-access-control' );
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
					esc_html__( 'The GeoLite2 database required for the country-based IP restriction feature is not fully downloaded. %1$sCheck on the Maintenance page%2$s', 'trustbrain-ip-access-control' ),
					'<a href="' . esc_url( $tbipac_maintenance_page_url ) . '">',
					'</a>'
				);
			} else {
				esc_html_e( 'The GeoLite2 database required for the country-based IP restriction feature is not fully downloaded. Please contact the network administrator.', 'trustbrain-ip-access-control' );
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
				<a href="#section-ip-list" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( 'IP allow/deny list', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-backend" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( 'Backend Access Control', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-admin-ip" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( 'Administrator access control', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-frontend" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( 'Frontend Access Control', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-user-info" class="button button-small" style="margin-right: 5px;"><?php esc_html_e( 'User information protection', 'trustbrain-ip-access-control' ); ?></a>
				<a href="#section-other" class="button button-small"><?php esc_html_e( 'Other settings', 'trustbrain-ip-access-control' ); ?></a>
			</div>
			<div>
				<?php esc_html_e( 'IP:', 'trustbrain-ip-access-control' ); ?> <code><?php echo esc_html( $tbipac_current_ip ); ?></code>
				<?php esc_html_e( 'Country:', 'trustbrain-ip-access-control' ); ?> <strong><?php echo esc_html( $tbipac_current_country_code ?: 'N/A' ); ?></strong>
			</div>
		</div>
		<!-- 下段: 操作ボタン -->
		<div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #ddd; padding-top: 10px;">
			<button type="button" id="trustbrain-ip-access-control-reset-nav-button" class="button button-secondary" style="color: #d63638; border-color: #d63638;"><?php esc_html_e( 'Apply initial settings', 'trustbrain-ip-access-control' ); ?></button>
			<button type="button" id="trustbrain-ip-access-control-save-nav-button" class="button button-primary"><?php esc_html_e( 'Save changes', 'trustbrain-ip-access-control' ); ?></button>
		</div>
		<?php if ( $tbipac_bypass_remaining !== false ) :
			$tbipac_bypass_hours = floor( $tbipac_bypass_remaining / 3600 );
			$tbipac_bypass_minutes = floor( ( $tbipac_bypass_remaining % 3600 ) / 60 );
		?>
		<!-- 緊急バイパスモード表示 -->
		<div id="emergency-bypass-status" style="display: flex; justify-content: space-between; align-items: center; background: #e7f5ff; border-top: 1px solid #0073aa; margin-top: 10px; padding: 8px 0;">
			<span style="color: #0073aa; font-weight: 500;">
				🔓 <?php esc_html_e( 'Emergency bypass mode active', 'trustbrain-ip-access-control' ); ?>
				<span style="font-weight: normal; color: #666; margin-left: 8px;">
					<?php
					printf(
						/* translators: %1$d: hours, %2$d: minutes */
						esc_html__( '%1$d hours %2$d minutes remaining', 'trustbrain-ip-access-control' ),
						absint( $tbipac_bypass_hours ),
						absint( $tbipac_bypass_minutes )
					);
					?>
				</span>
			</span>
			<button type="button" class="button button-small" id="clear-emergency-bypass" style="color: #d63638; border-color: #d63638;">
				<?php esc_html_e( 'Disable', 'trustbrain-ip-access-control' ); ?>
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
				<?php esc_html_e( 'IP allow/deny list', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( 'Allow/deny by IP address,', 'trustbrain-ip-access-control' ); ?><strong style="color: blue;"><?php esc_html_e( 'Applied with priority over backend and frontend access controls.', 'trustbrain-ip-access-control' ); ?></strong>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="ip_whitelist"><?php esc_html_e( 'Allowed IPs (whitelist)', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<textarea name="ip_whitelist" id="ip_whitelist" rows="5" class="large-text code" placeholder="203.0.113.1&#13;&#10;192.168.1.0/24&#13;&#10;AS12345"><?php echo esc_textarea( implode( "\n", $tbipac_ip_whitelist ) ); ?></textarea>
							<div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
								<button type="button" class="button button-small" id="add-current-ip"><?php esc_html_e( 'Add current IP', 'trustbrain-ip-access-control' ); ?></button>
								<code style="font-size: 12px;"><?php echo esc_html( $tbipac_current_ip ); ?></code>
							</div>
							<p class="description" style="margin-top: 8px;">
								<?php esc_html_e( "Specify IP / CIDR / ASN (AS12345 format) to unconditionally allow, such as the administrator's own IP or external integration servers.", 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( 'Enter one per line. Anything after # is ignored as a comment (e.g., 192.168.1.1 # HQ).', 'trustbrain-ip-access-control' ); ?><br>
								<span style="color: blue;"><?php esc_html_e( "* Incorrect settings may lock out the administrator. We strongly recommend registering the administrator's IP address.", 'trustbrain-ip-access-control' ); ?></span>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ip_blacklist"><?php esc_html_e( 'Denied IPs (blacklist)', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<textarea name="ip_blacklist" id="ip_blacklist" rows="3" class="large-text code" placeholder="1.2.3.4&#13;&#10;AS12345"><?php echo esc_textarea( implode( "\n", $tbipac_ip_blacklist ) ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Specify IP / CIDR / ASN (AS12345 format) to unconditionally deny (block), such as persistent attackers or unauthorized access sources', 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( 'Enter one per line. Anything after # is ignored as a comment (e.g., AS12345 # malicious hosting).', 'trustbrain-ip-access-control' ); ?>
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
				<?php esc_html_e( 'Backend Access Control', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( 'Apply access restriction to backend requests.', 'trustbrain-ip-access-control' ); ?>
					<?php esc_html_e( 'Targets: /wp-admin/, wp-login.php, wp-signup.php', 'trustbrain-ip-access-control' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable protection', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<fieldset>
								<label style="display:block;">
									<input type="checkbox" name="backend_enabled" value="1" <?php checked( $tbipac_backend_enabled, 1 ); ?> id="backend_enabled">
									<?php esc_html_e( 'Apply access restriction to the backend', 'trustbrain-ip-access-control' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Allowed country codes', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<input type="hidden" name="backend_country_mode" id="backend_country_mode" value="whitelist">
							<?php
							$tbipac_backend_country_restriction_enabled = (bool) get_option( 'tbipac_backend_country_restriction_enabled', true );
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="backend_country_restriction_enabled" value="1" <?php checked( $tbipac_backend_country_restriction_enabled ); ?> id="backend_country_restriction_enabled">
								<?php esc_html_e( 'Allow access only from the specified country codes', 'trustbrain-ip-access-control' ); ?>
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
										<?php esc_html_e( 'When "IP restriction" is configured, it takes precedence over the country code specification', 'trustbrain-ip-access-control' ); ?>
									</p>
								</div>
								<p class="description">
									<?php esc_html_e( 'It is safer to allow access to the backend only from expected countries such as Japan (JP).', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'IP restriction', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php
							$tbipac_backend_ip_whitelist_enabled = (bool) get_option( 'tbipac_backend_ip_whitelist_enabled', false );
							$tbipac_backend_ip_whitelist = get_option( 'tbipac_backend_ip_whitelist', array() );
							$tbipac_backend_ip_whitelist = is_array( $tbipac_backend_ip_whitelist ) ? $tbipac_backend_ip_whitelist : array();
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="backend_ip_whitelist_enabled" value="1" <?php checked( $tbipac_backend_ip_whitelist_enabled ); ?> id="backend_ip_whitelist_enabled">
								<?php esc_html_e( 'Allow only the specified IP addresses (CIDR ranges) (recommended)', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="backend_ip_whitelist_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd; <?php echo $tbipac_backend_ip_whitelist_enabled ? '' : 'opacity: 0.5;'; ?>">
								<textarea name="backend_ip_whitelist" id="backend_ip_whitelist" rows="3" class="large-text code" placeholder="1.2.3.4&#13;&#10;10.0.0.0/8" <?php echo $tbipac_backend_ip_whitelist_enabled ? '' : 'disabled'; ?>><?php echo esc_textarea( implode( "\n", $tbipac_backend_ip_whitelist ) ); ?></textarea>
								<div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
									<button type="button" class="button button-small" id="add-current-ip-backend" <?php echo $tbipac_backend_ip_whitelist_enabled ? '' : 'disabled'; ?>><?php esc_html_e( 'Add current IP', 'trustbrain-ip-access-control' ); ?></button>
									<code style="font-size: 12px;"><?php echo esc_html( $tbipac_current_ip ); ?></code>
								</div>
								<p class="description" style="margin-top: 8px;">
									<?php esc_html_e( 'Specify IP / CIDR / ASN (AS12345 format) to allow access to the backend.', 'trustbrain-ip-access-control' ); ?><br>
									<?php esc_html_e( 'Enter one per line. Anything after # is treated as a comment.', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Additional protection', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php $tbipac_backend_protect_rest_api = (bool) get_option( 'tbipac_backend_protect_rest_api', false ); ?>
							<label style="display:block; margin-bottom: 8px;">
								<input type="checkbox" name="backend_protect_xmlrpc" value="1" <?php checked( $tbipac_backend_protect_xmlrpc, 1 ); ?> id="backend_protect_xmlrpc">
								<?php esc_html_e( 'Apply the same access restriction as the backend to XML-RPC (xmlrpc.php)', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description" style="margin-left: 24px; margin-bottom: 16px;">
								<span style="color: blue;"><?php esc_html_e( 'When enabled, XML-RPC communications by Jetpack or external tools may cause connection errors.', 'trustbrain-ip-access-control' ); ?></span>
							</p>
							<label style="display:block; margin-bottom: 8px;">
								<input type="checkbox" name="backend_protect_rest_api" value="1" <?php checked( $tbipac_backend_protect_rest_api, 1 ); ?> id="backend_protect_rest_api">
								<?php esc_html_e( 'Apply the same access restriction as the backend to the REST API user info and settings endpoints', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description" id="backend-rest-api-user-info-note" style="margin-left: 24px; <?php echo $tbipac_hide_user_info ? 'display:none;' : ''; ?>">
								<?php esc_html_e( 'To cover all access from visitors who are not logged in, enable "User information protection".', 'trustbrain-ip-access-control' ); ?>
							</p>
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
									<strong><?php esc_html_e( 'Warning:', 'trustbrain-ip-access-control' ); ?></strong>
									<?php esc_html_e( 'Unless either "Allowed country codes" or "IP restriction" is enabled, the additional protection (XML-RPC / REST API) will not be effective.', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr id="emergency-url-section">
						<th scope="row"><?php esc_html_e( 'Emergency access URL', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<p class="description" style="margin-bottom: 12px;">
								<?php esc_html_e( 'You can issue an emergency access URL in case you cannot log in to the backend due to access restrictions.', 'trustbrain-ip-access-control' ); ?>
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
											<?php esc_html_e( '✓ An emergency access URL has been issued', 'trustbrain-ip-access-control' ); ?>
										</p>
										<p class="description" style="margin: 0 0 12px 0;">
											<?php
											printf(
												/* translators: %s: date */
												esc_html__( 'Issued at: %s', 'trustbrain-ip-access-control' ),
												esc_html( tbipac_format_datetime( $tbipac_emergency_token_data['created_at'] ?? 0, true ) )
											);
											?>
										</p>
										<div style="display: flex; gap: 8px; flex-wrap: wrap;">
											<button type="button" class="button" id="show-emergency-url"><?php esc_html_e( 'Show URL', 'trustbrain-ip-access-control' ); ?></button>
											<button type="button" class="button" id="resend-emergency-url-email"><?php esc_html_e( 'Resend by email', 'trustbrain-ip-access-control' ); ?></button>
											<button type="button" class="button" id="regenerate-emergency-url"><?php esc_html_e( 'Disable URL and reissue', 'trustbrain-ip-access-control' ); ?></button>
											<button type="button" class="button" id="revoke-emergency-url" style="color: #d63638;"><?php esc_html_e( 'Disable URL', 'trustbrain-ip-access-control' ); ?></button>
										</div>
									</div>
									<!-- URL表示（発行直後または「URLを表示」クリック時） -->
									<div id="emergency-url-display" style="background: #fff8e5; border: 1px solid #ffb900; padding: 15px; margin-bottom: 12px; <?php echo $tbipac_show_url ? '' : 'display: none;'; ?>">
										<p style="margin: 0 0 8px 0; font-weight: bold; color: #826200;">
											<?php esc_html_e( '⚠️ Please keep this URL in a safe place', 'trustbrain-ip-access-control' ); ?>
										</p>
										<div style="display: flex; gap: 8px; margin-bottom: 12px;">
											<input type="text" id="emergency-url-text" value="<?php echo esc_url( admin_url( 'admin.php?page=trustbrain-ip-access-control&emergency_token=' . $tbipac_emergency_token_data['token'] ) ); ?>" class="large-text code" readonly style="flex: 1;">
											<button type="button" class="button" id="copy-emergency-url"><?php esc_html_e( 'Copy', 'trustbrain-ip-access-control' ); ?></button>
										</div>
										<div style="display: flex; gap: 8px; align-items: center; margin-bottom: 12px;">
											<span><?php esc_html_e( 'Send by email:', 'trustbrain-ip-access-control' ); ?></span>
											<input type="email" id="emergency-url-email" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" class="regular-text">
											<button type="button" class="button" id="send-emergency-url-email"><?php esc_html_e( 'Send', 'trustbrain-ip-access-control' ); ?></button>
										</div>
										<p class="description" style="margin: 0; color: #826200;">
											<?php esc_html_e( '* This URL will be hidden when you leave the page', 'trustbrain-ip-access-control' ); ?>
										</p>
									</div>
								<?php else : ?>
									<div id="emergency-url-generate">
										<button type="button" class="button button-primary" id="generate-emergency-url"><?php esc_html_e( 'Issue emergency access URL', 'trustbrain-ip-access-control' ); ?></button>
									</div>
								<?php endif; ?>
							</div>
							<p class="description" style="margin-top: 8px;">
								<span style="color: #666;"><?php esc_html_e( '* Anyone who knows this URL can access the login screen. Login itself still requires the usual ID/password.', 'trustbrain-ip-access-control' ); ?></span>
							</p>
							<p class="description">
								<span style="color: #666;"><?php esc_html_e( '* Accessing via the emergency URL bypasses IP restrictions for 6 hours.', 'trustbrain-ip-access-control' ); ?></span>
							</p>
							<?php wp_nonce_field( 'tbipac_emergency_url', 'tbipac_emergency_url_nonce' ); ?>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- 管理者のアクセス制限 -->
		<?php
		$tbipac_admin_ip_enabled  = (bool) get_option( 'tbipac_admin_ip_enabled', false );
		$tbipac_admin_ip_roles    = get_option( 'tbipac_admin_ip_roles', array( 'administrator' ) );
		$tbipac_admin_ip_roles    = is_array( $tbipac_admin_ip_roles ) ? $tbipac_admin_ip_roles : array();
		$tbipac_admin_ip_country_enabled = (bool) get_option( 'tbipac_admin_ip_country_restriction_enabled', true );
		$tbipac_admin_ip_countries = get_option( 'tbipac_admin_ip_countries', array() );
		$tbipac_admin_ip_countries = is_array( $tbipac_admin_ip_countries ) ? $tbipac_admin_ip_countries : array();
		$tbipac_admin_ip_list_enabled = (bool) get_option( 'tbipac_admin_ip_list_enabled', false );
		$tbipac_admin_ip_list     = get_option( 'tbipac_admin_ip_list', array() );
		$tbipac_admin_ip_list     = is_array( $tbipac_admin_ip_list ) ? $tbipac_admin_ip_list : array();
		// サイト設定・プラグイン・ユーザーを操作できる権限（選んでいないロールにあれば警告する）
		$tbipac_admin_ip_strong_caps = array( 'manage_options', 'install_plugins', 'edit_users' );
		?>
		<div id="section-admin-ip" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( 'Administrator access control', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( 'Apply access restriction to users with the selected roles.', 'trustbrain-ip-access-control' ); ?>
					<?php esc_html_e( 'Targets: login and every request while logged in', 'trustbrain-ip-access-control' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable protection', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="admin_ip_enabled" value="1" <?php checked( $tbipac_admin_ip_enabled ); ?> id="admin_ip_enabled">
								<?php esc_html_e( 'Apply access restriction to the selected roles', 'trustbrain-ip-access-control' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Target roles', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<fieldset id="admin_ip_roles_wrapper">
								<?php foreach ( wp_roles()->roles as $tbipac_role_key => $tbipac_role ) : ?>
									<?php
									$tbipac_role_strong = false;
									foreach ( $tbipac_admin_ip_strong_caps as $tbipac_cap ) {
										if ( ! empty( $tbipac_role['capabilities'][ $tbipac_cap ] ) ) {
											$tbipac_role_strong = true;
											break;
										}
									}
									$tbipac_role_label = translate_user_role( $tbipac_role['name'] );
									?>
									<label style="display: inline-block; margin-right: 16px;">
										<input type="checkbox" name="admin_ip_roles[]" value="<?php echo esc_attr( $tbipac_role_key ); ?>" class="admin-ip-role" data-strong="<?php echo $tbipac_role_strong ? '1' : '0'; ?>" data-label="<?php echo esc_attr( $tbipac_role_label ); ?>" <?php checked( in_array( $tbipac_role_key, $tbipac_admin_ip_roles, true ) ); ?>>
										<?php echo esc_html( $tbipac_role_label ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<?php if ( is_multisite() ) : ?>
								<p class="description" style="margin-top: 8px;">
									<?php esc_html_e( 'Super admins are always included.', 'trustbrain-ip-access-control' ); ?>
								</p>
							<?php endif; ?>
							<div id="admin-ip-role-warning" style="display:none; margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
								<p style="margin: 0;">
									<strong><?php esc_html_e( 'Warning:', 'trustbrain-ip-access-control' ); ?></strong>
									<?php esc_html_e( 'These roles can also change site settings, plugins or users, but are not selected:', 'trustbrain-ip-access-control' ); ?>
									<span id="admin-ip-role-warning-list"></span>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Allowed country codes', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="admin_ip_country_restriction_enabled" value="1" <?php checked( $tbipac_admin_ip_country_enabled ); ?> id="admin_ip_country_restriction_enabled">
								<?php esc_html_e( 'Allow access only from the specified country codes', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="admin_ip_countries_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd;">
								<input type="text" name="admin_ip_countries" id="admin_ip_countries" value="<?php echo esc_attr( implode( ', ', $tbipac_admin_ip_countries ) ); ?>" class="regular-text code" placeholder="JP">
								<div id="admin-ip-country-priority-info" style="display:none; margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
									<p style="margin: 0;">
										<?php esc_html_e( 'When "IP restriction" is configured, it takes precedence over the country code specification', 'trustbrain-ip-access-control' ); ?>
									</p>
								</div>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'IP restriction', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="admin_ip_list_enabled" value="1" <?php checked( $tbipac_admin_ip_list_enabled ); ?> id="admin_ip_list_enabled">
								<?php esc_html_e( 'Allow only the specified IP addresses (CIDR ranges) (recommended)', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="admin_ip_list_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd;">
								<textarea name="admin_ip_list" id="admin_ip_list" rows="3" class="large-text code" placeholder="1.2.3.4&#13;&#10;10.0.0.0/8"><?php echo esc_textarea( implode( "\n", $tbipac_admin_ip_list ) ); ?></textarea>
								<div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
									<button type="button" class="button button-small" id="add-current-ip-admin"><?php esc_html_e( 'Add current IP', 'trustbrain-ip-access-control' ); ?></button>
									<code style="font-size: 12px;"><?php echo esc_html( $tbipac_current_ip ); ?></code>
								</div>
								<p class="description" style="margin-top: 8px;">
									<?php esc_html_e( 'Specify IP / CIDR / ASN (AS12345 format) to allow.', 'trustbrain-ip-access-control' ); ?><br>
									<?php esc_html_e( 'Enter one per line. Anything after # is treated as a comment.', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- 3. 公開ページアクセス制限 -->
		<div id="section-frontend" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( 'Frontend Access Control', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( 'Apply access restriction to frontend requests.', 'trustbrain-ip-access-control' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable protection', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<fieldset>
								<label style="display:block; margin-bottom: 12px;">
									<input type="checkbox" name="frontend_enabled" value="1" <?php checked( $tbipac_frontend_enabled, 1 ); ?> id="frontend_enabled">
									<?php esc_html_e( 'Apply access restriction to the frontend', 'trustbrain-ip-access-control' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Allowed country codes', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php
							$tbipac_frontend_country_restriction_enabled = (bool) get_option( 'tbipac_frontend_country_restriction_enabled', true );
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="frontend_country_restriction_enabled" value="1" <?php checked( $tbipac_frontend_country_restriction_enabled ); ?> id="frontend_country_restriction_enabled">
								<?php esc_html_e( 'Allow access only from the specified country codes', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="frontend_countries_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd; <?php echo $tbipac_frontend_country_restriction_enabled ? '' : 'opacity: 0.5;'; ?>">
								<input type="text" name="frontend_countries" id="frontend_countries" value="<?php echo esc_attr( implode( ', ', $tbipac_frontend_countries ) ); ?>" class="regular-text code" placeholder="JP, US" <?php echo $tbipac_frontend_country_restriction_enabled ? '' : 'disabled'; ?>>
								<p class="description">
									<?php esc_html_e( 'Example: JP, US (allow Japan and US only)', 'trustbrain-ip-access-control' ); ?><br>
									<?php esc_html_e( 'For sites targeting Japan, we recommend allowing access from Japan (JP) and the United States (US).', 'trustbrain-ip-access-control' ); ?><br>
									<span style="color: blue;"><?php esc_html_e( '* If you do not allow the United States (US) and only whitelist search engine IPs, search engines may judge it as cloaking.', 'trustbrain-ip-access-control' ); ?></span>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Denied IPs', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php
							$tbipac_frontend_ip_blacklist_enabled = (bool) get_option( 'tbipac_frontend_ip_blacklist_enabled', false );
							$tbipac_frontend_ip_blacklist = get_option( 'tbipac_frontend_ip_blacklist', array() );
							$tbipac_frontend_ip_blacklist = is_array( $tbipac_frontend_ip_blacklist ) ? $tbipac_frontend_ip_blacklist : array();
							?>
							<label style="display: block; margin-bottom: 12px;">
								<input type="checkbox" name="frontend_ip_blacklist_enabled" value="1" <?php checked( $tbipac_frontend_ip_blacklist_enabled ); ?> id="frontend_ip_blacklist_enabled">
								<?php esc_html_e( 'Deny the specified IP addresses (CIDR ranges)', 'trustbrain-ip-access-control' ); ?>
							</label>
							<div id="frontend_ip_blacklist_wrapper" style="margin-left: 24px; padding-left: 12px; border-left: 3px solid #ddd; <?php echo $tbipac_frontend_ip_blacklist_enabled ? '' : 'opacity: 0.5;'; ?>">
								<textarea name="frontend_ip_blacklist" id="frontend_ip_blacklist" rows="3" class="large-text code" placeholder="1.2.3.4&#13;&#10;10.0.0.0/8" <?php echo $tbipac_frontend_ip_blacklist_enabled ? '' : 'disabled'; ?>><?php echo esc_textarea( implode( "\n", $tbipac_frontend_ip_blacklist ) ); ?></textarea>
								<p class="description">
									<?php esc_html_e( 'Specify IP / CIDR / ASN (AS12345 format) to deny access to the frontend.', 'trustbrain-ip-access-control' ); ?><br>
									<?php esc_html_e( 'Enter one per line. Anything after # is treated as a comment.', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
					<tr id="frontend_protect_targets_row">
						<th scope="row"><?php esc_html_e( 'Restriction target', 'trustbrain-ip-access-control' ); ?></th>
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
										<strong><?php esc_html_e( 'Specify restriction targets per page', 'trustbrain-ip-access-control' ); ?></strong>
									</label>
									<div id="frontend-protection-individual-warning" style="<?php echo $tbipac_show_frontend_individual_warning ? '' : 'display:none;'; ?> margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
										<p style="margin: 0;">
											<strong><?php esc_html_e( 'Warning:', 'trustbrain-ip-access-control' ); ?></strong>
											<?php esc_html_e( 'Unless either "Allowed country codes" or "Denied IPs" is enabled, this protection target will not be effective.', 'trustbrain-ip-access-control' ); ?>
										</p>
									</div>
								</div>

								<div id="frontend_protect_individual_wrapper" style="<?php echo $tbipac_is_individual_selected ? '' : 'display: none;'; ?>">
									<div id="frontend_protect_individual">
									<!-- 固定ページ -->
									<div style="margin-bottom: 16px;">
										<strong style="display: block; margin-bottom: 8px;"><?php esc_html_e( 'Pages', 'trustbrain-ip-access-control' ); ?></strong>
										<?php if ( ! empty( $pages ) ) : ?>
											<?php foreach ( $pages as $page ) : ?>
												<label style="display: block; margin-bottom: 4px;">
													<input type="checkbox" name="frontend_protect_targets[]" value="page:<?php echo esc_attr( $page->ID ); ?>" <?php checked( in_array( 'page:' . $page->ID, $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-individual">
													<?php echo esc_html( $page->post_title ); ?>
												</label>
											<?php endforeach; ?>
										<?php else : ?>
											<p class="description"><?php esc_html_e( 'No pages found.', 'trustbrain-ip-access-control' ); ?></p>
										<?php endif; ?>
									</div>

									<!-- 投稿タイプ -->
									<div style="margin-bottom: 16px;">
										<strong style="display: block; margin-bottom: 8px;"><?php esc_html_e( 'Post types', 'trustbrain-ip-access-control' ); ?></strong>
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
										<strong style="display: block; margin-bottom: 8px;"><?php esc_html_e( 'Taxonomy', 'trustbrain-ip-access-control' ); ?></strong>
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
									<?php esc_html_e( 'Apply access restriction to the selected page targets.', 'trustbrain-ip-access-control' ); ?>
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
									<?php esc_html_e( 'Comment posting', 'trustbrain-ip-access-control' ); ?>
								</label>
								<label style="display: block; margin-bottom: 4px;">
									<input type="checkbox" name="frontend_protect_targets[]" value="trackback" <?php checked( in_array( 'trackback', $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-operation">
									<?php esc_html_e( 'Trackback', 'trustbrain-ip-access-control' ); ?>
								</label>
								<label style="display: block; margin-bottom: 4px;">
									<input type="checkbox" name="frontend_protect_targets[]" value="oembed" <?php checked( in_array( 'oembed', $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-operation">
									<?php esc_html_e( 'oEmbed (embed information)', 'trustbrain-ip-access-control' ); ?>
								</label>
								<label style="display: block; margin-bottom: 4px;">
									<input type="checkbox" name="frontend_protect_targets[]" value="rest_api" <?php checked( in_array( 'rest_api', $tbipac_frontend_protect_targets, true ) ); ?> class="frontend-protect-operation">
									<?php esc_html_e( 'REST API (plugin form submission, AJAX processing, etc.)', 'trustbrain-ip-access-control' ); ?>
								</label>
								<div id="frontend-protection-operations-warning" style="<?php echo $tbipac_show_frontend_operations_warning ? '' : 'display:none;'; ?> margin-top: 8px; padding: 8px 12px; background: #fcf9e8; border-left: 4px solid #dba617;">
									<p style="margin: 0;">
										<strong><?php esc_html_e( 'Warning:', 'trustbrain-ip-access-control' ); ?></strong>
										<?php esc_html_e( 'Unless either "Allowed country codes" or "Denied IPs" is enabled, this protection target will not be effective.', 'trustbrain-ip-access-control' ); ?>
									</p>
								</div>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Post operation logging', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<?php $tbipac_frontend_post_logging_enabled = (bool) get_option( 'tbipac_frontend_post_logging_enabled', false ); ?>
							<label>
								<input type="checkbox" name="frontend_post_logging_enabled" value="1" <?php checked( $tbipac_frontend_post_logging_enabled ); ?>>
								<?php esc_html_e( 'Record post operation logs', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description" style="margin-top: 8px;">
								<?php esc_html_e( 'Record request information (date/time, IP, target URL) for form submissions, comment posts, trackbacks, etc.', 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( 'Useful for attack trend analysis and blacklist registration decisions.', 'trustbrain-ip-access-control' ); ?>
							</p>
							<?php $tbipac_post_logging_exclude_admin = (bool) get_option( 'tbipac_frontend_post_logging_exclude_admin', 1 ); ?>
							<div style="margin-top: 8px; margin-left: 24px;">
								<label>
									<input type="checkbox" name="frontend_post_logging_exclude_admin" value="1" <?php checked( $tbipac_post_logging_exclude_admin ); ?>>
									<?php esc_html_e( 'Exclude users logged in as administrators from logging', 'trustbrain-ip-access-control' ); ?>
								</label>
								<p class="description" style="margin-top: 4px;">
									<?php esc_html_e( 'Prevents normal administrator operations such as editor auto-save and block editing from being logged.', 'trustbrain-ip-access-control' ); ?>
								</p>
							</div>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- ユーザー情報の保護 -->
		<div id="section-user-info" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( 'User information protection', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<p class="description">
					<?php esc_html_e( 'Hide user names and user IDs from visitors who are not logged in.', 'trustbrain-ip-access-control' ); ?>
					<?php esc_html_e( 'Targets: REST API user info, ?author=, oEmbed, sitemap, comments, login errors', 'trustbrain-ip-access-control' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable protection', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="hide_user_info" value="1" <?php checked( $tbipac_hide_user_info ); ?> id="hide_user_info">
								<?php esc_html_e( 'Protect user information', 'trustbrain-ip-access-control' ); ?>
							</label>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- 4. その他設定 -->
		<div id="section-other" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
			<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
				<?php esc_html_e( 'Other settings', 'trustbrain-ip-access-control' ); ?>
			</h2>
			<div style="padding: 0 20px 20px;">
				<table class="form-table">
					<tr>
						<th scope="row"><label for="ip_detection_method"><?php esc_html_e( 'Client IP address detection method', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<select name="ip_detection_method" id="ip_detection_method">
								<option value="remote_addr" <?php selected( $tbipac_ip_detection_method, 'remote_addr' ); ?>>REMOTE_ADDR (<?php esc_html_e( 'Standard environment', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="cf_connecting_ip" <?php selected( $tbipac_ip_detection_method, 'cf_connecting_ip' ); ?>>CF-Connecting-IP (<?php esc_html_e( 'Via Cloudflare', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="x_forwarded_for" <?php selected( $tbipac_ip_detection_method, 'x_forwarded_for' ); ?>>X-Forwarded-For (<?php esc_html_e( 'Via proxy / load balancer', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="x_real_ip" <?php selected( $tbipac_ip_detection_method, 'x_real_ip' ); ?>>X-Real-IP (<?php esc_html_e( 'Nginx, etc.', 'trustbrain-ip-access-control' ); ?>)</option>
							</select>
							<p class="description">
								<?php esc_html_e( 'In a standard server environment, leaving "REMOTE_ADDR" is fine.', 'trustbrain-ip-access-control' ); ?><br>
								<?php esc_html_e( 'If traffic is routed through Cloudflare, a load balancer, or a reverse proxy, change to an option that retrieves the actual client IP.', 'trustbrain-ip-access-control' ); ?>
							</p>
							<p id="ip-detection-preview" class="description" style="margin-top: 8px; padding: 8px 12px; background: #f0f0f1; border-radius: 4px;">
								<strong><?php esc_html_e( 'Currently detected IP:', 'trustbrain-ip-access-control' ); ?></strong>
								<code id="ip-detection-preview-ip" style="background: #fff; padding: 2px 6px; margin-left: 4px;"><?php echo esc_html( $tbipac_current_ip ); ?></code>
								<span id="ip-detection-preview-country" style="margin-left: 8px;"><?php echo ! empty( $tbipac_current_country_code ) ? '(' . esc_html( $tbipac_current_country_code ) . ')' : ''; ?></span>
								<span id="ip-detection-preview-loading" style="display: none; margin-left: 8px; color: #666;"><?php esc_html_e( 'Loading...', 'trustbrain-ip-access-control' ); ?></span>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="block_response_code"><?php esc_html_e( 'HTTP status code when blocking access', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<select name="block_response_code" id="block_response_code">
								<option value="403" <?php selected( $tbipac_block_response_code, '403' ); ?>>403 Forbidden (<?php esc_html_e( 'Recommended: explicitly indicate access denial', 'trustbrain-ip-access-control' ); ?>)</option>
								<option value="404" <?php selected( $tbipac_block_response_code, '404' ); ?>>404 Not Found (<?php esc_html_e( 'Hide the existence of the target', 'trustbrain-ip-access-control' ); ?>)</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="block_message"><?php esc_html_e( 'Message to display when blocking', 'trustbrain-ip-access-control' ); ?></label></th>
						<td>
							<input type="text" name="block_message" id="block_message" value="<?php echo esc_attr( $tbipac_block_message ); ?>" class="large-text" maxlength="1000">
							<p class="description"><?php esc_html_e( 'This message is displayed to the user when access is blocked.', 'trustbrain-ip-access-control' ); ?></p>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<p class="submit">
			<input type="submit" name="tbipac_ip_block_save" id="submit" class="button button-primary button-hero" value="<?php esc_attr_e( 'Save changes', 'trustbrain-ip-access-control' ); ?>">
		</p>
	</form>

		</div><!-- /メインコンテンツ -->

		<!-- サイドバー（右） -->
		<div style="width: 280px; flex-shrink: 0; position: sticky; top: 130px;">

			<!-- 主要な国コード例 -->
			<div class="card" style="padding: 0; margin: 0;">
				<h3 id="country-code-toggle" style="padding: 12px 15px; margin: 0; background: #f9f9f9; font-size: 13px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
					<span><?php esc_html_e( 'Country code examples', 'trustbrain-ip-access-control' ); ?></span>
					<span class="dashicons dashicons-arrow-down-alt2" style="font-size: 16px; width: 16px; height: 16px;"></span>
				</h3>
				<div id="country-code-content" style="padding: 10px 15px; font-size: 12px; display: none; border-top: 1px solid #ddd;">
					<table style="width: 100%; border-collapse: collapse;">
						<tr><td><code>JP</code> <?php esc_html_e( 'Japan', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>US</code> <?php esc_html_e( 'United States', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>GB</code> <?php esc_html_e( 'United Kingdom', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>CA</code> <?php esc_html_e( 'Canada', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>AU</code> <?php esc_html_e( 'Australia', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>CN</code> <?php esc_html_e( 'China', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>KR</code> <?php esc_html_e( 'South Korea', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>FR</code> <?php esc_html_e( 'France', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>DE</code> <?php esc_html_e( 'Germany', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>RU</code> <?php esc_html_e( 'Russia', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>BR</code> <?php esc_html_e( 'Brazil', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>IN</code> <?php esc_html_e( 'India', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>SG</code> <?php esc_html_e( 'Singapore', 'trustbrain-ip-access-control' ); ?></td></tr>
						<tr><td><code>KP</code> <?php esc_html_e( 'North Korea', 'trustbrain-ip-access-control' ); ?></td></tr>
					</table>
				</div>
			</div>

			<!-- 設定のエクスポート/インポート -->
			<div class="card" style="padding: 0; margin-top: 15px;">
				<h3 style="padding: 12px 15px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9; font-size: 13px;">
					<?php esc_html_e( 'Export / Import', 'trustbrain-ip-access-control' ); ?>
				</h3>
				<div style="padding: 15px;">
					<!-- エクスポート -->
					<form method="post" action="" style="margin-bottom: 15px;" id="trustbrain-ip-access-control-export-form">
						<?php wp_nonce_field( 'tbipac_ip_block_export', 'tbipac_ip_block_export_nonce' ); ?>
						<input type="submit" name="tbipac_ip_block_export" class="button button-secondary" style="width: 100%;" value="<?php esc_attr_e( 'Export settings', 'trustbrain-ip-access-control' ); ?>">
					</form>

					<!-- インポート -->
					<form id="trustbrain-ip-access-control-import-form" method="post" enctype="multipart/form-data">
						<?php wp_nonce_field( 'tbipac_ip_block_import', 'tbipac_ip_block_import_nonce' ); ?>
						<input type="file" name="import_file" id="import_file" accept=".json" style="width: 100%; margin-bottom: 8px; font-size: 11px;">
						<button type="submit" id="trustbrain-ip-access-control-import-button" class="button button-secondary" style="width: 100%;"><?php esc_html_e( 'Import settings', 'trustbrain-ip-access-control' ); ?></button>
						<p class="description" style="font-size: 11px; margin-top: 5px;">
							<?php esc_html_e( '* Current settings will be overwritten', 'trustbrain-ip-access-control' ); ?>
						</p>
					</form>
					<!-- インポートメッセージエリア -->
					<div id="trustbrain-ip-access-control-import-message" style="margin-top: 15px; margin-bottom: 0; display: none;"></div>
				</div>
			</div>

			<!-- 初期設定 -->
			<div class="card" style="padding: 0; margin-top: 15px;">
				<h3 style="padding: 12px 15px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9; font-size: 13px;">
					<?php esc_html_e( 'Initial settings', 'trustbrain-ip-access-control' ); ?>
				</h3>
				<div style="padding: 15px;">
					<?php wp_nonce_field( 'tbipac_ip_block_reset', 'tbipac_ip_block_reset_nonce' ); ?>
					<button type="button" class="button button-secondary" style="width: 100%; color: #d63638; border-color: #d63638;" id="trustbrain-ip-access-control-reset-button"><?php esc_html_e( 'Apply initial settings', 'trustbrain-ip-access-control' ); ?></button>
					<p class="description" style="font-size: 11px; margin-top: 5px;">
						<?php esc_html_e( '* Initial settings will be applied to all settings', 'trustbrain-ip-access-control' ); ?>
					</p>
				</div>
			</div>

		</div><!-- /サイドバー -->
	</div><!-- /2カラムレイアウト -->
</div>


