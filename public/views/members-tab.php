<?php
/**
 * محتوای سربرگ مدیریت اعضای خانواده در کادر فرانت‌اند
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div style="background: #ffffff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
	<h3 style="margin-top:0; color:#1e293b; font-size:16px;">مدیریت کامل اعضای خانواده (والدین و فرزندان) 👨‍👩‍👧‍👦</h3>

	<?php if ( isset( $_GET['member_added'] ) ) : ?>
		<div style="background:#ecfdf5; color:#065f46; padding:10px; border-radius:8px; font-size:13px; margin-bottom:15px; font-weight:bold;">
			✅ عضو جدید با موفقیت ایجاد شد!
		</div>
	<?php elseif ( isset( $_GET['member_updated'] ) ) : ?>
		<div style="background:#ecfdf5; color:#065f46; padding:10px; border-radius:8px; font-size:13px; margin-bottom:15px; font-weight:bold;">
			✅ اطلاعات با موفقیت به‌روزرسانی شد.
		</div>
	<?php elseif ( isset( $_GET['member_deleted'] ) ) : ?>
		<div style="background:#fef2f2; color:#b91c1c; padding:10px; border-radius:8px; font-size:13px; margin-bottom:15px; font-weight:bold;">
			🗑️ عضو مورد نظر با موفقیت از سیستم حذف شد.
		</div>
	<?php endif; ?>

	<!-- فرم ایجاد عضو جدید -->
	<div style="background: #f1f5f9; border-radius: 10px; padding: 15px; margin-bottom: 25px; border: 1px dashed #cbd5e1;">
		<h4 style="margin: 0 0 10px 0; color: #1e293b; font-size: 14px;">➕ تعریف عضو جدید در خانواده</h4>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:10px; align-items:flex-end;">
			<input type="hidden" name="action" value="fms_save_member">
			<input type="hidden" name="fms_member_action_type" value="create">
			<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
			<?php wp_nonce_field( 'fms_save_member_action', 'fms_member_nonce' ); ?>

			<div>
				<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">نام کاربری (انگلیسی):</label>
				<input type="text" name="member_username" required class="fms-input" placeholder="ali" style="padding:6px;">
			</div>
			<div>
				<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">نام نمایشی (فارسی):</label>
				<input type="text" name="member_display_name" required class="fms-input" placeholder="علی" style="padding:6px;">
			</div>
			<div>
				<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">رمز ورود:</label>
				<input type="password" name="member_password" required class="fms-input" placeholder="رمز..." style="padding:6px;">
			</div>
			<div>
				<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">نقش در خانواده:</label>
				<select name="member_family_role" class="fms-input" style="padding:6px;">
					<option value="child">فرزند</option>
					<option value="parent">والد (مدیر)</option>
				</select>
			</div>
			<div>
				<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">رده سنی فرزند:</label>
				<select name="member_age_group" class="fms-input" style="padding:6px;">
					<option value="kid">کودک (۷-۱۱ سال)</option>
					<option value="teen">نوجوان (۱۲-۱۷ سال)</option>
				</select>
			</div>
			<div>
				<label style="font-size:11px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">آواتار:</label>
				<select name="member_avatar" class="fms-input" style="padding:6px;">
					<option value="🚀">🚀 فضاپیما</option>
					<option value="👑">👑 تاج (والد)</option>
					<option value="⭐">⭐ ستاره</option>
					<option value="🦁">🦁 شیر</option>
					<option value="🎮">🎮 گیمر</option>
				</select>
			</div>
			<div>
				<button type="submit" class="fms-btn-submit" style="padding:8px 12px; font-size:12px;">ایجاد عضو</button>
			</div>
		</form>
	</div>

	<!-- لیست اعضا با امکان ویرایش و حذف -->
	<?php $all_members = get_users(); ?>
	<h4 style="margin: 0 0 10px 0; color: #1e293b; font-size: 14px;">📋 اعضای خانواده</h4>
	<div style="display:flex; flex-direction:column; gap:12px;">
		<?php foreach ( $all_members as $m_user ) : 
			$u_fam_role = get_user_meta( $m_user->ID, 'fms_family_role', true );
			$is_u_admin = user_can( $m_user->ID, 'manage_options' );
			if ( $is_u_admin || $u_fam_role === 'parent' ) {
				$u_fam_role = 'parent';
			} else {
				$u_fam_role = 'child';
			}

			$u_group  = get_user_meta( $m_user->ID, 'fms_age_group', true );
			$u_avatar = get_user_meta( $m_user->ID, 'fms_avatar', true );
			if ( empty( $u_group ) ) $u_group = 'kid';
			if ( empty( $u_avatar ) ) $u_avatar = ( $u_fam_role === 'parent' ? '👑' : '🚀' );
		?>
			<div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:12px;">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex; flex-direction:column; gap:8px;">
					<input type="hidden" name="action" value="fms_save_member">
					<input type="hidden" name="fms_member_action_type" value="update">
					<input type="hidden" name="member_user_id" value="<?php echo esc_attr( $m_user->ID ); ?>">
					<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
					<?php wp_nonce_field( 'fms_save_member_action', 'fms_member_nonce' ); ?>

					<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:6px;">
						<div>
							<span style="font-size:20px; margin-left:6px;"><?php echo esc_html( $u_avatar ); ?></span>
							<strong><?php echo esc_html( $m_user->display_name ); ?></strong>
							<span style="font-size:12px; color:#64748b;">(<code><?php echo esc_html( $m_user->user_login ); ?></code>)</span>
						</div>
						<span style="background:<?php echo $u_fam_role === 'parent' ? '#16a34a' : ( $u_group === 'teen' ? '#1e293b' : '#3b82f6' ); ?>; color:#fff; font-size:11px; padding:3px 8px; border-radius:12px;">
							<?php echo $u_fam_role === 'parent' ? 'والد' : ( $u_group === 'teen' ? 'فرزند (نوجوان)' : 'فرزند (کودک)' ); ?>
						</span>
					</div>

					<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:8px; font-size:12px;">
						<div>
							<label style="display:block; margin-bottom:3px; font-weight:bold; color:#475569;">نام نمایشی:</label>
							<input type="text" name="member_display_name" value="<?php echo esc_attr( $m_user->display_name ); ?>" class="fms-input" style="padding:6px; font-size:12px;">
						</div>
						<div>
							<label style="display:block; margin-bottom:3px; font-weight:bold; color:#475569;">نقش خانوادگی:</label>
							<select name="member_family_role" class="fms-input" style="padding:6px; font-size:12px;">
								<option value="child" <?php selected( $u_fam_role, 'child' ); ?>>فرزند</option>
								<option value="parent" <?php selected( $u_fam_role, 'parent' ); ?>>والد</option>
							</select>
						</div>
						<div>
							<label style="display:block; margin-bottom:3px; font-weight:bold; color:#475569;">رده سنی فرزند:</label>
							<select name="member_age_group" class="fms-input" style="padding:6px; font-size:12px;">
								<option value="kid" <?php selected( $u_group, 'kid' ); ?>>کودک (۷-۱۱)</option>
								<option value="teen" <?php selected( $u_group, 'teen' ); ?>>نوجوان (۱۲-۱۷)</option>
							</select>
						</div>
						<div>
							<label style="display:block; margin-bottom:3px; font-weight:bold; color:#475569;">آواتار:</label>
							<select name="member_avatar" class="fms-input" style="padding:6px; font-size:12px;">
								<option value="🚀" <?php selected( $u_avatar, '🚀' ); ?>>🚀 فضاپیما</option>
								<option value="👑" <?php selected( $u_avatar, '👑' ); ?>>👑 تاج</option>
								<option value="⭐" <?php selected( $u_avatar, '⭐' ); ?>>⭐ ستاره</option>
								<option value="🦁" <?php selected( $u_avatar, '🦁' ); ?>>🦁 شیر</option>
								<option value="🎮" <?php selected( $u_avatar, '🎮' ); ?>>🎮 گیمر</option>
							</select>
						</div>
						<div>
							<label style="display:block; margin-bottom:3px; font-weight:bold; color:#475569;">رمز جدید (اختیاری):</label>
							<input type="password" name="member_new_pass" placeholder="رمز جدید..." class="fms-input" style="padding:6px; font-size:12px;" autocomplete="new-password">
						</div>
					</div>

					<div style="display:flex; justify-content:flex-end; margin-top:6px;">
						<button type="submit" class="fms-btn-submit" style="width:auto; padding:5px 14px; font-size:12px;">ذخیره ویرایش</button>
					</div>
				</form>

				<!-- فرم مستقل حذف عضو (بدون تداخل با فرم قبلی) -->
				<?php if ( $m_user->ID !== $current_user->ID && ! $is_u_admin ) : ?>
					<div style="display:flex; justify-content:flex-start; margin-top:-32px;">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('آیا از حذف این عضو و کیف پول او مطمئن هستید؟ این عملیات غیرقابل بازگشت است.');">
							<input type="hidden" name="action" value="fms_delete_member">
							<input type="hidden" name="delete_user_id" value="<?php echo esc_attr( $m_user->ID ); ?>">
							<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
							<?php wp_nonce_field( 'fms_delete_member_action', 'fms_delete_nonce' ); ?>
							<button type="submit" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:5px 12px; border-radius:6px; font-size:11px; cursor:pointer; font-weight:bold;">🗑️ حذف عضو</button>
						</form>
					</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</div>
