<?php
/**
 * کارتابل تعهدات و بدهی‌های والد به فرزندان (Parent Commitments Desk)
 * نسخه ۱.۱.۰ - بندهای ۱۵ و ۱۶ چک‌لیست
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$purchases_table = $wpdb->prefix . 'fms_purchases';
$cashouts_table  = $wpdb->prefix . 'fms_cashouts';
$current_url     = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http' ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

// خواندن نرخ برابری هر امتیاز و واحد پولی
$point_rate = floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) );
$fiat_unit  = get_option( 'fms_point_currency_unit', 'تومان' );

// ۱. واکشی خریدهای فروشگاه در انتظار تحویل فیزیکی (بند ۱۵)
$pending_purchases = $wpdb->get_results( "
	SELECT p.*, u.display_name 
	FROM {$purchases_table} p 
	JOIN {$wpdb->users} u ON p.user_id = u.ID 
	WHERE p.status = 'pending_delivery' 
	ORDER BY p.id ASC
" );

// ۲. واکشی درخواست‌های نقد کردن تسویه‌نشده توسط والد (بند ۱۵)
$pending_cashouts = $wpdb->get_results( "
	SELECT c.*, u.display_name 
	FROM {$cashouts_table} c 
	JOIN {$wpdb->users} u ON c.user_id = u.ID 
	WHERE c.payout_status != 'paid' AND c.status = 'approved' 
	ORDER BY c.id ASC
" );

// محاسبات نوار آماری بالای کارتابل
$total_undelivered_items = count( $pending_purchases );
$total_pending_cash_points = 0.0;
$total_pending_cash_fiat   = 0.0;

foreach ( $pending_cashouts as $c ) {
	$pts = ! empty( $c->points_approved ) ? floatval( $c->points_approved ) : floatval( $c->points_requested );
	$total_pending_cash_points += $pts;
	$fiat = ! empty( $c->amount_fiat ) ? floatval( $c->amount_fiat ) : ( $pts * $point_rate );
	$total_pending_cash_fiat   += $fiat;
}
?>

<div class="fms-parent-commitments-wrap" style="width: 100%; box-sizing: border-box; font-family: inherit;">

	<!-- پیام‌های سیستم -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'item_delivered' ) : ?>
			<div style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				✅ پاداش با موفقیت به عنوان تحویل‌شده علامت‌گذاری شد.
			</div>
		<?php elseif ( $_GET['message'] === 'cashout_paid' ) : ?>
			<div style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				🎉 تسویه نقدی با موفقیت تایید و در سوابق فرزند ثبت گردید.
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- نوار خلاصه تعهدات والد -->
	<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin-bottom: 25px;">
		<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
			<div style="font-size: 12px; color: #64748b; margin-bottom: 6px;">🎁 جوایز در انتظار تحویل</div>
			<div style="font-size: 20px; font-weight: bold; color: <?php echo $total_undelivered_items > 0 ? '#ea580c' : '#10b981'; ?>;">
				<?php echo intval( $total_undelivered_items ); ?> <span style="font-size: 12px; font-weight: normal; color: #64748b;">مورد</span>
			</div>
		</div>

		<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
			<div style="font-size: 12px; color: #64748b; margin-bottom: 6px;">💵 مانده تعهدات نقدی والد</div>
			<div style="font-size: 20px; font-weight: bold; color: <?php echo $total_pending_cash_fiat > 0 ? '#dc2626' : '#10b981'; ?>;">
				<?php echo number_format( $total_pending_cash_fiat ); ?> <span style="font-size: 12px; font-weight: normal; color: #64748b;"><?php echo esc_html( $fiat_unit ); ?></span>
			</div>
			<div style="font-size: 11px; color: #94a3b8; margin-top: 3px;">
				(معادل <?php echo number_format( $total_pending_cash_points ); ?> امتیاز)
			</div>
		</div>
	</div>

	<!-- بخش ۱: جوایز فیزیکی و خریدهای تحویل‌نشده فروشگاه -->
	<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin-bottom: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
		<h3 style="margin: 0 0 15px 0; font-size: 15px; font-weight: bold; color: #1e293b; display: flex; align-items: center; gap: 8px;">
			<span>🎁 خریدهای فروشگاه (نیازمند تحویل فیزیکی)</span>
			<span style="font-size: 12px; font-weight: normal; color: #64748b; margin-right: auto;"><?php echo count( $pending_purchases ); ?> مورد در صف</span>
		</h3>

		<?php if ( empty( $pending_purchases ) ) : ?>
			<p style="text-align: center; color: #94a3b8; font-size: 13px; margin: 25px 0;">🎉 تمام جوایز خریداری‌شده به فرزندان تحویل داده شده است!</p>
		<?php else : ?>
			<div style="display: flex; flex-direction: column; gap: 10px;">
<?php foreach ( $pending_purchases as $item ) : 
					$created_time = strtotime( $item->created_at );
					$is_overdue_sla = ( ( current_time( 'timestamp' ) - $created_time ) >= ( 3 * 86400 ) ); // بیش از ۳ روز کامل (۷۲ ساعت)
					$is_mystery_prize = ( false !== strpos( $item->reward_title, 'جعبه شانس' ) || false !== strpos( $item->reward_title, 'شگفت‌زده‌ام کن' ) || intval( $item->reward_id ) === 0 );
				?>
					<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; background: <?php echo $is_overdue_sla ? '#fff1f2' : ( $is_mystery_prize ? '#fffbeb' : '#fffaf5' ); ?>; border: 1px solid <?php echo $is_overdue_sla ? '#f43f5e' : ( $is_mystery_prize ? '#fde68a' : '#fed7aa' ); ?>; padding: 14px 16px; border-radius: 10px; gap: 10px;">
						<div>
							<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
								<span style="font-size: 14px; font-weight: bold; color: <?php echo $is_overdue_sla ? '#be123c' : ( $is_mystery_prize ? '#b45309' : '#9a3412' ); ?>;">
									<?php echo esc_html( $item->reward_title ); ?>
								</span>
								<?php if ( $is_mystery_prize ) : ?>
									<span style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: bold;">
										🎰 جایزه تجربی جعبه شانس
									</span>
								<?php endif; ?>
								<?php if ( $is_overdue_sla ) : ?>
									<span style="background: #e11d48; color: #ffffff; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: bold; animation: pulse 2s infinite;">
										⚠️ بیش از ۳ روز در انتظار تحویل (تعهد والد)
									</span>
								<?php endif; ?>
							</div>
							<div style="font-size: 12px; color: #64748b; margin-top: 4px;">
								برنده/خریدار: <strong style="color: #0f172a;"><?php echo esc_html( $item->display_name ); ?></strong> | 
								<?php if ( $is_mystery_prize ) : ?>
									<span style="color:#059669; font-weight:bold;">رایگان (برد قرعه‌کشی)</span> | 
								<?php else : ?>
									امتیاز کسرشده: <strong><?php echo number_format( floatval( $item->points_paid ) ); ?></strong> | 
								<?php endif; ?>
								زمان ثبت: <?php echo esc_html( wp_date( 'Y/m/d H:i', $created_time ) ); ?>
							</div>
						</div>

<?php 
						$target_commitments_url = add_query_arg( 'active_tab', 'tab-parent-commitments', remove_query_arg( array( 'message', 'active_tab' ), $current_url ) );
						?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin: 0;">
							<input type="hidden" name="action" value="fms_mark_delivered">
							<input type="hidden" name="purchase_id" value="<?php echo esc_attr( $item->id ); ?>">
							<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_commitments_url ); ?>">
							<?php wp_nonce_field( 'fms_mark_delivered_action', 'fms_mark_delivered_nonce' ); ?>
							<button type="submit" style="background: #10b981; color: #ffffff; border: none; padding: 9px 18px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;" onclick="return confirm('آیا این جایزه را به صورت فیزیکی به فرزند تحویل دادید؟');">
								تحویل داده شد ✅
							</button>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- بخش ۲: تعهدات واریز نقدی (امتیازهای نقدشده نیازمند انتقال وجه) -->
	<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
		<h3 style="margin: 0 0 15px 0; font-size: 15px; font-weight: bold; color: #1e293b; display: flex; align-items: center; gap: 8px;">
			<span>💳 تسویه‌های نقدی (نیازمند واریز کارت‌به‌کارت یا دستی)</span>
			<span style="font-size: 12px; font-weight: normal; color: #64748b; margin-right: auto;"><?php echo count( $pending_cashouts ); ?> مورد در نوبت</span>
		</h3>

		<?php if ( empty( $pending_cashouts ) ) : ?>
			<p style="text-align: center; color: #94a3b8; font-size: 13px; margin: 25px 0;">🎉 هیچ بدهی نقدی تسویه‌نشده‌ای به فرزندان ندارید!</p>
		<?php else : ?>
			<div style="display: flex; flex-direction: column; gap: 10px;">
<?php foreach ( $pending_cashouts as $cash ) : 
					$pts_approved   = ! empty( $cash->points_approved ) ? floatval( $cash->points_approved ) : floatval( $cash->points_requested );
					$calc_fiat      = ! empty( $cash->amount_fiat ) ? floatval( $cash->amount_fiat ) : ( $pts_approved * $point_rate );
					$cash_created_ts = strtotime( $cash->created_at );
					$is_cash_sla_overdue = ( ( current_time( 'timestamp' ) - $cash_created_ts ) >= ( 3 * 86400 ) );
				?>
					<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; background: <?php echo $is_cash_sla_overdue ? '#fff1f2' : '#f0fdf4'; ?>; border: 1px solid <?php echo $is_cash_sla_overdue ? '#f43f5e' : '#bbf7d0'; ?>; padding: 14px 16px; border-radius: 10px; gap: 10px;">
						<div>
							<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
								<span style="font-size: 14px; font-weight: bold; color: <?php echo $is_cash_sla_overdue ? '#be123c' : '#166534'; ?>;">
									تسویه برای: <?php echo esc_html( $cash->display_name ); ?>
								</span>
								<?php if ( $is_cash_sla_overdue ) : ?>
									<span style="background: #e11d48; color: #ffffff; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: bold;">
										⚠️ بیش از ۳ روز معوق - اولویت پرداخت
									</span>
								<?php endif; ?>
							</div>
							<div style="font-size: 12px; color: #475569; margin-top: 4px;">
								مبلغ پرداختی: <strong style="color: #0f172a; font-size: 14px;"><?php echo number_format( $calc_fiat ); ?> <?php echo esc_html( $fiat_unit ); ?></strong> | 
								امتیاز کسرشده: <strong><?php echo number_format( $pts_approved ); ?></strong> | 
								تاریخ تایید: <?php echo esc_html( wp_date( 'Y/m/d H:i', $cash_created_ts ) ); ?>
							</div>
						</div>

<?php 
						$target_commitments_url = add_query_arg( 'active_tab', 'tab-parent-commitments', remove_query_arg( array( 'message', 'active_tab' ), $current_url ) );
						?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin: 0;">
							<input type="hidden" name="action" value="fms_mark_cashout_paid">
							<input type="hidden" name="cashout_id" value="<?php echo esc_attr( $cash->id ); ?>">
							<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_commitments_url ); ?>">
							<?php wp_nonce_field( 'fms_mark_cashout_paid_action', 'fms_mark_cashout_paid_nonce' ); ?>
							<button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 9px 18px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;" onclick="return confirm('آیا این مبلغ را به صورت نقدی یا کارت‌به‌کارت به فرزند پرداخت کردید؟');">
								واریز شد ✅
							</button>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
<?php endif; ?>
	</div>

	<!-- بخش ۳: راهنمای پاداش‌های رابطه‌محور و بدون هزینه مادی (اصلاح ۱۷ نسخه ۱.۲) -->
	<div style="background: linear-gradient(135deg, #f8fafc, #f1f5f9); border: 1px dashed #cbd5e1; border-radius: 14px; padding: 18px 20px; margin-top: 25px;">
		<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
			<h4 style="margin: 0; font-size: 14px; color: #1e293b; display: flex; align-items: center; gap: 8px;">
				<span>💡 ایده تربیتی: پاداش‌های رابطه‌محور (بدون هزینه مالی)</span>
			</h4>
			<a href="#tab-parent-store" onclick="if(typeof fmsOpenTab==='function'){fmsOpenTab(event, 'tab-parent-store'); return false;}" style="font-size: 12px; color: #2563eb; font-weight: bold; text-decoration: none; cursor: pointer;">
				➕ افزودن به فروشگاه والدین ←
			</a>
		</div>
		<p style="margin: 0 0 12px 0; font-size: 12px; color: #64748b; line-height: 1.6;">
			بهترین پاداش‌ها برای تعمیق پیوند خانواده، پاداش‌های تجربی هستند. می‌توانید موارد زیر را با قیمت‌های امتیازی مناسب در فروشگاه پاداش‌ها تعریف کنید:
		</p>
		<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
			<div style="background: #ffffff; border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 8px; font-size: 12px; color: #334155;">
				🎲 <strong>بازی رومیزی اختصاصی با پدر/مادر</strong>
			</div>
			<div style="background: #ffffff; border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 8px; font-size: 12px; color: #334155;">
				🚶‍♂️ <strong>پیاده‌روی دونفره عصرگاهی و گفتگو</strong>
			</div>
			<div style="background: #ffffff; border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 8px; font-size: 12px; color: #334155;">
				🧁 <strong>پخت کیک یا عصرانه مشترک آخر هفته</strong>
			</div>
		</div>
	</div>

</div>