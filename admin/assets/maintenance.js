/* global tbipacMaintenance, ajaxurl, jQuery */
jQuery(document).ready(function($) {
	var i18n = tbipacMaintenance.i18n;
	var unregisteredSchedules = tbipacMaintenance.unregisteredSchedules;

	// IPブロックログスケジュール設定の表示切り替え
	function toggleIpScheduleFields() {
		var schedule = $('#ip_log_cleanup_schedule').val();
		$('#ip_log_cleanup_day_row').toggle(schedule === 'monthly');
		$('#ip_log_cleanup_weekday_row').toggle(schedule === 'weekly' || schedule === 'biweekly');
	}

	$('#ip_log_cleanup_schedule').on('change', toggleIpScheduleFields);
	toggleIpScheduleFields();

	// 固定ナビゲーションのスムーズスクロール
	$('#tb-section-nav a[href^="#"]').on('click', function(e) {
		e.preventDefault();
		var target = $(this.getAttribute('href'));
		if (target.length) {
			var navHeight = $('#tb-section-nav').outerHeight();
			var adminBarHeight = $('#wpadminbar').outerHeight() || 32;
			var offset = target.offset().top - navHeight - adminBarHeight - 10;
			$('html, body').animate({ scrollTop: offset }, 300);
		}
	});

	// 管理画面内のリンククリック時に警告
	$(document).on('click', 'a[href]', function(e) {
		if (unregisteredSchedules.length === 0) {
			return true;
		}

		var href = $(this).attr('href');

		// ページ内リンク（#で始まる）は除外
		if (!href || href.charAt(0) === '#') {
			return true;
		}

		// 新しいタブで開くリンクは除外
		if ($(this).attr('target') === '_blank') {
			return true;
		}

		var message = i18n.unregisteredSchedules + ':\n' + unregisteredSchedules.join('、') + '\n\n' + i18n.confirmNavigate;

		if (!confirm(message)) {
			e.preventDefault();
			return false;
		}
	});

	// メッセージ表示
	function showMessage(message, type) {
		var $msgArea = $('#tb-ipac-message-area');
		var $notice = $('<div class="notice is-dismissible" style="margin: 0 0 10px 0;"><p></p></div>');
		$notice.addClass('notice-' + (type === 'success' ? 'success' : 'error'));
		$notice.find('p').text(message);
		$msgArea.empty().append($notice);
		if (type === 'success') {
			setTimeout(function() {
				$msgArea.find('.notice').fadeOut(300, function() { $(this).remove(); });
			}, 3000);
		}
	}

	// 画面表示更新
	function updateFileInfo(fileInfo) {
		if (!fileInfo) return;
		var $container = $('#tb-ipac-db-info');
		$container.find('p').each(function() {
			var $code = $(this).find('code');
			if ($code.length) {
				var fileName = $code.text();
				if (fileInfo[fileName]) {
					$code.next('br').next('span').css('color', '#666').text(i18n.lastUpdated + ' ' + fileInfo[fileName]);
				}
			}
		});
	}

	// 未登録スケジュール配列から指定ラベルを除去
	function removeUnregisteredSchedule(label) {
		var idx = unregisteredSchedules.indexOf(label);
		if (idx !== -1) {
			unregisteredSchedules.splice(idx, 1);
		}
	}

	function updateDisplay(actionType, data) {
		switch (actionType) {
			case 'save_license_key':
			case 'update_databases':
				if (data.file_info) updateFileInfo(data.file_info);
				if (actionType === 'update_databases' && data.lastrun) {
					$('#tb-ipac-geolite2-lastrun').text(data.lastrun);
				}
				if (actionType === 'save_license_key') {
					$('#tb-ipac-update-databases-form').show();
					if ($('#enable_geolite2_schedule').is(':checked')) {
						removeUnregisteredSchedule(i18n.geolite2Auto);
					}
					if ($('#enable_ip_log_cleanup_schedule').is(':checked')) {
						removeUnregisteredSchedule(i18n.logCleanup);
					}
					if ($('#enable_cache_cleanup_schedule').is(':checked')) {
						removeUnregisteredSchedule(i18n.cacheCleanup);
					}
					// 登録済みチェックボックスを UI から削除
					if (data.registered) {
						if (data.registered.geolite2) {
							$('#enable_geolite2_schedule').closest('label').remove();
						}
						if (data.registered.ip_log) {
							$('#enable_ip_log_cleanup_schedule').closest('label').remove();
						}
						if (data.registered.cache) {
							$('#enable_cache_cleanup_schedule').closest('label').remove();
						}
						// 親 TR にチェックボックスが残っていなければ TR ごと削除
						var $row = $('#tb-ipac-schedule-init-row');
						if ($row.length && $row.find('input[type="checkbox"]').length === 0) {
							$row.remove();
						}
					}
				}
				break;
			case 'geolite2_schedule':
				if (data.schedule1) $('#tb-ipac-geolite2-schedule1').text(data.schedule1);
				if (data.schedule2) $('#tb-ipac-geolite2-schedule2').text(data.schedule2);
				if (data.next) $('#tb-ipac-geolite2-next').text(data.next);
				removeUnregisteredSchedule(i18n.geolite2Auto);
				break;
			case 'ip_log_cleanup_schedule':
				if (data.retention) $('#tb-ipac-log-retention').text(data.retention);
				if (data.schedule) $('#tb-ipac-log-schedule').text(data.schedule);
				if (data.time) $('#tb-ipac-log-time').text(data.time);
				if (data.next) $('#tb-ipac-log-next').text(data.next);
				// 曜日/日の表示切替
				if (data.schedule_type === 'weekly' || data.schedule_type === 'biweekly') {
					if (data.weekday) $('#tb-ipac-log-weekday').text(data.weekday);
				} else if (data.schedule_type === 'monthly') {
					if (data.day) $('#tb-ipac-log-day').text(data.day);
				}
				removeUnregisteredSchedule(i18n.logCleanup);
				break;
			case 'manual_ip_log_cleanup':
				if (data.lastrun) $('#tb-ipac-log-lastrun').text(data.lastrun);
				break;
			case 'cache_cleanup_schedule':
				if (data.expiration) $('#tb-ipac-cache-expiration').text(data.expiration);
				if (data.interval) $('#tb-ipac-cache-interval').text(data.interval);
				if (data.next) $('#tb-ipac-cache-next').text(data.next);
				removeUnregisteredSchedule(i18n.cacheCleanup);
				break;
			case 'manual_cache_cleanup':
				if (data.lastrun) $('#tb-ipac-cache-lastrun').text(data.lastrun);
				$('#tb-ipac-judgment-cache-section').html(
					'<p class="description" style="margin-top: 20px;">' + i18n.noJudgmentCache + '</p>'
				);
				break;
		}
	}

	// 全フォームのsubmitをAJAXに
	$('.tb-ipac-maint-form').on('submit', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('input[type="submit"]');
		var actionType = $form.find('input[name="action_type"]').val();
		$btn.prop('disabled', true);

		// オーバーレイ+スピナー表示
		if ($('.tb-ipac-loading-overlay').length === 0) {
			$('body').append('<div class="tb-ipac-loading-overlay"><span class="spinner is-active"></span></div>');
		}

		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: $form.serialize() + '&action=tbipac_maintenance_save',
			success: function(response) {
				showMessage(response.data.message, response.success ? 'success' : 'error');
				if (response.success && response.data) {
					updateDisplay(actionType, response.data);
				}
			},
			error: function() {
				showMessage(i18n.communicationError, 'error');
			},
			complete: function() {
				$btn.prop('disabled', false);
				$('.tb-ipac-loading-overlay').remove();
			}
		});
	});
});
