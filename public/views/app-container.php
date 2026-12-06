<?php
/**
 * کادر جامع و ایزوله سامانه همکاری خانه ما (Single Window App Container)
 * نسخه بازسازی‌شده با سربرگ‌های تک‌منظوره و موبایل‌محور
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_logged_in = is_user_logged_in();
$current_user = $is_logged_in ? wp_get_current_user() : null;
$current_url  = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

$is_parent   = false;
$family_role = 'child';
$role_type   = 'kid';

if ( $is_logged_in ) {
	$saved_family_role = get_user_meta( $current_user->ID, 'fms_family_role', true );
	if ( in_array( 'administrator', (array) $current_user->roles ) || current_user_can( 'manage_options' ) || $saved_family_role === 'parent' ) {
		$is_parent   = true;
		$family_role = 'parent';
	} else {
		$family_role = 'child';
		$saved_group = get_user_meta( $current_user->ID, 'fms_age_group', true );
		$role_type   = ( $saved_group === 'teen' ) ? 'teen' : 'kid';
	}
}

$logout_url = wp_nonce_url( admin_url( 'admin-post.php?action=fms_quick_logout&redirect_url=' . urlencode( $current_url ) ), 'fms_logout_action', 'nonce' );
?>

<?php
// تابع کمکی تبدیل رنگ هگز به ترکیب درصدی با سفید خالص
if ( ! function_exists( 'fms_compute_tint_bg' ) ) {
	function fms_compute_tint_bg( $hex, $weight = 25 ) {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		// فرمول ترکیب با سفید: (Color * weight + 255 * (100 - weight)) / 100
		$mix_r = round( ( $r * $weight + 255 * ( 100 - $weight ) ) / 100 );
		$mix_g = round( ( $g * $weight + 255 * ( 100 - $weight ) ) / 100 );
		$mix_b = round( ( $b * $weight + 255 * ( 100 - $weight ) ) / 100 );

		return sprintf( '#%02x%02x%02x', $mix_r, $mix_g, $mix_b );
	}
}

$user_id = get_current_user_id();

// تفکیک قطعی تم والد از گیمیفیکیشن فرزندان (اقدام BASE-06 v1.3.0)
if ( $is_parent ) {
	$theme_primary   = '#2563eb'; // آبی استاندارد سازمانی
	$theme_bg        = '#f8fafc'; // خاکستری روشن خنثی
	$theme_card_bg   = '#ffffff'; // سفید خالص
	$theme_border    = '#cbd5e1'; // حاشیه باوقار و خنثی
	$theme_css_class = 'fms-theme-parent';
} else {
	$theme_primary   = '#3b82f6'; // پیش‌فرض فرزند
	$theme_css_class = 'fms-theme-child';

	if ( $user_id > 0 ) {
		global $wpdb;
		$wallets_tbl   = $wpdb->prefix . 'fms_wallets';
		$user_wallet   = $wpdb->get_row( $wpdb->prepare( "SELECT level FROM {$wallets_tbl} WHERE user_id = %d", $user_id ) );
		$user_level    = $user_wallet ? intval( $user_wallet->level ) : 1;
		$saved_group   = get_user_meta( $user_id, 'fms_age_group', true );
		$role_key      = ( $saved_group === 'teen' ) ? 'teen' : 'kid';

		$levels_cfg = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_levels_settings' )
			? FMS_Admin::get_levels_settings()
			: (array) get_option( 'fms_levels_settings', array() );

		if ( isset( $levels_cfg[ $user_level ][ $role_key ]['theme_color'] ) ) {
			$theme_primary = sanitize_hex_color( $levels_cfg[ $user_level ][ $role_key ]['theme_color'] );
		}
	}

	$theme_bg      = fms_compute_tint_bg( $theme_primary, 25 );
	$theme_card_bg = fms_compute_tint_bg( $theme_primary, 8 );
	$theme_border  = fms_compute_tint_bg( $theme_primary, 55 );
}

// بررسی وجود اعلان خوانده‌نشده سدکننده ورودی فرزند (Modal Gate v1.4.2)
$active_modal_notif = null;
if ( $is_logged_in && ! $is_parent && $user_id > 0 ) {
	global $wpdb;
	$notif_tbl = $wpdb->prefix . 'fms_notifications';
	if ( $wpdb->get_var( "SHOW TABLES LIKE '{$notif_tbl}'" ) === $notif_tbl ) {
		$active_modal_notif = $wpdb->get_row( $wpdb->prepare( "
			SELECT * FROM {$notif_tbl} 
			WHERE user_id = %d AND is_seen = 0 
			ORDER BY priority DESC, id DESC 
			LIMIT 1
		", $user_id ) );
	}
}
?>

<div class="fms-app-viewport <?php echo esc_attr( $theme_css_class ); ?>" style="--fms-level-primary: <?php echo esc_attr( $theme_primary ); ?>; --fms-level-border: <?php echo esc_attr( $theme_border ); ?>; --fms-level-bg: <?php echo esc_attr( $theme_bg ); ?>; --fms-level-card-bg: <?php echo esc_attr( $theme_card_bg ); ?>; border-color: <?php echo esc_attr( $theme_border ); ?>;">
<header class="fms-app-header">
		<div class="brand">
			<div class="fms-brand-icon">🏡</div>
			<span>سامانه همکاری خانه ما</span>
		</div>
<div class="user-badge">
			<?php if ( $is_logged_in ) : 
				$saved_avatar = get_user_meta( $current_user->ID, 'fms_avatar', true );
				$is_custom_img = ! empty( $saved_avatar ) && ( filter_var( $saved_avatar, FILTER_VALIDATE_URL ) || false !== strpos( $saved_avatar, 'fms_serve_media' ) );
				$avatar_fallback = get_avatar_url( $current_user->ID, array( 'size' => 128, 'default' => 'retro' ) );
			?>
				<!-- آواتار کاربر با ابعاد بزرگتر متناسب با هدر جدید -->
				<?php if ( $is_custom_img ) : ?>
					<img src="<?php echo esc_url( $saved_avatar ); ?>" referrerpolicy="no-referrer" alt="تصویر کاربر" class="fms-user-avatar">
				<?php elseif ( ! empty( $saved_avatar ) && mb_strlen( $saved_avatar ) <= 4 ) : ?>
					<span class="fms-user-avatar" style="display:inline-flex; align-items:center; justify-content:center; background:#e2e8f0; font-size:32px;"><?php echo esc_html( $saved_avatar ); ?></span>
				<?php else : ?>
					<img src="<?php echo esc_url( $avatar_fallback ); ?>" referrerpolicy="no-referrer" alt="تصویر کاربر" class="fms-user-avatar">
				<?php endif; ?>

				<!-- تفکیک خوش‌آمدید و نام کاربر در دو سطر بدون ذکر نقش -->
				<div class="fms-user-info-text">
					<span class="fms-welcome-line">خوش آمدید،</span>
					<strong class="fms-username-line"><?php echo esc_html( $current_user->display_name ); ?></strong>
				</div>

				<!-- دکمه خروج به صورت آیکون ضربدر قرمز یکدست و بدون متن -->
				<a href="<?php echo esc_url( $logout_url ); ?>" class="fms-btn-switch" title="خروج از حساب کاربری">
					✕
				</a>
			<?php else : ?>
				<span style="font-size: 12px; color: #94a3b8;">درگاه ورود اعضای خانواده</span>
			<?php endif; ?>
		</div>
	</header>

<?php if ( ! $is_logged_in ) : ?>
			<div class="fms-app-body">
				<!-- فرم ورود -->
				<div class="fms-login-box">
					<h3 style="margin-top:0;">ورود به سامانه 🔑</h3>
					<p style="font-size: 13px; color: #64748b; margin-bottom: 20px;">نام کاربری و رمز خود را وارد کنید</p>

					<?php if ( isset( $_GET['login_error'] ) ) : ?>
						<div style="background: #fef2f2; color: #dc2626; padding: 10px; border-radius: 8px; font-size: 12px; margin-bottom: 15px;">نام کاربری یا رمز عبور اشتباه است.</div>
					<?php endif; ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="fms_inline_login">
						<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
						<?php wp_nonce_field( 'fms_login_action', 'fms_login_nonce' ); ?>

						<div class="fms-form-group">
							<label for="fms_user">نام کاربری:</label>
							<input type="text" name="log" id="fms_user" class="fms-input" required autocomplete="username">
						</div>
						<div class="fms-form-group">
							<label for="fms_pwd">کلمه عبور:</label>
							<input type="password" name="pwd" id="fms_pwd" class="fms-input" required autocomplete="current-password">
						</div>
						<button type="submit" class="fms-btn-submit">ورود به حساب</button>
					</form>
				</div>
			</div>

		<?php else : ?>

			<?php 
			global $wpdb;
			$tasks_table   = $wpdb->prefix . 'fms_tasks';
			$logs_table    = $wpdb->prefix . 'fms_task_logs';
			$wallets_table = $wpdb->prefix . 'fms_wallets';
			$loans_table   = $wpdb->prefix . 'fms_loans';
			?>

			<?php if ( $is_parent ) : ?>
				
<!-- خروج سربرگ‌ها از بدنه برای چسبیدن مستقیم به هدر بدون فاصله ۲۰ پیکسلی -->
	<nav class="fms-tabs-nav">
		<button class="fms-tab-btn active" onclick="fmsOpenTab(event, 'tab-parent-approvals')"><span class="fms-tab-icon">✅</span><span class="fms-tab-text">تایید کارها</span></button>
		<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-parent-schedules')"><span class="fms-tab-icon">📅</span><span class="fms-tab-text">برنامه روزانه</span></button>
		<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-parent-commitments')"><span class="fms-tab-icon">📋</span><span class="fms-tab-text">تعهدات من</span></button>
		<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-parent-analytics')"><span class="fms-tab-icon">📈</span><span class="fms-tab-text">تحلیل روند</span></button>
		<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-parent-tasks')"><span class="fms-tab-icon">📝</span><span class="fms-tab-text">مدیریت کارها</span></button>
		<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-parent-store')"><span class="fms-tab-icon">🛍️</span><span class="fms-tab-text">فروشگاه</span></button>
		<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-parent-loans')"><span class="fms-tab-icon">🏦</span><span class="fms-tab-text">وام‌ها</span></button>
		<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-parent-wallet')"><span class="fms-tab-icon">💳</span><span class="fms-tab-text">کیف پول</span></button>
	</nav>

				<div class="fms-app-body">
<div id="tab-parent-approvals" class="fms-tab-pane active">
			<?php 
			if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-approvals.php' ) ) {
				include FMS_PLUGIN_DIR . 'public/views/parent-approvals.php';
			}
			?>
		</div>

		<!-- سربرگ نظارت بر جدول زمان‌بندی روزانه فرزندان (v1.4.0) -->
		<div id="tab-parent-schedules" class="fms-tab-pane">
			<?php 
			if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-schedules.php' ) ) {
				include FMS_PLUGIN_DIR . 'public/views/parent-schedules.php';
			} else {
				echo '<p style="padding:20px; text-align:center; color:#64748b; border: 1px dashed #cbd5e1; border-radius: 12px; margin-top: 15px;">📅 در حال راه‌اندازی ماژول تقویم و زمان‌بندی والدین...</p>';
			}
			?>
		</div>

		<!-- سربرگ کارتابل تعهدات و بدهی‌های والد (اصلاح ۱۵ و ۱۶ چک‌لیست) -->
		<div id="tab-parent-commitments" class="fms-tab-pane">
			<?php 
			if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-commitments.php' ) ) {
				include FMS_PLUGIN_DIR . 'public/views/parent-commitments.php';
			}
			?>
		</div>

				<div id="tab-parent-analytics" class="fms-tab-pane">
					<?php 
					if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-analytics.php' ) ) {
						include FMS_PLUGIN_DIR . 'public/views/parent-analytics.php';
					}
					?>
				</div>

				<div id="tab-parent-tasks" class="fms-tab-pane">
					<?php 
					if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-tasks.php' ) ) {
						include FMS_PLUGIN_DIR . 'public/views/parent-tasks.php';
					}
					?>
				</div>

				<div id="tab-parent-store" class="fms-tab-pane">
					<?php 
					if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-store.php' ) ) {
						include FMS_PLUGIN_DIR . 'public/views/parent-store.php';
					} else {
						echo '<p style="padding:20px; text-align:center; color:#64748b; border: 1px dashed #cbd5e1; border-radius: 12px; margin-top: 15px;">🛍️ در حال راه‌اندازی ماژول فروشگاه...</p>';
					}
					?>
				</div>

				<div id="tab-parent-loans" class="fms-tab-pane">
					<?php 
					if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-loans.php' ) ) {
						include FMS_PLUGIN_DIR . 'public/views/parent-loans.php';
					} else {
						echo '<p style="padding:20px; text-align:center; color:#64748b; border: 1px dashed #cbd5e1; border-radius: 12px; margin-top: 15px;">🏦 در حال راه‌اندازی ماژول وام‌ها...</p>';
					}
					?>
				</div>

				<div id="tab-parent-wallet" class="fms-tab-pane">
					<?php 
					if ( file_exists( FMS_PLUGIN_DIR . 'public/views/parent-wallet.php' ) ) {
						include FMS_PLUGIN_DIR . 'public/views/parent-wallet.php';
					} else {
						echo '<p style="padding:20px; text-align:center; color:#64748b; border: 1px dashed #cbd5e1; border-radius: 12px; margin-top: 15px;">💳 در حال راه‌اندازی کیف پول و دفتر کل...</p>';
					}
					?>
				</div>




<?php else : ?>
<!-- ناوبری فرزندان خارج از بدنه اسکرول‌شونده -->
				<nav class="fms-tabs-nav">
					<button class="fms-tab-btn active" onclick="fmsOpenTab(event, 'tab-child-tasks')"><span class="fms-tab-icon">📋</span><span class="fms-tab-text">کارهای من</span></button>
					<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-child-schedule')"><span class="fms-tab-icon">📅</span><span class="fms-tab-text">برنامه روزانه</span></button>
					<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-child-store')"><span class="fms-tab-icon">🛍️</span><span class="fms-tab-text">فروشگاه</span></button>
					<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-child-transfer')"><span class="fms-tab-icon">💸</span><span class="fms-tab-text">انتقال امتیاز</span></button>
					<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-child-loans')"><span class="fms-tab-icon">🏦</span><span class="fms-tab-text">وام و اقساط</span></button>
					<button class="fms-tab-btn" onclick="fmsOpenTab(event, 'tab-child-wallet')"><span class="fms-tab-icon">💳</span><span class="fms-tab-text">کیف پول من</span></button>
				</nav>

				<div class="fms-app-body">
					<?php
					$my_wallet = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $current_user->ID ) );
					$my_balance = $my_wallet ? floatval( $my_wallet->balance ) : 0;
					$my_streak  = $my_wallet ? intval( $my_wallet->current_streak ) : 0;
					$my_level   = $my_wallet ? intval( $my_wallet->level ) : 1;
					?>

					<!-- کانتینرهای فرزندان با گرافیک تطبیقی -->
					<div id="tab-child-tasks" class="fms-tab-pane active">
						<?php 
						if ( $role_type === 'teen' && file_exists( FMS_PLUGIN_DIR . 'public/views/dashboard-teens.php' ) ) {
							include FMS_PLUGIN_DIR . 'public/views/dashboard-teens.php';
						} elseif ( file_exists( FMS_PLUGIN_DIR . 'public/views/dashboard-kids.php' ) ) {
							include FMS_PLUGIN_DIR . 'public/views/dashboard-kids.php';
						}
						?>
					</div>

					<!-- سربرگ مستقل جدول زمان‌بندی روزانه فرزندان (v1.4.0) -->
					<div id="tab-child-schedule" class="fms-tab-pane">
						<?php 
						if ( $role_type === 'teen' ) {
							if ( file_exists( FMS_PLUGIN_DIR . 'public/views/schedule-teens.php' ) ) {
								include FMS_PLUGIN_DIR . 'public/views/schedule-teens.php';
							} else {
								echo '<p style="padding:20px; text-align:center; color:#64748b; border: 1px dashed #cbd5e1; border-radius: 12px; margin-top: 15px;">📅 در حال راه‌اندازی ماتریس زمان‌بندی ۱۸ ساعته نوجوان...</p>';
							}
						} else {
							if ( file_exists( FMS_PLUGIN_DIR . 'public/views/schedule-kids.php' ) ) {
								include FMS_PLUGIN_DIR . 'public/views/schedule-kids.php';
							} else {
								echo '<p style="padding:20px; text-align:center; color:#64748b; border: 1px dashed #cbd5e1; border-radius: 12px; margin-top: 15px;">🌟 در حال راه‌اندازی خط زمان‌بندی ماجراجویانه کودک...</p>';
							}
						}
						?>
					</div>

					<div id="tab-child-store" class="fms-tab-pane">
						<?php if ( file_exists( FMS_PLUGIN_DIR . 'public/views/store.php' ) ) { include FMS_PLUGIN_DIR . 'public/views/store.php'; } ?>
					</div>

					<!-- فرم انتقال امتیاز (گرافیک تطبیقی) -->
					<div id="tab-child-transfer" class="fms-tab-pane">
						<?php require FMS_PLUGIN_DIR . 'public/views/child-transfer.php'; ?>
					</div>

					<div id="tab-child-loans" class="fms-tab-pane">
						<?php require FMS_PLUGIN_DIR . 'public/views/child-loans.php'; ?>
					</div>

<!-- کیف پول من (ماژولار و جامع - بخش هفتم چک‌لیست) -->
					<div id="tab-child-wallet" class="fms-tab-pane">
						<?php 
						if ( file_exists( FMS_PLUGIN_DIR . 'public/views/child-wallet.php' ) ) {
							include FMS_PLUGIN_DIR . 'public/views/child-wallet.php';
						} else {
							echo '<p style="padding:20px; text-align:center; color:#64748b;">در حال راه‌اندازی کیف پول...</p>';
						}
						?>
					</div>
				</div><!-- پایان fms-app-body فرزندان -->

			<?php endif; ?><!-- پایان if ($is_parent) -->

		<?php endif; ?><!-- پایان if (!$is_logged_in) -->

<!-- کانتینر اعلان‌های شناور درون‌کادری (Toast Notifications Container) -->
<div id="fms-toast-container" class="fms-toast-container" aria-live="polite"></div>

<!-- فریم‌ورک پاپ‌آپ سراسری ماژولار (Universal Bottom-Sheet & Modal Shell v1.4.0) -->
<div id="fms-universal-modal" class="fms-modal-backdrop" style="display:none;" onclick="fmsHandleBackdropClick(event)">
    <div class="fms-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="fms-modal-title">
        <!-- دستگیره لمسی تعاملی در بالای Bottom-Sheet موبایل -->
        <div class="fms-bottom-sheet-handle"></div>

        <div class="fms-modal-header">
            <h3 id="fms-modal-title" class="fms-modal-title">...</h3>
            <button type="button" class="fms-modal-close" onclick="fmsCloseModal()" title="بستن پنجره">✕</button>
        </div>
        
        <div id="fms-modal-body" class="fms-modal-body">
            <!-- محتوا، فرم یا گزارش به صورت درجا اینجا رندر می‌شود -->
        </div>
<!-- لایه لودینگ و مهار ارسال مکرر فرم‌ها -->
        <div class="fms-modal-loading-overlay">
            <div class="fms-spinner"></div>
            <span style="font-size:12px; font-weight:bold; color:#1e293b;">در حال پردازش و ثبت اطلاعات...</span>
        </div>
    </div>
</div>

<!-- توکن امنیتی سراسری ماژول جدول زمان‌بندی روزانه (v1.4.0) -->
	<input type="hidden" id="fms_schedule_global_nonce" value="<?php echo esc_attr( wp_create_nonce( 'fms_schedule_nonce' ) ); ?>">

	<?php if ( $active_modal_notif ) : 
		$notif_data = json_decode( $active_modal_notif->message, true );
		if ( ! is_array( $notif_data ) ) {
			$notif_data = array(
				'amount'         => 0,
				'theme_label'    => 'تشویق و محبت',
				'note'           => $active_modal_notif->message,
				'is_to_goal'     => false,
				'goal_title'     => '',
				'goal_completed' => false
			);
		}

		$is_goal_gift = ! empty( $notif_data['is_to_goal'] );
		$card_icon    = $is_goal_gift ? '🎯' : '🎁';
		$header_text  = $is_goal_gift ? 'کمک ویژه به هدف پس‌انداز تو!' : 'یک هدیه باارزش از طرف مامان و بابا!';
		$card_bg_grad = $is_goal_gift 
			? 'linear-gradient(135deg, #1e3a8a, #2563eb)' 
			: 'linear-gradient(135deg, #78350f, #d97706)';
		$notif_nonce  = wp_create_nonce( 'fms_notif_nonce' );
	?>
		<!-- سد اعلانات برجسته تمام‌کادر ورودی فرزند (Modal Gate v1.4.2) -->
		<div id="fms-modal-gate-overlay" style="position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(15,23,42,0.85); backdrop-filter:blur(10px); z-index:999999; display:flex; align-items:center; justify-content:center; padding:18px; box-sizing:border-box; direction:rtl;">
			<div style="background:#ffffff; border-radius:24px; max-width:440px; width:100%; overflow:hidden; box-shadow:0 25px 50px -12px rgba(0,0,0,0.5); border:3px solid #facc15; animation:fmsModalGatePop 0.4s cubic-bezier(0.16, 1, 0.3, 1);">
				
				<!-- هدر درخشان کارت هدیه -->
				<div style="background:<?php echo $card_bg_grad; ?>; padding:28px 20px; text-align:center; color:#ffffff; position:relative;">
					<div style="font-size:52px; line-height:1; margin-bottom:10px; filter:drop-shadow(0 4px 8px rgba(0,0,0,0.3));">
						<?php echo $card_icon; ?>
					</div>
					<span style="background:rgba(255,255,255,0.2); color:#fff; font-size:11.5px; font-weight:bold; padding:4px 12px; border-radius:20px; display:inline-block; margin-bottom:8px;">
						<?php echo esc_html( ! empty( $notif_data['theme_label'] ) ? $notif_data['theme_label'] : 'مایه افتخار ما' ); ?>
					</span>
					<h2 style="margin:0; font-size:18px; color:#ffffff; font-weight:800;"><?php echo esc_html( $header_text ); ?></h2>
				</div>

				<!-- بدنه پیام و مبلغ سکه -->
				<div style="padding:22px 20px; text-align:center;">
					<?php if ( ! empty( $notif_data['amount'] ) && floatval( $notif_data['amount'] ) > 0 ) : ?>
						<div style="background:#fef3c7; border:2px dashed #f59e0b; border-radius:14px; padding:12px; margin-bottom:16px; display:inline-flex; align-items:center; gap:8px;">
							<span style="font-size:24px;">🪙</span>
							<span style="font-size:20px; font-weight:900; color:#b45309;">+<?php echo floatval( $notif_data['amount'] ); ?> سکه</span>
							<span style="font-size:12px; color:#92400e; font-weight:bold;">
								<?php echo $is_goal_gift ? 'به صندوق هدفت اضافه شد' : 'به موجودی کیفت واریز شد'; ?>
							</span>
						</div>
					<?php endif; ?>

					<?php if ( $is_goal_gift && ! empty( $notif_data['goal_title'] ) ) : ?>
						<div style="font-size:13px; color:#1e40af; font-weight:bold; margin-bottom:12px;">
							🎯 برای هدف رویایی: «<?php echo esc_html( $notif_data['goal_title'] ); ?>»
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $notif_data['note'] ) ) : ?>
						<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px; font-size:13px; color:#334155; line-height:1.6; margin-bottom:20px; font-style:italic;">
							«<?php echo esc_html( $notif_data['note'] ); ?>»
						</div>
					<?php endif; ?>

					<!-- دکمه تایید صریح و خروج از سد ورودی -->
					<button type="button" id="btn_dismiss_modal_gate" onclick="fmsDismissModalGate(<?php echo intval( $active_modal_notif->id ); ?>)" style="background:linear-gradient(135deg, #10b981, #059669); color:#ffffff; border:none; width:100%; padding:14px; border-radius:14px; font-size:14px; font-weight:800; cursor:pointer; box-shadow:0 4px 12px rgba(16,185,129,0.35); display:inline-flex; align-items:center; justify-content:center; gap:8px;">
						<span>دیدم / خیلی متشکرم 💖</span>
					</button>
				</div>
			</div>
		</div>

		<style>
		@keyframes fmsModalGatePop {
			0% { opacity:0; transform:scale(0.85); }
			100% { opacity:1; transform:scale(1); }
		}
		body { overflow: hidden !important; }
		</style>

		<script>
		function fmsDismissModalGate(notifId) {
			var btn = document.getElementById('btn_dismiss_modal_gate');
			if (btn) {
				btn.disabled = true;
				btn.innerText = 'در حال ثبت...';
			}

			var formData = new FormData();
			formData.append('action', 'fms_dismiss_notification');
			formData.append('notif_id', notifId);
			formData.append('_ajax_nonce', '<?php echo esc_js( $notif_nonce ); ?>');

			var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

			fetch(ajaxUrl, {
				method: 'POST',
				body: formData,
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			})
			.then(function(res) { return res.json(); })
			.then(function(res) {
				var overlay = document.getElementById('fms-modal-gate-overlay');
				if (overlay) {
					overlay.style.transition = 'opacity 0.3s ease';
					overlay.style.opacity = '0';
					setTimeout(function() {
						overlay.remove();
						document.body.style.overflow = '';
					}, 300);
				}
			})
			.catch(function() {
				var overlay = document.getElementById('fms-modal-gate-overlay');
				if (overlay) {
					overlay.remove();
					document.body.style.overflow = '';
				}
			});
		}
		</script>
	<?php endif; ?>

	</div><!-- پایان fms-app-viewport -->