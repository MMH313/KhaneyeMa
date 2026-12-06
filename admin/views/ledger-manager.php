<?php
/**
 * مدیریت مستقل کیف پول و دفتر کل در پیشخوان وردپرس (موارد ۱۶ تا ۱۹ چک‌لیست)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$wallets_table      = $wpdb->prefix . 'fms_wallets';
$transactions_table = $wpdb->prefix . 'fms_transactions';
$cashouts_table     = $wpdb->prefix . 'fms_cashouts';

$children     = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : get_users( array( 'role__not_in' => array( 'administrator' ) ) );
$current_rate = floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) );
$current_unit = get_option( 'fms_point_currency_unit', 'تومان' );

// دریافت درخواست‌های نقد کردن در انتظار
$pending_cashouts = $wpdb->get_results( "
	SELECT c.*, u.display_name, w.balance 
	FROM {$cashouts_table} c 
	JOIN {$wpdb->users} u ON c.user_id = u.ID 
	LEFT JOIN {$wallets_table} w ON c.user_id = w.user_id 
	WHERE c.status = 'pending' 
	ORDER BY c.id ASC
" );

// فیلترهای دفتر کل
$filter_user = isset( $_GET['flt_user'] ) ? intval( $_GET['flt_user'] ) : 0;
$filter_type = isset( $_GET['flt_type'] ) ? sanitize_text_field( $_GET['flt_type'] ) : '';
$filter_date = isset( $_GET['flt_days'] ) ? intval( $_GET['flt_days'] ) : 0;

$where_clauses = array( "1=1" );
if ( $filter_user > 0 ) $where_clauses[] = $wpdb->prepare( "t.user_id = %d", $filter_user );
if ( ! empty( $filter_type ) ) $where_clauses[] = $wpdb->prepare( "t.type = %s", $filter_type );
if ( $filter_date > 0 ) $where_clauses[] = $wpdb->prepare( "t.created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)", $filter_date );

$where_sql = implode( " AND ", $where_clauses );

// صفحه‌بندی ۲۰ تایی
$per_page     = 20;
$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$total_tx = $wpdb->get_var( "SELECT COUNT(t.id) FROM {$transactions_table} t WHERE {$where_sql}" );
$total_pages = ceil( $total_tx / $per_page );

$transactions = $wpdb->get_results( $wpdb->prepare( "
	SELECT t.*, u.display_name 
	FROM {$transactions_table} t 
	JOIN {$wpdb->users} u ON t.user_id = u.ID 
	WHERE {$where_sql} 
	ORDER BY t.id DESC 
	LIMIT %d OFFSET %d
", $per_page, $offset ) );
?>

<div class="wrap" style="direction: rtl; max-width: 100%;">
	<h1 class="wp-heading-inline">مدیریت کیف پول، تسویه و دفتر کل اعضا</h1>
	<hr class="wp-header-end">

	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'cashout_success' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ امتیاز با موفقیت کسر شد و تسویه در دفتر کل به ثبت رسید.</p></div>
		<?php elseif ( $_GET['message'] === 'req_approved' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ درخواست نقد کردن تایید و مبالغ به صورت قطعی ثبت شدند.</p></div>
		<?php elseif ( $_GET['message'] === 'rate_saved' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ نرخ برابری امتیاز با موفقیت به‌روزرسانی شد.</p></div>
		<?php elseif ( $_GET['message'] === 'levels_saved' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ تنظیمات سطوح گیمیفیکیشن با موفقیت در دیتابیس ذخیره و به‌روزرسانی شد.</p></div>	
		<?php endif; ?>
	<?php endif; ?>

	<!-- باکس ۱ (عرض کامل): درخواست‌های نقد کردن امتیاز فرزندان (مورد ۱۷) -->
	<?php if ( ! empty( $pending_cashouts ) ) : ?>
		<div class="postbox" style="margin-top: 20px; width: 100%; border-right: 4px solid #059669;">
			<div class="postbox-header"><h2 class="hndle"><span style="color: #047857;">💵 درخواست‌های نقد کردن امتیاز (Cash-out) فرزندان</span></h2></div>
			<div class="inside" style="padding: 15px;">
				<div style="display: flex; flex-direction: column; gap: 12px;">
					<?php foreach ( $pending_cashouts as $req ) : ?>
						<div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 12px;">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
								<input type="hidden" name="action" value="fms_approve_cashout">
								<input type="hidden" name="cashout_id" value="<?php echo esc_attr( $req->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-ledger' ) ); ?>">
								<?php wp_nonce_field( 'fms_cashout_action', 'fms_cashout_nonce' ); ?>

								<div>
									<strong style="font-size: 14px; color: #166534;"><?php echo esc_html( $req->display_name ); ?></strong>
									<span style="font-size: 12px; color: #475569; margin-right: 8px;">موجودی فعلی: <strong><?php echo floatval( $req->balance ); ?> امتیاز</strong></span>
								</div>

								<div style="display: flex; align-items: center; gap: 8px;">
									<label style="font-size: 12px; font-weight: bold;">امتیاز تاییدشده:</label>
									<input type="number" step="0.5" name="approved_points" value="<?php echo esc_attr( floatval( $req->points_requested ) ); ?>" style="width: 100px; padding: 4px 8px; text-align: center;" required>
									<span style="font-size: 12px; color: #64748b;">(معادل <?php echo number_format( floatval( $req->points_requested ) * $current_rate ); ?> <?php echo esc_html( $current_unit ); ?>)</span>
									<button type="submit" name="cashout_decision" value="approve" class="button button-primary">✅ تایید و کسر</button>
									<button type="submit" name="cashout_decision" value="reject" class="button button-link-delete" style="color: #dc2626;" onclick="return confirm('رد درخواست؟');">رد</button>
								</div>
							</form>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

<!-- نکته راهنما: تفکیک تنظیمات سیستم از مدیریت محتوا (SPEC-01 v1.3.0) -->
	<div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 12px 16px; margin-top: 20px;">
		<span style="font-size: 12px; color: #64748b;">
			ℹ️ <strong>توجه:</strong> تنظیمات نرخ برابری هر امتیاز، سقف تسویه نقدی و تعریف سطوح گیمیفیکیشن مطابق با معماری نسخه ۱.۳ به 
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=fms-settings' ) ); ?>" style="font-weight: bold; text-decoration: none;">⚙️ تنظیمات سامانه</a> 
			منتقل شده است. این صفحه صرفاً ویژه پایش تراکنش‌های روزمره و مدیریت نقدینگی می‌باشد.
		</span>
	</div>

	<!-- باکس ۳ (عرض کامل): موجودی فرزندان و فرم تسویه دستی (مورد ۱۶) -->
	<div class="postbox" style="margin-top: 20px; width: 100%;">
		<div class="postbox-header"><h2 class="hndle"><span>💰 تسویه دستی و کسر امتیاز توسط والد</span></h2></div>div>
		<div class="inside" style="padding: 15px;">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
				<input type="hidden" name="action" value="fms_cashout_points">
				<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-ledger' ) ); ?>">

				<label style="font-weight: bold;">انتخاب فرزند:</label>
				<select name="child_id" required style="min-width: 150px;">
					<option value="">انتخاب...</option>
					<?php foreach ( $children as $c ) : 
						$w = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $c->ID ) );
						$bal = $w ? floatval( $w->balance ) : 0;
					?>
						<option value="<?php echo $c->ID; ?>"><?php echo esc_html( $c->display_name ); ?> (موجودی: <?php echo $bal; ?>)</option>
					<?php endforeach; ?>
				</select>
				<label style="font-weight: bold;">مقدار امتیاز:</label>
				<input type="number" name="cashout_amount" required min="1" step="0.5" placeholder="مثال: 50" style="width: 100px;">
				<button type="submit" class="button button-primary" onclick="return confirm('آیا از کسر این امتیاز مطمئن هستید؟');">ثبت تسویه و کسر امتیاز</button>
			</form>
		</div>
	</div>

	<!-- باکس ۴ (عرض کامل): دفتر کل تراکنش‌ها (Ledger) با فیلتر و صفحه‌بندی ۲۰ تایی (مورد ۱۹) -->
	<div class="postbox" style="margin-top: 20px; width: 100%;">
		<div class="postbox-header"><h2 class="hndle"><span>📒 دفتر کل تراکنش‌ها (غیرقابل دستکاری)</span></h2></div>
		<div class="inside" style="padding: 15px;">
			
			<!-- فیلترهای پیشرفته دفتر کل -->
			<form method="get" action="" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 15px; background: #f8fafc; padding: 10px; border-radius: 6px; border: 1px solid #e2e8f0;">
				<input type="hidden" name="page" value="fms-ledger">

				<label style="font-size: 12px; font-weight: bold;">فیلتر فرزند:</label>
				<select name="flt_user">
					<option value="0">همه فرزندان</option>
					<?php foreach ( $children as $c ) : ?>
						<option value="<?php echo $c->ID; ?>" <?php selected( $filter_user, $c->ID ); ?>><?php echo esc_html( $c->display_name ); ?></option>
					<?php endforeach; ?>
				</select>

<label style="font-size: 12px; font-weight: bold;">نوع تراکنش:</label>
				<select name="flt_type">
					<option value="">همه انواع</option>
					<option value="earn" <?php selected( $filter_type, 'earn' ); ?>>درآمد / پاداش وظایف</option>
					<option value="parent_gift" <?php selected( $filter_type, 'parent_gift' ); ?>>🎁 هدیه تشویقی والد</option>
					<option value="spend" <?php selected( $filter_type, 'spend' ); ?>>خرید از فروشگاه</option>
					<option value="cashout" <?php selected( $filter_type, 'cashout' ); ?>>تسویه نقدی</option>
					<option value="p2p_send" <?php selected( $filter_type, 'p2p_send' ); ?>>انتقال همتا (خروجی)</option>
					<option value="p2p_receive" <?php selected( $filter_type, 'p2p_receive' ); ?>>انتقال همتا (ورودی)</option>
					<option value="loan_get" <?php selected( $filter_type, 'loan_get' ); ?>>دریافت وام</option>
					<option value="loan_pay" <?php selected( $filter_type, 'loan_pay' ); ?>>پرداخت قسط وام</option>
				</select>

				<label style="font-size: 12px; font-weight: bold;">بازه زمانی:</label>
				<select name="flt_days">
					<option value="0">همه زمان‌ها</option>
					<option value="7" <?php selected( $filter_date, 7 ); ?>>۷ روز اخیر</option>
					<option value="30" <?php selected( $filter_date, 30 ); ?>>۳۰ روز اخیر</option>
					<option value="90" <?php selected( $filter_date, 90 ); ?>>۳ ماه اخیر</option>
				</select>

				<button type="submit" class="button">اعمال فیلتر</button>
			</form>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width: 15%;">تاریخ و زمان</th>
						<th style="width: 15%;">نام فرزند</th>
						<th style="width: 12%;">نوع</th>
						<th style="width: 12%;">مقدار (امتیاز)</th>
						<th style="width: 46%;">شرح قطعی تراکنش</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $transactions ) ) : ?>
						<tr><td colspan="5" style="text-align: center; padding: 15px;">هیچ تراکنشی مطابق با فیلتر انتخابی یافت نشد.</td></tr>
					<?php else : ?>
<?php 
						$type_names = array(
							'earn'        => 'درآمد کارها', 
							'parent_gift' => '🎁 هدیه تشویقی والد',
							'spend'       => 'خرید فروشگاه', 
							'cashout'     => 'تسویه نقدی',
							'p2p_send'    => 'انتقال(-)', 
							'p2p_receive' => 'دریافت(+)',
							'loan_get'    => 'وام(+)', 
							'loan_pay'    => 'قسط(-)'
						);
						foreach ( $transactions as $t ) : 
							$is_pos      = $t->amount > 0;
							$badge_bg    = ( 'parent_gift' === $t->type ) ? '#fef3c7' : '#f1f5f9';
							$badge_color = ( 'parent_gift' === $t->type ) ? '#92400e' : '#334155';
						?>
							<tr>
								<td style="color: #64748b;"><?php echo esc_html( wp_date( 'Y/m/d H:i', strtotime( $t->created_at ) ) ); ?></td>
								<td><strong><?php echo esc_html( $t->display_name ); ?></strong></td>
								<td><span style="background: <?php echo $badge_bg; ?>; color: <?php echo $badge_color; ?>; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: bold;"><?php echo esc_html( isset( $type_names[$t->type] ) ? $type_names[$t->type] : $t->type ); ?></span></td>
								<td style="font-weight: bold; color: <?php echo $is_pos ? '#16a34a' : '#dc2626'; ?>; direction: ltr; text-align: right;">
									<?php echo ( $is_pos ? '+' : '' ) . floatval( $t->amount ); ?>
								</td>
								<td style="color: #334155;"><?php echo esc_html( $t->description ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<!-- ناوبری صفحه‌بندی ۲۰ تایی -->
			<?php if ( $total_pages > 1 ) : ?>
				<div style="display: flex; justify-content: center; gap: 5px; margin-top: 15px;">
					<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'paged' => $p, 'flt_user' => $filter_user, 'flt_type' => $filter_type, 'flt_days' => $filter_date ) ) ); ?>" class="button <?php echo ( $p === $current_page ) ? 'button-primary' : ''; ?>">
							<?php echo $p; ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

</div>