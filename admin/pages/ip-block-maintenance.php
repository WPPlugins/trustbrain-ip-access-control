<?php
/**
 * IP Access Control IPブロック メンテナンスページ
 *
 * IPブロック機能のメンテナンス設定（GeoLite2管理 + ログクリーンアップ + スケジュール）
 *
 * @package TBIPAC
 * @since 1.0.0
 */

// 直接アクセスを防止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

// マルチサイト判定
$tbipac_is_multisite = is_multisite();

// 権限チェック（マルチサイトの場合はネットワーク管理者権限が必要）
$tbipac_required_capability = $tbipac_is_multisite ? 'manage_network_options' : 'manage_options';
if ( ! current_user_can( $tbipac_required_capability ) ) {
	tbipac_permission_denied();
}

// PHP処理はAJAXハンドラ（menu.php）に移動済み

// 保存済みライセンスキー取得
$tbipac_saved_license_key = $tbipac_is_multisite ? get_site_option( 'tbipac_maxmind_license_key', '' ) : get_option( 'tbipac_maxmind_license_key', '' );

// IPブロックログクリーンアップ設定取得
$tbipac_ip_log_retention_days = $tbipac_is_multisite ? get_site_option( 'tbipac_log_retention_days', 90 ) : get_option( 'tbipac_log_retention_days', 90 );

// スケジュール設定取得
$tbipac_ip_schedule_opt = tbipac_get_schedule_opt( 'ip_log_cleanup_' );
$tbipac_geolite2_schedule_opt = tbipac_get_geolite2_schedule_opt();

$tbipac_schedule_options = tbipac_schedule_options();
$tbipac_weekday_options = tbipac_weekday_options();

$tbipac_ip_next_event = wp_next_scheduled( 'tbipac_ip_log_cleanup' );
$tbipac_geolite2_next_event1 = wp_next_scheduled( 'tbipac_geolite2_update' );
$tbipac_geolite2_next_event2 = wp_next_scheduled( 'tbipac_geolite2_update_2' );

// スケジュール登録済みフラグ
$tbipac_geolite2_schedule_registered = ( $tbipac_geolite2_next_event1 || $tbipac_geolite2_next_event2 );
$tbipac_ip_log_cleanup_schedule_registered = (bool) $tbipac_ip_next_event;

// キャッシュクリーンアップ設定取得
$tbipac_cache_cleanup_opt = tbipac_get_cache_cleanup_opt();
$tbipac_cache_expiration_options = tbipac_cache_expiration_options();
$tbipac_cache_cleanup_interval_options = tbipac_cache_cleanup_interval_options();
$tbipac_cache_next_event = wp_next_scheduled( 'tbipac_cache_cleanup' );
$tbipac_cache_cleanup_schedule_registered = (bool) $tbipac_cache_next_event;

// アンインストール設定取得（デフォルト: GeoLite2のみ削除、他は残す）
$tbipac_delete_geolite2_on_uninstall = $tbipac_is_multisite ? get_site_option( 'tbipac_delete_geolite2_on_uninstall', 1 ) : get_option( 'tbipac_delete_geolite2_on_uninstall', 1 );
$tbipac_delete_options_on_uninstall  = $tbipac_is_multisite ? get_site_option( 'tbipac_delete_options_on_uninstall', 0 ) : get_option( 'tbipac_delete_options_on_uninstall', 0 );
$tbipac_delete_tables_on_uninstall   = $tbipac_is_multisite ? get_site_option( 'tbipac_delete_tables_on_uninstall', 0 ) : get_option( 'tbipac_delete_tables_on_uninstall', 0 );

// 未登録スケジュール一覧（JavaScript用）
$tbipac_unregistered_schedules_js = array();
if ( ! $tbipac_geolite2_schedule_registered ) {
	$tbipac_unregistered_schedules_js[] = __( 'GeoLite2 auto-update', 'trustbrain-ip-access-control' );
}
if ( ! $tbipac_ip_log_cleanup_schedule_registered ) {
	$tbipac_unregistered_schedules_js[] = __( 'Log cleanup', 'trustbrain-ip-access-control' );
}
if ( ! $tbipac_cache_cleanup_schedule_registered ) {
	$tbipac_unregistered_schedules_js[] = __( 'Cache cleanup', 'trustbrain-ip-access-control' );
}
?>

