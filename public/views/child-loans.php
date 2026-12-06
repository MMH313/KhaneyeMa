<?php
/**
 * سربرگ اختصاصی وام و اقساط نوجوانان
 * بندهای ۳۷ و ۳۸ چک‌لیست نهایی نسخه ۱.۰
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$current_uid = get_current_user_id();
$current_url = esc_url( remove_query_arg( array( 'message', 'paged_loan' ) ) );

if ( class_exists( 'FMS_DB_Installer' ) && method_exists( 'FMS_DB_Installer', 'maybe_update_schema' ) ) {
	FMS_DB_Installer::maybe_update_schema();
}

// اجرای اتوماسیون هوشمند تسویه خودکار ۴۸ ساعته اقساط معوق (بند ۳۸)
if ( class_exists( 'FMS_Public' ) && method_exists( 'FMS_Public', 'auto_settle_overdue_installments' ) ) {
	FMS_Public::auto_settle_overdue_installments( $current_uid );
}

$loans_table        = $wpdb->prefix . 'fms_loans';
$installments_table = $wpdb->prefix . 'fms_loan_installments';
$wallets_table      = $wpdb->prefix . 'fms_wallets';

$wallet  = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $current_uid ) );
$balance = $wallet ? floatval( $wallet->balance ) : 0;

// ۱. محاسبات نوار آماری بالای صفحه (بند ۳۷ چک‌لیست)
$total_borrowed = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(amount) FROM {$loans_table} WHERE user_id = %d AND status IN ('active', 'overdue', 'paid')",
	$current_uid
) ) );

$pending_loan_amount = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(amount) FROM {$loans_table} WHERE user_id = %d AND status = 'pending'",
	$current_uid
) ) );

$remaining_debt = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(i.amount) 
	FROM {$installments_table} i 
	JOIN {$loans_table} l ON i.loan_id = l.id 
	WHERE l.user_id = %d AND i.status = 'pending'",
	$current_uid
) ) );
?>

<div class="fms-child-loans-wrap" style="width: 100%; box-sizing: border-box; font-family: inherit;">

	<!-- پیام‌های سیستم -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'loan_requested' ) : ?>
			<div style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				✅ درخواست وام با موفقیت برای بررسی و تایید والدین ارسال شد.
			</div>
		<?php elseif ( $_GET['message'] === 'inst_paid' ) : ?>
			<div style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				🎉 قسط مورد نظر با موفقیت پرداخت شد.
			</div>
		<?php elseif ( $_GET['message'] === 'insufficient_funds' ) : ?>
			<div style="background: #fef2f2; color: #991b1b; border-right: 4px solid #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				❌ موجودی کیف پول شما برای پرداخت این قسط کافی نیست!
			</div>
		<?php elseif ( $_GET['message'] === 'loan_failed' ) : ?>
			<div style="background: #fef2f2; color: #991b1b; border-right: 4px solid #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				❌ خطا در ارسال درخواست؛ لطفاً مبلغ و مدت بازپرداخت را به درستی تعیین کنید.
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- باکس آماری در بالا (بند ۳۷ چک‌لیست) -->
	<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 25px;">
		<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
			<div style="font-size: 11px; color: #64748b; margin-bottom: 4px;">💳 کل وام‌های دریافت‌شده</div>
			<div style="font-size: 16px; font-weight: bold; color: #1e293b;">
				<?php echo number_format( $total_borrowed ); ?> <span style="font-size: 11px; color: #64748b;">امتیاز</span>
			</div>
		</div>

		<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
			<div style="font-size: 11px; color: #64748b; margin-bottom: 4px;">⏳ در انتظار تایید والدین</div>
			<div style="font-size: 16px; font-weight: bold; color: #f59e0b;">
				<?php echo number_format( $pending_loan_amount ); ?> <span style="font-size: 11px; color: #64748b;">امتیاز</span>
			</div>
		</div>

		<div style="background: <?php echo $remaining_debt > 0 ? '#fef2f2' : '#f8fafc'; ?>; border: 1px solid <?php echo $remaining_debt > 0 ? '#fca5a5' : '#e2e8f0'; ?>; border-radius: 12px; padding: 14px; text-align: center;">
			<div style="font-size: 11px; color: <?php echo $remaining_debt > 0 ? '#991b1b' : '#64748b'; ?>; margin-bottom: 4px;">⚠️ مانده کل بدهی جاری اقساط</div>
			<div style="font-size: 16px; font-weight: bold; color: <?php echo $remaining_debt > 0 ? '#dc2626' : '#10b981'; ?>;">
				<?php echo number_format( $remaining_debt ); ?> <span style="font-size: 11px;">امتیاز</span>
			</div>
		</div>
	</div>

<!-- فرم درخواست وام جدید (بند ۳۷ چک‌لیست - WP-07 AJAX) -->
	<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin-bottom: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
		<h3 style="margin: 0 0 15px 0; font-size: 15px; font-weight: bold; color: #1e293b; display: flex; align-items: center; gap: 8px;">
			<span>🏦 درخواست وام امتیازی از والدین</span>
		</h3>

		<?php 
		$target_child_loans_url = add_query_arg( 'active_tab', 'tab-child-loans', remove_query_arg( array( 'message', 'paged_loan', 'active_tab' ), $current_url ) );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form">
			<input type="hidden" name="action" value="fms_request_loan">
			<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_child_loans_url ); ?>">
			<?php wp_nonce_field( 'fms_loan_action', 'fms_loan_nonce' ); ?>

			<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 15px; margin-bottom: 15px;">
				<div>
					<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">مبلغ وام (امتیاز):</label>
					<input type="number" name="loan_amount" min="10" step="5" placeholder="مثلاً: ۱۰۰" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px; box-sizing: border-box;">
				</div>

				<div>
					<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">مهلت بازپرداخت (هفته):</label>
					<select name="repayment_weeks" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px;">
						<option value="1">۱ هفته</option>
						<option value="2">۲ هفته</option>
						<option value="3">۳ هفته</option>
						<option value="4" selected>۴ هفته (یک ماه)</option>
						<option value="6">۶ هفته</option>
						<option value="8">۸ هفته (دو ماه)</option>
					</select>
				</div>

				<div>
					<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">تعداد اقساط:</label>
					<select name="installments_count" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px;">
						<option value="1">۱ قسط (یکجا)</option>
						<option value="2">۲ قسط</option>
						<option value="3">۳ قسط</option>
						<option value="4" selected>۴ قسط</option>
						<option value="6">۶ قسط</option>
					</select>
				</div>
			</div>

			<div style="margin-bottom: 15px;">
				<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">علت درخواست وام (برای چی می‌خواهی؟):</label>
				<input type="text" name="loan_reason" placeholder="مثلاً: خرید کتاب کمک‌آموزشی، پاداش بازی، هدف مشترک و ..." required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px; box-sizing: border-box;">
			</div>

			<button type="submit" style="background: #4f46e5; color: #ffffff; border: none; padding: 11px 24px; border-radius: 8px; font-size: 13px; font-weight: bold; cursor: pointer;">
				ارسال درخواست وام
			</button>
		</form>
	</div>

	<!-- باکس گزارش وام‌ها (در انتظار، در حال تسویه، تسویه‌شده) با اقساط و صفحه‌بندی ۲۰ تایی (بند ۳۸) -->
	<?php
	$per_page     = 20;
	$current_page = isset( $_GET['paged_loan'] ) ? max( 1, intval( $_GET['paged_loan'] ) ) : 1;
	$offset       = ( $current_page - 1 ) * $per_page;

	$total_user_loans = intval( $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(id) FROM {$loans_table} WHERE user_id = %d",
		$current_uid
	) ) );
	$total_loan_pages = ceil( $total_user_loans / $per_page );

	// استخراج با اولویت: در حال تسویه (active/overdue)، سپس در انتظار (pending)، سپس تسویه‌شده (paid)
	$my_loans = $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM {$loans_table} 
		WHERE user_id = %d 
		ORDER BY 
			CASE 
				WHEN status = 'overdue' THEN 1 
				WHEN status = 'active' THEN 2 
				WHEN status = 'pending' THEN 3 
				WHEN status = 'paid' THEN 4 
				ELSE 5 
			END ASC,
			id DESC 
		LIMIT %d OFFSET %d",
		$current_uid, $per_page, $offset
	) );
	?>

	<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
		<h3 style="margin: 0 0 15px 0; font-size: 15px; font-weight: bold; color: #1e293b;">📋 وضعیت و اقساط وام‌های من</h3>

		<?php if ( empty( $my_loans ) ) : ?>
			<p style="text-align: center; color: #94a3b8; font-size: 13px; margin: 30px 0;">تاکنون هیچ درخواست وامی ثبت نشده است.</p>
		<?php else : ?>
			<div style="display: flex; flex-direction: column; gap: 12px;">
				<?php foreach ( $my_loans as $ml ) : 
					$status_labels = array(
						'active'   => 'در حال تسویه',
						'pending'  => 'در انتظار تایید والد',
						'overdue'  => 'دارای قسط معوق',
						'paid'     => 'کاملاً تسویه شده',
						'rejected' => 'رد شده'
					);
					$status_bg = array(
						'active'   => '#eff6ff',
						'pending'  => '#fef3c7',
						'overdue'  => '#fee2e2',
						'paid'     => '#ecfdf5',
						'rejected' => '#f1f5f9'
					);
					$status_colors = array(
						'active'   => '#2563eb',
						'pending'  => '#d97706',
						'overdue'  => '#dc2626',
						'paid'     => '#059669',
						'rejected' => '#64748b'
					);

					// دریافت اقساط این وام
					$insts = $wpdb->get_results( $wpdb->prepare(
						"SELECT * FROM {$installments_table} WHERE loan_id = %d ORDER BY installment_number ASC",
						$ml->id
					) );
				?>
					<div style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; background: #fff;">
						<!-- هدر کارت افقی -->
						<div onclick="fmsToggleLoanAccordion(this)" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; padding: 14px 16px; background: #f8fafc; cursor: pointer; gap: 10px;">
							<div style="display: flex; align-items: center; gap: 12px;">
								<span style="font-size: 20px;">🏦</span>
								<div>
									<div style="font-size: 13px; font-weight: bold; color: #1e293b;">
										وام شماره <?php echo esc_html( $ml->id ); ?>: 
										<span style="color: #4f46e5;"><?php echo number_format( $ml->amount ); ?> امتیاز</span>
									</div>
									<div style="font-size: 11px; color: #64748b; margin-top: 2px;">
										علت: <em><?php echo ! empty( $ml->reason ) ? esc_html( $ml->reason ) : 'ذکر نشده'; ?></em> 
										| مدت: <?php echo esc_html( $ml->repayment_weeks ); ?> هفته 
										| اقساط: <?php echo esc_html( $ml->installments_count ); ?> قسط
									</div>
								</div>
							</div>

							<div style="display: flex; align-items: center; gap: 10px; margin-right: auto;">
								<span style="background: <?php echo $status_bg[$ml->status]; ?>; color: <?php echo $status_colors[$ml->status]; ?>; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: bold;">
									<?php echo esc_html( $status_labels[$ml->status] ); ?>
								</span>
								<span style="font-size: 12px; color: #94a3b8;">▼ اقساط</span>
							</div>
						</div>

						<!-- بخش بازشونده اقساط و دکمه پرداخت -->
						<div style="display: none; padding: 15px; border-top: 1px dashed #e2e8f0; background: #ffffff;">
							<?php if ( empty( $insts ) ) : ?>
								<p style="font-size: 12px; color: #94a3b8; margin: 0;">اقساط این وام پس از تایید توسط والدین زمان‌بندی خواهند شد.</p>
							<?php else : ?>
								<h4 style="margin: 0 0 10px 0; font-size: 12px; color: #475569;">جدول زمان‌بندی و پرداخت اقساط:</h4>
								<div style="display: flex; flex-direction: column; gap: 8px;">
									<?php foreach ( $insts as $ins ) : 
										$is_paid      = in_array( $ins->status, array( 'paid', 'auto_settled' ) );
										$is_overdue   = ( ! $is_paid && strtotime( $ins->due_date ) < time() );
										$inst_amount  = floatval( $ins->amount );
									?>
										<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; padding: 10px 14px; background: <?php echo $is_overdue ? '#fff1f2' : '#f8fafc'; ?>; border: 1px solid <?php echo $is_overdue ? '#fca5a5' : '#e2e8f0'; ?>; border-radius: 8px; font-size: 12px; gap: 8px;">
											<div>
												<strong>قسط <?php echo esc_html( $ins->installment_number ); ?>:</strong> 
												<span style="color: #0f172a; font-weight: bold; margin: 0 4px;"><?php echo number_format( $inst_amount ); ?> امتیاز</span>
												<span style="color: #64748b; font-size: 11px;">(موعد: <?php echo esc_html( wp_date( 'Y-m-d', strtotime( $ins->due_date ) ) ); ?>)</span>
											</div>

											<div style="display: flex; align-items: center; gap: 10px;">
												<?php if ( $ins->status === 'paid' ) : ?>
													<span style="color: #10b981; font-weight: bold; font-size: 11px;">✅ پرداخت شده</span>
												<?php elseif ( $ins->status === 'auto_settled' ) : ?>
													<span style="color: #6366f1; font-weight: bold; font-size: 11px;">🤖 تسویه خودکار ۴۸ ساعته</span>
												<?php elseif ( $is_overdue ) : ?>
													<span style="color: #dc2626; font-weight: bold; font-size: 11px;">⚠️ سررسید گذشته</span>
												<?php else : ?>
													<span style="color: #d97706; font-weight: bold; font-size: 11px;">⏳ در انتظار پرداخت</span>
												<?php endif; ?>

<!-- فرم پرداخت تکی قسط (WP-07 AJAX) -->
												<?php if ( ! $is_paid ) : ?>
													<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin: 0;">
														<input type="hidden" name="action" value="fms_pay_single_installment">
														<input type="hidden" name="installment_id" value="<?php echo esc_attr( $ins->id ); ?>">
														<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_child_loans_url ); ?>">
														<?php wp_nonce_field( 'fms_pay_inst_action', 'fms_pay_inst_nonce' ); ?>
														<button type="submit" <?php echo $balance < $inst_amount ? 'disabled' : ''; ?> style="background: #2563eb; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; font-size: 11px; font-weight: bold; cursor: <?php echo $balance < $inst_amount ? 'not-allowed' : 'pointer'; ?>; opacity: <?php echo $balance < $inst_amount ? '0.5' : '1'; ?>;" onclick="return confirm('آیا از پرداخت این قسط اطمینان دارید؟');">
															پرداخت این قسط
														</button>
													</form>
												<?php endif; ?>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- ناوبری صفحه‌بندی ۲۰ تایی -->
			<?php if ( $total_loan_pages > 1 ) : ?>
				<div style="display: flex; justify-content: center; gap: 6px; margin-top: 20px;">
					<?php for ( $p = 1; $p <= $total_loan_pages; $p++ ) : 
						$page_link = add_query_arg( array( 'paged_loan' => $p, 'active_tab' => 'tab-child-loans' ), $current_url );
					?>
						<a href="<?php echo esc_url( $page_link ); ?>" style="padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; <?php echo ( $p === $current_page ) ? 'background: #4f46e5; color: #fff;' : 'background: #f1f5f9; color: #475569;'; ?>">
							<?php echo $p; ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

<script>
function fmsToggleLoanAccordion(headerEl) {
	var bodyEl = headerEl.nextElementSibling;
	var lastSpan = headerEl.querySelector('span:last-child');
	if (bodyEl.style.display === 'none' || bodyEl.style.display === '') {
		bodyEl.style.display = 'block';
		if (lastSpan) lastSpan.innerText = '▲ بستن اقساط';
	} else {
		bodyEl.style.display = 'none';
		if (lastSpan) lastSpan.innerText = '▼ اقساط';
	}
}
</script>