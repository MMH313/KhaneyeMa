<?php
/**
 * رابط کاربری هوشمند و ظریف مدیریت کارها (App Shell View)
 */

if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$tasks_table = $wpdb->prefix . 'fms_tasks';
$current_url = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

// استخراج کاربران برای لیست تخصیص
$family_users = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : get_users( array( 'role__not_in' => array( 'administrator' ) ) );

// دریافت کارها
$tasks = $wpdb->get_results( "SELECT * FROM {$tasks_table} ORDER BY id DESC" );

// محاسبه تاریخ فردا به شمسی
$tomorrow_ts = current_time('timestamp') + 86400;
list($tom_y, $tom_m, $tom_d) = FMS_Admin::gregorian_to_jalali( date('Y', $tomorrow_ts), date('m', $tomorrow_ts), date('d', $tomorrow_ts) );

// آماده‌سازی آرایه JSON برای جاوااسکریپت (نسخه ۱.۳ با ماتریس و انتظارات کیفی)
$tasks_json = array();
foreach ( $tasks as $t ) {
	$jy = ''; $jm = ''; $jd = ''; $th = '20'; $tm = '00';
	if ( $t->deadline ) {
		$g_ts = strtotime($t->deadline);
		list($jy, $jm, $jd) = FMS_Admin::gregorian_to_jalali( date('Y', $g_ts), date('m', $g_ts), date('d', $g_ts) );
		$th = date('H', $g_ts);
		$tm = date('i', $g_ts);
	}
	
	$assigned_users_arr = ! empty( $t->assigned_users ) ? explode( ',', $t->assigned_users ) : array();
	if ( empty( $assigned_users_arr ) && ! empty( $t->assigned_to ) ) {
		$assigned_users_arr = array( $t->assigned_to );
	}

	$tasks_json[] = array(
		'id'             => $t->id,
		'title'          => $t->title,
		'type'           => $t->type,
		'difficulty'     => $t->difficulty_multiplier,
		'max_time'       => $t->max_time_allowed,
		'estimated_time' => isset( $t->estimated_time ) ? $t->estimated_time : $t->max_time_allowed,
		'expectations'   => isset( $t->expectations ) ? $t->expectations : '',
		'scheduled_slot' => ! empty( $t->scheduled_slot ) ? $t->scheduled_slot : 'afternoon',
		'assigned_to'    => $t->assigned_to,
		'assigned_users' => $assigned_users_arr,
		'is_shared'      => $t->is_shared,
		'is_recurring'   => $t->is_recurring,
		'recurring_days' => $t->recurring_days,
		'status'         => $t->status,
		'jy'             => $jy,
		'jm'             => $jm,
		'jd'             => $jd,
		'th'             => $th,
		'tm'             => $tm
	);
}
?>

