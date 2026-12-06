<?php
/**
 * مدیریت وام‌ها در کادر اپلیکیشن والدین (موارد ۱۳، ۱۴ و ۱۵ چک‌لیست)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$loans_table        = $wpdb->prefix . 'fms_loans';
$installments_table = $wpdb->prefix . 'fms_loan_installments';
$current_url        = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

// ۱. درخواست‌های در انتظار تایید
$pending_loans = $wpdb->get_results( "
	SELECT l.*, u.display_name 
	FROM {$loans_table} l 
	JOIN {$wpdb->users} u ON l.user_id = u.ID 
	WHERE l.status = 'pending' 
	ORDER BY l.id ASC
" );

// ۲. تنظیمات صفحه‌بندی ۲۰ تایی (مورد ۱۵)
$per_page     = 20;
$current_page = isset( $_GET['loan_paged'] ) ? max( 1, intval( $_GET['loan_paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$total_loans = $wpdb->get_var( "SELECT COUNT(id) FROM {$loans_table} WHERE status != 'pending'" );
$total_pages = ceil( $total_loans / $per_page );

// ۳. سورت: وام‌های در حال تسویه (active/overdue) اول، سپس تسویه‌شده‌ها
$all_loans = $wpdb->get_results( $wpdb->prepare( "
	SELECT l.*, u.display_name 
	FROM {$loans_table} l 
	JOIN {$wpdb->users} u ON l.user_id = u.ID 
	WHERE l.status != 'pending' 
	ORDER BY 
		CASE 
			WHEN l.status = 'active' THEN 1 
			WHEN l.status = 'overdue' THEN 2 
			WHEN l.status = 'paid' THEN 3 
			ELSE 4 
		END, l.id DESC 
	LIMIT %d OFFSET %d
", $per_page, $offset ) );
?>

<div style="display:flex; flex-direction:column; gap:20px;">

	<!-- پیام‌های سیستم -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'loan_approved' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				✅ وام مورد نظر با موفقیت تایید و به کیف پول فرزند واریز شد.
			</div>
		<?php elseif ( $_GET['message'] === 'loan_rejected' ) : ?>
			<div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				❌ درخواست وام توسط والد رد شد.
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- باکس ۱: کارتابل درخواست‌های جدید با قابلیت ویرایش پیش از تایید (مورد ۱۳) -->
	<div style="background:#fff; border-radius:12px; padding:20px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
		<h3 style="margin-top:0; color:#0f172a; font-size:15px; border-bottom:2px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
			🔔 درخواست‌های وام رسیده (نیازمند بررسی و تعیین اقساط)
		</h3>

		<?php if ( empty( $pending_loans ) ) : ?>
			<p style="color:#64748b; font-size:13px; text-align:center; padding:15px;">هیچ درخواست وامی در انتظار تایید نیست.</p>
		<?php else : ?>
			<div style="display:flex; flex-direction:column; gap:12px;">
<?php 
				$target_loans_url = add_query_arg( 'active_tab', 'tab-parent-loans', remove_query_arg( array( 'message', 'active_tab' ), $current_url ) );
				foreach ( $pending_loans as $loan ) : 
				?>
					<div id="fms-loan-card-<?php echo esc_attr( $loan->id ); ?>" style="background:#faf5ff; border:1px solid #d8b4fe; border-radius:10px; padding:15px; transition: opacity 0.3s ease;">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="fmsProcessLoanAction(event, <?php echo esc_attr( $loan->id ); ?>)">
							<input type="hidden" name="action" value="fms_approve_loan">
							<input type="hidden" name="loan_id" value="<?php echo esc_attr( $loan->id ); ?>">
							<input type="hidden" name="loan_decision" id="loan_decision_<?php echo esc_attr( $loan->id ); ?>" value="approve">
							<input type="hidden" name="redirect_url" value="<?php echo esc_url( $target_loans_url ); ?>">
							<?php wp_nonce_field( 'fms_approve_loan_action', 'fms_approve_loan_nonce' ); ?>

							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; border-bottom:1px dashed #e9d5ff; padding-bottom:6px;">
								<strong style="color:#6b21a8; font-size:14px;"><?php echo esc_html( $loan->display_name ); ?></strong>
								<span style="font-size:11px; color:#64748b;">علت درخواست: <em><?php echo ! empty( $loan->reason ) ? esc_html( $loan->reason ) : 'ذکر نشده'; ?></em></span>
							</div>

							<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:10px; align-items:end;">
								<div>
									<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">امتیاز تاییدشده:</label>
									<input type="number" step="1" min="1" name="approved_amount" value="<?php echo esc_attr( floatval( $loan->amount ) ); ?>" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; box-sizing:border-box;">
								</div>
								<div>
									<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">مدت بازپرداخت (هفته):</label>
									<input type="number" min="1" max="12" name="approved_weeks" value="<?php echo esc_attr( intval( $loan->repayment_weeks ) ); ?>" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; box-sizing:border-box;">
								</div>
								<div>
									<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">تعداد اقساط:</label>
									<select name="approved_installments" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; box-sizing:border-box;">
										<?php for ( $i = 1; $i <= 6; $i++ ) : ?>
											<option value="<?php echo $i; ?>" <?php selected( $loan->installments_count, $i ); ?>><?php echo $i; ?> قسط</option>
										<?php endfor; ?>
									</select>
								</div>
								<div style="display:flex; gap:6px;">
									<button type="submit" onclick="document.getElementById('loan_decision_<?php echo esc_attr( $loan->id ); ?>').value='approve';" style="flex:1; background:#10b981; color:#fff; border:none; padding:9px; border-radius:6px; cursor:pointer; font-size:12px; font-weight:bold;">
										✅ تایید و واریز
									</button>
									<button type="submit" onclick="document.getElementById('loan_decision_<?php echo esc_attr( $loan->id ); ?>').value='reject'; return confirm('آیا از رد این وام مطمئن هستید؟');" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:9px 12px; border-radius:6px; cursor:pointer; font-size:12px; font-weight:bold;">
										رد
									</button>
								</div>
							</div>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- باکس ۲: گزارش آکاردئونی وضعیت وام‌ها و اقساط تفکیکی (موارد ۱۴ و ۱۵) -->
	<div style="background:#fff; border-radius:12px; padding:20px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
		<h3 style="margin-top:0; color:#0f172a; font-size:15px; border-bottom:2px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
			📊 گزارش وضعیت وام‌ها
		</h3>

		<?php if ( empty( $all_loans ) ) : ?>
			<p style="color:#64748b; font-size:13px; text-align:center; padding:15px;">هیچ وامی ثبت نشده است.</p>
		<?php else : ?>
			<div style="display:flex; flex-direction:column; gap:10px;">
				<?php foreach ( $all_loans as $l ) : 
					$status_colors = array( 'active' => '#2563eb', 'paid' => '#16a34a', 'overdue' => '#dc2626', 'rejected' => '#64748b' );
					$status_bg     = array( 'active' => '#eff6ff', 'paid' => '#f0fdf4', 'overdue' => '#fef2f2', 'rejected' => '#f8fafc' );
					$status_labels = array( 'active' => 'در حال تسویه', 'paid' => 'تسویه شده', 'overdue' => 'معوق', 'rejected' => 'رد شده' );

					// دریافت اقساط تفکیکی
					$installments = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$installments_table} WHERE loan_id = %d ORDER BY installment_number ASC", $l->id ) );
					$next_inst = $wpdb->get_row( $wpdb->prepare( "SELECT due_date FROM {$installments_table} WHERE loan_id = %d AND status = 'pending' ORDER BY installment_number ASC LIMIT 1", $l->id ) );
					$next_due_date = $next_inst ? wp_date( 'Y/m/d', strtotime( $next_inst->due_date ) ) : ( $l->due_date ? wp_date( 'Y/m/d', strtotime( $l->due_date ) ) : '—' );
				?>
					<!-- کارت افقی آکاردئونی (مورد ۱۴) -->
					<div style="border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
						<div onclick="fmsAppToggleLoanAccordion(this)" style="display:flex; justify-content:space-between; align-items:center; padding:12px 16px; background:#f8fafc; cursor:pointer; flex-wrap:wrap; gap:10px;">
							<div style="display:flex; align-items:center; gap:12px;">
								<span style="font-size:18px;">💳</span>
								<strong style="color:#1e293b; font-size:13px;"><?php echo esc_html( $l->display_name ); ?></strong>
								<span style="font-size:12px; color:#475569;">مانده: <strong style="color:#0f172a;"><?php echo floatval( $l->amount ); ?> امتیاز</strong></span>
								<span style="font-size:12px; color:#64748b;">سررسید بعدی: <strong><?php echo esc_html( $next_due_date ); ?></strong></span>
							</div>
							<div style="display:flex; align-items:center; gap:8px;">
								<span style="background:<?php echo $status_bg[$l->status]; ?>; color:<?php echo $status_colors[$l->status]; ?>; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:bold;">
									<?php echo $status_labels[$l->status]; ?>
								</span>
								<span style="font-size:12px; color:#94a3b8;">▼ مشاهده اقساط</span>
							</div>
						</div>

						<!-- بخش بازشونده اقساط تفکیکی -->
						<div style="display:none; padding:15px; background:#ffffff; border-top:1px dashed #cbd5e1;">
							<h4 style="margin:0 0 8px 0; font-size:12px; color:#475569;">جدول اقساط بازپرداخت:</h4>
							<?php if ( empty( $installments ) ) : ?>
								<p style="font-size:11px; color:#94a3b8; margin:0;">اقساط تفکیکی برای این وام موجود نیست.</p>
							<?php else : ?>
								<div style="display:flex; flex-direction:column; gap:6px;">
									<?php foreach ( $installments as $inst ) : 
										$is_paid = ( $inst->status === 'paid' );
										$is_late = ( ! $is_paid && strtotime( $inst->due_date ) < time() );
									?>
										<div style="display:flex; justify-content:space-between; align-items:center; padding:8px 12px; background:#f8fafc; border-radius:6px; font-size:12px; border:1px solid #e2e8f0;">
											<div>
												<strong>قسط <?php echo esc_html( $inst->installment_number ); ?>:</strong> 
												<span style="margin-right:5px;"><?php echo floatval( $inst->amount ); ?> امتیاز</span>
											</div>
											<div>
												<span style="color:#64748b; margin-left:10px;">سررسید: <?php echo esc_html( wp_date( 'Y/m/d', strtotime( $inst->due_date ) ) ); ?></span>
												<?php if ( $is_paid ) : ?>
													<span style="color:#16a34a; font-weight:bold;">✅ پرداخت شده</span>
												<?php elseif ( $is_late ) : ?>
													<span style="color:#dc2626; font-weight:bold;">⚠️ سررسید گذشته</span>
												<?php else : ?>
													<span style="color:#d97706; font-weight:bold;">⏳ در انتظار موعد</span>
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

			<!-- ناوبری صفحه‌بندی ۲۰ تایی (مورد ۱۵) -->
			<?php if ( $total_pages > 1 ) : ?>
				<div style="display:flex; justify-content:center; gap:6px; margin-top:20px;">
					<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'loan_paged' => $p, 'active_tab' => 'tab-parent-loans' ) ) ); ?>" style="padding:6px 12px; border-radius:6px; font-size:12px; text-decoration:none; font-weight:bold; background:<?php echo ( $p === $current_page ) ? '#2563eb' : '#f1f5f9'; ?>; color:<?php echo ( $p === $current_page ) ? '#fff' : '#475569'; ?>;">
							<?php echo $p; ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

<script>
function fmsAppToggleLoanAccordion(headerEl) {
	var bodyEl = headerEl.nextElementSibling;
	var arrowSpan = headerEl.querySelector('span:last-child');
	if (bodyEl.style.display === 'none' || bodyEl.style.display === '') {
		bodyEl.style.display = 'block';
		if (arrowSpan) arrowSpan.innerText = '▲ بستن اقساط';
	} else {
		bodyEl.style.display = 'none';
		if (arrowSpan) arrowSpan.innerText = '▼ مشاهده اقساط';
	}
}

// پردازش ایجکس و درجا برای تایید یا رد وام والدین (v1.4.2)
function fmsProcessLoanAction(e, loanId) {
	e.preventDefault();
	var form = e.target;
	var submitBtns = form.querySelectorAll('button[type="submit"]');
	submitBtns.forEach(function(btn) {
		btn.disabled = true;
		btn.style.opacity = '0.6';
	});

	var formData = new FormData(form);
	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(r) { return r.json(); })
	.then(function(res) {
		if (res.success) {
			if (typeof fmsShowToast === 'function') {
				fmsShowToast(res.data.message || 'عملیات با موفقیت انجام شد.', 'success', 2500);
			} else {
				alert(res.data.message || 'عملیات انجام شد.');
			}
			
			// انیمیشن محوشدن کارت و بازنشانی بخش کارتابل
			var card = document.getElementById('fms-loan-card-' + loanId);
			if (card) {
				card.style.opacity = '0';
				setTimeout(function() {
					window.location.reload();
				}, 600);
			} else {
				window.location.reload();
			}
		} else {
			alert(res.data ? res.data.message : 'خطا در پردازش درخواست وام.');
			submitBtns.forEach(function(btn) {
				btn.disabled = false;
				btn.style.opacity = '1';
			});
		}
	})
	.catch(function() {
		// فال‌بک ارسال فرم سنتی در صورت قطع شبکه
		form.submit();
	});
}
</script>