/* global tbipacSettings, ajaxurl, jQuery */
jQuery(document).ready(function($) {
	var i18n = tbipacSettings.i18n;
	var currentIp = tbipacSettings.currentIp;
	var adminEmail = tbipacSettings.adminEmail;

	// 共通メッセージ定義
	var TB_MSG = {
		communicationError: i18n.communicationError,
		generalError: i18n.generalError,
		emailSent: i18n.emailSent
	};

	// インポートAJAX処理
	$('#trustbrain-ip-access-control-import-form').on('submit', function(e) {
		e.preventDefault();

		var $form = $(this);
		var $btn = $('#trustbrain-ip-access-control-import-button');
		var $msgArea = $('#trustbrain-ip-access-control-import-message');
		var $fileInput = $('#import_file');
		var originalText = $btn.text();

		if (!$fileInput.val()) {
			$msgArea
				.removeClass('trustbrain-ip-access-control-inline-notice-success trustbrain-ip-access-control-inline-notice-warning')
				.addClass('trustbrain-ip-access-control-inline-notice trustbrain-ip-access-control-inline-notice-error')
				.html('<p>' + i18n.selectFile + '</p>')
				.show();
			return;
		}

		var formData = new FormData($form[0]);
		formData.append('action', 'tbipac_ip_block_import');

		$btn.prop('disabled', true).text(i18n.importing);
		if ($('.tb-ipac-loading-overlay').length === 0) {
			$('body').append('<div class="tb-ipac-loading-overlay"><span class="spinner is-active"></span></div>');
		}
		$msgArea.hide();

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function(response) {
				$btn.prop('disabled', false).text(originalText);
				$('.tb-ipac-loading-overlay').remove();
				if (response.success) {
					var msgClass = response.data.type === 'warning' ? 'trustbrain-ip-access-control-inline-notice-warning' : 'trustbrain-ip-access-control-inline-notice-success';
					$msgArea
						.removeClass('trustbrain-ip-access-control-inline-notice-error trustbrain-ip-access-control-inline-notice-warning trustbrain-ip-access-control-inline-notice-success')
						.addClass('trustbrain-ip-access-control-inline-notice ' + msgClass)
						.html('<p>' + response.data.message + '</p>')
						.show();
					$fileInput.val('');
					if (msgClass === 'trustbrain-ip-access-control-inline-notice-success') {
						setTimeout(function() {
							$msgArea.fadeOut(300);
						}, 3000);
					}
					setTimeout(function() {
						// リロード直前にオーバーレイを再表示（ページ切替中の体感ラグを軽減）
						if ($('.tb-ipac-loading-overlay').length === 0) {
							$('body').append('<div class="tb-ipac-loading-overlay"><span class="spinner is-active"></span></div>');
						}
						window.location.reload();
					}, 1500);
				} else {
					$msgArea
						.removeClass('trustbrain-ip-access-control-inline-notice-success trustbrain-ip-access-control-inline-notice-warning')
						.addClass('trustbrain-ip-access-control-inline-notice trustbrain-ip-access-control-inline-notice-error')
						.html('<p>' + (response.data.message || i18n.generalError) + '</p>')
						.show();
				}
			},
			error: function() {
				$btn.prop('disabled', false).text(originalText);
				$('.tb-ipac-loading-overlay').remove();
				$msgArea
					.removeClass('trustbrain-ip-access-control-inline-notice-success trustbrain-ip-access-control-inline-notice-warning')
					.addClass('trustbrain-ip-access-control-inline-notice trustbrain-ip-access-control-inline-notice-error')
					.html('<p>' + i18n.communicationError + '</p>')
					.show();
			}
		});
	});

	// 国コード例アコーディオン
	$('#country-code-toggle').on('click', function() {
		var $content = $('#country-code-content');
		var $icon = $(this).find('.dashicons');
		$content.slideToggle(200);
		$icon.toggleClass('dashicons-arrow-down-alt2 dashicons-arrow-up-alt2');
	});

	// フォーム変更フラグ
	var formChanged = false;
	$('#trustbrain-ip-access-control-settings-form').on('change input', ':input', function() {
		formChanged = true;
	});

	// バックエンド国コード制限チェックボックスの連動
	function toggleBackendCountryRestriction() {
		var restrictionEnabled = $('#backend_country_restriction_enabled').is(':checked');
		$('#backend_countries').prop('disabled', !restrictionEnabled);
		$('#backend_countries_wrapper').css('opacity', restrictionEnabled ? '1' : '0.5');
	}
	$('#backend_country_restriction_enabled').on('change', toggleBackendCountryRestriction);
	toggleBackendCountryRestriction();

	// バックエンドIP制限チェックボックスの連動
	function toggleBackendIpWhitelist() {
		var whitelistEnabled = $('#backend_ip_whitelist_enabled').is(':checked');
		$('#backend_ip_whitelist').prop('disabled', !whitelistEnabled);
		$('#add-current-ip-backend').prop('disabled', !whitelistEnabled);
		$('#backend_ip_whitelist_wrapper').css('opacity', whitelistEnabled ? '1' : '0.5');
	}
	$('#backend_ip_whitelist_enabled').on('change', toggleBackendIpWhitelist);
	toggleBackendIpWhitelist();

	// 管理画面の国別制限と関連オプションの連動
	function toggleBackendOptions() {
		var backendEnabled = $('#backend_enabled').is(':checked');
		$('#backend_country_restriction_enabled').prop('disabled', !backendEnabled);
		$('#backend_country_restriction_enabled').closest('tr').css('opacity', backendEnabled ? '1' : '0.5');
		if (!backendEnabled) {
			$('#backend_countries').prop('disabled', true);
			$('#backend_countries_wrapper').css('opacity', '0.5');
		} else {
			toggleBackendCountryRestriction();
		}
		$('#backend_ip_whitelist_enabled').prop('disabled', !backendEnabled);
		$('#backend_ip_whitelist_enabled').closest('tr').css('opacity', backendEnabled ? '1' : '0.5');
		if (!backendEnabled) {
			$('#backend_ip_whitelist').prop('disabled', true);
			$('#backend_ip_whitelist_wrapper').css('opacity', '0.5');
		} else {
			toggleBackendIpWhitelist();
		}
		$('#backend_protect_xmlrpc').prop('disabled', !backendEnabled);
		$('#backend_protect_rest_api').prop('disabled', !backendEnabled);
		$('#backend_protect_xmlrpc').closest('tr').css('opacity', backendEnabled ? '1' : '0.5');
	}
	$('#backend_enabled').on('change', toggleBackendOptions);
	toggleBackendOptions();

	// フロントエンド保護と関連オプションの連動
	function toggleFrontendOptions() {
		var frontendEnabled = $('#frontend_enabled').is(':checked');
		$('#frontend_country_restriction_enabled').prop('disabled', !frontendEnabled);
		$('#frontend_country_restriction_enabled').closest('tr').css('opacity', frontendEnabled ? '1' : '0.5');
		$('#frontend_ip_blacklist_enabled').prop('disabled', !frontendEnabled);
		$('#frontend_ip_blacklist_enabled').closest('tr').css('opacity', frontendEnabled ? '1' : '0.5');
		if (!frontendEnabled) {
			$('#frontend_countries').prop('disabled', true);
			$('#frontend_countries_wrapper').css('opacity', '0.5');
			$('#frontend_ip_blacklist').prop('disabled', true);
			$('#frontend_ip_blacklist_wrapper').css('opacity', '0.5');
		} else {
			toggleFrontendCountryRestriction();
			toggleFrontendIpBlacklist();
		}
	}

	function toggleFrontendCountryRestriction() {
		var restrictionEnabled = $('#frontend_country_restriction_enabled').is(':checked');
		$('#frontend_countries').prop('disabled', !restrictionEnabled);
		$('#frontend_countries_wrapper').css('opacity', restrictionEnabled ? '1' : '0.5');
	}

	function toggleFrontendIpBlacklist() {
		var frontendEnabled = $('#frontend_enabled').is(':checked');
		if (!frontendEnabled) {
			return;
		}
		var blacklistEnabled = $('#frontend_ip_blacklist_enabled').is(':checked');
		$('#frontend_ip_blacklist').prop('disabled', !blacklistEnabled);
		$('#frontend_ip_blacklist_wrapper').css('opacity', blacklistEnabled ? '1' : '0.5');
	}

	function togglePostLoggingExcludeAdmin() {
		var loggingEnabled = $('input[name="frontend_post_logging_enabled"]').is(':checked');
		$('input[name="frontend_post_logging_exclude_admin"]').prop('disabled', !loggingEnabled);
		$('input[name="frontend_post_logging_exclude_admin"]').closest('div').css('opacity', loggingEnabled ? '1' : '0.5');
	}

	$('#frontend_enabled').on('change', toggleFrontendOptions);
	$('#frontend_country_restriction_enabled').on('change', toggleFrontendCountryRestriction);
	$('#frontend_ip_blacklist_enabled').on('change', toggleFrontendIpBlacklist);
	$('input[name="frontend_post_logging_enabled"]').on('change', togglePostLoggingExcludeAdmin);
	toggleFrontendOptions();
	togglePostLoggingExcludeAdmin();

	// 公開ページ保護関連の表示切替
	var frontendEnabledCheckbox = document.getElementById('frontend_enabled');
	var individualCheckbox = document.getElementById('frontend_protect_individual_checkbox');
	var individualWrapper = document.getElementById('frontend_protect_individual_wrapper');
	var targetsRow = document.getElementById('frontend_protect_targets_row');
	var operationsRow = document.getElementById('frontend_protect_operations_row');

	if (individualCheckbox && individualWrapper) {
		individualCheckbox.addEventListener('change', function() {
			individualWrapper.style.display = this.checked ? '' : 'none';
		});
	}

	function toggleFrontendProtectRows() {
		if (!frontendEnabledCheckbox || !targetsRow || !operationsRow) return;
		var enabled = frontendEnabledCheckbox.checked;
		var targetsInputs = targetsRow.querySelectorAll('input[type="checkbox"]');
		var operationsInputs = operationsRow.querySelectorAll('input[type="checkbox"]');
		targetsInputs.forEach(function(input) { input.disabled = !enabled; });
		operationsInputs.forEach(function(input) { input.disabled = !enabled; });
		targetsRow.style.opacity = enabled ? '' : '0.5';
		operationsRow.style.opacity = enabled ? '' : '0.5';
	}

	if (frontendEnabledCheckbox) {
		frontendEnabledCheckbox.addEventListener('change', toggleFrontendProtectRows);
		toggleFrontendProtectRows();
	}

	// 現在のIPを許可リストに追加（共通関数）
	function addCurrentIpToTextarea($textarea, btn) {
		var currentValue = $textarea.val().trim();
		var lines = currentValue ? currentValue.split('\n') : [];
		var exists = lines.some(function(line) {
			var ipPart = line.split('#')[0].trim();
			return ipPart === currentIp;
		});

		if (exists) {
			alert(i18n.alreadyRegistered);
			return;
		}

		var today = new Date();
		var dateStr = today.getFullYear() + '-' +
			String(today.getMonth() + 1).padStart(2, '0') + '-' +
			String(today.getDate()).padStart(2, '0');
		var ipWithComment = currentIp + ' # 現在IP追加日: ' + dateStr;

		if (currentValue) {
			$textarea.val(currentValue + '\n' + ipWithComment);
		} else {
			$textarea.val(ipWithComment);
		}

		formChanged = true;

		var originalText = btn.text();
		btn.text(i18n.added);
		btn.prop('disabled', true);
		setTimeout(function() {
			btn.text(originalText);
			btn.prop('disabled', false);
		}, 2000);

		checkDuplicateIps();
	}

	$('#add-current-ip').on('click', function() {
		addCurrentIpToTextarea($('#ip_whitelist'), $(this));
	});

	$('#add-current-ip-backend').on('click', function() {
		addCurrentIpToTextarea($('#backend_ip_whitelist'), $(this));
	});

	$('#add-current-ip-admin').on('click', function() {
		addCurrentIpToTextarea($('#admin_ip_list'), $(this));
	});

	// 緊急アクセスURL関連
	$('#copy-emergency-url').on('click', function() {
		var urlText = $('#emergency-url-text');
		urlText.select();
		document.execCommand('copy');
		var btn = $(this);
		var originalText = btn.text();
		btn.text(i18n.copied);
		setTimeout(function() {
			btn.text(originalText);
		}, 2000);
	});

	$('#generate-emergency-url, #regenerate-emergency-url').on('click', function() {
		if (formChanged) {
			alert(i18n.unsavedChanges);
			return;
		}
		var isRegenerate = $(this).attr('id') === 'regenerate-emergency-url';
		if (isRegenerate) {
			if (!confirm(i18n.confirmRegenerate)) {
				return;
			}
		}
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tbipac_generate_emergency_url',
				tbipac_emergency_url_nonce: $('input[name="tbipac_emergency_url_nonce"]').val()
			},
			success: function(response) {
				if (response.success) {
					var currentUrl = window.location.href.split('?')[0];
					var params = new URLSearchParams(window.location.search);
					params.set('show_emergency_url', '1');
					window.location.href = currentUrl + '?' + params.toString() + '#emergency-url-section';
				} else {
					alert(response.data.message || TB_MSG.generalError);
				}
			},
			error: function() {
				alert(TB_MSG.communicationError);
			}
		});
	});

	$('#revoke-emergency-url').on('click', function() {
		if (formChanged) {
			alert(i18n.unsavedChanges);
			return;
		}
		if (!confirm(i18n.confirmRevoke)) {
			return;
		}
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tbipac_revoke_emergency_url',
				tbipac_emergency_url_nonce: $('input[name="tbipac_emergency_url_nonce"]').val()
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || TB_MSG.generalError);
				}
			},
			error: function() {
				alert(TB_MSG.communicationError);
			}
		});
	});

	$('#send-emergency-url-email').on('click', function() {
		var email = $('#emergency-url-email').val();
		if (!email) {
			alert(i18n.enterEmail);
			return;
		}
		var btn = $(this);
		btn.prop('disabled', true);
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tbipac_send_emergency_url_email',
				email: email,
				tbipac_emergency_url_nonce: $('input[name="tbipac_emergency_url_nonce"]').val()
			},
			success: function(response) {
				btn.prop('disabled', false);
				if (response.success) {
					alert(TB_MSG.emailSent);
				} else {
					alert(response.data.message || i18n.emailSendFailed);
				}
			},
			error: function() {
				btn.prop('disabled', false);
				alert(TB_MSG.communicationError);
			}
		});
	});

	$('#show-emergency-url').on('click', function() {
		$('#emergency-url-issued').hide();
		$('#emergency-url-display').show();
	});

	$('#resend-emergency-url-email').on('click', function() {
		var btn = $(this);
		btn.prop('disabled', true);
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tbipac_send_emergency_url_email',
				email: adminEmail,
				tbipac_emergency_url_nonce: $('input[name="tbipac_emergency_url_nonce"]').val()
			},
			success: function(response) {
				btn.prop('disabled', false);
				if (response.success) {
					alert(TB_MSG.emailSent);
				} else {
					alert(response.data.message || i18n.emailSendFailed);
				}
			},
			error: function() {
				btn.prop('disabled', false);
				alert(TB_MSG.communicationError);
			}
		});
	});

	// AJAXリセット処理
	function doResetAjax(e) {
		var confirmed = confirm(i18n.confirmReset);
		if (!confirmed) {
			return;
		}

		var $btn = $(e.target);
		var originalText = $btn.text();
		$btn.prop('disabled', true).text(i18n.applying);
		$btn.after('<span class="spinner is-active" style="float: none; margin: 4px 0 0 5px;"></span>');

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tbipac_ip_block_reset',
				tbipac_ip_block_reset_nonce: $('input[name="tbipac_ip_block_reset_nonce"]').val()
			},
			success: function(response) {
				$btn.prop('disabled', false).text(originalText).next('.spinner').remove();
				if (response.success) {
					showMessage(response.data.message, 'success');
					var d = response.data.defaults;
					$('#ip_whitelist').val(d.ip_whitelist);
					$('#ip_blacklist').val(d.ip_blacklist);
					$('#backend_enabled').prop('checked', d.backend_enabled == 1);
					$('#backend_protect_xmlrpc').prop('checked', d.backend_protect_xmlrpc == 1);
					$('#backend_protect_rest_api').prop('checked', d.backend_protect_rest_api == 1);
					$('#hide_user_info').prop('checked', d.hide_user_info == 1).trigger('change');
					$('#admin_ip_enabled').prop('checked', d.admin_ip_enabled == 1);
					$('input.admin-ip-role').each(function() {
						$(this).prop('checked', (d.admin_ip_roles || []).indexOf($(this).val()) !== -1);
					});
					$('#admin_ip_country_restriction_enabled').prop('checked', d.admin_ip_country_restriction_enabled == 1);
					$('#admin_ip_countries').val(d.admin_ip_countries);
					$('#admin_ip_list_enabled').prop('checked', d.admin_ip_list_enabled == 1);
					$('#admin_ip_list').val(d.admin_ip_list);
					$('#admin_ip_enabled').trigger('change');
					$('#backend_country_restriction_enabled').prop('checked', d.backend_country_restriction_enabled == 1);
					$('#backend_countries').val(d.backend_countries);
					$('#backend_ip_whitelist_enabled').prop('checked', d.backend_ip_whitelist_enabled == 1);
					$('#backend_ip_whitelist').val(d.backend_ip_whitelist);
					$('#frontend_enabled').prop('checked', d.frontend_enabled == 1);
					$('#frontend_country_restriction_enabled').prop('checked', d.frontend_country_restriction_enabled == 1);
					$('#frontend_countries').val(d.frontend_countries);
					$('#frontend_ip_blacklist_enabled').prop('checked', d.frontend_ip_blacklist_enabled == 1);
					$('#frontend_ip_blacklist').val(d.frontend_ip_blacklist);
					$('#block_response_code').val(d.block_response_code);
					$('#block_message').val(d.block_message);
					$('#ip_detection_method').val(d.ip_detection_method);
					$('input[name="frontend_post_logging_enabled"]').prop('checked', d.frontend_post_logging_enabled == 1);
					$('input[name="frontend_post_logging_exclude_admin"]').prop('checked', d.frontend_post_logging_exclude_admin == 1);
					var targets = d.frontend_protect_targets || [];
					var isIndividual = targets.indexOf('individual') !== -1;
					$('#frontend_protect_individual_checkbox').prop('checked', isIndividual);
					$('#frontend_protect_individual_wrapper').toggle(isIndividual);
					$('.frontend-protect-individual').prop('checked', false);
					$('.frontend-protect-operation').each(function() {
						var val = $(this).val();
						$(this).prop('checked', targets.indexOf(val) !== -1);
					});
					toggleBackendCountryRestriction();
					toggleBackendIpWhitelist();
					toggleBackendOptions();
					toggleFrontendCountryRestriction();
					toggleFrontendIpBlacklist();
					toggleFrontendOptions();
					toggleFrontendProtectRows();
					togglePostLoggingExcludeAdmin();
					checkDuplicateIps();
					clearFieldErrors();
					formChanged = false;
				} else {
					$btn.prop('disabled', false).text(originalText).next('.spinner').remove();
					showMessage(response.data.message || i18n.resetFailed, 'error');
				}
			},
			error: function() {
				$btn.prop('disabled', false).text(originalText).next('.spinner').remove();
				showMessage(TB_MSG.communicationError, 'error');
			}
		});
	}

	$('#trustbrain-ip-access-control-reset-button').on('click', doResetAjax);
	$('#trustbrain-ip-access-control-reset-nav-button').on('click', doResetAjax);

	// セクションジャンプ時のスクロール位置調整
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

	function showMessage(message, type) {
		var $msgArea = $('#trustbrain-ip-access-control-message-area');
		var $notice = $('<div class="notice is-dismissible" style="margin: 0 0 10px 0;"><p></p></div>');
		$notice.addClass('notice-' + (type === 'success' ? 'success' : 'error'));
		$notice.find('p').text(message);
		$msgArea.empty().append($notice);
		if (type === 'success') {
			setTimeout(function() {
				$msgArea.find('.notice').fadeOut(300, function() {
					$(this).remove();
				});
			}, 3000);
		}
	}

	function checkDuplicateIps() {
		function extractIp(line) {
			return line.split('#')[0].trim();
		}
		var whitelist = $('#ip_whitelist').val().split('\n').map(extractIp).filter(function(ip) { return ip !== ''; });
		var blacklist = $('#ip_blacklist').val().split('\n').map(extractIp).filter(function(ip) { return ip !== ''; });
		var duplicates = whitelist.filter(function(ip) { return blacklist.indexOf(ip) !== -1; });
		var $warning = $('#ip-duplicate-warning');
		if (duplicates.length > 0) {
			$warning.html('<strong>' + i18n.warning + '</strong> ' + i18n.duplicateIps + ' ' + duplicates.join(', ')).show();
		} else {
			$warning.hide();
		}
	}

	checkDuplicateIps();

	// リアルタイム重複チェック (入力中にも検出)
	$('#ip_whitelist, #ip_blacklist').on('input change', checkDuplicateIps);

	// 追加保護 (XML-RPC / REST API) の警告表示制御
	function updateBackendProtectionWarning() {
		var backendEnabled = $('#backend_enabled').is(':checked');
		var countryEnabled = $('#backend_country_restriction_enabled').is(':checked');
		var ipEnabled = $('#backend_ip_whitelist_enabled').is(':checked');
		var xmlrpcEnabled = $('#backend_protect_xmlrpc').is(':checked');
		var restApiEnabled = $('#backend_protect_rest_api').is(':checked');
		// チェックボックス ON かつ値が空でない場合のみ実質的な保護がある
		var countryHasValue = countryEnabled && $.trim($('#backend_countries').val()) !== '';
		var ipHasValue = ipEnabled && $.trim($('#backend_ip_whitelist').val()) !== '';
		var hasExtension = xmlrpcEnabled || restApiEnabled;
		var hasProtection = countryHasValue || ipHasValue;
		if (backendEnabled && hasExtension && !hasProtection) {
			$('#backend-protection-warning').show();
		} else {
			$('#backend-protection-warning').hide();
		}
	}
	$('#backend_enabled, #backend_country_restriction_enabled, #backend_ip_whitelist_enabled, #backend_protect_xmlrpc, #backend_protect_rest_api').on('change', updateBackendProtectionWarning);
	$('#backend_countries, #backend_ip_whitelist').on('input change', updateBackendProtectionWarning);
	updateBackendProtectionWarning();

	// 「IP 制限」が国コード指定より優先される旨の情報メッセージ表示制御
	function updateBackendCountryPriorityInfo() {
		var backendEnabled = $('#backend_enabled').is(':checked');
		var countryEnabled = $('#backend_country_restriction_enabled').is(':checked');
		var ipEnabled = $('#backend_ip_whitelist_enabled').is(':checked');
		if (backendEnabled && countryEnabled && ipEnabled) {
			$('#backend-country-priority-info').show();
		} else {
			$('#backend-country-priority-info').hide();
		}
	}
	$('#backend_enabled, #backend_country_restriction_enabled, #backend_ip_whitelist_enabled').on('change', updateBackendCountryPriorityInfo);
	updateBackendCountryPriorityInfo();

	// 「ユーザー情報の保護」が無効な時だけ、REST API 保護の下に案内を表示
	function updateRestApiUserInfoNote() {
		$('#backend-rest-api-user-info-note').toggle(!$('#hide_user_info').is(':checked'));
	}
	$('#hide_user_info').on('change', updateRestApiUserInfoNote);
	updateRestApiUserInfoNote();

	// 管理者のアクセス制限: 有効化・国コード・IP 制限の連動
	function toggleAdminIpOptions() {
		var enabled = $('#admin_ip_enabled').is(':checked');
		var countryEnabled = $('#admin_ip_country_restriction_enabled').is(':checked');
		var listEnabled = $('#admin_ip_list_enabled').is(':checked');
		$('#admin_ip_roles_wrapper input, #admin_ip_country_restriction_enabled, #admin_ip_list_enabled').prop('disabled', !enabled);
		$('#admin_ip_roles_wrapper, #admin_ip_country_restriction_enabled, #admin_ip_list_enabled').closest('tr').css('opacity', enabled ? '1' : '0.5');
		$('#admin_ip_countries').prop('disabled', !enabled || !countryEnabled);
		$('#admin_ip_countries_wrapper').css('opacity', enabled && countryEnabled ? '1' : '0.5');
		$('#admin_ip_list, #add-current-ip-admin').prop('disabled', !enabled || !listEnabled);
		$('#admin_ip_list_wrapper').css('opacity', enabled && listEnabled ? '1' : '0.5');
		$('#admin-ip-country-priority-info').toggle(enabled && countryEnabled && listEnabled);
	}
	$('#admin_ip_enabled, #admin_ip_country_restriction_enabled, #admin_ip_list_enabled').on('change', toggleAdminIpOptions);
	toggleAdminIpOptions();

	// 管理者のアクセス制限: サイト設定等を操作できるのに選ばれていないロールを警告
	function updateAdminIpRoleWarning() {
		var labels = [];
		$('input.admin-ip-role').each(function() {
			if ($(this).data('strong') == 1 && !$(this).is(':checked')) {
				labels.push($(this).data('label'));
			}
		});
		$('#admin-ip-role-warning-list').text(labels.join(', '));
		$('#admin-ip-role-warning').toggle($('#admin_ip_enabled').is(':checked') && labels.length > 0);
	}
	$(document).on('change', 'input.admin-ip-role, #admin_ip_enabled', updateAdminIpRoleWarning);
	updateAdminIpRoleWarning();

	// 公開ページアクセス制限の警告表示制御 (制限対象をページ毎に指定する / 操作系3項目)
	function updateFrontendProtectionWarnings() {
		var frontendEnabled = $('#frontend_enabled').is(':checked');
		var countryEnabled = $('#frontend_country_restriction_enabled').is(':checked');
		var ipEnabled = $('#frontend_ip_blacklist_enabled').is(':checked');
		// チェックボックス ON かつ値が空でない場合のみ実質的な保護がある
		var countryHasValue = countryEnabled && $.trim($('#frontend_countries').val()) !== '';
		var ipHasValue = ipEnabled && $.trim($('#frontend_ip_blacklist').val()) !== '';
		var hasProtection = countryHasValue || ipHasValue;

		// 警告1: 「制限対象をページ毎に指定する」
		var individualSelected = $('#frontend_protect_individual_checkbox').is(':checked');
		if (frontendEnabled && individualSelected && !hasProtection) {
			$('#frontend-protection-individual-warning').show();
		} else {
			$('#frontend-protection-individual-warning').hide();
		}

		// 警告2: 「コメント投稿 / トラックバック / oEmbed」グループ
		var hasOperationTarget = false;
		$('input.frontend-protect-operation').each(function() {
			if ($(this).is(':checked')) {
				hasOperationTarget = true;
				return false;
			}
		});
		if (frontendEnabled && hasOperationTarget && !hasProtection) {
			$('#frontend-protection-operations-warning').show();
		} else {
			$('#frontend-protection-operations-warning').hide();
		}
	}
	$('#frontend_enabled, #frontend_country_restriction_enabled, #frontend_ip_blacklist_enabled, #frontend_protect_individual_checkbox').on('change', updateFrontendProtectionWarnings);
	$(document).on('change', 'input.frontend-protect-operation', updateFrontendProtectionWarnings);
	$('#frontend_countries, #frontend_ip_blacklist').on('input change', updateFrontendProtectionWarnings);
	updateFrontendProtectionWarnings();

	function clearFieldErrors() {
		$('.trustbrain-ip-access-control-field-error').remove();
		$('.trustbrain-ip-access-control-error-field').removeClass('trustbrain-ip-access-control-error-field');
	}

	function showFieldError(fieldId, invalidValues, errorMessage) {
		var $field = $('#' + fieldId);
		if ($field.length === 0) return;

		$field.addClass('trustbrain-ip-access-control-error-field');
		var errorHtml = '<div class="trustbrain-ip-access-control-field-error" style="color: #d63638; margin-top: 5px; padding: 8px 10px; background: #fcf0f1; border-left: 4px solid #d63638;">';
		errorHtml += '<strong>' + errorMessage + '</strong><br>';
		errorHtml += i18n.invalidInputs + ' ';
		errorHtml += invalidValues.map(function(v) {
			var escaped = String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
			return '&quot;' + escaped + '&quot;';
		}).join(', ');
		errorHtml += '</div>';
		$field.after(errorHtml);
	}

	function handleValidationErrors(errors) {
		clearFieldErrors();

		var errorMessages = {
			'invalid_ip': i18n.errInvalidIp,
			'invalid_ip_or_asn': i18n.errInvalidIpOrAsn,
			'invalid_country_code': i18n.errInvalidCountryCode
		};

		var firstErrorField = null;
		for (var field in errors) {
			if (errors.hasOwnProperty(field)) {
				var errorData = errors[field];
				var errorType = errorData.type || '';
				var invalidValues = errorData.values || errorData;
				var errorMessage = errorMessages[errorType] || i18n.errInvalidInput;
				showFieldError(field, invalidValues, errorMessage);
				if (!firstErrorField) {
					firstErrorField = field;
				}
			}
		}

		if (firstErrorField) {
			var $firstField = $('#' + firstErrorField);
			if ($firstField.length) {
				var navHeight = $('#tb-section-nav').outerHeight() || 0;
				var adminBarHeight = $('#wpadminbar').outerHeight() || 32;
				var offset = $firstField.offset().top - navHeight - adminBarHeight - 20;
				$('html, body').animate({ scrollTop: offset }, 300);
				$firstField.focus();
			}
		}
	}

	// AJAX保存処理
	$('#trustbrain-ip-access-control-settings-form').on('submit', function(e) {
		e.preventDefault();

		var $form = $(this);
		var $submitBtn = $form.find('input[type="submit"], button[type="submit"]');
		var $navSubmitBtn = $('#trustbrain-ip-access-control-save-nav-button');
		var originalText = $submitBtn.val() || $submitBtn.text();

		$submitBtn.prop('disabled', true).val(i18n.saving);
		$navSubmitBtn.prop('disabled', true).text(i18n.saving);

		var $disabledFields = $form.find(':disabled');
		$disabledFields.prop('disabled', false);

		var formData = $form.serialize();
		formData += '&action=tbipac_ip_block_save';

		$disabledFields.prop('disabled', true);

		clearFieldErrors();

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: formData,
			success: function(response) {
				if (response.success) {
					showMessage(response.data.message, 'success');
					if (response.data.ip_whitelist !== undefined) {
						$('#ip_whitelist').val(response.data.ip_whitelist);
					}
					if (response.data.ip_blacklist !== undefined) {
						$('#ip_blacklist').val(response.data.ip_blacklist);
					}
					if (response.data.frontend_ip_blacklist !== undefined) {
						$('#frontend_ip_blacklist').val(response.data.frontend_ip_blacklist);
					}
					if (response.data.backend_ip_whitelist !== undefined) {
						$('#backend_ip_whitelist').val(response.data.backend_ip_whitelist);
					}
					if (response.data.admin_ip_list !== undefined) {
						$('#admin_ip_list').val(response.data.admin_ip_list);
					}
					checkDuplicateIps();
					formChanged = false;
				} else {
					if (response.data.validation_errors) {
						handleValidationErrors(response.data.validation_errors);
					}
					showMessage(response.data.message || i18n.saveFailed, 'error');
				}
			},
			error: function() {
				showMessage(TB_MSG.communicationError, 'error');
			},
			complete: function() {
				$submitBtn.prop('disabled', false).val(originalText);
				$navSubmitBtn.prop('disabled', false).text(i18n.saveChanges);
			}
		});
	});

	$('#trustbrain-ip-access-control-save-nav-button').on('click', function(e) {
		e.preventDefault();
		$('#trustbrain-ip-access-control-settings-form').submit();
	});

	$('#trustbrain-ip-access-control-export-form').on('submit', function(e) {
		if (formChanged) {
			if (!confirm(i18n.confirmExport)) {
				e.preventDefault();
				return;
			}
		}
		// オーバーレイ表示（ファイルダウンロード処理中）
		if ($('.tb-ipac-loading-overlay').length === 0) {
			$('body').append('<div class="tb-ipac-loading-overlay"><span class="spinner is-active"></span></div>');
		}
		// ファイルダウンロード完了は JS から検知できないため、3 秒後に自動で非表示
		setTimeout(function() {
			$('.tb-ipac-loading-overlay').remove();
		}, 3000);
	});

	$(window).on('beforeunload', function(e) {
		if (formChanged) {
			e.preventDefault();
			return i18n.unsavedLeaving;
		}
	});

	$('#trustbrain-ip-access-control-settings-form').on('submit', function() {
		formChanged = false;
	});

	// IP検出方法変更時の動的プレビュー
	$('#ip_detection_method').on('change', function() {
		var method = $(this).val();
		var $previewIp = $('#ip-detection-preview-ip');
		var $previewCountry = $('#ip-detection-preview-country');
		var $loading = $('#ip-detection-preview-loading');

		$loading.show();
		$previewIp.css('opacity', '0.5');
		$previewCountry.css('opacity', '0.5');

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tbipac_preview_detected_ip',
				method: method,
				nonce: $('input[name="tbipac_ip_block_nonce"]').val()
			},
			success: function(response) {
				$loading.hide();
				$previewIp.css('opacity', '1');
				$previewCountry.css('opacity', '1');

				if (response.success) {
					$previewIp.text(response.data.ip || 'N/A');
					if (response.data.country_code) {
						$previewCountry.text('(' + response.data.country_code + ')');
					} else {
						$previewCountry.text('');
					}
				} else {
					$previewIp.text(i18n.error);
					$previewCountry.text('');
				}
			},
			error: function() {
				$loading.hide();
				$previewIp.css('opacity', '1').text(i18n.error);
				$previewCountry.css('opacity', '1').text('');
			}
		});
	});

	// 緊急バイパス解除ボタン
	$('#clear-emergency-bypass').on('click', function() {
		if (!confirm(i18n.confirmClearBypass)) {
			return;
		}
		var btn = $(this);
		btn.prop('disabled', true).text(i18n.clearing);
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tbipac_clear_emergency_bypass',
				tbipac_emergency_url_nonce: $('input[name="tbipac_emergency_url_nonce"]').val()
			},
			success: function(response) {
				if (response.success) {
					var url = new URL(window.location.href);
					url.searchParams.delete('emergency_token');
					window.location.href = url.toString();
				} else {
					btn.prop('disabled', false).text(i18n.clear);
					alert(response.data.message || TB_MSG.generalError);
				}
			},
			error: function(xhr) {
				if (xhr.status === 403) {
					alert(i18n.bypassClearedBlocked);
					var url = new URL(window.location.href);
					url.searchParams.delete('emergency_token');
					window.location.href = url.toString();
				} else {
					btn.prop('disabled', false).text(i18n.clear);
					alert(TB_MSG.communicationError);
				}
			}
		});
	});
});
