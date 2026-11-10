<?php
/**
 * IP Access Control IP Block Access Logs Page
 *
 * IPブロックアクセスログ表示ページ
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

// マルチサイト判定
$tbipac_is_multisite = is_multisite();
$tbipac_is_network_admin = $tbipac_is_multisite && is_network_admin();

// ログページURLベース（ネットワーク管理時はネットワーク管理URLを使用）
$tbipac_logs_base_url = $tbipac_is_network_admin
	? network_admin_url( 'admin.php?page=trustbrain-ip-access-control-logs' )
	: admin_url( 'admin.php?page=trustbrain-ip-access-control-logs' );


// ページネーション設定
$per_page = 50;
$tbipac_current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for pagination; value is sanitized before use and this handler involves no data mutation. / ページネーション用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。
$tbipac_offset = ( $tbipac_current_page - 1 ) * $per_page;

// フィルター取得
$tbipac_block_reason_filter = isset( $_GET['block_reason'] ) ? sanitize_text_field( wp_unslash( $_GET['block_reason'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for list display filtering; value is sanitized before use and this handler involves no data mutation. / リスト表示フィルター用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。
$tbipac_country_code_filter = isset( $_GET['country_code'] ) ? sanitize_text_field( wp_unslash( $_GET['country_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for list display filtering; value is sanitized before use and this handler involves no data mutation. / リスト表示フィルター用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。
$tbipac_ip_address_filter = isset( $_GET['ip_address'] ) ? sanitize_text_field( wp_unslash( $_GET['ip_address'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for list display filtering; value is sanitized before use and this handler involves no data mutation. / リスト表示フィルター用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。
$tbipac_asn_filter = isset( $_GET['asn'] ) ? sanitize_text_field( wp_unslash( $_GET['asn'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for list display filtering; value is sanitized before use and this handler involves no data mutation. / リスト表示フィルター用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。
$tbipac_access_type_filter = isset( $_GET['access_type'] ) ? sanitize_text_field( wp_unslash( $_GET['access_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for list display filtering; value is sanitized before use and this handler involves no data mutation. / リスト表示フィルター用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。
$tbipac_blog_id_filter = isset( $_GET['blog_id'] ) ? intval( $_GET['blog_id'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for list display filtering; value is sanitized before use and this handler involves no data mutation. / リスト表示フィルター用GETパラメータ。値はサニタイズし利用で、本処理ではデータ変更を伴わない。

// マルチサイトのネットワーク管理画面の場合のblog_id処理
if ( $tbipac_is_network_admin ) {
	// デフォルトは全サイト（0）
	if ( null === $tbipac_blog_id_filter ) {
		$tbipac_blog_id_filter = 0;
	}
} else {
	// 通常の管理画面では現在のサイトのみ
	$tbipac_blog_id_filter = null;
}

// ログ取得
$tbipac_args = array(
	'blog_id'      => $tbipac_blog_id_filter,
	'block_reason' => $tbipac_block_reason_filter,
	'country_code' => $tbipac_country_code_filter,
	'ip_address'   => $tbipac_ip_address_filter,
	'asn'          => $tbipac_asn_filter,
	'access_type'  => $tbipac_access_type_filter,
	'limit'        => $per_page,
	'offset'       => $tbipac_offset,
	'order'        => 'DESC',
);

$tbipac_logs = tbipac_access_logger_get_logs( $tbipac_args );
$tbipac_total_logs = tbipac_access_logger_get_logs_count( $tbipac_args );
$tbipac_total_pages = ceil( $tbipac_total_logs / $per_page );

// ユニークな値を取得（フィルター用）
global $wpdb;
$tbipac_table_name = $wpdb->base_prefix . 'tbipac_ip_block_access_logs';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- For displaying an admin log listing screen, caching is not used to avoid data latency. / 管理者向けログ一覧表示のため、データ遅延回避の目的でキャッシュ未使用。
$tbipac_unique_countries = $wpdb->get_results( $wpdb->prepare( 'SELECT DISTINCT country_code, country_name, country_name_ja FROM %i WHERE country_code IS NOT NULL AND country_code != %s ORDER BY country_code', $tbipac_table_name, '' ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- For displaying an admin log listing screen, caching is not used to avoid data latency. / 管理者向けログ一覧表示のため、データ遅延回避の目的でキャッシュ未使用。
$tbipac_unique_access_types = $wpdb->get_results( $wpdb->prepare( 'SELECT DISTINCT access_type FROM %i WHERE access_type IS NOT NULL AND access_type != %s ORDER BY access_type', $tbipac_table_name, '' ) );

// マルチサイトの場合、サイト一覧を取得
$tbipac_sites_list = array();
if ( $tbipac_is_multisite ) {
	$tbipac_sites = get_sites( array( 'number' => 100 ) );
	foreach ( $tbipac_sites as $tbipac_site ) {
		$tbipac_sites_list[ $tbipac_site->blog_id ] = $tbipac_site->blogname ?: $tbipac_site->domain . $tbipac_site->path;
	}
}
?>

<div class="wrap trustbrain-ip-access-control-page">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<!-- フィルター -->
	<div class="tablenav top">
		<form method="get" action="">
			<input type="hidden" name="page" value="trustbrain-ip-access-control-logs">

			<?php if ( $tbipac_is_network_admin ) : ?>
			<select name="blog_id">
				<option value="0" <?php selected( $tbipac_blog_id_filter, 0 ); ?>><?php esc_html_e( 'All sites', 'trustbrain-ip-access-control' ); ?></option>
				<?php foreach ( $tbipac_sites_list as $tbipac_site_id => $tbipac_site_name ) : ?>
					<option value="<?php echo esc_attr( $tbipac_site_id ); ?>" <?php selected( $tbipac_blog_id_filter, $tbipac_site_id ); ?>>
						<?php echo esc_html( $tbipac_site_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php endif; ?>

			<select name="block_reason">
				<option value=""><?php esc_html_e( 'All block reasons', 'trustbrain-ip-access-control' ); ?></option>
				<option value="blocked" <?php selected( $tbipac_block_reason_filter, 'blocked' ); ?>><?php esc_html_e( 'Blocks only', 'trustbrain-ip-access-control' ); ?></option>
				<option value="blacklisted_ip" <?php selected( $tbipac_block_reason_filter, 'blacklisted_ip' ); ?>><?php esc_html_e( 'Denied IP', 'trustbrain-ip-access-control' ); ?></option>
				<option value="ip_not_allowed" <?php selected( $tbipac_block_reason_filter, 'ip_not_allowed' ); ?>><?php esc_html_e( 'Outside allowed IPs', 'trustbrain-ip-access-control' ); ?></option>
				<option value="country_not_allowed" <?php selected( $tbipac_block_reason_filter, 'country_not_allowed' ); ?>><?php esc_html_e( 'Country restriction', 'trustbrain-ip-access-control' ); ?></option>
				<option value="admin_ip_not_allowed" <?php selected( $tbipac_block_reason_filter, 'admin_ip_not_allowed' ); ?>><?php esc_html_e( 'Administrator IP restriction', 'trustbrain-ip-access-control' ); ?></option>
				<option value="user_info_protected" <?php selected( $tbipac_block_reason_filter, 'user_info_protected' ); ?>><?php esc_html_e( 'User information protection', 'trustbrain-ip-access-control' ); ?></option>
				<option value="is_cached"<?php selected( $tbipac_block_reason_filter, 'is_cached' ); ?>><?php esc_html_e( 'Cache hit', 'trustbrain-ip-access-control' ); ?></option>
				<option value="post_request" <?php selected( $tbipac_block_reason_filter, 'post_request' ); ?>><?php esc_html_e( 'POST log', 'trustbrain-ip-access-control' ); ?></option>
				<option value="404_rate_limit_ban" <?php selected( $tbipac_block_reason_filter, '404_rate_limit_ban' ); ?>><?php esc_html_e( '404 attack detected', 'trustbrain-ip-access-control' ); ?></option>
				<option value="post_rate_limit_ban" <?php selected( $tbipac_block_reason_filter, 'post_rate_limit_ban' ); ?>><?php esc_html_e( 'POST attack detected', 'trustbrain-ip-access-control' ); ?></option>
				<option value="waf_detect_ban" <?php selected( $tbipac_block_reason_filter, 'waf_detect_ban' ); ?>><?php esc_html_e( 'WAF attack detected', 'trustbrain-ip-access-control' ); ?></option>
				<option value="spamhaus_drop" <?php selected( $tbipac_block_reason_filter, 'spamhaus_drop' ); ?>><?php esc_html_e( 'Spamhaus DROP', 'trustbrain-ip-access-control' ); ?></option>
				<option value="spamhaus_asndrop" <?php selected( $tbipac_block_reason_filter, 'spamhaus_asndrop' ); ?>><?php esc_html_e( 'Spamhaus ASN-DROP', 'trustbrain-ip-access-control' ); ?></option>
			</select>

			<select name="country_code">
				<option value=""><?php esc_html_e( 'All countries', 'trustbrain-ip-access-control' ); ?></option>
				<?php foreach ( $tbipac_unique_countries as $tbipac_country ) : ?>
					<option value="<?php echo esc_attr( $tbipac_country->country_code ); ?>" <?php selected( $tbipac_country_code_filter, $tbipac_country->country_code ); ?>>
						<?php echo esc_html( $tbipac_country->country_code ); ?> - <?php echo esc_html( $tbipac_country->country_name_ja ?: $tbipac_country->country_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<input type="text" name="asn" value="<?php echo esc_attr( $tbipac_asn_filter ); ?>" placeholder="<?php esc_attr_e( 'AS number', 'trustbrain-ip-access-control' ); ?>" style="width: 100px;">

			<select name="access_type">
				<option value=""><?php esc_html_e( 'All targets', 'trustbrain-ip-access-control' ); ?></option>
				<?php
				$tbipac_access_type_labels = array(
					'admin'      => __( 'Backend', 'trustbrain-ip-access-control' ),
					'rest_api'   => 'REST API',
					'oembed'     => 'oEmbed',
					'comment'    => __( 'Comment', 'trustbrain-ip-access-control' ),
					'trackback'  => __( 'Trackback', 'trustbrain-ip-access-control' ),
					'restricted' => __( 'Restriction target', 'trustbrain-ip-access-control' ),
					'frontend'   => __( 'Frontend', 'trustbrain-ip-access-control' ),
				);
				foreach ( $tbipac_unique_access_types as $tbipac_access_type ) :
					$tbipac_label = $tbipac_access_type_labels[ $tbipac_access_type->access_type ] ?? $tbipac_access_type->access_type;
				?>
					<option value="<?php echo esc_attr( $tbipac_access_type->access_type ); ?>" <?php selected( $tbipac_access_type_filter, $tbipac_access_type->access_type ); ?>>
						<?php echo esc_html( $tbipac_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<input type="text" name="ip_address" value="<?php echo esc_attr( $tbipac_ip_address_filter ); ?>" placeholder="<?php esc_attr_e( 'IP address', 'trustbrain-ip-access-control' ); ?>" style="width: 120px;">

			<?php submit_button( __( 'Filter', 'trustbrain-ip-access-control' ), 'secondary', 'filter', false ); ?>
			<?php if ( $tbipac_block_reason_filter || $tbipac_country_code_filter || $tbipac_ip_address_filter || $tbipac_asn_filter || $tbipac_access_type_filter ) : ?>
				<a href="<?php echo esc_url( $tbipac_logs_base_url ); ?>" class="button">
					<?php esc_html_e( 'Clear', 'trustbrain-ip-access-control' ); ?>
				</a>
			<?php endif; ?>
		</form>
	</div>

	<!-- ログテーブル -->
	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th style="width: 140px;"><?php esc_html_e( 'Date/time', 'trustbrain-ip-access-control' ); ?></th>
				<?php if ( $tbipac_is_network_admin ) : ?>
					<th style="width: 100px;"><?php esc_html_e( 'Site', 'trustbrain-ip-access-control' ); ?></th>
				<?php endif; ?>
				<th style="width: 120px;"><?php esc_html_e( 'IP address', 'trustbrain-ip-access-control' ); ?></th>
				<th style="width: 60px;"><?php esc_html_e( 'Country', 'trustbrain-ip-access-control' ); ?></th>
				<th style="width: 80px;"><?php esc_html_e( 'AS number', 'trustbrain-ip-access-control' ); ?></th>
				<th style="width: 100px;"><?php esc_html_e( 'Target', 'trustbrain-ip-access-control' ); ?></th>
				<th style="width: 140px;"><?php esc_html_e( 'Block reason', 'trustbrain-ip-access-control' ); ?></th>
				<th style="width: 60px;"><?php esc_html_e( 'Method', 'trustbrain-ip-access-control' ); ?></th>
				<th><?php esc_html_e( 'URI', 'trustbrain-ip-access-control' ); ?></th>
				<th style="width: 90px;"><?php esc_html_e( 'Processing time', 'trustbrain-ip-access-control' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! empty( $tbipac_logs ) ) : ?>
				<?php foreach ( $tbipac_logs as $tbipac_log ) : ?>
					<tr>
						<td><?php echo esc_html( tbipac_format_datetime( strtotime( $tbipac_log->timestamp . ' UTC' ), true ) ); ?></td>
						<?php if ( $tbipac_is_network_admin ) : ?>
							<td>
								<?php
								$tbipac_site_name = $tbipac_sites_list[ $tbipac_log->blog_id ] ?? __( 'Unknown', 'trustbrain-ip-access-control' );
								echo esc_html( $tbipac_site_name );
								?>
							</td>
						<?php endif; ?>
						<td>
							<a href="<?php echo esc_url( $tbipac_logs_base_url . '&ip_address=' . urlencode( $tbipac_log->ip_address ) ); ?>">
								<?php echo esc_html( $tbipac_log->ip_address ); ?>
							</a>
						</td>
						<td>
							<?php if ( ! empty( $tbipac_log->country_code ) ) : ?>
								<a href="<?php echo esc_url( $tbipac_logs_base_url . '&country_code=' . urlencode( $tbipac_log->country_code ) ); ?>" title="<?php echo esc_attr( $tbipac_log->country_name_ja ?: $tbipac_log->country_name ); ?>">
									<?php echo esc_html( $tbipac_log->country_code ); ?>
								</a>
							<?php else : ?>
								-
							<?php endif; ?>
						</td>
						<td>
							<?php if ( ! empty( $tbipac_log->asn ) ) : ?>
								<a href="<?php echo esc_url( $tbipac_logs_base_url . '&asn=' . urlencode( $tbipac_log->asn ) ); ?>">
									<?php echo esc_html( $tbipac_log->asn ); ?>
								</a>
							<?php else : ?>
								-
							<?php endif; ?>
						</td>
						<td>
							<?php
							$tbipac_access_type_display_labels = array(
								'admin'      => __( 'Backend', 'trustbrain-ip-access-control' ),
								'rest_api'   => 'REST API',
								'oembed'     => 'oEmbed',
								'comment'    => __( 'Comment', 'trustbrain-ip-access-control' ),
								'trackback'  => __( 'Trackback', 'trustbrain-ip-access-control' ),
								'restricted' => __( 'Restriction target', 'trustbrain-ip-access-control' ),
								'frontend'   => __( 'Frontend', 'trustbrain-ip-access-control' ),
							);
							echo esc_html( $tbipac_access_type_display_labels[ $tbipac_log->access_type ] ?? $tbipac_log->access_type );
							?>
						</td>
						<td>
							<?php if ( $tbipac_log->block_reason ) : ?>
								<span style="color: #dc3232;">
									<?php
									$tbipac_block_reason_labels = array(
										'blacklisted_ip'      => __( 'Denied IP', 'trustbrain-ip-access-control' ),
										'ip_not_allowed'      => __( 'Outside allowed IPs', 'trustbrain-ip-access-control' ),
										'country_not_allowed' => __( 'Country restriction', 'trustbrain-ip-access-control' ),
										'post_request'        => __( 'POST log', 'trustbrain-ip-access-control' ),
										'user_info_protected' => __( 'User information protection', 'trustbrain-ip-access-control' ),
										'admin_ip_not_allowed' => __( 'Administrator IP restriction', 'trustbrain-ip-access-control' ),
										// Pro版レートリミット
										'404_rate_limit_ban'  => __( '404 attack detected', 'trustbrain-ip-access-control' ),
										'post_rate_limit_ban' => __( 'POST attack detected', 'trustbrain-ip-access-control' ),
										'waf_detect_ban'      => __( 'WAF attack detected', 'trustbrain-ip-access-control' ),
										// Pro版 Spamhaus DROP
										'spamhaus_drop'       => __( 'Spamhaus DROP', 'trustbrain-ip-access-control' ),
										'spamhaus_asndrop'    => __( 'Spamhaus ASN-DROP', 'trustbrain-ip-access-control' ),
										// 旧形式（データ移行前の後方互換）
										'cached_block'        => __( 'Cache', 'trustbrain-ip-access-control' ),
										'ip_blacklisted'      => __( 'Denied IP', 'trustbrain-ip-access-control' ),
										'ip_blocked'          => __( 'Denied IP', 'trustbrain-ip-access-control' ),
										'country_blocked'     => __( 'Country restriction', 'trustbrain-ip-access-control' ),
									);
									$tbipac_reason_label = $tbipac_block_reason_labels[ $tbipac_log->block_reason ] ?? $tbipac_log->block_reason;
									if ( ! empty( $tbipac_log->is_cached ) ) {
										/* translators: %s: block reason label */
										$tbipac_reason_label = sprintf( __( '%s (cached)', 'trustbrain-ip-access-control' ), $tbipac_reason_label );
									}
									echo esc_html( $tbipac_reason_label );
									?>
								</span>
							<?php else : ?>
								<span style="color: #46b450;">✓ <?php esc_html_e( 'Allowed', 'trustbrain-ip-access-control' ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $tbipac_log->http_method ); ?></td>
						<td style="word-break: break-all;"><?php echo esc_html( $tbipac_log->request_uri ); ?></td>
						<td style="text-align: right;"><?php
						echo esc_html(
							( $tbipac_log->block_reason !== 'post_request' && isset( $tbipac_log->processing_time ) )
							? number_format( $tbipac_log->processing_time * 1000, 2 ) . ' ms'
							: '-'
						);
						?></td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr>
					<td colspan="<?php echo $tbipac_is_network_admin ? 10 : 9; ?>" style="text-align: center; padding: 20px;">
						<?php esc_html_e( 'No logs found.', 'trustbrain-ip-access-control' ); ?>
					</td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>

	<!-- ページネーション -->
	<?php if ( $tbipac_total_pages > 1 ) : ?>
		<div class="tablenav bottom">
			<div class="tablenav-pages">
				<?php
				$tbipac_page_links = paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'prev_text' => __( '&laquo;', 'trustbrain-ip-access-control' ),
						'next_text' => __( '&raquo;', 'trustbrain-ip-access-control' ),
						'total'     => $tbipac_total_pages,
						'current'   => $tbipac_current_page,
					)
				);
				echo wp_kses_post( $tbipac_page_links );
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
