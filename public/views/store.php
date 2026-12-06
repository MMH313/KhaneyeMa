<?php
/**
 * رابط کاربری مدرن فروشگاه جوایز (برای استفاده فرزندان)
 * بندهای ۲۹ تا ۳۲ چک‌لیست نهایی نسخه ۱.۰
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$user_id            = get_current_user_id();
$wallets_table      = $wpdb->prefix . 'fms_wallets';
$rewards_table      = $wpdb->prefix . 'fms_rewards';
$purchases_table    = $wpdb->prefix . 'fms_purchases';
$goals_table        = $wpdb->prefix . 'fms_reward_goals';
$transactions_table = $wpdb->prefix . 'fms_transactions';
$current_url        = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";
$current_time    = current_time('mysql');

// واکشی هدف فعال پس‌انداز خرد فرزند (Wishlist Goal v1.4.2)
$active_goal = null;
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$goals_table}'" ) === $goals_table ) {
	$active_goal = $wpdb->get_row( $wpdb->prepare( "
		SELECT g.*, COALESCE(r.title, 'پاداش هدف') AS title, r.icon, r.description 
		FROM {$goals_table} g 
		LEFT JOIN {$rewards_table} r ON g.reward_id = r.id 
		WHERE g.user_id = %d AND g.status = 'in_progress' 
		ORDER BY g.id DESC LIMIT 1
	", $user_id ) );
}

// دریافت موجودی کیف پول فرزند و تخفیف سطح پویا (نسخه ۱.۲)
$wallet       = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
$balance      = $wallet ? floatval( $wallet->balance ) : 0;
$user_level   = $wallet ? intval( $wallet->level ) : 1;
$discount_pct = 0;

$levels_settings = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_levels_settings' )
	? FMS_Admin::get_levels_settings()
	: (array) get_option( 'fms_levels_settings', array() );

if ( ! empty( $levels_settings ) && isset( $levels_settings[ $user_level ]['discount_percent'] ) ) {
	$discount_pct = intval( $levels_settings[ $user_level ]['discount_percent'] );
} elseif ( ! empty( $levels_settings ) && isset( $levels_settings[ $user_level ]['discount'] ) ) {
	$discount_pct = intval( $levels_settings[ $user_level ]['discount'] );
} else {
	$discount_pct = min( ( $user_level - 1 ) * 5, 50 );
}

// بررسی وجود کوپن فعال جعبه شانس (اقدام GAME-03 و BUG-01)
$coupon_active   = (int) get_user_meta( $user_id, 'fms_mystery_coupon_active', true );
$coupon_discount = (int) get_user_meta( $user_id, 'fms_mystery_coupon_discount', true );
$total_discount_pct = $discount_pct;
if ( $coupon_active === 1 && $coupon_discount > 0 ) {
	$total_discount_pct = min( 60, $discount_pct + $coupon_discount );
}

// نشانی پایدار تب فروشگاه جهت جلوگیری از پرش سربرگ (BUG-02)
$target_store_url = add_query_arg( 'active_tab', 'tab-child-store', remove_query_arg( array( 'message', 'active_tab' ), $current_url ) );

// بررسی قفل دروازه‌ای (بند ۳۰)
$has_gateway_lock = FMS_Public::has_incomplete_citizenship_tasks( $user_id );

// واکشی استخر جوایز فعال گردونه شانس با سازگاری منعطف ستون‌ها (v1.4.2)
$mystery_table       = $wpdb->prefix . 'fms_mystery_prizes';
$active_wheel_prizes = array();
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$mystery_table}'" ) === $mystery_table ) {
	$raw_prizes = $wpdb->get_results( "SELECT * FROM {$mystery_table} WHERE is_active = 1 ORDER BY id ASC" );
	if ( ! empty( $raw_prizes ) ) {
		foreach ( $raw_prizes as $rp ) {
			$active_wheel_prizes[] = array(
				'id'    => (int) $rp->id,
				'title' => ! empty( $rp->title ) ? $rp->title : 'جایزه شگفت‌انگیز',
				'type'  => isset( $rp->type ) ? $rp->type : ( isset( $rp->prize_type ) ? $rp->prize_type : 'custom' ),
			);
		}
	}
}

// بررسی سقف مصرف روزانه گردونه شانس (حداکثر ۱ بار در هر شبانه‌روز)
$today_str      = current_time( 'Y-m-d' );
$rolled_today   = (int) $wpdb->get_var( $wpdb->prepare( "
	SELECT COUNT(id) FROM {$transactions_table} 
	WHERE user_id = %d 
	  AND type = 'spend' 
	  AND description LIKE %s 
	  AND DATE(created_at) = %s
", $user_id, '%جعبه شانس%', $today_str ) );
$wheel_cooldown = ( $rolled_today > 0 );

// دریافت جوایز فعال و مجاز برای این فرزند (هدفمندی پاداش‌ها WP-14.2.1)
$rewards = $wpdb->get_results( $wpdb->prepare( "
	SELECT * FROM {$rewards_table} 
	WHERE status IN ('active', 'funded')
	  AND (
	      target_users IS NULL 
	      OR target_users = '' 
	      OR FIND_IN_SET(%d, target_users) > 0
	  )
	ORDER BY id DESC
", $user_id ) );

// صفحه‌بندی ۲۰ تایی خریدهای انجام‌شده فرزند (اقدام BUG-02 v1.3.0)
$purchases_per_page = 20;
$current_p_page     = isset( $_GET['p_paged'] ) ? max( 1, intval( $_GET['p_paged'] ) ) : 1;
$purchases_offset   = ( $current_p_page - 1 ) * $purchases_per_page;

$total_purchases = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$purchases_table} WHERE user_id = %d", $user_id ) );
$total_p_pages   = ceil( $total_purchases / $purchases_per_page );

$my_purchases = $wpdb->get_results( $wpdb->prepare( "
	SELECT p.*, r.icon, r.description 
	FROM {$purchases_table} p 
	LEFT JOIN {$rewards_table} r ON p.reward_id = r.id 
	WHERE p.user_id = %d 
	ORDER BY p.id DESC 
	LIMIT %d OFFSET %d
", $user_id, $purchases_per_page, $purchases_offset ) );
?>

<div class="fms-store-container" style="direction: rtl; display: flex; flex-direction: column; gap: 25px;">
	
	<!-- هشدار قفل دروازه‌ای (بند ۳۰) -->
	<?php if ( $has_gateway_lock ) : ?>
		<div style="background: #fffbeb; color: #b45309; padding: 14px 18px; border-radius: 12px; font-weight: bold; text-align: center; border: 2px dashed #f59e0b; font-size: 14px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
			🔒 قفل موقت فروشگاه: قهرمان، کارهای شهروندی امروز هنوز تکمیل نشده‌اند! پس از انجام آنها، ویترین خرید فعال می‌شود.
		</div>
	<?php endif; ?>

	<!-- پیام‌های سیستم -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'purchased' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #ecfdf5; color: #065f46; padding: 12px 16px; border-radius: 10px; font-weight: bold; border-right: 4px solid #10b981; display:flex; justify-content:space-between; align-items:center;">
				<span>🎉 تبریک! خرید شما با موفقیت ثبت شد و در صف تحویل والدین قرار گرفت.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#065f46; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'contributed' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #ecfdf5; color: #065f46; padding: 12px 16px; border-radius: 10px; font-weight: bold; border-right: 4px solid #10b981; display:flex; justify-content:space-between; align-items:center;">
				<span>🤝 سهم شما در پاداش جمعی با موفقیت ثبت شد. دست مریزاد!</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#065f46; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'suggested' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #eff6ff; color: #1e40af; padding: 12px 16px; border-radius: 10px; font-weight: bold; border-right: 4px solid #3b82f6; display:flex; justify-content:space-between; align-items:center;">
				<span>💡 پیشنهاد جذاب شما برای قیمت‌گذاری به والدین ارسال شد.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#1e40af; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'delivery_confirmed' ) : ?>
			<div class="notice-success fms-auto-dismiss" style="background: #f0fdf4; color: #15803d; padding: 12px 16px; border-radius: 10px; font-weight: bold; border-right: 4px solid #22c55e; display:flex; justify-content:space-between; align-items:center;">
				<span>✅ تحویل جایزه تایید شد! امیدواریم حسابی بهت خوش بگذره.</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#15803d; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php elseif ( $_GET['message'] === 'insufficient_funds' ) : ?>
			<div style="background: #fef2f2; color: #991b1b; padding: 12px 16px; border-radius: 10px; font-weight: bold; border-right: 4px solid #ef4444; display:flex; justify-content:space-between; align-items:center;">
				<span>⚠️ موجودی امتیاز شما برای این عملیات کافی نیست!</span>
				<button type="button" onclick="this.parentElement.style.display='none';" style="background:none; border:none; color:#991b1b; cursor:pointer; font-size:18px;">×</button>
			</div>
		<?php endif; ?>
	<?php endif; ?>

<!-- هدر موجودی، تخفیف سطح و کوپن شانس (اقدام BUG-01) -->
	<div style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: #fff; padding: 20px; border-radius: 16px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2); flex-wrap: wrap; gap: 12px;">
		<div>
			<h2 style="margin: 0 0 5px 0; font-size: 18px; color: #fff;">🛒 ویترین پاداش‌های خانه ما</h2>
			<div style="font-size: 12px; opacity: 0.9; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
				<span>سطح شما: <strong>سطح <?php echo $user_level; ?></strong></span>
				<?php if ( $discount_pct > 0 ) : ?>
					<span style="background: rgba(255,255,255,0.25); padding: 2px 8px; border-radius: 6px; font-size: 11px;">
						🎉 <?php echo $discount_pct; ?>٪ تخفیف رتبه
					</span>
				<?php endif; ?>
				<?php if ( $coupon_active === 1 && $coupon_discount > 0 ) : ?>
					<span style="background: #facc15; color: #78350f; font-weight: bold; padding: 2px 8px; border-radius: 6px; font-size: 11px;">
						🎫 +<?php echo $coupon_discount; ?>٪ کوپن جعبه شانس
					</span>
				<?php endif; ?>
			</div>
		</div>
		<div style="text-align: left;">
			<div style="font-size: 12px; opacity: 0.85;">موجودی خرید</div>
			<div style="font-size: 24px; font-weight: bold;">
				<?php echo floatval( $balance ); ?> <span style="font-size: 13px; font-weight: normal;">سکه/امتیاز</span>
			</div>
		</div>
	</div>

<!-- ویجت اختصاصی خرید مستقیم سپر محافظ استمرار با بهای پویا و سقف نگهداری (اقدام GAME-02 v1.3.0) -->
	<?php 
	$economy_cfg       = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_economy_settings' ) ? FMS_Admin::get_economy_settings() : array();
	$freeze_price      = isset( $economy_cfg['freeze_price'] ) ? intval( $economy_cfg['freeze_price'] ) : 30;
	$current_freezes   = $wallet ? intval( $wallet->streak_freezes ) : 0;
	$is_shield_maxed   = ( $current_freezes >= 2 );
	$can_afford_freeze = ( $balance >= $freeze_price );
	// معافیت قطعی سپر محافظ از قفل کارهای شهروندی (SPEC-01 v1.4.2)
	$can_buy_freeze    = ( ! $is_shield_maxed && $can_afford_freeze );
	?>
	<div style="background: #ffffff; border: 2px solid #93c5fd; border-radius: 14px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; box-shadow: 0 2px 6px rgba(59,130,246,0.06);">
		<div style="display: flex; align-items: center; gap: 12px;">
			<span style="font-size: 32px;">🛡️</span>
			<div>
				<div style="display: flex; align-items: center; gap: 8px;">
					<strong style="color: #1e3a8a; font-size: 14px;">سپر محافظ استمرار (Streak Freeze)</strong>
					<span style="background: #eff6ff; color: #1d4ed8; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: bold;">
						موجودی شما: <?php echo $current_freezes; ?> از ۲
					</span>
				</div>
				<span style="font-size: 11px; color: #64748b; margin-top: 2px; display: block;">اگر یک روز فرصت نکردی کار انجام بدی، این سپر نمی‌گذارد زنجیره روزهایت قطع شود!</span>
			</div>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin: 0; display: flex; align-items: center; gap: 8px;">
			<input type="hidden" name="action" value="fms_buy_streak_freeze">
			<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_store_url ); ?>">
			<?php wp_nonce_field( 'fms_buy_freeze_action', 'fms_buy_freeze_nonce' ); ?>

			<span style="font-size: 13px; font-weight: bold; color: #0284c7;"><?php echo $freeze_price; ?> سکه</span>
			<?php if ( $is_shield_maxed ) : ?>
				<button type="button" disabled style="background: #e2e8f0; color: #94a3b8; border: none; padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: not-allowed;">
					سقف تکمیل (۲ عدد) 🔒
				</button>
			<?php else : ?>
				<button type="submit" <?php echo ( ! $can_buy_freeze ) ? 'disabled' : ''; ?> style="background: <?php echo $can_buy_freeze ? '#0284c7' : '#cbd5e1'; ?>; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: <?php echo $can_buy_freeze ? 'pointer' : 'not-allowed'; ?>;">
					خرید سپر 🛡️
				</button>
			<?php endif; ?>
		</form>
	</div>

	<!-- یگانه ویجت گردونه شانس تعاملی («شگفت‌زده‌ام کن!» v1.4.2) -->
	<?php 
		$can_open_wheel = ( ! $wheel_cooldown && ! $has_gateway_lock && $balance >= 5 && ! empty( $active_wheel_prizes ) );
	?>
	<div style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border: 2px solid #f59e0b; border-radius: 14px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.12);">
		<div style="display: flex; align-items: center; gap: 12px;">
			<span style="font-size: 34px;">🎰</span>
			<div>
				<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
					<strong style="color: #92400e; font-size: 14.5px;">گردونه شانس: «شگفت‌زده‌ام کن!»</strong>
					<span style="background: #fde68a; color: #78350f; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: bold; border: 1px solid #fcd34d;">
						هزینه ورودی: ۵ سکه
					</span>
					<?php if ( $wheel_cooldown ) : ?>
						<span style="background: #e2e8f0; color: #475569; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: bold;">
							⏳ فرصت امروز استفاده شده
						</span>
					<?php endif; ?>
				</div>
				<span style="font-size: 11.5px; color: #b45309; margin-top: 3px; display: block;">
					امکان برد سکه طلا، سپر محافظ استمرار یا یک پاداش ویژه خانوادگی!
				</span>
			</div>
		</div>

		<?php if ( $wheel_cooldown ) : ?>
			<button type="button" disabled style="background: #cbd5e1; color: #64748b; border: none; padding: 10px 18px; border-radius: 10px; font-size: 12px; font-weight: bold; cursor: not-allowed;">
				فردا برگرد! ⏳
			</button>
		<?php elseif ( $has_gateway_lock ) : ?>
			<button type="button" disabled title="ابتدا وظایف شهروندی فعال امروز را تکمیل کن" style="background: #e2e8f0; color: #94a3b8; border: 1px solid #cbd5e1; padding: 10px 18px; border-radius: 10px; font-size: 12px; font-weight: bold; cursor: not-allowed;">
				🔒 قفل کارهای امروز
			</button>
		<?php elseif ( empty( $active_wheel_prizes ) ) : ?>
			<button type="button" disabled style="background: #e2e8f0; color: #94a3b8; border: none; padding: 10px 18px; border-radius: 10px; font-size: 12px; font-weight: bold; cursor: not-allowed;">
				در انتظار جوایز والد 🎁
			</button>
		<?php else : ?>
			<button type="button" id="fms_btn_launch_wheel" onclick="fmsOpenWheelModal()" <?php echo ( $balance < 5 ) ? 'disabled' : ''; ?> style="background: <?php echo ( $balance >= 5 ) ? 'linear-gradient(135deg, #f59e0b, #d97706)' : '#cbd5e1'; ?>; color: #fff; border: none; padding: 10px 22px; border-radius: 10px; font-size: 13px; font-weight: 800; cursor: <?php echo ( $balance >= 5 ) ? 'pointer' : 'not-allowed'; ?>; box-shadow: 0 3px 8px rgba(217, 119, 6, 0.35);">
				ورود به گردونه 🎁
			</button>
		<?php endif; ?>
	</div>

	<!-- مخزن پنهان قالب مودال گردونه شانس (نسخه پالایش‌شده بدون متون اضافه) -->
	<div id="fms_fortune_wheel_template" style="display: none;">
		<div style="text-align: center; padding: 8px 4px;">
			<!-- کانتینر چرخنده Canvas به همراه نشانگر ثابت -->
			<div style="position: relative; width: 300px; height: 300px; margin: 10px auto 20px auto;">
				<!-- نشانگر ثابت بالا -->
				<div style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); z-index: 10; width: 0; height: 0; border-left: 14px solid transparent; border-right: 14px solid transparent; border-top: 24px solid #ef4444; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));"></div>
				
				<!-- بوم رسم گردونه -->
				<canvas id="fmsWheelCanvas" width="300" height="300" style="border-radius: 50%; box-shadow: 0 4px 14px rgba(0,0,0,0.15); border: 4px solid #ffffff; transform: rotate(0deg);"></canvas>
				
				<!-- دایره مرکزی -->
				<div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 44px; height: 44px; background: #ffffff; border: 3px solid #f59e0b; border-radius: 50%; box-shadow: 0 2px 6px rgba(0,0,0,0.2); display: flex; align-items: center; justify-content: center; font-size: 18px; pointer-events: none;">
					🎯
				</div>
			</div>

			<!-- وضعیت پردازش و کلید چرخش -->
			<div id="fms_wheel_status_msg" style="min-height: 18px; font-size: 13px; font-weight: bold; margin-bottom: 12px;"></div>

			<div style="display: flex; justify-content: center;">
				<button type="button" id="fms_btn_spin_action" onclick="fmsSpinTheWheel()" style="background: linear-gradient(135deg, #10b981, #059669); color: #fff; border: none; padding: 11px 36px; border-radius: 10px; font-size: 14px; font-weight: bold; cursor: pointer; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.35);">
					🎰 بچرخون! (۵ سکه)
				</button>
			</div>
		</div>
	</div>


	<!-- ویجت هدف پس‌انداز پین‌شده در صدر (Wishlist Hero Goal Widget v1.4.2) -->
	<?php if ( $active_goal ) : 
		$g_target   = floatval( $active_goal->target_points );
		$g_saved    = floatval( $active_goal->saved_points );
		$g_percent  = ( $g_target > 0 ) ? min( 100, round( ( $g_saved / $g_target ) * 100 ) ) : 0;
		$g_remained = max( 0.0, $g_target - $g_saved );
		$store_nonce = wp_create_nonce( 'fms_store_nonce' );
	?>
		<div id="fms_active_goal_hero" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); border-radius: 16px; padding: 18px 20px; color: #fff; box-shadow: 0 4px 15px rgba(37,99,235,0.25); border: 2px solid #60a5fa; position: relative;">
			<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
				<div style="display: flex; align-items: center; gap: 12px;">
					<div style="width: 50px; height: 50px; border-radius: 12px; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; font-size: 26px; overflow: hidden;">
						<?php if ( ! empty( $active_goal->icon ) && false !== strpos( $active_goal->icon, 'http' ) ) : ?>
							<img src="<?php echo esc_url( $active_goal->icon ); ?>" style="width:100%; height:100%; object-fit:cover;">
						<?php else : ?>
							🎯
						<?php endif; ?>
					</div>
					<div>
						<span style="background: #facc15; color: #78350f; font-size: 10.5px; font-weight: 800; padding: 2px 8px; border-radius: 6px; display: inline-block; margin-bottom: 4px;">
							🎯 هدف فعال پس‌انداز من
						</span>
						<h3 style="margin: 0; font-size: 16px; color: #fff; font-weight: 800;"><?php echo esc_html( $active_goal->title ); ?></h3>
					</div>
				</div>

				<button type="button" onclick="fmsCancelWishlistGoal(<?php echo (int)$active_goal->id; ?>)" style="background: rgba(239,68,68,0.2); color: #fca5a5; border: 1px solid rgba(239,68,68,0.4); padding: 5px 12px; border-radius: 8px; font-size: 11px; cursor: pointer; font-weight: bold;">
					✕ انصراف و بازگشت سکه‌ها
				</button>
			</div>

			<!-- نوار پیشرفت درصد تامین پاداش -->
			<div style="background: rgba(0,0,0,0.25); border-radius: 12px; padding: 12px 14px; margin-bottom: 14px;">
				<div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px; font-weight: bold;">
					<span>صندوق پس‌انداز: <?php echo $g_saved; ?> از <?php echo $g_target; ?> سکه</span>
					<span style="color: #facc15;"><?php echo $g_percent; ?>٪ تامین شده</span>
				</div>
				<div style="background: rgba(255,255,255,0.2); border-radius: 8px; height: 10px; overflow: hidden;">
					<div style="background: linear-gradient(90deg, #facc15, #10b981); width: <?php echo $g_percent; ?>%; height: 100%; transition: width 0.4s ease; border-radius: 8px;"></div>
				</div>
				<div style="font-size: 11px; color: #bfdbfe; margin-top: 6px; text-align: left;">
					مانده تا فتح هدف: <strong><?php echo $g_remained; ?> سکه</strong>
				</div>
			</div>

			<!-- دکمه‌های واریز خرد مرحله‌ای -->
			<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
				<span style="font-size: 11.5px; color: #e2e8f0; font-weight: 600;">واریز خرد از کیف پول آزاد:</span>
				<div style="display: flex; gap: 6px; flex-wrap: wrap;">
					<?php 
					$chips = array( 5, 10, 20 );
					foreach ( $chips as $amt ) : 
						$can_chip = ( $balance >= $amt && $g_remained >= $amt );
					?>
						<button type="button" <?php echo $can_chip ? '' : 'disabled'; ?> onclick="fmsDepositGoal(<?php echo (int)$active_goal->id; ?>, <?php echo $amt; ?>)" style="background: <?php echo $can_chip ? '#ffffff' : 'rgba(255,255,255,0.15)'; ?>; color: <?php echo $can_chip ? '#1e3a8a' : '#94a3b8'; ?>; border: none; padding: 6px 12px; border-radius: 8px; font-size: 11.5px; font-weight: bold; cursor: <?php echo $can_chip ? 'pointer' : 'not-allowed'; ?>;">
							+<?php echo $amt; ?> سکه
						</button>
					<?php endforeach; ?>

					<?php if ( $balance > 0 && $g_remained > 0 ) : 
						$all_in = min( $balance, $g_remained );
					?>
						<button type="button" onclick="fmsDepositGoal(<?php echo (int)$active_goal->id; ?>, <?php echo $all_in; ?>)" style="background: #facc15; color: #78350f; border: none; padding: 6px 14px; border-radius: 8px; font-size: 11.5px; font-weight: 800; cursor: pointer;">
							🚀 کل موجودی (<?php echo $all_in; ?> سکه)
						</button>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

<?php
	// بررسی وجود هدف جمعی تکمیل‌شده جهت نمایش جشن خانوادگی (اصلاح ۲۵ چک‌لیست v1.2)
	$celebration_reward = null;
	foreach ( $rewards as $r ) {
		if ( $r->type === 'crowdfund' && $r->status === 'funded' ) {
			$celebration_reward = $r;
			break;
		}
	}
	?>

	<!-- پاپ‌آپ متحرک جشن موفقیت خانواده (اصلاح ۲۵ چک‌لیست) -->
	<?php if ( $celebration_reward ) : ?>
		<div id="fms_family_celebration_modal" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(15,23,42,0.85); backdrop-filter: blur(8px); z-index: 999999; display: flex; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
			<div style="background: linear-gradient(135deg, #1e1b4b, #312e81); border: 2px solid #facc15; border-radius: 24px; padding: 32px 24px; max-width: 440px; width: 100%; text-align: center; color: #ffffff; box-shadow: 0 20px 40px rgba(0,0,0,0.5); position: relative; animation: popIn 0.5s ease;">
				<div style="font-size: 54px; margin-bottom: 10px;">🎉🏆✨</div>
				<h2 style="margin: 0 0 8px 0; color: #facc15; font-size: 20px; font-weight: bold;">جشن پیروزی و هم‌افزایی خانواده!</h2>
				<p style="margin: 0 0 16px 0; font-size: 13px; color: #cbd5e1; line-height: 1.6;">
					با همت و مشارکت تک‌تک فرزندان، صندوق هدف جمعی <strong>«<?php echo esc_html( $celebration_reward->title ); ?>»</strong> با موفقیت فتح شد!
				</p>
				<div style="background: rgba(255,255,255,0.1); border-radius: 12px; padding: 12px; font-size: 12px; color: #e2e8f0; margin-bottom: 20px;">
					این جایزه خانوادگی در صف تحویل والدین قرار گرفت. به همه تبریک می‌گوییم! ❤️
				</div>
				<button type="button" onclick="document.getElementById('fms_family_celebration_modal').style.display='none';" style="background: #f59e0b; color: #000; border: none; padding: 12px 28px; border-radius: 12px; font-size: 14px; font-weight: bold; cursor: pointer; box-shadow: 0 4px 12px rgba(245,158,11,0.4);">
					هورا! متشکرم 🥳
				</button>
			</div>
		</div>
	<?php endif; ?>

	<!-- ویترین کارت‌های عمودی پاداش‌ها (بند ۳۱) -->
	<div>
		<h3 style="margin: 0 0 15px 0; color: #0f172a; font-size: 16px;">🎁 پاداش‌های آماده دریافت</h3>
		
		<?php if ( empty( $rewards ) ) : ?>
			<div style="text-align: center; padding: 35px; background: #fff; border-radius: 14px; border: 1px dashed #cbd5e1; color: #64748b;">
				در حال حاضر پاداشی در ویترین فروشگاه موجود نیست.
			</div>
		<?php else : ?>
			<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px;">
<?php foreach ( $rewards as $reward ) : 
					$original_price   = floatval( $reward->price );
					$discounted_price = $original_price;
					
					if ( $reward->type === 'individual' && $total_discount_pct > 0 ) {
						$discounted_price = round( $original_price - ( $original_price * ( $total_discount_pct / 100 ) ), 1 );
					}
					$can_afford = $balance >= $discounted_price;

					// روزهای باقیمانده تا انقضا
					$days_left_text = '';
					if ( ! empty( $reward->deadline ) ) {
						$deadline_ts = strtotime( $reward->deadline );
						$diff_days   = ceil( ( $deadline_ts - time() ) / 86400 );
						if ( $diff_days > 0 ) {
							$days_left_text = '⏳ ' . $diff_days . ' روز باقیمانده';
						} elseif ( $diff_days === 0 ) {
							$days_left_text = '⚠️ آخرین مهلت امروز!';
						} else {
							$days_left_text = 'منقضی شده';
						}
					}
				?>
					<!-- کارت عمودی پاداش (بند ۳۱) -->
					<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 2px 6px rgba(0,0,0,0.03); transition: transform 0.2s;">
						
						<!-- بخش تصویر بزرگ کارت -->
						<div style="height: 150px; background: #f8fafc; display: flex; align-items: center; justify-content: center; position: relative; border-bottom: 1px solid #f1f5f9;">
							<?php if ( ! empty( $reward->icon ) && false !== strpos( $reward->icon, 'http' ) ) : ?>
								<img src="<?php echo esc_url( $reward->icon ); ?>" alt="<?php echo esc_attr( $reward->title ); ?>" style="width: 100%; height: 100%; object-fit: cover;">
							<?php else : ?>
								<span style="font-size: 54px;">🎁</span>
							<?php endif; ?>

							<!-- برچسب نوع و روزهای باقیمانده -->
							<span style="position: absolute; top: 10px; right: 10px; background: rgba(15, 23, 42, 0.75); color: #fff; font-size: 11px; padding: 3px 8px; border-radius: 6px; backdrop-filter: blur(4px);">
								<?php echo $reward->type === 'crowdfund' ? '🤝 هدف جمعی' : '👤 انفرادی'; ?>
							</span>

							<?php if ( ! empty( $days_left_text ) ) : ?>
								<span style="position: absolute; top: 10px; left: 10px; background: #fee2e2; color: #dc2626; font-size: 10px; font-weight: bold; padding: 3px 8px; border-radius: 6px;">
									<?php echo esc_html( $days_left_text ); ?>
								</span>
							<?php endif; ?>
						</div>

						<!-- بدنه محتوایی کارت عمودی -->
						<div style="padding: 15px; display: flex; flex-direction: column; flex: 1; justify-content: space-between;">
							<div>
								<h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 15px;"><?php echo esc_html( $reward->title ); ?></h4>
								
								<?php if ( ! empty( $reward->description ) ) : ?>
									<p style="font-size: 12px; color: #64748b; margin: 0 0 12px 0; line-height: 1.5;">
										<?php echo esc_html( $reward->description ); ?>
									</p>
								<?php endif; ?>
							</div>

							<!-- بخش قیمت و عملیات خرید -->
							<div>
								<div style="margin-bottom: 12px; display: flex; align-items: baseline; gap: 6px;">
									<?php if ( $reward->type === 'individual' && $discount_pct > 0 ) : ?>
										<span style="text-decoration: line-through; color: #94a3b8; font-size: 12px;"><?php echo esc_html( $original_price ); ?></span>
									<?php endif; ?>
									<strong style="color: #2563eb; font-size: 18px;"><?php echo esc_html( $discounted_price ); ?></strong>
									<span style="font-size: 12px; color: #64748b;">امتیاز</span>
								</div>

								<?php if ( $reward->type === 'crowdfund' ) : 
									$collected = floatval( isset( $reward->collected_points ) ? $reward->collected_points : 0 );
									$price     = floatval( $reward->price );
									$percent   = ( $price > 0 ) ? min( 100, round( ( $collected / $price ) * 100 ) ) : 0;
								?>
									<!-- نوار پیشرفت تامین مالی جمعی (بند ۳۱) -->
									<div style="margin-bottom: 12px;">
										<div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:4px; color:#475569;">
											<span>جمع‌آوری: <?php echo $collected; ?> از <?php echo $price; ?></span>
											<strong><?php echo $percent; ?>%</strong>
										</div>
										<div style="background:#e2e8f0; border-radius:10px; height:8px; overflow:hidden;">
											<div style="background:#2563eb; width:<?php echo $percent; ?>%; height:100%; transition: width 0.3s;"></div>
										</div>
									</div>

									<?php if ( $reward->status === 'funded' ) : ?>
										<div style="background:#dcfce7; color:#15803d; padding:8px; border-radius:6px; font-size:12px; font-weight:bold; text-align:center;">
											🎉 تکمیل شد! در صف تحویل والدین
										</div>
									<?php elseif ( $has_gateway_lock ) : ?>
										<button type="button" style="width:100%; background:#e2e8f0; color:#94a3b8; border:none; padding:10px; border-radius:8px; cursor:not-allowed; font-size:12px; font-weight:bold;" disabled>🔒 مسدود (وظیفه پایه)</button>
									<?php else : ?>
<?php 
										// محاسبه قاعده سهم برابر (Equal Share)
										$partner_count = 1;
										if ( ! empty( $reward->target_users ) ) {
											$u_list = array_filter( array_map( 'intval', explode( ',', $reward->target_users ) ) );
											$partner_count = max( 1, count( $u_list ) );
										} else {
											$partner_count = max( 1, count( FMS_Auth::get_children() ) );
										}

										$equal_share = round( $price / $partner_count, 1 );

										// محاسبه مجموع مشارکت قبلی این فرزند در این پاداش
										$my_paid_share = (float) $wpdb->get_var( $wpdb->prepare( "
											SELECT ABS(COALESCE(SUM(amount), 0)) 
											FROM {$wpdb->prefix}fms_transactions 
											WHERE user_id = %d AND reference_id = %d AND type = 'spend' AND description LIKE %s
										", $user_id, $reward->id, '%مشارکت در خرید مشترک%' ) );

										$my_remained_share = max( 0.0, $equal_share - $my_paid_share );
										$can_pay_share = ( $balance >= $my_remained_share && $my_remained_share > 0 );
										?>

										<?php if ( $my_remained_share <= 0 ) : ?>
											<div style="background:#dcfce7; color:#15803d; padding:7px; border-radius:6px; font-size:11.5px; font-weight:bold; text-align:center;">
												✅ سهم شما (<?php echo $equal_share; ?> سکه) پرداخت شد
											</div>
										<?php else : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display:flex; flex-direction:column; gap:6px;">
												<input type="hidden" name="action" value="fms_contribute_crowdfund">
												<input type="hidden" name="reward_id" value="<?php echo esc_attr( $reward->id ); ?>">
												<input type="hidden" name="amount" value="<?php echo esc_attr( $my_remained_share ); ?>">
												<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_store_url ); ?>">
												<?php wp_nonce_field( 'fms_crowdfund_action', 'fms_crowdfund_nonce' ); ?>
												
												<div style="display:flex; justify-content:space-between; font-size:11px; color:#475569;">
													<span>سهم برابر شما: <strong><?php echo $equal_share; ?></strong></span>
													<span>مانده: <strong style="color:#b45309;"><?php echo $my_remained_share; ?></strong></span>
												</div>

												<?php if ( $can_pay_share ) : ?>
													<button type="submit" style="width:100%; background:#2563eb; color:#fff; border:none; padding:8px; border-radius:6px; cursor:pointer; font-weight:bold; font-size:12px;">
														🤝 پرداخت سهم من (<?php echo $my_remained_share; ?> سکه)
													</button>
												<?php else : ?>
													<button type="button" disabled style="width:100%; background:#f1f5f9; color:#94a3b8; border:1px solid #cbd5e1; padding:7px; border-radius:6px; font-size:11px; font-weight:bold; cursor:not-allowed;">
														🔒 موجودی کمتر از سهم (<?php echo $my_remained_share; ?>)
													</button>
												<?php endif; ?>
											</form>
										<?php endif; ?>
									<?php endif; ?>

								<?php else : ?>
<!-- خرید انفرادی مجهز به ارسال ایجکس (اقدام WP-06 AJAX) -->
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form">
										<input type="hidden" name="action" value="fms_buy_reward">
										<input type="hidden" name="reward_id" value="<?php echo esc_attr( $reward->id ); ?>">
										<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_store_url ); ?>">
										<?php wp_nonce_field( 'fms_buy_action', 'fms_buy_nonce' ); ?>

										<?php if ( $has_gateway_lock ) : ?>
											<button type="button" style="width:100%; background:#e2e8f0; color:#94a3b8; border:none; padding:10px; border-radius:8px; cursor:not-allowed; font-size:12px; font-weight:bold;" disabled>🔒 مسدود (وظیفه پایه)</button>
										<?php elseif ( $can_afford ) : ?>
											<button type="submit" onclick="return confirm('آیا از خرید این پاداش مطمئن هستید؟');" style="width:100%; background:#10b981; color:#fff; border:none; padding:10px; border-radius:8px; cursor:pointer; font-size:12px; font-weight:bold;">🛍️ دریافت این پاداش</button>
										<?php else : ?>
											<div style="display:flex; flex-direction:column; gap:6px;">
												<button type="button" style="width:100%; background:#f1f5f9; color:#94a3b8; border:1px solid #e2e8f0; padding:7px; border-radius:8px; cursor:not-allowed; font-size:11px; font-weight:bold;" disabled>🔒 موجودی نقد ناکافی</button>
												<?php if ( ! $active_goal ) : ?>
													<button type="button" onclick="fmsSetRewardGoal(<?php echo (int)$reward->id; ?>)" style="width:100%; background:#fef3c7; color:#b45309; border:1px dashed #f59e0b; padding:8px; border-radius:8px; cursor:pointer; font-size:11.5px; font-weight:bold; display:inline-flex; align-items:center; justify-content:center; gap:4px;">
														<span>🎯 انتخاب به عنوان هدف پس‌انداز</span>
													</button>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</form>
								<?php endif; ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- باکس جدید: پاداش‌های خریداری‌شده من جهت رهگیری و تایید دریافت (بند ۳۲) -->
	<div style="background: #ffffff; border-radius: 14px; padding: 20px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
		<h3 style="margin: 0 0 12px 0; color: #0f172a; font-size: 15px; border-bottom: 2px solid #f1f5f9; padding-bottom: 8px;">
			📦 پاداش‌های خریداری‌شده من (رهگیری و تایید تحویل)
		</h3>

		<?php if ( empty( $my_purchases ) ) : ?>
			<p style="color: #64748b; font-size: 13px; text-align: center; margin: 15px 0;">شما هنوز خریدی از فروشگاه ثبت نکرده‌اید.</p>
		<?php else : ?>
			<div style="display: flex; flex-direction: column; gap: 10px;">
				<?php foreach ( $my_purchases as $p ) : 
					$is_delivered = ( $p->status === 'delivered' );
				?>
					<?php 
						// تبدیل امن تاریخ ثبت سفارش به تقویم شمسی جلالی بدون ویرگول
						$p_created_jalali = '';
						if ( ! empty( $p->created_at ) ) {
							$c_ts = strtotime( $p->created_at );
							if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
								$c_jal = FMS_Admin::gregorian_to_jalali( (int)date( 'Y', $c_ts ), (int)date( 'm', $c_ts ), (int)date( 'd', $c_ts ) );
								$p_created_jalali = sprintf( '%04d/%02d/%02d', $c_jal[0], $c_jal[1], $c_jal[2] );
							} else {
								$p_created_jalali = str_replace( array( ',', '٬' ), '', wp_date( 'Y/m/d', $c_ts ) );
							}
						}

						// تبدیل امن تاریخ تحویل جایزه به تقویم شمسی جلالی
						$p_delivered_jalali = '';
						if ( ! empty( $p->delivered_at ) ) {
							$d_ts = strtotime( $p->delivered_at );
							if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
								$d_jal = FMS_Admin::gregorian_to_jalali( (int)date( 'Y', $d_ts ), (int)date( 'm', $d_ts ), (int)date( 'd', $d_ts ) );
								$p_delivered_jalali = sprintf( '%04d/%02d/%02d', $d_jal[0], $d_jal[1], $d_jal[2] );
							} else {
								$p_delivered_jalali = str_replace( array( ',', '٬' ), '', wp_date( 'Y/m/d', $d_ts ) );
							}
						}
						?>
						<div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; gap: 12px;">
						<div style="display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1;">
							<span style="font-size: 24px; flex-shrink: 0;">🎁</span>
							<div style="min-width: 0;">
								<strong style="color: #1e293b; font-size: 13px; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo esc_html( $p->reward_title ); ?></strong>
								<div style="font-size: 11px; color: #64748b; margin-top: 2px; white-space: nowrap;">
									پرداخت: <?php echo floatval( $p->points_paid ); ?> امتیاز | تاریخ: <?php echo esc_html( $p_created_jalali ); ?>
								</div>
							</div>
						</div>

						<div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
							<?php if ( $is_delivered ) : ?>
								<span style="background: #dcfce7; color: #15803d; font-size: 11px; font-weight: bold; padding: 5px 10px; border-radius: 6px;">
									✅ تحویل داده شد (<?php echo esc_html( $p_delivered_jalali ); ?>)
								</span>
							<?php else : ?>
								<span style="background: #fef3c7; color: #b45309; font-size: 11px; font-weight: bold; padding: 5px 10px; border-radius: 6px;">
									⏳ در صف تحویل والدین
								</span>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form">
									<input type="hidden" name="action" value="fms_confirm_delivery">
									<input type="hidden" name="purchase_id" value="<?php echo esc_attr( $p->id ); ?>">
									<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_store_url ); ?>">
									<?php wp_nonce_field( 'fms_delivery_action', 'fms_delivery_nonce' ); ?>
									<button type="submit" onclick="return confirm('آیا پاداش را تحویل گرفتید؟');" style="background: #10b981; color: #fff; border: none; padding: 5px 12px; border-radius: 6px; font-size: 11px; font-weight: bold; cursor: pointer;">
										✋ تایید دریافت
									</button>
								</form>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- ناوبری صفحه‌بندی ۲۰ تایی خریدهای من (اقدام BUG-02 v1.3.0) -->
			<?php if ( $total_p_pages > 1 ) : ?>
				<div style="display: flex; justify-content: center; gap: 6px; margin-top: 15px;">
					<?php for ( $pg = 1; $pg <= $total_p_pages; $pg++ ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'p_paged' => $pg, 'active_tab' => 'tab-child-store' ), $current_url ) ); ?>" style="padding: 6px 12px; border-radius: 6px; font-size: 12px; text-decoration: none; font-weight: bold; background: <?php echo ( $pg === $current_p_page ) ? '#2563eb' : '#f1f5f9'; ?>; color: <?php echo ( $pg === $current_p_page ) ? '#fff' : '#475569'; ?>;">
							<?php echo $pg; ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<!-- فرم پیشنهاد جایزه جدید با نشانی پایدار -->
	<div style="background: #f8fafc; padding: 18px; border-radius: 14px; border: 1px dashed #cbd5e1;">
		<h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 14px;">💡 جایزه رویایی خودت را پیشنهاد بده!</h4>
		<p style="font-size: 12px; color: #64748b; margin: 0 0 12px 0;">چیزی دوست داری که توی ویترین نیست؟ عنوانش رو بنویس تا مامان/بابا برات قیمت‌گذاری کنند.</p>
		
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display: flex; gap: 8px; flex-wrap: wrap;">
			<input type="hidden" name="action" value="fms_suggest_reward">
			<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_store_url ); ?>">
			<?php wp_nonce_field( 'fms_suggest_action', 'fms_suggest_nonce' ); ?>
			
			<input type="text" name="suggest_title" required placeholder="مثلاً: رفتن به شهربازی یا بازی فکری جدید..." style="flex: 1; min-width: 200px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
			<button type="submit" style="background: #f59e0b; color: white; border: none; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: bold;">ارسال پیشنهاد 🚀</button>
		</form>
	</div>

</div>

<script>
function fmsRollMysteryBox() {
	if (!confirm('آیا مایلید با پرداخت ۵ سکه، جعبه شانس «شگفت‌زده‌ام کن!» را باز کنید؟')) return;

	var btn = document.getElementById('btn_roll_mystery_box');
	if (btn) {
		btn.disabled = true;
		btn.innerText = 'در حال چرخش... 🎰';
	}

	var formData = new FormData();
	formData.append('action', 'fms_roll_mystery_box');
	formData.append('nonce', '<?php echo wp_create_nonce( "fms_store_nonce" ); ?>');

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res.success) {
			var alertMsg = res.data && res.data.message ? res.data.message : 'جایزه ثبت شد!';
			if (res.data && res.data.is_custom_commitment) {
				alertMsg += '\n\n🎉 این جایزه تجربی در صف تعهدات والدین ثبت شد تا با شما هماهنگ و اجرا شود!';
			}
			alert(alertMsg);
			window.location.reload();
		} else {
			alert(res.data && res.data.message ? res.data.message : 'خطا در گشودن جعبه شانس.');
			if (btn) {
				btn.disabled = false;
				btn.innerText = 'گشودن جعبه شانس 🎁';
			}
		}
	})
	.catch(function() {
		alert('خطای ارتباط با سرور.');
		if (btn) {
			btn.disabled = false;
			btn.innerText = 'گشودن جعبه شانس 🎁';
		}
	});
}

function fmsSetRewardGoal(rewardId) {
	if (!confirm('آیا می‌خواهی این پاداش را به عنوان هدف پس‌انداز خودت انتخاب کنی؟')) return;

	var formData = new FormData();
	formData.append('action', 'fms_set_reward_goal');
	formData.append('reward_id', rewardId);
	formData.append('nonce', '<?php echo wp_create_nonce( "fms_store_nonce" ); ?>');

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res.success) {
			if (typeof fmsShowToast === 'function') {
				fmsShowToast(res.data && res.data.message ? res.data.message : 'هدف تنظیم شد!', 'success', 3000);
			} else {
				alert(res.data && res.data.message ? res.data.message : 'هدف تنظیم شد!');
			}
			setTimeout(function() { window.location.reload(); }, 600);
		} else {
			alert(res.data && res.data.message ? res.data.message : 'خطا در ثبت هدف.');
		}
	})
	.catch(function() {
		alert('خطای ارتباط با سرور.');
	});
}

function fmsDepositGoal(goalId, amount) {
	var formData = new FormData();
	formData.append('action', 'fms_contribute_goal');
	formData.append('goal_id', goalId);
	formData.append('amount', amount);
	formData.append('nonce', '<?php echo wp_create_nonce( "fms_store_nonce" ); ?>');

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res.success) {
			if (typeof fmsShowToast === 'function') {
				fmsShowToast(res.data && res.data.message ? res.data.message : 'واریز انجام شد.', 'success', 3000);
			} else {
				alert(res.data && res.data.message ? res.data.message : 'واریز انجام شد.');
			}
			setTimeout(function() { window.location.reload(); }, 600);
		} else {
			alert(res.data && res.data.message ? res.data.message : 'خطا در واریز سکه.');
		}
	})
	.catch(function() {
		alert('خطای ارتباط با سرور.');
	});
}

function fmsCancelWishlistGoal(goalId) {
	if (!confirm('آیا از حذف این هدف پس‌انداز اطمینان دارید؟ سکه‌های پس‌انداز شده شما به کیف پولتان بازمی‌گردد.')) return;
	jQuery.post(fms_ajax.ajax_url, {
		action: 'fms_set_reward_goal',
		nonce: fms_ajax.store_nonce,
		goal_id: goalId,
		cancel_goal: 1
	}, function(res) {
		if (res.success) {
			window.location.reload();
		} else {
			alert(res.data.message || 'خطا در لغو هدف.');
		}
	});
}

// ========================================================
// موتور تعاملی گردونه شانس با Canvas و انیمیشن فیزیکی (v1.4.2)
// ========================================================
var fmsPrizesList      = <?php echo json_encode( array_values( $active_wheel_prizes ) ); ?>;
var fmsWheelCurrentDeg = 0;
var fmsWheelIsSpinning = false;
var fmsWheelColors     = ['#f59e0b', '#3b82f6', '#10b981', '#ec4899', '#8b5cf6', '#06b6d4', '#f97316', '#14b8a6'];

function fmsOpenWheelModal() {
	var tpl = document.getElementById('fms_fortune_wheel_template');
	if (!tpl) return;

	fmsOpenModal('🎰 گردونه شانس «شگفت‌زده‌ام کن!»', tpl.innerHTML);

	// تضمین اجرای رسم بلافاصله پس از ورود مودال به DOM
	setTimeout(function() {
		fmsDrawWheelCanvas();
	}, 150);
}

// رسم دقیق قطاع‌های دایره بر روی Canvas بر مبنای جوایز فعال دیتابیس
function fmsDrawWheelCanvas() {
	var modal = document.getElementById('fms-universal-modal');
	var canvas = modal ? modal.querySelector('#fmsWheelCanvas') : document.getElementById('fmsWheelCanvas');
	if (!canvas) return;
	var ctx = canvas.getContext('2d');
	if (!ctx) return;

	var numSlices = fmsPrizesList.length;
	if (numSlices === 0) return;

	var width = canvas.width;
	var height = canvas.height;
	var center = width / 2;
	var radius = center - 8;
	var sliceAngle = (2 * Math.PI) / numSlices;

	ctx.clearRect(0, 0, width, height);

	for (var i = 0; i < numSlices; i++) {
		var startAngle = i * sliceAngle;
		var endAngle = startAngle + sliceAngle;

		// رسم قطاع رنگی
		ctx.beginPath();
		ctx.moveTo(center, center);
		ctx.arc(center, center, radius, startAngle, endAngle);
		ctx.closePath();
		ctx.fillStyle = fmsWheelColors[i % fmsWheelColors.length];
		ctx.fill();
		ctx.lineWidth = 2;
		ctx.strokeStyle = '#ffffff';
		ctx.stroke();

		// نوشتن عنوان جایزه
		ctx.save();
		ctx.translate(center, center);
		ctx.rotate(startAngle + sliceAngle / 2);
		ctx.textAlign = 'right';
		ctx.fillStyle = '#ffffff';
		ctx.font = 'bold 12px Vazirmatn, Tahoma, sans-serif';

		var itemText = fmsPrizesList[i].title || 'جایزه';
		if (itemText.length > 15) {
			itemText = itemText.substring(0, 14) + '…';
		}
		ctx.fillText(itemText, radius - 15, 4);
		ctx.restore();
	}
}

// اجرای انیمیشن فیزیکی چرخش
function fmsSpinTheWheel() {
	if (fmsWheelIsSpinning) return;

	var modal = document.getElementById('fms-universal-modal');
	var spinBtn = modal ? modal.querySelector('#fms_btn_spin_action') : null;
	var statusMsg = modal ? modal.querySelector('#fms_wheel_status_msg') : null;
	var canvas = modal ? modal.querySelector('#fmsWheelCanvas') : document.getElementById('fmsWheelCanvas');

	if (!canvas || fmsPrizesList.length === 0) return;

	fmsWheelIsSpinning = true;
	if (spinBtn) {
		spinBtn.disabled = true;
		spinBtn.style.opacity = '0.6';
		spinBtn.style.cursor = 'not-allowed';
		spinBtn.innerText = 'در حال چرخش... ⏳';
	}
	if (statusMsg) statusMsg.innerHTML = '';

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';
	var ajaxNonce = '<?php echo wp_create_nonce( "fms_store_nonce" ); ?>';

	// فراخوانی امن ایجکس
	jQuery.ajax({
		url: ajaxUrl,
		type: 'POST',
		dataType: 'json',
		data: {
			action: 'fms_roll_mystery_box',
			nonce: ajaxNonce
		},
		success: function(res) {
			if (!res.success) {
				fmsWheelIsSpinning = false;
				if (spinBtn) {
					spinBtn.disabled = false;
					spinBtn.style.opacity = '1';
					spinBtn.style.cursor = 'pointer';
					spinBtn.innerText = '🎰 بچرخون! (۵ سکه)';
				}
				alert(res.data ? res.data.message : 'خطا در ثبت نوبت چرخش.');
				return;
			}

			// محاسبه زاویه فرود دقیق
			var wonIndex = (typeof res.data.won_index !== 'undefined') ? parseInt(res.data.won_index) : 0;
			var numSlices = fmsPrizesList.length;
			var sliceDeg = 360 / numSlices;

			var centerOfSlice = (wonIndex * sliceDeg) + (sliceDeg / 2);
			var targetSliceAngle = (270 - centerOfSlice + 360) % 360;

			var extraSpins = 360 * 5;
			var finalTargetDeg = fmsWheelCurrentDeg + extraSpins + ((targetSliceAngle - (fmsWheelCurrentDeg % 360) + 360) % 360);
			fmsWheelCurrentDeg = finalTargetDeg;

			canvas.style.transition = 'transform 4s cubic-bezier(0.15, 0.95, 0.35, 1)';
			canvas.style.transform = 'rotate(' + finalTargetDeg + 'deg)';

			// توقف و نمایش نتیجه
			setTimeout(function() {
				fmsWheelIsSpinning = false;
				if (typeof fmsTriggerStarConfetti === 'function') {
					fmsTriggerStarConfetti();
				}

				var wonTitle = res.data.prize_title || 'جایزه ویژه';
				var finishHtml = '<div style="background:#f0fdf4; border:1px solid #86efac; border-radius:10px; padding:10px; margin-top:8px;">' +
					'<h4 style="margin:0 0 4px 0; color:#15803d; font-size:14.5px;">🎉 مبارکه!</h4>' +
					'<p style="margin:0; font-size:13px; font-weight:bold; color:#166534;">شما برنده شدی: ' + wonTitle + '</p>' +
				'</div>';

				if (statusMsg) statusMsg.innerHTML = finishHtml;
				if (spinBtn) spinBtn.style.display = 'none';

				setTimeout(function() {
					window.location.reload();
				}, 3000);
			}, 4100);
		},
		error: function(xhr, status, error) {
			fmsWheelIsSpinning = false;
			if (spinBtn) {
				spinBtn.disabled = false;
				spinBtn.style.opacity = '1';
				spinBtn.style.cursor = 'pointer';
				spinBtn.innerText = '🎰 بچرخون! (۵ سکه)';
			}
			alert('خطا در برقراری ارتباط با سرور.');
		}
	});
}
</script>
