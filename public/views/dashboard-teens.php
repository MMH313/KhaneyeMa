<?php
/**
 * داشبورد کارهای نوجوانان (۱۲ تا ۱۷ سال) - نسخه اصلاح‌شده منطبق بر بخش ششم چک‌لیست
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$user_id       = get_current_user_id();
$tasks_table   = $wpdb->prefix . 'fms_tasks';
$logs_table    = $wpdb->prefix . 'fms_task_logs';
$wallets_table = $wpdb->prefix . 'fms_wallets';
$loans_table   = $wpdb->prefix . 'fms_loans';
$inst_table    = $wpdb->prefix . 'fms_loan_installments';
$current_url   = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";
$current_time  = current_time('mysql');

// واکشی داده‌های نئوبانک نوجوان (سکه طلا، اعتبار شایستگی XP، استمرار و سپرها - اصلاح ۲۲)
$wallet         = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
$balance        = $wallet ? floatval( $wallet->balance ) : 0.0;
$reputation_xp  = $wallet && isset( $wallet->reputation_xp ) ? intval( $wallet->reputation_xp ) : 0;
$current_streak = $wallet ? intval( $wallet->current_streak ) : 0;
$streak_freezes = $wallet && isset( $wallet->streak_freezes ) ? intval( $wallet->streak_freezes ) : 1;
$level          = $wallet ? intval( $wallet->level ) : 1;

// رتبه‌بندی شهروندی نوجوان بر اساس XP اعتبار
$citizen_tier = 'شهروند همراه';
if ( $reputation_xp >= 1000 ) {
	$citizen_tier = 'سفیر ارشد خانه 🌟';
} elseif ( $reputation_xp >= 500 ) {
	$citizen_tier = 'شهروند نمونه و پیشگام 🏅';
} elseif ( $reputation_xp >= 200 ) {
	$citizen_tier = 'شهروند فعال و مسئول 🎖️';
}

// وضعیت بدهی و اقساط در جریان جهت اعمال قانون تنفس مالی (اصلاح ۲۲)
$active_loan_debt = floatval( $wpdb->get_var( $wpdb->prepare( "
	SELECT SUM(i.amount) 
	FROM {$inst_table} i 
	JOIN {$loans_table} l ON i.loan_id = l.id 
	WHERE l.user_id = %d AND i.status = 'pending'
", $user_id ) ) );

// استخراج تاریخ شمسی امروز به صورت قطعی و بدون ویرگول (مورد ۲۰)
if ( ! class_exists( 'FMS_Admin' ) ) {
	require_once FMS_PLUGIN_DIR . 'admin/class-fms-admin.php';
}

$now_ts = current_time( 'timestamp' );
$g_y    = intval( date( 'Y', $now_ts ) );
$g_m    = intval( date( 'm', $now_ts ) );
$g_d    = intval( date( 'd', $now_ts ) );
list( $j_y, $j_m, $j_d ) = FMS_Admin::gregorian_to_jalali( $g_y, $g_m, $g_d );

$days_map = array(
	'Saturday'  => 'شنبه',
	'Sunday'    => 'یکشنبه',
	'Monday'    => 'دوشنبه',
	'Tuesday'   => 'سه‌شنبه',
	'Wednesday' => 'چهارشنبه',
	'Thursday'  => 'پنج‌شنبه',
	'Friday'    => 'جمعه'
);
$months_map = array(
	1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
	5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
	9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
);

$day_name   = isset( $days_map[ date( 'l', $now_ts ) ] ) ? $days_map[ date( 'l', $now_ts ) ] : '';
$month_name = isset( $months_map[ $j_m ] ) ? $months_map[ $j_m ] : '';

$clean_today_date = $day_name . '، ' . $j_d . ' ' . $month_name . ' ' . $j_y;

// تابع کمکی بررسی دسترسی به بازه زمانی با قاعده افق یک‌طرفه و پیش‌رزرو از یک بازه قبل‌تر
if ( ! function_exists( 'fms_is_slot_open' ) ) {
	function fms_is_slot_open( $slot, $deadline = null ) {
		if ( ! empty( $deadline ) ) {
			$today_date = current_time( 'Y-m-d' );
			$task_date  = date( 'Y-m-d', strtotime( $deadline ) );
			if ( $task_date > $today_date ) {
				return false; // فردا همیشه پیش‌نمایش قفل است
			}
			if ( $task_date < $today_date ) {
				return true; // دیروز قفل بازه ساعتی ندارد
			}
		}

		// اولویت با ساعت محلی تنظیم‌شده در وردپرس
		$hour = intval( current_time( 'H' ) );
		switch ( $slot ) {
			case 'morning':
				return ( $hour >= 5 );
			case 'afternoon':
				return ( $hour >= 5 ); // پیش‌رزرو عصر از صبح باز است
			case 'evening':
				return ( $hour >= 12 ); // پیش‌رزرو غروب از عصرگاه (۱۲ به بعد) باز است
			case 'night':
				return ( $hour >= 17 || $hour < 5 ); // پیش‌رزرو شب از غروب (۱۷ به بعد) باز است
			default:
				return true;
		}
	}
}

// ۱. استخراج مستقیم کارهای فعال در حال انجام بدون صفحه‌بندی جهت نمایش فوری
$active_in_progress_logs = $wpdb->get_results( $wpdb->prepare( "
	SELECT l.*, t.title AS task_title, t.type, t.max_time_allowed, t.difficulty_multiplier,
	       COALESCE(t.estimated_time, t.max_time_allowed, 0) AS estimated_time, t.expectations 
	FROM {$logs_table} l 
	JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.user_id = %d AND l.status = 'in_progress'
	ORDER BY l.id DESC
", $user_id ) );

// ۲. تنظیمات صفحه‌بندی ۲۰ تایی تاریخچه کارهای بررسی‌شده گذشته
$per_page     = 20;
$current_page = isset( $_GET['t_paged'] ) ? max( 1, intval( $_GET['t_paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$total_history_logs = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$logs_table} WHERE user_id = %d AND status != 'in_progress'", $user_id ) );
$total_pages        = ceil( $total_history_logs / $per_page );

$my_history_logs = $wpdb->get_results( $wpdb->prepare( "
	SELECT l.*, t.title AS task_title, t.type, t.max_time_allowed, t.difficulty_multiplier,
	       COALESCE(t.estimated_time, t.max_time_allowed, 0) AS estimated_time, t.expectations 
	FROM {$logs_table} l 
	JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.user_id = %d AND l.status != 'in_progress'
	ORDER BY l.id DESC 
	LIMIT %d OFFSET %d
", $user_id, $per_page, $offset ) );

$my_log_task_ids = $wpdb->get_col( $wpdb->prepare( "SELECT task_id FROM {$logs_table} WHERE user_id = %d AND status IN ('in_progress', 'pending')", $user_id ) );

// ۲. استخراج نام اختصاری روز جاری جهت پایش کارهای روتین فعال
$current_day_slug = strtolower( date( 'D', current_time( 'timestamp' ) ) );
$day_slug_map     = array(
	'sat' => 'sat', 'sun' => 'sun', 'mon' => 'mon', 
	'tue' => 'tue', 'wed' => 'wed', 'thu' => 'thu', 'fri' => 'fri'
);
$today_slug = isset( $day_slug_map[ $current_day_slug ] ) ? $day_slug_map[ $current_day_slug ] : 'sat';

// دریافت کلیه کارهای فعال مرتبط با نوجوان یا عمومی/مشارکتی
$all_active_tasks = $wpdb->get_results( $wpdb->prepare( "
	SELECT * FROM {$tasks_table} 
	WHERE status = 'active' 
	  AND ( assigned_to IS NULL OR assigned_to = 0 OR assigned_to = %d OR is_shared = 1 )
	ORDER BY is_bounty DESC, id DESC
", $user_id ) );

// ۳. تفکیک کارهای نسخه ۱.۴ بر اساس ۳ زبانه (دیروز/شکار، امروز در ۴ باکس، پیش‌نمایش فردا)
$today_date    = current_time( 'Y-m-d' );
$tomorrow_date = date( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) );

$yesterday_bounty_tasks = array();
$tomorrow_tasks         = array();
$today_tasks_by_slot    = array(
	'morning'   => array(),
	'afternoon' => array(),
	'evening'   => array(),
	'night'     => array(),
);

foreach ( $all_active_tasks as $task ) {
	if ( in_array( $task->id, $my_log_task_ids ) ) {
		continue;
	}

	$total_claimed = $wpdb->get_var( $wpdb->prepare( "SELECT SUM(share_percent) FROM {$logs_table} WHERE task_id = %d AND status != 'rejected'", $task->id ) );
	if ( $total_claimed >= 100 ) {
		continue; 
	}

	$task->remaining_share = 100 - (int)$total_claimed;

	$is_routine_master = ( 1 === (int)$task->is_recurring && ( empty( $task->parent_task_id ) || 0 === (int)$task->parent_task_id ) );

	// ۱. الگوهای روتین مادر هرگز در میز کار روزانه قرار نمی‌گیرند (فقط نمونه‌های صادرشده)
	if ( $is_routine_master ) {
		continue;
	}

	// استخراج تاریخ شروع و تاریخ سررسید صلب
	$task_start_day    = ! empty( $task->start_date ) ? $task->start_date : ( ! empty( $task->deadline ) ? date( 'Y-m-d', strtotime( $task->deadline ) ) : $today_date );
	$task_deadline_day = ! empty( $task->deadline ) ? date( 'Y-m-d', strtotime( $task->deadline ) ) : '';

	$slot_key = ! empty( $task->scheduled_slot ) && in_array( $task->scheduled_slot, array( 'morning', 'afternoon', 'evening', 'night' ) ) ? $task->scheduled_slot : 'afternoon';

	// ۲. زبانه فردا: کارهایی که تاریخ شروع آن‌ها دقیقاً فردا یا بعد از آن است
	if ( $task_start_day >= $tomorrow_date ) {
		$tomorrow_tasks[] = $task;
		continue;
	}

	// ۳. زبانه شکار دیروز: کارهای ارزش‌آفرین غیر روتین منقضی‌شده در گذشته
	if ( ! empty( $task_deadline_day ) && $task_deadline_day < $today_date ) {
		if ( $task->type !== 'citizenship' && empty( $task->is_recurring ) && empty( $task->parent_task_id ) ) {
			$yesterday_bounty_tasks[] = $task;
		}
		continue;
	}

	// ۴. زبانه امروز: کارهای دارای تاریخ شروع امروز که سررسیدشان منقضی نشده است
	if ( $task_start_day === $today_date ) {
		if ( empty( $task_deadline_day ) || $task_deadline_day >= $today_date || ! empty( $task->is_bounty ) ) {
			$today_tasks_by_slot[ $slot_key ][] = $task;
		}
	}
}

$today_total_count = count( $today_tasks_by_slot['morning'] ) + count( $today_tasks_by_slot['afternoon'] ) + count( $today_tasks_by_slot['evening'] ) + count( $today_tasks_by_slot['night'] );
?>

<div class="fms-teens-tasks-container" style="color: #333;">
	
<?php
	// خواندن تنظیمات سطوح دوگانه برای نوجوان
	$levels_settings = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_levels_settings' ) 
		? FMS_Admin::get_levels_settings() 
		: (array) get_option( 'fms_levels_settings', array() );

	$curr_level_cfg = isset( $levels_settings[ $level ] ) ? $levels_settings[ $level ] : array();
	$next_level_cfg = isset( $levels_settings[ $level + 1 ] ) ? $levels_settings[ $level + 1 ] : null;

	$teen_meta = isset( $curr_level_cfg['teen'] ) ? $curr_level_cfg['teen'] : array(
		'title'       => 'عضو سطح ' . $level,
		'badge_icon'  => '⚡',
		'storyline'   => 'ورود به دنیای استقلال، مسئولیت‌پذیری و عاملیت فردی.',
		'theme_color' => '#6366f1'
	);

	$discount_percent = isset( $curr_level_cfg['discount_percent'] ) ? intval( $curr_level_cfg['discount_percent'] ) : 0;
	$total_earned     = $wallet ? floatval( $wallet->total_earned ) : 0.0;

	// محاسبات ۳ نوار پیشرفت نوجوان
	$target_points = $next_level_cfg ? floatval( $next_level_cfg['min_points'] ) : max( 1, $total_earned );
	$target_streak = $next_level_cfg ? intval( $next_level_cfg['min_streak'] ) : max( 1, $current_streak );
	$target_xp     = $next_level_cfg ? max( 50, intval( $target_points * 0.4 ) ) : max( 1, $reputation_xp );

	$t_pts_pct    = min( 100, round( ( $total_earned / max( 1, $target_points ) ) * 100 ) );
	$t_streak_pct = min( 100, round( ( $current_streak / max( 1, $target_streak ) ) * 100 ) );
	$t_xp_pct     = min( 100, round( ( $reputation_xp / max( 1, $target_xp ) ) * 100 ) );
	?>

<!-- استایل لهجه پویا برای کادر اپلیکیشن بر اساس سطح نوجوان -->
	<style>
		.fms-app-viewport {
			--fms-level-primary: <?php echo esc_attr( $teen_meta['theme_color'] ); ?> !important;
		}
		.fms-tabs-nav .fms-tab-btn.active {
			border-bottom-color: <?php echo esc_attr( $teen_meta['theme_color'] ); ?> !important;
			color: <?php echo esc_attr( $teen_meta['theme_color'] ); ?> !important;
		}
		.fms-brand-icon {
			background: <?php echo esc_attr( $teen_meta['theme_color'] ); ?> !important;
		}
	</style>

<!-- کارت اعتباری مجازی نئوبانک نوجوان با رنگ تیره یکدست و بدون گرادیان جهت تضمین حداکثر خوانایی -->
	<div style="background: #0f172a; color: #ffffff; border-radius: 18px; padding: 22px; margin-bottom: 22px; box-shadow: 0 8px 20px rgba(15,23,42,0.2); border: 2px solid <?php echo esc_attr( $teen_meta['theme_color'] ); ?>; position: relative;">
		
		<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; position: relative; flex-wrap: wrap; gap: 8px;">
<?php 
					$teen_badge_icon = isset( $teen_meta['badge_icon'] ) ? trim( $teen_meta['badge_icon'] ) : '⚡';
					$is_teen_badge_img = ! empty( $teen_badge_icon ) && (
						filter_var( $teen_badge_icon, FILTER_VALIDATE_URL ) ||
						strpos( $teen_badge_icon, 'fms_serve_media' ) !== false ||
						strpos( $teen_badge_icon, 'http' ) === 0 ||
						preg_match( '/\.(jpg|jpeg|png|webp|gif|svg)$/i', parse_url( $teen_badge_icon, PHP_URL_PATH ) )
					);
					?>
					<div style="display: flex; align-items: center; gap: 10px;">
						<div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; font-size: 26px; overflow: hidden; flex-shrink: 0;">
							<?php if ( $is_teen_badge_img ) : ?>
								<img src="<?php echo esc_url( $teen_badge_icon ); ?>" referrerpolicy="no-referrer" alt="<?php echo esc_attr( $teen_meta['title'] ); ?>" style="width: 100%; height: 100%; object-fit: cover;">
							<?php else : ?>
								<?php echo esc_html( $teen_badge_icon ); ?>
							<?php endif; ?>
						</div>
						<div>
					<div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8;">کارت اعتباری خانه ما • استقلال نوجوان</div>
					<h3 style="margin: 2px 0 0 0; font-size: 17px; color: #f8fafc; font-weight: bold;"><?php echo esc_html( wp_get_current_user()->display_name ); ?></h3>
				</div>
			</div>
			<div style="text-align: left;">
				<span style="background: <?php echo esc_attr( $teen_meta['theme_color'] ); ?>33; border: 1px solid <?php echo esc_attr( $teen_meta['theme_color'] ); ?>; color: #f8fafc; font-size: 11px; padding: 4px 10px; border-radius: 20px; font-weight: bold;">
					<?php echo esc_html( $teen_meta['title'] ); ?> (سطح <?php echo intval( $level ); ?>)
				</span>
			</div>
		</div>

		<?php if ( ! empty( $teen_meta['storyline'] ) ) : ?>
			<div style="background: rgba(255,255,255,0.06); border-radius: 8px; padding: 8px 12px; font-size: 11px; color: #cbd5e1; margin-bottom: 14px; line-height: 1.5; border-right: 3px solid <?php echo esc_attr( $teen_meta['theme_color'] ); ?>;">
				💬 «<?php echo esc_html( $teen_meta['storyline'] ); ?>»
				<?php if ( $discount_percent > 0 ) : ?>
					<span style="color: #4ade80; margin-right: 6px;">(🎁 <?php echo intval( $discount_percent ); ?>٪ تخفیف فروشگاه)</span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; position: relative;">
			<div style="background: rgba(255,255,255,0.06); padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.08);">
				<div style="font-size: 11px; color: #cbd5e1;">🪙 موجودی نقد آزاد</div>
				<div style="font-size: 18px; font-weight: bold; color: #4ade80; margin-top: 2px;">
					<?php echo number_format( $balance ); ?> <span style="font-size: 11px; font-weight: normal; color: #94a3b8;">سکه</span>
				</div>
			</div>

			<div style="background: rgba(255,255,255,0.06); padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.08);">
				<div style="font-size: 11px; color: #cbd5e1;">⭐ اعتبار شایستگی (XP)</div>
				<div style="font-size: 18px; font-weight: bold; color: #38bdf8; margin-top: 2px;">
					<?php echo number_format( $reputation_xp ); ?> <span style="font-size: 11px; font-weight: normal; color: #94a3b8;">XP</span>
				</div>
			</div>

			<div style="background: rgba(255,255,255,0.06); padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.08);">
				<div style="font-size: 11px; color: #cbd5e1;">🔥 زنجیره استمرار</div>
				<div style="font-size: 18px; font-weight: bold; color: #fbbf24; margin-top: 2px;">
					<?php echo intval( $current_streak ); ?> روز <span style="font-size: 11px; font-weight: normal; color: #94a3b8;">(🛡️ <?php echo intval( $streak_freezes ); ?> سپر)</span>
				</div>
			</div>
		</div>

		<!-- نوارهای پرشونده سه‌گانه مینی‌مال نئوبانک -->
		<div style="margin-top: 14px; padding-top: 12px; border-top: 1px dashed rgba(255,255,255,0.15);">
			<div style="display: flex; justify-content: space-between; font-size: 11px; color: #94a3b8; margin-bottom: 6px;">
				<span>پیشرفت تا ارتقای رتبه اعتباری بعدی:</span>
				<span><?php echo $next_level_cfg ? 'سطح ' . ( $level + 1 ) : 'بالاترین رتبه'; ?></span>
			</div>
			
			<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;">
				<div>
					<div style="display: flex; justify-content: space-between; font-size: 10px; color: #cbd5e1; margin-bottom: 2px;">
						<span>امتیاز کل</span>
						<span><?php echo $t_pts_pct; ?>%</span>
					</div>
					<div style="background: rgba(255,255,255,0.15); height: 5px; border-radius: 6px; overflow: hidden;">
						<div style="background: #4ade80; width: <?php echo $t_pts_pct; ?>%; height: 100%;"></div>
					</div>
				</div>
				<div>
					<div style="display: flex; justify-content: space-between; font-size: 10px; color: #cbd5e1; margin-bottom: 2px;">
						<span>شایستگی XP</span>
						<span><?php echo $t_xp_pct; ?>%</span>
					</div>
					<div style="background: rgba(255,255,255,0.15); height: 5px; border-radius: 6px; overflow: hidden;">
						<div style="background: #38bdf8; width: <?php echo $t_xp_pct; ?>%; height: 100%;"></div>
					</div>
				</div>
				<div>
					<div style="display: flex; justify-content: space-between; font-size: 10px; color: #cbd5e1; margin-bottom: 2px;">
						<span>استمرار</span>
						<span><?php echo $t_streak_pct; ?>%</span>
					</div>
					<div style="background: rgba(255,255,255,0.15); height: 5px; border-radius: 6px; overflow: hidden;">
						<div style="background: #fbbf24; width: <?php echo $t_streak_pct; ?>%; height: 100%;"></div>
					</div>
				</div>
			</div>
		</div>

		<!-- شاخص تنفس مالی در صورت وجود بدهی معوق -->
		<?php if ( $active_loan_debt > 0 ) : ?>
			<div style="margin-top: 12px; padding-top: 10px; border-top: 1px dashed rgba(255,255,255,0.15); display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: #cbd5e1;">
				<span>⚠️ کل تعهد اقساط باز: <strong style="color: #f87171;"><?php echo number_format( $active_loan_debt ); ?> امتیاز</strong></span>
				<span style="background: rgba(16,185,129,0.2); color: #6ee7b7; padding: 2px 8px; border-radius: 6px;">
					قانون تنفس مالی فعال: حداقل ۵۰٪ درآمدهای جدید به جیب خودت می‌ره! 🛡️
				</span>
			</div>
		<?php endif; ?>
	</div>

<!-- نوار تاریخ روزانه با کنتراست بالا و حاشیه رنگ تم -->
	<div style="background: #ffffff; border: 2px solid var(--fms-level-primary, #3b82f6); padding: 12px 16px; border-radius: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
		<span style="font-size: 13px; font-weight: bold; color: #334155;">📅 تاریخ جاری سامانه:</span>
		<span style="font-size: 14px; font-weight: bold; color: #0f172a;"><?php echo esc_html( $clean_today_date ); ?></span>
	</div>

	<!-- پیام‌های سیستم با دکمه بستن دستی و حذف خودکار (مورد ۲۱) -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'reserved' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; display:flex; justify-content:space-between; align-items:center;">
				<span>کار با موفقیت به نام شما رزرو شد. حالا می‌توانید فرم انجام آن را پر کنید.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#065f46; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'claimed' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; display:flex; justify-content:space-between; align-items:center;">
				<span>گزارش کار ثبت شد و برای تایید به والدین ارسال گردید. خسته نباشید!</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#065f46; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'voluntary_submitted' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #eff6ff; color: #1e3a8a; border-right: 4px solid #3b82f6; padding: 12px 16px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; font-weight:bold; display:flex; justify-content:space-between; align-items:center;">
				<span>🌟 کار داوطلبانه شما با موفقیت برای ارزیابی والدین ارسال شد.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#1e3a8a; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php endif; ?>
	<?php endif; ?>
	
<?php if ( isset( $_GET['msg'] ) && $_GET['msg'] === 'taken_by_other' ) : ?>
		<div style="background: #fef2f2; color: #dc2626; border-right: 4px solid #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; display:flex; justify-content:space-between; align-items:center;">
			<span>متاسفانه شخص دیگری زودتر این کار را رزرو کرده است!</span>
			<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#dc2626; cursor:pointer; font-size:18px;">×</button>
		</div>
	<?php endif; ?>

	<!-- بنر ماموریت فعال نوجوان در صدر صفحه (مهار اسکرول v1.4.0) -->
	<?php if ( ! empty( $active_in_progress_logs ) ) : 
		$top_teen_log = $active_in_progress_logs[0];
		$top_teen_est = ! empty( $top_teen_log->estimated_time ) ? intval( $top_teen_log->estimated_time ) : ( $top_teen_log->max_time_allowed > 0 ? intval( $top_teen_log->max_time_allowed ) : 30 );
	?>
		<div class="fms-active-mission-banner" style="background: linear-gradient(135deg, #1e293b, #0f172a); border-radius: 14px; padding: 16px 18px; margin-bottom: 22px; color: #ffffff; box-shadow: 0 8px 20px rgba(15,23,42,0.25); border: 2px solid #3b82f6;">
			<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
				<div style="display: flex; align-items: center; gap: 10px;">
					<span style="font-size: 24px;">⚡</span>
					<div>
						<span style="background: rgba(59,130,246,0.25); color: #93c5fd; padding: 2px 8px; border-radius: 8px; font-size: 11px; font-weight: bold;">تعهد جاری در دست اقدام</span>
						<h4 style="margin: 4px 0 0 0; font-size: 15px; color: #f8fafc; font-weight: bold;"><?php echo esc_html( $top_teen_log->task_title ); ?></h4>
					</div>
				</div>
				<div style="font-size: 11.5px; background: rgba(255,255,255,0.08); padding: 5px 12px; border-radius: 8px; color: #cbd5e1;">
					⏱️ زمان برآورد والد: <strong style="color: #38bdf8;"><?php echo esc_html( $top_teen_est ); ?> دقیقه</strong>
				</div>
			</div>
			<div style="display: flex; justify-content: flex-end;">
				<button type="button" onclick="fmsOpenTeenClaimModal(<?php echo $top_teen_log->id; ?>)" style="background: #2563eb; color: #ffffff; border: none; padding: 8px 18px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; transition: background 0.2s; box-shadow: 0 3px 8px rgba(37,99,235,0.3);">
					ثبت اتمام و فرم گزارش 📝
				</button>
			</div>
		</div>
	<?php endif; ?>

	<!-- کلید مینی‌مال محرک ثبت کار داوطلبانه نوجوان (v1.4.0) -->
	<div style="margin-bottom: 22px;">
		<button type="button" onclick="fmsOpenTeenVoluntaryModal()" style="width: 100%; background: #ffffff; border: 1.5px dashed #3b82f6; border-radius: 12px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; box-shadow: 0 2px 6px rgba(59,130,246,0.05); transition: all 0.2s ease;">
			<div style="display: flex; align-items: center; gap: 10px;">
				<span style="font-size: 22px;">⚡</span>
				<div style="text-align: right;">
					<strong style="color: #1d4ed8; font-size: 14px; display: block;">ثبت کار داوطلبانه و خارج از برنامه</strong>
					<span style="color: #64748b; font-size: 11px;">پیشگامی در مسئولیت‌پذیری (+۲۵٪ بونوس اعتباری)</span>
				</div>
			</div>
			<span style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 11.5px; font-weight: bold; padding: 5px 12px; border-radius: 8px;">
				➕ ثبت فعالیت
			</span>
		</button>
	</div>

	<!-- مخزن پنهان قالب فرم کار داوطلبانه نوجوان جهت تزریق به Bottom-Sheet -->
	<div id="fms_teen_voluntary_template" style="display: none;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display: flex; flex-direction: column; gap: 14px;">
			<input type="hidden" name="action" value="fms_voluntary_task">
			<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
			<?php wp_nonce_field( 'fms_voluntary_action', 'fms_voluntary_nonce' ); ?>

			<div>
				<label style="font-size: 12px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 6px;">عنوان فعالیت داوطلبانه:</label>
				<input type="text" name="voluntary_title" required placeholder="چه فعالیت مفیدی انجام دادی؟ (مثال: تنظیم شبکه، شستن خودرو، تعمیر قفسه)" style="padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: bold; box-sizing: border-box; width: 100%;">
			</div>

			<!-- ساعت شروع و مدت زمان واقعی کار داوطلبانه -->
			<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
				<div style="background: #ffffff; padding: 10px 12px; border-radius: 10px; border: 1.5px solid #cbd5e1;">
					<label style="font-size: 11.5px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 4px;">🕒 ساعت شروع فعالیت:</label>
					<input type="time" name="start_time" value="<?php echo current_time( 'H:i' ); ?>" required style="width: 100%; padding: 6px; border: 1px solid #94a3b8; border-radius: 6px; text-align: center; font-weight: bold; font-size: 13px; direction: ltr; box-sizing: border-box;">
				</div>
				<div style="background: #ffffff; padding: 10px 12px; border-radius: 10px; border: 1.5px solid #cbd5e1;">
					<label style="font-size: 11.5px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 4px;">⏱️ مدت زمان (دقیقه):</label>
					<input type="number" name="claimed_time" required min="5" step="5" value="20" style="width: 100%; padding: 6px; border: 1px solid #94a3b8; border-radius: 6px; text-align: center; font-weight: bold; font-size: 13px; box-sizing: border-box;">
				</div>
			</div>

			<!-- خودارزیابی ۴ سطحی استاندارد با ایموجی معتبر -->
			<div>
				<label style="font-size: 12px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 6px;">ارزیابی کیفیت عملکرد (خودارزیابی صداقت):</label>
				<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px;">
					<label class="fms-teen-rating-card selected" onclick="fmsSelectTeenRating(this, 5)" style="border: 2px solid #2563eb; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #eff6ff; display: block;">
						<input type="radio" name="self_rating" value="5" checked style="display: none;">
						<div style="font-size: 18px;">🌟</div>
						<div style="font-size: 11px; font-weight: bold; color: #0f172a;">عالی</div>
					</label>
					<label class="fms-teen-rating-card" onclick="fmsSelectTeenRating(this, 4)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="self_rating" value="4" style="display: none;">
						<div style="font-size: 18px;">👏</div>
						<div style="font-size: 11px; font-weight: bold; color: #0f172a;">خیلی خوب</div>
					</label>
					<label class="fms-teen-rating-card" onclick="fmsSelectTeenRating(this, 3)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="self_rating" value="3" style="display: none;">
						<div style="font-size: 18px;">👍</div>
						<div style="font-size: 11px; font-weight: bold; color: #0f172a;">خوب</div>
					</label>
					<label class="fms-teen-rating-card" onclick="fmsSelectTeenRating(this, 2)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="self_rating" value="2" style="display: none;">
						<div style="font-size: 18px;">🙂</div>
						<div style="font-size: 11px; font-weight: bold; color: #0f172a;">متوسط</div>
					</label>
				</div>
			</div>

			<!-- فیلد متنی توضیحات تکمیلی -->
			<div>
				<label style="font-size: 12px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 6px;">توضیحات تکمیلی یا پیام برای والدین (اختیاری):</label>
				<textarea name="child_note" rows="2" placeholder="اگر جزئیاتی درباره کیفیت کار یا وسایل مصرفی هست بنویسید..." style="padding: 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 12px; box-sizing: border-box; width: 100%; font-family: inherit;"></textarea>
			</div>

			<button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 12px; border-radius: 8px; font-weight: bold; font-size: 13.5px; cursor: pointer; box-shadow: 0 3px 8px rgba(37,99,235,0.25);">
				ثبت فعالیت داوطلبانه (+۲۵٪ بونوس پیشگامی) 🚀
			</button>
		</form>
	</div>

<?php 
	// تابع رندر کارت عمودی فشرده ۳ ستونه نوجوان (v1.4.1)
	function fms_render_teen_compact_card( $task, $current_url, $is_preview = false ) {
		$is_bounty      = ! empty( $task->is_bounty );
		$task_slot      = ! empty( $task->scheduled_slot ) ? $task->scheduled_slot : 'afternoon';
		$is_citizenship = ( $task->type === 'citizenship' );
		
		// وظایف شهروندی همیشه بدون قفل بازه و آماده جانمایی هستند
		$is_open        = $is_preview ? false : ( $is_citizenship ? true : fms_is_slot_open( $task_slot, $task->deadline ) );
		$estimated_time = ! empty( $task->estimated_time ) ? intval( $task->estimated_time ) : intval( $task->max_time_allowed );

		$type_label = $is_citizenship ? 'وظیفه پایه' : ( $is_bounty ? 'شکار ۱.۵x' : 'ارزش‌آفرین' );
		$type_bg    = $is_citizenship ? '#eff6ff' : ( $is_bounty ? '#fef2f2' : '#f0fdf4' );
		$type_color = $is_citizenship ? '#1d4ed8' : ( $is_bounty ? '#dc2626' : '#15803d' );
		?>
		<div class="fms-teen-compact-card" style="background: #ffffff; border: 1.5px solid <?php echo $is_bounty ? '#f87171' : ( $is_citizenship ? '#93c5fd' : '#e2e8f0' ); ?>; border-radius: 12px; padding: 12px; display: flex; flex-direction: column; justify-content: space-between; min-height: 140px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); transition: all 0.2s ease; position: relative;">
			<div>
				<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
					<span style="background: <?php echo $type_bg; ?>; color: <?php echo $type_color; ?>; font-size: 10px; font-weight: bold; padding: 2px 6px; border-radius: 4px;">
						<?php echo esc_html( $type_label ); ?>
					</span>
					<?php if ( $estimated_time > 0 ) : ?>
						<span style="font-size: 10.5px; color: #64748b; font-weight: bold;">⏱️ <?php echo esc_html( $estimated_time ); ?>د</span>
					<?php endif; ?>
				</div>

				<h5 style="margin: 0 0 6px 0; font-size: 13px; color: #0f172a; font-weight: bold; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="<?php echo esc_attr( $task->title ); ?>">
					<?php echo esc_html( $task->title ); ?>
				</h5>
			</div>

			<div style="margin-top: 10px;">
				<?php if ( $is_preview ) : ?>
					<button type="button" disabled style="width: 100%; background: #f1f5f9; color: #94a3b8; border: 1px dashed #cbd5e1; padding: 6px; border-radius: 6px; font-size: 11px; font-weight: bold; cursor: not-allowed;">
						⏳ هنوز وقتش نرسیده
					</button>
				<?php elseif ( ! $is_open ) : ?>
					<button type="button" disabled style="width: 100%; background: #f8fafc; color: #94a3b8; border: 1px dashed #cbd5e1; padding: 6px; border-radius: 6px; font-size: 11px; font-weight: bold; cursor: not-allowed;" title="در بازه زمانی معین فعال می‌شود">
						⏳ قفل بازه
					</button>
				<?php else : ?>
					<?php 
					$expect_txt  = ! empty( $task->expectations ) ? $task->expectations : '';
					$is_shared   = ! empty( $task->is_shared ) ? 1 : 0;
					$rem_share   = isset( $task->remaining_share ) ? intval( $task->remaining_share ) : 100;
					?>
					<?php if ( $is_citizenship ) : ?>
						<!-- وظیفه پایه: زمان‌بندی ساعت اجرا در برنامه روزانه -->
						<button type="button" onclick="fmsOpenTeenScheduleBookModal(<?php echo $task->id; ?>, '<?php echo esc_js( $task->title ); ?>', <?php echo $estimated_time; ?>, 'citizenship', '<?php echo esc_js( $expect_txt ); ?>', <?php echo $is_shared; ?>, <?php echo $rem_share; ?>)" style="width: 100%; background: #0284c7; color: white; border: none; padding: 7px; border-radius: 6px; font-size: 11.5px; font-weight: bold; cursor: pointer; transition: background 0.2s; box-shadow: 0 2px 4px rgba(2,132,199,0.25);">
							⏰ زمان‌بندی کار
						</button>
					<?php else : ?>
						<!-- کار ارزش‌آفرین یا شکاری: پذیرفتن کار و تنظیم ساعت -->
						<button type="button" onclick="fmsOpenTeenScheduleBookModal(<?php echo $task->id; ?>, '<?php echo esc_js( $task->title ); ?>', <?php echo $estimated_time; ?>, 'value', '<?php echo esc_js( $expect_txt ); ?>', <?php echo $is_shared; ?>, <?php echo $rem_share; ?>)" style="width: 100%; background: #2563eb; color: white; border: none; padding: 7px; border-radius: 6px; font-size: 11.5px; font-weight: bold; cursor: pointer; transition: background 0.2s; box-shadow: 0 2px 4px rgba(37,99,235,0.25);">
							قبول کار 👈
						</button>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
	?>

	<!-- ناوبری سه‌زبانه در صدر تابلوی نوجوانان (v1.4.0) -->
	<div class="fms-teen-board-tabs" style="display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
		<button type="button" class="fms-teen-tab-btn" onclick="fmsSwitchTeenBoardTab('teen_tab_yesterday', this)" style="flex: 1; padding: 10px 6px; border: none; border-radius: 10px; background: #f8fafc; color: #64748b; font-size: 12.5px; font-weight: bold; cursor: pointer; transition: all 0.2s ease;">
			⌛ شکار دیروز (<?php echo count( $yesterday_bounty_tasks ); ?>)
		</button>
		<button type="button" class="fms-teen-tab-btn active" onclick="fmsSwitchTeenBoardTab('teen_tab_today', this)" style="flex: 1.2; padding: 10px 6px; border: none; border-radius: 10px; background: #2563eb; color: #ffffff; font-size: 13px; font-weight: bold; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 4px 10px rgba(37,99,235,0.25);">
			🎯 میز کار امروز (<?php echo intval( $today_total_count ); ?>)
		</button>
		<button type="button" class="fms-teen-tab-btn" onclick="fmsSwitchTeenBoardTab('teen_tab_tomorrow', this)" style="flex: 1; padding: 10px 6px; border: none; border-radius: 10px; background: #f8fafc; color: #64748b; font-size: 12.5px; font-weight: bold; cursor: pointer; transition: all 0.2s ease;">
			🔮 تقویم فردا (<?php echo count( $tomorrow_tasks ); ?>)
		</button>
	</div>

	<!-- محتوای زبانه ۱: کارهای مانده دیروز نوجوان (صرفاً کارهای ارزش‌آفرین شکارشده با ضریب ۱.۵x) -->
	<div id="teen_tab_yesterday" class="fms-teen-tab-content" style="display: none; margin-bottom: 25px;">
		<?php if ( empty( $yesterday_bounty_tasks ) ) : ?>
			<div style="text-align: center; padding: 30px; background: #fff; border-radius: 12px; border: 1px dashed #cbd5e1; color: #64748b; font-size: 13px;">
				✨ کار شکارشده یا مانده‌ای از دیروز وجود ندارد. تابلوی شکار خالی است.
			</div>
		<?php else : ?>
			<div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 12px; margin-bottom: 14px; font-size: 12px; color: #991b1b; display: flex; justify-content: space-between; align-items: center;">
				<span>⚡ فرصت‌های شکار طلایی دیروز با ضریب ۱.۵x امتیاز در دسترس هستند.</span>
				<span style="font-weight: bold;">+۵۰٪ بونوس</span>
			</div>
			<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
				<?php foreach ( $yesterday_bounty_tasks as $y_task ) fms_render_teen_compact_card( $y_task, $current_url, false ); ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- محتوای زبانه ۲: کارهای امروز در ۴ باکس زمانی روزانه (صبح، عصر، غروب، شب) -->
	<div id="teen_tab_today" class="fms-teen-tab-content" style="display: block; margin-bottom: 25px;">
		<?php if ( 0 === $today_total_count ) : ?>
			<div style="text-align: center; padding: 30px 20px; background: #fff; border-radius: 12px; color: #475569; border: 1px dashed #cbd5e1; margin-bottom: 25px;">
				<div style="font-size: 32px; margin-bottom: 8px;">🌟</div>
				<strong style="font-size: 15px; color: #1e293b; display: block; margin-bottom: 6px;">وظیفه جدیدی روی تخته نیست!</strong>
				<p style="font-size: 13px; color: #64748b; margin: 0 0 15px 0;">می‌توانی یک فعالیت مفید خارج از برنامه تعریف کنی و با ثبت آن امتیاز بگیری.</p>
<button type="button" onclick="fmsOpenTeenVoluntaryModal()" style="background: #2563eb; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-size: 13px; font-weight: bold; cursor: pointer;">
					🌟 ثبت کار داوطلبانه
				</button>
			</div>
		<?php else : 
			$teen_slot_headers = array(
				'morning'   => array( 'title' => 'صبحگاه (۰۶:۰۰ تا ۱۲:۰۰)', 'icon' => '🌅', 'bg' => '#f0f9ff', 'color' => '#0369a1', 'border' => '#bae6fd' ),
				'afternoon' => array( 'title' => 'عصرگاه (۱۲:۰۰ تا ۱۷:۰۰)', 'icon' => '☀️', 'bg' => '#fefce8', 'color' => '#a16207', 'border' => '#fef08a' ),
				'evening'   => array( 'title' => 'غروب (۱۷:۰۰ تا ۲۱:۰۰)',   'icon' => '🌆', 'bg' => '#fff7ed', 'color' => '#c2410c', 'border' => '#fed7aa' ),
				'night'     => array( 'title' => 'شبانگاه (۲۱:۰۰ تا ۲۴:۰۰)', 'icon' => '🌙', 'bg' => '#f8fafc', 'color' => '#334155', 'border' => '#e2e8f0' ),
			);
			foreach ( $teen_slot_headers as $slot_key => $slot_meta ) :
				$slot_tasks_teen = $today_tasks_by_slot[ $slot_key ];
				if ( empty( $slot_tasks_teen ) ) continue;
			?>
				<div class="fms-teen-slot-section" style="background: #ffffff; border: 1.5px solid <?php echo $slot_meta['border']; ?>; border-radius: 14px; padding: 14px; margin-bottom: 16px; box-shadow: 0 2px 6px rgba(0,0,0,0.02);">
					<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px dashed <?php echo $slot_meta['border']; ?>; padding-bottom: 8px;">
						<div style="display: flex; align-items: center; gap: 8px;">
							<span style="font-size: 17px;"><?php echo $slot_meta['icon']; ?></span>
							<strong style="font-size: 13.5px; color: <?php echo $slot_meta['color']; ?>;"><?php echo esc_html( $slot_meta['title'] ); ?></strong>
						</div>
						<span style="background: <?php echo $slot_meta['bg']; ?>; color: <?php echo $slot_meta['color']; ?>; font-size: 11px; font-weight: bold; padding: 2px 8px; border-radius: 6px;">
							<?php echo count( $slot_tasks_teen ); ?> تسک
						</span>
					</div>

					<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
						<?php foreach ( $slot_tasks_teen as $st_task ) fms_render_teen_compact_card( $st_task, $current_url, false ); ?>
					</div>
				</div>
			<?php endforeach; endif; ?>
	</div>

	<!-- محتوای زبانه ۳: پیش‌نمایش تقویم فردا (فقط‌خواندنی) -->
	<div id="teen_tab_tomorrow" class="fms-teen-tab-content" style="display: none; margin-bottom: 25px;">
		<?php if ( empty( $tomorrow_tasks ) ) : ?>
			<div style="text-align: center; padding: 30px; background: #fff; border-radius: 12px; border: 1px dashed #cbd5e1; color: #64748b; font-size: 13px;">
				📅 هنوز برنامه‌ای برای فردا در سیستم ثبت نشده است.
			</div>
		<?php else : ?>
			<div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px; margin-bottom: 14px; font-size: 12px; color: #475569;">
				🔒 این برنامه‌ها پیش‌نمایش فردا هستند؛ تعهد و انتخاب آن‌ها فردا فعال خواهد شد.
			</div>
			<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
				<?php foreach ( $tomorrow_tasks as $t_task ) fms_render_teen_compact_card( $t_task, $current_url, true ); ?>
			</div>
		<?php endif; ?>
	</div>

<!-- بلوک 4: تاریخچه و کارهای من (موارد ۲۲ و ۲۴) -->
	<h3 style="font-size: 16px; color: #0f172a; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 15px; margin-top: 35px;">📂 کارهای در دست اقدام و تاریخچه من</h3>

<!-- الف) بخش ویژه کارهای در حال انجام 🏃 با کلیدهای مینی‌مال (v1.4.0) -->
	<?php if ( ! empty( $active_in_progress_logs ) ) : ?>
		<div id="fms_teen_backpack_active_area" style="margin-bottom: 25px;">
			<h4 style="font-size: 14px; color: #2563eb; margin: 0 0 10px 0;">🏃 کارهای در دست اقدام فعلی شما:</h4>
			<div style="display: flex; flex-direction: column; gap: 12px;">
				<?php foreach ( $active_in_progress_logs as $act_log ) : 
					$log_est = ! empty( $act_log->estimated_time ) ? intval( $act_log->estimated_time ) : ( $act_log->max_time_allowed > 0 ? intval( $act_log->max_time_allowed ) : 30 );
				?>
					<div style="background: #ffffff; border: 1.5px solid #3b82f6; border-radius: 12px; padding: 14px 16px; box-shadow: 0 3px 8px rgba(37,99,235,0.06); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
						<div>
							<div style="display: flex; align-items: center; gap: 8px;">
								<h4 style="margin: 0; font-size: 15px; color: #0f172a; font-weight: bold;"><?php echo esc_html( $act_log->task_title ); ?></h4>
								<span style="background: #eff6ff; color: #2563eb; font-size: 10.5px; padding: 2px 8px; border-radius: 6px; font-weight: bold;">در حال اقدام</span>
							</div>
							<div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">
								⏱️ زمان برآورد والد: <strong><?php echo esc_html( $log_est ); ?> دقیقه</strong>
							</div>
						</div>

						<div style="display: flex; align-items: center; gap: 8px;">
							<!-- کلید مینی‌مال باز کردن پاپ‌آپ گزارش کار نوجوان -->
							<button type="button" onclick="fmsOpenTeenClaimModal(<?php echo $act_log->id; ?>)" style="background: #2563eb; color: #ffffff; border: none; padding: 8px 16px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; box-shadow: 0 2px 5px rgba(37,99,235,0.25);">
								✍️ ثبت گزارش و پایان کار
							</button>

							<!-- فرم مینی‌مال انصراف از کار -->
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin: 0;" onsubmit="return confirm('آیا می‌خواهی از انجام این کار انصراف دهی تا به تخته بازگردد؟');">
								<input type="hidden" name="action" value="fms_cancel_reservation">
								<input type="hidden" name="log_id" value="<?php echo esc_attr( $act_log->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
								<?php wp_nonce_field( 'fms_cancel_res_action', 'fms_cancel_res_nonce' ); ?>
								<button type="submit" style="background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; padding: 7px 10px; border-radius: 8px; font-size: 11px; font-weight: bold; cursor: pointer;" title="انصراف از انجام کار">
									✕ انصراف
								</button>
							</form>
						</div>

						<!-- مخزن پنهان قالب فرم گزارش کار نوجوان جهت تزریق به Bottom-Sheet -->
						<div id="fms_teen_claim_template_<?php echo $act_log->id; ?>" style="display: none;" data-task-title="<?php echo esc_attr( $act_log->task_title ); ?>">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display: flex; flex-direction: column; gap: 14px;" onsubmit="return fmsValidateTeenClaim(this, <?php echo $log_est; ?>);">
								<input type="hidden" name="action" value="fms_claim_task">
								<input type="hidden" name="log_id" value="<?php echo esc_attr( $act_log->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
								<?php wp_nonce_field( 'fms_claim_action', 'fms_claim_nonce' ); ?>

								<!-- باکس شاخص عنوان کار و جزئیات در صدر فرم -->
								<div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
									<div>
										<span style="font-size: 11px; color: #2563eb; font-weight: bold; display: block; margin-bottom: 2px;">تعهد در دست اقدام:</span>
										<h4 style="margin: 0; font-size: 15px; color: #0f172a; font-weight: bold;"><?php echo esc_html( $act_log->task_title ); ?></h4>
									</div>
									<span style="background: #ffffff; border: 1px solid #cbd5e1; color: #334155; font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 6px;">
										⏱️ برآورد والد: <?php echo esc_html( $log_est ); ?> دقیقه
									</span>
								</div>

								<?php if ( ! empty( $act_log->expectations ) ) : ?>
									<div style="background: #f0fdf4; border: 1px dashed #86efac; padding: 10px 12px; border-radius: 8px; font-size: 11.5px; color: #166534; line-height: 1.5;">
										🎯 <strong>انتظارات کیفی والد:</strong> <?php echo esc_html( $act_log->expectations ); ?>
									</div>
								<?php endif; ?>
<?php if ( ! empty( $act_log->share_percent ) && $act_log->share_percent < 100 ) : ?>
									<div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 8px 12px; border-radius: 8px; font-size: 11.5px; color: #1e40af; display: flex; justify-content: space-between; align-items: center;">
										<span>🤝 کار اشتراکی (سهم تعهدشده شما):</span>
										<input type="number" name="share_percent" value="<?php echo esc_attr( $act_log->share_percent ); ?>" min="5" max="100" style="width: 60px; padding: 4px; border: 1px solid #3b82f6; border-radius: 4px; text-align: center; font-weight: bold;">
									</div>
								<?php else : ?>
									<input type="hidden" name="share_percent" value="100">
								<?php endif; ?>

								<!-- ساعت شروع اجرا و مدت زمان واقعی -->
								<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
									<div style="background: #ffffff; padding: 8px 12px; border-radius: 8px; border: 1.5px solid #cbd5e1;">
										<label style="font-size: 11.5px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 4px;">🕒 ساعت شروع اجرا:</label>
										<?php 
										$default_start_time = ! empty( $act_log->planned_time ) ? substr( $act_log->planned_time, 0, 5 ) : current_time( 'H:i' );
										?>
										<input type="time" name="start_time" value="<?php echo esc_attr( $default_start_time ); ?>" required style="width: 100%; padding: 6px; border: 1px solid #94a3b8; border-radius: 6px; text-align: center; font-weight: bold; font-size: 13px; direction: ltr; box-sizing: border-box;">
									</div>
									<div style="background: #ffffff; padding: 8px 12px; border-radius: 8px; border: 1.5px solid #cbd5e1;">
										<label style="font-size: 11.5px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 4px;">⏱️ مدت زمان واقعی:</label>
										<div style="display: flex; align-items: center; gap: 4px;">
											<input type="number" name="claimed_time" required min="1" max="480" value="<?php echo esc_attr( $log_est ); ?>" oninput="fmsCheckTeenTimeDeviationModal(this, <?php echo $act_log->id; ?>, <?php echo $log_est; ?>)" style="width: 100%; padding: 6px; border: 1px solid #94a3b8; border-radius: 6px; text-align: center; font-weight: bold; font-size: 13px; box-sizing: border-box;">
											<span style="font-size: 11px; color: #64748b;">دقیقه</span>
										</div>
									</div>
								</div>

								<!-- خودارزیابی ۴ سطحی استاندارد با ایموجی معتبر -->
								<div>
									<label style="font-size: 12px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 6px;">خودارزیابی کیفیت عملکرد:</label>
									<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px;">
										<label class="fms-teen-rating-card selected" onclick="fmsSelectTeenRating(this, 5)" style="border: 2px solid #2563eb; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #eff6ff; display: block;">
											<input type="radio" name="self_rating" value="5" checked style="display: none;">
											<div style="font-size: 18px;">🌟</div>
											<div style="font-size: 11px; font-weight: bold; color: #0f172a;">عالی</div>
										</label>
										<label class="fms-teen-rating-card" onclick="fmsSelectTeenRating(this, 4)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
											<input type="radio" name="self_rating" value="4" style="display: none;">
											<div style="font-size: 18px;">👏</div>
											<div style="font-size: 11px; font-weight: bold; color: #0f172a;">خیلی خوب</div>
										</label>
										<label class="fms-teen-rating-card" onclick="fmsSelectTeenRating(this, 3)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
											<input type="radio" name="self_rating" value="3" style="display: none;">
											<div style="font-size: 18px;">👍</div>
											<div style="font-size: 11px; font-weight: bold; color: #0f172a;">خوب</div>
										</label>
										<label class="fms-teen-rating-card" onclick="fmsSelectTeenRating(this, 2)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
											<input type="radio" name="self_rating" value="2" style="display: none;">
											<div style="font-size: 18px;">🙂</div>
											<div style="font-size: 11px; font-weight: bold; color: #0f172a;">متوسط</div>
										</label>
									</div>
								</div>

								<!-- فیلد توجیه انحراف زمان -->
								<div id="teen_modal_dev_box_<?php echo $act_log->id; ?>" style="display: none; background: #fff1f2; border: 1px solid #fecdd3; padding: 10px; border-radius: 8px;">
									<label style="display: block; font-size: 11.5px; font-weight: bold; color: #9f1239; margin-bottom: 4px;">
										⏱️ زمان صرف‌شده فراتر از انتظار والد (<?php echo $log_est; ?> دقیقه) شد. دلیل انحراف زمان را وارد کنید:
									</label>
									<input type="text" name="time_deviation_reason" placeholder="علت تأخیر یا زمان اضافه..." style="width: 100%; padding: 8px 10px; border-radius: 6px; border: 1px solid #f43f5e; font-size: 12px; box-sizing: border-box; font-family: inherit;">
								</div>

								<!-- فیلد متنی یادداشت برای والدین -->
								<div>
									<label style="font-size: 12px; font-weight: bold; color: #0f172a; display: block; margin-bottom: 6px;">یادداشت یا توضیحات برای والدین (اختیاری):</label>
									<textarea name="child_note" rows="2" placeholder="اگر نکته‌ای درباره گزارش هست بنویسید..." style="padding: 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 12px; box-sizing: border-box; width: 100%; font-family: inherit;"></textarea>
								</div>

								<button type="submit" style="background: #10b981; color: white; border: none; padding: 12px; border-radius: 8px; font-weight: bold; font-size: 13px; cursor: pointer; width: 100%; box-shadow: 0 2px 6px rgba(16,185,129,0.25);">
									ثبت نهایی و ارسال گزارش 🚀
								</button>
							</form>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- ب) تاریخچه کارهای گذشته -->
	<?php if ( empty( $active_in_progress_logs ) && empty( $my_history_logs ) ) : ?>
		<div style="text-align: center; padding: 20px; background: #f1f5f9; border-radius: 12px; color: #64748b; font-size: 12px;">شما هنوز کاری انجام نداده‌اید.</div>
	<?php elseif ( ! empty( $my_history_logs ) ) : ?>
		<h4 style="font-size: 13px; color: #475569; margin: 0 0 10px 0;">سوابق کارهای گذشته:</h4>
		<div style="display: flex; flex-direction: column; gap: 12px;">
			<?php foreach ( $my_history_logs as $log ) : ?>
				<div style="background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 15px; position:relative;">
					<div style="display: flex; justify-content: space-between; align-items: flex-start;">
						<div>
							<h4 style="margin: 0 0 5px 0; font-size: 14px; color: #1e293b;"><?php echo esc_html( $log->task_title ); ?></h4>
							<?php if ( in_array($log->status, array('parent_approved', 'auto_approved')) ) : ?>
								<div style="font-size: 11px; color: #166534; font-weight:bold; background:#f0fdf4; padding:5px 8px; border-radius:6px; display:inline-block; margin-top:4px;">
									⏱ زمان تایید: <?php echo esc_html( $log->claimed_time ); ?> دقیقه | ⭐ کیفیت: <?php echo esc_html( $log->parent_rating ); ?>٪ | 🪙 امتیاز: <strong><?php echo floatval( $log->final_points ); ?></strong>
								</div>
							<?php elseif ( $log->status === 'rejected' ) : ?>
								<div style="font-size: 11px; color: #991b1b; font-weight:bold; background:#fef2f2; padding:5px 8px; border-radius:6px; display:inline-block; margin-top:4px;">
									❌ تایید نشد: نیاز به بازبینی و انجام مجدد دارد.
								</div>
							<?php elseif ( $log->status === 'pending' ) : ?>
								<div style="font-size: 11px; color: #b45309;">
									درخواست: <?php echo esc_html( $log->claimed_time ); ?> دقیقه | خودارزیابی: <?php echo esc_html( $log->self_rating ); ?>٪
								</div>
							<?php endif; ?>
						</div>
						
						<div>
							<?php 
							if ( $log->status === 'pending' ) echo '<span style="background:#fef3c7; color:#b45309; font-size:10px; padding:3px 8px; border-radius:10px;">در انتظار تایید</span>';
							elseif ( in_array($log->status, array('parent_approved', 'auto_approved')) ) echo '<span style="background:#dcfce7; color:#15803d; font-size:10px; padding:3px 8px; border-radius:10px;">تایید شد</span>';
							elseif ( $log->status === 'rejected' ) echo '<span style="background:#fee2e2; color:#b91c1c; font-size:10px; padding:3px 8px; border-radius:10px;">رد شد</span>';
							?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- ناوبری صفحه‌بندی ۲۰ تایی تاریخچه (مورد ۲۴) -->
		<?php if ( $total_pages > 1 ) : ?>
			<div style="display:flex; justify-content:center; gap:6px; margin-top:20px;">
				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 't_paged', $p ) ); ?>" style="padding:6px 12px; border-radius:6px; font-size:12px; text-decoration:none; font-weight:bold; background:<?php echo ( $p === $current_page ) ? '#2563eb' : '#f1f5f9'; ?>; color:<?php echo ( $p === $current_page ) ? '#fff' : '#475569'; ?>;">
						<?php echo $p; ?>
					</a>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
<?php endif; ?>
</div>

<script>
// تابع تعویض زبانه‌های سه‌گانه دیروز، امروز، فردا برای نوجوانان (v1.4.0)
function fmsSwitchTeenBoardTab(tabId, btnEl) {
	var tabs = document.querySelectorAll('.fms-teen-tab-content');
	tabs.forEach(function(t) { t.style.display = 'none'; });

	var target = document.getElementById(tabId);
	if (target) { target.style.display = 'block'; }

	var btns = document.querySelectorAll('.fms-teen-tab-btn');
	btns.forEach(function(b) {
		b.style.background = '#f8fafc';
		b.style.color = '#64748b';
		b.style.boxShadow = 'none';
	});

	btnEl.style.background = '#2563eb';
	btnEl.style.color = '#ffffff';
	btnEl.style.boxShadow = '0 4px 10px rgba(37,99,235,0.25)';
}

// باز کردن پاپ‌آپ ثبت کار داوطلبانه نوجوان (v1.4.0)
function fmsOpenTeenVoluntaryModal() {
	var tpl = document.getElementById('fms_teen_voluntary_template');
	if (tpl) {
		fmsOpenModal('⚡ ثبت فعالیت داوطلبانه', tpl.innerHTML);
	}
}

// باز کردن پاپ‌آپ گزارش انجام کار نوجوان همراه با عنوان تسک در هدر (v1.4.0)
function fmsOpenTeenClaimModal(logId) {
	var tpl = document.getElementById('fms_teen_claim_template_' + logId);
	if (tpl) {
		var taskTitle = tpl.getAttribute('data-task-title') || '';
		var modalHeader = taskTitle ? ('✍️ پایان کار: ' + taskTitle) : '✍️ گزارش انجام کار و خودارزیابی';
		fmsOpenModal(modalHeader, tpl.innerHTML);
	}
}

// مدیریت انتخاب کارت‌های خودارزیابی ۴ سطحی در مودال نوجوان
function fmsSelectTeenRating(cardEl, value) {
	var form = cardEl.closest('form');
	if (!form) return;
	var cards = form.querySelectorAll('.fms-teen-rating-card');
	cards.forEach(function(c) {
		c.style.borderColor = '#cbd5e1';
		c.style.background = '#ffffff';
	});
	cardEl.style.borderColor = '#2563eb';
	cardEl.style.background = '#eff6ff';

	var radio = cardEl.querySelector('input[name="self_rating"]');
	if (radio) {
		radio.checked = true;
	}
}

// بررسی درجا و باز شدن باکس دلیل انحراف درون مودال نوجوان
function fmsCheckTeenTimeDeviationModal(inputEl, logId, estTime) {
	var val = parseInt(inputEl.value, 10) || 0;
	var form = inputEl.closest('form');
	var box = form ? form.querySelector('#teen_modal_dev_box_' + logId) : document.getElementById('teen_modal_dev_box_' + logId);
	if (box) {
		box.style.display = (val > estTime) ? 'block' : 'none';
	}
}

// اعتبارسنجی ثبت فیلد دلیل انحراف هنگام سابمیت فرم نوجوان
function fmsValidateTeenClaim(form, estTime) {
	var timeInput = form.querySelector('input[name="claimed_time"]');
	var timeVal   = parseInt(timeInput ? timeInput.value : 0, 10);
	if (timeVal > estTime) {
		var reasonInput = form.querySelector('input[name="time_deviation_reason"]');
		if (reasonInput && (!reasonInput.value || reasonInput.value.trim().length === 0)) {
			alert('مدت زمان ثبت‌شده فراتر از انتظار والد است؛ لطفاً دلیل انحراف زمانی را قید بفرمایید.');
			reasonInput.focus();
			return false;
		}
	}
	return true;
}

// باز کردن پاپ‌آپ پذیرش و زمان‌بندی کار (با نمایش انتظارات کیفی والد و سهم اشتراکی)
function fmsOpenTeenScheduleBookModal(taskId, title, duration, taskType, expectations, isShared, remShare) {
	var defaultH = new Date().getHours();
	var defaultM = Math.ceil(new Date().getMinutes() / 15) * 15;
	if (defaultM >= 60) { defaultM = 0; defaultH++; }
	var defaultTime = (defaultH < 10 ? '0' : '') + defaultH + ':' + (defaultM < 10 ? '0' : '') + defaultM;

	var isCit = (taskType === 'citizenship');
	var headerLabel = isCit ? '⏰ زمان‌بندی وظیفه پایه' : '🤝 پذیرفتن و زمان‌بندی کار';

	var expectHtml = '';
	if (expectations && String(expectations).trim().length > 0) {
		expectHtml = `
			<div style="background:#f0fdf4; border:1px dashed #86efac; border-radius:8px; padding:8px 12px; margin-bottom:10px; font-size:11.5px; color:#166534;">
				🎯 <strong>انتظارات و ملاک‌های والد:</strong> ${expectations}
			</div>
		`;
	}

	var sharedHtml = '';
	if (parseInt(isShared, 10) === 1) {
		sharedHtml = `
			<div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:8px 12px; margin-bottom:10px;">
				<div style="display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#92400e; font-weight:bold; margin-bottom:4px;">
					<span>👥 کار تیمی و اشتراکی</span>
					<span style="font-size:11px;">ظرفیت باقیمانده: ${remShare}٪</span>
				</div>
				<label style="display:block; font-size:11.5px; color:#78350f; margin-bottom:4px;">درصد سهمی که برای انجام آن قبول می‌کنی:</label>
				<input type="number" name="share_percent" value="${remShare}" min="5" max="${remShare}" required class="fms-input" style="width:100%; text-align:center; font-weight:bold; padding:6px; border:1px solid #d97706; border-radius:6px; box-sizing:border-box;">
			</div>
		`;
	} else {
		sharedHtml = `<input type="hidden" name="share_percent" value="100">`;
	}

	var bodyHtml = `
		<div style="font-size:13px; line-height:1.7;">
			<div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:10px 12px; margin-bottom:10px;">
				<strong style="color:#0f172a; font-size:14px; display:block;">${title}</strong>
				<span style="font-size:11px; color:#64748b;">
					نوع: ${isCit ? 'وظیفه پایه (شهروندی)' : 'کار ارزش‌آفرین'} | سقف زمان استاندارد: ${duration} دقیقه
				</span>
			</div>

			${expectHtml}

			<form onsubmit="return fmsSubmitTeenScheduleBook(this);" style="display:flex; flex-direction:column; gap:12px;">
				<input type="hidden" name="task_id" value="${taskId}">
				<input type="hidden" name="duration" value="${duration}">
				<input type="hidden" name="title" value="${title}">
				<input type="hidden" name="schedule_date" value="<?php echo current_time( 'Y-m-d' ); ?>">

				${sharedHtml}

				<div>
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#1e293b;">
						🕒 ساعت شروع این کار در برنامه روزانه:
					</label>
					<input type="time" name="start_time" value="${defaultTime}" required class="fms-input" style="width:100%; text-align:center; direction:ltr; font-weight:bold; font-size:14px; padding:8px; border:1.5px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
				</div>

				<button type="submit" class="fms-btn-submit" style="width:100%; background:${isCit ? '#0284c7' : '#2563eb'}; color:#fff; border:none; padding:11px; border-radius:8px; font-weight:bold; cursor:pointer; box-shadow:0 3px 8px rgba(37,99,235,0.25);">
					${isCit ? '📌 ثبت زمان‌بندی و آمادگی برای انجام' : '🤝 پذیرفتن کار و ثبت در برنامه روزانه'}
				</button>
			</form>
		</div>
	`;

	fmsOpenModal(headerLabel, bodyHtml);
}

// ارسال ایجکس رزرو و زمان‌بندی کار در جدول تقویم
function fmsSubmitTeenScheduleBook(form) {
	var formData = new FormData(form);
	formData.append('action', 'fms_book_schedule_slot');
	formData.append('nonce', '<?php echo esc_js( wp_create_nonce( 'fms_schedule_nonce' ) ); ?>');
	formData.append('_ajax_nonce', '<?php echo esc_js( wp_create_nonce( 'fms_schedule_nonce' ) ); ?>');

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined' && window.ajaxurl) ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res && res.success) {
			fmsShowToast(res.data && res.data.message ? res.data.message : 'کار با موفقیت در برنامه روزانه ثبت شد.', 'success', 3000);
			fmsCloseModal();
			setTimeout(function() { window.location.reload(); }, 500);
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در زمان‌بندی کار.', 'error', 3500);
		}
	})
	.catch(function() {
		fmsShowToast('خطا در برقراری ارتباط با سرور.', 'error', 3500);
	});

	return false;
}
</script>