<style>
	/* استایل‌های ظریف و مدرن فرم‌ها (Soft UI) */
	.fms-elegant-container {
		background: #ffffff;
		border-radius: 16px;
		padding: 25px;
		box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
		border: 1px solid #f1f5f9;
		margin-bottom: 25px;
	}
	.fms-elegant-grid {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
		gap: 20px;
		margin-top: 20px;
	}
	.fms-elegant-field {
		display: flex;
		flex-direction: column;
		gap: 6px;
	}
	.fms-elegant-field.full-width {
		grid-column: 1 / -1;
	}
	.fms-elegant-label {
		font-size: 12px;
		font-weight: bold;
		color: #475569;
	}
	.fms-elegant-input {
		width: 100%;
		padding: 10px 14px;
		border: 1px solid #cbd5e1;
		border-radius: 10px;
		font-size: 13px;
		font-family: inherit;
		background: #f8fafc;
		transition: all 0.3s ease;
		box-sizing: border-box;
		color: #1e293b;
	}
	.fms-elegant-input:focus {
		background: #ffffff;
		border-color: #3b82f6;
		box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
		outline: none;
	}
	.fms-elegant-btn {
		background: linear-gradient(135deg, #3b82f6, #2563eb);
		color: white;
		border: none;
		padding: 12px 24px;
		border-radius: 10px;
		font-size: 14px;
		font-weight: bold;
		cursor: pointer;
		transition: all 0.3s ease;
		box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
	}
	.fms-elegant-btn:hover {
		transform: translateY(-2px);
		box-shadow: 0 6px 15px rgba(37, 99, 235, 0.3);
	}
	.fms-elegant-btn-outline {
		background: #ffffff;
		color: #64748b;
		border: 1px solid #cbd5e1;
		padding: 12px 24px;
		border-radius: 10px;
		font-size: 14px;
		font-weight: bold;
		cursor: pointer;
		transition: all 0.3s ease;
	}
	.fms-elegant-btn-outline:hover {
		background: #f1f5f9;
		color: #0f172a;
	}
	.fms-date-wrap {
		display: flex;
		gap: 8px;
	}
	.fms-task-card {
		border: 1px solid #e2e8f0;
		border-radius: 12px;
		overflow: hidden;
		transition: all 0.3s;
	}
	.fms-task-card:hover {
		border-color: #cbd5e1;
		box-shadow: 0 4px 12px rgba(0,0,0,0.03);
	}
</style>

<div class="fms-elegant-container">
	
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'task_added' ) : ?>
			<div style="background:#ecfdf5; color:#065f46; padding:12px; border-radius:10px; font-size:13px; margin-bottom:20px; font-weight:bold; border-right:4px solid #10b981;">✅ کار جدید با موفقیت اضافه شد.</div>
		<?php elseif ( $_GET['message'] === 'task_updated' ) : ?>
			<div style="background:#ecfdf5; color:#065f46; padding:12px; border-radius:10px; font-size:13px; margin-bottom:20px; font-weight:bold; border-right:4px solid #10b981;">✅ تغییرات کار با موفقیت ذخیره شد.</div>
		<?php elseif ( $_GET['message'] === 'task_deleted' ) : ?>
			<div style="background:#fef2f2; color:#b91c1c; padding:12px; border-radius:10px; font-size:13px; margin-bottom:20px; font-weight:bold; border-right:4px solid #ef4444;">🗑️ کار مورد نظر با موفقیت لغو و حذف گردید.</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- فرم تعریف / ویرایش کار -->
	<h3 id="fms_form_title" style="margin-top:0; color:#0f172a; font-size:17px; border-bottom:2px solid #f1f5f9; padding-bottom:12px;">➕ تعریف کار جدید</h3>
	
	<form id="fms_task_form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="fms_save_task">
		<input type="hidden" name="task_id" id="form_task_id" value="0">
		<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
		<?php wp_nonce_field( 'fms_save_task_action', 'fms_save_task_nonce' ); ?>

		<div class="fms-elegant-grid">
			
			<!-- عنوان کار -->
			<div class="fms-elegant-field full-width">
				<label class="fms-elegant-label">عنوان کار:</label>
				<input type="text" name="task_title" id="form_title" class="fms-elegant-input" required placeholder="مثال: شستن حیاط">
			</div>

			<!-- نوع کار -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">نوع کار و مدل چرخه حیات:</label>
				<select name="task_type" id="form_type" class="fms-elegant-input" onchange="fmsHandleTaskTypeNotice(this)">
					<option value="value">امتیازی (ارزش‌آفرین - نیازمند رزرو/شکار)</option>
					<option value="citizenship">وظیفه پایه (شهروندی - آماده اجرا بدون رزرو)</option>
				</select>
				<small id="fms_task_type_hint" style="color:#0284c7; font-size:11px; margin-top:4px; display:none;">
					📌 وظایف شهروندی بدون رقابت یا دکمه رزرو، مستقیماً آماده جانمایی در زمان‌بندی روزانه هستند.
				</small>
			</div>

			<!-- وضعیت -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">وضعیت کار:</label>
				<select name="task_status" id="form_status" class="fms-elegant-input">
					<option value="active">فعال</option>
					<option value="expired">غیرفعال / منقضی</option>
				</select>
			</div>

