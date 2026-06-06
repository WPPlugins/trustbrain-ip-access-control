/* global tbipacAnalysis, Chart */
(function() {
	var data = tbipacAnalysis;
	var chartInstances = [];

	function destroyAll() {
		chartInstances.forEach(function(c) { c.destroy(); });
		chartInstances = [];
	}

	function drawBlockTrendChart() {
		var ctx = document.getElementById('block-trend-chart');
		if (!ctx || !data.accessTrend || !data.accessTrend.length) return;
		var chart = new Chart(ctx, {
			type: 'line',
			data: {
				labels: data.accessTrend.map(function(t) { return t.label; }),
				datasets: [{
					label: data.i18n.blockCount,
					data: data.accessTrend.map(function(t) { return t.count; }),
					borderColor: '#dc3232',
					backgroundColor: 'rgba(220, 50, 50, 0.1)',
					borderWidth: 2,
					pointRadius: 4,
					fill: true,
					tension: 0.1
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: { legend: { position: 'top' } },
				scales: {
					y: { beginAtZero: true }
				}
			}
		});
		chartInstances.push(chart);
	}

	function drawDoughnutChart(canvasId, items) {
		var ctx = document.getElementById(canvasId);
		if (!ctx || !items || !items.length) return;
		var chart = new Chart(ctx, {
			type: 'doughnut',
			data: {
				labels: items.map(function(i) { return i.label; }),
				datasets: [{
					data: items.map(function(i) { return i.count; }),
					borderWidth: 1
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				cutout: '30%',
				plugins: {
					legend: { position: 'right' }
				}
			}
		});
		chartInstances.push(chart);
	}

	function drawCharts() {
		destroyAll();
		drawBlockTrendChart();
		drawDoughnutChart('country-pie-chart', data.countryStats);
		drawDoughnutChart('access-target-pie-chart', data.accessTargetStats);
		drawDoughnutChart('hourly-pie-chart', data.hourlyStats);
		drawDoughnutChart('weekday-pie-chart', data.weekdayStats);
	}

	// 初期描画
	drawCharts();

	// 固定ナビのスムーズスクロール
	document.querySelectorAll('#tb-section-nav a[href^="#"]').forEach(function(anchor) {
		anchor.addEventListener('click', function(e) {
			e.preventDefault();
			var target = document.querySelector(this.getAttribute('href'));
			if (target) {
				var navHeight = document.getElementById('tb-section-nav').offsetHeight;
				var adminBarHeight = document.getElementById('wpadminbar') ? document.getElementById('wpadminbar').offsetHeight : 0;
				var offset = target.getBoundingClientRect().top + window.pageYOffset - navHeight - adminBarHeight - 10;
				window.scrollTo({
					top: offset,
					behavior: 'smooth'
				});
			}
		});
	});
})();
