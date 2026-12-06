<?php
/**
 * کانتینر والدین: ماژول نظارت و مدیریت زمان‌بندی روزانه ۱۸ ساعته فرزندان (Pure SPA)
 * نسخه پایدار ۱.۴.۱ - منطبق بر قوانین پنجره ۵ روزه، ۵ وضعیت کارت‌ها و پاپ‌آپ‌های اختصاصی
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$family_children  = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : get_users( array( 'role__not_in' => array( 'administrator' ) ) );
$default_child_id = ! empty( $family_children ) ? $family_children[0]->ID : 0;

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

	$j_label = $fa_dname;
	if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
		list( $jy, $jm, $jd ) = FMS_Admin::gregorian_to_jalali( (int) date( 'Y', $ts ), (int) date( 'm', $ts ), (int) date( 'd', $ts ) );
		$j_label .= " ($jm/$jd)";
	}

	if ( 0 === $off ) {
		$j_label = "🎯 امروز " . $j_label;
	} elseif ( -1 === $off ) {
		$j_label = "دیروز " . $j_label;
	} elseif ( -2 === $off ) {
		$j_label = "پریروز " . $j_label;
	} elseif ( -3 === $off ) {
		$j_label = "۳ روز قبل " . $j_label;
	} elseif ( 1 === $off ) {
		$j_label = "فردا " . $j_label;
	}

	$nav_days[] = array(
		'date'     => $d_str,
		'label'    => $j_label,
		'is_today' => ( 0 === $off ),
	);
}
?>

<div id="fms-parent-schedule-module" style="display:flex; flex-direction:column; gap:16px;">
	<input type="hidden" id="fms_sch_active_child" value="<?php echo esc_attr( $default_child_id ); ?>">
	<input type="hidden" id="fms_sch_active_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
	<input type="hidden" id="fms_sch_nonce" value="<?php echo wp_create_nonce( 'fms_schedule_nonce' ); ?>">

	<!-- نوار بالای صفحه: انتخابگر فرزند و نوار ۵ روزه کاملاً شناور در اسکرول (Sticky Header) -->
	<div style="position:sticky; top:0; z-index:35; background:rgba(255,255,255,0.96); backdrop-filter:blur(8px); border-radius:14px; padding:12px 18px; box-shadow:0 4px 12px rgba(0,0,0,0.06); border:1.5px solid #cbd5e1; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
		
		<!-- انتخابگر فرزند -->
		<div style="display:flex; align-items:center; gap:8px;">
			<span style="font-size:12.5px; font-weight:bold; color:#1e293b;">👤 فرزند:</span>
			<div style="display:flex; gap:6px; flex-wrap:wrap;" id="fms-child-selector-btns">
				<?php foreach ( $family_children as $idx => $fc ) : ?>
					<button type="button" 
					        class="fms-child-btn <?php echo ( 0 === $idx ) ? 'active' : ''; ?>"
					        data-child-id="<?php echo esc_attr( $fc->ID ); ?>"
					        onclick="fmsParentSetChild(<?php echo esc_attr( $fc->ID ); ?>, this)" 
					        style="padding:6px 14px; border-radius:8px; font-size:12px; font-weight:bold; cursor:pointer; transition:all 0.2s; <?php echo ( 0 === $idx ) ? 'background:#2563eb; color:#ffffff; border:none; box-shadow:0 2px 6px rgba(37,99,235,0.3);' : 'background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;'; ?>">
						<?php echo esc_html( $fc->display_name ); ?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- نوار افق ۵ روزه استاندارد -->
		<div style="display:flex; gap:5px; align-items:center; overflow-x:auto;" id="fms-date-selector-btns">
			<span style="font-size:12px; color:#64748b; margin-left:4px;">📅 افق ۵ روزه:</span>
			<?php foreach ( $nav_days as $nd ) : ?>
				<button type="button" 
				        class="fms-date-btn <?php echo $nd['is_today'] ? 'active' : ''; ?>"
				        data-date="<?php echo esc_attr( $nd['date'] ); ?>"
				        onclick="fmsParentSetDate('<?php echo esc_js( $nd['date'] ); ?>', this)" 
				        style="padding:6px 10px; border-radius:7px; font-size:11.5px; font-weight:bold; cursor:pointer; white-space:nowrap; transition:all 0.2s; <?php echo $nd['is_today'] ? 'background:#1e40af; color:#ffffff; border:none;' : 'background:#f8fafc; color:#64748b; border:1px solid #e2e8f0;'; ?>">
					<?php echo esc_html( $nd['label'] ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>

	<!-- راهنمای بصری رنگ‌های وضعیت ۵ گانه کارت‌ها -->
	<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:10px 14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; font-size:11px; font-weight:bold;">
		<span style="display:flex; align-items:center; gap:5px;"><span style="display:inline-block; width:12px; height:12px; border-radius:3px; background:#475569;"></span> رویداد روتین</span>
		<span style="display:flex; align-items:center; gap:5px;"><span style="display:inline-block; width:12px; height:12px; border-radius:3px; background:#94a3b8;"></span> رویداد امروز</span>
		<span style="display:flex; align-items:center; gap:5px;"><span style="display:inline-block; width:12px; height:12px; border-radius:3px; background:#f59e0b;"></span> کار داوطلبانه</span>
		<span style="display:flex; align-items:center; gap:5px;"><span style="display:inline-block; width:12px; height:12px; border-radius:3px; background:#0284c7;"></span> وظیفه پایه</span>
		<span style="display:flex; align-items:center; gap:5px;"><span style="display:inline-block; width:12px; height:12px; border-radius:3px; background:#7c3aed;"></span> کار ارزش‌آفرین</span>
	</div>

	<!-- کانتینر ماتریس ۷۲ اسلاتی (۰۶:۰۰ تا ۲۴:۰۰) با اسکلت ثابت -->
	<div class="fms-timeline-container" style="background:#ffffff; border:1.5px solid #cbd5e1; border-radius:14px; overflow:hidden;">
		<div style="background:#0f172a; color:#ffffff; padding:10px 16px; display:flex; justify-content:space-between; align-items:center;">
			<span style="font-size:13px; font-weight:bold;">🗓️ ماتریس ۱۸ ساعته تقویم (۰۶:۰۰ تا ۲۴:۰۰)</span>
			<div style="display:flex; gap:12px; font-size:11.5px;">
				<span style="color:#7dd3fc;">🌅 صبحگاه (۰۶-۱۲)</span>
				<span style="color:#fde047;">☀️ عصرگاه (۱۲-۱۷)</span>
				<span style="color:#fdba74;">🌆 غروب (۱۷-۲۱)</span>
				<span style="color:#cbd5e1;">🌙 شبانگاه (۲۱-۲۴)</span>
			</div>
		</div>

		<!-- اسکلت ۷۲ اسلاتی ثابت در DOM -->
		<div id="fms-matrix-track" style="display:flex; flex-direction:column; position:relative;">
			<?php 
			for ( $h = 6; $h < 24; $h++ ) {
				for ( $m = 0; $m < 60; $m += 15 ) {
					$time_label = sprintf( '%02d:%02d', $h, $m );
					$slot_id = 'slot_' . sprintf( '%02d_%02d', $h, $m );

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
					<div id="row_<?php echo sprintf( '%02d_%02d', $h, $m ); ?>" class="fms-slot-row" data-time="<?php echo esc_attr( $time_label ); ?>" style="display:grid; grid-template-columns:70px 1fr; border-bottom:<?php echo $border_bottom; ?>; background:<?php echo esc_attr( $bg_col ); ?>; height:36px; box-sizing:border-box; align-items:stretch; position:relative; overflow:visible;">
						<div class="fms-time-ruler-col" style="padding:0 8px; font-size:11px; font-weight:<?php echo ( 0 === $m ) ? 'bold' : 'normal'; ?>; color:<?php echo ( 0 === $m ) ? '#0f172a' : '#94a3b8'; ?>; border-left:1px solid #e2e8f0; display:flex; align-items:center; justify-content:center; direction:ltr; user-select:none; z-index:2;">
							<?php echo esc_html( $time_label ); ?>
						</div>
						<div id="<?php echo esc_attr( $slot_id ); ?>" class="fms-slot-cell" style="padding:0 8px; position:relative; height:100%; display:flex; align-items:center; gap:6px; box-sizing:border-box; overflow:visible;">
							<div class="fms-empty-placeholder" onclick="fmsParentOpenTapModal('<?php echo esc_js( $time_label ); ?>')" style="width:100%; height:28px; border-radius:6px; cursor:pointer; display:flex; align-items:center; padding:0 8px;">
								<span style="font-size:10.5px; color:#cbd5e1; font-style:italic;">+ خالی (لمس برای ثبت)</span>
							</div>
						</div>
					</div>
			<?php 
				}
			} 
			?>
		</div>
	</div>
</div>

<script>
var fmsScheduleLoadedItems = {};

function fmsParentSetChild(childId, btn) {
	document.getElementById('fms_sch_active_child').value = childId;
	document.querySelectorAll('#fms-child-selector-btns .fms-child-btn').forEach(b => {
		b.style.background = '#f1f5f9';
		b.style.color = '#475569';
		b.style.border = '1px solid #cbd5e1';
		b.style.boxShadow = 'none';
	});
	btn.style.background = '#2563eb';
	btn.style.color = '#ffffff';
	btn.style.border = 'none';
	btn.style.boxShadow = '0 2px 6px rgba(37,99,235,0.3)';

	fmsParentFetchAndRenderSchedule();
}

function fmsParentSetDate(dateStr, btn) {
	document.getElementById('fms_sch_active_date').value = dateStr;
	document.querySelectorAll('#fms-date-selector-btns .fms-date-btn').forEach(b => {
		b.style.background = '#f8fafc';
		b.style.color = '#64748b';
		b.style.border = '1px solid #e2e8f0';
	});
	btn.style.background = '#1e40af';
	btn.style.color = '#ffffff';
	btn.style.border = 'none';

	fmsParentFetchAndRenderSchedule();
}

function fmsParentFetchAndRenderSchedule() {
	var childEl = document.getElementById('fms_sch_active_child');
	var dateEl  = document.getElementById('fms_sch_active_date');
	var nonceEl = document.getElementById('fms_sch_nonce');

	if (!childEl || !dateEl) return;

	var childId = childEl.value;
	var dateStr = dateEl.value;
	var nonce   = nonceEl ? nonceEl.value : '';

	var formData = new FormData();
	formData.append('action', 'fms_get_daily_schedule');
	formData.append('child_id', childId);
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
			fmsParentRenderMatrixData(res.data);
		} else {
			console.warn('پاسخ سرور در واکشی برنامه‌ها:', res);
		}
	})
	.catch(function(err) {
		console.error('خطای ارتباط با سرور:', err);
	});
}

function fmsParentRenderMatrixData(data) {
	var entries    = data.entries || [];
	var inProgress = data.in_progress || [];
	var availTasks = data.available_tasks || [];
	var targetDate = data.date;
	var todayDate  = '<?php echo current_time( "Y-m-d" ); ?>';
	var isPast     = (targetDate < todayDate);
	var isTomorrow = (targetDate > todayDate);

fmsScheduleLoadedItems = {};
	fmsOccupiedSlotsMap = {};

	// ۱. بازنشانی کلیه سطرهای اسکلت
	document.querySelectorAll('.fms-slot-row').forEach(row => {
		row.style.display = 'grid';
	});

	document.querySelectorAll('.fms-slot-cell').forEach(cell => {
		var row = cell.closest('.fms-slot-row');
		var tLabel = row ? row.getAttribute('data-time') : '';
		cell.style.display = 'flex';
		cell.style.overflow = 'visible';
		cell.removeAttribute('data-occupied');

		if (isPast) {
			cell.innerHTML = '<span style="font-size:10.5px; color:#e2e8f0; font-style:italic;">آزاد</span>';
		} else {
			cell.innerHTML = `<div class="fms-empty-placeholder" onclick="fmsParentOpenTapModal('${tLabel}')" style="width:100%; height:28px; border-radius:6px; cursor:pointer; display:flex; align-items:center; padding:0 8px;">
				<span style="font-size:10.5px; color:#cbd5e1; font-style:italic;">+ خالی (لمس برای ثبت)</span>
			</div>`;
		}
	});

	// تابع کمکی رُند کردن ساعت به نزدیک‌ترین اسلات ۱۵ دقیقه‌ای شبکه
	function fmsParentSnapToGrid15(timeStr) {
		if (!timeStr) return '08:00';
		var parts = timeStr.split(':');
		var h = parseInt(parts[0], 10) || 0;
		var m = parseInt(parts[1], 10) || 0;
		var snappedM = Math.floor(m / 15) * 15;
		return (h < 10 ? '0' : '') + h + ':' + (snappedM < 10 ? '0' : '') + snappedM;
	}

	// ۲. استقرار رویدادهای تقویم (جدول ۱۲) با انطباق هوشمند بر شبکه ۱۵ دقیقه‌ای و وضعیت واقعی لاگ
	entries.forEach(item => {
		var isCancelled = (parseInt(item.is_cancelled, 10) === 1 || item.status === 'cancelled');
		
		// اگر رویداد لغو شده است، اصلاً در جدول این روز رندر نشود تا اسلات آن کاملاً خالی و آزاد بماند
		if (isCancelled) {
			return;
		}

		var rawSt = (item.start_time || '').substring(0, 5);
		var rawEt = (item.end_time || '').substring(0, 5);
		var st = fmsParentSnapToGrid15(rawSt); // رُند کردن به شبکه ۱۵ دقیقه‌ای (مثلاً ۱۸:۵۰ به ۱۸:۴۵)
		var cellId = 'slot_' + st.replace(':', '_');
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

			// تشخیص هوشمند و قطعی وظایف پایه شهروندی
			var itemTitleStr = String(item.title || '');
			var hasCitKeyword = (itemTitleStr.indexOf('نماز') !== -1 || itemTitleStr.indexOf('تکلیف') !== -1 || itemTitleStr.indexOf('مشق') !== -1 || itemTitleStr.indexOf('فریضه') !== -1 || itemTitleStr.indexOf('پایه') !== -1);
			var isZeroPoints = (parseFloat(item.final_points) === 0 || item.final_points === '0.00' || !item.final_points);
			var isCit = (item.task_type === 'citizenship') || (hasCitKeyword && isZeroPoints);

			var cardBg = '#94a3b8';
			var cardBorder = '#64748b';
			var badgeText = 'رویداد امروز';

			if (isTaskRes) {
				if (actualLogStatus === 'parent_approved' || actualLogStatus === 'auto_approved') {
					cardBg = isCit ? '#0284c7' : '#7c3aed'; 
					cardBorder = isCit ? '#0369a1' : '#6d28d9'; 
					badgeText = isCit ? 'تایید شد (وظیفه پایه)' : 'تایید شد (' + (parseFloat(item.final_points) || 0) + ' سکه)';
				} else if (actualLogStatus === 'rejected') {
					cardBg = '#ef4444'; cardBorder = '#dc2626'; badgeText = 'رد شد';
				} else if (actualLogStatus === 'pending') {
					cardBg = '#f59e0b'; cardBorder = '#d97706'; badgeText = isCit ? 'در انتظار تایید (پایه)' : 'در انتظار تایید والد';
				} else {
					cardBg = isCit ? '#0284c7' : '#7c3aed'; cardBorder = isCit ? '#0369a1' : '#6d28d9'; badgeText = isCit ? 'وظیفه پایه' : 'تعهد کاری';
				}
			} else if (isVoluntary) {
				cardBg = '#f59e0b'; cardBorder = '#d97706'; badgeText = 'کار داوطلبانه';
			} else if (isRoutine) {
				cardBg = '#475569'; cardBorder = '#334155'; badgeText = 'رویداد روتین';
			}

			var cardTxt = isCancelled ? '#94a3b8' : '#ffffff';
			var itemKey = item.log_id ? ('item_log_' + item.log_id) : ('item_ev_' + item.id);
			fmsScheduleLoadedItems[itemKey] = {
				kind: isTaskRes ? 'task' : 'event',
				id: item.log_id ? item.log_id : item.id,
				task_id: item.task_id || 0,
				title: item.title,
				start: rawSt,
				end: rawEt,
				duration: dur,
				is_routine: isRoutine,
				is_voluntary: isVoluntary,
				is_cancelled: isCancelled,
				status: actualLogStatus,
				points: item.final_points || '',
				feedback: item.parent_feedback || '',
				task_type: isCit ? 'citizenship' : (item.task_type || 'value'),
				is_past: isPast
			};

			cell.innerHTML = `
				<div onclick="fmsParentClickItemByKey('${itemKey}')" style="position:absolute; top:2px; right:4px; left:4px; height:${totalHeightPx}px; z-index:25; background:${cardBg}; border:1.5px solid ${cardBorder}; color:${cardTxt}; border-radius:8px; padding:6px 12px; display:flex; justify-content:space-between; align-items:flex-start; cursor:pointer; pointer-events:auto; box-shadow:0 3px 8px rgba(0,0,0,0.12); box-sizing:border-box; overflow:hidden;">
					<div style="display:flex; flex-direction:column; gap:4px; overflow:hidden;">
						<div style="display:flex; align-items:center; gap:8px;">
							<span style="font-size:10px; font-weight:bold; background:rgba(255,255,255,0.25); padding:2px 6px; border-radius:4px;">${rawSt} تا ${rawEt} (${dur}د)</span>
							<span style="font-size:9.5px; background:rgba(0,0,0,0.2); padding:1px 5px; border-radius:4px;">${badgeText}</span>
						</div>
						<strong style="font-size:13px; margin-top:2px; ${isCancelled ? 'text-decoration:line-through;' : ''}">${item.title}</strong>
					</div>
					<span style="font-size:11px; background:rgba(255,255,255,0.2); padding:2px 8px; border-radius:6px; flex-shrink:0;">${isTaskRes ? '🔍' : '✏️'} جزئیات</span>
				</div>
			`;

			fmsMarkSlotAsOccupied(st, span);
		}
	});

	// ۳. استقرار کارهای در حال اقدام یا گزارش‌شده (از لاگ‌ها - بدون تکرار موارد مستقرشده در جدول ۱۲)
	inProgress.forEach(task => {
		if (fmsScheduleLoadedItems['item_log_' + task.log_id]) {
			return;
		}

		var pt = task.planned_time ? task.planned_time.substring(0, 5) : '';
		var dur = parseInt(task.duration, 10) || 30;
		var span = Math.max(1, Math.round(dur / 15));

		if (!pt) {
			pt = fmsFindAvailableSlot(task.scheduled_slot || 'afternoon', span);
		}

		if (pt) {
			var snapPt = fmsParentSnapToGrid15(pt);
			var cellId = 'slot_' + snapPt.replace(':', '_');
			var cell = document.getElementById(cellId);
			if (cell) {
				var totalHeightPx = (span * 36) - 4;

				var isVol = (parseInt(task.is_voluntary, 10) === 1);
				var taskTitleStr = String(task.title || '');
				var hasCitKw = (taskTitleStr.indexOf('نماز') !== -1 || taskTitleStr.indexOf('تکلیف') !== -1 || taskTitleStr.indexOf('مشق') !== -1 || taskTitleStr.indexOf('فریضه') !== -1 || taskTitleStr.indexOf('پایه') !== -1);
				var isCit = (task.task_type === 'citizenship') || (hasCitKw && (parseFloat(task.final_points) === 0 || task.final_points === '0.00' || !task.final_points));

				var cardBg = isVol ? '#f59e0b' : (isCit ? '#0284c7' : '#7c3aed');
				var cardBorder = isVol ? '#d97706' : (isCit ? '#0369a1' : '#6d28d9');
				var badgeText = isVol ? 'داوطلبانه' : (isCit ? 'وظیفه پایه' : 'ارزش‌آفرین');

				var itemKey = 'item_log_' + task.log_id;
				fmsScheduleLoadedItems[itemKey] = {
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
					task_type: isCit ? 'citizenship' : (task.task_type || 'value'),
					is_past: isPast
				};

				cell.innerHTML = `
					<div onclick="fmsParentClickItemByKey('${itemKey}')" style="position:absolute; top:2px; right:4px; left:4px; height:${totalHeightPx}px; z-index:20; background:${cardBg}; border:1.5px solid ${cardBorder}; color:#ffffff; border-radius:8px; padding:6px 12px; display:flex; justify-content:space-between; align-items:flex-start; cursor:pointer; pointer-events:auto; box-shadow:0 3px 8px rgba(0,0,0,0.12); box-sizing:border-box; overflow:hidden;">
						<div style="display:flex; flex-direction:column; gap:4px; overflow:hidden;">
							<div style="display:flex; align-items:center; gap:8px;">
								<span style="font-size:10px; font-weight:bold; background:rgba(255,255,255,0.25); padding:2px 6px; border-radius:4px;">${pt} (${dur}د)</span>
								<span style="font-size:9.5px; background:rgba(0,0,0,0.2); padding:1px 5px; border-radius:4px;">${badgeText} (${task.log_status})</span>
							</div>
							<strong style="font-size:13px; margin-top:2px;">${task.title}</strong>
						</div>
						<span style="font-size:11px; background:rgba(255,255,255,0.2); padding:2px 8px; border-radius:6px; flex-shrink:0;">🔍 جزئیات</span>
					</div>
				`;

				fmsMarkSlotAsOccupied(snapPt, span);
			}
		}
	});

// ۴. چیدمان وظایف پایه و ارزش‌آفرین آزاد در اسلات‌های خالی (با رعایت ایزولاسیون کامل دیروز و فردا)
	if (!isPast) {
		availTasks.forEach(at => {
			var dur = parseInt(at.duration, 10) || 15;
			var span = Math.max(1, Math.round(dur / 15));
			var slotKey = fmsFindAvailableSlot(at.scheduled_slot || 'morning', span);

			if (slotKey) {
				var cellId = 'slot_' + slotKey.replace(':', '_');
				var cell = document.getElementById(cellId);
				if (cell) {
					var totalHeightPx = (span * 36) - 4;
					var isCit = (at.type === 'citizenship');

					var itemKey = 'item_task_' + at.id;
					fmsScheduleLoadedItems[itemKey] = {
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

					var statusBadge = isTomorrow ? '⏳ هنوز زمانش نرسیده' : 'آماده جانمایی';

					cell.innerHTML = `
						<div onclick="fmsParentClickItemByKey('${itemKey}')" style="position:absolute; top:2px; right:4px; left:4px; height:${totalHeightPx}px; z-index:20; background:${isCit ? '#e0f2fe' : '#f3e8ff'}; border:1.5px dashed ${isCit ? '#0284c7' : '#7c3aed'}; color:${isCit ? '#0369a1' : '#6b21a8'}; border-radius:8px; padding:4px 10px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; box-sizing:border-box; box-shadow:0 2px 5px rgba(0,0,0,0.04); overflow:hidden;">
							<div style="display:flex; align-items:center; gap:8px; overflow:hidden;">
								<span style="font-size:10px; font-weight:bold; background:#ffffff; padding:2px 6px; border-radius:4px; color:#1e293b; flex-shrink:0;">${slotKey} (${dur}د)</span>
								<strong style="font-size:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${at.title}</strong>
								<span style="font-size:9.5px; background:rgba(0,0,0,0.08); padding:1px 5px; border-radius:4px; flex-shrink:0;">${statusBadge} (${isCit ? 'پایه' : 'ارزش‌آفرین'})</span>
							</div>
							<span style="font-size:11px; background:#ffffff; border:1px solid ${isCit ? '#bae6fd' : '#e9d5ff'}; padding:2px 8px; border-radius:6px; flex-shrink:0;">📌 جانمایی</span>
						</div>
					`;
					fmsMarkSlotAsOccupied(slotKey, span);
				}
			}
		});
	}
}

// آرایه سراسری اسلات‌های رزرو یا اشغال‌شده در رندر جاری
var fmsOccupiedSlotsMap = {};

function fmsMarkSlotAsOccupied(startTime, spanCount) {
	var parts = startTime.split(':');
	var totalMinutes = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);

	for (var i = 0; i < spanCount; i++) {
		var curH = Math.floor(totalMinutes / 60);
		var curM = totalMinutes % 60;
		if (curH >= 24) break;

		var tKey = (curH < 10 ? '0' : '') + curH + ':' + (curM < 10 ? '0' : '') + curM;
		fmsOccupiedSlotsMap[tKey] = true;

		var subLabel = (curH < 10 ? '0' : '') + curH + '_' + (curM < 10 ? '0' : '') + curM;
		var subCell = document.getElementById('slot_' + subLabel);
		if (subCell && i > 0) {
			subCell.innerHTML = '';
			subCell.setAttribute('data-occupied', '1');
			subCell.style.pointerEvents = 'none';
		}
		totalMinutes += 15;
	}
}

function fmsFindAvailableSlot(slotKey, requiredSpan) {
	requiredSpan = requiredSpan || 1;
	var startH = 6, endH = 12;
	if (slotKey === 'afternoon') { startH = 12; endH = 17; }
	else if (slotKey === 'evening') { startH = 17; endH = 21; }
	else if (slotKey === 'night') { startH = 21; endH = 24; }

	for (var h = startH; h < endH; h++) {
		for (var m = 0; m < 60; m += 15) {
			var candidateTime = (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
			
			// بررسی خالی بودن تمامی اسلات‌های پیوسته مورد نیاز برای این کار
			var isFit = true;
			var checkMin = h * 60 + m;
			for (var s = 0; s < requiredSpan; s++) {
				var chkH = Math.floor(checkMin / 60);
				var chkM = checkMin % 60;
				if (chkH >= endH) { isFit = false; break; }
				var chkKey = (chkH < 10 ? '0' : '') + chkH + ':' + (chkM < 10 ? '0' : '') + chkM;
				if (fmsOccupiedSlotsMap[chkKey]) {
					isFit = false;
					break;
				}
				checkMin += 15;
			}

			if (isFit) {
				return candidateTime;
			}
		}
	}
	return null;
}

// پاپ‌آپ دوگانه لمس اسلات خالی (Tap-to-Range)
function fmsParentOpenTapModal(startTime) {
	var childId = document.getElementById('fms_sch_active_child').value;
	var dateStr = document.getElementById('fms_sch_active_date').value;
	var todayDate = '<?php echo current_time( "Y-m-d" ); ?>';

	if (dateStr < todayDate) {
		fmsShowToast('روزهای گذشته در حالت فقط‌خواندنی هستند.', 'warning', 3000);
		return;
	}

	var modalHtml = `
		<div style="display:flex; border-bottom:2px solid #e2e8f0; margin-bottom:14px; gap:8px;">
			<button type="button" id="m_tab_sch" class="fms-modal-subtab" onclick="fmsParentSubTab('sch')" style="flex:1; padding:8px; border:none; background:transparent; border-bottom:3px solid #2563eb; font-weight:bold; color:#2563eb; cursor:pointer;">📅 ثبت در خط زمان</button>
			<button type="button" id="m_tab_vol" class="fms-modal-subtab" onclick="fmsParentSubTab('vol')" style="flex:1; padding:8px; border:none; background:transparent; border-bottom:3px solid transparent; font-weight:bold; color:#64748b; cursor:pointer;">🌟 ثبت کار داوطلبانه</button>
		</div>

<!-- تب اول: ثبت رویداد خط زمان -->
		<div id="m_pane_sch">
			<form onsubmit="return fmsParentSaveEvent(this);">
				<input type="hidden" name="schedule_date" value="${dateStr}">
				<input type="hidden" name="child_id" value="${childId}">

				<div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:10px 14px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center;">
					<label style="font-size:12px; font-weight:bold; color:#0369a1;">🕒 ساعت شروع فعالیت:</label>
					<input type="time" name="start_time" value="${startTime}" step="900" required class="fms-input" style="padding:4px 8px; font-size:13px; font-weight:bold; border-radius:6px; border:1.5px solid #2563eb; text-align:center; direction:ltr;">
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#334155;">عنوان فعالیت:</label>
					<input type="text" name="title" class="fms-input" required placeholder="مدرسه، کلاس زبان، باشگاه، مطالعه..." style="width:100%;">
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#334155;">نوع رویداد:</label>
					<div style="display:flex; gap:16px;">
						<label style="font-size:12px; cursor:pointer; display:flex; align-items:center; gap:4px;">
							<input type="radio" name="event_mode" value="single" checked onchange="document.getElementById('m_rec_box').style.display='none';"> رویداد موردی (همین روز)
						</label>
						<label style="font-size:12px; cursor:pointer; display:flex; align-items:center; gap:4px;">
							<input type="radio" name="event_mode" value="routine" onchange="document.getElementById('m_rec_box').style.display='block';"> رویداد روتین (تکرارشونده)
						</label>
					</div>
				</div>

				<div id="m_rec_box" style="display:none; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:10px; padding:12px; margin-bottom:12px; font-size:11px;">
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
						<label style="font-weight:bold; cursor:pointer; display:flex; align-items:center; gap:6px; color:#1e40af;">
							<input type="checkbox" name="is_biweekly" value="1" onchange="document.getElementById('m_interval_val').value = this.checked ? '2' : '1';">
							🔄 تکرار یک‌هفته‌درمیان (شیفت چرخشی مدرسه/کلاس)
						</label>
						<input type="hidden" name="recurrence_interval" id="m_interval_val" value="1">
					</div>
				</div>

				<div class="fms-form-group" style="margin-bottom:14px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#334155;">مدت زمان:</label>
					<select name="duration" class="fms-input" style="width:100%;">
						<option value="15">۱۵ دقیقه</option>
						<option value="30">۳۰ دقیقه</option>
						<option value="45">۴۵ دقیقه</option>
						<option value="60" selected>۱ ساعت</option>
						<option value="90">۱.۵ ساعت</option>
						<option value="120">۲ ساعت</option>
						<option value="180">۳ ساعت</option>
						<option value="240">۴ ساعت (نیم‌شیفت)</option>
						<option value="300">۵ ساعت</option>
						<option value="360">۶ ساعت (شیفت مدرسه)</option>
						<option value="420">۷ ساعت</option>
						<option value="480">۸ ساعت (شیفت کامل)</option>
					</select>
				</div>

				<button type="submit" class="fms-btn-submit" style="width:100%;">📌 ثبت در خط زمان</button>
			</form>
		</div>

		<!-- تب دوم: ثبت کار داوطلبانه -->
		<div id="m_pane_vol" style="display:none;">
			<form onsubmit="return fmsParentSaveVoluntary(this);">
				<input type="hidden" name="schedule_date" value="${dateStr}">
				<input type="hidden" name="child_id" value="${childId}">

				<div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:8px 12px; margin-bottom:12px; font-size:11.5px; color:#b45309;">
					⚡ کار داوطلبانه پس از ثبت، مستقیماً به عنوان کار انجام‌شده با ۲۵٪ بونوس در سیستم منظور می‌گردد.
				</div>

				<div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:10px 14px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center;">
					<label style="font-size:12px; font-weight:bold; color:#0369a1;">🕒 ساعت شروع کار:</label>
					<input type="time" name="start_time" value="${startTime}" step="900" required class="fms-input" style="padding:4px 8px; font-size:13px; font-weight:bold; border-radius:6px; border:1.5px solid #2563eb; text-align:center; direction:ltr;">
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#334155;">عنوان کار داوطلبانه:</label>
					<input type="text" name="title" class="fms-input" required placeholder="کمک در چیدمان میز، نظافت..." style="width:100%;">
				</div>

				<div class="fms-form-group" style="margin-bottom:14px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#334155;">مدت زمان واقعی (دقیقه):</label>
					<input type="number" name="duration" value="30" min="5" step="5" class="fms-input" style="width:100%;">
				</div>

				<button type="submit" class="fms-btn-submit" style="background:#d97706; width:100%;">🌟 ثبت کار داوطلبانه</button>
			</form>
		</div>
	`;

	fmsOpenModal('➕ جانمایی فعالیت در ساعت ' + startTime, modalHtml);
}

function fmsParentSubTab(tab) {
	if (tab === 'sch') {
		document.getElementById('m_pane_sch').style.display = 'block';
		document.getElementById('m_pane_vol').style.display = 'none';
		document.getElementById('m_tab_sch').style.color = '#2563eb';
		document.getElementById('m_tab_sch').style.borderBottomColor = '#2563eb';
		document.getElementById('m_tab_vol').style.color = '#64748b';
		document.getElementById('m_tab_vol').style.borderBottomColor = 'transparent';
	} else {
		document.getElementById('m_pane_sch').style.display = 'none';
		document.getElementById('m_pane_vol').style.display = 'block';
		document.getElementById('m_tab_vol').style.color = '#d97706';
		document.getElementById('m_tab_vol').style.borderBottomColor = '#d97706';
		document.getElementById('m_tab_sch').style.color = '#64748b';
		document.getElementById('m_tab_sch').style.borderBottomColor = 'transparent';
	}
}

function fmsParentSaveEvent(form) {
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
	
	// ارسال تناوب چرخشی
	var recInterval = formData.get('recurrence_interval') || '1';
	formData.append('recurrence_interval', isRoutine ? recInterval : '1');

	formData.append('nonce', document.getElementById('fms_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(data => {
		if (data && data.success) {
			fmsShowToast(data.data && data.data.message ? data.data.message : 'رویداد برای امروز لغو شد.', 'info', 3000);
			fmsCloseModal();
			// تأخیر کوتاه ۱۰۰ میلی‌ثانیه‌ای برای اطمینان از اعمال کوئری دیتابیس قبل از بازخوانی
			setTimeout(function() {
				fmsParentFetchAndRenderSchedule();
			}, 100);
		} else {
			fmsShowToast((data && data.data && data.data.message) ? data.data.message : 'خطا در لغو رویداد', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در ارتباط با سرور', 'error', 3500));

	return false;
}

function fmsParentSaveVoluntary(form) {
	var formData = new FormData(form);
	var sTime = formData.get('start_time');
	var dur   = parseInt(formData.get('duration'), 10) || 30;

	var parts = sTime.split(':');
	var endMin = parseInt(parts[0], 10)*60 + parseInt(parts[1], 10) + dur;
	var eH = Math.floor(endMin / 60);
	var eM = endMin % 60;
	var endTime = (eH < 10 ? '0' : '') + eH + ':' + (eM < 10 ? '0' : '') + eM;

	formData.append('action', 'fms_save_schedule_slot');
	formData.append('end_time', endTime);
	formData.append('block_type', 'voluntary');
	formData.append('slot_type', 'voluntary');
	formData.append('nonce', document.getElementById('fms_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(res => {
		if (res && res.success) {
			fmsShowToast('کار داوطلبانه با موفقیت ثبت و ارسال شد.', 'success', 3000);
			fmsCloseModal();
			fmsParentFetchAndRenderSchedule();
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در ثبت', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در ارتباط با سرور', 'error', 3500));

	return false;
}

// کلیک روی کارت و نمایش پاپ‌آپ‌های ۵ گانه متناظر با وضعیت سند
function fmsParentClickItemByKey(itemKey) {
	var item = fmsScheduleLoadedItems[itemKey];
	if (!item) return;

	var modalBody = '';

	if (item.kind === 'event') {
		var cancelAction = '';
		if (!item.is_cancelled && item.is_routine && !item.is_past) {
			cancelAction = `
				<button type="button" onclick="fmsParentCancelInstance(${item.id})" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:8px 14px; border-radius:8px; font-weight:bold; cursor:pointer;">
					🚫 لغو فقط برای همین روز (تعطیلی/استثنا)
				</button>
			`;
		}

		var deleteAction = (!item.is_past) ? `
			<button type="button" onclick="fmsParentDeleteSlot(${item.id})" style="background:none; border:none; color:#64748b; cursor:pointer; font-size:12px;">
				حذف کامل رویداد
			</button>
		` : '';

		modalBody = `
			<div style="font-size:13px; line-height:1.7;">
				<p><strong>عنوان رویداد:</strong> ${item.title}</p>
				<p><strong>ساعت:</strong> ${item.start} تا ${item.end} (${item.duration} دقیقه)</p>
				<p><strong>نوع:</strong> ${item.is_voluntary ? 'کار داوطلبانه' : (item.is_routine ? 'روتین هفتگی' : 'رویداد در امروز')}</p>
				${item.is_cancelled ? '<p style="color:#dc2626; font-weight:bold;">⚠️ این رویداد برای امروز لغو شده است.</p>' : ''}

				<div style="display:flex; justify-content:space-between; margin-top:16px; border-top:1px solid #e2e8f0; padding-top:12px;">
					${cancelAction}
					${deleteAction}
				</div>
			</div>
		`;
		fmsOpenModal('📋 جزئیات رویداد', modalBody);

	} else if (item.kind === 'task') {
		// کار در حال اجرا، در انتظار یا بررسی‌شده
		if (item.status === 'in_progress' && !item.is_past) {
			// وضعیت در حال اجرا در روز جاری: باز شدن پاپ‌آپ گزارش اتمام کار
			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>عنوان وظیفه:</strong> ${item.title}</p>
					<p style="color:#0284c7; font-weight:bold;">وضعیت: در حال اجرا</p>

					<form onsubmit="return fmsParentSubmitTaskClaim(this);" style="margin-top:12px; border-top:1px solid #e2e8f0; padding-top:12px;">
						<input type="hidden" name="log_id" value="${item.id}">

						<div class="fms-form-group" style="margin-bottom:10px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px;">⏱️ زمان واقعی صرف‌شده (دقیقه):</label>
							<input type="number" name="claimed_time" value="${item.duration}" min="1" max="600" required class="fms-input" style="width:100%;">
						</div>

						<div class="fms-form-group" style="margin-bottom:10px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px;">خودارزیابی کیفیت:</label>
							<select name="self_rating" class="fms-input" style="width:100%;">
								<option value="5">🌟 عالی</option>
								<option value="4">👏 خیلی خوب</option>
								<option value="3">👍 خوب</option>
								<option value="2">🤏 متوسط</option>
							</select>
						</div>

						<div class="fms-form-group" style="margin-bottom:12px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px;">یادداشت به والدین:</label>
							<textarea name="child_note" rows="2" class="fms-input" style="width:100%; font-family:inherit;" placeholder="توضیحات کوتاه درباره انجام کار..."></textarea>
						</div>

						<button type="submit" class="fms-btn-submit" style="width:100%;">✍️ ثبت گزارش و ارسال به والدین</button>
					</form>
				</div>
			`;
			fmsOpenModal('✍️ گزارش پایان کار', modalBody);
		} else {
			// کارنامه نهایی و عملکرد تاریخی (در انتظار، تاییدشده یا رهاشده در گذشته)
			var statusLabel = item.status;
			if (item.status === 'in_progress' && item.is_past) {
				statusLabel = 'رهاشده / انجام‌نشده در گذشته';
			}
			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>عنوان مأموریت:</strong> ${item.title}</p>
					<p><strong>وضعیت اقدام:</strong> <span style="font-weight:bold; color:#0284c7;">${statusLabel}</span></p>
					<p><strong>مدت زمان:</strong> ${item.duration} دقیقه</p>
					${item.feedback ? '<p style="background:#f0fdf4; border:1px solid #bbf7d0; padding:6px 10px; border-radius:6px; color:#166534;"><strong>💬 بازخورد والد:</strong> ' + item.feedback + '</p>' : ''}
					${item.points ? '<p style="color:#d97706; font-weight:bold;"><strong>امتیاز نهایی:</strong> ' + item.points + ' سکه</p>' : ''}
				</div>
			`;
			fmsOpenModal('📋 کارنامه و ارزیابی مأموریت', modalBody);
		}

	} else if (item.kind === 'available_task') {
		// وظیفه آماده جانمایی یا در وضعیت فردا
		if (item.status === 'upcoming') {
			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>عنوان:</strong> ${item.title}</p>
					<p><strong>نوع:</strong> ${item.task_type === 'citizenship' ? 'وظیفه پایه (شهروندی)' : 'کار ارزش‌آفرین'}</p>
					<p><strong>مدت زمان:</strong> ${item.duration} دقیقه</p>
					<div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:10px; color:#b45309; font-weight:bold; margin-top:12px;">
						⏳ این کار برای فردا برنامه‌ریزی شده و هنوز زمان پذیرش آن فرا نرسیده است.
					</div>
				</div>
			`;
			fmsOpenModal('⏳ هنوز زمانش نرسیده', modalBody);
		} else {
			var childId = document.getElementById('fms_sch_active_child').value;
			var dateStr = document.getElementById('fms_sch_active_date').value;

			modalBody = `
				<div style="font-size:13px; line-height:1.7;">
					<p><strong>عنوان وظیفه:</strong> ${item.title}</p>
					<p><strong>نوع:</strong> ${item.task_type === 'citizenship' ? 'وظیفه پایه (شهروندی - آماده اجرا)' : 'کار ارزش‌آفرین'}</p>
					<p><strong>مدت زمان تخمینی:</strong> ${item.duration} دقیقه</p>

					<form onsubmit="return fmsParentBookTaskSlot(this, ${item.id});" style="margin-top:14px; border-top:1px solid #e2e8f0; padding-top:12px;">
						<input type="hidden" name="task_id" value="${item.id}">
						<input type="hidden" name="schedule_date" value="${dateStr}">
						<input type="hidden" name="child_id" value="${childId}">
						<input type="hidden" name="duration" value="${item.duration}">

						<div class="fms-form-group" style="margin-bottom:12px;">
							<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#334155;">انتخاب ساعت شروع اجرا:</label>
							<input type="time" name="start_time" value="${item.start}" required class="fms-input" style="width:100%; text-align:center; direction:ltr;">
						</div>

						<button type="submit" class="fms-btn-submit" style="width:100%;">📌 جانمایی و آغاز مأموریت</button>
					</form>
				</div>
			`;
			fmsOpenModal('📌 جانمایی وظیفه در تقویم', modalBody);
		}
	}
}

// ثبت ایجکس گزارش کار
function fmsParentSubmitTaskClaim(form) {
	var formData = new FormData(form);
	formData.append('action', 'fms_schedule_claim_task');
	formData.append('nonce', document.getElementById('fms_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(res => {
		if (res && res.success) {
			fmsShowToast('گزارش کار با موفقیت ثبت شد.', 'success', 3000);
			fmsCloseModal();
			fmsParentFetchAndRenderSchedule();
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در ثبت گزارش', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در ارتباط با سرور', 'error', 3500));

	return false;
}

// ثبت ایجکس جانمایی وظیفه
function fmsParentBookTaskSlot(form, taskId) {
	var formData = new FormData(form);
	formData.append('action', 'fms_book_schedule_slot');
	formData.append('nonce', document.getElementById('fms_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(res => {
		if (res && res.success) {
			fmsShowToast('وظیفه با موفقیت در ساعت مشخص جانمایی شد.', 'success', 3000);
			fmsCloseModal();
			fmsParentFetchAndRenderSchedule();
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در جانمایی', 'error', 3500);
		}
	})
	.catch(() => fmsShowToast('خطا در برقراری ارتباط با سرور', 'error', 3500));

	return false;
}

// لغو موردی رویداد امروز
function fmsParentCancelInstance(scheduleId) {
	if (!confirm('آیا از لغو این رویداد صرفاً برای امروز اطمینان دارید؟\n(الگوی روتین هفتگی برای روزهای بعد دست‌نخورده باقی می‌ماند)')) return;

	var formData = new FormData();
	formData.append('action', 'fms_cancel_routine_today');
	formData.append('schedule_id', scheduleId);
	formData.append('schedule_date', document.getElementById('fms_sch_active_date').value);
	formData.append('nonce', document.getElementById('fms_sch_nonce').value);

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(res => res.json())
	.then(data => {
		if (data && data.success) {
			fmsShowToast('رویداد برای امروز لغو شد.', 'info', 3000);
			fmsCloseModal();
			fmsParentFetchAndRenderSchedule();
		} else {
			fmsShowToast('خطا در لغو رویداد', 'error', 3500);
		}
	});
}

// حذف کامل رویداد
function fmsParentDeleteSlot(slotId) {
	if (!confirm('آیا از حذف کامل این رویداد اطمینان دارید؟')) return;

	var formData = new FormData();
	formData.append('action', 'fms_delete_schedule_slot');
	formData.append('slot_id', slotId);
	
	var nonceEl = document.getElementById('fms_sch_nonce');
	if (nonceEl) {
		formData.append('nonce', nonceEl.value);
		formData.append('_ajax_nonce', nonceEl.value);
	}

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(data) {
		if (data && data.success) {
			fmsShowToast(data.data && data.data.message ? data.data.message : 'رویداد حذف شد.', 'info', 3000);
			fmsCloseModal();
			fmsParentFetchAndRenderSchedule();
		} else {
			fmsShowToast((data && data.data && data.data.message) ? data.data.message : 'خطا در حذف رویداد', 'error', 3500);
		}
	})
	.catch(function(err) {
		fmsShowToast('خطا در برقراری ارتباط با سرور.', 'error', 3500);
	});
}

document.addEventListener("DOMContentLoaded", function() {
	fmsParentFetchAndRenderSchedule();
});
</script>