<!-- سختی -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">ضریب سختی کار:</label>
				<input type="number" step="0.1" min="0.1" max="5.0" name="difficulty_multiplier" id="form_difficulty" class="fms-elegant-input" value="1.0">
			</div>

			<!-- زمان مورد انتظار والد -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">زمان تخمینی والد (دقیقه):</label>
				<input type="number" min="1" name="estimated_time" id="form_estimated_time" class="fms-elegant-input" value="30">
			</div>

			<!-- حداکثر زمان مجاز -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">حداکثر سقف مجاز (دقیقه):</label>
				<input type="number" min="0" name="max_time_allowed" id="form_max_time" class="fms-elegant-input" value="60">
			</div>

			<!-- بازه زمانی روزانه -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">بازه زمانی روزانه:</label>
				<select name="scheduled_slot" id="form_scheduled_slot" class="fms-elegant-input">
					<option value="morning">🌅 صبحگاه (۵ تا ۱۲)</option>
					<option value="afternoon" selected>☀️ عصرگاه (۱۲ تا ۱۷)</option>
					<option value="evening">🌇 غروب (۱۷ تا ۲۱)</option>
					<option value="night">🌙 شبانگاه (۲۱ تا ۵)</option>
				</select>
			</div>

			<!-- انتظارات و ملاک‌های قضاوت والد -->
			<div class="fms-elegant-field full-width">
				<label class="fms-elegant-label">انتظارات و ملاک‌های قضاوت والد:</label>
				<textarea name="expectations" id="form_expectations" rows="2" class="fms-elegant-input" placeholder="مثال: تمام اسباب‌بازی‌ها در کمد چیده شده و کف اتاق جارو شده باشد."></textarea>
			</div>

			<!-- ماتریس ۳ حالته تخصیص کار -->
			<div class="fms-elegant-field full-width" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:12px; padding:16px;">
				<label class="fms-elegant-label" style="font-size:13px; color:#0f172a; margin-bottom:10px;">
					🎯 ماتریس هوشمند نحوه تخصیص کار:
				</label>
				
				<div style="display:flex; gap:20px; flex-wrap:wrap; margin-bottom:14px;">
					<label style="cursor:pointer; display:flex; align-items:center; gap:6px; font-weight:600; font-size:13px; color:#1e293b;">
						<input type="radio" name="assign_mode" value="single" id="mode_single" checked onchange="fmsUpdateAssignModeUI()">
						عادی (انتخاب اختصاصی یک یا چند فرزند)
					</label>
					<label style="cursor:pointer; display:flex; align-items:center; gap:6px; font-weight:600; font-size:13px; color:#2563eb;">
						<input type="radio" name="assign_mode" value="parallel" id="mode_parallel" onchange="fmsUpdateAssignModeUI()">
						تخصیص موازی انفرادی (تولید مستقل برای همه)
					</label>
					<label style="cursor:pointer; display:flex; align-items:center; gap:6px; font-weight:600; font-size:13px; color:#7c3aed;">
						<input type="radio" name="assign_mode" value="team" id="mode_team" onchange="fmsUpdateAssignModeUI()">
						تیمی مشارکتی (یک کار مشترک با سهم‌بندی)
					</label>
				</div>

				<div id="fms_assigned_users_container" style="border-top:1px dashed #cbd5e1; padding-top:12px;">
					<span style="font-size:12px; color:#475569; display:block; margin-bottom:8px;">انتخاب مجریان کار (حداقل یک فرزند):</span>
					<div style="display:flex; gap:16px; flex-wrap:wrap;">
						<?php foreach($family_users as $u): ?>
							<label style="cursor:pointer; display:flex; align-items:center; gap:6px; font-size:13px; background:#fff; padding:6px 12px; border-radius:8px; border:1px solid #cbd5e1;">
								<input type="checkbox" name="assigned_users[]" value="<?php echo $u->ID; ?>" class="fms-child-checkbox" id="user_chk_<?php echo $u->ID; ?>">
								👤 <?php echo esc_html($u->display_name); ?>
							</label>
						<?php endforeach; ?>
					</div>
					<small id="fms_assign_mode_hint" style="color:#64748b; font-size:11px; display:block; margin-top:6px;">
						در حالت عادی، تیک زدن نام فرزند مدنظر الزامی است.
					</small>
				</div>
			</div>

			<!-- تاریخ شمسی ۱۰ ساله -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">تاریخ سررسید (انقضا):</label>
				<div class="fms-date-wrap">
					<select name="deadline_day" id="form_day" class="fms-elegant-input">
						<?php for($i=1; $i<=31; $i++): ?>
							<option value="<?php echo $i; ?>" <?php selected($tom_d, $i); ?>><?php echo $i; ?></option>
						<?php endfor; ?>
					</select>
					<select name="deadline_month" id="form_month" class="fms-elegant-input">
						<?php 
						$months = array(1=>'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند');
						foreach($months as $num => $name): ?>
							<option value="<?php echo $num; ?>" <?php selected($tom_m, $num); ?>><?php echo $name; ?></option>
						<?php endforeach; ?>
					</select>
					<select name="deadline_year" id="form_year" class="fms-elegant-input">
						<?php for($i=$tom_y; $i<=$tom_y+10; $i++): ?>
							<option value="<?php echo $i; ?>" <?php selected($tom_y, $i); ?>><?php echo $i; ?></option>
						<?php endfor; ?>
					</select>
				</div>
			</div>

			<!-- ساعت -->
			<div class="fms-elegant-field">
				<label class="fms-elegant-label">ساعت پایان:</label>
				<div class="fms-date-wrap" style="align-items: center;">
					<select name="deadline_hour" id="form_hour" class="fms-elegant-input">
						<?php for($i=0; $i<=23; $i++): $val = str_pad($i, 2, '0', STR_PAD_LEFT); ?>
							<option value="<?php echo $val; ?>" <?php selected('20', $val); ?>><?php echo $val; ?></option>
						<?php endfor; ?>
					</select>
					<span style="font-weight:bold; color:#94a3b8;">:</span>
					<select name="deadline_minute" id="form_minute" class="fms-elegant-input">
						<?php for($i=0; $i<=55; $i+=5): $val = str_pad($i, 2, '0', STR_PAD_LEFT); ?>
							<option value="<?php echo $val; ?>"><?php echo $val; ?></option>
						<?php endfor; ?>
					</select>
				</div>
			</div>

			<!-- روتین و ایام هفته -->
			<div class="fms-elegant-field full-width" style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px dashed #cbd5e1;">
				<label style="font-size:13px; font-weight:bold; color:#0f172a; display:flex; align-items:center; gap:8px; cursor:pointer;">
					<input type="checkbox" name="is_recurring" id="form_is_recurring" value="1" onchange="document.getElementById('fms_days_box').style.display = this.checked ? 'flex' : 'none';" style="transform: scale(1.2);">
					🔄 این کار یک روتین تکرارشونده است (تولید خودکار هر شب)
				</label>
				
				<div id="fms_days_box" style="display:none; gap:12px; margin-top:15px; flex-wrap:wrap; font-size:13px; color:#475569;">
					<label style="cursor:pointer;"><input type="checkbox" name="recurring_days[]" id="day_sat" value="sat" checked> شنبه</label>
					<label style="cursor:pointer;"><input type="checkbox" name="recurring_days[]" id="day_sun" value="sun" checked> یکشنبه</label>
					<label style="cursor:pointer;"><input type="checkbox" name="recurring_days[]" id="day_mon" value="mon" checked> دوشنبه</label>
					<label style="cursor:pointer;"><input type="checkbox" name="recurring_days[]" id="day_tue" value="tue" checked> سه‌شنبه</label>
					<label style="cursor:pointer;"><input type="checkbox" name="recurring_days[]" id="day_wed" value="wed" checked> چهارشنبه</label>
					<label style="cursor:pointer;"><input type="checkbox" name="recurring_days[]" id="day_thu" value="thu" checked> پنجشنبه</label>
					<label style="cursor:pointer;"><input type="checkbox" name="recurring_days[]" id="day_fri" value="fri" checked> جمعه</label>
				</div>
			</div>
		</div>

		<div style="margin-top:20px; display:flex; gap:10px;">
			<button type="submit" id="fms_submit_btn" class="fms-elegant-btn">ذخیره کار جدید</button>
			<button type="button" id="fms_cancel_btn" onclick="fmsResetForm()" class="fms-elegant-btn-outline" style="display:none;">لغو ویرایش</button>
		</div>
	</form>
