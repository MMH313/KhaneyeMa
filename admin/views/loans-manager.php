<?php
/**
 * مدیریت مستقل وام‌های والدین در پیشخوان وردپرس
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$loans_table        = $wpdb->prefix . 'fms_loans';
$installments_table = $wpdb->prefix . 'fms_loan_installments';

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
$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$total_loans = $wpdb->get_var( "SELECT COUNT(id) FROM {$loans_table} WHERE status != 'pending'" );
$total_pages = ceil( $total_loans / $per_page );

// ۳. گزارش وام‌ها با ترتیب: در حال تسویه (active)، معوق (overdue)، سپس تسویه‌شده (paid/rejected)
$report_loans = $wpdb->get_results( $wpdb->prepare( "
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

<div class="wrap" style="direction: rtl; max-width: 100%;">
	<h1 class="wp-heading-inline">مدیریت وام‌ها و اعتبارات فرزندان</h1>
	<hr class="wp-header-end">

	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'loan_approved' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ وام با موفقیت تایید و مبلغ به کیف پول فرزند واریز گردید.</p></div>
		<?php elseif ( $_GET['message'] === 'loan_rejected' ) : ?>
			<div class="notice notice-error is-dismissible"><p>❌ درخواست وام رد شد.</p></div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- بخش ۱: کارتابل درخواست‌های جدید با قابلیت ویرایش پیش از تایید (مورد ۱۳) -->
	<div class="postbox" style="margin-top: 20px; width: 100%;">
		<div class="postbox-header"><h2 class="hndle"><span style="color: #7c3aed;">🔔 درخواست‌های وام در انتظار بررسی</span></h2></div>
		<div class="inside" style="padding: 15px;">
			<?php if ( empty( $pending_loans ) ) : ?>
				<p style="color: #64748b; text-align: center; margin: 15px 0;">هیچ درخواست وامی در انتظار تایید نیست.</p>
			<?php else : ?>
				<div style="display: flex; flex-direction: column; gap: 15px;">
					<?php foreach ( $pending_loans as $pl ) : ?>
						<div style="background: #faf5ff; border: 1px solid #d8b4fe; border-radius: 10px; padding: 15px;">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="fms_approve_loan">
								<input type="hidden" name="loan_id" value="<?php echo esc_attr( $pl->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-loans' ) ); ?>">
								<?php wp_nonce_field( 'fms_approve_loan_action', 'fms_approve_loan_nonce' ); ?>

								<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px dashed #e9d5ff; padding-bottom: 8px;">
									<div>
										<strong style="font-size: 15px; color: #581c87;"><?php echo esc_html( $pl->display_name ); ?></strong>
										<span style="font-size: 12px; color: #6b21a8; margin-right: 8px;">تاریخ ثبت: <?php echo esc_html( wp_date( 'Y/m/d', strtotime( $pl->created_at ) ) ); ?></span>
									</div>
									<div style="font-size: 12px; color: #475569;">
										علت درخواست: <em><?php echo ! empty( $pl->reason ) ? esc_html( $pl->reason ) : 'ذکر نشده'; ?></em>
									</div>
								</div>

								<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; align-items: end; margin-bottom: 12px;">
									<div>
										<label style="font-size: 11px; font-weight: bold; color: #475569; display: block; margin-bottom: 4px;">مبلغ مورد تایید (امتیاز):</label>
										<input type="number" step="1" min="1" name="approved_amount" value="<?php echo esc_attr( floatval( $pl->amount ) ); ?>" class="widefat" required>
									</div>
									<div>
										<label style="font-size: 11px; font-weight: bold; color: #475569; display: block; margin-bottom: 4px;">مدت بازپرداخت (هفته):</label>
										<input type="number" min="1" max="12" name="approved_weeks" value="<?php echo esc_attr( intval( $pl->repayment_weeks ) ); ?>" class="widefat" required>
									</div>
									<div>
										<label style="font-size: 11px; font-weight: bold; color: #475569; display: block; margin-bottom: 4px;">تعداد اقساط:</label>
										<select name="approved_installments" class="widefat">
											<?php for ( $i = 1; $i <= 6; $i++ ) : ?>
												<option value="<?php echo $i; ?>" <?php selected( $pl->installments_count, $i ); ?>><?php echo $i; ?> قسط</option>
											<?php endfor; ?>
										</select>
									</div>
									<div style="display: flex; gap: 8px;">
										<button type="submit" name="loan_decision" value="approve" class="button button-primary" style="flex: 1;">✅ تایید و واریز</button>
										<button type="submit" name="loan_decision" value="reject" class="button button-link-delete" style="color: #dc2626;" onclick="return confirm('آیا از رد این وام مطمئن هستید؟');">رد درخواست</button>
									</div>
								</div>
							</form>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- بخش ۲: گزارش آکاردئونی وضعیت وام‌ها با اقساط تفکیکی و صفحه‌بندی ۲۰ تایی (موارد ۱۴ و ۱۵) -->
	<div class="postbox" style="margin-top: 20px; width: 100%;">
		<div class="postbox-header"><h2 class="hndle"><span>📊 گزارش جامع وضعیت وام‌ها</span></h2></div>
		<div class="inside" style="padding: 15px;">
			<?php if ( empty( $report_loans ) ) : ?>
				<p style="color: #64748b; text-align: center; margin: 15px 0;">هیچ سابقه وامی در سیستم یافت نشد.</p>
			<?php else : ?>
				<div style="display: flex; flex-direction: column; gap: 10px;">
					<?php foreach ( $report_loans as $rl ) : 
						$status_labels = array( 'active' => 'در حال تسویه', 'paid' => 'تسویه شده', 'overdue' => 'معوق', 'rejected' => 'رد شده' );
						$status_bg     = array( 'active' => '#dbeafe', 'paid' => '#dcfce7', 'overdue' => '#fee2e2', 'rejected' => '#f1f5f9' );
						$status_colors = array( 'active' => '#1d4ed8', 'paid' => '#15803d', 'overdue' => '#b91c1c', 'rejected' => '#64748b' );

						// دریافت اقساط این وام
						$installments = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$installments_table} WHERE loan_id = %d ORDER BY installment_number ASC", $rl->id ) );
						
						// سررسید قسط بعدی
						$next_installment = $wpdb->get_row( $wpdb->prepare( "SELECT due_date FROM {$installments_table} WHERE loan_id = %d AND status = 'pending' ORDER BY installment_number ASC LIMIT 1", $rl->id ) );
						$next_due_date = $next_installment ? wp_date( 'Y/m/d', strtotime( $next_installment->due_date ) ) : ( $rl->due_date ? wp_date( 'Y/m/d', strtotime( $rl->due_date ) ) : '—' );
					?>
<!-- کارت افقی آکاردئونی (مورد ۱۴ - WP-07) -->
						<div style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
							<div onclick="fmsToggleAccordion(this)" style="display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; cursor: pointer; background: #f8fafc; user-select: none;">
								<div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
									<span style="font-size: 20px;">💳</span>
									<div>
										<strong style="color: #1e293b; font-size: 14px;">👤 <?php echo esc_html( $rl->display_name ); ?></strong>
										<span style="font-size: 11px; color: #94a3b8; margin-right: 6px;">(وام شماره #<?php echo $rl->id; ?>)</span>
									</div>
									<span style="font-size: 12px; color: #475569; background: #f1f5f9; padding: 2px 8px; border-radius: 6px;">
										مبلغ کل: <strong style="color: #0f172a;"><?php echo floatval( $rl->amount ); ?> امتیاز</strong>
									</span>
									<span style="font-size: 12px; color: #64748b;">
										سررسید بعدی: <strong style="color: #2563eb;"><?php echo esc_html( $next_due_date ); ?></strong>
									</span>
								</div>
								<div style="display: flex; align-items: center; gap: 10px;">
									<span style="font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 8px; background: <?php echo $status_bg[$rl->status]; ?>; color: <?php echo $status_colors[$rl->status]; ?>;">
										<?php echo esc_html( $status_labels[$rl->status] ); ?>
									</span>
									<span class="fms-accordion-arrow" style="font-size: 12px; color: #64748b; font-weight: bold;">▼ مشاهده اقساط</span>
								</div>
							</div>

							<!-- بخش بازشونده جزئیات اقساط -->
							<div style="display: none; padding: 15px; border-top: 1px dashed #cbd5e1; background: #ffffff;">
								<h4 style="margin: 0 0 10px 0; font-size: 12px; color: #475569;">جزئیات تک‌تک اقساط بازپرداخت:</h4>
								<?php if ( empty( $installments ) ) : ?>
									<p style="font-size: 12px; color: #94a3b8; margin: 0;">اقساط تفکیکی برای این وام ثبت نشده است.</p>
								<?php else : ?>
									<table class="wp-list-table widefat fixed striped" style="font-size: 12px;">
										<thead>
											<tr>
												<th>شماره قسط</th>
												<th>مبلغ قسط</th>
												<th>موعد سررسید</th>
												<th>تاریخ پرداخت</th>
												<th>وضعیت</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $installments as $inst ) : 
												$inst_status_label = ( $inst->status === 'paid' ) ? 'پرداخت شده' : ( ( strtotime( $inst->due_date ) < time() ) ? 'سررسید گذشته' : 'در انتظار سررسید' );
												$inst_status_color = ( $inst->status === 'paid' ) ? '#16a34a' : ( ( strtotime( $inst->due_date ) < time() ) ? '#dc2626' : '#d97706' );
											?>
												<tr>
													<td>قسط <?php echo esc_html( $inst->installment_number ); ?></td>
													<td><strong><?php echo floatval( $inst->amount ); ?></strong> امتیاز</td>
													<td><?php echo esc_html( wp_date( 'Y/m/d', strtotime( $inst->due_date ) ) ); ?></td>
													<td><?php echo $inst->paid_at ? esc_html( wp_date( 'Y/m/d H:i', strtotime( $inst->paid_at ) ) ) : '—'; ?></td>
													<td><span style="color: <?php echo $inst_status_color; ?>; font-weight: bold;"><?php echo $inst_status_label; ?></span></td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<!-- نوار صفحه‌بندی ۲۰ تایی (مورد ۱۵) -->
				<?php if ( $total_pages > 1 ) : ?>
					<div style="display: flex; justify-content: center; gap: 5px; margin-top: 20px;">
						<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'paged', $p ) ); ?>" class="button <?php echo ( $p === $current_page ) ? 'button-primary' : ''; ?>" style="min-width: 32px; text-align: center;">
								<?php echo $p; ?>
							</a>
						<?php endfor; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</div>

<script>
function fmsToggleAccordion(headerEl) {
	var bodyEl = headerEl.nextElementSibling;
	var arrowEl = headerEl.querySelector('.fms-accordion-arrow');
	if (bodyEl.style.display === 'none' || bodyEl.style.display === '') {
		bodyEl.style.display = 'block';
		if (arrowEl) arrowEl.innerText = '▲ بستن اقساط';
	} else {
		bodyEl.style.display = 'none';
		if (arrowEl) arrowEl.innerText = '▼ مشاهده اقساط';
	}
}
</script>