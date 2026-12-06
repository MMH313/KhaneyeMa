<?php
/**
 * نمایش فروشگاه و پاداش‌های والدین درون کادر اپلیکیشن (نسخه اصلاح‌شده)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'FMS_Admin' ) ) {
	require_once FMS_PLUGIN_DIR . 'admin/class-fms-admin.php';
}

global $wpdb;
$rewards_table      = $wpdb->prefix . 'fms_rewards';
$transactions_table = $wpdb->prefix . 'fms_transactions';
$current_url        = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

// محاسبه سال و ماه شمسی جاری جهت رفع مشکل تاریخ انقضا
$today_g_y = intval( date( 'Y' ) );
$today_g_m = intval( date( 'm' ) );
$today_g_d = intval( date( 'd' ) );
list( $current_j_y, $current_j_m, $current_j_d ) = FMS_Admin::gregorian_to_jalali( $today_g_y, $today_g_m, $today_g_d );

$mystery_table  = $wpdb->prefix . 'fms_mystery_prizes';
$active_rewards = $wpdb->get_results( "SELECT * FROM {$rewards_table} WHERE status IN ('active', 'draft', 'funded') ORDER BY id DESC" );
$suggestions    = $wpdb->get_results( "SELECT * FROM {$rewards_table} WHERE status = 'draft' AND suggested_by > 0 ORDER BY id DESC" );
$spend_logs     = $wpdb->get_results( "SELECT t.*, u.display_name FROM {$transactions_table} t JOIN {$wpdb->users} u ON t.user_id = u.ID WHERE t.type = 'spend' ORDER BY t.id DESC LIMIT 20" );

// واکشی فرزندان خانواده جهت انتخابگر اعضای مجاز پاداش
$family_children = array();
if ( class_exists( 'FMS_Auth' ) && method_exists( 'FMS_Auth', 'get_children' ) ) {
	$family_children = FMS_Auth::get_children();
} else {
	$family_children = get_users( array( 'role__not_in' => array( 'administrator' ) ) );
}
if ( ! is_array( $family_children ) ) $family_children = array();

// واکشی اهداف پس‌انداز فعال فرزندان (Wishlist Goals v1.4.2)
$goals_table = $wpdb->prefix . 'fms_reward_goals';
$active_reward_goals = array();
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$goals_table}'" ) === $goals_table ) {
	$raw_goals = $wpdb->get_results( "
		SELECT g.*, u.display_name 
		FROM {$goals_table} g 
		JOIN {$wpdb->users} u ON g.user_id = u.ID 
		WHERE g.status = 'in_progress'
	" );
	if ( ! empty( $raw_goals ) ) {
		foreach ( $raw_goals as $rg ) {
			$active_reward_goals[ intval( $rg->reward_id ) ][] = $rg;
		}
	}
}

// واکشی جوایز تعریف‌شده جعبه شانس والد (اقدام GAME-03)
$mystery_prizes = $wpdb->get_results( "SELECT * FROM {$mystery_table} ORDER BY id DESC" );
// نشانی پایدار سربرگ فروشگاه والدین جهت جلوگیری از پرش به سربرگ اول (اقدام BUG-02)
$target_parent_store_url = add_query_arg( 'active_tab', 'tab-parent-store', remove_query_arg( array( 'message', 'active_tab' ), $current_url ) );

$rewards_json = array();
foreach ( $active_rewards as $r ) {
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
		'id'           => $r->id,
		'title'        => $r->title,
		'type'         => $r->type,
		'price'        => floatval( $r->price ),
		'status'       => $r->status,
		'description'  => isset( $r->description ) ? $r->description : '',
		'icon'         => isset( $r->icon ) ? $r->icon : '',
		'image_url'    => ( isset( $r->icon ) && ( filter_var( $r->icon, FILTER_VALIDATE_URL ) || strpos( $r->icon, 'fms_serve_media' ) !== false ) ) ? $r->icon : '',
		'target_users' => isset( $r->target_users ) ? $r->target_users : '',
		'suggested_by' => isset( $r->suggested_by ) ? intval( $r->suggested_by ) : 0,
		'exp_day'      => $exp_day,
		'exp_month'    => $exp_month,
		'exp_year'     => $exp_year,
	);
}
?>

<div style="display:flex; flex-direction:column; gap:20px;">

	<!-- پیام‌های سیستم -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'reward_added' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				✅ پاداش جدید با موفقیت به فروشگاه اضافه شد.
			</div>
		<?php elseif ( $_GET['message'] === 'reward_updated' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				✅ مشخصات پاداش با موفقیت به‌روزرسانی شد.
			</div>
<?php elseif ( $_GET['message'] === 'reward_deleted' ) : ?>
			<div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				🗑️ پاداش مورد نظر از فروشگاه حذف گردید.
			</div>
		<?php elseif ( $_GET['message'] === 'mystery_prize_added' ) : ?>
			<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				🎁 جایزه جدید با موفقیت به استخر گردونه شانس اضافه شد.
			</div>
		<?php elseif ( $_GET['message'] === 'mystery_prize_deleted' ) : ?>
			<div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px; font-size:13px; font-weight:bold;">
				🗑️ جایزه از استخر گردونه شانس حذف شد.
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- نوار ابزار مینی‌مال مدیریت فروشگاه والدین (v1.4.0) -->
	<div style="background:#ffffff; border-radius:14px; padding:14px 18px; box-shadow:0 2px 6px rgba(0,0,0,0.03); border:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
		<div style="display:flex; align-items:center; gap:8px;">
			<span style="font-size:20px;">🛍️</span>
			<strong style="font-size:14px; color:#0f172a;">مدیریت ویترین و جوایز فرزندان</strong>
		</div>
		<div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
			<!-- کلید مینی‌مال باز کردن پاپ‌آپ تعریف پاداش جدید -->
			<button type="button" id="fms_btn_create_reward" onclick="fmsOpenCreateRewardModal()" style="background:#2563eb; color:#ffffff; border:none; padding:9px 18px; border-radius:10px; font-size:12.5px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 5px rgba(37,99,235,0.25);">
				<span>➕ افزودن پاداش جدید</span>
			</button>

			<!-- کلید مینی‌مال افزودن جایزه گردونه شانس -->
			<button type="button" id="fms_btn_add_mystery" onclick="fmsOpenAddMysteryModal()" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a; padding:9px 16px; border-radius:10px; font-size:12.5px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
				<span>🎰 افزودن جایزه به جعبه شانس</span>
			</button>
		</div>
	</div>

	<!-- مخزن پنهان قالب فرم تعریف و ویرایش پاداش جهت تزریق به پاپ‌آپ سراسری -->
	<div id="fms_parent_reward_modal_template" style="display:none;">
		<form id="fms_modal_reward_form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="display:flex; flex-direction:column; gap:14px;">
			<input type="hidden" name="action" value="fms_add_reward">
			<input type="hidden" name="reward_id" id="form_reward_id" value="0">
			<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $target_parent_store_url ); ?>">
			<?php wp_nonce_field( 'fms_add_reward_action', 'fms_add_reward_nonce' ); ?>

			<!-- سطر اول -->
			<div style="display:grid; grid-template-columns: 2fr 1fr 1fr; gap:10px;">
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">عنوان پاداش:</label>
					<input type="text" name="reward_title" id="reward_form_title" required style="width:100%; padding:9px 12px; border-radius:8px; border:1px solid #cbd5e1; font-size:13px; box-sizing:border-box;" placeholder="مثال: ۲ ساعت بازی با کنسول">
				</div>
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">نوع پاداش:</label>
					<select name="reward_type" id="reward_form_type" style="width:100%; padding:9px 8px; border-radius:8px; border:1px solid #cbd5e1; font-size:12.5px; box-sizing:border-box;">
						<option value="individual">فردی</option>
						<option value="crowdfund">مشارکتی (جمعی)</option>
					</select>
				</div>
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">قیمت (امتیاز):</label>
					<input type="number" step="0.5" min="1" name="reward_price" id="reward_form_price" required style="width:100%; padding:9px 12px; border-radius:8px; border:1px solid #cbd5e1; font-size:13px; box-sizing:border-box;">
				</div>
			</div>

			<!-- سطر دوم: آدرس تصویر، وضعیت و انقضا -->
			<div style="display:grid; grid-template-columns: 1.5fr 1fr 1.5fr; gap:10px;">
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">تصویر پاداش:</label>
					<div style="display:flex; align-items:center; gap:8px;">
						<input type="hidden" name="reward_icon" id="reward_form_icon" value="">
						<button type="button" class="button" onclick="fmsOpenMediaUploader('reward_form_icon', 'reward_img_preview')" style="padding:7px 10px; font-size:11.5px; cursor:pointer; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; font-weight:bold;">
							📷 انتخاب تصویر
						</button>
						<div id="reward_img_preview" style="display:flex; align-items:center;">
							<span style="font-size:22px;">🎁</span>
						</div>
					</div>
				</div>
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">وضعیت پاداش:</label>
					<select name="reward_status" id="reward_form_status" style="width:100%; padding:9px 8px; border-radius:8px; border:1px solid #cbd5e1; font-size:12.5px; box-sizing:border-box;">
						<option value="active">فعال (در ویترین)</option>
						<option value="draft">پیش‌نویس</option>
					</select>
				</div>
				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">تاریخ انقضا (شمسی):</label>
					<div style="display:flex; gap:3px; align-items:center;">
						<select name="expiry_day" id="reward_form_day" style="flex:1; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
							<option value="">روز</option>
							<?php for ( $i = 1; $i <= 31; $i++ ) : ?>
								<option value="<?php echo $i; ?>"><?php echo $i; ?></option>
							<?php endfor; ?>
						</select>
						<select name="expiry_month" id="reward_form_month" style="flex:1.4; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
							<option value="">ماه</option>
							<?php 
							$months = array( 1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند' );
							foreach ( $months as $num => $m_name ) : ?>
								<option value="<?php echo $num; ?>"><?php echo $m_name; ?></option>
							<?php endforeach; ?>
						</select>
						<select name="expiry_year" id="reward_form_year" style="flex:1.4; padding:7px 2px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; text-align:center;">
							<option value="">سال</option>
							<?php for ( $y = $current_j_y; $y <= $current_j_y + 5; $y++ ) : ?>
								<option value="<?php echo $y; ?>" <?php selected( $y, $current_j_y ); ?>><?php echo $y; ?></option>
							<?php endfor; ?>
						</select>
					</div>
				</div>
			</div>

			<!-- سطر تخصیص و انتخاب اعضای مجاز (سهم برابر و هدفمندی) -->
			<div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:12px;">
				<label style="font-size:12px; font-weight:bold; color:#0f172a; display:block; margin-bottom:6px;">🎯 اعضای مجاز برای این پاداش:</label>
				<div style="display:flex; gap:14px; margin-bottom:8px; flex-wrap:wrap;">
					<label style="font-size:12px; color:#1e293b; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
						<input type="radio" name="reward_target_mode" id="target_mode_all" value="all" checked onchange="fmsToggleRewardTargetMode(this.value)"> 🌐 همه فرزندان (عمومی)
					</label>
					<label style="font-size:12px; color:#2563eb; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
						<input type="radio" name="reward_target_mode" id="target_mode_custom" value="custom" onchange="fmsToggleRewardTargetMode(this.value)"> 👥 فرزندان منتخب
					</label>
				</div>

				<div id="fms_reward_children_list" style="display:none; gap:8px; flex-wrap:wrap; padding-top:6px; border-top:1px dashed #cbd5e1;">
					<?php foreach ( $family_children as $fc ) : ?>
						<label style="display:inline-flex; align-items:center; gap:5px; background:#fff; padding:6px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:11.5px; cursor:pointer;">
							<input type="checkbox" name="target_users[]" id="reward_user_<?php echo $fc->ID; ?>" value="<?php echo esc_attr( $fc->ID ); ?>" class="fms-reward-user-chk" onchange="fmsUpdateEqualShareHint()">
							<span>👤 <?php echo esc_html( $fc->display_name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<small id="fms_reward_share_hint" style="color:#64748b; font-size:11px; margin-top:6px; display:block;">* پاداش برای همه اعضای خانواده در ویترین قابل مشاهده خواهد بود.</small>
			</div>

			<!-- سطر توضیحات -->
			<div>
				<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">توضیحات و شرایط تحویل پاداش:</label>
				<input type="text" name="reward_description" id="reward_form_desc" placeholder="توضیح شرایط استفاده، زمان تحویل و جزئیات پاداش..." style="width:100%; padding:9px 12px; border-radius:8px; border:1px solid #cbd5e1; font-size:12.5px; box-sizing:border-box;">
			</div>

			<div style="display:flex; justify-content:flex-end; gap:8px; margin-top:8px; border-top:1px solid #e2e8f0; padding-top:12px;">
				<button type="button" onclick="fmsCloseModal()" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 16px; border-radius:8px; font-size:12px; font-weight:bold; cursor:pointer;">
					انصراف
				</button>
				<button type="submit" id="fms_modal_reward_submit_btn" style="background:#2563eb; color:#fff; border:none; padding:9px 24px; border-radius:8px; font-size:12.5px; font-weight:bold; cursor:pointer; box-shadow:0 2px 4px rgba(37,99,235,0.2);">
					💾 ذخیره پاداش
				</button>
			</div>
		</form>
	</div>

	<!-- باکس ۲: پیشنهادات جدید فرزندان با امکان بازبینی کامل -->
	<?php if ( ! empty( $suggestions ) ) : ?>
		<div style="background:#fffbeb; border-radius:12px; padding:20px; border:1px dashed #f59e0b;">
			<h3 style="margin-top:0; color:#b45309; font-size:15px; border-bottom:1px dashed #fcd34d; padding-bottom:8px;">
				💡 پاداش‌های پیشنهادی فرزندان (نیازمند بررسی و قیمت‌گذاری)
			</h3>
			<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:15px; margin-top:15px;">
				<?php foreach ( $suggestions as $sug ) : 
					$suggester_info = get_userdata( $sug->suggested_by );
					$suggester_name = $suggester_info ? $suggester_info->display_name : 'فرزند';
				?>
					<div style="background:#fff; padding:15px; border-radius:8px; border:1px solid #fcd34d; display:flex; flex-direction:column; justify-content:space-between;">
						<div>
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
								<strong style="color:#1e293b; font-size:14px;"><?php echo esc_html( $sug->title ); ?></strong>
								<span style="font-size:11px; background:#fef3c7; color:#92400e; padding:2px 6px; border-radius:4px;">پیشنهاد دهنده: <?php echo esc_html( $suggester_name ); ?></span>
							</div>
							<?php if ( ! empty( $sug->description ) ) : ?>
								<p style="font-size:12px; color:#64748b; margin:4px 0 10px 0;"><?php echo esc_html( $sug->description ); ?></p>
							<?php endif; ?>
						</div>
						
						<div style="display:flex; gap:8px; border-top:1px dashed #fde68a; padding-top:10px; margin-top:8px;">
							<button type="button" onclick="fmsReviewSuggestion(<?php echo htmlspecialchars( json_encode( $sug ), ENT_QUOTES, 'UTF-8' ); ?>)" style="flex:1; background:#2563eb; color:#fff; border:none; padding:7px; border-radius:6px; font-size:12px; font-weight:bold; cursor:pointer;">
								📝 بررسی و قیمت‌گذاری کامل
							</button>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" onsubmit="return confirm('آیا از رد کردن این پیشنهاد مطمئن هستید؟');" style="margin:0;">
								<input type="hidden" name="action" value="fms_approve_suggestion">
								<input type="hidden" name="reward_id" value="<?php echo esc_attr( $sug->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $target_parent_store_url ); ?>">
								<button type="submit" name="suggestion_action" value="reject" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:7px 12px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:bold;">
									رد
								</button>
							</form>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- باکس ۳: ویترین تمام‌عرض پاداش‌ها با نمایش توضیحات و تصویر/آیکون -->
	<div style="background:#fff; border-radius:12px; padding:20px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
		<h3 style="margin-top:0; color:#0f172a; font-size:15px; border-bottom:2px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
			🎁 ویترین فروشگاه و جوایز
		</h3>
		
		<?php if ( empty( $active_rewards ) ) : ?>
			<p style="color:#94a3b8; font-size:13px; text-align:center; padding:20px;">هیچ پاداشی هنوز تعریف نشده است.</p>
		<?php else : ?>
			<div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap:15px;">
<?php foreach ( $active_rewards as $rew ) : 
					$raw_icon  = isset( $rew->icon ) ? trim( $rew->icon ) : '';
					$has_image = ! empty( $raw_icon ) && (
						filter_var( $raw_icon, FILTER_VALIDATE_URL ) ||
						strpos( $raw_icon, 'fms_serve_media' ) !== false ||
						strpos( $raw_icon, 'http' ) === 0 ||
						preg_match( '/\.(jpg|jpeg|png|webp|gif|svg)$/i', parse_url( $raw_icon, PHP_URL_PATH ) )
					);
				?>
					<div style="border:1px solid #e2e8f0; border-radius:10px; padding:15px; background:#fafafa; display:flex; flex-direction:column; justify-content:space-between;">
						<div>
							<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px;">
								<?php if ( $has_image ) : ?>
									<img src="<?php echo esc_url( $raw_icon ); ?>" referrerpolicy="no-referrer" alt="<?php echo esc_attr( $rew->title ); ?>" style="width:48px; height:48px; border-radius:8px; object-fit:cover; border:1px solid #cbd5e1; background:#fff;">
								<?php elseif ( ! empty( $raw_icon ) ) : ?>
									<span style="font-size:28px;"><?php echo esc_html( $raw_icon ); ?></span>
								<?php else : ?>
									<span style="font-size:28px;">🎁</span>
								<?php endif; ?>
								
								<span style="background:#eff6ff; color:#2563eb; padding:4px 8px; border-radius:6px; font-size:12px; font-weight:bold;">
									<?php echo floatval( $rew->price ); ?> امتیاز
								</span>
							</div>

							<h4 style="margin:6px 0 4px 0; color:#1e293b; font-size:14px; font-weight:bold;"><?php echo esc_html( $rew->title ); ?></h4>
							<div style="font-size:11px; color:#64748b; margin-bottom:6px; display:flex; flex-direction:column; gap:3px;">
								<div>
									نوع: <strong><?php echo $rew->type === 'crowdfund' ? '🤝 مشارکتی' : '👤 فردی'; ?></strong>
									<?php if ( $rew->status === 'draft' ) : ?>
										<span style="color:#d97706; margin-right:4px;">(پیش‌نویس)</span>
									<?php endif; ?>
								</div>
								<?php 
								// نمایش برچسب اعضای مجاز پاداش
								$target_label = '🌐 همه اعضا';
								if ( ! empty( $rew->target_users ) ) {
									$u_ids = array_filter( array_map( 'intval', explode( ',', $rew->target_users ) ) );
									$names = array();
									foreach ( $u_ids as $uid ) {
										$ud = get_userdata( $uid );
										if ( $ud ) $names[] = $ud->display_name;
									}
									if ( ! empty( $names ) ) {
										$target_label = '🎯 ' . implode( '، ', $names );
									}
								}
								?>
								<span style="font-size:10.5px; background:#f1f5f9; color:#334155; padding:2px 6px; border-radius:4px; align-self:flex-start;">
									<?php echo esc_html( $target_label ); ?>
								</span>
							</div>

							<!-- نمایش قطعی توضیحات پاداش -->
							<div style="font-size:12px; color:#475569; background:#fff; padding:8px; border-radius:6px; border:1px solid #f1f5f9; min-height:40px; margin-bottom:10px;">
								<?php echo ! empty( $rew->description ) ? esc_html( $rew->description ) : '<span style="color:#94a3b8; font-style:italic;">بدون توضیحات ثبت‌شده</span>'; ?>
							</div>

							<?php 
							// نمایش وضعیت هدف‌گذاری فرزندان و دکمه کمک والد (v1.4.2)
							$rew_id_int = intval( $rew->id );
							if ( ! empty( $active_reward_goals[ $rew_id_int ] ) ) : ?>
								<div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:8px 10px; margin-bottom:10px; display:flex; flex-direction:column; gap:6px;">
									<?php foreach ( $active_reward_goals[ $rew_id_int ] as $c_goal ) : 
										$g_pct = ( floatval( $c_goal->target_points ) > 0 ) ? min( 100, round( ( floatval( $c_goal->saved_points ) / floatval( $c_goal->target_points ) ) * 100 ) ) : 0;
									?>
										<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:4px;">
											<div style="font-size:11px; color:#1e40af; font-weight:bold;">
												🎯 هدف <strong><?php echo esc_html( $c_goal->display_name ); ?></strong> (<?php echo $g_pct; ?>٪ تامین شده)
											</div>
											<button type="button" onclick="fmsTriggerGiftForGoal(<?php echo intval( $c_goal->user_id ); ?>, <?php echo intval( $c_goal->id ); ?>, '<?php echo esc_js( $rew->title ); ?>')" style="background:#3b82f6; color:#fff; border:none; padding:3px 8px; border-radius:6px; font-size:10.5px; font-weight:bold; cursor:pointer;">
												💝 کمک به این هدف
											</button>
										</div>
										<div style="background:#dbeafe; border-radius:4px; height:5px; overflow:hidden;">
											<div style="background:#2563eb; width:<?php echo $g_pct; ?>%; height:100%;"></div>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<div style="display:flex; gap:8px; border-top:1px dashed #cbd5e1; padding-top:10px; margin-top:5px;">
							<button type="button" onclick="fmsEditReward(<?php echo $rew->id; ?>)" style="flex:1; background:#f59e0b; color:#fff; border:none; padding:7px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:bold;">
								✏️ ویرایش
							</button>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" onsubmit="return confirm('آیا از حذف این پاداش مطمئن هستید؟');" style="margin:0; flex:1;">
								<input type="hidden" name="action" value="fms_delete_reward">
								<input type="hidden" name="delete_reward_id" value="<?php echo esc_attr( $rew->id ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $target_parent_store_url ); ?>">
								<?php wp_nonce_field( 'fms_delete_reward_action', 'fms_delete_reward_nonce' ); ?>
								<button type="submit" style="width:100%; background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:7px; border-radius:6px; font-size:12px; cursor:pointer; font-weight:bold;">
									🗑️ حذف
								</button>
							</form>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

<!-- باکس ۴: تاریخچه خریدهای فرزندان -->
	<div style="background:#fff; border-radius:12px; padding:20px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
		<h3 style="margin-top:0; color:#0f172a; font-size:15px; border-bottom:2px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
			🛒 تاریخچه خریدهای فرزندان
		</h3>
		<?php if ( empty( $spend_logs ) ) : ?>
			<p style="color:#94a3b8; font-size:13px; text-align:center; padding:15px;">هنوز خریدی در سامانه ثبت نشده است.</p>
		<?php else : ?>
			<div style="display:flex; flex-direction:column; gap:8px;">
				<?php foreach ( $spend_logs as $log ) : ?>
					<div style="padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; display:flex; justify-content:space-between; align-items:center; font-size:13px;">
						<div>
							<strong style="color:#2563eb;"><?php echo esc_html( $log->display_name ); ?></strong>: 
							<span style="color:#475569; margin-right:5px;"><?php echo esc_html( $log->description ); ?></span>
						</div>
						<div style="font-weight:bold; color:#ef4444; direction:ltr;">
							<?php echo floatval( $log->amount ); ?> امتیاز
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- باکس ۵: مدیریت استخر جوایز جعبه شانس (اقدام GAME-03) -->
	<div style="background:#fff; border-radius:12px; padding:20px; border:2px solid #f59e0b; box-shadow:0 1px 3px rgba(245,158,11,0.08);">
		<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #fef3c7; padding-bottom:10px; margin-bottom:15px;">
			<h3 style="margin:0; color:#b45309; font-size:15px; display:flex; align-items:center; gap:8px;">
				<span>🎰</span> <span>مدیریت جوایز جعبه شانس (استخر «شگفت‌زده‌ام کن!»)</span>
			</h3>
			<span style="font-size:11px; background:#fef3c7; color:#92400e; padding:3px 8px; border-radius:12px; font-weight:bold;">
				هزینه گشودن برای فرزند: ۵ سکه
			</span>
		</div>

		<div style="display:flex; justify-content:flex-end; margin-bottom:15px;">
			<button type="button" onclick="fmsOpenAddMysteryModal()" style="background:#d97706; color:#ffffff; border:none; padding:8px 18px; border-radius:8px; font-size:12px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
				➕ افزودن جایزه جدید به گردونه
			</button>
		</div>

<!-- مخزن پنهان قالب فرم افزودن جایزه گردونه شانس جهت تزریق به پاپ‌آپ سراسری -->
		<div id="fms_mystery_prize_modal_template" style="display:none;">
			<form id="fms_add_mystery_prize_form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex; flex-direction:column; gap:14px;" onsubmit="fmsSubmitMysteryPrizeDirect(event)">
				<input type="hidden" name="action" value="fms_add_mystery_prize">
				<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $target_parent_store_url ); ?>">
				<?php wp_nonce_field( 'fms_add_mystery_action', 'fms_add_mystery_nonce' ); ?>

				<div>
					<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">عنوان پاداش شانس:</label>
					<input type="text" name="prize_title" required placeholder="مثال: ۱ ساعت بازی دلخواه یا پخت کیک" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
				</div>

				<div style="display:grid; grid-template-columns: 1.5fr 1fr 1fr; gap:10px;">
					<div>
						<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">نوع پاداش:</label>
						<select name="prize_type" style="width:100%; padding:9px 8px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; box-sizing:border-box;">
							<option value="custom">🎁 پاداش تجربی / تعهد والد</option>
							<option value="coins">🪙 سکه طلا (مستقیم)</option>
							<option value="streak_freeze">🛡️ سپر محافظ استمرار</option>
							<option value="discount_coupon">🎫 کوپن تخفیف فروشگاه (درصد)</option>
						</select>
					</div>
					<div>
						<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">مقدار / ارزش عددی:</label>
						<input type="number" step="1" min="1" name="value_amount" value="10" required style="width:100%; padding:9px 8px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; box-sizing:border-box; text-align:center;">
					</div>
					<div>
						<label style="font-size:12px; font-weight:bold; color:#334155; display:block; margin-bottom:4px;">وزن شانس (۵ تا ۱۰۰):</label>
						<input type="number" step="1" min="5" max="100" name="drop_rate" value="20" required style="width:100%; padding:9px 8px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; box-sizing:border-box; text-align:center;">
					</div>
				</div>

				<div style="display:flex; justify-content:flex-end; gap:8px; margin-top:8px; border-top:1px solid #e2e8f0; padding-top:12px;">
					<button type="button" onclick="fmsCloseModal()" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 16px; border-radius:8px; font-size:12px; font-weight:bold; cursor:pointer;">
						انصراف
					</button>
					<button type="submit" style="background:#d97706; color:#fff; border:none; padding:9px 22px; border-radius:8px; font-size:12.5px; font-weight:bold; cursor:pointer; box-shadow:0 2px 4px rgba(217,119,6,0.2);">
						➕ ثبت در گردونه
					</button>
				</div>
			</form>
		</div>

		<!-- جدول جوایز موجود در استخر شانس -->
		<table style="width:100%; border-collapse:collapse; font-size:12px; text-align:right;">
			<thead>
				<tr style="border-bottom:2px solid #e2e8f0; color:#475569;">
					<th style="padding:8px;">عنوان جایزه</th>
					<th style="padding:8px;">نوع</th>
					<th style="padding:8px;">ارزش</th>
					<th style="padding:8px;">وزن شانس</th>
					<th style="padding:8px; text-align:center;">عملیات</th>
				</tr>
			</thead>
			<tbody id="fms_mystery_prizes_tbody">
				<?php if ( empty( $mystery_prizes ) ) : ?>
					<tr id="fms_mystery_empty_row">
						<td colspan="5" style="text-align:center; padding:18px; color:#94a3b8; font-size:12.5px;">
							🎁 هنوز هیچ جایزه‌ای برای گردونه شانس تعریف نشده است. با زدن دکمه «افزودن جایزه جدید» اولین جایزه را ثبت کنید!
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $mystery_prizes as $mp ) : 
						$p_type = isset( $mp->type ) ? $mp->type : ( isset( $mp->prize_type ) ? $mp->prize_type : 'custom' );
						$p_val  = isset( $mp->reward_value ) ? $mp->reward_value : ( isset( $mp->value_amount ) ? $mp->value_amount : 0 );
						$p_drop = isset( $mp->drop_weight ) ? $mp->drop_weight : ( isset( $mp->drop_rate ) ? $mp->drop_rate : 10 );

						$type_lbl = '🎲 پاداش تجربی والد';
						if ( $p_type === 'coins' ) $type_lbl = '🪙 سکه نقدی';
						elseif ( $p_type === 'streak_freeze' ) $type_lbl = '🛡️ سپر استمرار';
						elseif ( $p_type === 'discount_coupon' ) $type_lbl = '🎫 کوپن تخفیف';
					?>
						<tr style="border-bottom:1px solid #f1f5f9;">
							<td style="padding:10px; font-weight:bold; color:#0f172a;"><?php echo esc_html( $mp->title ); ?></td>
							<td style="padding:10px; color:#64748b;"><?php echo esc_html( $type_lbl ); ?></td>
							<td style="padding:10px; font-weight:bold; color:#2563eb;"><?php echo ( $p_type === 'custom' ) ? 'تعهد واقعی' : esc_html( $p_val ); ?></td>
							<td style="padding:10px;"><span style="background:#fef3c7; color:#92400e; padding:2px 8px; border-radius:10px; font-weight:bold; font-size:11px;">وزن <?php echo intval( $p_drop ); ?></span></td>
							<td style="padding:10px; text-align:center;">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" style="margin:0;" onsubmit="return confirm('آیا از حذف این جایزه از گردونه شانس مطمئن هستید؟');">
									<input type="hidden" name="action" value="fms_delete_mystery_prize">
									<input type="hidden" name="prize_id" value="<?php echo esc_attr( $mp->id ); ?>">
									<input type="hidden" name="redirect_url" value="<?php echo esc_attr( $target_parent_store_url ); ?>">
									<?php wp_nonce_field( 'fms_del_mystery_action', 'fms_del_mystery_nonce' ); ?>
									<button type="submit" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:5px 12px; border-radius:6px; font-size:11.5px; cursor:pointer; font-weight:bold;">
										🗑️ حذف
									</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

</div>

<script>
var fmsRewardsData = <?php echo json_encode( $rewards_json ); ?>;

function fmsToggleRewardTargetMode(mode) {
	var modal = document.querySelector('#fms-universal-modal') || document;
	var list = modal.querySelector('#fms_reward_children_list');
	var hint = modal.querySelector('#fms_reward_share_hint');
	var typeSel = modal.querySelector('#reward_form_type');
	var isCrowdfund = typeSel && typeSel.value === 'crowdfund';

	if (mode === 'custom') {
		if (list) list.style.display = 'flex';
		fmsUpdateEqualShareHint();
	} else {
		if (list) {
			list.style.display = 'none';
			var chks = list.querySelectorAll('.fms-reward-user-chk');
			for (var i = 0; i < chks.length; i++) chks[i].checked = false;
		}
		if (hint) {
			hint.innerText = isCrowdfund ? '* پاداش مشارکتی عمومی برای همه فرزندان خانواده فعال است.' : '* پاداش برای همه اعضای خانواده در ویترین قابل مشاهده خواهد بود.';
			hint.style.color = '#64748b';
		}
	}
}

function fmsUpdateEqualShareHint() {
	var modal = document.querySelector('#fms-universal-modal') || document;
	var typeSel = modal.querySelector('#reward_form_type');
	var priceInput = modal.querySelector('#reward_form_price');
	var hint = modal.querySelector('#fms_reward_share_hint');
	var chks = modal.querySelectorAll('.fms-reward-user-chk:checked');
	var isCrowdfund = typeSel && typeSel.value === 'crowdfund';

	if (!hint) return;

	if (isCrowdfund) {
		var count = chks.length;
		var price = parseFloat(priceInput ? priceInput.value : 0) || 0;
		if (count >= 2) {
			var quota = (price > 0) ? (price / count).toFixed(1) : 0;
			hint.innerText = '⚖️ قاعده سهم برابر: ' + count + ' عضو شریک انتخاب شدند. سهم هر عضو دقیقاً ' + quota + ' سکه خواهد بود.';
			hint.style.color = '#15803d';
		} else {
			hint.innerText = '⚠️ برای پاداش مشارکتی منتخب، حداقل ۲ فرزند همکار را انتخاب فرمایید.';
			hint.style.color = '#b45309';
		}
	} else {
		hint.innerText = (chks.length > 0) ? '🎯 این پاداش منحصراً برای ' + chks.length + ' فرزند انتخاب‌شده در ویترین نمایش داده می‌شود.' : 'لطفاً فرزندان مجاز را انتخاب کنید.';
		hint.style.color = '#2563eb';
	}
}

// باز کردن پاپ‌آپ تعریف پاداش جدید (v1.4.2)
function fmsOpenCreateRewardModal() {
	var tpl = document.getElementById('fms_parent_reward_modal_template');
	if (!tpl) return;

	fmsOpenModal('➕ تعریف پاداش جدید در فروشگاه', tpl.innerHTML);

	setTimeout(function() {
		var modalDialog = document.getElementById('fms-universal-modal');
		if (modalDialog) {
			var form = modalDialog.querySelector('form');
			if (form) form.reset();
			var rewId = modalDialog.querySelector('input[name="reward_id"]');
			if (rewId) rewId.value = '0';
			var prev = modalDialog.querySelector('#reward_img_preview');
			if (prev) prev.innerHTML = '<span style="font-size:22px;">🎁</span>';
			var submitBtn = modalDialog.querySelector('#fms_modal_reward_submit_btn');
			if (submitBtn) submitBtn.innerText = '💾 افزودن به فروشگاه';
			
			fmsToggleRewardTargetMode('all');

			var typeSel = modalDialog.querySelector('#reward_form_type');
			if (typeSel) {
				typeSel.addEventListener('change', function() {
					var curMode = modalDialog.querySelector('input[name="reward_target_mode"]:checked');
					fmsToggleRewardTargetMode(curMode ? curMode.value : 'all');
				});
			}
			var pInput = modalDialog.querySelector('#reward_form_price');
			if (pInput) {
				pInput.addEventListener('input', fmsUpdateEqualShareHint);
			}

			if (typeof fmsBindAjaxForms === 'function') {
				fmsBindAjaxForms(modalDialog);
			}
		}
	}, 50);
}

// باز کردن پاپ‌آپ افزودن جایزه گردونه شانس (v1.4.2)
function fmsOpenAddMysteryModal() {
	var tpl = document.getElementById('fms_mystery_prize_modal_template');
	if (!tpl) return;

	fmsOpenModal('🎰 افزودن جایزه جدید به استخر گردونه شانس', tpl.innerHTML);

	setTimeout(function() {
		var modalDialog = document.getElementById('fms-universal-modal');
		if (modalDialog) {
			var form = modalDialog.querySelector('form');
			if (form) form.reset();
		}
	}, 50);
}

// ثبت قطعی و بی‌واسطه فرم جایزه شانس بدون اختلال
function fmsSubmitMysteryPrizeDirect(e) {
	e.preventDefault();
	var form = e.target;
	var submitBtn = form.querySelector('button[type="submit"]');
	if (submitBtn) {
		submitBtn.disabled = true;
		submitBtn.innerText = 'در حال ذخیره‌سازی...';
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
				fmsShowToast(res.data.message || 'جایزه با موفقیت ذخیره شد.', 'success', 2500);
			} else {
				alert(res.data.message || 'جایزه ذخیره شد.');
			}
			setTimeout(function() {
				window.location.reload();
			}, 600);
		} else {
			alert(res.data ? res.data.message : 'خطا در ثبت جایزه.');
			if (submitBtn) {
				submitBtn.disabled = false;
				submitBtn.innerText = '➕ افزودن جایزه به گردونه';
			}
		}
	})
	.catch(function(err) {
		// در صورت هرگونه قطعی شبکه، فال‌بک ارسال کلاسیک فرم انجام می‌شود
		form.submit();
	});
}

// تابع اختصاصی ثبت فرم جایزه بدون خطا و به‌روزرسانی صفحه
function fmsSubmitMysteryPrize(e) {
	e.preventDefault();
	var form = e.target;
	var submitBtn = form.querySelector('button[type="submit"]');
	if (submitBtn) {
		submitBtn.disabled = true;
		submitBtn.innerText = 'در حال ثبت...';
	}

	var formData = new FormData(form);
	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res.success) {
			if (typeof fmsCloseModal === 'function') fmsCloseModal();
			if (typeof fmsShowToast === 'function') {
				fmsShowToast(res.data && res.data.message ? res.data.message : 'جایزه با موفقیت ثبت شد.', 'success', 3000);
			} else {
				alert(res.data && res.data.message ? res.data.message : 'جایزه با موفقیت ثبت شد.');
			}
			setTimeout(function() {
				window.location.reload();
			}, 600);
		} else {
			alert(res.data && res.data.message ? res.data.message : 'خطا در ثبت جایزه.');
			if (submitBtn) {
				submitBtn.disabled = false;
				submitBtn.innerText = '➕ ثبت در گردونه';
			}
		}
	})
	.catch(function() {
		// در صورت عدم پاسخ ایجکس، ارسال سنتی فرم برای اطمینان از ثبت قطعی
		form.submit();
	});
}

// باز کردن پاپ‌آپ ویرایش پاداش درون مودال بدون پرش صفحه (v1.4.0)
function fmsEditReward(id) {
	var rew = null;
	if (typeof fmsRewardsData !== 'undefined') {
		rew = fmsRewardsData.find(function(r) { return r.id == id; });
	}
	if (!rew) return;

	var tpl = document.getElementById('fms_parent_reward_modal_template');
	if (!tpl) return;

	fmsOpenModal('✏️ ویرایش پاداش: ' + rew.title, tpl.innerHTML);

	setTimeout(function() {
		var modalDialog = document.getElementById('fms-universal-modal');
		if (!modalDialog) return;

		var fId = modalDialog.querySelector('input[name="reward_id"]');
		if (fId) fId.value = rew.id;
		var fTitle = modalDialog.querySelector('input[name="reward_title"]');
		if (fTitle) fTitle.value = rew.title;
		var fType = modalDialog.querySelector('select[name="reward_type"]');
		if (fType) fType.value = rew.type;
		var fPrice = modalDialog.querySelector('input[name="reward_price"]');
		if (fPrice) fPrice.value = rew.price;
		var fStatus = modalDialog.querySelector('select[name="reward_status"]');
		if (fStatus) fStatus.value = rew.status;

		var fDesc = modalDialog.querySelector('input[name="reward_description"]');
		if (fDesc) fDesc.value = rew.description || '';
		var fIcon = modalDialog.querySelector('input[name="reward_icon"]');
		if (fIcon) fIcon.value = rew.icon || '';

		// بارگذاری وضعیت اعضای مجاز پاداش
		var chks = modalDialog.querySelectorAll('.fms-reward-user-chk');
		for (var k = 0; k < chks.length; k++) chks[k].checked = false;

		if (rew.target_users && rew.target_users.trim() !== '') {
			var rModeCustom = modalDialog.querySelector('#target_mode_custom');
			if (rModeCustom) rModeCustom.checked = true;
			fmsToggleRewardTargetMode('custom');
			var uList = rew.target_users.split(',');
			for (var m = 0; m < uList.length; m++) {
				var chk = modalDialog.querySelector('#reward_user_' + uList[m].trim());
				if (chk) chk.checked = true;
			}
			fmsUpdateEqualShareHint();
		} else {
			var rModeAll = modalDialog.querySelector('#target_mode_all');
			if (rModeAll) rModeAll.checked = true;
			fmsToggleRewardTargetMode('all');
		}

		var fDay = modalDialog.querySelector('select[name="expiry_day"]');
		if (fDay) fDay.value = rew.exp_day || '';
		var fMonth = modalDialog.querySelector('select[name="expiry_month"]');
		if (fMonth) fMonth.value = rew.exp_month || '';
		var fYear = modalDialog.querySelector('select[name="expiry_year"]');
		if (fYear) fYear.value = rew.exp_year || '';

		var previewBox = modalDialog.querySelector('#reward_img_preview');
		if (previewBox) {
			if (rew.image_url) {
				previewBox.innerHTML = '<img src="' + rew.image_url + '" referrerpolicy="no-referrer" style="width:36px; height:36px; border-radius:6px; object-fit:cover; border:1px solid #cbd5e1;">';
			} else if (rew.icon) {
				previewBox.innerHTML = '<span style="font-size:24px;">' + rew.icon + '</span>';
			} else {
				previewBox.innerHTML = '<span style="font-size:24px;">🎁</span>';
			}
		}

		var submitBtn = modalDialog.querySelector('#fms_modal_reward_submit_btn');
		if (submitBtn) submitBtn.innerText = '💾 ذخیره تغییرات';

		if (typeof fmsBindAjaxForms === 'function') {
			fmsBindAjaxForms(modalDialog);
		}
	}, 60);
}

// باز کردن پاپ‌آپ بررسی و قیمت‌گذاری پیشنهاد فرزند (v1.4.0)
function fmsReviewSuggestion(sug) {
	var tpl = document.getElementById('fms_parent_reward_modal_template');
	if (!tpl) return;

	fmsOpenModal('💡 بررسی و انتشار پیشنهاد فرزند: ' + sug.title, tpl.innerHTML);

	setTimeout(function() {
		var modalDialog = document.getElementById('fms-universal-modal');
		if (!modalDialog) return;

		var fId = modalDialog.querySelector('input[name="reward_id"]');
		if (fId) fId.value = sug.id;
		var fTitle = modalDialog.querySelector('input[name="reward_title"]');
		if (fTitle) fTitle.value = sug.title;
		var fType = modalDialog.querySelector('select[name="reward_type"]');
		if (fType) fType.value = sug.type ? sug.type : 'individual';
		var fPrice = modalDialog.querySelector('input[name="reward_price"]');
		if (fPrice) fPrice.value = sug.price > 0 ? sug.price : 10;
		var fStatus = modalDialog.querySelector('select[name="reward_status"]');
		if (fStatus) fStatus.value = 'active';

		var fDesc = modalDialog.querySelector('input[name="reward_description"]');
		if (fDesc) fDesc.value = sug.description ? sug.description : '';
		var fIcon = modalDialog.querySelector('input[name="reward_icon"]');
		if (fIcon) fIcon.value = sug.icon ? sug.icon : '';

		// پیشنهاد فرزند به صورت پیش‌فرض به خودش تخصیص می‌یابد
		if (sug.suggested_by && parseInt(sug.suggested_by, 10) > 0) {
			var rModeCustom = modalDialog.querySelector('#target_mode_custom');
			if (rModeCustom) rModeCustom.checked = true;
			fmsToggleRewardTargetMode('custom');
			var sugChk = modalDialog.querySelector('#reward_user_' + sug.suggested_by);
			if (sugChk) sugChk.checked = true;
			fmsUpdateEqualShareHint();
		} else {
			var rModeAll = modalDialog.querySelector('#target_mode_all');
			if (rModeAll) rModeAll.checked = true;
			fmsToggleRewardTargetMode('all');
		}

		var previewBox = modalDialog.querySelector('#reward_img_preview');
		if (previewBox) {
			previewBox.innerHTML = '<span style="font-size:24px;">💡</span>';
		}

		var submitBtn = modalDialog.querySelector('#fms_modal_reward_submit_btn');
		if (submitBtn) submitBtn.innerText = '✅ تایید و انتشار در ویترین';

		if (typeof fmsBindAjaxForms === 'function') {
			fmsBindAjaxForms(modalDialog);
		}
	}, 60);
}

// هدایت والد به پاپ‌آپ اهدای هدیه با فیلتر پیش‌فرض این هدف (v1.4.2)
function fmsTriggerGiftForGoal(childId, goalId, goalTitle) {
	if (typeof fmsOpenTab === 'function') {
		var walletBtn = document.querySelector("button[onclick*='tab-parent-wallet']");
		if (walletBtn) walletBtn.click();
	}
	setTimeout(function() {
		if (typeof fmsOpenParentGiftModal === 'function') {
			fmsOpenParentGiftModal(childId, goalId, goalTitle);
		} else {
			var giftBtn = document.querySelector('#btn_open_parent_gift');
			if (giftBtn) giftBtn.click();
		}
	}, 200);
}

// حفظ باز بودن همین تب در صورتی که پارامتر active_tab در آدرس صفحه موجود باشد
document.addEventListener("DOMContentLoaded", function() {
	var urlParams = new URLSearchParams(window.location.search);
	var activeTab = urlParams.get('active_tab');
	if (activeTab === 'tab-parent-store' && typeof fmsOpenTab === 'function') {
		var btn = document.querySelector("button[onclick*='tab-parent-store']");
		if (btn) btn.click();
	}
});
</script>