</div>
<!-- بخش لیست کارها -->
<div class="fms-elegant-container">
	<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #f1f5f9; padding-bottom:14px; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
		<div style="display:flex; align-items:center; gap:14px;">
			<h3 style="margin:0; color:#0f172a; font-size:16px;">📋 فهرست کارهای تعریف‌شده</h3>
			
			<!-- دکمه دستی تحریک کارهای فردا -->
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
				<input type="hidden" name="action" value="fms_generate_tomorrow_tasks">
				<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
				<?php wp_nonce_field( 'fms_gen_tomorrow_action', 'fms_gen_tasks_nonce' ); ?>
				<button type="submit" class="button" style="background:#fef3c7; color:#b45309; border-color:#fde68a; font-weight:700; font-size:12px; height:32px; border-radius:8px;">
					⚡ تولید کارهای روتین فردا
				</button>
			</form>
		</div>
		
		<!-- فیلتر ترکیبی پیشرفته (وضعیت / انجام‌دهنده / مدل همکاری) -->
		<div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
			<!-- فیلتر وضعیت -->
			<select id="flt_combo_status" onchange="fmsApplyAdvancedFilters()" style="height:34px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;">
				<option value="all">وضعیت: همه</option>
				<option value="active" selected>وضعیت: فقط فعال</option>
				<option value="inactive">وضعیت: غیرفعال / منقضی</option>
			</select>

			<!-- فیلتر انجام‌دهنده -->
			<select id="flt_combo_assignee" onchange="fmsApplyAdvancedFilters()" style="height:34px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;">
				<option value="all" selected>انجام‌دهنده: همه اعضا</option>
				<option value="open">آزاد (بدون مجری)</option>
				<?php foreach($family_users as $u): ?>
					<option value="user_<?php echo $u->ID; ?>"><?php echo esc_html($u->display_name); ?></option>
				<?php endforeach; ?>
			</select>

			<!-- فیلتر مدل همکاری -->
			<select id="flt_combo_mode" onchange="fmsApplyAdvancedFilters()" style="height:34px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;">
				<option value="all" selected>مدل: هر دو حالت</option>
				<option value="single">مدل: انفرادی</option>
				<option value="shared">مدل: اشتراکی / تیمی</option>
			</select>
		</div>
	</div>

