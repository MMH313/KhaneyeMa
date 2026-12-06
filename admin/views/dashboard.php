<?php
/**
 * رابط کاربری داشبورد اصلی والدین (پنل بررسی و تایید کارها)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم
}

global $wpdb;
$logs_table    = $wpdb->prefix . 'fms_task_logs';
$tasks_table   = $wpdb->prefix . 'fms_tasks';

// دریافت آمار سریع
$pending_count = $wpdb->get_var( "SELECT COUNT(id) FROM {$logs_table} WHERE status = 'pending'" );
$active_tasks  = $wpdb->get_var( "SELECT COUNT(id) FROM {$tasks_table} WHERE status = 'active'" );
$total_points  = $wpdb->get_var( "SELECT SUM(balance) FROM {$wallets_table}" );

// دریافت لیست کارهای در انتظار تایید همراه با فیلدهای نسخه ۱.۴.۱ (تفکیک نوع و زمان واقعی)
$pending_logs = $wpdb->get_results( "
	SELECT l.*, 
	       COALESCE(t.title, 'کار داوطلبانه') AS task_title, 
	       COALESCE(t.type, 'value') AS task_type,
	       COALESCE(t.difficulty_multiplier, 1.0) AS difficulty_multiplier, 
	       COALESCE(t.max_time_allowed, 0) AS max_time_allowed,
	       COALESCE(t.estimated_time, t.max_time_allowed, 0) AS estimated_time,
	       t.expectations
	FROM {$logs_table} l 
	LEFT JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.status IN ('pending', 'needs_revision') 
	ORDER BY l.id ASC
" );
?>

<div class="wrap">
	<h1 class="wp-heading-inline">داشبورد والدین (خانه ما)</h1>
	<hr class="wp-header-end">

	<?php
	// پیام‌های موفقیت
	if ( isset( $_GET['message'] ) ) {
		if ( $_GET['message'] === 'approved' ) {
			echo '<div class="notice notice-success is-dismissible"><p>کار تایید شد و امتیاز به کیف پول فرزند واریز گردید.</p></div>';
		} elseif ( $_GET['message'] === 'rejected' ) {
			echo '<div class="notice notice-error is-dismissible"><p>کار رد شد و امتیازی تعلق نگرفت.</p></div>';
		} elseif ( $_GET['message'] === 'loan_approved' ) {
			echo '<div class="notice notice-success is-dismissible"><p>✅ وام تایید شد و مبلغ به کیف پول فرزند واریز گردید.</p></div>';
		} elseif ( $_GET['message'] === 'loan_rejected' ) {
			echo '<div class="notice notice-error is-dismissible"><p>❌ درخواست وام رد شد.</p></div>';
		}
	}
	?>


<!-- ویجت‌های آمار سریع -->
	<div style="display: flex; gap: 20px; margin-top: 20px; margin-bottom: 20px;">
		<div style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 5px; flex: 1; text-align: center;">
			<h3 style="margin: 0; color: #555;">کارهای در انتظار تایید</h3>
			<p style="font-size: 24px; font-weight: bold; color: orange; margin: 10px 0 0 0;"><?php echo intval( $pending_count ); ?></p>
		</div>
		<div style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 5px; flex: 1; text-align: center;">
			<h3 style="margin: 0; color: #555;">کارهای فعال (تخته)</h3>
			<p style="font-size: 24px; font-weight: bold; color: blue; margin: 10px 0 0 0;"><?php echo intval( $active_tasks ); ?></p>
		</div>
		<div style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 5px; flex: 1; text-align: center;">
			<h3 style="margin: 0; color: #555;">مجموع امتیازات توزیع‌شده</h3>
			<p style="font-size: 24px; font-weight: bold; color: green; margin: 10px 0 0 0;"><?php echo floatval( $total_points ); ?></p>
		</div>
	</div>

<?php
// آماده‌سازی داده‌های واقعی تحلیل ۷ روز گذشته و هشدارهای تربیتی (اقدام ۱۴ نسخه ۱.۳.۰)
	$wallets_table = $wpdb->prefix . 'fms_wallets';
	$children      = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : get_users( array( 'role__not_in' => array( 'administrator' ) ) );
	$days_keys     = array();
	$days_labels   = array();

	$persian_day_names = array(
		'Sat' => 'شنبه',
		'Sun' => 'یکشنبه',
		'Mon' => 'دوشنبه',
		'Tue' => 'سه‌شنبه',
		'Wed' => 'چهارشنبه',
		'Thu' => 'پنج‌شنبه',
		'Fri' => 'جمعه'
	);

	for ( $i = 6; $i >= 0; $i-- ) {
		$ts           = strtotime( "-$i days", current_time( 'timestamp' ) );
		$day_sql_date = date( 'Y-m-d', $ts );
		$day_short    = date( 'D', $ts );
		$fa_day_name  = isset( $persian_day_names[ $day_short ] ) ? $persian_day_names[ $day_short ] : $day_short;

		$j_label = $fa_day_name;
		if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
			list( $jy, $jm, $jd ) = FMS_Admin::gregorian_to_jalali( date( 'Y', $ts ), date( 'm', $ts ), date( 'd', $ts ) );
			$j_label .= ' (' . $jm . '/' . $jd . ')';
		}

		$days_keys[]   = $day_sql_date;
		$days_labels[] = $j_label;
	}

	$chart_datasets        = array();
	$demotivated_children  = array();
	$streak_break_children = array();
	$hoarding_children     = array();
	$palette               = array( '#3b82f6', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6' );
	$color_idx             = 0;

	foreach ( $children as $child ) {
		$child_id   = $child->ID;
		$child_name = $child->display_name;

		$wallet  = $wpdb->get_row( $wpdb->prepare( "SELECT balance, current_streak, streak_freezes FROM {$wallets_table} WHERE user_id = %d", $child_id ) );
		$balance = $wallet ? floatval( $wallet->balance ) : 0;
		$streak  = $wallet ? intval( $wallet->current_streak ) : 0;
		$freezes = $wallet ? intval( $wallet->streak_freezes ) : 0;
		
		// جمع کل کارهای تایید شده این فرزند در سیستم
		$all_time_completed = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(id) FROM {$logs_table} WHERE user_id = %d AND status IN ('parent_approved', 'auto_approved')",
			$child_id
		) );

		// کارهای انجام‌شده در ۷ روز اخیر
		$week_completed = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(id) FROM {$logs_table} WHERE user_id = %d AND status IN ('parent_approved', 'auto_approved') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
			$child_id
		) );

		// سناریو ۱: تشخیص افت انگیزه هفتگی (گفت‌وگوی همدلانه به جای پاداش مادی صرف)
		if ( intval( $all_time_completed ) >= 3 && intval( $week_completed ) <= 1 ) {
			$demotivated_children[] = $child_name;
		}

		// سناریو ۲: شکست استمرار (زنجیره صفر شده در حالی که سابقه فعالیت داشته و سپر ندارد)
		if ( intval( $all_time_completed ) >= 4 && 0 === $streak && 0 === $freezes ) {
			$streak_break_children[] = array( 'id' => $child_id, 'name' => $child_name );
		}

		// سناریو ۳: انباشت امتیاز بالا (موجودی بیش از ۳۰۰ سکه بدون خرج کردن - پیشنهاد هدف جمعی/خاطره‌ساز)
		if ( $balance >= 300 ) {
			$hoarding_children[] = array( 'name' => $child_name, 'balance' => $balance );
		}

		// استخراج زمان واقعی روزانه برای نمودار خطی بر اساس دقایق واقعی تقویمی
		$daily_minutes = array();
		foreach ( $days_keys as $day_date ) {
			$minutes = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COALESCE(SUM(claimed_time), 0) FROM {$logs_table} 
				 WHERE user_id = %d 
				   AND status IN ('parent_approved', 'auto_approved', 'pending') 
				   AND DATE(created_at) = %s",
				$child_id,
				$day_date
			) );
			$daily_minutes[] = $minutes;
		}

		$current_color    = $palette[ $color_idx % count( $palette ) ];
		$chart_datasets[] = array(
			'label'           => $child_name,
			'data'            => $daily_minutes,
			'borderColor'     => $current_color,
			'backgroundColor' => $current_color . '22',
			'borderWidth'     => 2,
			'fill'            => true,
			'tension'         => 0.35,
			'pointRadius'     => 4
		);
		$color_idx++;
	}
	?>

	<!-- موتور پیشنهادهای تربیتی فعال (Active Pedagogical Advisories - اصلاح ۱۶) -->
	<?php if ( ! empty( $streak_break_children ) || ! empty( $hoarding_children ) || ! empty( $demotivated_children ) ) : ?>
		<div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 25px;">
			
			<!-- ۱. هشدار شکست استمرار و پیشنهاد سپر انجماد -->
			<?php foreach ( $streak_break_children as $sbc ) : ?>
				<div style="background: #eff6ff; border-right: 4px solid #3b82f6; border-radius: 8px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
					<div>
						<strong style="color: #1e40af; font-size: 13px;">🛡️ پیشنهاد مربی‌گری: احیای زنجیره استمرار برای <?php echo esc_html( $sbc['name'] ); ?></strong>
						<p style="margin: 4px 0 0 0; color: #1e3a8a; font-size: 12px; line-height: 1.5;">
							زنجیره روزانه این فرزند به پایان رسیده و سپر محافظ ندارد. برای پیشگیری از سرخوردگی، می‌توانید یک «سپر انجماد تشویقی» هدیه دهید.
						</p>
					</div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fms-members' ) ); ?>" class="button button-secondary" style="font-size: 12px; font-weight: bold;">
						🎁 بررسی و اعطای سپر تشویقی
					</a>
				</div>
			<?php endforeach; ?>

			<!-- ۲. هشدار انباشت امتیاز و پیشنهاد هدف جمعی یا پاداش تجربی -->
			<?php if ( ! empty( $hoarding_children ) ) : ?>
				<div style="background: #fdf4ff; border-right: 4px solid #c026d3; border-radius: 8px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
					<div>
						<strong style="color: #86198f; font-size: 13px;">🎯 فرصت تربیتی: هدایت نقدینگی و اهداف خاطره‌ساز</strong>
						<p style="margin: 4px 0 0 0; color: #701a75; font-size: 12px; line-height: 1.5;">
							موجودی امتیاز برخی فرزندان به سطح بالایی رسیده است. پیشنهاد می‌شود یک **پاداش تجربی خانوادگی** (مانند سفر یا تفریح جمعی) در فروشگاه تعریف کنید تا روحیه مشارکت تقویت شود.
						</p>
					</div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fms-rewards' ) ); ?>" class="button button-secondary" style="font-size: 12px; font-weight: bold;">
						⛺ تعریف پاداش تجربی / جمعی
					</a>
				</div>
			<?php endif; ?>

			<!-- ۳. هشدار افت انگیزه و دعوت به گفت‌وگوی همدلانه -->
			<?php if ( ! empty( $demotivated_children ) ) : ?>
				<div style="background: #fffbeb; border-right: 4px solid #f59e0b; border-radius: 8px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
					<div>
						<strong style="color: #b45309; font-size: 13px;">💬 نگاه مشاوره‌ای: افت مشارکت در روزهای اخیر</strong>
						<p style="margin: 4px 0 0 0; color: #78350f; font-size: 12px; line-height: 1.5;">
							مشارکت <strong><?php echo esc_html( implode( '، ', $demotivated_children ) ); ?></strong> کاهش یافته است. به جای وضع تکالیف دستوری یا پاداش مادی صرف، پیشنهاد می‌شود در دورهمی شبانه یک گفت‌وگوی کوتاه و همدلانه داشته باشید.
						</p>
					</div>
					<span style="background: #fef3c7; color: #92400e; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: bold;">
						نیاز به شنیدن و همدلی ❤️
					</span>
				</div>
			<?php endif; ?>

		</div>
	<?php endif; ?>

	<!-- نمودار روند مشارکت هفتگی فرزندان -->
	<div class="postbox" style="margin-bottom: 25px;">
		<div class="postbox-header">
			<h2 class="hndle"><span>📈 تحلیل روند مشارکت فرزندان (۷ روز گذشته - دقیقه فعالیت)</span></h2>
		</div>
		<div class="inside" style="padding: 15px 20px;">
			<div style="position: relative; height: 260px; width: 100%;">
				<canvas id="fmsParticipationChart"></canvas>
			</div>
		</div>
	</div>

	<script>
	document.addEventListener('DOMContentLoaded', function() {
		if ( typeof Chart === 'undefined' ) return;
		var ctx = document.getElementById('fmsParticipationChart');
		if ( ! ctx ) return;

		var chartLabels = <?php echo json_encode( $days_labels ); ?>;
		var chartData   = <?php echo json_encode( $chart_datasets ); ?>;

		new Chart(ctx, {
			type: 'line',
			data: {
				labels: chartLabels,
				datasets: chartData
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: { position: 'top', rtl: true }
				},
				scales: {
					y: {
						beginAtZero: true,
						title: { display: true, text: 'میانگین فعالیت (دقیقه)' }
					}
				}
			}
		});
	});
	</script>

	<!-- کارتابل بررسی و تایید کارها -->
	<div class="postbox">
		<div class="postbox-header"><h2 class="hndle"><span>کارتابل تایید کارهای فرزندان</span></h2></div>
		<div class="inside">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>نام فرزند</th>
						<th>عنوان کار</th>
						<th>زمان اعلامی (دقیقه)</th>
						<th>خودارزیابی فرزند</th>
						<th>عملیات (تعیین کیفیت و تایید)</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $pending_logs ) ) : ?>
						<tr>
							<td colspan="5">هیچ کاری در انتظار تایید نیست. خسته نباشید!</td>
						</tr>
					<?php else : ?>
						<?php foreach ( $pending_logs as $log ) : 
							$user_info = get_userdata( $log->user_id );
							$child_name = $user_info ? $user_info->display_name : 'کاربر حذف شده';
						?>
							<tr>
								<td><strong><?php echo esc_html( $child_name ); ?></strong></td>
<td>
									<div style="display: flex; align-items: center; gap: 6px;">
										<strong><?php echo esc_html( $log->task_title ); ?></strong>
										<?php if ( 'citizenship' === $log->task_type ) : ?>
											<span style="font-size: 10px; font-weight: bold; background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px;">🏛️ شهروندی</span>
										<?php elseif ( $log->is_voluntary ) : ?>
											<span style="font-size: 10px; font-weight: bold; background: #fef3c7; color: #b45309; padding: 2px 6px; border-radius: 4px;">🌟 داوطلبانه</span>
										<?php endif; ?>
									</div>
									<small style="color: gray;">سقف زمان مجاز: <?php echo $log->max_time_allowed > 0 ? $log->max_time_allowed . ' دقیقه' : 'ندارد'; ?></small>
									
									<?php if ( ! empty( $log->child_note ) ) : ?>
										<div style="margin-top: 8px; padding: 8px 12px; background: #fffbeb; border-right: 3px solid #f59e0b; font-size: 12px; color: #b45309; border-radius: 4px; line-height: 1.5;">
											<strong>📝 پیام فرزند:</strong> <?php echo nl2br( esc_html( $log->child_note ) ); ?>
										</div>
									<?php endif; ?>
								</td>
								<td>
									<strong><?php echo esc_html( $log->claimed_time ); ?> دقیقه واقعی</strong><br>
									<div style="margin-top: 6px; font-size: 11px; color: #475569; font-weight: bold; background: #f1f5f9; padding: 4px 8px; border-radius: 4px; display: inline-block;">
										سهم از کار: <?php echo esc_html( $log->share_percent ); ?>٪
									</div>
									<?php if ( ! empty( $log->planned_time ) ) : ?>
										<div style="font-size: 10.5px; color: #0284c7; margin-top: 3px;">
											🕒 ساعت در جدول: <?php echo esc_html( $log->planned_time ); ?>
										</div>
									<?php endif; ?>
								</td>

								<td>
									<?php if ( $log->self_rating ) : ?>
										<span style="color: #2271b1; font-weight: bold;"><?php echo esc_html( $log->self_rating ); ?>٪</span>
									<?php else : ?>
										<span style="color: gray;">ثبت نشده</span>
									<?php endif; ?>
								</td>
<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="admin_form_<?php echo $log->id; ?>" style="background: #ffffff; padding: 12px; border-radius: 8px; border: 1px solid #cbd5e1; width: 100%; box-sizing: border-box;">
										<input type="hidden" name="action" value="fms_evaluate_task">
										<input type="hidden" name="log_id" value="<?php echo esc_attr( $log->id ); ?>">
										<input type="hidden" name="eval_difficulty" value="<?php echo esc_attr( $log->difficulty_multiplier ); ?>">
										<input type="hidden" name="task_type" value="<?php echo esc_attr( $log->task_type ); ?>">
										<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-dashboard' ) ); ?>">
										<?php wp_nonce_field( 'fms_eval_action', 'fms_eval_nonce' ); ?>
										
										<!-- زمان کارشناسی والد و پیش‌نمایش امتیاز در ادمین (بر مبنای دقیقه واقعی) -->
										<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px; background: #f8fafc; padding: 6px 10px; border-radius: 6px;">
											<div style="display: flex; align-items: center; gap: 6px;">
												<label style="font-size: 11px; font-weight: bold;">⏱️ زمان کارشناسی:</label>
												<input type="number" name="eval_time" id="admin_eval_time_<?php echo $log->id; ?>" min="1" max="600" value="<?php echo esc_attr( $log->claimed_time ); ?>" oninput="fmsAdminRecalculate(<?php echo $log->id; ?>, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo intval($log->self_rating); ?>, '<?php echo esc_js($log->task_type); ?>')" style="width: 70px; height: 28px; text-align: center; font-weight: bold;">
												<span style="font-size: 11px; color: #64748b;">دقیقه</span>
											</div>
											<span id="admin_score_preview_<?php echo $log->id; ?>" style="font-size: 11px; font-weight: bold; color: <?php echo 'citizenship' === $log->task_type ? '#0369a1' : '#15803d'; ?>; background: <?php echo 'citizenship' === $log->task_type ? '#e0f2fe' : '#dcfce7'; ?>; padding: 2px 8px; border-radius: 10px;">
												<?php if ( 'citizenship' === $log->task_type ) : ?>
													اعتبار: <?php echo round( (int)$log->claimed_time * (float)$log->difficulty_multiplier, 0 ); ?> XP 🏛️
												<?php else : ?>
													امتیاز نهایی: <?php echo round( (int)$log->claimed_time * (float)$log->difficulty_multiplier, 1 ); ?> 🪙
												<?php endif; ?>
											</span>
										</div>

										<!-- انتخابگر ۵ سطحی توصیفی در ادمین -->
										<div style="display: flex; gap: 6px; margin-bottom: 8px; flex-wrap: wrap;">
											<label style="font-size: 11px;"><input type="radio" name="rating_tier" value="5" checked onchange="fmsAdminRecalculate(<?php echo $log->id; ?>, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo intval($log->self_rating); ?>)"> 🌟 عالی</label>
											<label style="font-size: 11px;"><input type="radio" name="rating_tier" value="4" onchange="fmsAdminRecalculate(<?php echo $log->id; ?>, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo intval($log->self_rating); ?>)"> 👏 خیلی خوب</label>
											<label style="font-size: 11px;"><input type="radio" name="rating_tier" value="3" onchange="fmsAdminRecalculate(<?php echo $log->id; ?>, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo intval($log->self_rating); ?>)"> 👍 خوب</label>
											<label style="font-size: 11px;"><input type="radio" name="rating_tier" value="2" onchange="fmsAdminRecalculate(<?php echo $log->id; ?>, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo intval($log->self_rating); ?>)"> 🤏 متوسط</label>
											<label style="font-size: 11px; color: #b91c1c;"><input type="radio" name="rating_tier" value="1" onchange="fmsAdminRecalculate(<?php echo $log->id; ?>, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo intval($log->self_rating); ?>)"> 🔁 بازبینی</label>
										</div>

										<!-- کادر بازبینی مربی‌گری ادمین -->
										<div id="admin_feedback_box_<?php echo $log->id; ?>" style="display: none; margin-bottom: 8px;">
											<textarea name="parent_feedback" rows="2" placeholder="یادداشت مربی‌گری برای فرزند..." style="width: 100%; font-size: 11px; border: 1px solid #fca5a5; border-radius: 4px; padding: 4px;"></textarea>
										</div>
										
										<div style="display: flex; gap: 6px; flex-wrap: wrap;">
											<button type="submit" name="eval_action" value="approve" class="button button-primary button-small">✅ تایید</button>
											<button type="submit" name="eval_action" value="approve_2x" class="button button-small" style="background: #f59e0b; color: #fff; border-color: #d97706;" onclick="return confirm('تایید با پاداش ۲ برابر؟');">🎁 2x</button>
											<button type="submit" name="eval_action" value="lets_talk" class="button button-small" style="background: #3b82f6; color: #fff; border-color: #2563eb;">🗣️ گفتگو</button>
											<button type="submit" name="eval_action" value="reject" class="button button-small" style="color: #dc2626; border-color: #fca5a5;" onclick="return confirm('آیا از رد کامل این کار مطمئن هستید؟');">❌ رد</button>
										</div>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<script>
function fmsAdminRecalculate(logId, difficulty, selfRating, taskType) {
	taskType = taskType || 'value';
	var form = document.getElementById('admin_form_' + logId);
	var preview = document.getElementById('admin_score_preview_' + logId);
	var feedback = document.getElementById('admin_feedback_box_' + logId);
	var timeInput = document.getElementById('admin_eval_time_' + logId);
	if (!form || !preview || !timeInput) return;

	var timeVal = Math.max(1, parseInt(timeInput.value, 10) || 0);
	var checkedRadio = form.querySelector('input[name="rating_tier"]:checked');
	var tier = checkedRadio ? parseInt(checkedRadio.value, 10) : 5;

	if (feedback) {
		feedback.style.display = (tier === 1) ? 'block' : 'none';
	}

	if (tier === 1) {
		preview.innerHTML = (taskType === 'citizenship') ? 'اعتبار: ۰ XP (بازبینی)' : 'امتیاز: ۰ 🪙 (بازبینی)';
		preview.style.color = '#991b1b';
		preview.style.background = '#fee2e2';
		return;
	}

	var tierMultipliers = { 5: 1.0, 4: 0.9, 3: 0.75, 2: 0.5 };
	var qFactor = tierMultipliers[tier] || 1.0;
	var baseScore = timeVal * difficulty * qFactor;

	var honestyBonus = 0;
	if (selfRating > 0) {
		if (selfRating === tier) {
			honestyBonus = baseScore * 0.10;
		} else if (Math.abs(selfRating - tier) === 1) {
			honestyBonus = baseScore * 0.05;
		}
	}

	var finalScore = Math.round((baseScore + honestyBonus) * 10) / 10;

	if (taskType === 'citizenship') {
		preview.innerHTML = 'اعتبار: ' + Math.round(finalScore) + ' XP 🏛️';
		preview.style.color = '#0369a1';
		preview.style.background = '#e0f2fe';
	} else {
		preview.innerHTML = 'امتیاز نهایی: ' + finalScore + ' 🪙';
		preview.style.color = '#15803d';
		preview.style.background = '#dcfce7';
	}
}
</script>