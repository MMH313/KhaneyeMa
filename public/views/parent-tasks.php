<?php
/**
 * سربرگ اختصاصی مدیریت کارهای والدین در کادر اپلیکیشن
 * نسخه ۱.۴.۲ پایدار و کاملاً ایزوله
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'FMS_Admin' ) && defined( 'FMS_PLUGIN_DIR' ) && file_exists( FMS_PLUGIN_DIR . 'admin/class-fms-admin.php' ) ) {
	require_once FMS_PLUGIN_DIR . 'admin/class-fms-admin.php';
}

global $wpdb;
$tasks_table = $wpdb->prefix . 'fms_tasks';
$current_url = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

$family_users = array();
if ( class_exists( 'FMS_Auth' ) && method_exists( 'FMS_Auth', 'get_children' ) ) {
	$family_users = FMS_Auth::get_children();
} else {
	$family_users = get_users( array( 'role__not_in' => array( 'administrator' ) ) );
}
if ( ! is_array( $family_users ) ) $family_users = array();

$today_date_str    = current_time( 'Y-m-d' );
$tomorrow_ts       = current_time( 'timestamp' ) + 86400;
$tomorrow_date_str = date( 'Y-m-d', $tomorrow_ts );

// مقادیر پیش‌فرض تاریخ شمسی
$cur_y = 1403; $cur_m = 1; $cur_d = 1;
$tom_y = 1403; $tom_m = 1; $tom_d = 2;

if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
	$today_ts = current_time( 'timestamp' );
	$jal_c = FMS_Admin::gregorian_to_jalali( (int)date('Y', $today_ts), (int)date('m', $today_ts), (int)date('d', $today_ts) );
	if ( is_array( $jal_c ) && count( $jal_c ) >= 3 ) {
		$cur_y = (int)$jal_c[0]; $cur_m = (int)$jal_c[1]; $cur_d = (int)$jal_c[2];
	}
	$jal_t = FMS_Admin::gregorian_to_jalali( (int)date('Y', $tomorrow_ts), (int)date('m', $tomorrow_ts), (int)date('d', $tomorrow_ts) );
	if ( is_array( $jal_t ) && count( $jal_t ) >= 3 ) {
		$tom_y = (int)$jal_t[0]; $tom_m = (int)$jal_t[1]; $tom_d = (int)$jal_t[2];
	}
}

// ۱. واکشی الگوهای روتین مادر فعال (ایزوله در تب روتین)
$routine_tasks = $wpdb->get_results( "
	SELECT * FROM {$tasks_table} 
	WHERE is_recurring = 1 
	  AND ( parent_task_id IS NULL OR parent_task_id = 0 )
	  AND status != 'cancelled'
	ORDER BY id DESC
" );
if ( ! is_array( $routine_tasks ) ) $routine_tasks = array();

// ۲. واکشی کارهای صادرشده برای فردا
$tomorrow_tasks = $wpdb->get_results( $wpdb->prepare( "
	SELECT * FROM {$tasks_table} 
	WHERE status != 'cancelled'
	  AND (
	      ( is_recurring = 0 AND ( ( start_date IS NOT NULL AND start_date >= %s ) OR ( deadline IS NOT NULL AND DATE(deadline) >= %s ) ) )
	      OR ( title LIKE %s )
	  )
	ORDER BY id DESC
", $tomorrow_date_str, $tomorrow_date_str, '%[' . $wpdb->esc_like( $tomorrow_date_str ) . ']%' ) );
if ( ! is_array( $tomorrow_tasks ) ) $tomorrow_tasks = array();

// ۳. واکشی جامع و پایدار وظایف فعال امروز (حذف الگوهای مادر روتین که منحصراً در تب روتین هستند)
$today_tasks = $wpdb->get_results( $wpdb->prepare( "
	SELECT * FROM {$tasks_table} 
	WHERE status != 'cancelled'
	  AND ( is_recurring = 0 OR ( parent_task_id IS NOT NULL AND parent_task_id > 0 ) )
	  AND (
	      ( start_date IS NOT NULL AND start_date <= %s )
	      OR ( ( start_date IS NULL OR start_date = '' ) AND deadline IS NOT NULL AND DATE(deadline) >= %s )
	      OR ( ( start_date IS NULL OR start_date = '' ) AND ( deadline IS NULL OR deadline = '' ) )
	      OR ( is_bounty = 1 AND status = 'active' )
	  )
	  AND ( deadline IS NULL OR deadline = '' OR DATE(deadline) >= %s OR is_bounty = 1 )
	  AND ( start_date IS NULL OR start_date < %s )
	ORDER BY id DESC
", $today_date_str, $today_date_str, $today_date_str, $tomorrow_date_str ) );
if ( ! is_array( $today_tasks ) ) $today_tasks = array();

// ادغام امن جهت ساخت دیتا برای مودال ویرایش
$tasks = array_merge( $routine_tasks, $today_tasks, $tomorrow_tasks );

// ساخت آرایه دیتای مودال ویرایش
$tasks_json = array();
foreach ( $tasks as $t ) {
	$jy = ''; $jm = ''; $jd = ''; $th = '20'; $tm = '00';
	if ( ! empty( $t->deadline ) && class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
		$g_ts = strtotime( $t->deadline );
		$jal = FMS_Admin::gregorian_to_jalali( (int)date('Y', $g_ts), (int)date('m', $g_ts), (int)date('d', $g_ts) );
		if ( is_array( $jal ) && count( $jal ) >= 3 ) {
			$jy = $jal[0]; $jm = $jal[1]; $jd = $jal[2];
		}
		$th = date('H', $g_ts);
		$tm = date('i', $g_ts);
	}

	$st_h = '08'; $st_m = '00';
	if ( ! empty( $t->start_time ) ) {
		$parts = explode( ':', (string)$t->start_time );
		$st_h  = isset( $parts[0] ) ? str_pad( trim( $parts[0] ), 2, '0', STR_PAD_LEFT ) : '08';
		$st_m  = isset( $parts[1] ) ? str_pad( trim( $parts[1] ), 2, '0', STR_PAD_LEFT ) : '00';
	}

	$tasks_json[] = array(
		'id'             => (int)$t->id,
		'title'          => (string)$t->title,
		'type'           => (string)$t->type,
		'difficulty'     => (float)$t->difficulty_multiplier,
		'max_time'       => (int)$t->max_time_allowed,
		'estimated_time' => isset($t->estimated_time) ? (int)$t->estimated_time : (int)$t->max_time_allowed,
		'expectations'   => isset($t->expectations) ? (string)$t->expectations : '',
		'start_time'     => ! empty($t->start_time) ? (string)$t->start_time : '',
		'st_h'           => $st_h,
		'st_m'           => $st_m,
		's_jy'           => $cur_y,
		's_jm'           => $cur_m,
		's_jd'           => $cur_d,
		'assigned_to'    => (int)$t->assigned_to,
		'assigned_users' => isset($t->assigned_users) ? (string)$t->assigned_users : '',
		'is_shared'      => (int)$t->is_shared,
		'is_recurring'   => (int)$t->is_recurring,
		'recurring_days' => (string)$t->recurring_days,
		'scheduled_slot' => isset($t->scheduled_slot) ? (string)$t->scheduled_slot : 'morning',
		'status'         => (string)$t->status,
		'jy'             => $jy,
		'jm'             => $jm,
		'jd'             => $jd,
		'th'             => $th,
		'tm'             => $tm
	);
}
?>

<!-- نوار ابزار بالای مدیریت کارهای والدین -->
<div style="background:#ffffff; border-radius:14px; padding:14px 18px; box-shadow:0 2px 6px rgba(0,0,0,0.03); border:1px solid #e2e8f0; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
	<div style="display:flex; align-items:center; gap:10px;">
		<button type="button" onclick="fmsOpenCreateTaskModal()" style="background:#2563eb; color:#ffffff; border:none; padding:10px 20px; border-radius:10px; font-size:13px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 3px 8px rgba(37,99,235,0.25);">
			<span>➕ تعریف ماموریت جدید</span>
		</button>
	</div>

	<!-- دکمه تحریک دستی تولید کارهای فردا -->
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin:0;">
		<input type="hidden" name="action" value="fms_manual_generate_tomorrow_tasks">
		<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
		<?php wp_nonce_field( 'fms_gen_tasks_action', 'fms_gen_tasks_nonce' ); ?>
		<button type="submit" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; padding:9px 15px; border-radius:10px; font-size:12.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
			<span>⚡ تولید کارهای روتین فردا</span>
		</button>
	</form>
</div>

<!-- مخزن پنهان قالب فرم تعریف و ویرایش کار والدین -->
<div id="fms_parent_task_modal_template" style="display:none;">
	<form id="fms_task_form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display:flex; flex-direction:column; gap:14px;">
		<input type="hidden" name="action" value="fms_save_task">
		<input type="hidden" name="task_id" id="form_task_id" value="0">
		<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
		<?php wp_nonce_field( 'fms_save_task_action', 'fms_save_task_nonce' ); ?>

		<!-- خط اول: عنوان، نوع و وضعیت -->
		<div style="display:grid; grid-template-columns: 2fr 1fr 1fr; gap:10px; align-items:end;">
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">عنوان کار:</label>
				<input type="text" name="task_title" id="form_title" placeholder="مثال: مرتب کردن اتاق یا حل تمرین ریاضی" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; box-sizing:border-box;" required>
			</div>
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">نوع کار:</label>
				<select name="task_type" id="form_type" style="width:100%; padding:9px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
					<option value="citizenship">وظیفه پایه (شهروندی)</option>
					<option value="value">امتیازی (ارزش‌آفرین)</option>
				</select>
			</div>
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">وضعیت اولیه:</label>
				<select name="task_status" id="form_status" style="width:100%; padding:9px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
					<option value="active">فعال</option>
					<option value="expired">غیرفعال / پیش‌نویس</option>
				</select>
			</div>
		</div>

		<!-- خط دوم: زمان استاندارد و انتظارات -->
		<div style="display:grid; grid-template-columns: 1fr 2fr; gap:10px; align-items:start;">
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">زمان استاندارد (دقیقه):</label>
				<input type="number" name="estimated_time" id="form_estimated_time" value="30" min="1" max="600" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; box-sizing:border-box;">
			</div>
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">انتظارات و ملاک‌های قبولی والد:</label>
				<textarea name="expectations" id="form_expectations" rows="2" placeholder="ملاک‌های قبولی کار..." style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; box-sizing:border-box; font-family:inherit;"></textarea>
			</div>
		</div>

		<!-- باکس تخصیص هوشمند -->
		<div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:12px;">
			<label style="font-size:12.5px; font-weight:bold; color:#0f172a; display:block; margin-bottom:6px;">🎯 نحوه تخصیص ماموریت:</label>
			<div style="display:flex; gap:12px; margin-bottom:10px; flex-wrap:wrap;">
				<label style="font-size:11.5px; color:#1e293b; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
					<input type="radio" name="assign_mode" id="mode_single" value="single" checked onchange="fmsToggleAssignMode(this.value)"> عادی (یک یا چند فرزند)
				</label>
				<label style="font-size:11.5px; color:#2563eb; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
					<input type="radio" name="assign_mode" id="mode_parallel" value="parallel" onchange="fmsToggleAssignMode(this.value)"> 👥 تخصیص موازی همگانی
				</label>
				<label style="font-size:11.5px; color:#7c3aed; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
					<input type="radio" name="assign_mode" id="mode_team" value="team" onchange="fmsToggleAssignMode(this.value)"> 🤝 تیمی مشارکتی
				</label>
			</div>

			<div style="display:flex; gap:8px; flex-wrap:wrap;">
				<?php foreach($family_users as $u): ?>
					<label style="display:inline-flex; align-items:center; gap:5px; background:#fff; padding:5px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:11.5px; cursor:pointer;">
						<input type="checkbox" name="assigned_users[]" id="assign_user_<?php echo $u->ID; ?>" value="<?php echo esc_attr( $u->ID ); ?>" class="fms-assigned-user-chk">
						<span>👤 <?php echo esc_html( $u->display_name ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
			<small id="fms_app_assign_hint" style="color:#64748b; font-size:10.5px; margin-top:4px; display:block;">* در صورت انتخاب چند فرزند در حالت عادی، برای هر فرزند یک کار مستقل ثبت می‌شود.</small>
		</div>

		<!-- خط تاریخ و ساعت شروع صلب کار -->
		<div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:12px; display:flex; flex-direction:column; gap:10px;">
			<div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:10px; align-items:end;">
				<div>
					<label style="font-size:12px; font-weight:bold; color:#1e293b; display:block; margin-bottom:4px;">📅 تاریخ شروع کار:</label>
					<div style="display:flex; gap:4px; align-items:center;">
						<select name="start_date_day" id="form_start_day" style="flex:1; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
							<?php for ( $i = 1; $i <= 31; $i++ ) { ?>
								<option value="<?php echo $i; ?>" <?php selected( $cur_d, $i ); ?>><?php echo $i; ?></option>
							<?php } ?>
						</select>
						<select name="start_date_month" id="form_start_month" style="flex:1.4; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
							<?php 
							$months = array( 1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند' );
							foreach ( $months as $num => $name ) { ?>
								<option value="<?php echo $num; ?>" <?php selected( $cur_m, $num ); ?>><?php echo $name; ?></option>
							<?php } ?>
						</select>
						<select name="start_date_year" id="form_start_year" style="flex:1.4; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
							<?php for ( $i = $cur_y; $i <= $cur_y + 5; $i++ ) { ?>
								<option value="<?php echo $i; ?>" <?php selected( $cur_y, $i ); ?>><?php echo $i; ?></option>
							<?php } ?>
						</select>
					</div>
				</div>
				<div>
					<label style="font-size:12px; font-weight:bold; color:#1e293b; display:block; margin-bottom:4px;">⏰ ساعت شروع (صلب):</label>
					<div style="display:flex; gap:4px; align-items:center; direction:ltr;">
						<select name="start_time_hour" id="form_start_hour" onchange="fmsSyncSlotFromStartTime()" style="flex:1; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center; font-weight:bold;">
							<?php for ( $i = 0; $i <= 23; $i++ ) { $val = str_pad( $i, 2, '0', STR_PAD_LEFT ); ?>
								<option value="<?php echo $val; ?>" <?php selected( '08', $val ); ?>><?php echo $val; ?></option>
							<?php } ?>
						</select>
						<span style="font-weight:bold; color:#64748b;">:</span>
						<select name="start_time_minute" id="form_start_minute" onchange="fmsSyncSlotFromStartTime()" style="flex:1; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center; font-weight:bold;">
							<?php for ( $i = 0; $i <= 55; $i += 5 ) { $val = str_pad( $i, 2, '0', STR_PAD_LEFT ); ?>
								<option value="<?php echo $val; ?>" <?php selected( '00', $val ); ?>><?php echo $val; ?></option>
							<?php } ?>
						</select>
					</div>
				</div>
			</div>
			<input type="hidden" name="start_time" id="form_start_time" value="08:00">
		</div>

		<!-- خط تاریخ سررسید، ساعت و تیک روتین -->
		<div style="display:grid; grid-template-columns: 2fr 1.2fr 1fr; gap:10px; align-items:end;">
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">تاریخ سررسید نهایی:</label>
				<div style="display:flex; gap:4px; align-items:center;">
					<select name="deadline_day" id="form_day" style="flex:1; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
						<?php for ( $i = 1; $i <= 31; $i++ ) { ?>
							<option value="<?php echo $i; ?>" <?php selected( $tom_d, $i ); ?>><?php echo $i; ?></option>
						<?php } ?>
					</select>
					<select name="deadline_month" id="form_month" style="flex:1.4; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
						<?php 
						$months = array( 1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند' );
						foreach ( $months as $num => $name ) { ?>
							<option value="<?php echo $num; ?>" <?php selected( $tom_m, $num ); ?>><?php echo $name; ?></option>
						<?php } ?>
					</select>
					<select name="deadline_year" id="form_year" style="flex:1.4; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
						<?php for ( $i = $tom_y; $i <= $tom_y + 10; $i++ ) { ?>
							<option value="<?php echo $i; ?>" <?php selected( $tom_y, $i ); ?>><?php echo $i; ?></option>
						<?php } ?>
					</select>
				</div>
			</div>
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">ساعت سررسید:</label>
				<div style="display:flex; gap:4px; align-items:center; direction:ltr;">
					<select name="deadline_hour" id="form_hour" style="flex:1; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
						<?php for ( $i = 0; $i <= 23; $i++ ) { $val = str_pad( $i, 2, '0', STR_PAD_LEFT ); ?>
							<option value="<?php echo $val; ?>" <?php selected( '22', $val ); ?>><?php echo $val; ?></option>
						<?php } ?>
					</select>
					<span style="font-weight:bold; color:#64748b;">:</span>
					<select name="deadline_minute" id="form_minute" style="flex:1; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
						<?php for ( $i = 0; $i <= 55; $i += 5 ) { $val = str_pad( $i, 2, '0', STR_PAD_LEFT ); ?>
							<option value="<?php echo $val; ?>" <?php selected( '00', $val ); ?>><?php echo $val; ?></option>
						<?php } ?>
					</select>
				</div>
			</div>
			<div style="display:flex; align-items:center; height:36px;">
				<label style="font-size:11.5px; color:#1e293b; font-weight:bold; cursor:pointer; display:flex; align-items:center; gap:6px;">
					<input type="checkbox" name="is_recurring" id="form_is_recurring" value="1" onchange="fmsToggleRecurringDays(this.checked)" style="width:16px; height:16px;">
					تکرارشونده
				</label>
			</div>
		</div>

		<!-- روزهای هفته روتین و بازه روزانه -->
		<div style="display:flex; justify-content:space-between; align-items:center; border-top:1px dashed #e2e8f0; padding-top:10px; flex-wrap:wrap; gap:10px;">
			<div id="fms_days_box" style="display:none; align-items:center; gap:6px; flex-wrap:wrap;">
				<span style="font-size:11.5px; font-weight:bold; color:#475569;">ایام تکرار:</span>
				<?php 
				$days_map = array('sat'=>'شنبه', 'sun'=>'یکشنبه', 'mon'=>'دوشنبه', 'tue'=>'سه‌شنبه', 'wed'=>'چهارشنبه', 'thu'=>'پنج‌شنبه', 'fri'=>'جمعه');
				foreach($days_map as $d_k => $d_name): ?>
					<label style="font-size:11px; color:#334155; display:inline-flex; align-items:center; gap:3px; background:#f8fafc; padding:3px 6px; border:1px solid #cbd5e1; border-radius:6px; cursor:pointer;">
						<input type="checkbox" name="recurring_days[]" id="day_<?php echo $d_k; ?>" value="<?php echo $d_k; ?>"> <?php echo $d_name; ?>
					</label>
				<?php endforeach; ?>
			</div>
			
			<div style="display:flex; align-items:center; gap:6px;">
				<label style="font-size:11.5px; font-weight:bold; color:#475569;">بازه زمانی:</label>
				<select name="scheduled_slot" id="form_scheduled_slot" style="padding:6px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; background:#fff;">
					<option value="morning">🌅 صبحگاه (۰۶ تا ۱۲)</option>
					<option value="afternoon" selected>☀️ عصرگاه (۱۲ تا ۱۷)</option>
					<option value="evening">🌆 غروب (۱۷ تا ۲۱)</option>
					<option value="night">🌙 شبانگاه (۲۱ به بعد)</option>
				</select>
			</div>
		</div>

		<input type="hidden" name="difficulty_multiplier" id="form_difficulty" value="1.0">
		<input type="hidden" name="max_time_allowed" id="form_max_time" value="0">
		
		<div style="display:flex; justify-content:flex-end; gap:8px; margin-top:8px; border-top:1px solid #e2e8f0; padding-top:12px;">
			<button type="button" onclick="fmsCloseModal()" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 18px; border-radius:8px; font-size:12.5px; font-weight:bold; cursor:pointer;">
				انصراف
			</button>
			<button type="submit" id="fms_modal_submit_btn" style="background:#2563eb; color:#fff; border:none; padding:9px 24px; border-radius:8px; font-size:12.5px; font-weight:bold; cursor:pointer; box-shadow:0 2px 4px rgba(37,99,235,0.2);">
				💾 ذخیره ماموریت
			</button>
		</div>
	</form>
</div>

<!-- بدنه اصلی ۳ زیرسربرگ مستقل مدیریت کارها -->
<div style="background:#fff; border-radius:14px; padding:18px; box-shadow:0 4px 15px rgba(0,0,0,0.03); border:1px solid #e2e8f0;">
	
	<!-- ناوبری زیرسربرگ‌ها و فیلترهای سه‌گانه -->
	<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #f1f5f9; padding-bottom:12px; margin-bottom:18px; flex-wrap:wrap; gap:10px;">
		<div style="display:flex; gap:8px; flex-wrap:wrap;">
			<button type="button" id="btn_subtab_routine" onclick="fmsSwitchParentTaskSubTab('routine')" style="padding:9px 16px; border-radius:10px; border:none; background:#2563eb; color:#fff; font-size:13px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
				<span>🔄 کارهای روتین و الگوها</span>
				<span style="background:rgba(255,255,255,0.25); padding:1px 7px; border-radius:12px; font-size:11px;"><?php echo count($routine_tasks); ?></span>
			</button>
			<button type="button" id="btn_subtab_today" onclick="fmsSwitchParentTaskSubTab('today')" style="padding:9px 16px; border-radius:10px; border:none; background:#f1f5f9; color:#475569; font-size:13px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
				<span>📅 کارهای امروز</span>
				<span style="background:rgba(0,0,0,0.06); padding:1px 7px; border-radius:12px; font-size:11px;"><?php echo count($today_tasks); ?></span>
			</button>
			<button type="button" id="btn_subtab_tomorrow" onclick="fmsSwitchParentTaskSubTab('tomorrow')" style="padding:9px 16px; border-radius:10px; border:none; background:#f1f5f9; color:#475569; font-size:13px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
				<span>🌅 کارهای فردا</span>
				<span style="background:rgba(0,0,0,0.06); padding:1px 7px; border-radius:12px; font-size:11px;"><?php echo count($tomorrow_tasks); ?></span>
			</button>
		</div>

		<!-- فیلتر ترکیبی پیشرفته ۳ گانه -->
		<div style="display:flex; gap:6px; font-size:12px; align-items:center; flex-wrap:wrap;">
			<select id="flt_app_status" onchange="fmsApplyParentFilters()" style="padding:6px 8px; border:1px solid #cbd5e1; border-radius:8px; font-size:11.5px; background:#fff;">
				<option value="all">وضعیت: همه</option>
				<option value="active" selected>وضعیت: فقط فعال</option>
				<option value="inactive">وضعیت: غیرفعال</option>
			</select>

			<select id="flt_app_assignee" onchange="fmsApplyParentFilters()" style="padding:6px 8px; border:1px solid #cbd5e1; border-radius:8px; font-size:11.5px; background:#fff;">
				<option value="all" selected>انجام‌دهنده: همه اعضا</option>
				<option value="open">آزاد (عمومی)</option>
				<?php foreach($family_users as $fu): ?>
					<option value="user_<?php echo $fu->ID; ?>">👤 <?php echo esc_html($fu->display_name); ?></option>
				<?php endforeach; ?>
			</select>

			<select id="flt_app_mode" onchange="fmsApplyParentFilters()" style="padding:6px 8px; border:1px solid #cbd5e1; border-radius:8px; font-size:11.5px; background:#fff;">
				<option value="all" selected>مدل: هر دو حالت</option>
				<option value="single">مدل: انفرادی</option>
				<option value="shared">مدل: تیمی مشارکتی</option>
			</select>
		</div>
	</div>

	<!-- ۱. زیرسربرگ کارهای روتین و الگوها -->
	<div id="subtab_content_routine" class="fms-parent-task-subtab-pane" style="display:block;">
		<div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:10px 14px; margin-bottom:14px; font-size:12px; color:#1e40af;">
			ℹ️ این بخش مختص <strong>الگوهای مادر روتین هفتگی</strong> است.
		</div>

		<?php if ( empty( $routine_tasks ) ) : ?>
			<p style="color:#94a3b8; font-size:13px; text-align:center; padding:25px;">هیچ الگوی روتینی تعریف نشده است.</p>
		<?php else : ?>
			<div class="fms-task-cards-container" style="display:flex; flex-direction:column; gap:10px;">
				<?php foreach ( $routine_tasks as $t ) : 
					$is_active = ( 'active' === $t->status );
					$slot_labels = array('morning'=>'🌅 صبحگاه', 'afternoon'=>'☀️ عصرگاه', 'evening'=>'🌆 غروب', 'night'=>'🌙 شبانگاه');
					$slot_name   = isset($slot_labels[$t->scheduled_slot]) ? $slot_labels[$t->scheduled_slot] : 'نامشخص';
					$assign_target = $t->is_shared ? 'shared' : ($t->assigned_to > 0 ? 'user_'.$t->assigned_to : 'open');
					
					$assignee_label = 'عمومی / آزاد';
					if ( $t->is_shared ) {
						$assignee_label = '🤝 تیمی مشارکتی';
					} elseif ( $t->assigned_to > 0 ) {
						$u_data = get_userdata( $t->assigned_to );
						$assignee_label = $u_data ? '👤 ' . esc_html( $u_data->display_name ) : 'کاربر ' . $t->assigned_to;
					}
				?>
					<div class="fms-task-card" data-status="<?php echo $is_active ? 'active' : 'inactive'; ?>" data-assign="<?php echo $assign_target; ?>" data-shared="<?php echo $t->is_shared ? 'shared' : 'single'; ?>" style="border:1px solid #bfdbfe; border-radius:12px; background:#fff; overflow:hidden;">
						<div onclick="fmsToggleAccordion(this)" style="padding:14px; background:#f0f9ff; cursor:pointer; display:flex; justify-content:space-between; align-items:center;">
							<div>
								<div style="display:flex; align-items:center; gap:8px;">
									<strong style="color:#1e3a8a; font-size:14px;"><?php echo esc_html( $t->title ); ?></strong>
									<span style="background:#e0e7ff; color:#3730a3; padding:2px 8px; border-radius:6px; font-size:11px; font-weight:bold;">
										<?php echo $assignee_label; ?>
									</span>
								</div>
								<div style="font-size:11.5px; color:#64748b; margin-top:4px; display:flex; gap:8px; align-items:center;">
									<span>(<?php echo $t->type === 'value' ? 'امتیازی' : 'شهروندی'; ?>)</span>
									<span>🔄 روتین هفتگی</span>
									<?php if ( ! empty( $t->start_time ) ) : ?>
										<span style="background:#dbeafe; color:#1e40af; padding:1px 6px; border-radius:4px; font-weight:bold;">⏰ <?php echo esc_html( substr( $t->start_time, 0, 5 ) ); ?></span>
									<?php endif; ?>
									<span style="background:#e0f2fe; color:#0369a1; padding:1px 6px; border-radius:4px;"><?php echo esc_html( $slot_name ); ?></span>
								</div>
							</div>
							<span style="font-size:11px; font-weight:bold; padding:4px 10px; border-radius:12px; color:#fff; background:<?php echo $is_active ? '#10b981' : '#94a3b8'; ?>;">
								<?php echo $is_active ? 'الگوی فعال' : 'غیرفعال'; ?>
							</span>
						</div>

						<div class="fms-task-details" style="padding:14px; background:#f8fafc; display:none; border-top:1px dashed #cbd5e1; font-size:12px; color:#475569;">
							<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap:10px; margin-bottom:12px;">
								<div><strong style="color:#1e293b;">سختی:</strong> <?php echo esc_html($t->difficulty_multiplier); ?>x</div>
								<div><strong style="color:#1e293b;">زمان برآورد:</strong> <?php echo intval($t->estimated_time); ?> دقیقه</div>
								<div><strong style="color:#1e293b;">ایام اجرا:</strong> <?php echo esc_html($t->recurring_days ? $t->recurring_days : 'همه روزها'); ?></div>
							</div>
							<div style="display:flex; gap:8px; border-top:1px solid #e2e8f0; padding-top:10px;">
								<button type="button" onclick="fmsEditTask(<?php echo $t->id; ?>)" style="background:#f59e0b; color:#fff; border:none; padding:7px 14px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:12px;">✏️ ویرایش الگو</button>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('آیا از حذف کامل این الگوی روتین مطمئن هستید؟');" style="margin:0;">
									<input type="hidden" name="action" value="fms_delete_task">
									<input type="hidden" name="delete_task_id" value="<?php echo esc_attr( $t->id ); ?>">
									<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
									<?php wp_nonce_field( 'fms_delete_task_action', 'fms_delete_task_nonce' ); ?>
									<button type="submit" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:7px 14px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:12px;">🗑️ حذف دائم الگو</button>
								</form>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="fms-pagination" data-subtab="routine" style="display:flex; justify-content:center; gap:6px; margin-top:16px;"></div>
		<?php endif; ?>
	</div>

	<!-- ۲. زیرسربرگ کارهای امروز -->
	<div id="subtab_content_today" class="fms-parent-task-subtab-pane" style="display:none;">
		<?php if ( empty( $today_tasks ) ) : ?>
			<p style="color:#94a3b8; font-size:13px; text-align:center; padding:25px;">هیچ کاری برای امروز تعریف نشده است.</p>
		<?php else : ?>
			<div class="fms-task-cards-container" style="display:flex; flex-direction:column; gap:10px;">
				<?php foreach ( $today_tasks as $t ) : 
					$is_active = ( 'active' === $t->status );
					$is_derived = ( ! empty($t->parent_task_id) && $t->parent_task_id > 0 );
					$assign_target = $t->is_shared ? 'shared' : ($t->assigned_to > 0 ? 'user_'.$t->assigned_to : 'open');
					
					$assignee_label = 'عمومی / آزاد';
					if ( $t->is_shared ) {
						$assignee_label = '🤝 تیمی مشارکتی';
					} elseif ( $t->assigned_to > 0 ) {
						$u_data = get_userdata( $t->assigned_to );
						$assignee_label = $u_data ? '👤 ' . esc_html( $u_data->display_name ) : 'کاربر ' . $t->assigned_to;
					}
				?>
					<div class="fms-task-card" data-status="<?php echo $is_active ? 'active' : 'inactive'; ?>" data-assign="<?php echo $assign_target; ?>" data-shared="<?php echo $t->is_shared ? 'shared' : 'single'; ?>" style="border:1px solid #e2e8f0; border-radius:12px; background:#fff; overflow:hidden;">
						<div onclick="fmsToggleAccordion(this)" style="padding:14px; cursor:pointer; display:flex; justify-content:space-between; align-items:center;">
							<div>
								<div style="display:flex; align-items:center; gap:8px;">
									<strong style="color:#1e293b; font-size:14px;"><?php echo esc_html( $t->title ); ?></strong>
									<span style="background:#f1f5f9; color:#334155; padding:2px 8px; border-radius:6px; font-size:11px; font-weight:bold;">
										<?php echo $assignee_label; ?>
									</span>
								</div>
								<div style="font-size:11.5px; color:#64748b; margin-top:4px; display:flex; gap:8px; align-items:center;">
									<span>(<?php echo $t->type === 'value' ? 'امتیازی' : 'شهروندی'; ?>)</span>
									<?php if ( $is_derived ) : ?>
										<span style="background:#fef3c7; color:#b45309; padding:1px 6px; border-radius:4px; font-weight:bold;">مشتق از روتین</span>
									<?php else : ?>
										<span style="background:#ecfdf5; color:#065f46; padding:1px 6px; border-radius:4px;">کار امروز</span>
									<?php endif; ?>
									<?php if ( ! empty( $t->start_time ) ) : ?>
										<span style="background:#ecfdf5; color:#047857; padding:1px 6px; border-radius:4px; font-weight:bold;">⏰ <?php echo esc_html( substr( $t->start_time, 0, 5 ) ); ?></span>
									<?php endif; ?>
								</div>
							</div>
							<span style="font-size:11px; font-weight:bold; padding:4px 10px; border-radius:12px; color:#fff; background:<?php echo $is_active ? '#10b981' : '#94a3b8'; ?>;">
								<?php echo $is_active ? 'فعال' : 'غیرفعال'; ?>
							</span>
						</div>

						<div class="fms-task-details" style="padding:14px; background:#f8fafc; display:none; border-top:1px dashed #cbd5e1; font-size:12px; color:#475569;">
							<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
								<button type="button" onclick="fmsEditTask(<?php echo $t->id; ?>)" style="background:#f59e0b; color:#fff; border:none; padding:7px 14px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:12px;">✏️ ویرایش</button>

								<!-- دکمه لغو هوشمند امروز -->
								<button type="button" onclick="fmsCancelParentTask(<?php echo (int)$t->id; ?>, <?php echo $is_derived ? 'true' : 'false'; ?>, this)" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:7px 14px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:12px;">
									<?php echo $is_derived ? '🚫 لغو فقط برای امروز' : '🗑️ حذف کار'; ?>
								</button>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="fms-pagination" data-subtab="today" style="display:flex; justify-content:center; gap:6px; margin-top:16px;"></div>
		<?php endif; ?>
	</div>

	<!-- ۳. زیرسربرگ کارهای فردا -->
	<div id="subtab_content_tomorrow" class="fms-parent-task-subtab-pane" style="display:none;">
		<div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:10px 14px; margin-bottom:14px; font-size:12px; color:#166534;">
			✨ کارهای صادرشده برای <strong>فردا</strong>.
		</div>

		<?php if ( empty( $tomorrow_tasks ) ) : ?>
			<p style="color:#94a3b8; font-size:13px; text-align:center; padding:25px;">هنوز کاری برای فردا تولید نشده است.</p>
		<?php else : ?>
			<div class="fms-task-cards-container" style="display:flex; flex-direction:column; gap:10px;">
				<?php foreach ( $tomorrow_tasks as $t ) : 
					$is_active = ( 'active' === $t->status );
					$assign_target = $t->is_shared ? 'shared' : ($t->assigned_to > 0 ? 'user_'.$t->assigned_to : 'open');
					
					$assignee_label = 'عمومی / آزاد';
					if ( $t->is_shared ) {
						$assignee_label = '🤝 تیمی مشارکتی';
					} elseif ( $t->assigned_to > 0 ) {
						$u_data = get_userdata( $t->assigned_to );
						$assignee_label = $u_data ? '👤 ' . esc_html( $u_data->display_name ) : 'کاربر ' . $t->assigned_to;
					}
				?>
					<div class="fms-task-card" data-status="<?php echo $is_active ? 'active' : 'inactive'; ?>" data-assign="<?php echo $assign_target; ?>" data-shared="<?php echo $t->is_shared ? 'shared' : 'single'; ?>" style="border:1px solid #bbf7d0; border-radius:12px; background:#fff; overflow:hidden;">
						<div onclick="fmsToggleAccordion(this)" style="padding:14px; background:#f0fdf4; cursor:pointer; display:flex; justify-content:space-between; align-items:center;">
							<div>
								<div style="display:flex; align-items:center; gap:8px;">
									<strong style="color:#166534; font-size:14px;"><?php echo esc_html( $t->title ); ?></strong>
									<span style="background:#dcfce7; color:#15803d; padding:2px 8px; border-radius:6px; font-size:11px; font-weight:bold;">
										<?php echo $assignee_label; ?>
									</span>
								</div>
								<div style="font-size:11.5px; color:#64748b; margin-top:4px; display:flex; gap:8px; align-items:center;">
									<span>(<?php echo $t->type === 'value' ? 'امتیازی' : 'شهروندی'; ?>)</span>
									<span style="background:#dcfce7; color:#15803d; padding:1px 6px; border-radius:4px;">آماده فردا</span>
									<?php if ( ! empty( $t->start_time ) ) : ?>
										<span style="background:#ecfdf5; color:#047857; padding:1px 6px; border-radius:4px; font-weight:bold;">⏰ <?php echo esc_html( substr( $t->start_time, 0, 5 ) ); ?></span>
									<?php endif; ?>
								</div>
							</div>
							<span style="font-size:11px; font-weight:bold; padding:4px 10px; border-radius:12px; color:#fff; background:#10b981;">
								صادر شده
							</span>
						</div>

						<div class="fms-task-details" style="padding:14px; background:#f8fafc; display:none; border-top:1px dashed #cbd5e1; font-size:12px; color:#475569;">
							<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
								<button type="button" onclick="fmsEditTask(<?php echo $t->id; ?>)" style="background:#f59e0b; color:#fff; border:none; padding:7px 14px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:12px;">✏️ ویرایش کار فردا</button>

<!-- دکمه لغو پیش‌دستانه فردا -->
								<button type="button" onclick="fmsCancelParentTask(<?php echo (int)$t->id; ?>, false, this)" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:7px 14px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:12px;">
									🚫 لغو پیش‌دستانه فردا
								</button>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="fms-pagination" data-subtab="tomorrow" style="display:flex; justify-content:center; gap:6px; margin-top:16px;"></div>
		<?php endif; ?>
	</div>

</div>

<script>
var fmsTasksData = <?php echo json_encode($tasks_json); ?>;
var fmsCurrentSubTab = 'routine';
var fmsPageSize = 20;
var fmsCurrentPages = { routine: 1, today: 1, tomorrow: 1 };

function fmsSwitchParentTaskSubTab(tabKey) {
	fmsCurrentSubTab = tabKey;
	var tabs = ['routine', 'today', 'tomorrow'];
	for (var i = 0; i < tabs.length; i++) {
		var k = tabs[i];
		var btn = document.getElementById('btn_subtab_' + k);
		var pane = document.getElementById('subtab_content_' + k);
		if (btn && pane) {
			if (k === tabKey) {
				btn.style.background = '#2563eb';
				btn.style.color = '#ffffff';
				pane.style.display = 'block';
			} else {
				btn.style.background = '#f1f5f9';
				btn.style.color = '#475569';
				pane.style.display = 'none';
			}
		}
	}
	fmsApplyParentFilters();
}

function fmsApplyParentFilters() {
	var pane = document.getElementById('subtab_content_' + fmsCurrentSubTab);
	if (!pane) return;

	var statusFlt = document.getElementById('flt_app_status') ? document.getElementById('flt_app_status').value : 'all';
	var assigneeFlt = document.getElementById('flt_app_assignee') ? document.getElementById('flt_app_assignee').value : 'all';
	var modeFlt = document.getElementById('flt_app_mode') ? document.getElementById('flt_app_mode').value : 'all';

	var cards = pane.querySelectorAll('.fms-task-card');
	var matchedCards = [];

	for (var i = 0; i < cards.length; i++) {
		var card = cards[i];
		var st = card.getAttribute('data-status');
		var as = card.getAttribute('data-assign');
		var md = card.getAttribute('data-shared');

		var matchSt = (statusFlt === 'all') || (st === statusFlt);
		var matchAs = (assigneeFlt === 'all') || (as === assigneeFlt);
		var matchMd = (modeFlt === 'all') || (md === modeFlt);

		if (matchSt && matchAs && matchMd) {
			matchedCards.push(card);
		} else {
			card.style.display = 'none';
		}
	}

	var totalPages = Math.ceil(matchedCards.length / fmsPageSize) || 1;
	var curPage = fmsCurrentPages[fmsCurrentSubTab] || 1;
	if (curPage > totalPages) curPage = totalPages;
	fmsCurrentPages[fmsCurrentSubTab] = curPage;

	var startIndex = (curPage - 1) * fmsPageSize;
	var endIndex = startIndex + fmsPageSize;

	for (var j = 0; j < matchedCards.length; j++) {
		if (j >= startIndex && j < endIndex) {
			matchedCards[j].style.display = 'block';
		} else {
			matchedCards[j].style.display = 'none';
		}
	}

	fmsRenderPagination(pane, totalPages, curPage);
}

function fmsRenderPagination(pane, totalPages, curPage) {
	var pagContainer = pane.querySelector('.fms-pagination');
	if (!pagContainer) return;

	if (totalPages <= 1) {
		pagContainer.innerHTML = '';
		return;
	}

	var html = '';
	for (var p = 1; p <= totalPages; p++) {
		var activeStyle = (p === curPage) ? 'background:#2563eb; color:#fff;' : 'background:#f1f5f9; color:#475569;';
		html += '<button type="button" onclick="fmsGoToPage(' + p + ')" style="padding:5px 12px; border-radius:6px; border:1px solid #cbd5e1; font-size:12px; font-weight:bold; cursor:pointer; ' + activeStyle + '">' + p + '</button>';
	}
	pagContainer.innerHTML = html;
}

function fmsGoToPage(pageNum) {
	fmsCurrentPages[fmsCurrentSubTab] = pageNum;
	fmsApplyParentFilters();
}

function fmsSyncSlotFromStartTime() {
	var modal = document.querySelector('#fms-universal-modal') || document;
	var hSel = modal.querySelector('#form_start_hour');
	var mSel = modal.querySelector('#form_start_minute');
	var slotSel = modal.querySelector('#form_scheduled_slot');
	var hiddenInput = modal.querySelector('#form_start_time');

	if (!hSel || !mSel) return;

	var hour = parseInt(hSel.value, 10);
	var minute = mSel.value;
	var timeStr = (hour < 10 ? '0' + hour : hour) + ':' + minute;

	if (hiddenInput) hiddenInput.value = timeStr;

	if (slotSel) {
		if (hour >= 6 && hour < 12) {
			slotSel.value = 'morning';
		} else if (hour >= 12 && hour < 17) {
			slotSel.value = 'afternoon';
		} else if (hour >= 17 && hour < 21) {
			slotSel.value = 'evening';
		} else {
			slotSel.value = 'night';
		}
	}
}

function fmsToggleAccordion(el) {
	var details = el.nextElementSibling;
	if (details) {
		details.style.display = (details.style.display === 'block') ? 'none' : 'block';
	}
}

function fmsToggleAssignMode(mode) {
	var modal = document.querySelector('#fms-universal-modal') || document;
	var userCheckboxes = modal.querySelectorAll('.fms-assigned-user-chk');
	var hint = modal.querySelector('#fms_app_assign_hint');

	if (mode === 'parallel') {
		for (var i = 0; i < userCheckboxes.length; i++) {
			userCheckboxes[i].checked = true;
			userCheckboxes[i].disabled = true;
		}
		if (hint) {
			hint.innerText = 'در حالت موازی خودکار، یک کار مستقل برای تک‌تک فرزندان فعال تولید می‌شود.';
			hint.style.color = '#2563eb';
		}
	} else if (mode === 'team') {
		for (var i = 0; i < userCheckboxes.length; i++) {
			userCheckboxes[i].disabled = false;
		}
		if (hint) {
			hint.innerText = 'در حالت تیمی، فرزندان همکار را انتخاب کنید. درصد سهم هر فرزند هنگام ثبت کار استعلام خواهد شد.';
			hint.style.color = '#7c3aed';
		}
	} else {
		for (var i = 0; i < userCheckboxes.length; i++) {
			userCheckboxes[i].disabled = false;
		}
		if (hint) {
			hint.innerText = 'در صورت انتخاب چند فرزند در حالت عادی، برای هر فرزند یک کار مستقل ثبت می‌شود.';
			hint.style.color = '#64748b';
		}
	}
}

function fmsToggleRecurringDays(isChecked) {
	var modalForm = document.querySelector('#fms-universal-modal #fms_days_box') || document.querySelector('#fms_days_box');
	if (modalForm) {
		modalForm.style.display = isChecked ? 'flex' : 'none';
	}
}

function fmsOpenCreateTaskModal() {
	var tpl = document.getElementById('fms_parent_task_modal_template');
	if (!tpl) return;

	if (typeof fmsOpenModal === 'function') {
		fmsOpenModal('➕ تعریف ماموریت جدید', tpl.innerHTML, {
			onOpen: function(modalBody) {
				var form = modalBody.querySelector('#fms_task_form');
				if (form) form.reset();
				var taskIdInput = modalBody.querySelector('#form_task_id');
				if (taskIdInput) taskIdInput.value = '0';
				var submitBtn = modalBody.querySelector('#fms_modal_submit_btn');
				if (submitBtn) submitBtn.innerText = '💾 ذخیره ماموریت';
				fmsToggleAssignMode('single');
				fmsSyncSlotFromStartTime();
			}
		});
	}
}

function fmsEditTask(taskId) {
	var task = null;
	for (var i = 0; i < fmsTasksData.length; i++) {
		if (parseInt(fmsTasksData[i].id, 10) === parseInt(taskId, 10)) {
			task = fmsTasksData[i];
			break;
		}
	}
	if (!task) return;

	var tpl = document.getElementById('fms_parent_task_modal_template');
	if (!tpl) return;

	if (typeof fmsOpenModal === 'function') {
		fmsOpenModal('✏️ ویرایش ماموریت: ' + task.title, tpl.innerHTML, {
			onOpen: function(modalBody) {
				modalBody.querySelector('#form_task_id').value = task.id;
				modalBody.querySelector('#form_title').value = task.title;
				modalBody.querySelector('#form_type').value = task.type;
				modalBody.querySelector('#form_status').value = task.status;
				modalBody.querySelector('#form_difficulty').value = task.difficulty;
				modalBody.querySelector('#form_max_time').value = task.max_time;

				if (modalBody.querySelector('#form_estimated_time')) {
					modalBody.querySelector('#form_estimated_time').value = task.estimated_time || task.max_time || 30;
				}
				if (modalBody.querySelector('#form_expectations')) {
					modalBody.querySelector('#form_expectations').value = task.expectations || '';
				}
				if (modalBody.querySelector('#form_start_hour') && task.st_h) {
					modalBody.querySelector('#form_start_hour').value = task.st_h;
				}
				if (modalBody.querySelector('#form_start_minute') && task.st_m) {
					modalBody.querySelector('#form_start_minute').value = task.st_m;
				}
				if (modalBody.querySelector('#form_start_time')) {
					modalBody.querySelector('#form_start_time').value = (task.st_h || '08') + ':' + (task.st_m || '00');
				}
				if (task.s_jy && modalBody.querySelector('#form_start_year')) {
					modalBody.querySelector('#form_start_year').value = task.s_jy;
				}
				if (task.s_jm && modalBody.querySelector('#form_start_month')) {
					modalBody.querySelector('#form_start_month').value = task.s_jm;
				}
				if (task.s_jd && modalBody.querySelector('#form_start_day')) {
					modalBody.querySelector('#form_start_day').value = task.s_jd;
				}
				if (modalBody.querySelector('#form_scheduled_slot') && task.scheduled_slot) {
					modalBody.querySelector('#form_scheduled_slot').value = task.scheduled_slot;
				}

				var userCheckboxes = modalBody.querySelectorAll('.fms-assigned-user-chk');
				for (var j = 0; j < userCheckboxes.length; j++) {
					userCheckboxes[j].checked = false;
				}

				if (parseInt(task.is_shared, 10) === 1) {
					modalBody.querySelector('#mode_team').checked = true;
					fmsToggleAssignMode('team');
				} else {
					modalBody.querySelector('#mode_single').checked = true;
					fmsToggleAssignMode('single');
				}

				if (task.assigned_users) {
					var uids = task.assigned_users.split(',');
					for (var k = 0; k < uids.length; k++) {
						var cb = modalBody.querySelector('#assign_user_' + uids[k].trim());
						if (cb) cb.checked = true;
					}
				} else if (parseInt(task.assigned_to, 10) > 0) {
					var cbSingle = modalBody.querySelector('#assign_user_' + task.assigned_to);
					if (cbSingle) cbSingle.checked = true;
				}

				var chkRecurring = modalBody.querySelector('#form_is_recurring');
				var daysBox = modalBody.querySelector('#fms_days_box');
				if (parseInt(task.is_recurring, 10) === 1) {
					chkRecurring.checked = true;
					if (daysBox) daysBox.style.display = 'flex';
					var rDays = task.recurring_days ? task.recurring_days.split(',') : [];
					var dList = ['sat','sun','mon','tue','wed','thu','fri'];
					for (var d = 0; d < dList.length; d++) {
						var dayCb = modalBody.querySelector('#day_' + dList[d]);
						if (dayCb) dayCb.checked = (rDays.indexOf(dList[d]) > -1);
					}
				} else {
					chkRecurring.checked = false;
					if (daysBox) daysBox.style.display = 'none';
				}

				if (task.jy && modalBody.querySelector('#form_year')) modalBody.querySelector('#form_year').value = task.jy;
				if (task.jm && modalBody.querySelector('#form_month')) modalBody.querySelector('#form_month').value = task.jm;
				if (task.jd && modalBody.querySelector('#form_day')) modalBody.querySelector('#form_day').value = task.jd;
				if (task.th && modalBody.querySelector('#form_hour')) modalBody.querySelector('#form_hour').value = task.th;
				if (task.tm && modalBody.querySelector('#form_minute')) modalBody.querySelector('#form_minute').value = task.tm;

				var submitBtn = modalBody.querySelector('#fms_modal_submit_btn');
				if (submitBtn) submitBtn.innerText = '💾 ذخیره تغییرات';
			}
		});
	}
}

function fmsCancelParentTask(taskId, isDerived, btnEl) {
	var confirmMsg = isDerived ? 'آیا از لغو این کار فقط برای امروز مطمئن هستید؟ (الگوی روتین مادر فعال خواهد ماند)' : 'آیا از حذف/لغو این کار مطمئن هستید؟';
	if (!confirm(confirmMsg)) return;

	var card = btnEl.closest('.fms-task-card');
	if (btnEl) {
		btnEl.disabled = true;
		btnEl.innerText = 'در حال لغو...';
	}

	var formData = new FormData();
	formData.append('action', 'fms_delete_task');
	formData.append('delete_task_id', taskId);
	formData.append('is_ajax', '1');

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(data) {
		if (data && data.success) {
			if (typeof fmsShowToast === 'function') {
				fmsShowToast(data.data && data.data.message ? data.data.message : 'کار با موفقیت لغو شد.', 'success', 3000);
			}
			if (card) {
				card.style.transition = 'all 0.3s ease';
				card.style.opacity = '0';
				card.style.transform = 'scale(0.95)';
				setTimeout(function() {
					card.remove();
					fmsApplyParentFilters();
				}, 300);
			}
		} else {
			if (typeof fmsShowToast === 'function') {
				fmsShowToast((data && data.data && data.data.message) ? data.data.message : 'خطا در لغو کار.', 'error', 3500);
			}
			if (btnEl) {
				btnEl.disabled = false;
				btnEl.innerText = isDerived ? '🚫 لغو فقط برای امروز' : '🗑️ حذف کار';
			}
		}
	})
	.catch(function() {
		if (typeof fmsShowToast === 'function') {
			fmsShowToast('خطای ارتباط با سرور.', 'error', 3500);
		}
		if (btnEl) {
			btnEl.disabled = false;
			btnEl.innerText = isDerived ? '🚫 لغو فقط برای امروز' : '🗑️ حذف کار';
		}
	});
}

document.addEventListener("DOMContentLoaded", function() {
	fmsApplyParentFilters();
});
</script>