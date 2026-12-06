<?php
/**
 * ویوی جدول زمان‌بندی روزانه کودکان (۷ تا ۱۱ سال) - نسخه پایدار ۱.۴.۱
 * تقویم ۱۸ ساعته (۰۶:۰۰ تا ۲۴:۰۰)، فشرده‌سازی موبایل، دکمه شناور FAB، پاپ‌آپ دوگانه کودکانه و معماری Pure SPA
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id = get_current_user_id();

$now_ts   = current_time( 'timestamp' );
$nav_days = array();
$offsets  = array( -3, -2, -1, 0, 1 );

$persian_day_names = array(
	'Sat' => 'شنبه', 'Sun' => 'یکشنبه', 'Mon' => 'دوشنبه',
	'Tue' => 'سه‌شنبه', 'Wed' => 'چهارشنبه', 'Thu' => 'پنج‌شنبه', 'Fri' => 'جمعه'
);

foreach ( $offsets as $off ) {
	$ts       = strtotime( "{$off} days", $now_ts );
	$d_str    = date( 'Y-m-d', $ts );
	$d_short  = date( 'D', $ts );
	$fa_dname = isset( $persian_day_names[ $d_short ] ) ? $persian_day_names[ $d_short ] : $d_short;

	$j_label = '';
	if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
		list( $jy, $jm, $jd ) = FMS_Admin::gregorian_to_jalali( (int) date( 'Y', $ts ), (int) date( 'm', $ts ), (int) date( 'd', $ts ) );
		$j_label = " ({$jm}/{$jd})";
	}

	$short_btn_title = '';
	$full_header_title = '';

	if ( 0 === $off ) {
		$short_btn_title   = 'امروز';
		$full_header_title = "🌟 امروز {$fa_dname}{$j_label}";
	} elseif ( -1 === $off ) {
		$short_btn_title   = 'دیروز';
		$full_header_title = "دیروز {$fa_dname}{$j_label}";
	} elseif ( -2 === $off ) {
		$short_btn_title   = 'پریروز';
		$full_header_title = "پریروز {$fa_dname}{$j_label}";
	} elseif ( -3 === $off ) {
		$short_btn_title   = '۳ روز قبل';
		$full_header_title = "۳ روز قبل {$fa_dname}{$j_label}";
	} elseif ( 1 === $off ) {
		$short_btn_title   = 'فردا';
		$full_header_title = "🛸 فردا {$fa_dname}{$j_label}";
	}

	$nav_days[] = array(
		'date'         => $d_str,
		'short_label'  => $short_btn_title,
		'full_header'  => $full_header_title,
		'is_today'     => ( 0 === $off ),
	);
}

$default_header = $nav_days[3]['full_header'];
?>

<div id="fms-kid-schedule-module" style="display:flex; flex-direction:column; gap:10px; direction:rtl; color:#1e293b; font-family:inherit; position:relative;">
	<input type="hidden" id="fms_kid_sch_active_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
	<input type="hidden" id="fms_kid_sch_nonce" value="<?php echo wp_create_nonce( 'fms_schedule_nonce' ); ?>">

	<!-- ۱. نوار فشرده ۵ روزه تلگرافی و شناور در اسکرول (Sticky Header کودکانه) -->
	<div style="position:sticky; top:0; z-index:35; background:rgba(255,255,255,0.95); backdrop-filter:blur(8px); border-radius:12px; padding:6px 8px; border:1.5px solid #cbd5e1; display:flex; justify-content:space-between; align-items:center; gap:4px; box-shadow:0 4px 10px rgba(0,0,0,0.05);" id="fms-kid-date-selector-btns">
		<?php foreach ( $nav_days as $nd ) : ?>
			<button type="button" 
			        class="fms-kid-date-btn <?php echo $nd['is_today'] ? 'active' : ''; ?>"
			        data-date="<?php echo esc_attr( $nd['date'] ); ?>"
			        data-header="<?php echo esc_attr( $nd['full_header'] ); ?>"
			        onclick="fmsKidSetDate('<?php echo esc_js( $nd['date'] ); ?>', this)" 
			        style="flex:1; padding:8px 2px; border-radius:8px; font-size:12px; font-weight:bold; cursor:pointer; text-align:center; transition:all 0.15s; <?php echo $nd['is_today'] ? 'background:#0284c7; color:#ffffff; border:none; box-shadow:0 2px 4px rgba(2,132,199,0.3);' : 'background:#f8fafc; color:#64748b; border:1px solid #e2e8f0;'; ?>">
				<?php echo esc_html( $nd['short_label'] ); ?>
			</button>
		<?php endforeach; ?>
	</div>

	<!-- ۲. ماتریس ۱۸ ساعته تقویم با چیدمان یکپارچه -->
	<div class="fms-timeline-container" style="background:#ffffff; border:1.5px solid #cbd5e1; border-radius:14px; overflow:hidden;">
		
		<!-- هدر یکپارچه روز فعال -->
		<div style="background:#0f172a; color:#ffffff; padding:10px 14px; display:flex; justify-content:space-between; align-items:center;">
			<span id="fms_kid_active_day_display" style="font-size:13px; font-weight:bold; color:#f8fafc;">
				<?php echo esc_html( $default_header ); ?>
			</span>
			<span style="font-size:11px; color:#94a3b8;">خط زمان روزانه من</span>
		</div>

		<!-- اسکلت ۷۲ اسلاتی ثابت در DOM -->
		<div id="fms-kid-matrix-track" style="display:flex; flex-direction:column; position:relative;">
			<?php 
			for ( $h = 6; $h < 24; $h++ ) {
				for ( $m = 0; $m < 60; $m += 15 ) {
					$time_label = sprintf( '%02d:%02d', $h, $m );
					$slot_id = 'kid_slot_' . sprintf( '%02d_%02d', $h, $m );

					$slot_grp = 'morning';
					if ( $h >= 12 && $h < 17 ) $slot_grp = 'afternoon';
					elseif ( $h >= 17 && $h < 21 ) $slot_grp = 'evening';
					elseif ( $h >= 21 ) $slot_grp = 'night';

					$bg_col = '#ffffff';
					if ( 'morning' === $slot_grp ) $bg_col = ( 0 === $m ) ? '#f0f9ff' : '#ffffff';
					elseif ( 'afternoon' === $slot_grp ) $bg_col = ( 0 === $m ) ? '#fefce8' : '#ffffff';
					elseif ( 'evening' === $slot_grp ) $bg_col = ( 0 === $m ) ? '#fff7ed' : '#ffffff';
					elseif ( 'night' === $slot_grp ) $bg_col = ( 0 === $m ) ? '#f8fafc' : '#ffffff';

					$border_bottom = ( 45 === $m ) ? '1.5px solid #cbd5e1' : '1px dashed #f1f5f9';
			?>
					<div id="kid_row_<?php echo sprintf( '%02d_%02d', $h, $m ); ?>" class="fms-slot-row" data-time="<?php echo esc_attr( $time_label ); ?>" style="display:grid; grid-template-columns:58px 1fr; border-bottom:<?php echo $border_bottom; ?>; background:<?php echo esc_attr( $bg_col ); ?>; height:36px; box-sizing:border-box; align-items:stretch; position:relative; overflow:visible;">
						<div class="fms-time-ruler-col" style="padding:0 4px; font-size:11px; font-weight:<?php echo ( 0 === $m ) ? 'bold' : 'normal'; ?>; color:<?php echo ( 0 === $m ) ? '#0f172a' : '#94a3b8'; ?>; border-left:1px solid #e2e8f0; display:flex; align-items:center; justify-content:center; direction:ltr; user-select:none; z-index:2;">
							<?php echo esc_html( $time_label ); ?>
						</div>
						<div id="<?php echo esc_attr( $slot_id ); ?>" class="fms-slot-cell" style="padding:0 6px; position:relative; height:100%; display:flex; align-items:center; gap:6px; box-sizing:border-box; overflow:visible;">
							<div class="fms-empty-placeholder" onclick="fmsKidOpenTapModal('<?php echo esc_js( $time_label ); ?>')" style="width:100%; height:26px; border-radius:6px; cursor:pointer; display:flex; align-items:center; padding:0 6px;">
								<span style="font-size:10px; color:#cbd5e1; font-style:italic;">+ خالی (لمس برای ثبت)</span>
							</div>
						</div>
					</div>
			<?php 
				}
			} 
			?>
		</div>
	</div>

	<!-- ۳. راهنمای بصری رنگ‌های وضعیت در پاورقی -->
	<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:10px 14px; margin-top:4px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; font-size:10.5px; font-weight:bold; color:#475569;">
		<span style="display:flex; align-items:center; gap:4px;"><span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:#475569;"></span> رویداد روتین</span>
		<span style="display:flex; align-items:center; gap:4px;"><span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:#94a3b8;"></span> رویداد امروز</span>
		<span style="display:flex; align-items:center; gap:4px;"><span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:#f59e0b;"></span> کار داوطلبانه</span>
		<span style="display:flex; align-items:center; gap:4px;"><span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:#0284c7;"></span> وظیفه پایه</span>
		<span style="display:flex; align-items:center; gap:4px;"><span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:#10b981;"></span> ارزش‌آفرین</span>
	</div>

	<!-- ۴. دکمه شناور ارگونومیک (FAB) با تم شاداب کودکانه -->
	<button type="button" 
	        onclick="fmsKidOpenTapModal('08:00')" 
	        title="ثبت ماجراجویی جدید"
	        style="position:fixed; bottom:24px; left:20px; z-index:40; width:50px; height:50px; border-radius:50%; background:#0284c7; color:#ffffff; border:none; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:bold; cursor:pointer; box-shadow:0 6px 16px rgba(2,132,199,0.4); transition:transform 0.15s;">
		➕
	</button>
</div>

<script>
var fmsKidScheduleLoadedItems = {};
var fmsKidOccupiedSlotsMap = {};

function fmsKidSetDate(dateStr, btn) {
	document.getElementById('fms_kid_sch_active_date').value = dateStr;
	
	var headerTitle = btn.getAttribute('data-header') || '';
	var headerEl = document.getElementById('fms_kid_active_day_display');
	if (headerEl && headerTitle) {
		headerEl.innerText = headerTitle;
	}

	document.querySelectorAll('#fms-kid-date-selector-btns .fms-kid-date-btn').forEach(b => {
		b.style.background = '#f8fafc';
		b.style.color = '#64748b';
		b.style.border = '1px solid #e2e8f0';
		b.style.boxShadow = 'none';
	});
	btn.style.background = '#0284c7';
	btn.style.color = '#ffffff';
	btn.style.border = 'none';
	btn.style.boxShadow = '0 2px 4px rgba(2,132,199,0.3)';

	fmsKidFetchAndRenderSchedule();
}

function fmsKidFetchAndRenderSchedule() {
	var dateEl  = document.getElementById('fms_kid_sch_active_date');
	var nonceEl = document.getElementById('fms_kid_sch_nonce');

	if (!dateEl) return;

	var dateStr = dateEl.value;
	var nonce   = nonceEl ? nonceEl.value : '';

	var formData = new FormData();
	formData.append('action', 'fms_get_daily_schedule');
	formData.append('schedule_date', dateStr);
	if (nonce) {
		formData.append('nonce', nonce);
		formData.append('_ajax_nonce', nonce);
	}

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) {
		if (!res.ok) throw new Error('HTTP ' + res.status);
		return res.json();
	})
	.then(function(res) {
		if (res && res.success) {
			fmsKidRenderMatrixData(res.data);
		} else {
			console.warn('پاسخ سرور در واکشی تقویم کودک:', res);
		}
	})
	.catch(function(err) {
		console.error('خطای ارتباط با سرور:', err);
	});
}

function fmsKidRenderMatrixData(data) {
	var entries    = data.entries || [];
	var inProgress = data.in_progress || [];
	var availTasks = data.available_tasks || [];
	var targetDate = data.date;
	var todayDate  = '<?php echo current_time( "Y-m-d" ); ?>';
	var isPast     = (targetDate < todayDate);
	var isTomorrow = (targetDate > todayDate);

	fmsKidScheduleLoadedItems = {};
	fmsKidOccupiedSlotsMap = {};

	// ۱. کنترل دکمه شناور FAB در گذشته
	var fabBtn = document.querySelector('#fms-kid-schedule-module button[title="ثبت ماجراجویی جدید"]');
	if (fabBtn) {
		fabBtn.style.display = isPast ? 'none' : 'flex';
	}

	// بازنشانی اسکلت سلول‌ها
	document.querySelectorAll('#fms-kid-matrix-track .fms-slot-cell').forEach(cell => {
		var row = cell.closest('.fms-slot-row');
		var tLabel = row ? row.getAttribute('data-time') : '';
		cell.style.display = 'flex';
		cell.style.overflow = 'visible';
		cell.removeAttribute('data-occupied');

		if (isPast) {
			cell.innerHTML = '<span style="font-size:10px; color:#e2e8f0; font-style:italic;">آزاد</span>';
		} else {
			cell.innerHTML = `<div class="fms-empty-placeholder" onclick="fmsKidOpenTapModal('${tLabel}')" style="width:100%; height:26px; border-radius:6px; cursor:pointer; display:flex; align-items:center; padding:0 6px;">
				<span style="font-size:10px; color:#cbd5e1; font-style:italic;">+ خالی (لمس برای ثبت)</span>
			</div>`;
		}
	});

	// تابع کمکی رُند کردن ساعت به نزدیک‌ترین اسلات ۱۵ دقیقه‌ای شبکه
	function fmsKidSnapToGrid15(timeStr) {
		if (!timeStr) return '08:00';
		var parts = timeStr.split(':');
		var h = parseInt(parts[0], 10) || 0;
		var m = parseInt(parts[1], 10) || 0;
		var snappedM = Math.floor(m / 15) * 15;
		return (h < 10 ? '0' : '') + h + ':' + (snappedM < 10 ? '0' : '') + snappedM;
	}

	// ۲. استقرار رویدادهای خط زمان (جدول ۱۲) با انطباق هوشمند بر شبکه ۱۵ دقیقه‌ای و وضعیت واقعی لاگ
	entries.forEach(item => {
		var isCancelled = (parseInt(item.is_cancelled, 10) === 1 || item.status === 'cancelled');
		if (isCancelled) return;

		var rawSt = (item.start_time || '').substring(0, 5);
		var rawEt = (item.end_time || '').substring(0, 5);
		var st = fmsKidSnapToGrid15(rawSt); // رُند کردن به شبکه ۱۵ دقیقه‌ای (مثلاً ۱۸:۵۰ به ۱۸:۴۵)
		var cellId = 'kid_slot_' + st.replace(':', '_');
		var cell = document.getElementById(cellId);

		if (cell) {
			var sParts = rawSt.split(':'), eParts = rawEt.split(':');
			var dur = (parseInt(eParts[0], 10)*60 + parseInt(eParts[1], 10)) - (parseInt(sParts[0], 10)*60 + parseInt(sParts[1], 10));
			if (dur <= 0) dur = 15;
			var span = Math.max(1, Math.round(dur / 15));
			var totalHeightPx = (span * 36) - 4;

			var isRoutine   = (parseInt(item.is_recurring, 10) === 1);
			var isVoluntary = (item.block_type === 'voluntary');
			var isTaskRes   = (item.block_type === 'task_reservation' || item.task_id > 0 || (item.log_id && parseInt(item.log_id, 10) > 0));
			var actualLogStatus = item.log_status || (isTaskRes ? 'in_progress' : item.status);

			// تشخیص هوشمند و قطعی وظایف پایه (شهروندی) بر پایه نوع، امتیاز صفر و کلیدواژه‌ها
			var itemTitleStr = String(item.title || '');
			var hasCitKeyword = (itemTitleStr.indexOf('نماز') !== -1 || itemTitleStr.indexOf('تکلیف') !== -1 || itemTitleStr.indexOf('مشق') !== -1 || itemTitleStr.indexOf('فریضه') !== -1 || itemTitleStr.indexOf('پایه') !== -1);
			var isZeroPoints = (parseFloat(item.final_points) === 0 || item.final_points === '0.00' || !item.final_points);
			var isCit = (item.task_type === 'citizenship') || (hasCitKeyword && isZeroPoints);

			var cardBg = '#94a3b8';
			var cardBorder = '#64748b';
			var badgeText = 'رویداد امروز';

			if (isTaskRes) {
				if (actualLogStatus === 'parent_approved' || actualLogStatus === 'auto_approved') {
					cardBg = isCit ? '#0284c7' : '#10b981'; 
					cardBorder = isCit ? '#0369a1' : '#059669'; 
					badgeText = isCit ? 'تایید شد (وظیفه پایه)' : 'تایید شد (' + (parseFloat(item.final_points) || 0) + ' سکه)';
				} else if (actualLogStatus === 'rejected') {
					cardBg = '#ef4444'; cardBorder = '#dc2626'; badgeText = 'رد شد';
				} else if (actualLogStatus === 'pending') {
					cardBg = '#f59e0b'; cardBorder = '#d97706'; badgeText = isCit ? 'در انتظار تایید (پایه)' : 'در انتظار تایید مامان/بابا';
				} else {
					cardBg = isCit ? '#0284c7' : '#10b981'; cardBorder = isCit ? '#0369a1' : '#059669'; badgeText = isCit ? 'وظیفه پایه' : 'ماموریت جاری';
				}
			} else if (isVoluntary) {
				cardBg = '#f59e0b'; cardBorder = '#d97706'; badgeText = 'قهرمان داوطلب';
			} else if (isRoutine) {
				cardBg = '#475569'; cardBorder = '#334155'; badgeText = 'برنامه هفتگی';
			}

			var cardTxt = '#ffffff';
			var itemKey = isTaskRes && item.log_id ? ('kid_log_' + item.log_id) : ('kid_ev_' + item.id);
			fmsKidScheduleLoadedItems[itemKey] = {
				kind: isTaskRes ? 'task' : 'event',
				id: isTaskRes && item.log_id ? item.log_id : item.id,
				task_id: item.task_id || 0,
				title: item.title,
				start: rawSt,
				end: rawEt,
				duration: dur,
				is_routine: isRoutine,
				is_voluntary: isVoluntary,
				is_cancelled: isCancelled,
				status: isTaskRes ? actualLogStatus : item.status,
				points: item.final_points || '',
				feedback: item.parent_feedback || '',
				task_type: isCit ? 'citizenship' : (item.task_type || 'value'),
				is_past: isPast
			};

			cell.innerHTML = `
				<div onclick="fmsKidClickItemByKey('${itemKey}')" style="position:absolute; top:2px; right:4px; left:4px; height:${totalHeightPx}px; z-index:25; background:${cardBg}; border:1.5px solid ${cardBorder}; color:${cardTxt}; border-radius:8px; padding:4px 10px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; pointer-events:auto; box-shadow:0 2px 6px rgba(0,0,0,0.1); box-sizing:border-box; overflow:hidden;">
					<div style="display:flex; align-items:center; gap:6px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;">
						<strong style="font-size:12.5px;">${item.title}</strong>
						<span style="font-size:10px; opacity:0.85;">•</span>
						<span style="font-size:10.5px; opacity:0.95;">${dur}د</span>
						<span style="font-size:10px; opacity:0.85;">•</span>
						<span style="font-size:9.5px; background:rgba(0,0,0,0.25); padding:1px 6px; border-radius:4px;">${badgeText}</span>
					</div>
					<span style="font-size:11px; background:rgba(255,255,255,0.2); padding:1px 6px; border-radius:5px; flex-shrink:0;">🔍</span>
				</div>
			`;

			fmsKidMarkSlotAsOccupied(st, span);
		}
	});

	// ۳. استقرار کارهای در حال اقدام (از لاگ‌ها) بدون تکرار
	inProgress.forEach(task => {
		if (fmsKidScheduleLoadedItems['kid_log_' + task.log_id]) {
			return;
		}

		var pt = task.planned_time ? task.planned_time.substring(0, 5) : '';
		var dur = parseInt(task.duration, 10) || 20;
		var span = Math.max(1, Math.round(dur / 15));

		if (!pt) {
			pt = fmsKidFindAvailableSlot(task.scheduled_slot || 'morning', span);
		}

		if (pt) {
			var cellId = 'kid_slot_' + pt.replace(':', '_');
			var cell = document.getElementById(cellId);
			if (cell) {
				var totalHeightPx = (span * 36) - 4;

				var isVol = (parseInt(task.is_voluntary, 10) === 1);
				var isCit = (task.task_type === 'citizenship');

				var cardBg = isVol ? '#f59e0b' : (isCit ? '#0284c7' : '#10b981');
				var cardBorder = isVol ? '#d97706' : (isCit ? '#0369a1' : '#059669');
				var badgeText = isVol ? 'داوطلبانه' : (isCit ? 'پایه' : 'ارزش‌آفرین');

				var itemKey = 'kid_log_' + task.log_id;
				fmsKidScheduleLoadedItems[itemKey] = {
					kind: 'task',
					id: task.log_id,
					task_id: task.task_id,
					title: task.title,
					start: pt,
					duration: dur,
					status: task.log_status,
					feedback: task.parent_feedback || '',
					points: task.final_points || '',
					is_voluntary: isVol,
					task_type: task.task_type,
					is_past: isPast
				};

				var statusText = (task.log_status === 'in_progress') ? 'در حال اقدام' : task.log_status;

				cell.innerHTML = `
					<div onclick="fmsKidClickItemByKey('${itemKey}')" style="position:absolute; top:2px; right:4px; left:4px; height:${totalHeightPx}px; z-index:20; background:${cardBg}; border:1.5px solid ${cardBorder}; color:#ffffff; border-radius:8px; padding:4px 10px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; box-shadow:0 3px 8px rgba(0,0,0,0.12); box-sizing:border-box; overflow:hidden;">
						<div style="display:flex; align-items:center; gap:6px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;">
							<strong style="font-size:12.5px;">${task.title}</strong>
							<span style="font-size:10px; opacity:0.85;">•</span>
							<span style="font-size:10.5px; opacity:0.95;">${dur}د</span>
							<span style="font-size:10px; opacity:0.85;">•</span>
							<span style="font-size:9.5px; background:rgba(0,0,0,0.25); padding:1px 6px; border-radius:4px;">${badgeText} (${statusText})</span>
						</div>
						<span style="font-size:11px; background:rgba(255,255,255,0.2); padding:1px 6px; border-radius:5px; flex-shrink:0;">🔍</span>
					</div>
				`;

				fmsKidMarkSlotAsOccupied(pt, span);
			}
		}
	});

	// ۴. چیدمان وظایف پایه و ارزش‌آفرین آزاد در اولین اسلات خالی بازه‌ها (ایزولاسیون گذشته)
	if (!isPast) {
		availTasks.forEach(at => {
			var dur = parseInt(at.duration, 10) || 15;
			var span = Math.max(1, Math.round(dur / 15));
			var slotKey = fmsKidFindAvailableSlot(at.scheduled_slot || 'morning', span);

			if (slotKey) {
				var cellId = 'kid_slot_' + slotKey.replace(':', '_');
				var cell = document.getElementById(cellId);
				if (cell) {
					var totalHeightPx = (span * 36) - 4;
					var isCit = (at.type === 'citizenship');

					var itemKey = 'kid_task_' + at.id;
					fmsKidScheduleLoadedItems[itemKey] = {
						kind: 'available_task',
						id: at.id,
						title: at.title,
						duration: dur,
						start: slotKey,
						task_type: at.type,
						status: isTomorrow ? 'upcoming' : 'ready',
						is_past: isPast,
						is_tomorrow: isTomorrow
					};

					var statusBadge = isTomorrow ? '⏳ هنوز زمانش نرسیده' : (isCit ? 'پایه' : 'ارزش‌آفرین');

					cell.innerHTML = `
						<div onclick="fmsKidClickItemByKey('${itemKey}')" style="position:absolute; top:2px; right:4px; left:4px; height:${totalHeightPx}px; z-index:20; background:${isCit ? '#e0f2fe' : '#ecfdf5'}; border:1.5px dashed ${isCit ? '#0284c7' : '#10b981'}; color:${isCit ? '#0369a1' : '#047857'}; border-radius:8px; padding:4px 10px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; box-sizing:border-box; box-shadow:0 1px 3px rgba(0,0,0,0.03); overflow:hidden;">
							<div style="display:flex; align-items:center; gap:6px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;">
								<strong style="font-size:12.5px;">${at.title}</strong>
								<span style="font-size:10px; opacity:0.7;">•</span>
								<span style="font-size:10.5px;">${dur}د</span>
								<span style="font-size:10px; opacity:0.7;">•</span>
								<span style="font-size:9.5px; background:rgba(0,0,0,0.08); padding:1px 6px; border-radius:4px;">${statusBadge}</span>
							</div>
							<span style="font-size:11px; background:#ffffff; border:1px solid ${isCit ? '#bae6fd' : '#a7f3d0'}; padding:1px 6px; border-radius:5px; flex-shrink:0;">⏰ زمان‌بندی</span>
						</div>
					`;
					fmsKidMarkSlotAsOccupied(slotKey, span);
				}
			}
		});
	}
}

function fmsKidMarkSlotAsOccupied(startTime, spanCount) {
	var parts = startTime.split(':');
	var totalMinutes = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);

	for (var i = 0; i < spanCount; i++) {
		var curH = Math.floor(totalMinutes / 60);
		var curM = totalMinutes % 60;
		if (curH >= 24) break;

		var tKey = (curH < 10 ? '0' : '') + curH + ':' + (curM < 10 ? '0' : '') + curM;
		fmsKidOccupiedSlotsMap[tKey] = true;

		var subLabel = (curH < 10 ? '0' : '') + curH + '_' + (curM < 10 ? '0' : '') + curM;
		var subCell = document.getElementById('kid_slot_' + subLabel);
		if (subCell && i > 0) {
			subCell.innerHTML = '';
			subCell.setAttribute('data-occupied', '1');
			subCell.style.pointerEvents = 'none';
		}
		totalMinutes += 15;
	}
}

function fmsKidFindAvailableSlot(slotKey, requiredSpan) {
	requiredSpan = requiredSpan || 1;
	var startH = 6, endH = 12;
	if (slotKey === 'afternoon') { startH = 12; endH = 17; }
	else if (slotKey === 'evening') { startH = 17; endH = 21; }
	else if (slotKey === 'night') { startH = 21; endH = 24; }

	for (var h = startH; h < endH; h++) {
		for (var m = 0; m < 60; m += 15) {
			var isFit = true;
			var checkMin = h * 60 + m;
			for (var s = 0; s < requiredSpan; s++) {
				var chkH = Math.floor(checkMin / 60);
				var chkM = checkMin % 60;
				if (chkH >= endH) { isFit = false; break; }
				var chkKey = (chkH < 10 ? '0' : '') + chkH + ':' + (chkM < 10 ? '0' : '') + chkM;
				if (fmsKidOccupiedSlotsMap[chkKey]) {
					isFit = false;
					break;
				}
				checkMin += 15;
			}

			if (isFit) {
				return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
			}
		}
	}
	return null;
}

function fmsKidOpenTapModal(startTime) {
	var dateStr   = document.getElementById('fms_kid_sch_active_date').value;
	var todayDate = '<?php echo current_time( "Y-m-d" ); ?>';

	if (dateStr < todayDate) {
		fmsShowToast('روزهای گذشته در حالت فقط‌خواندنی هستند.', 'warning', 3000);
		return;
	}

	var modalHtml = `
		<div style="display:flex; border-bottom:2px solid #e2e8f0; margin-bottom:14px; gap:8px;">
			<button type="button" id="m_kid_tab_sch" class="fms-modal-subtab" onclick="fmsKidSubTab('sch')" style="flex:1; padding:8px; border:none; background:transparent; border-bottom:3px solid #0284c7; font-weight:bold; color:#0284c7; cursor:pointer;">📅 ثبت در برنامه</button>
			<button type="button" id="m_kid_tab_vol" class="fms-modal-subtab" onclick="fmsKidSubTab('vol')" style="flex:1; padding:8px; border:none; background:transparent; border-bottom:3px solid transparent; font-weight:bold; color:#64748b; cursor:pointer;">🦸‍♂️ کار داوطلبانه</button>
		</div>

<!-- تب اول: ثبت رویداد خط زمان کودک -->
		<div id="m_kid_pane_sch">
			<form onsubmit="return fmsKidSaveEvent(this);">
				<input type="hidden" name="schedule_date" value="${dateStr}">

				<div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:10px 14px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center;">
					<label style="font-size:12px; font-weight:bold; color:#0369a1;">🕒 ساعت شروع برنامه:</label>
					<input type="time" name="start_time" value="${startTime}" step="900" required class="fms-input" style="padding:4px 8px; font-size:13px; font-weight:bold; border-radius:6px; border:1.5px solid #0284c7; text-align:center; direction:ltr;">
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#1e293b;">چه برنامه‌ای داری؟ 🚀</label>
					<input type="text" name="title" class="fms-input" required placeholder="مدرسه، کلاس زبان، نقاشی، مشق..." style="width:100%;">
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#1e293b;">نوع برنامه:</label>
					<div style="display:flex; gap:16px;">
						<label style="font-size:12px; cursor:pointer; display:flex; align-items:center; gap:4px;">
							<input type="radio" name="event_mode" value="single" checked onchange="document.getElementById('m_kid_rec_box').style.display='none';"> برنامه موردی (همین روز)
						</label>
						<label style="font-size:12px; cursor:pointer; display:flex; align-items:center; gap:4px;">
							<input type="radio" name="event_mode" value="routine" onchange="document.getElementById('m_kid_rec_box').style.display='block';"> برنامه هفتگی و همیشگی
						</label>
					</div>
				</div>

				<div id="m_kid_rec_box" style="display:none; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:10px; padding:12px; margin-bottom:12px; font-size:11px;">
					<span style="display:block; font-weight:bold; margin-bottom:6px; color:#0f172a;">روزهای تکرار در هفته:</span>
					<div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:6px; margin-bottom:10px;">
						<label><input type="checkbox" name="recurring_days[]" value="sat" checked> شنبه</label>
						<label><input type="checkbox" name="recurring_days[]" value="sun" checked> یکشنبه</label>
						<label><input type="checkbox" name="recurring_days[]" value="mon" checked> دوشنبه</label>
						<label><input type="checkbox" name="recurring_days[]" value="tue" checked> سه‌شنبه</label>
						<label><input type="checkbox" name="recurring_days[]" value="wed" checked> چهارشنبه</label>
						<label><input type="checkbox" name="recurring_days[]" value="thu"> پنجشنبه</label>
						<label><input type="checkbox" name="recurring_days[]" value="fri"> جمعه</label>
					</div>
					<div style="border-top:1px dashed #cbd5e1; padding-top:8px;">
						<label style="font-weight:bold; cursor:pointer; display:flex; align-items:center; gap:6px; color:#0284c7;">
							<input type="checkbox" name="is_biweekly" value="1" onchange="document.getElementById('m_kid_interval_val').value = this.checked ? '2' : '1';">
							🔄 تکرار یک‌هفته‌درمیان (شیفت چرخشی مدرسه)
						</label>
						<input type="hidden" name="recurrence_interval" id="m_kid_interval_val" value="1">
					</div>
				</div>

				<div class="fms-form-group" style="margin-bottom:14px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#1e293b;">چقدر زمان می‌بره؟</label>
					<select name="duration" class="fms-input" style="width:100%;">
						<option value="15">۱۵ دقیقه (خیلی سریع)</option>
						<option value="30">۳۰ دقیقه (متوسط)</option>
						<option value="45">۴۵ دقیقه</option>
						<option value="60" selected>۱ ساعت کامل</option>
						<option value="90">۱.۵ ساعت</option>
						<option value="120">۲ ساعت</option>
						<option value="180">۳ ساعت</option>
						<option value="240">۴ ساعت (نیم‌شیفت)</option>
						<option value="300">۵ ساعت</option>
						<option value="360">۶ ساعت (شیفت مدرسه)</option>
						<option value="420">۷ ساعت</option>
						<option value="480">۸ ساعت (کامل)</option>
					</select>
				</div>

				<button type="submit" class="fms-btn-submit" style="width:100%; background:#0284c7;">📌 ثبت در خط زمان</button>
			</form>
		</div>

		<!-- تب دوم: ثبت کار داوطلبانه کودکانه (قهرمان کوچک) -->
		<div id="m_kid_pane_vol" style="display:none;">
			<form onsubmit="return fmsKidSaveVoluntary(this);">
				<input type="hidden" name="schedule_date" value="${dateStr}">

				<div style="background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:8px 12px; margin-bottom:12px; font-size:11.5px; color:#b45309;">
					🦸‍♂️ کار داوطلبانه یعنی بدون اینکه کسی بگه انجامش دادی! ۲۵٪ جایزه بیشتر داره!
				</div>

				<div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:10px 14px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center;">
					<label style="font-size:12px; font-weight:bold; color:#0369a1;">🕒 ساعت شروع کار:</label>
					<input type="time" name="start_time" value="${startTime}" step="900" required class="fms-input" style="padding:4px 8px; font-size:13px; font-weight:bold; border-radius:6px; border:1.5px solid #0284c7; text-align:center; direction:ltr;">
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#1e293b;">عنوان کار داوطلبانه:</label>
					<input type="text" name="title" class="fms-input" required placeholder="آب دادن به گلدان‌ها، مرتب کردن اسباب‌بازی‌ها..." style="width:100%;">
				</div>

				<!-- سایزبندی زمانی T-Shirt کودکانه -->
				<div class="fms-form-group" style="margin-bottom:14px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:6px; color:#1e293b;">چقدر زمان و تلاش برد؟</label>
					<div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px;">
						<label class="fms-modal-opt-card selected" onclick="fmsSelectKidDurationCard(this, 10)" style="border:2px solid #f59e0b; border-radius:10px; padding:8px 4px; text-align:center; cursor:pointer; background:#fef3c7; display:block;">
							<input type="radio" name="duration" value="10" checked style="display:none;">
							<div style="font-size:18px;">⚡</div>
							<div style="font-size:11.5px; font-weight:bold; color:#1e293b;">سریع (۱۰د)</div>
						</label>
						<label class="fms-modal-opt-card" onclick="fmsSelectKidDurationCard(this, 20)" style="border:1.5px solid #cbd5e1; border-radius:10px; padding:8px 4px; text-align:center; cursor:pointer; background:#fff; display:block;">
							<input type="radio" name="duration" value="20" style="display:none;">
							<div style="font-size:18px;">🧹</div>
							<div style="font-size:11.5px; font-weight:bold; color:#1e293b;">متوسط (۲۰د)</div>
						</label>
						<label class="fms-modal-opt-card" onclick="fmsSelectKidDurationCard(this, 40)" style="border:1.5px solid #cbd5e1; border-radius:10px; padding:8px 4px; text-align:center; cursor:pointer; background:#fff; display:block;">
							<input type="radio" name="duration" value="40" style="display:none;">
							<div style="font-size:18px;">🏆</div>
							<div style="font-size:11.5px; font-weight:bold; color:#1e293b;">بزرگ (۴۰د)</div>
						</label>
					</div>
				</div>

				<button type="submit" class="fms-btn-submit" style="background:#d97706; width:100%;">🌟 ثبت کار داوطلبانه قهرمان</button>
			</form>
		</div>
	`;

	fmsOpenModal('➕ زمان‌بندی در ساعت ' + startTime, modalHtml);
}

function fmsKidSubTab(tab) {
	if (tab === 'sch') {
		document.getElementById('m_kid_pane_sch').style.display = 'block';
		document.getElementById('m_kid_pane_vol').style.display = 'none';
		document.getElementById('m_kid_tab_sch').style.color = '#0284c7';
		document.getElementById('m_kid_tab_sch').style.borderBottomColor = '#0284c7';
		document.getElementById('m_kid_tab_vol').style.color = '#64748b';
		document.getElementById('m_kid_tab_vol').style.borderBottomColor = 'transparent';
	} else {
		document.getElementById('m_kid_pane_sch').style.display = 'none';
		document.getElementById('m_kid_pane_vol').style.display = 'block';
		document.getElementById('m_kid_tab_vol').style.color = '#d97706';
		document.getElementById('m_kid_tab_vol').style.borderBottomColor = '#d97706';
		document.getElementById('m_kid_tab_sch').style.color = '#64748b';
		document.getElementById('m_kid_tab_sch').style.borderBottomColor = 'transparent';
	}
}

function fmsSelectKidDurationCard(cardEl, val) {
	var form = cardEl.closest('form');
	if (!form) return;
	form.querySelectorAll('.fms-modal-opt-card').forEach(c => {
		c.style.borderColor = '#cbd5e1';
		c.style.background = '#ffffff';
	});
	cardEl.style.borderColor = '#f59e0b';
	cardEl.style.background = '#fef3c7';
	var radio = cardEl.querySelector('input[type="radio"]');
	if (radio) radio.checked = true;
}

function fmsKidSaveEvent(form) {
	var formData = new FormData(form);
	var isRoutine = (form.querySelector('input[name="event_mode"]:checked').value === 'routine');
	var sTime = formData.get('start_time');
	var dur   = parseInt(formData.get('duration'), 10) || 15;

	var parts = sTime.split(':');
	var endMin = parseInt(parts[0], 10)*60 + parseInt(parts[1], 10) + dur;
	var eH = Math.floor(endMin / 60);
	var eM = endMin % 60;
	if (eH >= 24) { eH = 23; eM = 59; }
	var endTime = (eH < 10 ? '0' : '') + eH + ':' + (eM < 10 ? '0' : '') + eM;

	formData.append('action', 'fms_save_schedule_slot');
	formData.append('end_time', endTime);
	formData.append('is_recurring', isRoutine ? '1' : '0');
	formData.append('block_type', isRoutine ? 'routine' : 'fixed_event');
	formData.append('slot_type', isRoutine ? 'routine' : 'fixed_event');
	
	// تناوب چرخشی شیفت
	var recInterval = formData.get('recurrence_interval') || '1';
	formData.append('recurrence_interval', isRoutine ? recInterval : '1');

	formData.append('nonce', document.getElementById('fms_kid_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(res => {
		if (res && res.success) {
			fmsShowToast('برنامه با موفقیت در خط زمان ثبت شد.', 'success', 3000);
			fmsCloseModal();
			fmsKidFetchAndRenderSchedule();
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در ثبت برنامه', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در ارتباط با سرور', 'error', 3500));

	return false;
}

function fmsKidSaveVoluntary(form) {
	var formData = new FormData(form);
	var sTime = formData.get('start_time');
	var dur   = parseInt(formData.get('duration'), 10) || 20;

	var parts = sTime.split(':');
	var endMin = parseInt(parts[0], 10)*60 + parseInt(parts[1], 10) + dur;
	var eH = Math.floor(endMin / 60);
	var eM = endMin % 60;
	var endTime = (eH < 10 ? '0' : '') + eH + ':' + (eM < 10 ? '0' : '') + eM;

	formData.append('action', 'fms_save_schedule_slot');
	formData.append('end_time', endTime);
	formData.append('block_type', 'voluntary');
	formData.append('slot_type', 'voluntary');
	formData.append('nonce', document.getElementById('fms_kid_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(res => {
		if (res && res.success) {
			fmsShowToast('کار داوطلبانه با موفقیت ثبت شد!', 'success', 3000);
			fmsCloseModal();
			fmsKidFetchAndRenderSchedule();
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در ثبت', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در ارتباط با سرور', 'error', 3500));

	return false;
}

function fmsKidClickItemByKey(itemKey) {
	var item = fmsKidScheduleLoadedItems[itemKey];
	if (!item) return;

	var modalBody = '';

	if (item.kind === 'event') {
		var cancelAction = '';
		if (!item.is_cancelled && item.is_routine && !item.is_past) {
			cancelAction = `
				<button type="button" onclick="fmsKidCancelInstance(${item.id})" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:8px 14px; border-radius:8px; font-weight:bold; cursor:pointer;">
					🚫 لغو فقط برای همین روز
				</button>
			`;
		}

		var deleteAction = (!item.is_past) ? `
			<button type="button" onclick="fmsKidDeleteSlot(${item.id})" style="background:none; border:none; color:#64748b; cursor:pointer; font-size:12px;">
				حذف کامل برنامه
			</button>
		` : '';

		modalBody = `
			<div style="font-size:13px; line-height:1.7;">
				<p><strong>عنوان برنامه:</strong> ${item.title}</p>
				<p><strong>زمان:</strong> ${item.start} تا ${item.end} (${item.duration} دقیقه)</p>
				<p><strong>نوع:</strong> ${item.is_voluntary ? 'کار داوطلبانه' : (item.is_routine ? 'برنامه هفتگی' : 'برنامه امروز')}</p>

				<div style="display:flex; justify-content:space-between; margin-top:16px; border-top:1px solid #e2e8f0; padding-top:12px;">
					${cancelAction}
					${deleteAction}
				</div>
			</div>
		`;
		fmsOpenModal('📋 جزئیات برنامه', modalBody);

	} else if (item.kind === 'task') {
		if (item.status === 'in_progress' && !item.is_past) {
			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>ماموریت:</strong> ${item.title}</p>
					<p style="color:#0284c7; font-weight:bold;">وضعیت: در حال انجام 🏃‍♂️</p>

					<form onsubmit="return fmsKidSubmitTaskClaim(this);" style="margin-top:12px; border-top:1px solid #e2e8f0; padding-top:12px;">
						<input type="hidden" name="log_id" value="${item.id}">

						<div class="fms-form-group" style="margin-bottom:10px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px;">⏱️ چقدر طول کشید؟ (دقیقه):</label>
							<input type="number" name="claimed_time" value="${item.duration}" min="1" max="600" required class="fms-input" style="width:100%;">
						</div>

						<div class="fms-form-group" style="margin-bottom:10px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px;">کارت چطور بود؟</label>
							<select name="self_rating" class="fms-input" style="width:100%;">
								<option value="5">🌟 عالی</option>
								<option value="4">👏 خیلی خوب</option>
								<option value="3">👍 خوب</option>
								<option value="2">🙂 متوسط</option>
							</select>
						</div>

						<div class="fms-form-group" style="margin-bottom:12px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px;">پیام برای مامان/بابا (اختیاری):</label>
							<textarea name="child_note" rows="2" class="fms-input" style="width:100%; font-family:inherit;" placeholder="اگر حرفی داری اینجا بنویس..."></textarea>
						</div>

						<button type="submit" class="fms-btn-submit" style="width:100%; background:#10b981;">🎉 ثبت تموم شد و ارسال!</button>
					</form>
				</div>
			`;
			fmsOpenModal('✍️ ثبت پایان ماموریت', modalBody);
} else {
			var statusLabel = item.status;
			if (item.status === 'in_progress' && item.is_past) {
				statusLabel = 'رهاشده در گذشته';
			}
			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>عنوان ماموریت:</strong> ${item.title}</p>
					<p><strong>وضعیت:</strong> <span style="font-weight:bold; color:#0284c7;">${statusLabel}</span></p>
					<p><strong>مدت زمان:</strong> ${item.duration} دقیقه</p>
					${item.feedback ? '<p style="background:#f0fdf4; border:1px solid #bbf7d0; padding:6px 10px; border-radius:8px; color:#166534;"><strong>💌 پیام مامان/بابا:</strong> ' + item.feedback + '</p>' : ''}
					${item.points ? '<p style="color:#d97706; font-weight:bold;"><strong>پاداش:</strong> ' + item.points + ' سکه</p>' : ''}
				</div>
			`;
			fmsOpenModal('🏆 کارنامه ماموریت', modalBody);
		}

	} else if (item.kind === 'available_task') {
		if (item.status === 'upcoming') {
			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>عنوان:</strong> ${item.title}</p>
					<p><strong>نوع:</strong> ${item.task_type === 'citizenship' ? 'وظیفه پایه' : 'کار ارزش‌آفرین'}</p>
					<p><strong>مدت زمان:</strong> ${item.duration} دقیقه</p>
					<div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:10px; color:#b45309; font-weight:bold; margin-top:12px;">
						🛸 این کار برای فرداست و فردا می‌تونی انتخابش کنی!
					</div>
				</div>
			`;
			fmsOpenModal('⏳ هنوز زمانش نرسیده', modalBody);
		} else {
			var dateStr = document.getElementById('fms_kid_sch_active_date').value;

			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>عنوان ماموریت:</strong> ${item.title}</p>
					<p><strong>نوع:</strong> ${item.task_type === 'citizenship' ? 'وظیفه پایه (آماده انجام)' : 'کار ارزش‌آفرین'}</p>
					<p><strong>زمان برآورد:</strong> ${item.duration} دقیقه</p>

					<form onsubmit="return fmsKidBookTaskSlot(this, ${item.id});" style="margin-top:14px; border-top:1px solid #e2e8f0; padding-top:12px;">
						<input type="hidden" name="task_id" value="${item.id}">
						<input type="hidden" name="schedule_date" value="${dateStr}">
						<input type="hidden" name="duration" value="${item.duration}">

						<div class="fms-form-group" style="margin-bottom:12px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#1e293b;">ساعت شروع کار:</label>
							<input type="time" name="start_time" value="${item.start}" required class="fms-input" style="width:100%; text-align:center; direction:ltr;">
						</div>

						<button type="submit" class="fms-btn-submit" style="width:100%; background:#10b981;">⏰ زمان‌بندی و شروع کار</button>
					</form>
				</div>
			`;
			fmsOpenModal('⏰ زمان‌بندی کار در برنامه', modalBody);
		}
	}
}

function fmsKidSubmitTaskClaim(form) {
	var formData = new FormData(form);
	formData.append('action', 'fms_schedule_claim_task');
	formData.append('nonce', document.getElementById('fms_kid_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(res => {
		if (res && res.success) {
			fmsShowToast('آفرین! گزارش کارت ثبت شد.', 'success', 3000);
			fmsCloseModal();
			fmsKidFetchAndRenderSchedule();
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در ثبت گزارش', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در ارتباط با سرور', 'error', 3500));

	return false;
}

function fmsKidBookTaskSlot(form, taskId) {
	var formData = new FormData(form);
	formData.append('action', 'fms_book_schedule_slot');
	formData.append('nonce', document.getElementById('fms_kid_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(res => {
		if (res && res.success) {
			fmsShowToast('کار با موفقیت در برنامه روزانه ثبت شد!', 'success', 3000);
			fmsCloseModal();
			fmsKidFetchAndRenderSchedule();
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در زمان‌بندی', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در برقراری ارتباط با سرور', 'error', 3500));

	return false;
}

function fmsKidCancelInstance(scheduleId) {
	if (!confirm('آیا می‌خواهی این برنامه فقط برای امروز لغو شود؟')) return;

	var formData = new FormData();
	formData.append('action', 'fms_cancel_routine_today');
	formData.append('schedule_id', scheduleId);
	formData.append('schedule_date', document.getElementById('fms_kid_sch_active_date').value);
	formData.append('nonce', document.getElementById('fms_kid_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(data => {
		if (data && data.success) {
			fmsShowToast(data.data && data.data.message ? data.data.message : 'برنامه برای امروز لغو شد.', 'info', 3000);
			fmsCloseModal();
			setTimeout(function() {
				fmsKidFetchAndRenderSchedule();
			}, 100);
		} else {
			fmsShowToast((data && data.data && data.data.message) ? data.data.message : 'خطا در لغو برنامه', 'error', 3500);
		}
	});
}

function fmsKidDeleteSlot(slotId) {
	if (!confirm('آیا از حذف کامل این برنامه مطمئنی؟')) return;

	var formData = new FormData();
	formData.append('action', 'fms_delete_schedule_slot');
	formData.append('slot_id', slotId);
	formData.append('nonce', document.getElementById('fms_kid_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(data) {
		if (data && data.success) {
			fmsShowToast(data.data && data.data.message ? data.data.message : 'برنامه حذف شد.', 'info', 3000);
			fmsCloseModal();
			fmsKidFetchAndRenderSchedule();
		} else {
			fmsShowToast((data && data.data && data.data.message) ? data.data.message : 'خطا در حذف برنامه', 'error', 3500);
		}
	})
	.catch(function(err) {
		fmsShowToast('خطا در ارتباط با سرور.', 'error', 3500);
	});
}

document.addEventListener("DOMContentLoaded", function() {
	fmsKidFetchAndRenderSchedule();
});
</script>