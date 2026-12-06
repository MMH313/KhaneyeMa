<?php
/**
 * پوسته یکپارچه صفحه سربرگی تنظیمات سامانه (v1.3.0)
 * معماری تفکیک مدیریت محتوا از تنظیمات سیستم (SPEC-01 / SPEC-02)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( 'شما اجازه دسترسی به تنظیمات سامانه را ندارید.' );
}

$active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'members';

$tabs = array(
	'members'  => array( 'title' => '👥 اعضای خانواده', 'icon' => 'dashicons-groups' ),
	'schedule' => array( 'title' => '⏰ زمان‌بندی و وظایف', 'icon' => 'dashicons-clock' ),
	'levels'   => array( 'title' => '🎯 سطوح و گیمیفیکیشن', 'icon' => 'dashicons-awards' ),
	'economy'  => array( 'title' => '💰 نرخ‌ها و اقتصاد', 'icon' => 'dashicons-money-alt' ),
);
?>

<div class="wrap fms-admin-settings-wrap" style="direction: rtl;">
	<h1 class="wp-heading-inline">⚙️ تنظیمات جامع سامانه همکاری خانه ما</h1>
	<p style="color: #64748b; font-size: 13px; margin: 4px 0 15px 0;">
		پیکربندی هویت اعضا، تعاریف بنیادین، نرخ‌های مالی و قوانین سامانه به صورت تفکیک‌شده از مدیریت روزمره.
	</p>
	<hr class="wp-header-end">

	<!-- نوار سربرگ‌های ناوبری تنظیمات -->
	<h2 class="nav-tab-wrapper" style="margin-bottom: 20px;">
		<?php foreach ( $tabs as $tab_key => $tab_data ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=fms-settings&tab=' . $tab_key ) ); ?>" 
			   class="nav-tab <?php echo ( $active_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>"
			   style="font-size: 13px; font-weight: 600; padding: 7px 14px;">
				<?php echo esc_html( $tab_data['title'] ); ?>
			</a>
		<?php endforeach; ?>
	</h2>

	<!-- محتوای سربرگ فعال -->
	<div class="fms-settings-tab-content">
		<?php
		switch ( $active_tab ) {
			case 'members':
				$members_view = FMS_PLUGIN_DIR . 'admin/views/members-manager.php';
				if ( file_exists( $members_view ) ) {
					include $members_view;
				} else {
					echo '<div class="notice notice-error"><p>فایل ماژول اعضای خانواده یافت نشد.</p></div>';
				}
				break;

case 'schedule':
				$tasks_rules = FMS_Admin::get_tasks_rules_settings();
				$slots       = $tasks_rules['slots'];
				?>
				<?php if ( isset( $_GET['message'] ) && 'tasks_rules_saved' === $_GET['message'] ) : ?>
					<div class="notice notice-success is-dismissible" style="margin-bottom: 20px;"><p>تنظیمات زمان‌بندی و قوانین وظایف با موفقیت ذخیره شد.</p></div>
				<?php endif; ?>

				<div class="fms-card" style="background:#fff; padding:25px; border:1px solid #cbd5e1; border-radius:12px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="fms_save_tasks_rules">
						<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-settings&tab=schedule' ) ); ?>">
						<?php wp_nonce_field( 'fms_tasks_rules_action', 'fms_tasks_rules_nonce' ); ?>

						<h3 style="margin-top:0; font-size:15px; color:#0f172a; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
							⏰ بازه‌های زمانی شناور روزانه (اسلات‌های اجرای وظایف)
						</h3>
						<p style="color:#64748b; font-size:12px; margin-bottom:18px;">
							وظایف بر اساس این ۴ بازه در طول روز زمان‌بندی می‌شوند. کارهای شکار (Bounty) تا فرا رسیدن زمان شیفت قفل خواهند بود.
						</p>

						<table class="wp-list-table widefat fixed striped" style="margin-bottom:24px; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
							<thead>
								<tr style="background:#f8fafc;">
									<th style="width: 140px;">بازه زمانی</th>
									<th style="width: 220px;">عنوان نمایشی</th>
									<th style="width: 130px; text-align:center;">ساعت شروع</th>
									<th style="width: 130px; text-align:center;">ساعت پایان</th>
									<th style="width: 100px; text-align:center;">فعال</th>
								</tr>
							</thead>
							<tbody>
								<?php
								$slot_icons = array( 'morning' => '🌅', 'afternoon' => '☀️', 'evening' => '🌇', 'night' => '🌙' );
								foreach ( $slots as $slot_key => $slot_val ) :
									$icon = isset( $slot_icons[ $slot_key ] ) ? $slot_icons[ $slot_key ] : '⏰';
								?>
									<tr>
										<td style="font-weight:700; color:#334155; vertical-align:middle;">
											<?php echo $icon . ' ' . esc_html( ucfirst( $slot_key ) ); ?>
										</td>
										<td style="vertical-align:middle;">
											<input type="text" name="slots[<?php echo esc_attr( $slot_key ); ?>][title]" value="<?php echo esc_attr( $slot_val['title'] ); ?>" class="widefat" style="height:34px; border-radius:6px;">
										</td>
										<td style="text-align:center; vertical-align:middle;">
											<input type="time" name="slots[<?php echo esc_attr( $slot_key ); ?>][start]" value="<?php echo esc_attr( $slot_val['start'] ); ?>" style="height:34px; border-radius:6px; direction:ltr; text-align:center;">
										</td>
										<td style="text-align:center; vertical-align:middle;">
											<input type="time" name="slots[<?php echo esc_attr( $slot_key ); ?>][end]" value="<?php echo esc_attr( $slot_val['end'] ); ?>" style="height:34px; border-radius:6px; direction:ltr; text-align:center;">
										</td>
										<td style="text-align:center; vertical-align:middle;">
											<input type="checkbox" name="slots[<?php echo esc_attr( $slot_key ); ?>][active]" value="1" <?php checked( $slot_val['active'], 1 ); ?> style="transform: scale(1.2);">
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>

						<h3 style="font-size:15px; color:#0f172a; border-bottom:1px solid #e2e8f0; padding-bottom:10px; margin-top:25px;">
							📅 تنظیمات ماتریس جدول زمان‌بندی روزانه ۱۸ ساعته (v1.4.1)
						</h3>

						<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:18px; margin-top:15px; margin-bottom:20px;">
							<div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:15px;">
								<label style="display:flex; align-items:center; gap:8px; font-size:13px; font-weight:700; color:#166534; cursor:pointer;">
									<input type="checkbox" name="enable_daily_schedule" value="1" <?php checked( get_option( 'fms_enable_daily_schedule', 1 ), 1 ); ?> style="transform: scale(1.2);">
									فعال‌سازی ماژول جدول زمان‌بندی ۱۸ ساعته
								</label>
								<small style="color:#15803d; font-size:11px; display:block; margin-top:6px;">
									نمایش ماتریس ۷۲ اسلاتی و خط زمان تعاملی در کانتینر فرزندان و پنل والدین.
								</small>
							</div>

							<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:15px;">
								<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
									محدوده ساعت کاری ماتریس روزانه:
								</label>
								<div style="display:flex; align-items:center; gap:8px;">
									<input type="time" name="matrix_start_hour" value="<?php echo esc_attr( get_option( 'fms_matrix_start_hour', '06:00' ) ); ?>" style="height:34px; border-radius:6px; direction:ltr; text-align:center; flex:1;">
									<span style="font-size:12px; color:#64748b;">تا</span>
									<input type="time" name="matrix_end_hour" value="<?php echo esc_attr( get_option( 'fms_matrix_end_hour', '24:00' ) ); ?>" style="height:34px; border-radius:6px; direction:ltr; text-align:center; flex:1;">
								</div>
								<small style="color:#64748b; font-size:11px; display:block; margin-top:5px;">
									پیش‌فرض استاندارد سامانه از ساعت ۰۶:۰۰ صبح تا ۲۴:۰۰ شب (۱۸ ساعت فعال) است.
								</small>
							</div>

							<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:15px;">
								<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
									سقف کارهای خرد در هر اسلات ۱۵ دقیقه‌ای:
								</label>
								<input type="number" name="max_micro_tasks_per_slot" min="1" max="5" value="<?php echo esc_attr( get_option( 'fms_max_micro_tasks_per_slot', 3 ) ); ?>" style="width:100%; height:36px; border-radius:6px;">
								<small style="color:#64748b; font-size:11px; display:block; margin-top:5px;">
									حداکثر تعداد کارهای زیر ۱۵ دقیقه که می‌توانند در یک اسلات مشترک قرار گیرند (پیش‌فرض ۳ کار).
								</small>
							</div>
						</div>

						<h3 style="font-size:15px; color:#0f172a; border-bottom:1px solid #e2e8f0; padding-bottom:10px; margin-top:25px;">
							⚖️ قوانین انحراف زمان و اتوماسیون وظایف
						</h3>

						<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:18px; margin-top:15px;">
							<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:15px;">
								<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
									سقف مجاز انحراف زمان (%):
								</label>
								<input type="number" name="max_deviation_percent" min="0" max="100" value="<?php echo esc_attr( $tasks_rules['max_deviation_percent'] ); ?>" style="width:100%; height:36px; border-radius:6px;">
								<small style="color:#64748b; font-size:11px; display:block; margin-top:5px;">
									در صورتی که زمان واقعی فرزند بیش از این درصد از زمان تخمینی والد بیشتر شود، فیلد «توجیه انحراف زمان» برای او اجباری می‌شود.
								</small>
							</div>

							<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:15px;">
								<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
									ساعت اجرای کران‌جاب کارهای فردا:
								</label>
								<select name="cron_hour" style="width:100%; height:36px; border-radius:6px;">
									<?php for ( $h = 18; $h <= 23; $h++ ) : ?>
										<option value="<?php echo $h; ?>" <?php selected( $tasks_rules['cron_hour'], $h ); ?>>ساعت <?php echo sprintf( '%02d:00', $h ); ?> شب</option>
									<?php endfor; ?>
								</select>
								<small style="color:#64748b; font-size:11px; display:block; margin-top:5px;">
									ساعتی که سیستم وظایف تکرارشونده را برای روز بعد نمونه‌برداری و آماده می‌کند (پیش‌فرض ۲۳:۰۰).
								</small>
							</div>

							<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:15px;">
								<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
									مهلت تایید خودکار وظایف (ساعت):
								</label>
								<input type="number" name="auto_approve_hours" min="12" max="168" value="<?php echo esc_attr( $tasks_rules['auto_approve_hours'] ); ?>" style="width:100%; height:36px; border-radius:6px;">
								<small style="color:#64748b; font-size:11px; display:block; margin-top:5px;">
									اگر والد کاری را ظرف این مدت بررسی نکند، با نمره کامل تایید سیستمی می‌شود (پیش‌فرض ۴۸ ساعت).
								</small>
							</div>
						</div>

						<div style="margin-top:25px; padding-top:15px; border-top:1px solid #e2e8f0;">
							<button type="submit" class="button button-primary" style="height:38px; padding:0 24px; font-size:13px; font-weight:700;">
								💾 ذخیره تنظیمات زمان‌بندی و وظایف
							</button>
						</div>
					</form>
				</div>
				<?php
				break;

			case 'levels':
				echo '<div class="fms-card" style="background:#fff; padding:25px; border:1px solid #ccd0d4; border-radius:8px;">';
				echo '<h3>🎯 سطوح و گیمیفیکیشن (در دست استقرار در فاز ۴)</h3>';
				echo '<p style="color:#64748b;">پیکربندی ۱۱ سطح بازی‌وار، نشان‌های کودک/نوجوان، آستانه‌ها و ضرایب استمرار در این سربرگ متمرکز خواهد شد.</p>';
				echo '</div>';
				break;

case 'economy':
				$economy_settings = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_economy_settings' )
					? FMS_Admin::get_economy_settings()
					: array();

				$point_rate    = isset( $economy_settings['point_rate'] ) ? floatval( $economy_settings['point_rate'] ) : floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) );
				$currency_unit = isset( $economy_settings['currency_unit'] ) ? sanitize_text_field( $economy_settings['currency_unit'] ) : sanitize_text_field( get_option( 'fms_point_currency_unit', 'تومان' ) );
				$max_cashout   = isset( $economy_settings['max_cashout_per_request'] ) ? intval( $economy_settings['max_cashout_per_request'] ) : 100;
				$freeze_price  = isset( $economy_settings['freeze_price'] ) ? intval( $economy_settings['freeze_price'] ) : 30;
				?>
				<?php if ( isset( $_GET['message'] ) && 'economy_settings_saved' === $_GET['message'] ) : ?>
					<div class="notice notice-success is-dismissible" style="margin-bottom: 20px;"><p>تنظیمات سیاست‌های مالی و اقتصاد خانوادگی با موفقیت ذخیره شد.</p></div>
				<?php endif; ?>

				<div class="fms-card" style="background:#fff; padding:25px; border:1px solid #cbd5e1; border-radius:12px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
					<div style="border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 20px;">
						<h3 style="margin:0; color:#0f172a; font-size:16px;">💰 سیاست‌های مالی و اقتصاد خانوادگی</h3>
						<p style="margin:4px 0 0 0; color:#64748b; font-size:12px;">نرخ تبدیل امتیاز به وجه واقعی، سقف درخواست تسویه نقدی فرزندان و بهای سپرهای محافظ استمرار.</p>
					</div>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="fms_save_economy_settings">
						<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-settings&tab=economy' ) ); ?>">
						<?php wp_nonce_field( 'fms_save_economy_action', 'fms_save_economy_nonce' ); ?>

						<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
							
							<!-- ۱. نرخ برابری هر امتیاز -->
							<div class="fms-form-group">
								<label style="display:block; font-size:12px; font-weight:bold; color:#334155; margin-bottom:6px;">ارزش مالی هر ۱ امتیاز:</label>
								<div style="display:flex; align-items:center; gap:8px;">
									<input type="number" step="100" min="0" name="point_rate" value="<?php echo esc_attr( $point_rate ); ?>" style="flex:1; height:36px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; text-align:center; font-weight:bold;" required>
									<select name="currency_unit" style="height:36px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; background:#fff;">
										<option value="تومان" <?php selected( $currency_unit, 'تومان' ); ?>>تومان</option>
										<option value="ریال" <?php selected( $currency_unit, 'ریال' ); ?>>ریال</option>
									</select>
								</div>
								<small style="color:#64748b; font-size:11px; display:block; margin-top:4px;">* مبنای محاسبه معادل ریالی/تومانی در زمان ثبت درخواست تسویه نقدی فرزندان.</small>
							</div>

							<!-- ۲. سقف نقد کردن امتیاز در هر درخواست -->
							<div class="fms-form-group">
								<label style="display:block; font-size:12px; font-weight:bold; color:#334155; margin-bottom:6px;">سقف تسویه نقد در هر درخواست (امتیاز):</label>
								<input type="number" min="10" max="5000" name="max_cashout_per_request" value="<?php echo esc_attr( $max_cashout ); ?>" style="width:100%; height:36px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; text-align:center; font-weight:bold;" required>
								<small style="color:#64748b; font-size:11px; display:block; margin-top:4px;">* حداکثر امتیازی که فرزند می‌تواند در یک درخواست تبدیل به پول نقد کند.</small>
							</div>

							<!-- ۳. بهای خرید سپر محافظ استمرار -->
							<div class="fms-form-group">
								<label style="display:block; font-size:12px; font-weight:bold; color:#334155; margin-bottom:6px;">بهای خرید سپر محافظ استمرار 🛡️ (امتیاز):</label>
								<input type="number" min="5" max="500" name="freeze_price" value="<?php echo esc_attr( $freeze_price ); ?>" style="width:100%; height:36px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; text-align:center; font-weight:bold;" required>
								<small style="color:#64748b; font-size:11px; display:block; margin-top:4px;">* بهای کسرشده از کیف پول فرزند هنگام خرید سپر انجماد زنجیره در فروشگاه.</small>
							</div>

						</div>

						<!-- دکمه ذخیره تنظیمات -->
						<div style="margin-top: 25px; padding-top: 15px; border-top: 1px dashed #e2e8f0; display:flex; justify-content:flex-end;">
							<button type="submit" class="button button-primary" style="background:#2563eb; border-color:#1d4ed8; height:38px; padding:0 24px; font-weight:bold; font-size:13px; border-radius:8px;">
								💾 ذخیره تنظیمات اقتصاد
							</button>
						</div>
					</form>
				</div>
				<?php
				break;

			default:
				echo '<div class="notice notice-warning"><p>سربرگ انتخابی معتبر نمی‌باشد.</p></div>';
				break;
		}
		?>
	</div>
</div>