<?php 
	// استخراج و تفکیک کارهای فردا جهت نمایش در کادر اختصاصی
	$tomorrow_date_str = wp_date( 'Y-m-d', strtotime( '+1 day' ) );
	$tomorrow_tasks    = array_filter( $tasks, function( $item ) use ( $tomorrow_date_str ) {
		return ( in_array( $item->status, array( 'active', 'pending_approval' ) ) && ! empty( $item->deadline ) && wp_date( 'Y-m-d', strtotime( $item->deadline ) ) === $tomorrow_date_str );
	} );
	?>

	<!-- کادر اختصاصی پیش‌نمایش کارهای فردا (PTASK-05) -->
	<?php if ( ! empty( $tomorrow_tasks ) ) : ?>
		<div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 12px; padding: 16px; margin-bottom: 22px;">
			<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px dashed #bbf7d0; padding-bottom:8px;">
				<h4 style="margin:0; color:#166534; font-size:14px; font-weight:700;">
					📅 پیش‌نمایش کارهای صادرشده برای فردا (<?php echo count( $tomorrow_tasks ); ?> مورد)
				</h4>
				<span style="font-size:11px; background:#dcfce7; color:#15803d; padding:2px 8px; border-radius:12px; font-weight:bold;">
					آماده برای آغاز روز جدید
				</span>
			</div>
			<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:10px;">
				<?php foreach ( $tomorrow_tasks as $tt ) : 
					$assignee_name = 'آزاد / عمومی';
					if ( $tt->is_shared ) {
						$assignee_name = '🤝 تیمی مشارکتی';
					} elseif ( $tt->assigned_to > 0 ) {
						$u_obj = get_userdata( $tt->assigned_to );
						$assignee_name = $u_obj ? '👤 ' . esc_html( $u_obj->display_name ) : 'کاربر';
					}
				?>
					<div style="background:#ffffff; border:1px solid #bbf7d0; border-radius:8px; padding:10px 12px; display:flex; justify-content:space-between; align-items:center;">
						<div>
							<strong style="font-size:13px; color:#1e293b; display:block;"><?php echo esc_html( $tt->title ); ?></strong>
							<span style="font-size:11px; color:#64748b;">تخصیص: <?php echo $assignee_name; ?></span>
						</div>
						<span style="font-size:11px; font-weight:bold; color:#059669; background:#ecfdf5; padding:3px 8px; border-radius:6px;">
							<?php echo $tt->type === 'value' ? 'امتیازی' : 'شهروندی'; ?>
						</span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( empty( $tasks ) ) : ?>
		<p style="color:#94a3b8; font-size:13px; text-align:center; padding: 20px;">هیچ کاری یافت نشد.</p>
	<?php else : ?>
		<div id="fms_task_list" style="display:flex; flex-direction:column; gap:12px;">
			<?php 
			$tomorrow_date = wp_date('Y-m-d', strtotime('+1 day'));
			foreach ( $tasks as $t ) : 
				$is_active = in_array($t->status, ['active', 'pending_approval']);
				$task_date = $t->deadline ? wp_date('Y-m-d', strtotime($t->deadline)) : '';
				$is_tomorrow = ($task_date === $tomorrow_date) ? 'yes' : 'no';
				$assign_target = $t->is_shared ? 'shared' : ($t->assigned_to > 0 ? 'user_'.$t->assigned_to : 'open');
			?>
				<div class="fms-task-card" data-status="<?php echo $is_active ? 'active' : 'inactive'; ?>" data-tomorrow="<?php echo $is_tomorrow; ?>" data-assign="<?php echo $assign_target; ?>">
					
					<!-- خلاصه کار (آکاردئون کلیک‌شونده) -->
					<div onclick="fmsToggleAccordion(this)" style="padding:15px; background:<?php echo $t->is_recurring ? '#f0f9ff' : '#ffffff'; ?>; cursor:pointer; display:flex; justify-content:space-between; align-items:center; transition: background 0.2s;">
						<div>
							<strong style="color:#1e293b; font-size:14px;"><?php echo esc_html( $t->title ); ?></strong>
							<div style="font-size:11px; color:#64748b; margin-top:4px;">
								(<?php echo $t->type === 'value' ? 'امتیازی' : 'شهروندی'; ?>)
								<?php if($t->is_recurring) echo ' <span title="تکرارشونده">🔄</span>'; ?>
								<?php if($t->is_shared) echo ' <span title="اشتراکی">🤝</span>'; ?>
							</div>
						</div>
						<span style="font-size:11px; font-weight:bold; padding:4px 10px; border-radius:12px; color:#fff; background:<?php echo $is_active ? '#10b981' : '#94a3b8'; ?>;">
							<?php echo $is_active ? 'فعال' : 'غیرفعال'; ?>
						</span>
					</div>

					<!-- جزئیات کامل و عملیات (مخفی به صورت پیش‌فرض) -->
					<div class="fms-task-details" style="padding:15px; background:#f8fafc; display:none; border-top:1px dashed #cbd5e1; font-size:12px; color:#475569;">
						<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap:12px; margin-bottom:15px;">
							<div><strong style="color:#1e293b;">سختی:</strong> <?php echo esc_html($t->difficulty_multiplier); ?>x</div>
							<div><strong style="color:#1e293b;">سقف زمان:</strong> <?php echo $t->max_time_allowed > 0 ? $t->max_time_allowed.' دقیقه' : 'ندارد'; ?></div>
							<div><strong style="color:#1e293b;">انقضا:</strong> <?php echo $t->deadline ? wp_date('Y/m/d H:i', strtotime($t->deadline)) : 'ندارد'; ?></div>
							<div><strong style="color:#1e293b;">تخصیص:</strong> <?php 
								if($t->is_shared) echo 'اشتراکی'; 
								elseif($t->assigned_to > 0) {
									$u = get_userdata($t->assigned_to);
									echo $u ? esc_html($u->display_name) : 'کاربر حذف شده';
								} else echo 'آزاد';
							?></div>
						</div>
						
						<div style="display:flex; gap:10px; border-top:1px solid #e2e8f0; padding-top:12px;">
							<button type="button" onclick="fmsEditTask(<?php echo $t->id; ?>)" style="background:#f59e0b; color:#fff; border:none; padding:8px 16px; border-radius:8px; cursor:pointer; font-weight:bold; transition: opacity 0.2s;" onmouseover="this.style.opacity=0.8" onmouseout="this.style.opacity=1">✏️ ویرایش</button>
							
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('آیا از حذف/لغو این کار مطمئن هستید؟');" style="margin:0;">
								<input type="hidden" name="action" value="fms_delete_task">
								<input type="hidden" name="delete_task_id" value="<?php echo esc_attr( $t->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
								<?php wp_nonce_field( 'fms_delete_task_action', 'fms_delete_task_nonce' ); ?>
								<button type="submit" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:8px 16px; border-radius:8px; cursor:pointer; font-weight:bold; transition: background 0.2s;" onmouseover="this.style.background='#fecaca'" onmouseout="this.style.background='#fee2e2'">🗑️ حذف/لغو</button>
							</form>
						</div>
					</div>

				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<script>
