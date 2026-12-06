<?php
/**
 * رابط کاربری صفحه فروشگاه و کیف پول (پنل والدین پیشخوان)
 * بازطراحی شده به صورت عرض کامل (Full-width Stack) همراه با بازبینی کامل پیشنهادها
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$wallets_table = $wpdb->prefix . 'fms_wallets';
$rewards_table = $wpdb->prefix . 'fms_rewards';

$purchases_table = $wpdb->prefix . 'fms_purchases';
$cashouts_table  = $wpdb->prefix . 'fms_cashouts';

$rewards     = $wpdb->get_results( "SELECT * FROM {$rewards_table} WHERE status != 'draft' OR suggested_by IS NULL ORDER BY id DESC" );
$suggestions = $wpdb->get_results( "SELECT * FROM {$rewards_table} WHERE status = 'draft' AND suggested_by > 0 ORDER BY id DESC" );

// واکشی خریدهای در انتظار تحویل والد (SLA Desk)
$pending_purchases = $wpdb->get_results( "
	SELECT p.*, u.display_name 
	FROM {$purchases_table} p 
	JOIN {$wpdb->users} u ON p.user_id = u.ID 
	WHERE p.status = 'pending_delivery' 
	ORDER BY p.created_at ASC
" );

// استخراج سال و ماه شمسی جاری جهت انتخابگر تاریخ انقضا
$today_g_y = intval( date( 'Y' ) );
$today_g_m = intval( date( 'm' ) );
$today_g_d = intval( date( 'd' ) );
list( $current_j_y, $current_j_m, $current_j_d ) = FMS_Admin::gregorian_to_jalali( $today_g_y, $today_g_m, $today_g_d );

$rewards_json = array();
foreach ( $rewards as $r ) {
	$exp_day   = '';
	$exp_month = '';
	$exp_year  = '';
	if ( ! empty( $r->deadline ) && $r->deadline !== '0000-00-00 00:00:00' ) {
		$dl_ts = strtotime( $r->deadline );
		if ( $dl_ts ) {
			$dl_gy = intval( date( 'Y', $dl_ts ) );
			$dl_gm = intval( date( 'm', $dl_ts ) );
			$dl_gd = intval( date( 'd', $dl_ts ) );
			list( $dl_jy, $dl_jm, $dl_jd ) = FMS_Admin::gregorian_to_jalali( $dl_gy, $dl_gm, $dl_gd );
			$exp_year  = $dl_jy;
			$exp_month = $dl_jm;
			$exp_day   = $dl_jd;
		}
	}

	$rewards_json[] = array(
		'id'          => $r->id,
		'title'       => $r->title,
		'type'        => $r->type,
		'price'       => floatval( $r->price ),
		'status'      => $r->status,
		'description' => isset( $r->description ) ? $r->description : '',
		'icon'        => isset( $r->icon ) ? $r->icon : '',
		'exp_day'     => $exp_day,
		'exp_month'   => $exp_month,
		'exp_year'    => $exp_year,
	);
}
?>
<div class="wrap" style="direction: rtl; max-width: 100%;">
<h1 class="wp-heading-inline">🎁 مدیریت فروشگاه پاداش‌ها و کارتابل تعهدات والد</h1>1>
	<hr class="wp-header-end">

	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'reward_added' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ پاداش با موفقیت ذخیره و در فروشگاه فعال شد.</p></div>
		<?php elseif ( $_GET['message'] === 'reward_updated' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ مشخصات پاداش با موفقیت به‌روزرسانی شد.</p></div>
		<?php elseif ( $_GET['message'] === 'reward_deleted' ) : ?>
			<div class="notice notice-success is-dismissible"><p>🗑️ پاداش مورد نظر از سیستم حذف گردید.</p></div>
		<?php elseif ( $_GET['message'] === 'item_delivered' ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ تحویل پاداش به فرزند با موفقیت ثبت شد.</p></div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- کارتابل تعهدات معوق والدین (SLA Monitor بالای ۷۲ ساعت - WP-06) -->
	<div class="postbox" style="margin-top: 20px; width: 100%; border-right: 4px solid #f59e0b;">
		<div class="postbox-header" style="display:flex; justify-content:space-between; align-items:center; padding-left:15px;">
			<h2 class="hndle"><span style="color:#b45309;">📦 تعهدات معوق والد (پاداش‌های خریداری‌شده در انتظار تحویل)</span></h2>
			<span style="font-size:12px; background:#fef3c7; color:#92400e; padding:3px 10px; border-radius:12px; font-weight:bold;">
				<?php echo count( $pending_purchases ); ?> مورد در صف ایفای تعهد
			</span>
		</div>
		<div class="inside" style="padding: 15px;">
			<?php if ( empty( $pending_purchases ) ) : ?>
				<div style="text-align:center; padding:25px; color:#64748b; font-size:13px;">
					🎉 تمام تعهدات و پاداش‌های فیزیکی خریداری‌شده به فرزندان تحویل داده شده است.
				</div>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th style="width:18%;">نام خریدار</th>
							<th style="width:28%;">عنوان پاداش</th>
							<th style="width:14%;">امتیاز پرداخت‌شده</th>
							<th style="width:20%;">زمان سفارش / شاخص تاخیر (SLA)</th>
							<th style="width:20%; text-align:center;">عملیات تسویه</th>
						</tr>
					</thead>
					<tbody>
						<?php 
						$now_ts = current_time( 'timestamp' );
						foreach ( $pending_purchases as $pur ) : 
							$pur_ts    = strtotime( $pur->created_at );
							$hours_diff = round( ( $now_ts - $pur_ts ) / 3600 );
							$is_delayed = ( $hours_diff >= 72 ); // هشدار تاخیر بالای ۳ روز
						?>
							<tr style="<?php echo $is_delayed ? 'background:#fff1f2;' : ''; ?>">
								<td><strong style="color:#1e293b; font-size:13px;">👤 <?php echo esc_html( $pur->display_name ); ?></strong></td>
								<td>
									<strong><?php echo esc_html( $pur->reward_title ); ?></strong>
								</td>
								<td><span style="color:#059669; font-weight:bold;"><?php echo floatval( $pur->points_paid ); ?> 🪙</span></td>
								<td>
									<div style="font-size:12px; color:#475569;">
										<?php echo esc_html( wp_date( 'Y/m/d H:i', $pur_ts ) ); ?>
									</div>
									<?php if ( $is_delayed ) : ?>
										<span style="display:inline-block; margin-top:3px; background:#fee2e2; color:#dc2626; border:1px solid #fecaca; padding:2px 8px; border-radius:6px; font-size:11px; font-weight:bold;">
											⚠️ تاخیر بیش از ۷۲ ساعت (<?php echo intval( $hours_diff / 24 ); ?> روز معوق)
										</span>
									<?php else : ?>
										<span style="display:inline-block; margin-top:3px; background:#f0fdf4; color:#166534; padding:2px 8px; border-radius:6px; font-size:11px;">
											در مهلت مجاز (<?php echo $hours_diff; ?> ساعت گذشته)
										</span>
									<?php endif; ?>
								</td>
								<td style="text-align:center;">
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
										<input type="hidden" name="action" value="fms_mark_delivered">
										<input type="hidden" name="purchase_id" value="<?php echo esc_attr( $pur->id ); ?>">
										<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-rewards' ) ); ?>">
										<?php wp_nonce_field( 'fms_mark_delivered_action', 'fms_mark_delivered_nonce' ); ?>
										<button type="submit" class="button button-primary" style="background:#10b981; border-color:#059669; font-weight:bold; font-size:12px;">
											تحویل داده شد ✅
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>

	<!-- باکس ۲ (عرض کامل): پیشنهادهای جدید فرزندان (با امکان بررسی و ویرایش کامل) -->
	<?php if ( ! empty( $suggestions ) ) : ?>
		<div class="postbox" style="border-right: 4px solid #f59e0b; margin-top: 20px; width: 100%;">
			<div class="postbox-header"><h2 class="hndle"><span style="color:#b45309;">💡 پیشنهادهای بررسی‌نشده فرزندان (نیازمند قیمت‌گذاری و تایید)</span></h2></div>
			<div class="inside" style="padding: 15px;">
				<p style="margin-top:0; font-size:13px; color:#64748b;">جهت تایید، روی دکمه «بررسی و ویرایش کامل» کلیک کنید تا تمام جزئیات پاداش در فرم زیر بارگذاری شود و بتوانید پیش از انتشار آن را تنظیم نمایید.</p>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th style="width:20%;">عنوان پیشنهاد</th>
							<th style="width:15%;">پیشنهاد دهنده</th>
							<th style="width:40%;">توضیحات فرزند</th>
							<th style="width:25%;">عملیات بررسی</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $suggestions as $sug ) : 
							$sug_user = get_userdata( $sug->suggested_by );
							$sug_name = $sug_user ? $sug_user->display_name : 'فرزند';
						?>
							<tr>
								<td><strong><?php echo esc_html( $sug->title ); ?></strong></td>
								<td><?php echo esc_html( $sug_name ); ?></td>
								<td><?php echo ! empty( $sug->description ) ? esc_html( $sug->description ) : '<span style="color:#94a3b8;">بدون توضیح</span>'; ?></td>
								<td>
									<div style="display:flex; gap:8px; align-items:center;">
										<button type="button" class="button button-primary" onclick="fmsAdminLoadSuggestion(<?php echo htmlspecialchars( json_encode( $sug ), ENT_QUOTES, 'UTF-8' ); ?>)">
											📝 بررسی و ویرایش کامل
										</button>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('آیا از رد کردن این پیشنهاد مطمئن هستید؟');" style="margin:0;">
											<input type="hidden" name="action" value="fms_approve_suggestion">
											<input type="hidden" name="reward_id" value="<?php echo esc_attr( $sug->id ); ?>">
											<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-rewards' ) ); ?>">
											<button type="submit" name="suggestion_action" value="reject" class="button button-link-delete" style="color:#a00;">رد پیشنهاد</button>
										</form>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endif; ?>

	<!-- باکس ۳ (عرض کامل): فرم جامع تعریف و ویرایش پاداش -->
	<div class="postbox" id="fms_admin_reward_form_box" style="margin-top: 20px; width: 100%;">
		<div class="postbox-header" style="display:flex; justify-content:space-between; align-items:center; padding-left:15px;">
			<h2 class="hndle"><span id="admin_form_heading">➕ تعریف پاداش جدید در فروشگاه</span></h2>
			<button type="button" id="admin_cancel_edit_btn" class="button" onclick="fmsAdminResetForm()" style="display:none;">انصراف از ویرایش</button>
		</div>
		<div class="inside" style="padding: 20px;">
			<form id="admin_reward_form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fms_add_reward">
				<input type="hidden" name="reward_id" id="admin_form_reward_id" value="0">
				<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-rewards' ) ); ?>">
				<?php wp_nonce_field( 'fms_add_reward_action', 'fms_add_reward_nonce' ); ?>

				<!-- سطر اول -->
				<div style="display:grid; grid-template-columns: 2fr 1fr 1fr; gap:15px; margin-bottom:15px;">
					<div>
						<label style="font-weight:bold; display:block; margin-bottom:5px;">عنوان پاداش:</label>
						<input type="text" name="reward_title" id="admin_reward_title" required class="widefat" placeholder="مثال: ۲ ساعت بازی با کنسول">
					</div>
					<div>
						<label style="font-weight:bold; display:block; margin-bottom:5px;">نوع پاداش:</label>
						<select name="reward_type" id="admin_reward_type" class="widefat">
							<option value="individual">خرید فردی</option>
							<option value="crowdfund">تامین مالی جمعی (مشارکتی)</option>
						</select>
					</div>
					<div>
						<label style="font-weight:bold; display:block; margin-bottom:5px;">قیمت (امتیاز):</label>
						<input type="number" step="0.5" min="1" name="reward_price" id="admin_reward_price" required class="widefat" placeholder="مثال: 50">
					</div>
				</div>

<!-- سطر دوم -->
				<div style="display:grid; grid-template-columns: 1.5fr 1fr 1.5fr; gap:15px; margin-bottom:15px;">
					<div>
						<label style="font-size:12px; font-weight:bold; color:#475569; display:block; margin-bottom:4px;">تصویر پاداش:</label>
						<div style="display:flex; align-items:center; gap:8px;">
							<input type="hidden" name="reward_icon" id="reward_form_icon" value="">
							<button type="button" class="button" onclick="fmsOpenMediaUploader('reward_form_icon', 'reward_img_preview')" style="padding:8px 12px; font-size:12px; cursor:pointer; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; font-weight:bold;">
								📷 انتخاب یا بارگذاری تصویر
							</button>
							<div id="reward_img_preview" style="display:flex; align-items:center;">
								<span style="font-size:24px;">🎁</span>
							</div>
						</div>
					</div>
					<div>
						<label style="font-weight:bold; display:block; margin-bottom:5px;">وضعیت اولیه:</label>
						<select name="reward_status" id="admin_reward_status" class="widefat" style="height:36px;">
							<option value="active">فعال (منتشر شده در فروشگاه)</option>
							<option value="draft">پیش‌نویس (غیرفعال)</option>
						</select>
					</div>
					<div>
						<label style="font-weight:bold; display:block; margin-bottom:5px;">تاریخ انقضا (شمسی):</label>
						<div style="display:flex; gap:6px; align-items:center;">
							<select name="expiry_day" id="admin_reward_day" style="flex:1; height:36px; text-align:center;">
								<option value="">روز</option>
								<?php for ( $d = 1; $d <= 31; $d++ ) : ?>
									<option value="<?php echo $d; ?>"><?php echo $d; ?></option>
								<?php endfor; ?>
							</select>
							<select name="expiry_month" id="admin_reward_month" style="flex:1.5; height:36px; text-align:center;">
								<option value="">ماه</option>
								<?php 
								$months = array( 1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند' );
								foreach ( $months as $num => $m_name ) : ?>
									<option value="<?php echo $num; ?>"><?php echo $m_name; ?></option>
								<?php endforeach; ?>
							</select>
							<select name="expiry_year" id="admin_reward_year" style="flex:1.4; height:36px; text-align:center;">
								<option value="">سال</option>
								<?php for ( $y = $current_j_y; $y <= $current_j_y + 5; $y++ ) : ?>
									<option value="<?php echo $y; ?>"><?php echo $y; ?></option>
								<?php endfor; ?>
							</select>
						</div>
					</div>
				</div>

				<!-- سطر سوم -->
				<div style="margin-bottom:15px;">
					<label style="font-weight:bold; display:block; margin-bottom:5px;">توضیحات و شرایط پاداش:</label>
					<textarea name="reward_description" id="admin_reward_desc" rows="3" class="widefat" placeholder="توضیح شرایط، نحوه تحویل و قوانین استفاده از این پاداش..."></textarea>
				</div>

				<div style="text-align:left;">
					<button type="submit" id="admin_form_submit_btn" class="button button-primary button-large" style="padding:4px 25px;">
						💾 افزودن به فروشگاه
					</button>
				</div>
			</form>
		</div>
	</div>

	<!-- باکس ۴ (عرض کامل): ویترین پاداش‌های فعال فروشگاه -->
	<div class="postbox" style="margin-top: 20px; width: 100%;">
		<div class="postbox-header"><h2 class="hndle"><span>🎁 ویترین پاداش‌های موجود در فروشگاه</span></h2></div>
		<div class="inside" style="padding: 15px;">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width:8%;">تصویر/نشان</th>
						<th style="width:25%;">عنوان پاداش</th>
						<th style="width:12%;">نوع</th>
						<th style="width:12%;">قیمت</th>
						<th style="width:10%;">وضعیت</th>
						<th style="width:33%;">عملیات</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rewards ) ) : ?>
						<tr><td colspan="6" style="text-align:center; padding:15px;">هنوز پاداشی ثبت نشده است.</td></tr>
					<?php else : ?>
						<?php foreach ( $rewards as $r ) : 
							$is_img = ! empty( $r->icon ) && filter_var( $r->icon, FILTER_VALIDATE_URL );
						?>
<tr>
								<td>
									<?php if ( $is_img ) : ?>
										<img src="<?php echo esc_url( $r->icon ); ?>" referrerpolicy="no-referrer" style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid #cbd5e1;">
									<?php else : ?>
										<span style="font-size:22px;"><?php echo ! empty( $r->icon ) ? esc_html( $r->icon ) : '🎁'; ?></span>
									<?php endif; ?>
								</td>
								<td>
									<strong><?php echo esc_html( $r->title ); ?></strong>
									<?php if ( ! empty( $r->description ) ) : ?>
										<br><small style="color:#64748b;"><?php echo esc_html( $r->description ); ?></small>
									<?php endif; ?>
								</td>
								<td><?php echo $r->type === 'individual' ? 'فردی' : 'جمعی (خانوادگی)'; ?></td>
								<td><strong><?php echo floatval( $r->price ); ?></strong> امتیاز</td>
								<td><?php echo $r->status === 'active' ? '<span style="color:#16a34a; font-weight:bold;">فعال</span>' : esc_html( $r->status ); ?></td>
								<td>
									<div style="display:flex; gap:8px; align-items:center;">
										<button type="button" class="button" onclick="fmsAdminEditReward(<?php echo $r->id; ?>)">
											✏️ ویرایش
										</button>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('آیا از حذف این پاداش مطمئن هستید؟');" style="margin:0;">
											<input type="hidden" name="action" value="fms_delete_reward">
											<input type="hidden" name="delete_reward_id" value="<?php echo esc_attr( $r->id ); ?>">
											<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-rewards' ) ); ?>">
											<?php wp_nonce_field( 'fms_delete_reward_action', 'fms_delete_reward_nonce' ); ?>
											<button type="submit" class="button button-link-delete" style="color:#a00;">🗑️ حذف</button>
										</form>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>

</div>

<script>
var fmsAdminRewardsList = <?php echo json_encode( $rewards_json ); ?>;

function fmsAdminEditReward(id) {
	var rew = fmsAdminRewardsList.find(function(item) { return item.id == id; });
	if (!rew) return;

	document.getElementById('admin_form_heading').innerText = '✏️ ویرایش پاداش: ' + rew.title;
	document.getElementById('admin_form_submit_btn').innerText = 'ذخیره تغییرات پاداش';
	document.getElementById('admin_cancel_edit_btn').style.display = 'inline-block';

	document.getElementById('admin_form_reward_id').value = rew.id;
	document.getElementById('admin_reward_title').value = rew.title;
	document.getElementById('admin_reward_type').value = rew.type;
	document.getElementById('admin_reward_price').value = rew.price;
	document.getElementById('admin_reward_status').value = rew.status;
	document.getElementById('admin_reward_desc').value = rew.description || '';
	
	var iconInput = document.getElementById('reward_form_icon');
	if (iconInput) iconInput.value = rew.icon || '';

	if (document.getElementById('admin_reward_day')) document.getElementById('admin_reward_day').value = rew.exp_day || '';
	if (document.getElementById('admin_reward_month')) document.getElementById('admin_reward_month').value = rew.exp_month || '';
	if (document.getElementById('admin_reward_year')) document.getElementById('admin_reward_year').value = rew.exp_year || '';

	var prevBox = document.getElementById('reward_img_preview');
	if (prevBox) {
		if (rew.icon && (rew.icon.indexOf('http') > -1 || rew.icon.indexOf('fms_serve_media') > -1)) {
			prevBox.innerHTML = '<img src="' + rew.icon + '" referrerpolicy="no-referrer" style="width:40px; height:40px; border-radius:6px; object-fit:cover; border:1px solid #cbd5e1;">';
		} else {
			prevBox.innerHTML = '<span style="font-size:24px;">' + (rew.icon || '🎁') + '</span>';
		}
	}

	window.scrollTo({ top: document.getElementById('fms_admin_reward_form_box').offsetTop - 40, behavior: 'smooth' });
}

function fmsAdminLoadSuggestion(sug) {
	document.getElementById('admin_form_heading').innerText = '💡 بررسی، ویرایش و تایید پیشنهاد فرزند: ' + sug.title;
	document.getElementById('admin_form_submit_btn').innerText = '✅ تایید و انتشار در فروشگاه';
	document.getElementById('admin_cancel_edit_btn').style.display = 'inline-block';

	document.getElementById('admin_form_reward_id').value = sug.id;
	document.getElementById('admin_reward_title').value = sug.title;
	document.getElementById('admin_reward_type').value = sug.type || 'individual';
	document.getElementById('admin_reward_price').value = (sug.price && sug.price > 0) ? sug.price : '';
	document.getElementById('admin_reward_status').value = 'active';
	document.getElementById('admin_reward_desc').value = sug.description || '';
	
	var iconInput = document.getElementById('reward_form_icon');
	if (iconInput) iconInput.value = sug.icon || '';

	var prevBox = document.getElementById('reward_img_preview');
	if (prevBox) {
		if (sug.icon && (sug.icon.indexOf('http') > -1 || sug.icon.indexOf('fms_serve_media') > -1)) {
			prevBox.innerHTML = '<img src="' + sug.icon + '" referrerpolicy="no-referrer" style="width:40px; height:40px; border-radius:6px; object-fit:cover; border:1px solid #cbd5e1;">';
		} else {
			prevBox.innerHTML = '<span style="font-size:24px;">' + (sug.icon || '🎁') + '</span>';
		}
	}

	window.scrollTo({ top: document.getElementById('fms_admin_reward_form_box').offsetTop - 40, behavior: 'smooth' });
}

function fmsAdminResetForm() {
	document.getElementById('admin_reward_form').reset();
	document.getElementById('admin_form_reward_id').value = '0';
	document.getElementById('admin_form_heading').innerText = '➕ تعریف پاداش جدید در فروشگاه';
	document.getElementById('admin_form_submit_btn').innerText = '💾 افزودن به فروشگاه';
	document.getElementById('admin_cancel_edit_btn').style.display = 'none';
	
	if (document.getElementById('admin_reward_day')) document.getElementById('admin_reward_day').value = '';
	if (document.getElementById('admin_reward_month')) document.getElementById('admin_reward_month').value = '';
	if (document.getElementById('admin_reward_year')) document.getElementById('admin_reward_year').value = '';

	var prevBox = document.getElementById('reward_img_preview');
	if (prevBox) {
		prevBox.innerHTML = '<span style="font-size:24px;">🎁</span>';
	}
}
</script>