<div class="wrap trustbrain-ip-access-control-page">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<!-- 固定ナビゲーション -->
	<div id="tb-section-nav" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 10px 15px; margin: 15px 0; position: sticky; top: 32px; z-index: 100;">
		<div id="tb-ipac-message-area"></div>
		<div style="display: flex; justify-content: flex-start; align-items: center; gap: 5px;">
			<a href="#section-license" class="button button-small"><?php esc_html_e( 'GeoLite2 license', 'trustbrain-ip-access-control' ); ?></a>
			<a href="#section-geolite2-update" class="button button-small"><?php esc_html_e( 'GeoLite2 auto-update', 'trustbrain-ip-access-control' ); ?></a>
			<a href="#section-log-cleanup" class="button button-small"><?php esc_html_e( 'Log cleanup', 'trustbrain-ip-access-control' ); ?></a>
			<a href="#section-cache-cleanup" class="button button-small"><?php esc_html_e( 'Cache cleanup', 'trustbrain-ip-access-control' ); ?></a>
			<a href="#section-uninstall" class="button button-small"><?php esc_html_e( 'Uninstall', 'trustbrain-ip-access-control' ); ?></a>
		</div>
	</div>

	<!-- 1. GeoLite2 ライセンス -->
	<div id="section-license" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
		<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
			<?php esc_html_e( 'GeoLite2 license', 'trustbrain-ip-access-control' ); ?>
		</h2>
		<div style="padding: 0 20px 20px;">
			<p class="description"><?php esc_html_e( 'A MaxMind license key is required to auto-update the GeoLite2 database.', 'trustbrain-ip-access-control' ); ?></p>

			<div style="display: flex; gap: 20px; flex-wrap: wrap;">
				<!-- ライセンスキー設定フォーム -->
				<div style="flex: 1; min-width: 400px;">
					<h3><?php esc_html_e( 'License key', 'trustbrain-ip-access-control' ); ?></h3>
					<form class="tb-ipac-maint-form">
						<?php wp_nonce_field( 'tbipac_maintenance' ); ?>

						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">
									<label for="maxmind_license_key"><?php esc_html_e( 'Key', 'trustbrain-ip-access-control' ); ?></label>
								</th>
								<td>
									<input type="text" name="maxmind_license_key" id="maxmind_license_key" value="<?php echo esc_attr( $tbipac_saved_license_key ); ?>" class="regular-text">
									<p class="description">
										<?php
										printf(
											/* translators: 1: opening link tag, 2: closing link tag */
											esc_html__( 'Create an account at %1$sMaxMind official site%2$s and obtain a license key.', 'trustbrain-ip-access-control' ),
											'<a href="https://www.maxmind.com/en/geolite2/signup" target="_blank">',
											'</a>'
										);
										?>
									</p>
								</td>
							</tr>
							<?php if ( ! $tbipac_geolite2_schedule_registered || ! $tbipac_ip_log_cleanup_schedule_registered || ! $tbipac_cache_cleanup_schedule_registered ) : ?>
							<tr id="tb-ipac-schedule-init-row">
								<th scope="row"><?php esc_html_e( 'Initial schedule registration', 'trustbrain-ip-access-control' ); ?></th>
								<td>
									<?php if ( ! $tbipac_geolite2_schedule_registered ) : ?>
									<label style="display: block; margin-bottom: 8px;">
										<input type="checkbox" name="enable_geolite2_schedule" value="1" id="enable_geolite2_schedule" checked>
										<?php esc_html_e( 'Enable GeoLite2 auto-update (Wed and Sat at 3:00)', 'trustbrain-ip-access-control' ); ?>
									</label>
									<?php endif; ?>
									<?php if ( ! $tbipac_ip_log_cleanup_schedule_registered ) : ?>
									<label style="display: block; margin-bottom: 8px;">
										<input type="checkbox" name="enable_ip_log_cleanup_schedule" value="1" id="enable_ip_log_cleanup_schedule" checked>
										<?php esc_html_e( 'Enable log cleanup (daily at 0:00)', 'trustbrain-ip-access-control' ); ?>
									</label>
									<?php endif; ?>
									<?php if ( ! $tbipac_cache_cleanup_schedule_registered ) : ?>
									<label style="display: block;">
										<input type="checkbox" name="enable_cache_cleanup_schedule" value="1" id="enable_cache_cleanup_schedule" checked>
										<?php esc_html_e( 'Enable cache cleanup (hourly)', 'trustbrain-ip-access-control' ); ?>
									</label>
									<?php endif; ?>
								</td>
							</tr>
							<?php endif; ?>
						</table>

						<input type="hidden" name="action_type" value="save_license_key">
						<?php submit_button( __( 'Save license key', 'trustbrain-ip-access-control' ), 'primary', 'tbipac_save_license_key' ); ?>
					</form>
				</div>

				<!-- データベース情報 -->
				<div id="tb-ipac-db-info" style="flex: 1; min-width: 300px; background: #f5f5f5; padding: 20px; border-radius: 4px;">
					<h3 style="margin-top: 0;"><?php esc_html_e( 'Database information', 'trustbrain-ip-access-control' ); ?></h3>
					<?php
					$tbipac_db_files = array(
						'GeoLite2-Country.mmdb' => TBIPAC_GEOIP_COUNTRY_DB_PATH,
						'GeoLite2-City.mmdb'    => TBIPAC_GEOIP_CITY_DB_PATH,
						'GeoLite2-ASN.mmdb'     => TBIPAC_GEOIP_ASN_DB_PATH,
					);

					foreach ( $tbipac_db_files as $tbipac_db_name => $tbipac_db_path ) {
						if ( file_exists( $tbipac_db_path ) ) {
							$tbipac_last_modified = tbipac_format_datetime( filemtime( $tbipac_db_path ), true );
							echo '<p><code>' . esc_html( $tbipac_db_name ) . '</code><br><span style="color: #666; font-size: 12px;">' . esc_html__( 'Last updated:', 'trustbrain-ip-access-control' ) . ' ' . esc_html( $tbipac_last_modified ) . '</span></p>';
						} else {
							echo '<p><code>' . esc_html( $tbipac_db_name ) . '</code><br><span style="color: #dc3232;">' . esc_html__( 'Not installed', 'trustbrain-ip-access-control' ) . '</span></p>';
						}
					}
					?>
				</div>
			</div>
		</div>
	</div>

	<!-- 2. GeoLite2 自動更新 -->
	<div id="section-geolite2-update" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
		<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
			<?php esc_html_e( 'GeoLite2 auto-update', 'trustbrain-ip-access-control' ); ?>
		</h2>
		<div style="padding: 0 20px 20px;">
			<p class="description"><?php esc_html_e( 'MaxMind updates the database on Tuesdays and Fridays. We recommend auto-fetching on the following Wednesday and Saturday.', 'trustbrain-ip-access-control' ); ?></p>

			<div style="display: flex; gap: 20px; flex-wrap: wrap;">
				<!-- スケジュール設定フォーム -->
				<div style="flex: 1; min-width: 400px;">
					<h3><?php esc_html_e( 'Schedule settings (twice per week)', 'trustbrain-ip-access-control' ); ?></h3>
					<form class="tb-ipac-maint-form" id="geolite2_update_schedule_form">
						<?php wp_nonce_field( 'tbipac_maintenance' ); ?>

						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"></th>
								<td style="white-space: nowrap;">
									<span style="display: inline-block; width: 90px; font-weight: 600;"><?php esc_html_e( '1st run', 'trustbrain-ip-access-control' ); ?></span>
									<span style="display: inline-block; width: 90px; font-weight: 600;"><?php esc_html_e( '2nd run', 'trustbrain-ip-access-control' ); ?></span>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Run day of week', 'trustbrain-ip-access-control' ); ?></th>
								<td style="white-space: nowrap;">
									<select name="geolite2_weekday1" id="geolite2_weekday1" style="width: 85px; margin-right: 5px;">
										<?php tbipac_weekday_option_html( $tbipac_geolite2_schedule_opt['weekday1'] ); ?>
									</select>
									<select name="geolite2_weekday2" id="geolite2_weekday2" style="width: 85px;">
										<?php tbipac_weekday_option_html( $tbipac_geolite2_schedule_opt['weekday2'] ); ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Run hour', 'trustbrain-ip-access-control' ); ?></th>
								<td style="white-space: nowrap;">
									<select name="geolite2_hour1" id="geolite2_hour1" style="width: 85px; margin-right: 5px;">
										<?php tbipac_hour_option_html( $tbipac_geolite2_schedule_opt['hour1'] ); ?>
									</select>
									<select name="geolite2_hour2" id="geolite2_hour2" style="width: 85px;">
										<?php tbipac_hour_option_html( $tbipac_geolite2_schedule_opt['hour2'] ); ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Run minute', 'trustbrain-ip-access-control' ); ?></th>
								<td style="white-space: nowrap;">
									<select name="geolite2_minute1" id="geolite2_minute1" style="width: 85px; margin-right: 5px;">
										<?php tbipac_minute_option_html( $tbipac_geolite2_schedule_opt['minute1'] ); ?>
									</select>
									<select name="geolite2_minute2" id="geolite2_minute2" style="width: 85px;">
										<?php tbipac_minute_option_html( $tbipac_geolite2_schedule_opt['minute2'] ); ?>
									</select>
								</td>
							</tr>
						</table>

						<input type="hidden" name="action_type" value="geolite2_schedule">
						<?php submit_button( __( 'Register schedule', 'trustbrain-ip-access-control' ), 'primary', 'geolite2_schedule_submit', false ); ?>
					</form>
				</div>

				<!-- 現在の設定 -->
				<div style="flex: 1; min-width: 300px; background: #f5f5f5; padding: 20px; border-radius: 4px;">
					<h3 style="margin-top: 0;"><?php esc_html_e( 'Current settings', 'trustbrain-ip-access-control' ); ?></h3>
					<p>
						<strong><?php esc_html_e( '1st run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-geolite2-schedule1"><?php echo esc_html( sprintf( '%s %s', $tbipac_weekday_options[ $tbipac_geolite2_schedule_opt['weekday1'] ], tbipac_format_time_setting( $tbipac_geolite2_schedule_opt['hour1'], $tbipac_geolite2_schedule_opt['minute1'] ) ) ); ?></span>
					</p>
					<p>
						<strong><?php esc_html_e( '2nd run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-geolite2-schedule2"><?php echo esc_html( sprintf( '%s %s', $tbipac_weekday_options[ $tbipac_geolite2_schedule_opt['weekday2'] ], tbipac_format_time_setting( $tbipac_geolite2_schedule_opt['hour2'], $tbipac_geolite2_schedule_opt['minute2'] ) ) ); ?></span>
					</p>
					<p style="color: #666; font-size: 12px;">
						<?php echo esc_html( sprintf( '(%s)', wp_timezone_string() ) ); ?>
					</p>
					<p>
						<strong><?php esc_html_e( 'Next scheduled run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-geolite2-next"><?php
						$tbipac_next_events = array_filter( array( $tbipac_geolite2_next_event1, $tbipac_geolite2_next_event2 ) );
						if ( ! empty( $tbipac_next_events ) ) {
							echo esc_html( tbipac_format_datetime( min( $tbipac_next_events ) ) );
						} else {
							esc_html_e( 'Not configured', 'trustbrain-ip-access-control' );
						}
						?></span>
					</p>
					<hr>
					<p>
						<strong><?php esc_html_e( 'Last run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-geolite2-lastrun"><?php
						echo $tbipac_geolite2_schedule_opt['last_run'] ? esc_html( tbipac_format_datetime( $tbipac_geolite2_schedule_opt['last_run'], true ) ) : esc_html__( 'Not yet run', 'trustbrain-ip-access-control' );
						?></span>
					</p>
					<form class="tb-ipac-maint-form" id="tb-ipac-update-databases-form"<?php if ( empty( $tbipac_saved_license_key ) ) echo ' style="display:none;"'; ?>>
						<?php wp_nonce_field( 'tbipac_maintenance' ); ?>
						<input type="hidden" name="action_type" value="update_databases">
						<?php submit_button( __( 'Update database now', 'trustbrain-ip-access-control' ), 'secondary', 'tbipac_update_databases', false ); ?>
					</form>
				</div>
			</div>
		</div>
	</div>

	<!-- 3. ログクリーンアップ -->
	<div id="section-log-cleanup" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
		<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
			<?php esc_html_e( 'Log cleanup', 'trustbrain-ip-access-control' ); ?>
		</h2>
		<div style="padding: 0 20px 20px;">
			<p class="description"><?php esc_html_e( 'Automatically delete IP block logs older than the specified number of days.', 'trustbrain-ip-access-control' ); ?></p>

			<div style="display: flex; gap: 20px; flex-wrap: wrap;">
				<!-- 保持期間 + スケジュール設定フォーム（統合） -->
				<div style="flex: 1; min-width: 400px;">
					<h3><?php esc_html_e( 'Schedule settings', 'trustbrain-ip-access-control' ); ?></h3>
					<form class="tb-ipac-maint-form" id="ip_log_cleanup_schedule_form">
						<?php wp_nonce_field( 'tbipac_maintenance' ); ?>

						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Log retention period', 'trustbrain-ip-access-control' ); ?></th>
								<td>
									<input type="number" name="ip_log_retention_days" value="<?php echo esc_attr( $tbipac_ip_log_retention_days ); ?>" min="1" max="365" class="small-text">
									<?php esc_html_e( 'days', 'trustbrain-ip-access-control' ); ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="ip_log_cleanup_schedule"><?php esc_html_e( 'Execution frequency', 'trustbrain-ip-access-control' ); ?></label></th>
								<td>
									<select name="ip_log_cleanup_schedule" id="ip_log_cleanup_schedule">
										<?php tbipac_schedule_option_html( $tbipac_ip_schedule_opt['schedule'] ); ?>
									</select>
								</td>
							</tr>
							<tr id="ip_log_cleanup_day_row">
								<th scope="row"><label for="ip_log_cleanup_day"><?php esc_html_e( 'Run day', 'trustbrain-ip-access-control' ); ?></label></th>
								<td>
									<select name="ip_log_cleanup_day" id="ip_log_cleanup_day">
										<?php tbipac_day_option_html( $tbipac_ip_schedule_opt['day'] ); ?>
									</select>
								</td>
							</tr>
							<tr id="ip_log_cleanup_weekday_row">
								<th scope="row"><label for="ip_log_cleanup_weekday"><?php esc_html_e( 'Run day of week', 'trustbrain-ip-access-control' ); ?></label></th>
								<td>
									<select name="ip_log_cleanup_weekday" id="ip_log_cleanup_weekday">
										<?php tbipac_weekday_option_html( $tbipac_ip_schedule_opt['weekday'] ); ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="ip_log_cleanup_hour"><?php esc_html_e( 'Run hour', 'trustbrain-ip-access-control' ); ?></label></th>
								<td>
									<select name="ip_log_cleanup_hour" id="ip_log_cleanup_hour">
										<?php tbipac_hour_option_html( $tbipac_ip_schedule_opt['hour'] ); ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="ip_log_cleanup_minute"><?php esc_html_e( 'Run minute', 'trustbrain-ip-access-control' ); ?></label></th>
								<td>
									<select name="ip_log_cleanup_minute" id="ip_log_cleanup_minute">
										<?php tbipac_minute_option_html( $tbipac_ip_schedule_opt['minute'] ); ?>
									</select>
								</td>
							</tr>
						</table>

						<input type="hidden" name="action_type" value="ip_log_cleanup_schedule">
						<?php submit_button( __( 'Save settings', 'trustbrain-ip-access-control' ), 'primary', 'ip_log_cleanup_schedule_submit', false ); ?>
					</form>
				</div>

				<!-- 現在の設定 -->
				<div style="flex: 1; min-width: 300px; background: #f5f5f5; padding: 20px; border-radius: 4px;">
					<h3 style="margin-top: 0;"><?php esc_html_e( 'Current settings', 'trustbrain-ip-access-control' ); ?></h3>
					<div id="tb-ipac-log-cleanup-info">
					<p>
						<strong><?php esc_html_e( 'Retention period:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-log-retention"><?php echo esc_html( $tbipac_ip_log_retention_days ); ?></span>日
					</p>
					<p>
						<strong><?php esc_html_e( 'Execution frequency:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-log-schedule"><?php echo esc_html( $tbipac_schedule_options[ $tbipac_ip_schedule_opt['schedule'] ] ); ?></span>
					</p>
					<?php if ( $tbipac_ip_schedule_opt['schedule'] === 'weekly' || $tbipac_ip_schedule_opt['schedule'] === 'biweekly' ) : ?>
						<p>
							<strong><?php esc_html_e( 'Run day of week:', 'trustbrain-ip-access-control' ); ?></strong>
							<span id="tb-ipac-log-weekday"><?php echo esc_html( $tbipac_weekday_options[ $tbipac_ip_schedule_opt['weekday'] ] ); ?></span>
						</p>
					<?php elseif ( $tbipac_ip_schedule_opt['schedule'] === 'monthly' ) : ?>
						<p>
							<strong><?php esc_html_e( 'Run day:', 'trustbrain-ip-access-control' ); ?></strong>
							<span id="tb-ipac-log-day"><?php echo esc_html( $tbipac_ip_schedule_opt['day'] ); ?></span>日
						</p>
					<?php endif; ?>
					<p>
						<strong><?php esc_html_e( 'Run time:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-log-time"><?php echo esc_html( sprintf( '%s (%s)', tbipac_format_time_setting( $tbipac_ip_schedule_opt['hour'], $tbipac_ip_schedule_opt['minute'] ), wp_timezone_string() ) ); ?></span>
					</p>
					<p>
						<strong><?php esc_html_e( 'Next scheduled run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-log-next"><?php echo $tbipac_ip_next_event ? esc_html( tbipac_format_datetime( $tbipac_ip_next_event ) ) : esc_html__( 'Not configured', 'trustbrain-ip-access-control' ); ?></span>
					</p>
					</div>
					<hr>
					<p>
						<strong><?php esc_html_e( 'Last run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-log-lastrun"><?php
						echo $tbipac_ip_schedule_opt['last_run'] ? esc_html( tbipac_format_datetime( $tbipac_ip_schedule_opt['last_run'], true ) ) : esc_html__( 'Not yet run', 'trustbrain-ip-access-control' );
						?></span>
					</p>
					<form class="tb-ipac-maint-form">
						<?php wp_nonce_field( 'tbipac_maintenance' ); ?>
						<input type="hidden" name="action_type" value="manual_ip_log_cleanup">
						<?php submit_button( __( 'Run cleanup now', 'trustbrain-ip-access-control' ), 'secondary', 'tbipac_manual_ip_log_cleanup', false ); ?>
					</form>
				</div>
			</div>
		</div>
	</div>

	<!-- 4. キャッシュクリーンアップ -->
	<div id="section-cache-cleanup" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
		<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
			<?php esc_html_e( 'Cache cleanup', 'trustbrain-ip-access-control' ); ?>
		</h2>
		<div style="padding: 0 20px 20px;">
			<p class="description"><?php esc_html_e( 'Periodically delete expired caches to prevent database bloat.', 'trustbrain-ip-access-control' ); ?></p>

			<div style="display: flex; gap: 20px; flex-wrap: wrap;">
				<!-- キャッシュ設定フォーム -->
				<div style="flex: 1; min-width: 400px;">
					<h3><?php esc_html_e( 'Cleanup settings', 'trustbrain-ip-access-control' ); ?></h3>
					<form class="tb-ipac-maint-form" id="cache_cleanup_settings_form">
						<?php wp_nonce_field( 'tbipac_maintenance' ); ?>

						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="tbipac_cache_expiration"><?php esc_html_e( 'Cache lifetime', 'trustbrain-ip-access-control' ); ?></label></th>
								<td>
									<select name="tbipac_cache_expiration" id="tbipac_cache_expiration">
										<?php foreach ( $tbipac_cache_expiration_options as $tbipac_value => $tbipac_label ) : ?>
											<option value="<?php echo esc_attr( $tbipac_value ); ?>" <?php selected( $tbipac_cache_cleanup_opt['cache_expiration'], $tbipac_value ); ?>>
												<?php echo esc_html( $tbipac_label ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'GeoIP and judgment cache lifetime', 'trustbrain-ip-access-control' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="tbipac_cache_cleanup_interval"><?php esc_html_e( 'Cleanup interval', 'trustbrain-ip-access-control' ); ?></label></th>
								<td>
									<select name="tbipac_cache_cleanup_interval" id="tbipac_cache_cleanup_interval">
										<?php foreach ( $tbipac_cache_cleanup_interval_options as $tbipac_value => $tbipac_label ) : ?>
											<option value="<?php echo esc_attr( $tbipac_value ); ?>" <?php selected( $tbipac_cache_cleanup_opt['cleanup_interval'], $tbipac_value ); ?>>
												<?php echo esc_html( $tbipac_label ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Expired cache deletion interval', 'trustbrain-ip-access-control' ); ?></p>
								</td>
							</tr>
						</table>

						<input type="hidden" name="action_type" value="cache_cleanup_schedule">
						<?php submit_button( __( 'Save settings', 'trustbrain-ip-access-control' ), 'primary', 'cache_cleanup_settings_submit', false ); ?>
					</form>
				</div>

				<!-- 現在の設定 -->
				<div style="flex: 1; min-width: 300px; background: #f5f5f5; padding: 20px; border-radius: 4px;">
					<h3 style="margin-top: 0;"><?php esc_html_e( 'Current settings', 'trustbrain-ip-access-control' ); ?></h3>
					<p>
						<strong><?php esc_html_e( 'Cache lifetime:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-cache-expiration"><?php echo esc_html( $tbipac_cache_expiration_options[ $tbipac_cache_cleanup_opt['cache_expiration'] ] ?? $tbipac_cache_cleanup_opt['cache_expiration'] . '秒' ); ?></span>
					</p>
					<p>
						<strong><?php esc_html_e( 'Cleanup interval:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-cache-interval"><?php echo esc_html( $tbipac_cache_cleanup_interval_options[ $tbipac_cache_cleanup_opt['cleanup_interval'] ] ?? $tbipac_cache_cleanup_opt['cleanup_interval'] ); ?></span>
					</p>
					<p>
						<strong><?php esc_html_e( 'Next scheduled run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-cache-next"><?php echo $tbipac_cache_next_event ? esc_html( tbipac_format_datetime( $tbipac_cache_next_event ) ) : esc_html__( 'Not configured', 'trustbrain-ip-access-control' ); ?></span>
					</p>
					<hr>
					<p>
						<strong><?php esc_html_e( 'Last run:', 'trustbrain-ip-access-control' ); ?></strong>
						<span id="tb-ipac-cache-lastrun"><?php
						echo $tbipac_cache_cleanup_opt['last_run'] ? esc_html( tbipac_format_datetime( $tbipac_cache_cleanup_opt['last_run'], true ) ) : esc_html__( 'Not yet run', 'trustbrain-ip-access-control' );
						?></span>
					</p>
					<form class="tb-ipac-maint-form">
						<?php wp_nonce_field( 'tbipac_maintenance' ); ?>
						<input type="hidden" name="action_type" value="manual_cache_cleanup">
						<?php submit_button( __( 'Run cleanup now', 'trustbrain-ip-access-control' ), 'secondary', 'tbipac_manual_cache_cleanup', false ); ?>
					</form>
				</div>
			</div>

			<!-- 判定結果キャッシュ一覧 -->
			<div id="tb-ipac-judgment-cache-section">
			<?php
			$tbipac_judgment_prefix = TBIPAC_JUDGMENT_CACHE_PREFIX;
			$tbipac_judgment_caches = array();
			$tbipac_now = time();
			$tbipac_is_network_admin_page = $tbipac_is_multisite && is_network_admin();

			if ( $tbipac_is_network_admin_page ) {
				$tbipac_sites = get_sites( array( 'number' => 100 ) );
				foreach ( $tbipac_sites as $tbipac_site ) {
					switch_to_blog( $tbipac_site->blog_id );
					$tbipac_cache_key_map = get_option( 'tbipac_cache_key_map', array() );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based transient lookup; for real-time admin screen display. / Transientへのプレフィックス検索はWP API代替不可。管理画面のリアルタイム表示用。
					$tbipac_judgment_results = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT option_name, option_value FROM %i
							 WHERE option_name LIKE %s
							 ORDER BY option_name',
							$wpdb->options,
							'_transient_' . $wpdb->esc_like( $tbipac_judgment_prefix ) . '%'
						)
					);
					foreach ( $tbipac_judgment_results as $tbipac_row ) {
						if ( strpos( $tbipac_row->option_name, '_transient_timeout_' ) === 0 ) {
							continue;
						}
						$tbipac_md5_key = str_replace( '_transient_' . $tbipac_judgment_prefix, '', $tbipac_row->option_name );
						$tbipac_original_key = $tbipac_cache_key_map[ $tbipac_md5_key ] ?? $tbipac_md5_key;
						$tbipac_timeout_key = '_transient_timeout_' . $tbipac_judgment_prefix . $tbipac_md5_key;
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reading the internal transient timeout requires a direct DB lookup; for real-time admin screen display. / Transient内部timeout値の最新取得には直接DB参照が必要。管理画面のリアルタイム表示用。
						$tbipac_expiration = $wpdb->get_var( $wpdb->prepare(
							'SELECT option_value FROM %i WHERE option_name = %s',
							$wpdb->options,
							$tbipac_timeout_key
						) );
						$tbipac_remaining = $tbipac_expiration ? (int) $tbipac_expiration - $tbipac_now : null;
						$tbipac_parts = explode( ':', $tbipac_original_key );
						$tbipac_judgment_caches[] = array(
							'ip'          => $tbipac_parts[0] ?? '',
							'access_type' => $tbipac_parts[1] ?? '',
							'value'       => $tbipac_row->option_value,
							'remaining'   => $tbipac_remaining,
							'site'        => $tbipac_site->blogname ?: $tbipac_site->domain . $tbipac_site->path,
						);
					}
					restore_current_blog();
				}
			} else {
				$tbipac_cache_key_map = get_option( 'tbipac_cache_key_map', array() );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No WP API equivalent for prefix-based transient lookup; for real-time admin screen display. / Transientへのプレフィックス検索はWP API代替不可。管理画面のリアルタイム表示用。
				$tbipac_judgment_results = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT option_name, option_value FROM %i
						 WHERE option_name LIKE %s
						 ORDER BY option_name',
						$wpdb->options,
						'_transient_' . $wpdb->esc_like( $tbipac_judgment_prefix ) . '%'
					)
				);
				foreach ( $tbipac_judgment_results as $tbipac_row ) {
					if ( strpos( $tbipac_row->option_name, '_transient_timeout_' ) === 0 ) {
						continue;
					}
					$tbipac_md5_key = str_replace( '_transient_' . $tbipac_judgment_prefix, '', $tbipac_row->option_name );
					$tbipac_original_key = $tbipac_cache_key_map[ $tbipac_md5_key ] ?? $tbipac_md5_key;
					$tbipac_timeout_key = '_transient_timeout_' . $tbipac_judgment_prefix . $tbipac_md5_key;
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reading the internal transient timeout requires a direct DB lookup; for real-time admin screen display. / Transient内部timeout値の最新取得には直接DB参照が必要。管理画面のリアルタイム表示用。
					$tbipac_expiration = $wpdb->get_var( $wpdb->prepare(
						'SELECT option_value FROM %i WHERE option_name = %s',
						$wpdb->options,
						$tbipac_timeout_key
					) );
					$tbipac_remaining = $tbipac_expiration ? (int) $tbipac_expiration - $tbipac_now : null;
					$tbipac_parts = explode( ':', $tbipac_original_key );
					$tbipac_judgment_caches[] = array(
						'ip'          => $tbipac_parts[0] ?? '',
						'access_type' => $tbipac_parts[1] ?? '',
						'value'       => $tbipac_row->option_value,
						'remaining'   => $tbipac_remaining,
					);
				}
			}

			$tbipac_access_labels = array(
				'admin'      => __( 'Backend', 'trustbrain-ip-access-control' ),
				'rest_api'   => __( 'REST API', 'trustbrain-ip-access-control' ),
				'oembed'     => __( 'oEmbed', 'trustbrain-ip-access-control' ),
				'comment'    => __( 'Comment', 'trustbrain-ip-access-control' ),
				'trackback'  => __( 'Trackback', 'trustbrain-ip-access-control' ),
				'restricted' => __( 'Restriction target', 'trustbrain-ip-access-control' ),
				'frontend'   => __( 'Frontend', 'trustbrain-ip-access-control' ),
			);
			?>
			<?php if ( ! empty( $tbipac_judgment_caches ) ) : ?>
				<h3 style="margin-top: 20px;"><?php esc_html_e( 'Judgment cache', 'trustbrain-ip-access-control' ); ?>
					<span style="font-weight: normal; font-size: 13px; color: #666;">— <?php echo count( $tbipac_judgment_caches ); ?><?php esc_html_e( 'items', 'trustbrain-ip-access-control' ); ?></span>
				</h3>
				<table class="widefat striped" style="margin-top: 8px;">
					<thead>
						<tr>
							<?php if ( $tbipac_is_network_admin_page ) : ?>
								<th><?php esc_html_e( 'Site', 'trustbrain-ip-access-control' ); ?></th>
							<?php endif; ?>
							<th><?php esc_html_e( 'IP address', 'trustbrain-ip-access-control' ); ?></th>
							<th><?php esc_html_e( 'Access type', 'trustbrain-ip-access-control' ); ?></th>
							<th><?php esc_html_e( 'Result', 'trustbrain-ip-access-control' ); ?></th>
							<th><?php esc_html_e( 'Remaining time', 'trustbrain-ip-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $tbipac_judgment_caches as $tbipac_cache ) : ?>
							<tr>
								<?php if ( $tbipac_is_network_admin_page ) : ?>
									<td><?php echo esc_html( $tbipac_cache['site'] ?? '' ); ?></td>
								<?php endif; ?>
								<td><code><?php echo esc_html( $tbipac_cache['ip'] ); ?></code></td>
								<td><?php echo esc_html( $tbipac_access_labels[ $tbipac_cache['access_type'] ] ?? $tbipac_cache['access_type'] ); ?></td>
								<td>
									<?php if ( $tbipac_cache['value'] === 'allow' ) : ?>
										<span style="color: #00a32a; font-weight: 600;"><?php esc_html_e( 'Allowed', 'trustbrain-ip-access-control' ); ?></span>
									<?php elseif ( strpos( $tbipac_cache['value'], 'block:' ) === 0 ) : ?>
										<?php
										$tbipac_block_reason_key = substr( $tbipac_cache['value'], 6 );
										$tbipac_block_reason_labels = array(
											'ip_not_allowed'      => __( 'IP restriction', 'trustbrain-ip-access-control' ),
											'country_not_allowed' => __( 'Country code restriction', 'trustbrain-ip-access-control' ),
											'blacklisted_ip'      => __( 'Denied IP', 'trustbrain-ip-access-control' ),
										);
										$tbipac_block_reason_label = $tbipac_block_reason_labels[ $tbipac_block_reason_key ] ?? $tbipac_block_reason_key;
										?>
										<?php /* translators: %s: block reason label */ ?>
										<span style="color: #d63638; font-weight: 600;"><?php echo esc_html( sprintf( __( 'Block (%s)', 'trustbrain-ip-access-control' ), $tbipac_block_reason_label ) ); ?></span>
									<?php else : ?>
										<span style="color: #d63638; font-weight: 600;"><?php esc_html_e( 'Block', 'trustbrain-ip-access-control' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( $tbipac_cache['remaining'] !== null ) : ?>
										<?php if ( $tbipac_cache['remaining'] > 0 ) : ?>
											<?php echo esc_html( floor( $tbipac_cache['remaining'] / 60 ) . '分' . ( $tbipac_cache['remaining'] % 60 ) . '秒' ); ?>
										<?php else : ?>
											<span style="color: #d63638;"><?php esc_html_e( 'Expired', 'trustbrain-ip-access-control' ); ?></span>
										<?php endif; ?>
									<?php else : ?>
										-
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="description" style="margin-top: 20px;"><?php esc_html_e( 'No judgment cache.', 'trustbrain-ip-access-control' ); ?></p>
			<?php endif; ?>
			</div><!-- /#tb-ipac-judgment-cache-section -->
		</div>
	</div>

	<!-- 5. アンインストール -->
	<div id="section-uninstall" class="card" style="max-width: 100%; margin-top: 20px; padding: 0;">
		<h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #ddd; background: #f9f9f9;">
			<?php esc_html_e( 'Uninstall', 'trustbrain-ip-access-control' ); ?>
		</h2>
		<div style="padding: 0 20px 20px;">
			<p class="description"><?php esc_html_e( 'Configure behavior when uninstalling the plugin.', 'trustbrain-ip-access-control' ); ?></p>

			<form class="tb-ipac-maint-form">
				<?php wp_nonce_field( 'tbipac_maintenance' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'GeoLite2 database', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="delete_geolite2_on_uninstall" value="1" <?php checked( $tbipac_delete_geolite2_on_uninstall, 1 ); ?>>
								<?php esc_html_e( 'Delete the GeoLite2 database on uninstall', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Under the MaxMind EULA, the database must be deleted when the license ends. Uncheck if you use the same database on another site.', 'trustbrain-ip-access-control' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Access Control Settings', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="delete_options_on_uninstall" value="1" <?php checked( $tbipac_delete_options_on_uninstall, 1 ); ?>>
								<?php esc_html_e( 'Delete access control settings on uninstall', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Delete the IP allow/deny lists, country code restriction settings, schedule settings, etc. Uncheck if you want to retain settings for reinstallation.', 'trustbrain-ip-access-control' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Log data', 'trustbrain-ip-access-control' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="delete_tables_on_uninstall" value="1" <?php checked( $tbipac_delete_tables_on_uninstall, 1 ); ?>>
								<?php esc_html_e( 'Delete log data on uninstall', 'trustbrain-ip-access-control' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Delete the database table for access block logs. Uncheck if you want to retain log data.', 'trustbrain-ip-access-control' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<input type="hidden" name="action_type" value="uninstall_settings">
				<?php submit_button( __( 'Save settings', 'trustbrain-ip-access-control' ), 'primary', 'tbipac_save_uninstall_settings' ); ?>
			</form>
		</div>
	</div>
</div>

<?php
// 未登録スケジュールデータを外部JSに渡す
wp_add_inline_script(
	'trustbrain-ip-access-control-maintenance',
	'tbipacMaintenance.unregisteredSchedules = ' . wp_json_encode( $tbipac_unregistered_schedules_js ) . ';',
	'before'
);
?>