var fmsTasksData = <?php echo json_encode($tasks_json); ?>;

function fmsToggleAccordion(el) {
	var details = el.nextElementSibling;
	if (details.style.display === 'block') {
		details.style.display = 'none';
	} else {
		details.style.display = 'block';
	}
}

// مدیریت پویای ماتریس ۳ حالته تخصیص کار
function fmsUpdateAssignModeUI() {
	var isParallel = document.getElementById('mode_parallel').checked;
	var isTeam = document.getElementById('mode_team').checked;
	var checkboxes = document.querySelectorAll('.fms-child-checkbox');
	var hint = document.getElementById('fms_assign_mode_hint');

	if (isParallel) {
		checkboxes.forEach(function(cb) {
			cb.checked = true;
			cb.disabled = true;
		});
		hint.innerText = 'در حالت موازی خودکار، یک نسخه مستقل از کار برای تک‌تک فرزندان فعال تولید می‌شود.';
		hint.style.color = '#2563eb';
	} else if (isTeam) {
		checkboxes.forEach(function(cb) {
			cb.disabled = false;
		});
		hint.innerText = 'در حالت تیمی، فرزندان همکار را انتخاب کنید. درصد سهم هر فرزند هنگام ثبت کار استعلام خواهد شد.';
		hint.style.color = '#7c3aed';
	} else {
		checkboxes.forEach(function(cb) {
			cb.disabled = false;
		});
		hint.innerText = 'در حالت عادی، تیک زدن نام فرزند مدنظر الزامی است.';
		hint.style.color = '#64748b';
	}
}

