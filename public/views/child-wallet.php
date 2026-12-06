<?php
/**
 * نمایش سربرگ کیف پول من (فرزندان: کودک و نوجوان)
 * نسخه اصلاح‌شده: اتصال کامل به تنظیمات سطوح والدین و رفع باگ پرش سربرگ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'FMS_Admin' ) ) {
	require_once FMS_PLUGIN_DIR . 'admin/class-fms-admin.php';
}

global $wpdb;
$user_id            = get_current_user_id();
$wallets_table      = $wpdb->prefix . 'fms_wallets';
$transactions_table = $wpdb->prefix . 'fms_transactions';
$cashouts_table     = $wpdb->prefix . 'fms_cashouts';
$loans_table        = $wpdb->prefix . 'fms_loans';
$inst_table         = $wpdb->prefix . 'fms_loan_installments';
$current_url        = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

// اطلاعات جامع کیف پول و شاخص‌های محافظتی گنجینه (اقدام CHLD-04 v1.3.0)
$wallet         = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
$balance        = $wallet ? floatval( $wallet->balance ) : 0;
$total_earned   = $wallet ? floatval( $wallet->total_earned ) : 0;
$streak         = $wallet ? intval( $wallet->current_streak ) : 0;
$streak_freezes = ( $wallet && isset( $wallet->streak_freezes ) ) ? intval( $wallet->streak_freezes ) : 1;
$streak_floor   = ( $wallet && isset( $wallet->streak_floor ) ) ? intval( $wallet->streak_floor ) : 0;

// مانده بدهی اقساط جاری وام‌ها (در صورت فعال بودن سامانه اعتباری)
$remaining_debt = floatval( $wpdb->get_var( $wpdb->prepare( "
	SELECT SUM(i.amount) 
	FROM {$inst_table} i 
	JOIN {$loans_table} l ON i.loan_id = l.id 
	WHERE l.user_id = %d AND i.status = 'pending'
", $user_id ) ) );

// رده سنی فرزند
$saved_group = get_user_meta( $user_id, 'fms_age_group', true );
$role_type   = ( $saved_group === 'teen' ) ? 'teen' : 'kid';

// تنظیمات نرخ برابری ریالی
$rate = floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) );
$unit = get_option( 'fms_point_currency_unit', 'تومان' );

// دریافت تنظیمات پویای سطوح تعیین‌شده توسط والدین
$levels_data = FMS_Admin::get_levels_settings();

// استخراج سطح ذخیره‌شده و امتیاز کل تاریخی (سکه + شایستگی XP)
$stored_level  = $wallet ? max( 1, intval( $wallet->level ) ) : 1;
$reputation_xp = ( $wallet && isset( $wallet->reputation_xp ) ) ? intval( $wallet->reputation_xp ) : 0;
$all_time_pts  = $total_earned + $reputation_xp;

// محاسبه استحقاق صعود جدید بر اساس آستانه امتیازات و استمرار
$calculated_level = 1;
if ( ! empty( $levels_data ) && is_array( $levels_data ) ) {
	$rev_levels = $levels_data;
	krsort( $rev_levels );
	foreach ( $rev_levels as $lvl_num => $lvl_info ) {
		$min_pts    = isset( $lvl_info['min_points'] ) ? floatval( $lvl_info['min_points'] ) : 0;
		$min_streak = isset( $lvl_info['min_streak'] ) ? intval( $lvl_info['min_streak'] ) : 0;

		if ( $all_time_pts >= $min_pts && $streak >= $min_streak ) {
			$calculated_level = intval( $lvl_num );
			break;
		}
	}
}

// اعمال قاعده صلب کف محفوظ دستاورد: سطح هرگز کاهش نمی‌یابد
$final_level = max( $stored_level, $calculated_level );

// به‌روزرسانی در دیتابیس منحصراً در صورت ارتقای واقعی به سطح بالاتر
if ( $wallet && $final_level > intval( $wallet->level ) ) {
	$wpdb->update( $wallets_table, array( 'level' => $final_level ), array( 'user_id' => $user_id ) );
}

$calculated_level = $final_level;

$curr_level_cfg = isset( $levels_data[ $calculated_level ] ) ? $levels_data[ $calculated_level ] : ( isset( $levels_data[1] ) ? $levels_data[1] : array() );
$next_level_cfg = isset( $levels_data[ $calculated_level + 1 ] ) ? $levels_data[ $calculated_level + 1 ] : null;

$reputation_xp = ( $wallet && isset( $wallet->reputation_xp ) ) ? intval( $wallet->reputation_xp ) : 0;

// استخراج اطلاعات هویتی کودک و نوجوان متناسب با جدول ۱۱ سطحی
$kid_meta = isset( $curr_level_cfg['kid'] ) ? $curr_level_cfg['kid'] : array(
	'title'       => 'یار خانه (پله ۱)',
	'badge_icon'  => '🌱',
	'storyline'   => 'با مهربانی دست به کار شدی؛ خانه از تلاشت شاداب شد!',
	'theme_color' => '#10b981'
);

$teen_meta = isset( $curr_level_cfg['teen'] ) ? $curr_level_cfg['teen'] : array(
	'title'       => 'همیار (پله ۱)',
	'badge_icon'  => '🚀',
	'storyline'   => 'قدم اول در استقلال، انجام تعهدات کوچک روزمره است.',
	'theme_color' => '#0284c7'
);

$discount_percent = isset( $curr_level_cfg['discount_percent'] ) ? intval( $curr_level_cfg['discount_percent'] ) : 0;

// محاسبات درصدی نوارهای پیشرفت سه‌گانه
$target_points = $next_level_cfg ? floatval( $next_level_cfg['min_points'] ) : max( 1, $total_earned );
$target_streak = $next_level_cfg ? intval( $next_level_cfg['min_streak'] ) : max( 1, $streak );
$target_xp     = $next_level_cfg ? max( 50, intval( $target_points * 0.4 ) ) : max( 1, $reputation_xp );

$pts_pct    = min( 100, round( ( $total_earned / max( 1, $target_points ) ) * 100 ) );
$streak_pct = min( 100, round( ( $streak / max( 1, $target_streak ) ) * 100 ) );
$xp_pct     = min( 100, round( ( $reputation_xp / max( 1, $target_xp ) ) * 100 ) );

// تعیین رنگ تم اصلی بر اساس رده سنی کاربر
$active_theme_color = ( $role_type === 'kid' ) ? $kid_meta['theme_color'] : $teen_meta['theme_color'];

// مورد ۲۸: فیلترها و صفحه‌بندی ۲۰ تایی تاریخچه تراکنش‌ها
$filter_type = isset( $_GET['tx_type'] ) ? sanitize_text_field( $_GET['tx_type'] ) : '';

$where_clauses = array( $wpdb->prepare( "t.user_id = %d", $user_id ) );
if ( ! empty( $filter_type ) ) {
	$where_clauses[] = $wpdb->prepare( "t.type = %s", $filter_type );
}
$where_sql = implode( " AND ", $where_clauses );

$per_page     = 20;
$current_page = isset( $_GET['cw_paged'] ) ? max( 1, intval( $_GET['cw_paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$total_tx = $wpdb->get_var( "SELECT COUNT(id) FROM {$transactions_table} t WHERE {$where_sql}" );
$total_pages = ceil( $total_tx / $per_page );

$transactions = $wpdb->get_results( $wpdb->prepare( "
	SELECT t.* 
	FROM {$transactions_table} t 
	WHERE {$where_sql} 
	ORDER BY t.id DESC 
	LIMIT %d OFFSET %d
", $per_page, $offset ) );

// بررسی وجود درخواست نقد کردن در انتظار
$pending_cashout = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$cashouts_table} WHERE user_id = %d AND status = 'pending' ORDER BY id DESC LIMIT 1", $user_id ) );
?>

<div style="display:flex; flex-direction:column; gap:20px;">

	<!-- پیام‌های سیستم همراه با دکمه بستن و ناپدید شدن خودکار -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'cashout_requested' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background:#ecfdf5; color:#065f46; border-right:4px solid #10b981; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold; display:flex; justify-content:space-between; align-items:center;">
				<span>درخواست تبدیل امتیاز به پول نقد با موفقیت ارسال شد و در انتظار تایید والدین است.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#065f46; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'insufficient_balance' ) : ?>
			<div style="background:#fef2f2; color:#dc2626; border-right:4px solid #ef4444; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold; display:flex; justify-content:space-between; align-items:center;">
				<span>موجودی امتیاز شما برای این درخواست کافی نیست!</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#dc2626; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php endif; ?>
	<?php endif; ?>

<!-- تزریق لهجه تم متناسب با رنگ سطح جاری کاربر -->
	<style>
		.fms-app-viewport {
			--fms-level-primary: <?php echo esc_attr( $active_theme_color ); ?> !important;
		}
		.fms-tabs-nav .fms-tab-btn.active {
			border-bottom-color: <?php echo esc_attr( $active_theme_color ); ?> !important;
			color: <?php echo esc_attr( $active_theme_color ); ?> !important;
		}
		.fms-brand-icon {
			background: <?php echo esc_attr( $active_theme_color ); ?> !important;
		}
	</style>

	<!-- هدر کیف پول، آیکون‌های گنج/الماس، و سطح کاربری با نوار پیشرفت پویا (نسخه ۱.۲) -->
	<?php if ( $role_type === 'kid' ) : ?>
<!-- کارت گنجینه کودک منطبق بر جدول ۱۱ سطحی -->
		<?php 
		$kid_badge_val = isset( $kid_meta['badge_icon'] ) ? trim( $kid_meta['badge_icon'] ) : '🌱';
		$is_kid_badge_img = ! empty( $kid_badge_val ) && (
			filter_var( $kid_badge_val, FILTER_VALIDATE_URL ) ||
			strpos( $kid_badge_val, 'fms_serve_media' ) !== false ||
			strpos( $kid_badge_val, 'http' ) === 0 ||
			preg_match( '/\.(jpg|jpeg|png|webp|gif|svg)$/i', parse_url( $kid_badge_val, PHP_URL_PATH ) )
		);
		?>
		<div style="background: #ffffff; border: 2px solid <?php echo esc_attr( $kid_meta['theme_color'] ); ?>; border-radius: 20px; padding: 20px; box-shadow: 0 8px 20px rgba(0,0,0,0.06);">
			<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
				<div style="display:flex; align-items:center; gap:12px;">
					<div style="width:50px; height:50px; border-radius:14px; background:<?php echo esc_attr( $kid_meta['theme_color'] ); ?>22; border:2px solid <?php echo esc_attr( $kid_meta['theme_color'] ); ?>; display:flex; align-items:center; justify-content:center; font-size:26px; overflow:hidden; flex-shrink:0;">
						<?php if ( $is_kid_badge_img ) : ?>
							<img src="<?php echo esc_url( $kid_badge_val ); ?>" referrerpolicy="no-referrer" alt="<?php echo esc_attr( $kid_meta['title'] ); ?>" style="width:100%; height:100%; object-fit:cover;">
						<?php else : ?>
							<?php echo esc_html( $kid_badge_val ); ?>
						<?php endif; ?>
					</div>
					<div>
						<h2 style="margin:0; color:#1e293b; font-size:17px; font-weight:bold;">
							گنجینه من • <?php echo esc_html( $kid_meta['title'] ); ?>
						</h2>
						<?php if ( ! empty( $kid_meta['storyline'] ) ) : ?>
							<div style="font-size:12px; color:#64748b; margin-top:3px;">
								«<?php echo esc_html( $kid_meta['storyline'] ); ?>»
							</div>
						<?php endif; ?>
					</div>
				</div>

				<div style="display:flex; gap:6px; align-items:center;">
					<span style="background:<?php echo esc_attr( $kid_meta['theme_color'] ); ?>; color:#fff; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:bold;">
						سطح <?php echo intval( $calculated_level ); ?>
					</span>
					<?php if ( $discount_percent > 0 ) : ?>
						<span style="background:#ecfdf5; color:#065f46; border:1px solid #10b981; padding:3px 8px; border-radius:12px; font-size:11px; font-weight:bold;">
							🎁 <?php echo intval( $discount_percent ); ?>٪ تخفیف
						</span>
					<?php endif; ?>
				</div>
			</div>

<!-- شبکه ویجت‌های جامع ۸ شاخصه گنجینه کودک (اقدام CHLD-04 v1.3.0) -->
			<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:10px; margin-bottom:15px;">
				<!-- ۱. موجودی نقد آزاد -->
				<div style="background:#f8fafc; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid #e2e8f0;">
					<div style="font-size:22px;">🪙</div>
					<div style="font-size:11px; color:#64748b; margin-top:2px;">موجودی آزاد</div>
					<strong style="font-size:16px; color:#15803d; display:block;"><?php echo number_format( $balance ); ?> سکه</strong>
					<small style="font-size:10px; color:#94a3b8;"><?php echo number_format( $balance * $rate ); ?> <?php echo esc_html( $unit ); ?></small>
				</div>

				<!-- ۲. کل درآمد انباشته -->
				<div style="background:#f8fafc; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid #e2e8f0;">
					<div style="font-size:22px;">💰</div>
					<div style="font-size:11px; color:#64748b; margin-top:2px;">کل درآمد انباشته</div>
					<strong style="font-size:16px; color:#0f172a; display:block;"><?php echo number_format( $total_earned ); ?></strong>
					<small style="font-size:10px; color:#94a3b8;">مبنای پیشرفت سطح</small>
				</div>

				<!-- ۳. اعتبار شایستگی XP -->
				<div style="background:#f8fafc; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid #e2e8f0;">
					<div style="font-size:22px;">⭐</div>
					<div style="font-size:11px; color:#64748b; margin-top:2px;">اعتبار شایستگی</div>
					<strong style="font-size:16px; color:#2563eb; display:block;"><?php echo number_format( $reputation_xp ); ?> XP</strong>
					<small style="font-size:10px; color:#94a3b8;">پشتکار و تکالیف</small>
				</div>

				<!-- ۴. استمرار فعال -->
				<div style="background:#f8fafc; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid #e2e8f0;">
					<div style="font-size:22px;">🔥</div>
					<div style="font-size:11px; color:#64748b; margin-top:2px;">استمرار متوالی</div>
					<strong style="font-size:16px; color:#b45309; display:block;"><?php echo intval( $streak ); ?> روز</strong>
					<small style="font-size:10px; color:#94a3b8;">زنجیره فعال</small>
				</div>

				<!-- ۵. سپرهای انجماد -->
				<div style="background:#f8fafc; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid #e2e8f0;">
					<div style="font-size:22px;">🛡️</div>
					<div style="font-size:11px; color:#64748b; margin-top:2px;">سپرهای نجات</div>
					<strong style="font-size:16px; color:#0284c7; display:block;"><?php echo intval( $streak_freezes ); ?> عدد</strong>
					<small style="font-size:10px; color:#94a3b8;">محافظت از زنجیره</small>
				</div>

				<!-- ۶. کف محفوظ استمرار -->
				<div style="background:#f8fafc; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid #e2e8f0;">
					<div style="font-size:22px;">⚓</div>
					<div style="font-size:11px; color:#64748b; margin-top:2px;">کف محفوظ استمرار</div>
					<strong style="font-size:16px; color:#475569; display:block;"><?php echo intval( $streak_floor ); ?> روز</strong>
					<small style="font-size:10px; color:#94a3b8;">حداقل تضمین‌شده</small>
				</div>

				<!-- ۷. درصد تخفیف فروشگاه -->
				<div style="background:#f8fafc; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid #e2e8f0;">
					<div style="font-size:22px;">🎁</div>
					<div style="font-size:11px; color:#64748b; margin-top:2px;">تخفیف جوایز</div>
					<strong style="font-size:16px; color:#16a34a; display:block;"><?php echo intval( $discount_percent ); ?>٪</strong>
					<small style="font-size:10px; color:#94a3b8;">امتیاز سطح جاری</small>
				</div>

				<!-- ۸. بدهی جاری اقساط -->
				<div style="background:<?php echo $remaining_debt > 0 ? '#fff1f2' : '#f8fafc'; ?>; padding:12px 10px; border-radius:12px; text-align:center; border:1px solid <?php echo $remaining_debt > 0 ? '#fecdd3' : '#e2e8f0'; ?>;">
					<div style="font-size:22px;">💳</div>
					<div style="font-size:11px; color:<?php echo $remaining_debt > 0 ? '#9f1239' : '#64748b'; ?>; margin-top:2px;">تعهد اقساط باز</div>
					<strong style="font-size:16px; color:<?php echo $remaining_debt > 0 ? '#e11d48' : '#10b981'; ?>; display:block;"><?php echo number_format( $remaining_debt ); ?></strong>
					<small style="font-size:10px; color:<?php echo $remaining_debt > 0 ? '#be123c' : '#94a3b8'; ?>;"><?php echo $remaining_debt > 0 ? 'در حال بازپرداخت' : 'تسویه کامل'; ?></small>
				</div>
			</div>

			<!-- نوارهای پیشرفت سه‌گانه تا سطح بعدی کودک -->
			<div style="background:#f8fafc; border-radius:12px; padding:12px; border:1px solid #e2e8f0;">
				<div style="font-size:11px; font-weight:bold; color:#475569; margin-bottom:8px;">
					<?php echo $next_level_cfg ? '🎯 مسیر ارتقا به سطح ' . ( $calculated_level + 1 ) . ' :' : '🏆 شما در بالاترین قله افتخار هستید!'; ?>
				</div>

				<div style="display:flex; flex-direction:column; gap:8px;">
					<div>
						<div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:2px; color:#334155;">
							<span>امتیاز کل کسب‌شده:</span>
							<strong><?php echo number_format( $total_earned ); ?> از <?php echo number_format( $target_points ); ?></strong>
						</div>
						<div style="background:#e2e8f0; height:7px; border-radius:10px; overflow:hidden;">
							<div style="background:#f59e0b; width:<?php echo $pts_pct; ?>%; height:100%; border-radius:10px;"></div>
						</div>
					</div>

					<div>
						<div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:2px; color:#334155;">
							<span>اعتبار شایستگی و درسی (XP):</span>
							<strong><?php echo number_format( $reputation_xp ); ?> از <?php echo number_format( $target_xp ); ?></strong>
						</div>
						<div style="background:#e2e8f0; height:7px; border-radius:10px; overflow:hidden;">
							<div style="background:#3b82f6; width:<?php echo $xp_pct; ?>%; height:100%; border-radius:10px;"></div>
						</div>
					</div>

					<div>
						<div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:2px; color:#334155;">
							<span>روزهای استمرار متوالی:</span>
							<strong><?php echo intval( $streak ); ?> از <?php echo intval( $target_streak ); ?> روز</strong>
						</div>
						<div style="background:#e2e8f0; height:7px; border-radius:10px; overflow:hidden;">
							<div style="background:#ef4444; width:<?php echo $streak_pct; ?>%; height:100%; border-radius:10px;"></div>
						</div>
					</div>
				</div>
			</div>
		</div>

<?php else : ?>
		<!-- کارت نئوبانک نوجوان یکدست با رنگ سطح -->
		<?php 
		$teen_badge_val = isset( $teen_meta['badge_icon'] ) ? trim( $teen_meta['badge_icon'] ) : '🚀';
		$is_teen_badge_img = ! empty( $teen_badge_val ) && (
			filter_var( $teen_badge_val, FILTER_VALIDATE_URL ) ||
			strpos( $teen_badge_val, 'fms_serve_media' ) !== false ||
			strpos( $teen_badge_val, 'http' ) === 0 ||
			preg_match( '/\.(jpg|jpeg|png|webp|gif|svg)$/i', parse_url( $teen_badge_val, PHP_URL_PATH ) )
		);
		?>
<div style="background: #0f172a; color:#fff; border-radius:18px; padding:22px; box-shadow:0 8px 20px rgba(15,23,42,0.2); border:2px solid <?php echo esc_attr( $teen_meta['theme_color'] ); ?>; box-sizing:border-box; margin-bottom:20px;">
			
			<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px; flex-wrap:wrap; gap:8px;">
				<div style="display:flex; align-items:center; gap:10px;">
					<div style="width:46px; height:46px; border-radius:12px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:26px; overflow:hidden; flex-shrink:0;">
						<?php if ( $is_teen_badge_img ) : ?>
							<img src="<?php echo esc_url( $teen_badge_val ); ?>" referrerpolicy="no-referrer" alt="<?php echo esc_attr( $teen_meta['title'] ); ?>" style="width:100%; height:100%; object-fit:cover;">
						<?php else : ?>
							<?php echo esc_html( $teen_badge_val ); ?>
						<?php endif; ?>
					</div>
					<div>
						<div style="font-size:11px; color:#94a3b8; text-transform:uppercase; letter-spacing:1px;">نئوبانک نوجوان • خانه ما</div>
						<h3 style="margin:2px 0 0 0; font-size:16px; color:#f8fafc; font-weight:bold;"><?php echo esc_html( $teen_meta['title'] ); ?></h3>
					</div>
				</div>

				<div style="display:flex; gap:6px; align-items:center;">
					<span style="background:<?php echo esc_attr( $teen_meta['theme_color'] ); ?>; color:#fff; padding:3px 10px; border-radius:14px; font-size:11px; font-weight:bold;">
						سطح <?php echo intval( $calculated_level ); ?>
					</span>
					<?php if ( $discount_percent > 0 ) : ?>
						<span style="background:rgba(255,255,255,0.15); color:#6ee7b7; padding:3px 8px; border-radius:12px; font-size:10px; font-weight:bold;">
							🎁 <?php echo intval( $discount_percent ); ?>٪ تخفیف
						</span>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( ! empty( $teen_meta['storyline'] ) ) : ?>
				<div style="background:rgba(255,255,255,0.06); border-radius:8px; padding:8px 12px; font-size:11px; color:#cbd5e1; margin-bottom:14px; line-height:1.5; border-right:3px solid <?php echo esc_attr( $teen_meta['theme_color'] ); ?>;">
					💬 «<?php echo esc_html( $teen_meta['storyline'] ); ?>»
				</div>
			<?php endif; ?>

			<!-- شبکه مدرن ۸ شاخصه نئوبانک نوجوان (اقدام CHLD-04 v1.3.0) -->
			<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:10px; margin-bottom:16px;">
				<div style="background:rgba(255,255,255,0.06); padding:10px 12px; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
					<div style="font-size:10px; color:#94a3b8;">🪙 نقد آزاد</div>
					<div style="font-size:16px; font-weight:bold; color:#4ade80; margin-top:2px;"><?php echo number_format( $balance ); ?></div>
					<div style="font-size:10px; color:#cbd5e1;"><?php echo number_format( $balance * $rate ); ?> <?php echo esc_html( $unit ); ?></div>
				</div>

				<div style="background:rgba(255,255,255,0.06); padding:10px 12px; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
					<div style="font-size:10px; color:#94a3b8;">💰 درآمد کل</div>
					<div style="font-size:16px; font-weight:bold; color:#f8fafc; margin-top:2px;"><?php echo number_format( $total_earned ); ?></div>
					<div style="font-size:10px; color:#94a3b8;">انباشته تاریخی</div>
				</div>

				<div style="background:rgba(255,255,255,0.06); padding:10px 12px; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
					<div style="font-size:10px; color:#94a3b8;">⭐ اعتبار XP</div>
					<div style="font-size:16px; font-weight:bold; color:#38bdf8; margin-top:2px;"><?php echo number_format( $reputation_xp ); ?></div>
					<div style="font-size:10px; color:#94a3b8;">شایستگی فردی</div>
				</div>

				<div style="background:rgba(255,255,255,0.06); padding:10px 12px; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
					<div style="font-size:10px; color:#94a3b8;">🔥 استمرار</div>
					<div style="font-size:16px; font-weight:bold; color:#fbbf24; margin-top:2px;"><?php echo intval( $streak ); ?> روز</div>
					<div style="font-size:10px; color:#94a3b8;">زنجیره انضباط</div>
				</div>

				<div style="background:rgba(255,255,255,0.06); padding:10px 12px; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
					<div style="font-size:10px; color:#94a3b8;">🛡️ سپرهای فعال</div>
					<div style="font-size:16px; font-weight:bold; color:#a5b4fc; margin-top:2px;"><?php echo intval( $streak_freezes ); ?> سپر</div>
					<div style="font-size:10px; color:#94a3b8;">انجماد اضطراری</div>
				</div>

				<div style="background:rgba(255,255,255,0.06); padding:10px 12px; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
					<div style="font-size:10px; color:#94a3b8;">⚓ کف محفوظ</div>
					<div style="font-size:16px; font-weight:bold; color:#e2e8f0; margin-top:2px;"><?php echo intval( $streak_floor ); ?> روز</div>
					<div style="font-size:10px; color:#94a3b8;">تضمین حداقل</div>
				</div>

				<div style="background:rgba(255,255,255,0.06); padding:10px 12px; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
					<div style="font-size:10px; color:#94a3b8;">🎁 تخفیف فروشگاه</div>
					<div style="font-size:16px; font-weight:bold; color:#4ade80; margin-top:2px;"><?php echo intval( $discount_percent ); ?>٪</div>
					<div style="font-size:10px; color:#94a3b8;">رتبه اعتباری</div>
				</div>

				<div style="background:<?php echo $remaining_debt > 0 ? 'rgba(239,68,68,0.15)' : 'rgba(255,255,255,0.06)'; ?>; padding:10px 12px; border-radius:10px; border:1px solid <?php echo $remaining_debt > 0 ? 'rgba(239,68,68,0.3)' : 'rgba(255,255,255,0.08)'; ?>;">
					<div style="font-size:10px; color:<?php echo $remaining_debt > 0 ? '#fca5a5' : '#94a3b8'; ?>;">💳 تعهد اقساط باز</div>
					<div style="font-size:16px; font-weight:bold; color:<?php echo $remaining_debt > 0 ? '#f87171' : '#4ade80'; ?>; margin-top:2px;"><?php echo number_format( $remaining_debt ); ?></div>
					<div style="font-size:10px; color:<?php echo $remaining_debt > 0 ? '#fca5a5' : '#94a3b8'; ?>;"><?php echo $remaining_debt > 0 ? 'قانون تنفس مالی' : 'فاقد بدهی'; ?></div>
				</div>
			</div>

			<!-- نوارهای پیشرفت سه‌گانه مینی‌مال نئوبانک (درون خود کادر تیره) -->
			<div style="border-top:1px dashed rgba(255,255,255,0.15); padding-top:12px;">
				<div style="display:flex; justify-content:space-between; font-size:11px; color:#94a3b8; margin-bottom:6px;">
					<span>پیشرفت تا ارتقای رتبه اعتباری بعدی:</span>
					<span style="font-weight:bold; color:#f8fafc;"><?php echo $next_level_cfg ? 'سطح ' . ( $calculated_level + 1 ) : 'بالاترین رتبه'; ?></span>
				</div>

				<div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px;">
					<div>
						<div style="display:flex; justify-content:space-between; font-size:10px; color:#cbd5e1; margin-bottom:2px;">
							<span>امتیاز کل</span>
							<span><?php echo $pts_pct; ?>%</span>
						</div>
						<div style="background:rgba(255,255,255,0.15); height:6px; border-radius:6px; overflow:hidden;">
							<div style="background:#4ade80; width:<?php echo $pts_pct; ?>%; height:100%;"></div>
						</div>
					</div>
					<div>
						<div style="display:flex; justify-content:space-between; font-size:10px; color:#cbd5e1; margin-bottom:2px;">
							<span>شایستگی XP</span>
							<span><?php echo $xp_pct; ?>%</span>
						</div>
						<div style="background:rgba(255,255,255,0.15); height:6px; border-radius:6px; overflow:hidden;">
							<div style="background:#38bdf8; width:<?php echo $xp_pct; ?>%; height:100%;"></div>
						</div>
					</div>
					<div>
						<div style="display:flex; justify-content:space-between; font-size:10px; color:#cbd5e1; margin-bottom:2px;">
							<span>استمرار</span>
							<span><?php echo $streak_pct; ?>%</span>
						</div>
						<div style="background:rgba(255,255,255,0.15); height:6px; border-radius:6px; overflow:hidden;">
							<div style="background:#fbbf24; width:<?php echo $streak_pct; ?>%; height:100%;"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<!-- فرم درخواست تبدیل امتیاز به پول نقد (مورد ۲۷) با تثبیت قطعی سربرگ -->
	<div style="background:#fff; border-radius:14px; padding:18px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
		<h3 style="margin-top:0; color:#0f172a; font-size:15px; border-bottom:2px solid #f1f5f9; padding-bottom:8px; margin-bottom:12px; display:flex; align-items:center; gap:6px;">
			<span>💵</span> <span>درخواست نقد کردن امتیاز (تبدیل به <?php echo esc_html( $unit ); ?>)</span>
		</h3>

		<?php if ( $pending_cashout ) : ?>
			<div style="background:#fffbeb; border:1px solid #fde68a; color:#92400e; padding:12px; border-radius:8px; font-size:13px;">
				⏳ شما یک درخواست معلق برای تبدیل <strong><?php echo floatval( $pending_cashout->points_requested ); ?> امتیاز</strong> ثبت کرده‌اید که در حال بررسی توسط والدین است.
			</div>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex; flex-direction:column; gap:10px;">
				<input type="hidden" name="action" value="fms_request_cashout">
				<input type="hidden" name="active_tab" value="tab-child-wallet">
				<input type="hidden" name="redirect_url" value="<?php echo esc_attr( add_query_arg( 'active_tab', 'tab-child-wallet', $current_url ) ); ?>">
				<?php wp_nonce_field( 'fms_req_cashout_action', 'fms_req_cashout_nonce' ); ?>

				<div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
					<div style="flex:1; min-width:180px;">
						<input type="number" name="points_to_cashout" required min="1" max="<?php echo max(1, floor($balance)); ?>" placeholder="چند امتیاز می‌خواهی نقد کنی؟" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; box-sizing:border-box;">
					</div>
					<div>
						<button type="submit" style="background:#10b981; color:#fff; border:none; padding:11px 20px; border-radius:8px; font-size:13px; font-weight:bold; cursor:pointer;" <?php echo $balance < 1 ? 'disabled' : ''; ?>>
							ارسال درخواست برای والدین
						</button>
					</div>
				</div>
				<small style="color:#64748b; font-size:11px;">نرخ تبدیل: هر ۱ امتیاز = <?php echo number_format($rate); ?> <?php echo esc_html($unit); ?></small>
			</form>
		<?php endif; ?>
	</div>

	<!-- باکس تاریخچه تراکنش‌های فرزند با فیلتر و صفحه‌بندی ۲۰ تایی (مورد ۲۸) -->
	<div style="background:#fff; border-radius:14px; padding:18px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
		<h3 style="margin-top:0; color:#0f172a; font-size:15px; border-bottom:2px solid #f1f5f9; padding-bottom:8px; margin-bottom:12px;">
			📜 ریز تراکنش‌ها و تاریخچه کیف پول
		</h3>

		<!-- فیلتر کشویی تراکنش‌ها با حفظ سربرگ فعال -->
		<form method="get" action="" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:15px; background:#f8fafc; padding:8px 12px; border-radius:8px; border:1px solid #e2e8f0;">
			<input type="hidden" name="active_tab" value="tab-child-wallet">

			<label style="font-size:12px; font-weight:bold; color:#475569;">فیلتر بر اساس نوع:</label>
<select name="tx_type" style="padding:6px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
				<option value="">همه تراکنش‌ها</option>
				<option value="earn" <?php selected( $filter_type, 'earn' ); ?>>پاداش کارهای انجام‌شده</option>
				<option value="parent_gift" <?php selected( $filter_type, 'parent_gift' ); ?>>🎁 هدیه تشویقی والد</option>
				<option value="spend" <?php selected( $filter_type, 'spend' ); ?>>خریدهای فروشگاه</option>
				<option value="cashout" <?php selected( $filter_type, 'cashout' ); ?>>تبدیل به پول نقد (تسویه)</option>
				<option value="p2p_send" <?php selected( $filter_type, 'p2p_send' ); ?>>انتقال امتیاز به دیگران</option>
				<option value="p2p_receive" <?php selected( $filter_type, 'p2p_receive' ); ?>>دریافت امتیاز از دیگران</option>
				<option value="loan_get" <?php selected( $filter_type, 'loan_get' ); ?>>دریافت وام</option>
				<option value="loan_pay" <?php selected( $filter_type, 'loan_pay' ); ?>>بازپرداخت قسط وام</option>
			</select>

			<button type="submit" style="background:#475569; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer;">
				اعمال فیلتر
			</button>
		</form>

		<?php if ( empty( $transactions ) ) : ?>
			<p style="color:#94a3b8; font-size:12px; text-align:center; padding:15px;">هیچ تراکنشی یافت نشد.</p>
		<?php else : ?>
			<div style="display:flex; flex-direction:column; gap:8px;">
<?php 
				$type_titles = array(
					'earn'        => 'درآمد کارها',
					'parent_gift' => '🎁 هدیه تشویقی والد',
					'spend'       => 'خرید',
					'cashout'     => 'تسویه',
					'p2p_send'    => 'انتقال(-)',
					'p2p_receive' => 'دریافت(+)',
					'loan_get'    => 'وام(+)',
					'loan_pay'    => 'قسط(-)'
				);
				foreach ( $transactions as $tx ) : 
					$is_plus = $tx->amount > 0;
					$badge_bg = ( 'parent_gift' === $tx->type ) ? '#fef3c7' : '#e2e8f0';
					$badge_color = ( 'parent_gift' === $tx->type ) ? '#92400e' : '#334155';
				?>
					<div style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; background:#f8fafc; border-radius:8px; border:1px solid #e2e8f0; font-size:12px;">
						<div>
							<span style="background:<?php echo $badge_bg; ?>; color:<?php echo $badge_color; ?>; padding:2px 6px; border-radius:4px; font-size:10px; margin-left:6px; font-weight:bold;">
								<?php echo esc_html( isset( $type_titles[$tx->type] ) ? $type_titles[$tx->type] : $tx->type ); ?>
							</span>
							<strong style="color:#1e293b;"><?php echo esc_html( $tx->description ); ?></strong>
							<div style="color:#94a3b8; font-size:10px; margin-top:2px;"><?php echo esc_html( wp_date( 'Y/m/d H:i', strtotime( $tx->created_at ) ) ); ?></div>
						</div>
						<div style="font-weight:bold; font-size:13px; color:<?php echo $is_plus ? '#16a34a' : '#dc2626'; ?>; direction:ltr;">
							<?php echo ( $is_plus ? '+' : '' ) . floatval( $tx->amount ); ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- ناوبری صفحه‌بندی ۲۰ تایی -->
			<?php if ( $total_pages > 1 ) : ?>
				<div style="display:flex; justify-content:center; gap:5px; margin-top:15px;">
					<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'cw_paged' => $p, 'tx_type' => $filter_type, 'active_tab' => 'tab-child-wallet' ) ) ); ?>" style="padding:6px 12px; border-radius:6px; font-size:12px; text-decoration:none; font-weight:bold; background:<?php echo ( $p === $current_page ) ? '#2563eb' : '#f1f5f9'; ?>; color:<?php echo ( $p === $current_page ) ? '#fff' : '#475569'; ?>;">
							<?php echo $p; ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

</div>