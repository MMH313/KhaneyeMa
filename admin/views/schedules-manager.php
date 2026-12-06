<?php
/**
 * پیشخوان مدیریت زمان‌بندی، تقویم و رویدادهای فرزندان در پنل مدیریت
 * نسخه پایدار ۱.۴.۱ - معماری متناظر با کانتینر والدین
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( 'شما اجازه دسترسی به این بخش را ندارید.' );
}

global $wpdb;
$sch_table   = $wpdb->prefix . 'fms_daily_schedules';
$tasks_table = $wpdb->prefix . 'fms_tasks';
$current_url = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http' ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

// استخراج لیست فرزندان خانواده
$children = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : get_users( array( 'role__not_in' => array( 'administrator' ) ) );

// تعیین فرزند انتخابی
$selected_child_id = isset( $_GET['child_id'] ) ? intval( $_GET['child_id'] ) : ( ! empty( $children ) ? $children[0]->ID : 0 );

// پنجره ناوبری ۵ روزه (۲ روز گذشته، امروز، ۲ روز آینده)
$nav_days = array();
for ( $i = -2; $i <= 2; $i++ ) {
	$ts        = strtotime( "$i days", current_time( 'timestamp' ) );
	$date_str  = date( 'Y-m-d', $ts );
	$day_short = date( 'D', $ts );

	$persian_day_names = array(
		'Sat' => 'شنبه',
		'Sun' => 'یکشنبه',
		'Mon' => 'دوشنبه',
		'Tue' => 'سه‌شنبه',
		'Wed' => 'چهارشنبه',
		'Thu' => 'پنج‌شنبه',
		'Fri' => 'جمعه',
	);
	$fa_name = isset( $persian_day_names[ $day_short ] ) ? $persian_day_names[ $day_short ] : $day_short;

	$j_label = $fa_name;
	if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
		list( $jy, $jm, $jd ) = FMS_Admin::gregorian_to_jalali( (int) date( 'Y', $ts ), (int) date( 'm', $ts ), (int) date( 'd', $ts ) );
		$j_label .= " ($jm/$jd)";
	}

	$nav_days[] = array(
		'date'     => $date_str,
		'label'    => $j_label,
		'is_today' => ( 0 === $i ),
	);
}

// تاریخ فعال (پیش‌فرض امروز)
$active_date = isset( $_GET['schedule_date'] ) ? sanitize_text_field( $_GET['schedule_date'] ) : current_time( 'Y-m-d' );

// واکشی برنامه‌های روز انتخابی برای فرزند انتخابی
$schedules = array();
if ( $selected_child_id > 0 ) {
	$schedules = $wpdb->get_results( $wpdb->prepare( "
		SELECT * FROM {$sch_table} 
		WHERE user_id = %d AND schedule_date = %s 
		ORDER BY start_time ASC
	", $selected_child_id, $active_date ) );
}

// پردازش فرم ثبت رویداد جدید توسط والد در پیشخوان
if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['fms_admin_save_schedule_nonce'] ) ) {
	if ( wp_verify_nonce( $_POST['fms_admin_save_schedule_nonce'], 'fms_admin_save_schedule_action' ) ) {
		$target_child = intval( $_POST['child_id'] );
		$sch_date     = sanitize_text_field( $_POST['schedule_date'] );
		$title        = sanitize_text_field( $_POST['title'] );
		$start_time   = sanitize_text_field( $_POST['start_time'] );
		$duration     = intval( $_POST['duration'] );
		$block_type   = sanitize_text_field( $_POST['block_type'] );
		$is_recurring = ! empty( $_POST['is_recurring'] ) ? 1 : 0;
		$rec_days     = isset( $_POST['recurring_days'] ) ? implode( ',', array_map( 'sanitize_text_field', $_POST['recurring_days'] ) ) : null;

		if ( $duration <= 0 ) $duration = 15;

		$parts         = explode( ':', $start_time );
		$start_minutes = ( intval( $parts[0] ) * 60 ) + intval( isset( $parts[1] ) ? $parts[1] : 0 );
		$end_minutes   = $start_minutes + $duration;
		$end_h         = floor( $end_minutes / 60 );
		$end_m         = $end_minutes % 60;
		$end_time      = sprintf( '%02d:%02d', min( 23, $end_h ), $end_m );

		$h = intval( $parts[0] );
		$scheduled_slot = 'morning';
		if ( $h >= 12 && $h < 17 ) $scheduled_slot = 'afternoon';
		elseif ( $h >= 17 && $h < 21 ) $scheduled_slot = 'evening';
		elseif ( $h >= 21 || $h < 6 ) $scheduled_slot = 'night';

		$start_formatted = ( strlen( $start_time ) === 5 ) ? $start_time . ':00' : $start_time;
		$end_formatted   = ( strlen( $end_time ) === 5 ) ? $end_time . ':00' : $end_time;

		$wpdb->insert(
			$sch_table,
			array(
				'user_id'        => $target_child,
				'schedule_date'  => $sch_date,
				'start_time'     => $start_formatted,
				'end_time'       => $end_formatted,
				'scheduled_slot' => $scheduled_slot,
				'block_type'     => $block_type,
				'title'          => $title,
				'status'         => 'scheduled',
				'creator_role'   => 'parent',
				'is_recurring'   => $is_recurring,
				'recurring_days' => $rec_days,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		wp_safe_redirect( add_query_arg( array( 'child_id' => $target_child, 'schedule_date' => $sch_date, 'message' => 'schedule_added' ), admin_url( 'admin.php?page=fms-schedules' ) ) );
		exit;
	}
}

// پردازش لغو موردی امروز از پیشخوان ادمین
if ( isset( $_GET['action'] ) && 'cancel_instance' === $_GET['action'] && isset( $_GET['schedule_id'] ) ) {
	check_admin_referer( 'fms_cancel_admin_schedule_' . $_GET['schedule_id'] );
	$sch_id = intval( $_GET['schedule_id'] );
	if ( class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'cancel_schedule_instance' ) ) {
		FMS_Core::cancel_schedule_instance( $sch_id, $active_date, 'لغو موردی توسط والد از پیشخوان' );
	}
	wp_safe_redirect( remove_query_arg( array( 'action', '_wpnonce' ), $current_url ) );
	exit;
}

// تفکیک برنامه‌های روز بر اساس ۴ بازه
$slots_grouped = array(
	'morning'   => array( 'title' => '🌅 صبحگاه (۰۶:۰۰ تا ۱۲:۰۰)', 'items' => array() ),
	'afternoon' => array( 'title' => '☀️ نیمروز و عصر (۱۲:۰۰ تا ۱۷:۰۰)', 'items' => array() ),
	'evening'   => array( 'title' => '🌇 غروب (۱۷:۰۰ تا ۲۱:۰۰)', 'items' => array() ),
	'night'     => array( 'title' => '🌙 شبانگاه (۲۱:۰۰ تا ۲۴:۰۰)', 'items' => array() ),
);

foreach ( $schedules as $item ) {
	$slot_key = isset( $slots_grouped[ $item->scheduled_slot ] ) ? $item->scheduled_slot : 'morning';
	$slots_grouped[ $slot_key ]['items'][] = $item;
}
?>

<div class="wrap fms-admin-wrap" style="direction: rtl;">
	<h1 class="wp-heading-inline">⏰ مدیریت زمان‌بندی و تقویم روزانه فرزندان</h1>
	<p style="color: #64748b; font-size: 13px; margin: 4px 0 18px 0;">
		برنامه‌ریزی رویدادهای صلب (مدرسه، کلاس، باشگاه)، پایش تقویم ۱۸ ساعته و مدیریت لغو موردی برنامه‌ها.
	</p>
	<hr class="wp-header-end">

	<?php if ( isset( $_GET['message'] ) && 'schedule_added' === $_GET['message'] ) : ?>
		<div class="notice notice-success is-dismissible" style="margin-bottom: 20px;"><p>✅ رویداد جدید با موفقیت در خط زمان ثبت شد.</p></div>
	<?php endif; ?>

	<!-- انتخابگر فرزند (Child Selector) -->
	<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
		<div style="display: flex; align-items: center; gap: 10px;">
			<span style="font-size: 13px; font-weight: bold; color: #1e293b;">👤 فرزند هدف:</span>
			<div style="display: flex; gap: 8px;">
				<?php foreach ( $children as $child ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'child_id' => $child->ID, 'schedule_date' => $active_date ), admin_url( 'admin.php?page=fms-schedules' ) ) ); ?>" 
					   class="button <?php echo ( $selected_child_id === $child->ID ) ? 'button-primary' : 'button-secondary'; ?>"
					   style="border-radius: 8px; font-weight: bold; font-size: 12px;">
						<?php echo esc_html( $child->display_name ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- نوار ناوبری ۵ روزه -->
		<div style="display: flex; gap: 6px; align-items: center;">
			<span style="font-size: 12px; color: #64748b; margin-left: 4px;">📅 تاریخ:</span>
			<?php foreach ( $nav_days as $nd ) : ?>
				<a href="<?php echo esc_url( add_query_arg( array( 'child_id' => $selected_child_id, 'schedule_date' => $nd['date'] ), admin_url( 'admin.php?page=fms-schedules' ) ) ); ?>"
				   style="padding: 5px 10px; border-radius: 6px; text-decoration: none; font-size: 11.5px; font-weight: bold; <?php echo ( $active_date === $nd['date'] ) ? 'background:#2563eb; color:#fff;' : 'background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;'; ?>">
					<?php echo esc_html( $nd['label'] ); ?>
					<?php if ( $nd['is_today'] ) : ?>
						<span style="font-size: 9px; opacity: 0.85;">(امروز)</span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<div style="display: grid; grid-template-columns: 320px 1fr; gap: 20px; align-items: flex-start;">
		
		<!-- فرم افزودن رویداد / روتین ثابت توسط والد -->
		<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
			<h3 style="margin-top: 0; font-size: 14px; color: #0f172a; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
				➕ ثبت رویداد یا روتین جدید
			</h3>

			<form method="post" action="<?php echo esc_url( $current_url ); ?>">
				<input type="hidden" name="child_id" value="<?php echo esc_attr( $selected_child_id ); ?>">
				<input type="hidden" name="schedule_date" value="<?php echo esc_attr( $active_date ); ?>">
				<?php wp_nonce_field( 'fms_admin_save_schedule_action', 'fms_admin_save_schedule_nonce' ); ?>

				<div style="margin-bottom: 12px;">
					<label style="display: block; font-size: 12px; font-weight: bold; margin-bottom: 4px; color: #334155;">عنوان رویداد:</label>
					<input type="text" name="title" class="widefat" required placeholder="مثال: مدرسه، کلاس زبان، باشگاه..." style="border-radius: 6px;">
				</div>

				<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
					<div>
						<label style="display: block; font-size: 12px; font-weight: bold; margin-bottom: 4px; color: #334155;">ساعت شروع:</label>
						<input type="time" name="start_time" value="08:00" required class="widefat" style="border-radius: 6px; text-align: center; direction: ltr;">
					</div>
					<div>
						<label style="display: block; font-size: 12px; font-weight: bold; margin-bottom: 4px; color: #334155;">مدت (دقیقه):</label>
						<input type="number" name="duration" min="5" step="5" value="60" required class="widefat" style="border-radius: 6px; text-align: center;">
					</div>
				</div>

				<div style="margin-bottom: 12px;">
					<label style="display: block; font-size: 12px; font-weight: bold; margin-bottom: 4px; color: #334155;">نوع رویداد:</label>
					<select name="block_type" class="widefat" style="border-radius: 6px;">
						<option value="fixed_event">رویداد صلب (مدرسه، کلاس، قرار ثابت)</option>
						<option value="routine">روتین خانوادگی</option>
						<option value="study">مطالعه و درس</option>
						<option value="exercise">ورزش و سلامت</option>
					</select>
				</div>

				<div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px; margin-bottom: 16px;">
					<label style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: bold; color: #1e293b; cursor: pointer;">
						<input type="checkbox" name="is_recurring" value="1" onchange="document.getElementById('fms_admin_days_box').style.display = this.checked ? 'block' : 'none';">
						🔄 رویداد هفتگی تکرارشونده
					</label>
					<div id="fms_admin_days_box" style="display: none; margin-top: 8px; font-size: 11px; color: #475569;">
						<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 4px;">
							<label><input type="checkbox" name="recurring_days[]" value="sat" checked> شنبه</label>
							<label><input type="checkbox" name="recurring_days[]" value="sun" checked> یکشنبه</label>
							<label><input type="checkbox" name="recurring_days[]" value="mon" checked> دوشنبه</label>
							<label><input type="checkbox" name="recurring_days[]" value="tue" checked> سه‌شنبه</label>
							<label><input type="checkbox" name="recurring_days[]" value="wed" checked> چهارشنبه</label>
							<label><input type="checkbox" name="recurring_days[]" value="thu"> پنجشنبه</label>
							<label><input type="checkbox" name="recurring_days[]" value="fri"> جمعه</label>
						</div>
					</div>
				</div>

				<button type="submit" class="button button-primary" style="width: 100%; height: 36px; font-weight: bold; border-radius: 6px;">
					📌 ثبت رویداد در خط زمان
				</button>
			</form>
		</div>

		<!-- ستون نمایش خط زمان و ماتریس روزانه -->
		<div style="display: flex; flex-direction: column; gap: 14px;">
			<?php foreach ( $slots_grouped as $sg_key => $sg_data ) : ?>
				<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
					<div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #e2e8f0; padding-bottom: 8px; margin-bottom: 10px;">
						<strong style="font-size: 13px; color: #1e293b;"><?php echo esc_html( $sg_data['title'] ); ?></strong>
						<span style="font-size: 11px; color: #64748b;"><?php echo count( $sg_data['items'] ); ?> فعالیت</span>
					</div>

					<?php if ( empty( $sg_data['items'] ) ) : ?>
						<p style="margin: 0; font-size: 11.5px; color: #94a3b8; text-align: center; padding: 8px 0;">اسلات‌های این بازه آزاد هستند.</p>
					<?php else : ?>
						<div style="display: flex; flex-direction: column; gap: 8px;">
							<?php foreach ( $sg_data['items'] as $it ) : 
								$is_cancelled = ( 1 === (int) $it->is_cancelled || 'cancelled' === $it->status );
								$start_clean  = substr( $it->start_time, 0, 5 );
								$end_clean    = substr( $it->end_time, 0, 5 );
								$is_rec       = ( 1 === (int) $it->is_recurring );

								$bg_color     = '#f8fafc';
								$border_color = '#e2e8f0';
								if ( $is_cancelled ) {
									$bg_color     = '#f1f5f9';
									$border_color = '#cbd5e1';
								} elseif ( 'fixed_event' === $it->block_type ) {
									$bg_color     = '#eff6ff';
									$border_color = '#bfdbfe';
								} elseif ( 'voluntary' === $it->block_type ) {
									$bg_color     = '#fffbeb';
									$border_color = '#fde68a';
								}
							?>
								<div style="background: <?php echo esc_attr( $bg_color ); ?>; border: 1px solid <?php echo esc_attr( $border_color ); ?>; border-radius: 8px; padding: 8px 12px; display: flex; justify-content: space-between; align-items: center; <?php echo $is_cancelled ? 'opacity: 0.65;' : ''; ?>">
									<div style="display: flex; align-items: center; gap: 8px;">
										<span style="font-size: 11px; font-weight: bold; background: #ffffff; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px; color: #0284c7;">
											<?php echo esc_html( $start_clean . ' - ' . $end_clean ); ?>
										</span>
										<strong style="font-size: 12.5px; color: <?php echo $is_cancelled ? '#64748b; text-decoration: line-through;' : '#1e293b;'; ?>">
											<?php echo esc_html( $it->title ); ?>
										</strong>
										<?php if ( $is_rec ) : ?>
											<span style="font-size: 10px; background: #f3e8ff; color: #7e22ce; padding: 1px 5px; border-radius: 4px;">روتین هفتگی</span>
										<?php endif; ?>
										<?php if ( $is_cancelled ) : ?>
											<span style="font-size: 10px; background: #fee2e2; color: #dc2626; padding: 1px 5px; border-radius: 4px; font-weight: bold;">لغو برای امروز</span>
										<?php endif; ?>
									</div>

									<div style="display: flex; gap: 6px; align-items: center;">
										<?php if ( ! $is_cancelled && $is_rec ) : ?>
											<?php
											$cancel_url = wp_nonce_url(
												add_query_arg( array(
													'action'        => 'cancel_instance',
													'schedule_id'   => $it->id,
													'child_id'      => $selected_child_id,
													'schedule_date' => $active_date,
												), admin_url( 'admin.php?page=fms-schedules' ) ),
												'fms_cancel_admin_schedule_' . $it->id
											);
											?>
											<a href="<?php echo esc_url( $cancel_url ); ?>" 
											   onclick="return confirm('آیا از لغو این رویداد صرفاً برای امروز اطمینان دارید؟\n(الگوی روتین هفتگی برای هفته‌های آتی کاملاً حفظ خواهد شد)');"
											   class="button button-small" style="font-size: 11px; color: #d97706; border-color: #fde68a;">
												🚫 لغو برای امروز
											</a>
										<?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

	</div>
</div>