<?php
/**
 * برگه مدیریت اعضای خانواده در پیشخوان وردپرس (v1.3.0)
 * بازآرایی ساختار به باکس تمام‌عرض تعریف/ویرایش در بالا و فهرست اعضا در پایین
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$current_url = admin_url( 'admin.php?page=fms-settings&tab=members' );
$users       = get_users();
$current_uid = get_current_user_id();

// آماده‌سازی آرایه داده‌های اعضا برای انتقال درجا به فرم ویرایش JS
$members_js_data = array();
foreach ( $users as $u ) {
	$u_fam_role = get_user_meta( $u->ID, 'fms_family_role', true );
	$is_admin   = user_can( $u->ID, 'manage_options' );
	if ( $is_admin || $u_fam_role === 'parent' ) {
		$u_fam_role = 'parent';
	} else {
		$u_fam_role = 'child';
	}

	$u_group  = get_user_meta( $u->ID, 'fms_age_group', true );
	$u_avatar = get_user_meta( $u->ID, 'fms_avatar', true );
	if ( empty( $u_group ) ) $u_group = 'kid';
	if ( empty( $u_avatar ) ) $u_avatar = ( $u_fam_role === 'parent' ? '👑' : '🚀' );

	$members_js_data[ $u->ID ] = array(
		'id'           => $u->ID,
		'username'     => $u->user_login,
		'display_name' => $u->display_name,
		'family_role'  => $u_fam_role,
		'age_group'    => $u_group,
		'avatar'       => $u_avatar,
		'is_deletable' => ( $u->ID !== $current_uid && ! $is_admin ),
	);
}
?>

<div class="fms-members-module-wrap" style="direction: rtl;">

	<?php if ( isset( $_GET['member_added'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>عضو جدید با موفقیت ایجاد شد.</p></div>
	<?php elseif ( isset( $_GET['member_updated'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>مشخصات عضو با موفقیت به‌روزرسانی شد.</p></div>
	<?php elseif ( isset( $_GET['member_deleted'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>عضو با موفقیت از سیستم حذف گردید.</p></div>
	<?php elseif ( isset( $_GET['member_error'] ) && $_GET['member_error'] === 'user_exists' ) : ?>
		<div class="notice notice-error is-dismissible"><p>این نام کاربری قبلاً ثبت شده است.</p></div>
	<?php endif; ?>

	<!-- باکس اول: فرم تمام‌عرض تعریف و ویرایش عضو خانواده -->
	<div id="fms-member-form-box" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 22px 24px; margin-bottom: 25px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
		<div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 18px;">
			<h2 id="fms_member_form_title" style="margin: 0; font-size: 16px; color: #0f172a; font-weight: 700;">
				➕ تعریف عضو جدید خانواده
			</h2>
			<button type="button" id="fms_cancel_edit_btn" onclick="fmsResetMemberForm()" class="button" style="display: none; font-size: 12px;">
				✖️ انصراف از ویرایش و فرم جدید
			</button>
		</div>

		<form id="fms-member-main-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fms_save_member">
			<input type="hidden" name="fms_member_action_type" id="fms_action_type" value="create">
			<input type="hidden" name="member_user_id" id="fms_member_user_id" value="0">
			<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
			<?php wp_nonce_field( 'fms_save_member_action', 'fms_member_nonce' ); ?>

			<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; align-items: start;">
				<!-- نام کامل نمایشی -->
				<div>
					<label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155;">نام کامل (نمایشی):</label>
					<input type="text" name="member_display_name" id="fms_display_name" required class="widefat" placeholder="مثلاً: علی رضایی" style="height: 38px; border-radius: 6px;">
				</div>

				<!-- نام کاربری سیستم -->
				<div id="fms_username_field_wrap">
					<label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155;">نام کاربری انگلیسی (ورود):</label>
					<input type="text" name="member_username" id="fms_username" class="widefat" placeholder="ali" style="height: 38px; border-radius: 6px;">
					<small id="fms_username_help" style="color: #64748b; font-size: 11px; display: none;">نام کاربری سیستم پس از ساخت غیرقابل تغییر است.</small>
				</div>

				<!-- نقش در خانواده -->
				<div>
					<label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155;">نقش در خانواده:</label>
					<select name="member_family_role" id="fms_family_role" onchange="fmsToggleAgeGroupVisibility()" class="widefat" style="height: 38px; border-radius: 6px;">
						<option value="child">فرزند</option>
						<option value="parent">والد (مدیر)</option>
					</select>
				</div>

				<!-- رده سنی فرزند -->
				<div id="fms_age_group_wrap">
					<label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155;">رده سنی فرزند:</label>
					<select name="member_age_group" id="fms_age_group" class="widefat" style="height: 38px; border-radius: 6px;">
						<option value="kid">کودک (۷ تا ۱۱ سال)</option>
						<option value="teen">نوجوان (۱۲ تا ۱۷ سال)</option>
					</select>
				</div>
			</div>

			<!-- ردیف رمز عبور و انتخاب تصویر آواتار -->
			<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-top: 16px; padding-top: 16px; border-top: 1px dashed #e2e8f0; align-items: center;">
				<!-- بخش آواتار با پیش‌نمایش ۶۴ در ۶۴ -->
				<div style="display: flex; align-items: center; gap: 14px;">
					<div id="fms_avatar_preview" style="width: 64px; height: 64px; border-radius: 12px; border: 2px solid #cbd5e1; background: #f8fafc; display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
						<span style="font-size: 32px;">🚀</span>
					</div>
					<div>
						<input type="hidden" name="member_avatar" id="fms_member_avatar_input" value="🚀">
						<button type="button" class="button" onclick="fmsOpenMediaUploader('fms_member_avatar_input', 'fms_avatar_preview')" style="font-size: 12px; padding: 4px 10px;">
							📷 تغییر عکس عضو
						</button>
						<small style="color: #64748b; font-size: 11px; display: block; margin-top: 4px;">ابعاد استاندارد ۶۴×۶۴ پیکسل</small>
					</div>
				</div>

				<!-- بخش تغییر کلمه عبور -->
				<div>
					<div id="fms_password_create_wrap">
						<label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155;">کلمه عبور:</label>
						<input type="password" name="member_password" id="fms_password_create" class="widefat" placeholder="رمز ورود عضو..." style="height: 38px; border-radius: 6px;">
					</div>

					<div id="fms_password_update_wrap" style="display: none;">
						<button type="button" class="button" onclick="fmsTogglePasswordInput()" style="font-size: 12px; margin-bottom: 6px;">
							🔑 تغییر رمز عبور
						</button>
						<div id="fms_password_field_sub" style="display: none; margin-top: 6px;">
							<input type="password" name="member_new_pass" id="fms_password_update" class="widefat" placeholder="کلمه عبور جدید را وارد کنید..." style="height: 38px; border-radius: 6px;" autocomplete="new-password">
							<small style="color: #64748b; font-size: 11px;">در صورت خالی گذاشتن، رمز فعلی تغییر نخواهد کرد.</small>
						</div>
					</div>
				</div>
			</div>

			<!-- دکمه‌های عملیاتی فرم -->
			<div style="display: flex; gap: 10px; margin-top: 20px; padding-top: 15px; border-top: 1px solid #f1f5f9; align-items: center;">
				<button type="submit" id="fms_submit_btn" class="button button-primary" style="height: 38px; padding: 0 22px; font-size: 13px; font-weight: 700;">
					ایجاد عضو خانواده
				</button>
				<button type="button" id="fms_form_delete_btn" onclick="fmsSubmitFormDelete()" class="button" style="display: none; height: 38px; color: #dc2626; border-color: #fca5a5; font-size: 12px; font-weight: 600;">
					🗑️ حذف این عضو
				</button>
			</div>
		</form>
	</div>

	<!-- فرم مخفی جهت حذف با متد POST -->
	<form id="fms_delete_standalone_form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: none;">
		<input type="hidden" name="action" value="fms_delete_member">
		<input type="hidden" name="delete_user_id" id="fms_delete_user_id_field" value="0">
		<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
		<?php wp_nonce_field( 'fms_delete_member_action', 'fms_delete_nonce' ); ?>
	</form>

	<!-- باکس دوم: فهرست اعضای تعریف‌شده خانواده -->
	<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 22px 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
		<h2 style="margin: 0 0 16px 0; font-size: 16px; color: #0f172a; font-weight: 700;">
			👥 فهرست اعضای تعریف‌شده خانواده
		</h2>

		<table class="wp-list-table widefat fixed striped" style="border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0;">
			<thead>
				<tr style="background: #f8fafc;">
					<th style="width: 80px; text-align: center;">تصویر</th>
					<th>مشخصات و نام کامل</th>
					<th>نقش و سن</th>
					<th>نام کاربری ورود</th>
					<th style="width: 170px; text-align: center;">عملیات</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $users as $u ) : 
					$m_data = $members_js_data[ $u->ID ];
				?>
					<tr>
						<!-- تصویر بارگذاری‌شده در سایز ۶۴ در ۶۴ -->
						<td style="text-align: center; vertical-align: middle;">
							<div style="width: 64px; height: 64px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; display: inline-flex; align-items: center; justify-content: center; overflow: hidden;">
								<?php if ( false !== strpos( $m_data['avatar'], 'http' ) || false !== strpos( $m_data['avatar'], 'fms_serve_media' ) ) : ?>
									<img src="<?php echo esc_url( $m_data['avatar'] ); ?>" referrerpolicy="no-referrer" alt="avatar" style="width: 64px; height: 64px; object-fit: cover;">
								<?php else : ?>
									<span style="font-size: 32px;"><?php echo esc_html( $m_data['avatar'] ); ?></span>
								<?php endif; ?>
							</div>
						</td>

						<!-- نام کامل -->
						<td style="vertical-align: middle;">
							<strong style="font-size: 14px; color: #0f172a;"><?php echo esc_html( $m_data['display_name'] ); ?></strong>
						</td>

						<!-- تگ اطلاعات والد / فرزند (کودک/نوجوان) -->
						<td style="vertical-align: middle;">
							<span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; color: #ffffff; background: <?php echo $m_data['family_role'] === 'parent' ? '#16a34a' : '#2563eb'; ?>;">
								<?php echo $m_data['family_role'] === 'parent' ? 'والد (مدیر)' : ( $m_data['age_group'] === 'teen' ? 'فرزند (نوجوان)' : 'فرزند (کودک)' ); ?>
							</span>
						</td>

						<!-- نام کاربری سیستم -->
						<td style="vertical-align: middle;">
							<code style="font-size: 12px; padding: 3px 6px; background: #f1f5f9; border-radius: 4px;"><?php echo esc_html( $m_data['username'] ); ?></code>
						</td>

						<!-- دکمه‌های عملیات ویرایش و حذف -->
						<td style="text-align: center; vertical-align: middle;">
							<div style="display: flex; gap: 6px; justify-content: center;">
								<button type="button" class="button button-small" onclick="fmsLoadMemberIntoForm(<?php echo esc_attr( $u->ID ); ?>)" style="font-weight: 600;">
									✏️ ویرایش
								</button>
								<?php if ( $m_data['is_deletable'] ) : ?>
									<button type="button" class="button button-small" onclick="fmsTriggerDeleteUser(<?php echo esc_attr( $u->ID ); ?>)" style="color: #dc2626; border-color: #fca5a5;">
										🗑️ حذف
									</button>
								<?php else : ?>
									<span style="color: #94a3b8; font-size: 11px; align-self: center;">مدیر ارشد</span>
								<?php endif; ?>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

</div><!-- پایان fms-members-module-wrap -->

<script>
var fmsMembersRegistry = <?php echo json_encode( $members_js_data ); ?>;

// انتقال اطلاعات عضو به باکس فرم بالا و اسکرول روان
function fmsLoadMemberIntoForm(userId) {
	var member = fmsMembersRegistry[userId];
	if (!member) return;

	// ۱. تغییر وضعیت فرم به حالت ویرایش
	document.getElementById('fms_member_form_title').innerText = '✏️ ویرایش مشخصات عضو: ' + member.display_name;
	document.getElementById('fms_submit_btn').innerText = 'ذخیره ویرایش عضو';
	document.getElementById('fms_action_type').value = 'update';
	document.getElementById('fms_member_user_id').value = member.id;
	document.getElementById('fms_cancel_edit_btn').style.display = 'inline-block';

	// ۲. پر کردن مقادیر
	document.getElementById('fms_display_name').value = member.display_name;
	document.getElementById('fms_family_role').value = member.family_role;
	document.getElementById('fms_age_group').value = member.age_group;
	fmsToggleAgeGroupVisibility();

	// نام کاربری در حالت ویرایش فقط خواندنی می‌شود
	var usernameInput = document.getElementById('fms_username');
	usernameInput.value = member.username;
	usernameInput.readOnly = true;
	usernameInput.style.backgroundColor = '#f1f5f9';
	document.getElementById('fms_username_help').style.display = 'block';

	// تنظیم آواتار در اینپوت و باکس ۶۴ در ۶۴
	document.getElementById('fms_member_avatar_input').value = member.avatar;
	var prevBox = document.getElementById('fms_avatar_preview');
	if (member.avatar && (member.avatar.indexOf('http') > -1 || member.avatar.indexOf('fms_serve_media') > -1)) {
		prevBox.innerHTML = '<img src="' + member.avatar + '" referrerpolicy="no-referrer" style="width:64px; height:64px; object-fit:cover;">';
	} else {
		prevBox.innerHTML = '<span style="font-size:32px;">' + (member.avatar || '🚀') + '</span>';
	}

	// تعویض فیلد پسورد به دکمه تغییر اختیاری رمز
	document.getElementById('fms_password_create_wrap').style.display = 'none';
	document.getElementById('fms_password_create').required = false;
	document.getElementById('fms_password_update_wrap').style.display = 'block';
	document.getElementById('fms_password_field_sub').style.display = 'none';
	document.getElementById('fms_password_update').value = '';

	// کلید حذف در فرم بالا فقط برای اعضای مجاز فعال می‌شود
	var deleteBtn = document.getElementById('fms_form_delete_btn');
	if (member.is_deletable) {
		deleteBtn.style.display = 'inline-block';
	} else {
		deleteBtn.style.display = 'none';
	}

	// ۳. حرکت و اسکرول نرم به ابتدای باکس فرم
	var targetBox = document.getElementById('fms-member-form-box');
	if (targetBox) {
		targetBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}
}

// بازنشانی فرم به حالت پیش‌فرض تعریف عضو جدید
function fmsResetMemberForm() {
	document.getElementById('fms-member-main-form').reset();
	document.getElementById('fms_member_form_title').innerText = '➕ تعریف عضو جدید خانواده';
	document.getElementById('fms_submit_btn').innerText = 'ایجاد عضو خانواده';
	document.getElementById('fms_action_type').value = 'create';
	document.getElementById('fms_member_user_id').value = '0';
	document.getElementById('fms_cancel_edit_btn').style.display = 'none';
	document.getElementById('fms_form_delete_btn').style.display = 'none';

	var usernameInput = document.getElementById('fms_username');
	usernameInput.readOnly = false;
	usernameInput.style.backgroundColor = '#ffffff';
	usernameInput.required = true;
	document.getElementById('fms_username_help').style.display = 'none';

	document.getElementById('fms_password_create_wrap').style.display = 'block';
	document.getElementById('fms_password_create').required = true;
	document.getElementById('fms_password_update_wrap').style.display = 'none';
	document.getElementById('fms_password_field_sub').style.display = 'none';

	document.getElementById('fms_member_avatar_input').value = '🚀';
	document.getElementById('fms_avatar_preview').innerHTML = '<span style="font-size:32px;">🚀</span>';

	fmsToggleAgeGroupVisibility();
}

// باز و بسته کردن فیلد رمز عبور جدید در حالت ویرایش
function fmsTogglePasswordInput() {
	var subBox = document.getElementById('fms_password_field_sub');
	if (subBox.style.display === 'none') {
		subBox.style.display = 'block';
		document.getElementById('fms_password_update').focus();
	} else {
		subBox.style.display = 'none';
		document.getElementById('fms_password_update').value = '';
	}
}

// مخفی‌سازی رده سنی در صورتی که نقش کاربر «والد» انتخاب شود
function fmsToggleAgeGroupVisibility() {
	var roleSelect = document.getElementById('fms_family_role');
	var ageWrap    = document.getElementById('fms_age_group_wrap');
	if (roleSelect && ageWrap) {
		if (roleSelect.value === 'parent') {
			ageWrap.style.opacity = '0.5';
			ageWrap.style.pointerEvents = 'none';
		} else {
			ageWrap.style.opacity = '1';
			ageWrap.style.pointerEvents = 'auto';
		}
	}
}

// تحریک حذف عضو از فرم مستقل با تایید کاربر
function fmsTriggerDeleteUser(userId) {
	if (confirm('آیا از حذف این عضو و پاک‌سازی کامل کیف پول و سوابق او مطمئن هستید؟ این عملیات غیرقابل بازگشت است.')) {
		document.getElementById('fms_delete_user_id_field').value = userId;
		document.getElementById('fms_delete_standalone_form').submit();
	}
}

// تحریک حذف از درون دکمه داخل فرم ویرایش بالا
function fmsSubmitFormDelete() {
	var userId = document.getElementById('fms_member_user_id').value;
	if (userId && userId !== '0') {
		fmsTriggerDeleteUser(userId);
	}
}
</script>