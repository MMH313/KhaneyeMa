<?php
/**
 * نمایش سربرگ کیف پول و دفتر کل والدین درون کادر اپلیکیشن (موارد ۱۶ تا ۱۹ چک‌لیست)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$wallets_table      = $wpdb->prefix . 'fms_wallets';
$transactions_table = $wpdb->prefix . 'fms_transactions';
$cashouts_table     = $wpdb->prefix . 'fms_cashouts';
$current_url        = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

$children     = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : get_users( array( 'role__not_in' => array( 'administrator' ) ) );
$current_rate = floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) );
$current_unit = get_option( 'fms_point_currency_unit', 'تومان' );

// واکشی اهداف پس‌انداز خرد فعال هر فرزند (Wishlist Goals v1.4.2)
$goals_table   = $wpdb->prefix . 'fms_reward_goals';
$rewards_table = $wpdb->prefix . 'fms_rewards';
$children_active_goals = array();

if ( $wpdb->get_var( "SHOW TABLES LIKE '{$goals_table}'" ) === $goals_table ) {
	$raw_child_goals = $wpdb->get_results( "
		SELECT g.id AS goal_id, g.user_id, g.target_points, g.saved_points, r.title AS reward_title 
		FROM {$goals_table} g 
		JOIN {$rewards_table} r ON g.reward_id = r.id 
		WHERE g.status = 'in_progress'
	" );
	if ( ! empty( $raw_child_goals ) ) {
		foreach ( $raw_child_goals as $cg ) {
			$pct = ( floatval( $cg->target_points ) > 0 ) ? min( 100, round( ( floatval( $cg->saved_points ) / floatval( $cg->target_points ) ) * 100 ) ) : 0;
			$rem = max( 0.0, floatval( $cg->target_points ) - floatval( $cg->saved_points ) );
			$children_active_goals[ intval( $cg->user_id ) ][] = array(
				'goal_id'   => intval( $cg->goal_id ),
				'title'     => $cg->reward_title,
				'target'    => floatval( $cg->target_points ),
				'saved'     => floatval( $cg->saved_points ),
				'remained'  => $rem,
				'percent'   => $pct,
			);
		}
	}
}

// درخواست‌های در انتظار تایید نقد کردن
$pending_cashouts = $wpdb->get_results( "
	SELECT c.*, u.display_name, w.balance 
	FROM {$cashouts_table} c 
	JOIN {$wpdb->users} u ON c.user_id = u.ID 
	LEFT JOIN {$wallets_table} w ON c.user_id = w.user_id 
	WHERE c.status = 'pending' 
	ORDER BY c.id ASC
" );

// فیلترهای دفتر کل
$filter_user = isset( $_GET['w_user'] ) ? intval( $_GET['w_user'] ) : 0;
$filter_type = isset( $_GET['w_type'] ) ? sanitize_text_field( $_GET['w_type'] ) : '';
$filter_date = isset( $_GET['w_days'] ) ? intval( $_GET['w_days'] ) : 0;

$where_clauses = array( "1=1" );
if ( $filter_user > 0 ) $where_clauses[] = $wpdb->prepare( "t.user_id = %d", $filter_user );
if ( ! empty( $filter_type ) ) $where_clauses[] = $wpdb->prepare( "t.type = %s", $filter_type );
if ( $filter_date > 0 ) $where_clauses[] = $wpdb->prepare( "t.created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)", $filter_date );

$where_sql = implode( " AND ", $where_clauses );

// صفحه‌بندی ۲۰ تایی
$per_page     = 20;
$current_page = isset( $_GET['w_paged'] ) ? max( 1, intval( $_GET['w_paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$total_tx    = $wpdb->get_var( "SELECT COUNT(t.id) FROM {$transactions_table} t WHERE {$where_sql}" );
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

<div style="display:flex; flex-direction:column; gap:20px;">

<!-- پیام‌های سیستم -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'cashout_success' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				✅ امتیاز با موفقیت کسر گردید و سند مالی در دفتر کل ثبت شد.
			</div>
		<?php elseif ( $_GET['message'] === 'gift_awarded' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				🎁 امتیاز تشویقی با موفقیت به فرزند اهدا شد و سند مالی در دفتر کل ثبت گردید.
			</div>
		<?php elseif ( $_GET['message'] === 'gift_error' ) : ?>
			<div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				⚠️ خطا در اهدای امتیاز؛ لطفاً مبلغ معتبر و فرزند مورد نظر را به درستی انتخاب کنید.
			</div>
		<?php elseif ( $_GET['message'] === 'req_approved' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				✅ درخواست نقد کردن تایید و مبالغ در دفتر کل به صورت قطعی ثبت شدند.
			</div>
		<?php elseif ( $_GET['message'] === 'rate_saved' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				✅ نرخ برابری امتیاز با موفقیت به‌روزرسانی شد.
			</div>
		<?php endif; ?>
	<?php endif; ?>

<!-- باکس ۱ (عرض کامل): کارتابل تسویه نقد و تایید درخواست‌های Cash-out (WP-05 AJAX) -->
	<?php if ( ! empty( $pending_cashouts ) ) : ?>
		<div style="background:#fff; border-radius:12px; padding:20px; border:1px solid #86efac; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
			<h3 style="margin-top:0; color:#047857; font-size:15px; border-bottom:2px solid #bbf7d0; padding-bottom:8px; margin-bottom:15px;">
				💵 درخواست‌های نقد کردن امتیاز (Cash-out) فرزندان
			</h3>
			<div style="display:flex; flex-direction:column; gap:10px;">
				<?php foreach ( $pending_cashouts as $req ) : ?>
					<div id="fms-cashout-card-<?php echo esc_attr( $req->id ); ?>" style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px; transition: opacity 0.3s ease;">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="fmsProcessCashoutAction(event, <?php echo esc_attr( $req->id ); ?>)" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
							<input type="hidden" name="action" value="fms_approve_cashout">
							<input type="hidden" name="cashout_id" value="<?php echo esc_attr( $req->id ); ?>">
							<input type="hidden" name="cashout_decision" id="cashout_decision_<?php echo esc_attr( $req->id ); ?>" value="approve">
							<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
							<?php wp_nonce_field( 'fms_cashout_action', 'fms_cashout_nonce' ); ?>

							<div>
								<strong style="color:#166534; font-size:13px;">👤 <?php echo esc_html( $req->display_name ); ?></strong>
								<span style="font-size:12px; color:#475569; margin-right:8px;">موجودی آزاد: <strong><?php echo floatval( $req->balance ); ?> امتیاز</strong></span>
							</div>

							<div style="display:flex; align-items:center; gap:8px;">
								<label style="font-size:12px; font-weight:bold; color:#334155;">امتیاز مصوب:</label>
								<input type="number" step="0.5" name="approved_points" value="<?php echo esc_attr( floatval( $req->points_requested ) ); ?>" style="width:90px; padding:6px; border:1px solid #cbd5e1; border-radius:6px; text-align:center; font-weight:bold; background:#fff;" required>
								<span style="font-size:11px; color:#64748b;">(معادل <?php echo number_format( floatval( $req->points_requested ) * $current_rate ); ?> <?php echo esc_html( $current_unit ); ?>)</span>
								<button type="submit" onclick="document.getElementById('cashout_decision_<?php echo esc_attr( $req->id ); ?>').value='approve';" style="background:#10b981; color:#fff; border:none; padding:7px 14px; border-radius:6px; font-size:12px; font-weight:bold; cursor:pointer;">
									✅ تایید و کسر
								</button>
								<button type="submit" onclick="document.getElementById('cashout_decision_<?php echo esc_attr( $req->id ); ?>').value='reject'; return confirm('آیا از رد این درخواست تسویه نقدی مطمئن هستید؟');" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:7px 10px; border-radius:6px; font-size:12px; cursor:pointer;">
									رد
								</button>
							</div>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

<?php 
	$target_wallet_url = add_query_arg( 'active_tab', 'tab-parent-wallet', remove_query_arg( array( 'message', 'active_tab' ), $current_url ) );
	?>

	<!-- نوار ابزار کلیدهای مینی‌مال مدیریت مالی والدین (v1.4.0) -->
	<div style="background:#ffffff; border-radius:14px; padding:14px 18px; box-shadow:0 2px 6px rgba(0,0,0,0.03); border:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
		<div style="display:flex; align-items:center; gap:8px;">
			<span style="font-size:13px; font-weight:bold; color:#0f172a;">⚡ عملیات سریع مالی:</span>
		</div>
		<div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
			<!-- کلید مینی‌مال اهدای امتیاز هدیه والد -->
			<button type="button" onclick="fmsOpenParentGiftModal()" style="background:#2563eb; color:#ffffff; border:none; padding:9px 18px; border-radius:10px; font-size:12.5px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 5px rgba(37,99,235,0.25);">
				<span>🎁 اهدای پاداش تشویقی به فرزند</span>
			</button>

			<!-- کلید مینی‌مال تسویه دستی و کسر امتیاز -->
			<button type="button" onclick="fmsOpenManualCashoutModal()" style="background:#f1f5f9; color:#0f172a; border:1px solid #cbd5e1; padding:9px 16px; border-radius:10px; font-size:12.5px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
				<span>⚖️ تسویه دستی / کسر امتیاز</span>
			</button>
		</div>
	</div>

	<!-- مخزن پنهان قالب فرم اهدای پاداش تشویقی والد جهت تزریق به پاپ‌آپ سراسری -->
	<div id="fms_parent_gift_template" style="display:none;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display:flex; flex-direction:column; gap:14px;">
			<input type="hidden" name="action" value="fms_parent_gift_points">
			<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $target_wallet_url ); ?>">
			<?php wp_nonce_field( 'fms_parent_gift_action', 'fms_parent_gift_nonce' ); ?>

			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">فرزند دریافت‌کننده:</label>
				<select name="child_id" id="parent_gift_child_select" onchange="fmsSyncChildGoalOptions(this.value)" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
					<option value="">انتخاب فرزند...</option>
					<?php foreach ( $children as $child ) : 
						$w = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $child->ID ) );
						$bal = $w ? floatval( $w->balance ) : 0;
					?>
						<option value="<?php echo $child->ID; ?>"><?php echo esc_html( $child->display_name ); ?> (موجودی فعلی: <?php echo $bal; ?> سکه)</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- فیلد هوشمند مقصد واریز امتیاز (کیف پول آزاد در برابر هدف پس‌انداز v1.4.2) -->
			<div id="parent_gift_destination_box" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:10px;">
				<label style="font-size:12px; font-weight:bold; color:#0f172a; display:block; margin-bottom:4px;">🎯 مقصد واریز امتیاز هدیه:</label>
				<select name="gift_destination" id="parent_gift_destination_select" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; box-sizing:border-box;">
					<option value="wallet">🪙 کیف پول نقد آزاد فرزند (عمومی)</option>
				</select>
				<small id="parent_gift_goal_hint" style="display:none; color:#1e40af; font-size:11px; margin-top:5px; font-weight:600;"></small>
			</div>

			<div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">مبلغ امتیاز تشویقی:</label>
					<input type="number" name="gift_amount" min="1" step="0.5" placeholder="مثال: 50" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
				</div>
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">طرح کارت تبریک / هدیه:</label>
					<select name="card_theme" style="width:100%; padding:9px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; box-sizing:border-box;">
						<option value="proud">🌟 مایه افتخار و درخشش</option>
						<option value="effort">💪 تحسین پشتکار و کوشش</option>
						<option value="kindness">❤️ مهربانی و اخلاق نیکو</option>
						<option value="celebrate">🎉 جشن پیشرفت و شادی</option>
					</select>
				</div>
			</div>

			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">پیام محبت‌آمیز و علت تشویق:</label>
				<input type="text" name="gift_note" placeholder="مثلاً: بابت کمک صمیمانه‌ات در نظافت امروز یا تلاش در درس..." style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; box-sizing:border-box;">
			</div>

			<div style="display:flex; justify-content:flex-end; gap:8px; margin-top:6px; border-top:1px solid #e2e8f0; padding-top:12px;">
				<button type="button" onclick="fmsCloseModal()" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 16px; border-radius:8px; font-size:12px; font-weight:bold; cursor:pointer;">
					انصراف
				</button>
				<button type="submit" style="background:#2563eb; color:#fff; border:none; padding:9px 22px; border-radius:8px; font-weight:bold; font-size:12.5px; cursor:pointer; box-shadow:0 2px 4px rgba(37,99,235,0.2);">
					💝 ثبت و اهدای امتیاز
				</button>
			</div>
		</form>
	</div>

<!-- مخزن پنهان قالب فرم تسویه دستی و کسر امتیاز جهت تزریق به پاپ‌آپ سراسری -->
	<div id="fms_parent_manual_cashout_template" style="display:none;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="fmsProcessManualCashout(event)" style="display:flex; flex-direction:column; gap:14px;">
			<input type="hidden" name="action" value="fms_cashout_points">
			<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $target_wallet_url ); ?>">
			<?php wp_nonce_field( 'fms_cashout_manual_action', 'fms_cashout_manual_nonce' ); ?>

			<div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px 12px; font-size:12px; color:#991b1b; line-height:1.5;">
				⚠️ این عملیات بلافاصله امتیاز را از کیف پول فرزند کسر کرده و سند مالی تسویه نقدی را در دفتر کل ثبت می‌کند.
			</div>

			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">انتخاب فرزند:</label>
				<select name="child_id" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
					<option value="">انتخاب فرزند...</option>
					<?php foreach ( $children as $child ) : 
						$w = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $child->ID ) );
						$bal = $w ? floatval( $w->balance ) : 0;
					?>
						<option value="<?php echo $child->ID; ?>"><?php echo esc_html( $child->display_name ); ?> (موجودی فعلی: <?php echo $bal; ?> سکه)</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">امتیاز تسویه (مقداری که کسر می‌شود):</label>
				<input type="number" name="cashout_amount" required min="1" step="0.5" placeholder="مثال: 50" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
			</div>

			<div style="display:flex; justify-content:flex-end; gap:8px; margin-top:6px; border-top:1px solid #e2e8f0; padding-top:12px;">
				<button type="button" onclick="fmsCloseModal()" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 16px; border-radius:8px; font-size:12px; font-weight:bold; cursor:pointer;">
					انصراف
				</button>
				<button type="submit" onclick="return confirm('آیا از کسر این مبلغ برای تسویه نقدی مطمئن هستید؟');" style="background:#10b981; color:#fff; border:none; padding:9px 22px; border-radius:8px; font-weight:bold; font-size:12.5px; cursor:pointer; box-shadow:0 2px 4px rgba(16,185,129,0.2);">
					⚖️ تایید و کسر قطعی امتیاز
				</button>
			</div>
		</form>
	</div>

	<!-- باکس ۴ (عرض کامل): دفتر کل (Ledger) با فیلترها و صفحه‌بندی ۲۰ تایی (مورد ۱۹) -->
	<div style="background:#fff; border-radius:12px; padding:20px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
		<h3 style="margin-top:0; color:#0f172a; font-size:15px; border-bottom:2px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
			📒 دفتر کل تراکنش‌ها (غیرقابل تغییر و قطعی)
		</h3>

		<!-- فیلترهای پیشرفته -->
		<form method="get" action="" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:15px; background:#f8fafc; padding:10px; border-radius:8px; border:1px solid #e2e8f0;">
			<input type="hidden" name="active_tab" value="tab-parent-wallet">

			<label style="font-size:12px; font-weight:bold; color:#475569;">فرزند:</label>
			<select name="w_user" style="padding:6px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
				<option value="0">همه اعضا</option>
				<?php foreach ( $children as $c ) : ?>
					<option value="<?php echo $c->ID; ?>" <?php selected( $filter_user, $c->ID ); ?>><?php echo esc_html( $c->display_name ); ?></option>
				<?php endforeach; ?>
			</select>

<label style="font-size:12px; font-weight:bold; color:#475569;">نوع:</label>
			<select name="w_type" style="padding:6px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
				<option value="">همه انواع</option>
				<option value="earn" <?php selected( $filter_type, 'earn' ); ?>>درآمد / پاداش کارها</option>
				<option value="parent_gift" <?php selected( $filter_type, 'parent_gift' ); ?>>🎁 هدیه تشویقی والد</option>
				<option value="spend" <?php selected( $filter_type, 'spend' ); ?>>خرید از فروشگاه</option>
				<option value="cashout" <?php selected( $filter_type, 'cashout' ); ?>>تسویه نقدی</option>
				<option value="p2p_send" <?php selected( $filter_type, 'p2p_send' ); ?>>انتقال همتا (خروجی)</option>
				<option value="p2p_receive" <?php selected( $filter_type, 'p2p_receive' ); ?>>انتقال همتا (ورودی)</option>
				<option value="loan_get" <?php selected( $filter_type, 'loan_get' ); ?>>دریافت وام</option>
				<option value="loan_pay" <?php selected( $filter_type, 'loan_pay' ); ?>>پرداخت قسط وام</option>
			</select>

			<label style="font-size:12px; font-weight:bold; color:#475569;">بازه زمانی:</label>
			<select name="w_days" style="padding:6px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
				<option value="0">همه زمان‌ها</option>
				<option value="7" <?php selected( $filter_date, 7 ); ?>>۷ روز اخیر</option>
				<option value="30" <?php selected( $filter_date, 30 ); ?>>۳۰ روز اخیر</option>
				<option value="90" <?php selected( $filter_date, 90 ); ?>>۳ ماه اخیر</option>
			</select>

			<button type="submit" style="background:#475569; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer;">
				اعمال فیلتر
			</button>
		</form>

		<table style="width:100%; border-collapse:collapse; font-size:12px; text-align:right;">
			<thead>
				<tr style="border-bottom:2px solid #e2e8f0; color:#475569;">
					<th style="padding:10px;">تاریخ</th>
					<th style="padding:10px;">کاربر</th>
					<th style="padding:10px;">نوع</th>
					<th style="padding:10px;">مبلغ</th>
					<th style="padding:10px;">شرح تراکنش</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $transactions ) ) : ?>
					<tr><td colspan="5" style="text-align:center; padding:15px; color:#94a3b8;">تراکنشی یافت نشد.</td></tr>
				<?php else : ?>
<?php 
					$type_names = array(
						'earn'        => 'درآمد کارها',
						'parent_gift' => '🎁 هدیه تشویقی والد',
						'spend'       => 'خرید',
						'cashout'     => 'تسویه نقدی',
						'p2p_send'    => 'انتقال(-)',
						'p2p_receive' => 'دریافت(+)',
						'loan_get'    => 'وام(+)',
						'loan_pay'    => 'قسط(-)'
					);
					foreach ( $transactions as $t ) : 
						$is_pos = $t->amount > 0;
						$badge_bg = ( 'parent_gift' === $t->type ) ? '#fef3c7' : '#f1f5f9';
						$badge_color = ( 'parent_gift' === $t->type ) ? '#92400e' : '#334155';
					?>
						<tr style="border-bottom:1px solid #f1f5f9;">
							<td style="padding:10px; color:#64748b;"><?php echo esc_html( wp_date( 'Y/m/d H:i', strtotime( $t->created_at ) ) ); ?></td>
							<td style="padding:10px; font-weight:bold; color:#1e293b;"><?php echo esc_html( $t->display_name ); ?></td>
							<td style="padding:10px;"><span style="background:<?php echo $badge_bg; ?>; color:<?php echo $badge_color; ?>; padding:2px 6px; border-radius:4px; font-size:11px; font-weight:bold;"><?php echo esc_html( isset( $type_names[$t->type] ) ? $type_names[$t->type] : $t->type ); ?></span></td>
							<td style="padding:10px; font-weight:bold; color:<?php echo $is_pos ? '#10b981' : '#ef4444'; ?>; direction:ltr; text-align:right;">
								<?php echo ( $is_pos ? '+' : '' ) . floatval( $t->amount ); ?>
							</td>
							<td style="padding:10px; color:#475569;"><?php echo esc_html( $t->description ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<!-- ناوبری صفحه‌بندی ۲۰ تایی -->
		<?php if ( $total_pages > 1 ) : ?>
			<div style="display:flex; justify-content:center; gap:5px; margin-top:15px;">
				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'w_paged' => $p, 'w_user' => $filter_user, 'w_type' => $filter_type, 'w_days' => $filter_date, 'active_tab' => 'tab-parent-wallet' ) ) ); ?>" style="padding:6px 12px; border-radius:6px; font-size:12px; text-decoration:none; font-weight:bold; background:<?php echo ( $p === $current_page ) ? '#2563eb' : '#f1f5f9'; ?>; color:<?php echo ( $p === $current_page ) ? '#fff' : '#475569'; ?>;">
						<?php echo $p; ?>
					</a>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	</div>
</div>

<script>
var fmsChildrenGoalsData = <?php echo json_encode( $children_active_goals ); ?>;

// همگام‌سازی کشویی اهداف با فرزند انتخاب‌شده
function fmsSyncChildGoalOptions(childId, preselectedGoalId) {
	var modal = document.querySelector('#fms-universal-modal') || document;
	var destSelect = modal.querySelector('#parent_gift_destination_select');
	var hint = modal.querySelector('#parent_gift_goal_hint');
	if (!destSelect) return;

	destSelect.innerHTML = '<option value="wallet">🪙 کیف پول نقد آزاد فرزند (عمومی)</option>';
	if (hint) hint.style.display = 'none';

	var cid = parseInt(childId, 10);
	if (!cid || !fmsChildrenGoalsData || !fmsChildrenGoalsData[cid]) {
		return;
	}

	var goals = fmsChildrenGoalsData[cid];
	for (var i = 0; i < goals.length; i++) {
		var g = goals[i];
		var opt = document.createElement('option');
		opt.value = 'goal_' + g.goal_id;
		opt.innerText = '🎯 واریز مستقیم به هدف: ' + g.title + ' (' + g.percent + '٪ تامین شده)';
		if (preselectedGoalId && parseInt(preselectedGoalId, 10) === g.goal_id) {
			opt.selected = true;
		}
		destSelect.appendChild(opt);
	}

	destSelect.onchange = function() {
		if (hint) {
			if (this.value.indexOf('goal_') === 0) {
				var gid = parseInt(this.value.replace('goal_', ''), 10);
				var selG = goals.find(function(item) { return item.goal_id === gid; });
				if (selG) {
					hint.innerText = '✨ این امتیاز مستقیماً وارد صندوق هدف «' + selG.title + '» شده و درصد پیشرفت آن را بالا می‌برد.';
					hint.style.display = 'block';
				}
			} else {
				hint.style.display = 'none';
			}
		}
	};

	destSelect.onchange();
}

// باز کردن پاپ‌آپ اهدای پاداش تشویقی والد به فرزند با پشتیبانی از هدف (v1.4.2)
function fmsOpenParentGiftModal(targetChildId, targetGoalId, goalTitle) {
	var tpl = document.getElementById('fms_parent_gift_template');
	if (!tpl) return;

	var modalTitle = goalTitle ? ('💝 کمک والد به هدف: ' + goalTitle) : '🎁 اهدای پاداش تشویقی به فرزند';
	fmsOpenModal(modalTitle, tpl.innerHTML);

	setTimeout(function() {
		var modal = document.querySelector('#fms-universal-modal');
		if (!modal) return;

		var childSelect = modal.querySelector('#parent_gift_child_select');
		if (targetChildId && childSelect) {
			childSelect.value = targetChildId;
			fmsSyncChildGoalOptions(targetChildId, targetGoalId);
		}

		if (typeof fmsBindAjaxForms === 'function') {
			fmsBindAjaxForms(modal);
		}
	}, 60);
}

// باز کردن پاپ‌آپ تسویه دستی و کسر امتیاز (v1.4.0)
function fmsOpenManualCashoutModal() {
	var tpl = document.getElementById('fms_parent_manual_cashout_template');
	if (!tpl) return;
	fmsOpenModal('⚖️ تسویه دستی و کسر امتیاز', tpl.innerHTML);
}

// پردازش ایجکس تایید یا رد درخواست‌های نقد کردن (Cash-out) والدین (v1.4.2)
function fmsProcessCashoutAction(e, cashoutId) {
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
				alert(res.data.message || 'عملیات با موفقیت انجام شد.');
			}

			var card = document.getElementById('fms-cashout-card-' + cashoutId);
			if (card) {
				card.style.opacity = '0';
				setTimeout(function() {
					window.location.reload();
				}, 600);
			} else {
				window.location.reload();
			}
		} else {
			alert(res.data ? res.data.message : 'خطا در پردازش درخواست تسویه.');
			submitBtns.forEach(function(btn) {
				btn.disabled = false;
				btn.style.opacity = '1';
			});
		}
	})
	.catch(function() {
		form.submit();
	});
}

// پردازش ایجکس تسویه دستی و کسر امتیاز بدون خروج از صفحه (v1.4.2)
function fmsProcessManualCashout(e) {
	e.preventDefault();
	var form = e.target;
	var submitBtn = form.querySelector('button[type="submit"]');
	if (submitBtn) {
		submitBtn.disabled = true;
		submitBtn.innerText = 'در حال ثبت...';
	}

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
			if (typeof fmsCloseModal === 'function') fmsCloseModal();
			if (typeof fmsShowToast === 'function') {
				fmsShowToast(res.data.message || 'امتیاز با موفقیت کسر شد.', 'success', 2500);
			} else {
				alert(res.data.message || 'امتیاز با موفقیت کسر شد.');
			}
			setTimeout(function() {
				window.location.reload();
			}, 700);
		} else {
			alert(res.data ? res.data.message : 'خطا در کسر امتیاز.');
			if (submitBtn) {
				submitBtn.disabled = false;
				submitBtn.innerText = '⚖️ تایید و کسر قطعی امتیاز';
			}
		}
	})
	.catch(function() {
		form.submit();
	});
}
</script>