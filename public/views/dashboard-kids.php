<?php
/**
 * داشبورد کارهای کودکان (۷ تا ۱۱ سال) - نسخه اصلاح‌شده منطبق بر بخش ششم چک‌لیست
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$user_id       = get_current_user_id();
$tasks_table   = $wpdb->prefix . 'fms_tasks';
$logs_table    = $wpdb->prefix . 'fms_task_logs';
$wallets_table = $wpdb->prefix . 'fms_wallets';

// واکشی داده‌های گیمیفیکیشن کودک
$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
$total_earned   = $wallet ? floatval( $wallet->total_earned ) : 0.0;
$reputation_xp  = $wallet && isset( $wallet->reputation_xp ) ? intval( $wallet->reputation_xp ) : 0;
$current_streak = $wallet ? intval( $wallet->current_streak ) : 0;
$current_level  = $wallet ? intval( $wallet->level ) : 1;

// خواندن تنظیمات سطوح دوگانه
$levels_settings = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_levels_settings' )
	? FMS_Admin::get_levels_settings()
	: (array) get_option( 'fms_levels_settings', array() );

$curr_level_cfg = isset( $levels_settings[ $current_level ] ) ? $levels_settings[ $current_level ] : array();
$next_level_cfg = isset( $levels_settings[ $current_level + 1 ] ) ? $levels_settings[ $current_level + 1 ] : null;

// استخراج مشخصات هویتی کودک برای سطح جاری
$kid_meta = isset( $curr_level_cfg['kid'] ) ? $curr_level_cfg['kid'] : array(
	'title'       => 'قهرمان سطح ' . $current_level,
	'badge_icon'  => '🌱',
	'storyline'   => 'هر سفر بزرگی با یک قدم منظم آغاز می‌شود.',
	'theme_color' => '#10b981'
);

$discount_percent = isset( $curr_level_cfg['discount_percent'] ) ? intval( $curr_level_cfg['discount_percent'] ) : 0;

// محاسبات درصدی نوارهای پرشونده سه‌گانه تا سطح بعدی
$target_points = $next_level_cfg ? floatval( $next_level_cfg['min_points'] ) : max( 1, $total_earned );
$target_streak = $next_level_cfg ? intval( $next_level_cfg['min_streak'] ) : max( 1, $current_streak );
$target_xp     = $next_level_cfg ? max( 50, intval( $target_points * 0.4 ) ) : max( 1, $reputation_xp ); // تراز پیشنهادی شایستگی

$pts_pct    = min( 100, round( ( $total_earned / max( 1, $target_points ) ) * 100 ) );
$streak_pct = min( 100, round( ( $current_streak / max( 1, $target_streak ) ) * 100 ) );
$xp_pct     = min( 100, round( ( $reputation_xp / max( 1, $target_xp ) ) * 100 ) );
$current_url  = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";
$current_time = current_time('mysql');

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

// پایش وضعیت «کلید طلایی روز» (اصلاح ۱۹ چک‌لیست v1.2)
// کلید طلایی در صورتی روشن می‌شود که کودک حداقل یک وظیفه پایه (شهروندی/درسی/بهداشت) تاییدشده در امروز داشته باشد
$today_start = current_time( 'Y-m-d' ) . ' 00:00:00';
$today_end   = current_time( 'Y-m-d' ) . ' 23:59:59';

$citizenship_completed_today = (int) $wpdb->get_var( $wpdb->prepare( "
	SELECT COUNT(l.id) 
	FROM {$logs_table} l 
	JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.user_id = %d 
	  AND t.type = 'citizenship' 
	  AND l.status IN ('parent_approved', 'auto_approved')
	  AND l.created_at BETWEEN %s AND %s
", $user_id, $today_start, $today_end ) );

$has_golden_key = ( $citizenship_completed_today > 0 );

// تابع کمکی بررسی دسترسی به بازه زمانی با افق یک‌طرفه و قاعده پیش‌رزرو از یک بازه قبل‌تر (v1.4.2)
if ( ! function_exists( 'fms_is_slot_open' ) ) {
	function fms_is_slot_open( $slot, $deadline = null ) {
		if ( ! empty( $deadline ) ) {
			$today_date = current_time( 'Y-m-d' );
			$task_date  = date( 'Y-m-d', strtotime( $deadline ) );
			if ( $task_date > $today_date ) {
				return false; // کارهای صادرشده برای فردا همیشه قفل پیش‌نمایش هستند
			}
			if ( $task_date < $today_date ) {
				return true; // دیروز قفل بازه ندارد و وارد تابلوی شکار شده است
			}
		}

		// افق یک‌طرفه شبانه‌روز با امکان پیش‌رزرو از ۱ بازه قبل‌تر
		$hour = intval( current_time( 'H' ) );
		switch ( $slot ) {
			case 'morning':
				// صبحگاه: در تمام طول روز باز است (افق یک‌طرفه)
				return ( $hour >= 5 );
			case 'afternoon':
				// عصرگاه: پیش‌رزرو از آغاز صبحگاه (ساعت ۰۵:۰۰ به بعد) باز است
				return ( $hour >= 5 );
			case 'evening':
				// غروب: پیش‌رزرو از آغاز عصرگاه (ساعت ۱۲:۰۰ به بعد) باز است
				return ( $hour >= 12 );
			case 'night':
				// شبانگاه: پیش‌رزرو از آغاز غروب (ساعت ۱۷:۰۰ به بعد) باز است
				return ( $hour >= 17 || $hour < 5 );
			default:
				return true;
		}
	}
}

// استخراج کارهای نیازمند بازبینی/تکمیل کودک همراه با فیلدهای نسخه ۱.۳
$revision_logs = $wpdb->get_results( $wpdb->prepare( "
	SELECT l.*, COALESCE(t.title, 'کار داوطلبانه') AS task_title, t.difficulty_multiplier, t.max_time_allowed,
	       COALESCE(t.estimated_time, t.max_time_allowed, 0) AS estimated_time, t.expectations 
	FROM {$logs_table} l 
	LEFT JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.user_id = %d 
	  AND l.status = 'needs_revision' 
	ORDER BY l.id DESC
", $user_id ) );

// ۱. استخراج مستقیم و اولویت‌دار کارهای در حال انجام (بدون صفحه‌بندی جهت نمایش فوری در صدر کوله‌پشتی)
$active_in_progress_logs = $wpdb->get_results( $wpdb->prepare( "
	SELECT l.*, COALESCE(t.title, 'کار داوطلبانه') AS task_title, t.type, t.max_time_allowed, t.difficulty_multiplier,
	       COALESCE(t.estimated_time, t.max_time_allowed, 0) AS estimated_time, t.expectations 
	FROM {$logs_table} l 
	LEFT JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.user_id = %d 
	  AND l.status = 'in_progress'
	ORDER BY l.id DESC
", $user_id ) );

// ۲. تنظیمات صفحه‌بندی ۲۰ تایی برای سوابق کارهای تکمیل‌شده/بررسی‌شده
$per_page     = 20;
$current_page = isset( $_GET['k_paged'] ) ? max( 1, intval( $_GET['k_paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$total_history_logs = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$logs_table} WHERE user_id = %d AND status NOT IN ('needs_revision', 'in_progress')", $user_id ) );
$total_pages        = ceil( $total_history_logs / $per_page );

// ۳. استخراج تاریخچه کارهای گذشته با صفحه‌بندی
$my_history_logs = $wpdb->get_results( $wpdb->prepare( "
	SELECT l.*, COALESCE(t.title, 'کار داوطلبانه') AS task_title, t.type, t.max_time_allowed, t.difficulty_multiplier,
	       COALESCE(t.estimated_time, t.max_time_allowed, 0) AS estimated_time, t.expectations 
	FROM {$logs_table} l 
	LEFT JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.user_id = %d 
	  AND l.status NOT IN ('needs_revision', 'in_progress')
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

// دریافت کلیه کارهای فعال مرتبط با کودک یا عمومی/مشارکتی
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

	// ۱. الگوهای روتین مادر در تابلوی روزانه کودکان نمایش داده نمی‌شوند (فقط نمونه‌های صادرشده اجرایی)
	if ( $is_routine_master ) {
		continue;
	}

	// استخراج تاریخ شروع و تاریخ سررسید صلب
	$task_start_day    = ! empty( $task->start_date ) ? $task->start_date : ( ! empty( $task->deadline ) ? date( 'Y-m-d', strtotime( $task->deadline ) ) : $today_date );
	$task_deadline_day = ! empty( $task->deadline ) ? date( 'Y-m-d', strtotime( $task->deadline ) ) : '';

	$slot_key = ! empty( $task->scheduled_slot ) && in_array( $task->scheduled_slot, array( 'morning', 'afternoon', 'evening', 'night' ) ) ? $task->scheduled_slot : 'afternoon';

	// ۲. زبانه فردا: کارهایی که تاریخ شروع آن‌ها فردا یا بعد از آن است
	if ( $task_start_day >= $tomorrow_date ) {
		$tomorrow_tasks[] = $task;
		continue;
	}

	// ۳. زبانه دیروز: کارهای ارزش‌آفرین غیر روتین منقضی‌شده در گذشته (شکار)
	if ( ! empty( $task_deadline_day ) && $task_deadline_day < $today_date ) {
		if ( $task->type !== 'citizenship' && empty( $task->is_recurring ) && empty( $task->parent_task_id ) ) {
			$yesterday_bounty_tasks[] = $task;
		}
		continue;
	}

	// ۴. زبانه امروز: کارهای دارای تاریخ شروع امروز که منقضی نشده‌اند
	if ( $task_start_day === $today_date ) {
		if ( empty( $task_deadline_day ) || $task_deadline_day >= $today_date || ! empty( $task->is_bounty ) ) {
			$today_tasks_by_slot[ $slot_key ][] = $task;
		}
	}
}

$today_total_count = count( $today_tasks_by_slot['morning'] ) + count( $today_tasks_by_slot['afternoon'] ) + count( $today_tasks_by_slot['evening'] ) + count( $today_tasks_by_slot['night'] );
?>

<div class="fms-kids-tasks-container">
	
<!-- هدر تقویم با پس‌زمینه روشن، فونت خوانا و حاشیه رنگ تم سطح -->
	<div style="background: #ffffff; color: #0f172a; padding: 14px 18px; border-radius: 16px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; border: 2px solid var(--fms-level-primary, #3b82f6); box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
		<h3 style="margin: 0; font-size: 15px; color: #334155; display: flex; align-items: center; gap: 8px;">
			<span>📅</span> <span>امروز:</span>
		</h3>
		<span style="font-size: 15px; font-weight: bold; color: #0f172a;"><?php echo esc_html( $clean_today_date ); ?></span>
	</div>

	<!-- کارت هویت بصری، مدال، استوری و نوارهای پیشرفت سه‌گانه سطح کودک (نسخه ۱.۲) -->
	<div style="background: #ffffff; border: 2px solid <?php echo esc_attr( $kid_meta['theme_color'] ); ?>; border-radius: 18px; padding: 18px; margin-bottom: 20px; box-shadow: 0 6px 15px rgba(0,0,0,0.05); position: relative; overflow: hidden;">
		<div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; flex-wrap: wrap;">
			<div style="display: flex; align-items: center; gap: 12px;">
<?php 
						$kid_badge_icon = isset( $kid_meta['badge_icon'] ) ? trim( $kid_meta['badge_icon'] ) : '🌱';
						$is_badge_img   = ! empty( $kid_badge_icon ) && (
							filter_var( $kid_badge_icon, FILTER_VALIDATE_URL ) ||
							strpos( $kid_badge_icon, 'fms_serve_media' ) !== false ||
							strpos( $kid_badge_icon, 'http' ) === 0 ||
							preg_match( '/\.(jpg|jpeg|png|webp|gif|svg)$/i', parse_url( $kid_badge_icon, PHP_URL_PATH ) )
						);
						?>
						<div style="width: 52px; height: 52px; border-radius: 14px; background: <?php echo esc_attr( $kid_meta['theme_color'] ); ?>22; border: 2px solid <?php echo esc_attr( $kid_meta['theme_color'] ); ?>; display: flex; align-items: center; justify-content: center; font-size: 28px; overflow: hidden;">
							<?php if ( $is_badge_img ) : ?>
								<img src="<?php echo esc_url( $kid_badge_icon ); ?>" referrerpolicy="no-referrer" alt="<?php echo esc_attr( $kid_meta['title'] ); ?>" style="width: 100%; height: 100%; object-fit: cover;">
							<?php else : ?>
								<?php echo esc_html( $kid_badge_icon ); ?>
							<?php endif; ?>
						</div>
				<div>
					<div style="display: flex; align-items: center; gap: 8px;">
						<h3 style="margin: 0; font-size: 16px; color: #1e293b; font-weight: bold;"><?php echo esc_html( $kid_meta['title'] ); ?></h3>
						<span style="background: <?php echo esc_attr( $kid_meta['theme_color'] ); ?>; color: #fff; font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: bold;">
							سطح <?php echo intval( $current_level ); ?>
						</span>
					</div>
					<?php if ( ! empty( $kid_meta['storyline'] ) ) : ?>
						<p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b; line-height: 1.5;">
							«<?php echo esc_html( $kid_meta['storyline'] ); ?>»
						</p>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $discount_percent > 0 ) : ?>
				<div style="background: #ecfdf5; border: 1px dashed #10b981; color: #065f46; padding: 4px 10px; border-radius: 8px; font-size: 11px; font-weight: bold;">
					🎁 <?php echo intval( $discount_percent ); ?>٪ تخفیف جوایز فعال است
				</div>
			<?php endif; ?>
		</div>

		<!-- نوارهای پرشونده سه‌گانه تا سطح بعدی -->
		<div style="background: #f8fafc; border-radius: 12px; padding: 12px; border: 1px solid #e2e8f0;">
			<div style="font-size: 11px; font-weight: bold; color: #475569; margin-bottom: 8px;">
				<?php echo $next_level_cfg ? '🎯 مسیر رسیدن به سطح ' . ( $current_level + 1 ) . ' :' : '🏆 شما در بالاترین سطح افتخار قرار دارید!'; ?>
			</div>

			<div style="display: flex; flex-direction: column; gap: 8px;">
				<!-- نوار ۱: امتیاز کل -->
				<div>
					<div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 3px; color: #334155;">
						<span>🪙 امتیاز کل کسب‌شده:</span>
						<strong><?php echo number_format( $total_earned ); ?> از <?php echo number_format( $target_points ); ?></strong>
					</div>
					<div style="background: #e2e8f0; height: 8px; border-radius: 10px; overflow: hidden;">
						<div style="background: #f59e0b; width: <?php echo $pts_pct; ?>%; height: 100%; border-radius: 10px; transition: width 0.4s ease;"></div>
					</div>
				</div>

				<!-- نوار ۲: امتیاز شایستگی و درسی -->
				<div>
					<div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 3px; color: #334155;">
						<span>⭐ اعتبار شایستگی و تکالیف (XP):</span>
						<strong><?php echo number_format( $reputation_xp ); ?> از <?php echo number_format( $target_xp ); ?></strong>
					</div>
					<div style="background: #e2e8f0; height: 8px; border-radius: 10px; overflow: hidden;">
						<div style="background: #3b82f6; width: <?php echo $xp_pct; ?>%; height: 100%; border-radius: 10px; transition: width 0.4s ease;"></div>
					</div>
				</div>

				<!-- نوار ۳: زنجیره استمرار -->
				<div>
					<div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 3px; color: #334155;">
						<span>🔥 روزهای استمرار متوالی:</span>
						<strong><?php echo intval( $current_streak ); ?> از <?php echo intval( $target_streak ); ?> روز</strong>
					</div>
					<div style="background: #e2e8f0; height: 8px; border-radius: 10px; overflow: hidden;">
						<div style="background: #ef4444; width: <?php echo $streak_pct; ?>%; height: 100%; border-radius: 10px; transition: width 0.4s ease;"></div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- نشان گرافیکی کلید طلایی روز (اصلاح ۱۹ چک‌لیست v1.2) -->
	<div style="background: <?php echo $has_golden_key ? 'linear-gradient(135deg, #fef3c7, #fde68a)' : '#f8fafc'; ?>; border: 2px solid <?php echo $has_golden_key ? '#f59e0b' : '#cbd5e1'; ?>; border-radius: 16px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.03);">
		<div style="display: flex; align-items: center; gap: 12px;">
			<div style="font-size: 32px; filter: <?php echo $has_golden_key ? 'drop-shadow(0 2px 4px rgba(245,158,11,0.5))' : 'grayscale(100%) opacity(40%)'; ?>;">
				🗝️
			</div>
			<div>
				<h4 style="margin: 0 0 3px 0; font-size: 15px; color: <?php echo $has_golden_key ? '#92400e' : '#475569'; ?>;">
					<?php echo $has_golden_key ? '✨ کلید طلایی امروز روشن است!' : '🔒 کلید طلایی امروز خاموش است'; ?>
				</h4>
				<p style="margin: 0; font-size: 12px; color: <?php echo $has_golden_key ? '#78350f' : '#64748b'; ?>; line-height: 1.5;">
					<?php if ( $has_golden_key ) : ?>
						آفرین قهرمان! با انجام وظایف مدرسه و بهداشت، قفل ویترین جوایز برایت باز است! 🏆
					<?php else : ?>
						کلید طلایی هنوز در کیفت جا مانده؛ تکالیف یا نظم شخصی امروز را انجام بده تا قفل جوایز باز شود!
					<?php endif; ?>
				</p>
			</div>
		</div>
		<div style="font-size: 11px; font-weight: bold; padding: 5px 10px; border-radius: 20px; background: <?php echo $has_golden_key ? '#10b981' : '#94a3b8'; ?>; color: #fff; white-space: nowrap;">
			<?php echo $has_golden_key ? 'باز شده 🔓' : 'نیازمند تلاش 🔐'; ?>
		</div>
	</div>

	<!-- پیام‌های سیستم همراه با دکمه بستن دستی و حذف خودکار (مورد ۲۱) -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'reserved' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #fff8e1; color: #f39c12; border: 2px dashed #f1c40f; padding: 12px 16px; border-radius: 12px; margin-bottom: 15px; font-size: 13px; font-weight:bold; display:flex; justify-content:space-between; align-items:center;">
				<span>🎉 آفرین! این کار رفت تو کوله‌پشتی‌ت. حالا فرمش رو پر کن.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#f39c12; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'claimed' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #d4edda; color: #155724; border: 2px dashed #28a745; padding: 12px 16px; border-radius: 12px; margin-bottom: 15px; font-size: 13px; font-weight:bold; display:flex; justify-content:space-between; align-items:center;">
				<span>🌟 کارت عالی بود! فرستادیمش تا مامان/بابا ببینن.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#155724; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'voluntary_submitted' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #fffbeb; color: #b45309; border: 2px dashed #f59e0b; padding: 12px 16px; border-radius: 12px; margin-bottom: 15px; font-size: 13px; font-weight:bold; display:flex; justify-content:space-between; align-items:center;">
				<span>🦸‍♂️ ایول قهرمان! کارت رو برای جایزه فرستادیم تا مامان/بابا ببینن.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#b45309; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php endif; ?>
	<?php endif; ?>

<?php if ( isset( $_GET['msg'] ) && $_GET['msg'] === 'taken_by_other' ) : ?>
		<div style="background: #fef2f2; color: #e74c3c; border: 2px dashed #c0392b; padding: 12px 16px; border-radius: 12px; margin-bottom: 15px; font-size: 13px; font-weight:bold; display:flex; justify-content:space-between; align-items:center;">
			<span>اوه نه! 🙈 یکی دیگه زودتر این کار رو برداشت!</span>
			<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#e74c3c; cursor:pointer; font-size:18px;">×</button>
		</div>
	<?php endif; ?>

	<!-- بنر ماموریت فعال در صدر صفحه (مهار اسکرول v1.4.0) -->
	<?php if ( ! empty( $active_in_progress_logs ) ) : 
		$top_active_log = $active_in_progress_logs[0];
		$top_est_time   = ! empty( $top_active_log->estimated_time ) ? intval( $top_active_log->estimated_time ) : ( $top_active_log->max_time_allowed > 0 ? intval( $top_active_log->max_time_allowed ) : 20 );
	?>
		<div class="fms-active-mission-banner" style="background: linear-gradient(135deg, #0284c7, #0369a1); border-radius: 16px; padding: 16px 18px; margin-bottom: 22px; color: #ffffff; box-shadow: 0 8px 20px rgba(2,132,199,0.25); border: 2px solid #38bdf8;">
			<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
				<div style="display: flex; align-items: center; gap: 10px;">
					<span style="font-size: 26px; animation: fms-pulse 1.5s infinite;">🏃‍♂️</span>
					<div>
						<span style="background: rgba(255,255,255,0.2); padding: 3px 8px; border-radius: 10px; font-size: 11px; font-weight: bold;">ماموریت جاری شما در حال انجام است</span>
						<h4 style="margin: 4px 0 0 0; font-size: 16px; color: #ffffff; font-weight: bold;"><?php echo esc_html( $top_active_log->task_title ); ?></h4>
					</div>
				</div>
				<div style="font-size: 12px; background: rgba(0,0,0,0.2); padding: 6px 12px; border-radius: 10px;">
					⏱️ زمان استاندارد: <strong><?php echo esc_html( $top_est_time ); ?> دقیقه</strong>
				</div>
			</div>
			<div style="display: flex; justify-content: flex-end; gap: 8px;">
				<button type="button" onclick="fmsOpenKidClaimModal(<?php echo $top_active_log->id; ?>)" style="background: #fbbf24; color: #78350f; border: none; padding: 8px 18px; border-radius: 10px; font-size: 12.5px; font-weight: bold; cursor: pointer; box-shadow: 0 3px 6px rgba(0,0,0,0.15);">
					ثبت اتمام و فرم گزارش ✍️
				</button>
			</div>
		</div>
	<?php endif; ?>

<!-- قاب متمایز کارهای نیازمند تکمیل و بازبینی با یادداشت والد (اصلاح ۲۰ چک‌لیست) -->
	<?php if ( ! empty( $revision_logs ) ) : ?>
		<div style="background: #fffdf5; border: 2px dashed #f59e0b; border-radius: 16px; padding: 16px; margin-bottom: 25px; box-shadow: 0 4px 8px rgba(245,158,11,0.1);">
			<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; border-bottom: 1px dashed #fcd34d; padding-bottom: 8px;">
				<span style="font-size: 22px;">🔁</span>
				<h4 style="margin: 0; color: #92400e; font-size: 15px;">کارهای نیازمند یک کوچولو تکمیل و دقت!</h4>
			</div>

			<div style="display: flex; flex-direction: column; gap: 12px;">
				<?php foreach ( $revision_logs as $rev ) : ?>
					<div style="background: #ffffff; border: 1px solid #fde68a; border-radius: 12px; padding: 14px;">
						<strong style="color: #1e293b; font-size: 14px; display: block; margin-bottom: 6px;"><?php echo esc_html( $rev->task_title ); ?></strong>
						
						<?php if ( ! empty( $rev->parent_feedback ) ) : ?>
							<div style="background: #fef3c7; color: #78350f; border-right: 3px solid #f59e0b; padding: 8px 12px; border-radius: 6px; font-size: 12px; line-height: 1.5; margin-bottom: 10px;">
								💌 <strong>پیام مهربانانه مامان/بابا:</strong> <?php echo esc_html( $rev->parent_feedback ); ?>
							</div>
						<?php endif; ?>

						<!-- فرم ارسال مجدد کار پس از اصلاح -->
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
							<input type="hidden" name="action" value="fms_claim_task">
							<input type="hidden" name="log_id" value="<?php echo esc_attr( $rev->id ); ?>">
							<input type="hidden" name="claimed_time" value="<?php echo esc_attr( $rev->claimed_time > 0 ? $rev->claimed_time : 15 ); ?>">
							<input type="hidden" name="self_rating" value="5">
							<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
							<?php wp_nonce_field( 'fms_claim_action', 'fms_claim_nonce' ); ?>
							
							<span style="font-size: 11px; color: #64748b;">اصلاحش کردی؟ با زدن دکمه دوباره بفرست:</span>
							<button type="submit" style="background: #10b981; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer;">
								آماده شد، دوباره ببینید! 🚀
							</button>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

<!-- کلید مینی‌مال محرک ثبت کار داوطلبانه (v1.4.0) -->
	<div style="margin-bottom: 22px;">
		<button type="button" onclick="fmsOpenKidVoluntaryModal()" style="width: 100%; background: linear-gradient(135deg, #fffbeb, #fef3c7); border: 2px dashed #f59e0b; border-radius: 14px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; box-shadow: 0 3px 8px rgba(245,158,11,0.08); transition: transform 0.2s ease;">
			<div style="display: flex; align-items: center; gap: 10px;">
				<span style="font-size: 26px;">🦸‍♂️</span>
				<div style="text-align: right;">
					<strong style="color: #b45309; font-size: 14.5px; display: block;">من یک قهرمانم! (ثبت کار داوطلبانه)</strong>
					<span style="color: #92400e; font-size: 11.5px;">کاری خارج از برنامه انجام دادی؟ امتیاز ویژه ثبت کن!</span>
				</div>
			</div>
			<span style="background: #f59e0b; color: #ffffff; font-size: 11.5px; font-weight: bold; padding: 5px 12px; border-radius: 20px;">
				ثبت کار ➕
			</span>
		</button>
	</div>

	<!-- مخزن پنهان قالب فرم کار داوطلبانه جهت تزریق به Bottom-Sheet -->
	<div id="fms_kid_voluntary_template" style="display: none;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display: flex; flex-direction: column; gap: 14px;">
			<input type="hidden" name="action" value="fms_voluntary_task">
			<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
			<?php wp_nonce_field( 'fms_voluntary_action', 'fms_voluntary_nonce' ); ?>

			<div>
				<label style="font-size: 12px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 6px;">عنوان کار داوطلبانه:</label>
				<input type="text" name="voluntary_title" required placeholder="امروز چه کار قشنگی کردی؟ (مثلاً: آب دادن به گلدان‌ها)" style="padding: 11px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 13px; font-weight: bold; box-sizing: border-box; width: 100%;">
			</div>

			<!-- تعیین ساعت شروع کار داوطلبانه -->
			<div style="background: #ffffff; padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center;">
				<label style="font-size: 12px; font-weight: bold; color: #1e293b;">🕒 ساعت شروع این کار:</label>
				<input type="time" name="start_time" value="<?php echo current_time( 'H:i' ); ?>" required style="padding: 6px 10px; border: 1px solid #94a3b8; border-radius: 8px; text-align: center; font-weight: bold; font-size: 13px; direction: ltr;">
			</div>

			<!-- سایزبندی زمانی ۳ سطحی T-Shirt -->
			<div>
				<label style="font-size: 12px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 6px;">انجام این کار چقدر زمان و تلاش برد؟</label>
				<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;">
					<label class="fms-modal-opt-card selected" onclick="fmsSelectCard(this, 'claimed_time', 10)" style="border: 2px solid #f59e0b; border-radius: 10px; padding: 10px 4px; text-align: center; cursor: pointer; background: #fef3c7; display: block;">
						<input type="radio" name="claimed_time" value="10" checked style="display: none;">
						<div style="font-size: 20px;">⚡</div>
						<div style="font-size: 12px; font-weight: bold; color: #1e293b;">سریع</div>
						<div style="font-size: 10px; color: #64748b;">(۱۰ دقیقه)</div>
					</label>
					<label class="fms-modal-opt-card" onclick="fmsSelectCard(this, 'claimed_time', 20)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 10px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="claimed_time" value="20" style="display: none;">
						<div style="font-size: 20px;">🧹</div>
						<div style="font-size: 12px; font-weight: bold; color: #1e293b;">متوسط</div>
						<div style="font-size: 10px; color: #64748b;">(۲۰ دقیقه)</div>
					</label>
					<label class="fms-modal-opt-card" onclick="fmsSelectCard(this, 'claimed_time', 40)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 10px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="claimed_time" value="40" style="display: none;">
						<div style="font-size: 20px;">🏆</div>
						<div style="font-size: 12px; font-weight: bold; color: #1e293b;">بزرگ</div>
						<div style="font-size: 10px; color: #64748b;">(۴۰ دقیقه)</div>
					</label>
				</div>
			</div>

			<!-- خودارزیابی ۴ سطحی استاندارد با ایموجی معتبر -->
			<div>
				<label style="font-size: 12px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 6px;">کیفیت انجام کارت چطور بود؟</label>
				<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px;">
					<label class="fms-modal-rating-card selected" onclick="fmsSelectRating(this, 5)" style="border: 2px solid #f59e0b; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fef3c7; display: block;">
						<input type="radio" name="self_rating" value="5" checked style="display: none;">
						<div style="font-size: 20px;">🌟</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b;">عالی</div>
					</label>
					<label class="fms-modal-rating-card" onclick="fmsSelectRating(this, 4)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="self_rating" value="4" style="display: none;">
						<div style="font-size: 20px;">👏</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b;">خیلی خوب</div>
					</label>
					<label class="fms-modal-rating-card" onclick="fmsSelectRating(this, 3)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="self_rating" value="3" style="display: none;">
						<div style="font-size: 20px;">👍</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b;">خوب</div>
					</label>
					<label class="fms-modal-rating-card" onclick="fmsSelectRating(this, 2)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
						<input type="radio" name="self_rating" value="2" style="display: none;">
						<div style="font-size: 20px;">🙂</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b;">متوسط</div>
					</label>
				</div>
			</div>

			<!-- فیلد توضیحات برای والدین -->
			<div>
				<label style="font-size: 12px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 6px;">حرفی با مامان/بابا داری اینجا بنویس (اختیاری):</label>
				<textarea name="child_note" rows="2" placeholder="توضیحاتی اگر هست بنویس..." style="padding: 10px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 12px; box-sizing: border-box; width: 100%; font-family: inherit;"></textarea>
			</div>

			<button type="submit" style="background: #d97706; color: white; border: none; padding: 12px; border-radius: 10px; font-size: 13.5px; font-weight: bold; cursor: pointer; box-shadow: 0 3px 6px rgba(217,119,6,0.25);">
				ثبت قهرمانی و ارسال به والدین 🚀
			</button>
		</form>
	</div>

<?php 
	// تابع رندر کارت عمودی فشرده ۳ ستونه (v1.4.0)
	function fms_render_kid_compact_card( $task, $current_url, $is_preview = false ) {
		$is_bounty      = ! empty( $task->is_bounty );
		$current_slot   = ! empty( $task->scheduled_slot ) ? $task->scheduled_slot : 'afternoon';
		$is_routine     = ( $task->type === 'citizenship' );
		// وظایف پایه (شهروندی) همواره بدون قفل و آماده زمان‌بندی هستند
		$is_open        = $is_preview ? false : ( $is_routine ? true : fms_is_slot_open( $current_slot, $task->deadline ) );
		$estimated_time = ! empty( $task->estimated_time ) ? intval( $task->estimated_time ) : intval( $task->max_time_allowed );

		$type_label = $is_routine ? 'وظیفه پایه' : ( $is_bounty ? 'شکار ۱.۵x' : 'ارزش‌آفرین' );
		$type_bg    = $is_routine ? '#e0f2fe' : ( $is_bounty ? '#fef3c7' : '#ecfdf5' );
		$type_color = $is_routine ? '#0369a1' : ( $is_bounty ? '#b45309' : '#047857' );
		?>
		<div class="fms-compact-task-card" style="background: #ffffff; border: 1.5px solid <?php echo $is_bounty ? '#f59e0b' : '#e2e8f0'; ?>; border-radius: 14px; padding: 12px; display: flex; flex-direction: column; justify-content: space-between; min-height: 140px; box-shadow: 0 2px 5px rgba(0,0,0,0.03); transition: transform 0.2s ease; position: relative;">
			<div>
				<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
					<span style="background: <?php echo $type_bg; ?>; color: <?php echo $type_color; ?>; font-size: 10px; font-weight: bold; padding: 2px 6px; border-radius: 6px;">
						<?php echo esc_html( $type_label ); ?>
					</span>
					<?php if ( $estimated_time > 0 ) : ?>
						<span style="font-size: 10.5px; color: #64748b; font-weight: bold;">⏱️ <?php echo esc_html( $estimated_time ); ?>د</span>
					<?php endif; ?>
				</div>

				<h5 style="margin: 0 0 6px 0; font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="<?php echo esc_attr( $task->title ); ?>">
					<?php echo esc_html( $task->title ); ?>
				</h5>
			</div>

			<div style="margin-top: 10px;">
				<?php if ( $is_preview ) : ?>
					<button type="button" disabled style="width: 100%; background: #f1f5f9; color: #94a3b8; border: 1px dashed #cbd5e1; padding: 6px; border-radius: 8px; font-size: 11px; font-weight: bold; cursor: not-allowed;">
						🔒 فردا
					</button>
				<?php elseif ( ! $is_open && ! $is_routine ) : ?>
					<button type="button" disabled style="width: 100%; background: #f8fafc; color: #94a3b8; border: 1px dashed #cbd5e1; padding: 6px; border-radius: 8px; font-size: 11px; font-weight: bold; cursor: not-allowed;" title="در بازه زمانی مربوطه باز می‌شود">
						⏳ قفل بازه
					</button>
				<?php else : ?>
					<?php 
					$expect_txt = ! empty( $task->expectations ) ? $task->expectations : '';
					$is_shared  = ! empty( $task->is_shared ) ? 1 : 0;
					$rem_share  = isset( $task->remaining_share ) ? intval( $task->remaining_share ) : 100;
					?>
					<?php if ( $is_routine ) : ?>
						<!-- وظیفه پایه: زمان‌بندی مستقیم ساعت بدون رقابت رزرو -->
						<button type="button" onclick="fmsOpenKidScheduleBookModal(<?php echo $task->id; ?>, '<?php echo esc_js( $task->title ); ?>', <?php echo $estimated_time; ?>, 'citizenship', '<?php echo esc_js( $expect_txt ); ?>', <?php echo $is_shared; ?>, <?php echo $rem_share; ?>)" style="width: 100%; background: #0284c7; color: white; border: none; padding: 7px; border-radius: 8px; font-size: 11.5px; font-weight: bold; cursor: pointer; transition: background 0.2s ease; box-shadow: 0 2px 4px rgba(2,132,199,0.25);">
							⏰ زمان‌بندی کار
						</button>
					<?php else : ?>
						<!-- کار ارزش‌آفرین / شکاری: پذیرفتن و تعیین ساعت شروع -->
						<button type="button" onclick="fmsOpenKidScheduleBookModal(<?php echo $task->id; ?>, '<?php echo esc_js( $task->title ); ?>', <?php echo $estimated_time; ?>, 'value', '<?php echo esc_js( $expect_txt ); ?>', <?php echo $is_shared; ?>, <?php echo $rem_share; ?>)" style="width: 100%; background: #10b981; color: white; border: none; padding: 7px; border-radius: 8px; font-size: 11.5px; font-weight: bold; cursor: pointer; transition: background 0.2s ease; box-shadow: 0 2px 4px rgba(16,185,129,0.25);">
							قبول کار 🙋‍♂️
						</button>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
	?>

	<!-- ناوبری سه‌زبانه در صدر تابلوی کارها (v1.4.0) -->
	<div class="fms-board-tabs" style="display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
		<button type="button" class="fms-tab-btn" onclick="fmsSwitchBoardTab('tab_yesterday', this)" style="flex: 1; padding: 10px 6px; border: none; border-radius: 10px; background: #f8fafc; color: #64748b; font-size: 12.5px; font-weight: bold; cursor: pointer; transition: all 0.2s ease;">
			⌛ مانده دیروز (<?php echo count( $yesterday_bounty_tasks ); ?>)
		</button>
		<button type="button" class="fms-tab-btn active" onclick="fmsSwitchBoardTab('tab_today', this)" style="flex: 1.2; padding: 10px 6px; border: none; border-radius: 10px; background: #3b82f6; color: #ffffff; font-size: 13px; font-weight: bold; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 4px 10px rgba(59,130,246,0.25);">
			🎯 ماموریت‌های امروز (<?php echo intval( $today_total_count ); ?>)
		</button>
		<button type="button" class="fms-tab-btn" onclick="fmsSwitchBoardTab('tab_tomorrow', this)" style="flex: 1; padding: 10px 6px; border: none; border-radius: 10px; background: #f8fafc; color: #64748b; font-size: 12.5px; font-weight: bold; cursor: pointer; transition: all 0.2s ease;">
			🔮 فردا (<?php echo count( $tomorrow_tasks ); ?>)
		</button>
	</div>

	<!-- محتوای زبانه ۱: کارهای مانده دیروز (فقط کارهای ارزش‌آفرین شکارشده) -->
	<div id="tab_yesterday" class="fms-tab-content" style="display: none; margin-bottom: 25px;">
		<?php if ( empty( $yesterday_bounty_tasks ) ) : ?>
			<div style="text-align: center; padding: 30px; background: #fff; border-radius: 14px; border: 1px dashed #cbd5e1; color: #64748b; font-size: 13px;">
				✨ کار شکارشده یا مانده‌ای از دیروز وجود ندارد! همه چیز پاکیزه است.
			</div>
		<?php else : ?>
			<div style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 14px; padding: 12px; margin-bottom: 14px; font-size: 12px; color: #92400e;">
				⚡ کارهای منقضی‌شده با ضریب پاداش ۱.۵x به تابلوی شکار منتقل شده‌اند.
			</div>
			<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
				<?php foreach ( $yesterday_bounty_tasks as $yt ) fms_render_kid_compact_card( $yt, $current_url, false ); ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- محتوای زبانه ۲: ماموریت‌های امروز در ۴ باکس زمانی روزانه (صبح، عصر، غروب، شب) -->
	<div id="tab_today" class="fms-tab-content" style="display: block; margin-bottom: 25px;">
		<?php if ( 0 === $today_total_count ) : ?>
			<div style="text-align: center; padding: 35px 20px; background: #fff; border-radius: 16px; color: #475569; border: 2px dashed #cbd5e1;">
				<div style="font-size: 32px; margin-bottom: 8px;">🌟</div>
				<strong style="font-size: 15px; color: #1e293b; display: block; margin-bottom: 6px;">ماموریت آماده‌ای روی تخته نیست!</strong>
				<p style="font-size: 13px; color: #64748b; margin: 0 0 15px 0;">دوست داری مثل یک قهرمان، خودت یک کار داوطلبانه انجام بدی و امتیاز بگیری؟</p>
<button type="button" onclick="fmsOpenKidVoluntaryModal()" style="background: #f59e0b; color: white; border: none; padding: 10px 20px; border-radius: 10px; font-size: 13px; font-weight: bold; cursor: pointer;">
					🦸‍♂️ ثبت یک کار داوطلبانه
				</button>
			</div>
		<?php else : 
			$slot_headers = array(
				'morning'   => array( 'title' => 'صبحگاه (۰۶:۰۰ تا ۱۲:۰۰)', 'icon' => '🌅', 'bg' => '#e0f2fe', 'color' => '#0369a1', 'border' => '#bae6fd' ),
				'afternoon' => array( 'title' => 'عصرگاه (۱۲:۰۰ تا ۱۷:۰۰)', 'icon' => '☀️', 'bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a' ),
				'evening'   => array( 'title' => 'غروب (۱۷:۰۰ تا ۲۱:۰۰)',   'icon' => '🌆', 'bg' => '#fed7aa', 'color' => '#c2410c', 'border' => '#fdba74' ),
				'night'     => array( 'title' => 'شبانگاه (۲۱:۰۰ تا ۲۴:۰۰)', 'icon' => '🌙', 'bg' => '#f1f5f9', 'color' => '#334155', 'border' => '#cbd5e1' ),
			);
			foreach ( $slot_headers as $s_key => $s_meta ) :
				$slot_tasks = $today_tasks_by_slot[ $s_key ];
				if ( empty( $slot_tasks ) ) continue;
			?>
				<div class="fms-time-box-section" style="background: #ffffff; border: 1.5px solid <?php echo $s_meta['border']; ?>; border-radius: 16px; padding: 14px; margin-bottom: 16px; box-shadow: 0 3px 8px rgba(0,0,0,0.02);">
					<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px dashed <?php echo $s_meta['border']; ?>; padding-bottom: 8px;">
						<div style="display: flex; align-items: center; gap: 8px;">
							<span style="font-size: 18px;"><?php echo $s_meta['icon']; ?></span>
							<strong style="font-size: 13.5px; color: <?php echo $s_meta['color']; ?>;"><?php echo esc_html( $s_meta['title'] ); ?></strong>
						</div>
						<span style="background: <?php echo $s_meta['bg']; ?>; color: <?php echo $s_meta['color']; ?>; font-size: 11px; font-weight: bold; padding: 2px 8px; border-radius: 8px;">
							<?php echo count( $slot_tasks ); ?> کار
						</span>
					</div>

					<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
						<?php foreach ( $slot_tasks as $st ) fms_render_kid_compact_card( $st, $current_url, false ); ?>
					</div>
				</div>
			<?php endforeach; endif; ?>
	</div>

	<!-- محتوای زبانه ۳: پیش‌نمایش کارهای فردا (غیرقابل تعهد / قفل) -->
	<div id="tab_tomorrow" class="fms-tab-content" style="display: none; margin-bottom: 25px;">
		<?php if ( empty( $tomorrow_tasks ) ) : ?>
			<div style="text-align: center; padding: 30px; background: #fff; border-radius: 14px; border: 1px dashed #cbd5e1; color: #64748b; font-size: 13px;">
				📅 هنوز ماموریتی برای فردا تعریف یا صادر نشده است.
			</div>
		<?php else : ?>
			<div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 14px; padding: 12px; margin-bottom: 14px; font-size: 12px; color: #475569;">
				🔒 این کارها صرفاً جهت اطلاع و برنامه‌ریزی هستند و فردا فعال خواهند شد.
			</div>
			<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
				<?php foreach ( $tomorrow_tasks as $tt ) fms_render_kid_compact_card( $tt, $current_url, true ); ?>
			</div>
		<?php endif; ?>
	</div>

<!-- بلوک 4: کوله‌پشتی کارهای من (موارد ۲۲ و ۲۴) -->
	<h3 style="font-size: 18px; color: #d35400; border-bottom: 3px solid #e67e22; padding-bottom: 10px; margin-bottom: 20px; margin-top: 40px;">🎒 کوله‌پشتی کارهای من</h3>

<!-- الف) بخش اختصاصی و فوری: کارهای در حال انجام 🏃 با کلیدهای مینی‌مال (v1.4.0) -->
	<?php if ( ! empty( $active_in_progress_logs ) ) : ?>
		<div id="fms_backpack_active_area" style="margin-bottom: 25px;">
			<h4 style="font-size: 14.5px; color: #0284c7; margin: 0 0 12px 0; display: flex; align-items: center; gap: 6px;">
				<span>🏃</span> <strong>کارهای در دست انجام فعلی شما:</strong>
			</h4>
			<div style="display: flex; flex-direction: column; gap: 12px;">
				<?php foreach ( $active_in_progress_logs as $act_log ) : 
					$log_est_time = ! empty( $act_log->estimated_time ) ? intval( $act_log->estimated_time ) : ( $act_log->max_time_allowed > 0 ? intval( $act_log->max_time_allowed ) : 20 );
				?>
					<div style="background: #ffffff; border: 2px solid #38bdf8; border-radius: 14px; padding: 14px 16px; box-shadow: 0 4px 10px rgba(56,189,248,0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
						<div>
							<div style="display: flex; align-items: center; gap: 8px;">
								<h4 style="margin: 0; font-size: 15px; color: #0f172a; font-weight: bold;"><?php echo esc_html( $act_log->task_title ); ?></h4>
								<span style="background: #e0f2fe; color: #0284c7; font-size: 10.5px; padding: 2px 8px; border-radius: 8px; font-weight: bold;">در حال انجام</span>
							</div>
							<div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">
								⏱️ زمان انتظار والد: <strong><?php echo esc_html( $log_est_time ); ?> دقیقه</strong>
							</div>
						</div>

						<div style="display: flex; align-items: center; gap: 8px;">
							<!-- کلید مینی‌مال باز کردن پاپ‌آپ گزارش کار -->
							<button type="button" onclick="fmsOpenKidClaimModal(<?php echo $act_log->id; ?>)" style="background: #0284c7; color: #ffffff; border: none; padding: 8px 16px; border-radius: 10px; font-size: 12.5px; font-weight: bold; cursor: pointer; box-shadow: 0 3px 6px rgba(2,132,199,0.25);">
								✍️ ثبت گزارش و پایان کار
							</button>

							<!-- فرم مینی‌مال انصراف از کار -->
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin: 0;" onsubmit="return confirm('آیا می‌خواهی این کار را آزاد کنی تا دوباره در تخته قرار بگیرد؟');">
								<input type="hidden" name="action" value="fms_cancel_reservation">
								<input type="hidden" name="log_id" value="<?php echo esc_attr( $act_log->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
								<?php wp_nonce_field( 'fms_cancel_res_action', 'fms_cancel_res_nonce' ); ?>
								<button type="submit" style="background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; padding: 7px 10px; border-radius: 10px; font-size: 11.5px; font-weight: bold; cursor: pointer;" title="انصراف از انجام کار">
									✕ انصراف
								</button>
							</form>
						</div>

<!-- مخزن پنهان قالب فرم گزارش کار جهت تزریق به Bottom-Sheet -->
						<div id="fms_claim_template_<?php echo $act_log->id; ?>" style="display: none;" data-task-title="<?php echo esc_attr( $act_log->task_title ); ?>">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display: flex; flex-direction: column; gap: 14px;" onsubmit="return fmsValidateKidClaim(this, <?php echo $log_est_time; ?>);">
								<input type="hidden" name="action" value="fms_claim_task">
								<input type="hidden" name="log_id" value="<?php echo esc_attr( $act_log->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $current_url ); ?>">
								<?php wp_nonce_field( 'fms_claim_action', 'fms_claim_nonce' ); ?>

								<!-- باکس شاخص عنوان کار و جزئیات در صدر فرم -->
								<div style="background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 12px; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
									<div>
										<span style="font-size: 11px; color: #0284c7; font-weight: bold; display: block; margin-bottom: 2px;">ماموریت در دست اقدام:</span>
										<h4 style="margin: 0; font-size: 15.5px; color: #0f172a; font-weight: bold;"><?php echo esc_html( $act_log->task_title ); ?></h4>
									</div>
									<span style="background: #ffffff; border: 1px solid #7dd3fc; color: #0369a1; font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 8px;">
										⏱️ برآورد والد: <?php echo esc_html( $log_est_time ); ?> دقیقه
									</span>
								</div>

								<?php if ( ! empty( $act_log->expectations ) ) : ?>
									<div style="background: #f0fdf4; border: 1px dashed #86efac; padding: 10px 12px; border-radius: 10px; font-size: 12px; color: #166534; line-height: 1.5;">
										🎯 <strong>انتظارات والد:</strong> <?php echo esc_html( $act_log->expectations ); ?>
									</div>
								<?php endif; ?>

<?php if ( ! empty( $act_log->share_percent ) && $act_log->share_percent < 100 ) : ?>
									<div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 8px 12px; border-radius: 10px; font-size: 11.5px; color: #1e40af; display: flex; justify-content: space-between; align-items: center;">
										<span>🤝 کار تیمی (سهم قبول‌شده شما):</span>
										<input type="number" name="share_percent" value="<?php echo esc_attr( $act_log->share_percent ); ?>" min="5" max="100" style="width: 60px; padding: 4px; border: 1px solid #3b82f6; border-radius: 6px; text-align: center; font-weight: bold;">
									</div>
								<?php else : ?>
									<input type="hidden" name="share_percent" value="100">
								<?php endif; ?>

								<!-- ساعت شروع و زمان واقعی انجام کار -->
								<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
									<div style="background: #ffffff; padding: 8px 12px; border-radius: 10px; border: 1.5px solid #cbd5e1;">
										<label style="font-size: 11.5px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 4px;">🕒 ساعت شروع کار:</label>
										<?php 
										$def_kid_time = ! empty( $act_log->planned_time ) ? substr( $act_log->planned_time, 0, 5 ) : current_time( 'H:i' );
										?>
										<input type="time" name="start_time" value="<?php echo esc_attr( $def_kid_time ); ?>" required style="width: 100%; padding: 6px; border: 1px solid #94a3b8; border-radius: 6px; text-align: center; font-weight: bold; font-size: 13px; direction: ltr; box-sizing: border-box;">
									</div>
									<div style="background: #ffffff; padding: 8px 12px; border-radius: 10px; border: 1.5px solid #cbd5e1;">
										<label style="font-size: 11.5px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 4px;">⏱️ چند دقیقه طول کشید؟</label>
										<div style="display: flex; align-items: center; gap: 4px;">
											<input type="number" name="claimed_time" min="1" max="480" value="<?php echo esc_attr( $log_est_time ); ?>" oninput="fmsCheckTimeDeviationModal(this, <?php echo $act_log->id; ?>, <?php echo $log_est_time; ?>)" style="width: 100%; padding: 6px; border: 1px solid #94a3b8; border-radius: 6px; text-align: center; font-weight: bold; font-size: 13px; box-sizing: border-box;">
											<span style="font-size: 11px; color: #64748b;">دقیقه</span>
										</div>
									</div>
								</div>

								<!-- خودارزیابی ۴ سطحی استاندارد با ایموجی معتبر -->
								<div>
									<label style="font-size: 12px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 6px;">کیفیت انجام کارت چطور بود؟</label>
									<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px;">
										<label class="fms-modal-rating-card selected" onclick="fmsSelectRating(this, 5)" style="border: 2px solid #0284c7; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #e0f2fe; display: block;">
											<input type="radio" name="self_rating" value="5" checked style="display: none;">
											<div style="font-size: 20px;">🌟</div>
											<div style="font-size: 11px; font-weight: bold; color: #1e293b;">عالی</div>
										</label>
										<label class="fms-modal-rating-card" onclick="fmsSelectRating(this, 4)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
											<input type="radio" name="self_rating" value="4" style="display: none;">
											<div style="font-size: 20px;">👏</div>
											<div style="font-size: 11px; font-weight: bold; color: #1e293b;">خیلی خوب</div>
										</label>
										<label class="fms-modal-rating-card" onclick="fmsSelectRating(this, 3)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
											<input type="radio" name="self_rating" value="3" style="display: none;">
											<div style="font-size: 20px;">👍</div>
											<div style="font-size: 11px; font-weight: bold; color: #1e293b;">خوب</div>
										</label>
										<label class="fms-modal-rating-card" onclick="fmsSelectRating(this, 2)" style="border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
											<input type="radio" name="self_rating" value="2" style="display: none;">
											<div style="font-size: 20px;">🙂</div>
											<div style="font-size: 11px; font-weight: bold; color: #1e293b;">متوسط</div>
										</label>
									</div>
								</div>

								<!-- فیلد توجیه انحراف زمان -->
								<div id="modal_dev_box_<?php echo $act_log->id; ?>" style="display: none; background: #fff1f2; border: 1px solid #fecdd3; padding: 10px; border-radius: 10px;">
									<label style="display: block; font-size: 11.5px; font-weight: bold; color: #9f1239; margin-bottom: 4px;">
										⏱️ زمان بیشتر از انتظار والد (<?php echo $log_est_time; ?> دقیقه) شد. دلیلش رو بنویس:
									</label>
									<input type="text" name="time_deviation_reason" placeholder="مثلاً: کار سخت‌تر بود یا وسایل مرتب کردن زیاد بود..." style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #f43f5e; font-size: 12px; box-sizing: border-box; font-family: inherit;">
								</div>

								<!-- فیلد متنی توضیحات اختیاری برای والدین -->
								<div>
									<label style="font-size: 12px; font-weight: bold; color: #1e293b; display: block; margin-bottom: 6px;">حرفی با مامان/بابا داری اینجا بنویس (اختیاری):</label>
									<textarea name="child_note" rows="2" placeholder="اگر نکته‌ای هست بنویس..." style="padding: 10px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 12px; box-sizing: border-box; width: 100%; font-family: inherit;"></textarea>
								</div>

								<button type="submit" style="background: #0284c7; color: white; border: none; padding: 12px; border-radius: 10px; font-weight: bold; font-size: 13.5px; cursor: pointer; width: 100%; box-shadow: 0 3px 6px rgba(2,132,199,0.25);">
									ثبت تموم شد و ارسال به مامان/بابا! 🎉
								</button>
							</form>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- ب) تاریخچه کارهای بررسی‌شده و گذشته -->
	<?php if ( empty( $active_in_progress_logs ) && empty( $my_history_logs ) ) : ?>
		<div style="text-align: center; padding: 25px; background: #fdf2e9; border-radius: 16px; color: #d35400; font-size: 13px; font-weight: bold;">کوله‌پشتی شما خالیه!</div>
	<?php elseif ( ! empty( $my_history_logs ) ) : ?>
		<h4 style="font-size: 14px; color: #475569; margin: 0 0 10px 0;">سوابق کارهای ثبت‌شده:</h4>
		<div style="display: flex; flex-direction: column; gap: 12px;">
			<?php foreach ( $my_history_logs as $log ) : ?>
				<div style="background: #fff; border: 1px solid #cbd5e1; border-radius: 14px; padding: 14px;">
					<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
						<div>
							<h4 style="margin: 0 0 4px 0; font-size: 14px; color: #1e293b;"><?php echo esc_html( $log->task_title ); ?></h4>
							<?php if ( in_array( $log->status, array( 'parent_approved', 'auto_approved' ) ) ) : ?>
								<div style="font-size: 12px; color: #166534; font-weight: bold; background: #f0fdf4; padding: 4px 8px; border-radius: 6px; display: inline-block;">
									⏱ تایید: <?php echo esc_html( $log->claimed_time ); ?> دقیقه | ⭐ کیفیت: <?php echo esc_html( $log->parent_rating ); ?>٪ | 🪙 پاداش: <strong><?php echo floatval( $log->final_points ); ?></strong>
								</div>
							<?php elseif ( $log->status === 'rejected' ) : ?>
								<div style="font-size: 12px; color: #991b1b; font-weight: bold; background: #fef2f2; padding: 4px 8px; border-radius: 6px; display: inline-block;">
									❌ تایید نشد: نیاز به دقت و انجام مجدد دارد.
								</div>
							<?php elseif ( $log->status === 'pending' ) : ?>
								<div style="font-size: 12px; color: #b45309;">
									درخواست: <?php echo esc_html( $log->claimed_time ); ?> دقیقه | خودارزیابی: <?php echo esc_html( $log->self_rating ); ?>٪
								</div>
							<?php endif; ?>
						</div>

						<div>
							<?php 
							if ( $log->status === 'pending' ) echo '<span style="background: #f59e0b; color: #fff; font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: bold;">منتظر مامان/بابا ⏳</span>';
							elseif ( in_array( $log->status, array( 'parent_approved', 'auto_approved' ) ) ) echo '<span style="background: #10b981; color: #fff; font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: bold;">تایید شد 🌟</span>';
							elseif ( $log->status === 'rejected' ) echo '<span style="background: #ef4444; color: #fff; font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: bold;">رد شد ❌</span>';
							?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- صفحه‌بندی تاریخچه کوله‌پشتی -->
		<?php if ( $total_pages > 1 ) : ?>
			<div style="display: flex; justify-content: center; gap: 6px; margin-top: 15px;">
				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'k_paged', $p ) ); ?>" style="padding: 6px 12px; border-radius: 6px; font-size: 12px; text-decoration: none; font-weight: bold; background: <?php echo ( $p === $current_page ) ? '#e67e22' : '#f1f5f9'; ?>; color: <?php echo ( $p === $current_page ) ? '#fff' : '#475569'; ?>;">
						<?php echo $p; ?>
					</a>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
<script>
// تعویض بدون رفرش زبانه‌های سه‌گانه دیروز، امروز، فردا (v1.4.0)
function fmsSwitchBoardTab(tabId, btnEl) {
	var tabs = document.querySelectorAll('.fms-tab-content');
	tabs.forEach(function(t) { t.style.display = 'none'; });

	var target = document.getElementById(tabId);
	if (target) { target.style.display = 'block'; }

	var btns = document.querySelectorAll('.fms-tab-btn');
	btns.forEach(function(b) {
		b.style.background = '#f8fafc';
		b.style.color = '#64748b';
		b.style.boxShadow = 'none';
	});

	btnEl.style.background = '#3b82f6';
	btnEl.style.color = '#ffffff';
	btnEl.style.boxShadow = '0 4px 10px rgba(59,130,246,0.25)';
}

// باز کردن پاپ‌آپ ثبت کار داوطلبانه (v1.4.0)
function fmsOpenKidVoluntaryModal() {
	var tpl = document.getElementById('fms_kid_voluntary_template');
	if (tpl) {
		fmsOpenModal('🦸‍♂️ ثبت کار داوطلبانه قهرمان', tpl.innerHTML);
	}
}

// باز کردن پاپ‌آپ گزارش انجام کار همراه با عنوان تسک در هدر (v1.4.0)
function fmsOpenKidClaimModal(logId) {
	var tpl = document.getElementById('fms_claim_template_' + logId);
	if (tpl) {
		var taskTitle = tpl.getAttribute('data-task-title') || '';
		var modalHeader = taskTitle ? ('✍️ پایان کار: ' + taskTitle) : '✍️ گزارش انجام کار و خودارزیابی';
		fmsOpenModal(modalHeader, tpl.innerHTML);
	}
}

// مدیریت انتخاب کارت‌های سایزبندی زمانی در مودال
function fmsSelectCard(cardEl, inputName, value) {
	var form = cardEl.closest('form');
	if (!form) return;
	var cards = form.querySelectorAll('.fms-modal-opt-card');
	cards.forEach(function(c) {
		c.style.borderColor = '#cbd5e1';
		c.style.background = '#ffffff';
	});
	cardEl.style.borderColor = '#f59e0b';
	cardEl.style.background = '#fef3c7';

	var radio = cardEl.querySelector('input[name="' + inputName + '"]');
	if (radio) {
		radio.checked = true;
	}
}

// مدیریت انتخاب کارت‌های کیفیت ۴ سطحی در مودال
function fmsSelectRating(cardEl, value) {
	var form = cardEl.closest('form');
	if (!form) return;
	var isVoluntary = form.querySelector('input[name="action"][value="fms_voluntary_task"]') !== null;
	var activeBorder = isVoluntary ? '#f59e0b' : '#0284c7';
	var activeBg = isVoluntary ? '#fef3c7' : '#e0f2fe';

	var cards = form.querySelectorAll('.fms-modal-rating-card');
	cards.forEach(function(c) {
		c.style.borderColor = '#cbd5e1';
		c.style.background = '#ffffff';
	});
	cardEl.style.borderColor = activeBorder;
	cardEl.style.background = activeBg;

	var radio = cardEl.querySelector('input[name="self_rating"]');
	if (radio) {
		radio.checked = true;
	}
}

// بررسی درجا و باز شدن باکس دلیل انحراف درون مودال
function fmsCheckTimeDeviationModal(inputEl, logId, estTime) {
	var val = parseInt(inputEl.value, 10) || 0;
	var form = inputEl.closest('form');
	var box = form ? form.querySelector('#modal_dev_box_' + logId) : document.getElementById('modal_dev_box_' + logId);
	if (box) {
		box.style.display = (val > estTime) ? 'block' : 'none';
	}
}

// اعتبارسنجی ثبت فیلد دلیل انحراف هنگام سابمیت فرم
function fmsValidateKidClaim(form, estTime) {
	var timeInput = form.querySelector('input[name="claimed_time"]');
	var timeVal   = parseInt(timeInput ? timeInput.value : 0, 10);
	if (timeVal > estTime) {
		var reasonInput = form.querySelector('input[name="time_deviation_reason"]');
		if (reasonInput && (!reasonInput.value || reasonInput.value.trim().length === 0)) {
			alert('عزیزم، زمان انجام این کار بیشتر از حد انتظار شد؛ لطفاً در یک خط بنویس چرا بیشتر طول کشید. ⏱️');
			reasonInput.focus();
			return false;
		}
	}
	return true;
}

// باز کردن پاپ‌آپ زمان‌بندی و پذیرش کار برای کودک (v1.4.1)
function fmsOpenKidScheduleBookModal(taskId, title, duration, taskType, expectations, isShared, remShare) {
	var defaultH = new Date().getHours();
	var defaultM = Math.ceil(new Date().getMinutes() / 15) * 15;
	if (defaultM >= 60) { defaultM = 0; defaultH++; }
	var defaultTime = (defaultH < 10 ? '0' : '') + defaultH + ':' + (defaultM < 10 ? '0' : '') + defaultM;

	var isCit = (taskType === 'citizenship');
	var headerLabel = isCit ? '⏰ زمان‌بندی وظیفه' : '🙋‍♂️ قبول کار و زمان‌بندی';

	var expectHtml = '';
	if (expectations && String(expectations).trim().length > 0) {
		expectHtml = `
			<div style="background:#f0fdf4; border:1px dashed #86efac; border-radius:10px; padding:8px 12px; margin-bottom:10px; font-size:11.5px; color:#166534;">
				🎯 <strong>انتظار مامان/بابا:</strong> ${expectations}
			</div>
		`;
	}

	var sharedHtml = '';
	if (parseInt(isShared, 10) === 1) {
		sharedHtml = `
			<div style="background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:8px 12px; margin-bottom:10px;">
				<div style="display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#92400e; font-weight:bold; margin-bottom:4px;">
					<span>👥 کار تیمی و مشترک</span>
					<span style="font-size:11px;">باقیمانده: ${remShare}٪</span>
				</div>
				<label style="display:block; font-size:11px; color:#78350f; margin-bottom:4px;">چند درصدش رو انجام می‌دی؟</label>
				<input type="number" name="share_percent" value="${remShare}" min="5" max="${remShare}" required class="fms-input" style="width:100%; text-align:center; font-weight:bold; padding:6px; border:1px solid #d97706; border-radius:6px; box-sizing:border-box;">
			</div>
		`;
	} else {
		sharedHtml = `<input type="hidden" name="share_percent" value="100">`;
	}

	var bodyHtml = `
		<div style="font-size:13px; line-height:1.7;">
			<div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:10px 12px; margin-bottom:10px;">
				<strong style="color:#0f172a; font-size:14.5px; display:block;">${title}</strong>
				<span style="font-size:11px; color:#64748b;">
					نوع: ${isCit ? 'وظیفه پایه' : 'کار ارزش‌آفرین'} | زمان برآورد: ${duration} دقیقه
				</span>
			</div>

			${expectHtml}

			<form onsubmit="return fmsSubmitKidScheduleBook(this);" style="display:flex; flex-direction:column; gap:12px;">
				<input type="hidden" name="task_id" value="${taskId}">
				<input type="hidden" name="duration" value="${duration}">
				<input type="hidden" name="title" value="${title}">
				<input type="hidden" name="schedule_date" value="<?php echo current_time( 'Y-m-d' ); ?>">

				${sharedHtml}

				<div>
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#1e293b;">
						🕒 از چه ساعتی می‌خوای شروع کنی؟
					</label>
					<input type="time" name="start_time" value="${defaultTime}" required class="fms-input" style="width:100%; text-align:center; direction:ltr; font-weight:bold; font-size:14px; padding:8px; border:1.5px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
				</div>

				<button type="submit" class="fms-btn-submit" style="width:100%; background:${isCit ? '#0284c7' : '#10b981'}; color:#fff; border:none; padding:11px; border-radius:10px; font-weight:bold; cursor:pointer; box-shadow:0 3px 8px rgba(16,185,129,0.25);">
					${isCit ? '📌 ثبت زمان‌بندی در برنامه' : '🙋‍♂️ قبول کار و زمان‌بندی'}
				</button>
			</form>
		</div>
	`;

	fmsOpenModal(headerLabel, bodyHtml);
}

// ارسال ایجکس زمان‌بندی کار کودک به جدول روزانه
function fmsSubmitKidScheduleBook(form) {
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
			fmsShowToast(res.data && res.data.message ? res.data.message : 'کار با موفقیت در برنامه روزانه قرار گرفت!', 'success', 3000);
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