// فیلتر ترکیبی پیشرفته
function fmsApplyAdvancedFilters() {
	var selectedStatus = document.getElementById('flt_combo_status').value;
	var selectedAssignee = document.getElementById('flt_combo_assignee').value;
	var selectedMode = document.getElementById('flt_combo_mode').value;

	var cards = document.querySelectorAll('.fms-task-card');
	cards.forEach(function(card) {
		var status = card.getAttribute('data-status');
		var assign = card.getAttribute('data-assign');

		var matchStatus = (selectedStatus === 'all') || (status === selectedStatus);
		var matchAssignee = (selectedAssignee === 'all') || (assign === selectedAssignee);
		var matchMode = (selectedMode === 'all') || 
			(selectedMode === 'shared' && assign === 'shared') || 
			(selectedMode === 'single' && assign !== 'shared');

		if (matchStatus && matchAssignee && matchMode) {
			card.style.display = 'block';
		} else {
			card.style.display = 'none';
		}
	});
}

function fmsEditTask(taskId) {
	var task = null;
	for (var i = 0; i < fmsTasksData.length; i++) {
		if (fmsTasksData[i].id == taskId) {
			task = fmsTasksData[i];
			break;
		}
	}
	if (!task) return;

	document.getElementById('fms_form_title').innerText = '✏️ ویرایش کار: ' + task.title;
	document.getElementById('fms_submit_btn').innerText = 'ذخیره تغییرات';
	document.getElementById('fms_cancel_btn').style.display = 'inline-block';
	
	document.getElementById('form_task_id').value = task.id;
	document.getElementById('form_title').value = task.title;
	document.getElementById('form_type').value = task.type;
	document.getElementById('form_status').value = task.status;
	document.getElementById('form_difficulty').value = task.difficulty;
	document.getElementById('form_max_time').value = task.max_time;
	document.getElementById('form_estimated_time').value = task.estimated_time;
	document.getElementById('form_expectations').value = task.expectations;
	document.getElementById('form_scheduled_slot').value = task.scheduled_slot;

	// بازنشانی چک‌باکس‌های کاربران
	var checkboxes = document.querySelectorAll('.fms-child-checkbox');
	checkboxes.forEach(function(cb) {
		cb.checked = false;
		cb.disabled = false;
	});

	if (task.is_shared == 1) {
		document.getElementById('mode_team').checked = true;
	} else {
		document.getElementById('mode_single').checked = true;
	}

	if (task.assigned_users && task.assigned_users.length > 0) {
		task.assigned_users.forEach(function(uid) {
			var cb = document.getElementById('user_chk_' + uid);
			if (cb) cb.checked = true;
		});
	}

	fmsUpdateAssignModeUI();

	var chkRecurring = document.getElementById('form_is_recurring');
	if (task.is_recurring == 1) {
		chkRecurring.checked = true;
		document.getElementById('fms_days_box').style.display = 'flex';
		var rDays = task.recurring_days ? task.recurring_days.split(',') : [];
		['sat','sun','mon','tue','wed','thu','fri'].forEach(function(d){
			var el = document.getElementById('day_' + d);
			if (el) el.checked = rDays.indexOf(d) > -1;
		});
	} else {
		chkRecurring.checked = false;
		document.getElementById('fms_days_box').style.display = 'none';
	}

	if (task.jy) document.getElementById('form_year').value = task.jy;
	if (task.jm) document.getElementById('form_month').value = task.jm;
	if (task.jd) document.getElementById('form_day').value = task.jd;
	if (task.th) document.getElementById('form_hour').value = task.th;
	if (task.tm) document.getElementById('form_minute').value = task.tm;

	window.scrollTo({ top: document.getElementById('fms_form_title').offsetTop - 20, behavior: 'smooth' });
}

function fmsHandleTaskTypeNotice(selectEl) {
	var hint = document.getElementById('fms_task_type_hint');
	if (hint) {
		hint.style.display = (selectEl.value === 'citizenship') ? 'block' : 'none';
	}
}

function fmsResetForm() {
	document.getElementById('fms_task_form').reset();
	document.getElementById('fms_form_title').innerText = '➕ تعریف کار جدید';
	document.getElementById('fms_submit_btn').innerText = 'ذخیره کار جدید';
	document.getElementById('fms_cancel_btn').style.display = 'none';
	document.getElementById('form_task_id').value = '0';
	document.getElementById('fms_days_box').style.display = 'none';
	var hint = document.getElementById('fms_task_type_hint');
	if (hint) hint.style.display = 'none';
	fmsUpdateAssignModeUI();
}

document.addEventListener("DOMContentLoaded", function() {
	fmsUpdateAssignModeUI();
	fmsApplyAdvancedFilters();
});
</script>
