<?php
/**
 * سربرگ اختصاصی انتقال امتیاز (P2P) بین فرزندان
 * اصلاح ۲۴ نسخه ۱.۲: کارت‌های هدیه عاطفی ۵ گانه و نمایش کارت‌پستال
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$current_uid = get_current_user_id();
$current_url = esc_url( remove_query_arg( array( 'message', 'paged_transfer' ) ) );

if ( class_exists( 'FMS_DB_Installer' ) && method_exists( 'FMS_DB_Installer', 'maybe_update_schema' ) ) {
	FMS_DB_Installer::maybe_update_schema();
}

$wallets_table   = $wpdb->prefix . 'fms_wallets';
$transfers_table = $wpdb->prefix . 'fms_p2p_transfers';

$wallet  = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $current_uid ) );
$balance = $wallet ? floatval( $wallet->balance ) : 0;

// محاسبه شاخص‌های نوار آماری
$gifts_received = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(amount) FROM {$transfers_table} WHERE receiver_id = %d AND transfer_type = 'gift'",
	$current_uid
) ) );

$gifts_sent = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(amount) FROM {$transfers_table} WHERE sender_id = %d AND transfer_type = 'gift'",
	$current_uid
) ) );

$loans_received = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(amount) FROM {$transfers_table} WHERE receiver_id = %d AND transfer_type = 'loan'",
	$current_uid
) ) );

$loans_sent = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(amount) FROM {$transfers_table} WHERE sender_id = %d AND transfer_type = 'loan'",
	$current_uid
) ) );

$my_debt_balance = floatval( $wpdb->get_var( $wpdb->prepare(
	"SELECT SUM(amount) FROM {$transfers_table} WHERE receiver_id = %d AND transfer_type = 'loan' AND status = 'pending'",
	$current_uid
) ) );

// دریافت لیست خواهران و برادران
$all_candidates = get_users( array(
	'exclude'      => array( $current_uid ),
	'role__not_in' => array( 'administrator' ),
) );

$siblings = array();
foreach ( $all_candidates as $candidate ) {
	$cand_role = get_user_meta( $candidate->ID, 'fms_family_role', true );
	if ( $cand_role !== 'parent' && ! user_can( $candidate->ID, 'manage_options' ) ) {
		$siblings[] = $candidate;
	}
}
?>

<div class="fms-child-transfer-wrap" style="width: 100%; box-sizing: border-box; font-family: inherit;">

	<!-- پیام‌های عملیات -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( $_GET['message'] === 'transferred' ) : ?>
			<div style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				✅ انتقال امتیاز همراه با کارت هدیه با موفقیت ارسال شد.
			</div>
		<?php elseif ( $_GET['message'] === 'p2p_loan_repaid' ) : ?>
			<div style="background: #ecfdf5; color: #065f46; border-right: 4px solid #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				🎉 قرض با موفقیت پس داده شد و حساب شما تسویه گردید.
			</div>
		<?php elseif ( $_GET['message'] === 'insufficient_funds' ) : ?>
			<div style="background: #fef2f2; color: #991b1b; border-right: 4px solid #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				❌ موجودی امتیاز شما برای این انتقال کافی نیست!
			</div>
		<?php elseif ( $_GET['message'] === 'transfer_failed' ) : ?>
			<div style="background: #fef2f2; color: #991b1b; border-right: 4px solid #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; font-size: 13px;">
				❌ خطا در انتقال؛ لطفاً گیرنده و مبلغ را به درستی مشخص کنید.
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- نوار اطلاع‌رسانی آماری در بالا -->
	<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 25px;">
		<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
			<div style="font-size: 11px; color: #64748b; margin-bottom: 4px;">🎁 هدیه‌های دریافتی / ارسالی</div>
			<div style="font-size: 15px; font-weight: bold; color: #0f172a;">
				<span style="color: #10b981;">+<?php echo number_format( $gifts_received ); ?></span>
				<span style="color: #cbd5e1; margin: 0 4px;">/</span>
				<span style="color: #64748b;">-<?php echo number_format( $gifts_sent ); ?></span>
			</div>
		</div>

		<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
			<div style="font-size: 11px; color: #64748b; margin-bottom: 4px;">🤝 قرض‌های دریافتی / داده‌شده</div>
			<div style="font-size: 15px; font-weight: bold; color: #0f172a;">
				<span style="color: #3b82f6;">+<?php echo number_format( $loans_received ); ?></span>
				<span style="color: #cbd5e1; margin: 0 4px;">/</span>
				<span style="color: #64748b;">-<?php echo number_format( $loans_sent ); ?></span>
			</div>
		</div>

		<div style="background: <?php echo $my_debt_balance > 0 ? '#fef2f2' : '#f8fafc'; ?>; border: 1px solid <?php echo $my_debt_balance > 0 ? '#fca5a5' : '#e2e8f0'; ?>; border-radius: 12px; padding: 14px; text-align: center;">
			<div style="font-size: 11px; color: <?php echo $my_debt_balance > 0 ? '#991b1b' : '#64748b'; ?>; margin-bottom: 4px;">⚠️ مانده بدهی قرض‌های من</div>
			<div style="font-size: 16px; font-weight: bold; color: <?php echo $my_debt_balance > 0 ? '#dc2626' : '#10b981'; ?>;">
				<?php echo number_format( $my_debt_balance ); ?> <span style="font-size: 11px;">امتیاز</span>
			</div>
		</div>
	</div>

	<!-- باکس فرم انتقال امتیاز -->
	<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin-bottom: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
		<h3 style="margin: 0 0 15px 0; font-size: 15px; font-weight: bold; color: #1e293b; display: flex; align-items: center; gap: 8px;">
			<span>🚀 انتقال امتیاز به خواهر یا برادر</span>
			<span style="font-size: 12px; font-weight: normal; color: #64748b; margin-right: auto;">موجودی شما: <strong><?php echo number_format( $balance ); ?></strong> امتیاز</span>
		</h3>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fms_transfer_points">
			<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
			<?php wp_nonce_field( 'fms_transfer_action', 'fms_transfer_nonce' ); ?>

			<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 15px;">
				<div>
					<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">انتخاب گیرنده:</label>
					<select name="receiver_id" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px;">
						<option value="">-- انتخاب کنید --</option>
						<?php foreach ( $siblings as $s ) : ?>
							<option value="<?php echo esc_attr( $s->ID ); ?>"><?php echo esc_html( $s->display_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div>
					<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">نوع انتقال:</label>
					<select name="transfer_type" id="fms_transfer_type_select" onchange="fmsToggleGiftSection(this.value)" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px;">
						<option value="gift" selected>🎁 هدیه (همراه با کارت تبریک)</option>
						<option value="loan">🤝 قرض دادن (قرض‌الحسنه)</option>
					</select>
				</div>

				<div>
					<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">مقدار امتیاز:</label>
					<input type="number" name="transfer_amount" min="1" max="<?php echo esc_attr( floor( $balance ) ); ?>" step="1" placeholder="مثلاً: ۵۰" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px; box-sizing: border-box;">
				</div>
			</div>

			<!-- کادر انتخاب طرح کارت هدیه عاطفی (فقط در حالت هدیه فعال و نمایان است) -->
			<div id="fms_gift_card_section" style="margin-bottom: 18px; border-top: 1px dashed #cbd5e1; padding-top: 15px; display: block;">
				<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 8px;">💌 انتخاب طرح کارت هدیه:</label>
				
				<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 8px; margin-bottom: 14px;">
					
					<label class="fms-theme-box selected" onclick="fmsSelectTheme(this)" style="border: 2px solid #3b82f6; background: #eff6ff; border-radius: 10px; padding: 10px 6px; text-align: center; cursor: pointer; display: block;">
						<input type="radio" name="card_theme" value="thanks" checked style="display: none;">
						<div style="font-size: 24px;">🤝</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b; margin-top: 4px;">قدردانی و تشکر</div>
					</label>

					<label class="fms-theme-box" onclick="fmsSelectTheme(this)" style="border: 2px solid #cbd5e1; background: #ffffff; border-radius: 10px; padding: 10px 6px; text-align: center; cursor: pointer; display: block;">
						<input type="radio" name="card_theme" value="birthday" style="display: none;">
						<div style="font-size: 24px;">🎂</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b; margin-top: 4px;">تولدت مبارک</div>
					</label>

					<label class="fms-theme-box" onclick="fmsSelectTheme(this)" style="border: 2px solid #cbd5e1; background: #ffffff; border-radius: 10px; padding: 10px 6px; text-align: center; cursor: pointer; display: block;">
						<input type="radio" name="card_theme" value="eid" style="display: none;">
						<div style="font-size: 24px;">🌸</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b; margin-top: 4px;">عیدی و شادباش</div>
					</label>

					<label class="fms-theme-box" onclick="fmsSelectTheme(this)" style="border: 2px solid #cbd5e1; background: #ffffff; border-radius: 10px; padding: 10px 6px; text-align: center; cursor: pointer; display: block;">
						<input type="radio" name="card_theme" value="achievement" style="display: none;">
						<div style="font-size: 24px;">🏆</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b; margin-top: 4px;">موفقیت درسی</div>
					</label>

					<label class="fms-theme-box" onclick="fmsSelectTheme(this)" style="border: 2px solid #cbd5e1; background: #ffffff; border-radius: 10px; padding: 10px 6px; text-align: center; cursor: pointer; display: block;">
						<input type="radio" name="card_theme" value="cheer" style="display: none;">
						<div style="font-size: 24px;">💖</div>
						<div style="font-size: 11px; font-weight: bold; color: #1e293b; margin-top: 4px;">دلگرمی و محبت</div>
					</label>

				</div>

				<label style="display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px;">✍️ یادداشت محبت‌آمیز شما:</label>
				<textarea name="gift_note" rows="2" placeholder="یک پیام پرمهر و انرژی‌بخش برای خواهر یا برادرت بنویس..." style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 12px; box-sizing: border-box;"></textarea>
			</div>

			<button type="submit" <?php echo $balance < 1 ? 'disabled' : ''; ?> style="background: #2563eb; color: #ffffff; border: none; padding: 11px 24px; border-radius: 8px; font-size: 13px; font-weight: bold; cursor: <?php echo $balance < 1 ? 'not-allowed' : 'pointer'; ?>; opacity: <?php echo $balance < 1 ? '0.6' : '1'; ?>;">
				ارسال امتیاز 🚀
			</button>
		</form>
	</div>

	<!-- باکس گزارش انتقال‌ها (کاملاً تراز شده و بدون تودرتویی) -->
	<?php
	$per_page     = 20;
	$current_page = isset( $_GET['paged_transfer'] ) ? max( 1, intval( $_GET['paged_transfer'] ) ) : 1;
	$offset       = ( $current_page - 1 ) * $per_page;

	$total_transfers = intval( $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(id) FROM {$transfers_table} WHERE sender_id = %d OR receiver_id = %d",
		$current_uid, $current_uid
	) ) );
	$total_pages = ceil( $total_transfers / $per_page );

	$transfers = $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM {$transfers_table} 
		WHERE sender_id = %d OR receiver_id = %d 
		ORDER BY 
			CASE WHEN receiver_id = %d AND transfer_type = 'loan' AND status = 'pending' THEN 0 ELSE 1 END ASC,
			id DESC 
		LIMIT %d OFFSET %d",
		$current_uid, $current_uid, $current_uid, $per_page, $offset
	) );
	?>

	<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
		<h3 style="margin: 0 0 15px 0; font-size: 15px; font-weight: bold; color: #1e293b;">📋 تاریخچه و وضعیت انتقال‌ها</h3>

		<?php if ( empty( $transfers ) ) : ?>
			<p style="text-align: center; color: #94a3b8; font-size: 13px; margin: 30px 0;">تاکنون هیچ انتقال یا قرضی ثبت نشده است.</p>
		<?php else : ?>
			<div style="display: flex; flex-direction: column; gap: 12px;">
				<?php foreach ( $transfers as $t ) : 
					$is_sender  = ( intval( $t->sender_id ) === $current_uid );
					$is_debt_me = ( ! $is_sender && $t->transfer_type === 'loan' && $t->status === 'pending' );
					$other_uid  = $is_sender ? $t->receiver_id : $t->sender_id;
					$other_user = get_userdata( $other_uid );
					$other_name = $other_user ? $other_user->display_name : 'شناسه ' . $other_uid;

					$theme_meta = array(
						'birthday'    => array( 'icon' => '🎂', 'title' => 'کارت تبریک تولد', 'bg' => '#fdf2f8', 'border' => '#fbcfe8' ),
						'eid'         => array( 'icon' => '🌸', 'title' => 'عیدی و شادباش', 'bg' => '#f0fdf4', 'border' => '#bbf7d0' ),
						'achievement' => array( 'icon' => '🏆', 'title' => 'موفقیت درسی و قهرمانی', 'bg' => '#fefce8', 'border' => '#fef08a' ),
						'thanks'      => array( 'icon' => '🤝', 'title' => 'کارت سپاس و قدردانی', 'bg' => '#eff6ff', 'border' => '#bfdbfe' ),
						'cheer'       => array( 'icon' => '💖', 'title' => 'کارت دلگرمی و انرژی', 'bg' => '#fff1f2', 'border' => '#fecdd3' ),
					);

					$card_info = ( isset( $t->card_theme, $theme_meta[ $t->card_theme ] ) ) 
						? $theme_meta[ $t->card_theme ] 
						: ( $t->transfer_type === 'loan' ? array( 'icon' => '🤝', 'title' => 'قرض‌الحسنه', 'bg' => '#f8fafc', 'border' => '#e2e8f0' ) : array( 'icon' => '🎁', 'title' => 'هدیه خانوادگی', 'bg' => '#f8fafc', 'border' => '#e2e8f0' ) );
				?>
					<!-- کارت مستقل ردیف تراکنش (بدون تودرتویی) -->
					<div style="background: <?php echo $is_debt_me ? '#fff1f2' : $card_info['bg']; ?>; border: 1px solid <?php echo $is_debt_me ? '#fda4af' : $card_info['border']; ?>; padding: 14px 16px; border-radius: 12px; display: flex; flex-direction: column; gap: 8px;">
						
						<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;">
							<div style="display: flex; align-items: center; gap: 12px;">
								<span style="font-size: 26px;"><?php echo esc_html( $card_info['icon'] ); ?></span>
								<div>
									<div style="font-size: 13px; font-weight: bold; color: #1e293b;">
										<?php if ( $is_sender ) : ?>
											<span>ارسال <?php echo $t->transfer_type === 'loan' ? 'قرض' : 'هدیه'; ?> به <strong><?php echo esc_html( $other_name ); ?></strong></span>
										<?php else : ?>
											<span>دریافت <?php echo $t->transfer_type === 'loan' ? 'قرض' : 'هدیه'; ?> از <strong><?php echo esc_html( $other_name ); ?></strong></span>
										<?php endif; ?>
										
										<?php if ( $t->transfer_type === 'gift' ) : ?>
											<span style="font-size: 11px; background: rgba(0,0,0,0.05); padding: 2px 6px; border-radius: 4px; margin-right: 6px; font-weight: normal;">
												<?php echo esc_html( $card_info['title'] ); ?>
											</span>
										<?php endif; ?>
									</div>
									
									<div style="font-size: 11px; color: #64748b; margin-top: 3px;">
										تاریخ: <?php echo esc_html( wp_date( 'Y-m-d H:i', strtotime( $t->created_at ) ) ); ?>
										<?php if ( $t->transfer_type === 'loan' ) : ?>
											| وضعیت: 
											<?php if ( $t->status === 'pending' ) : ?>
												<span style="color: #e11d48; font-weight: bold;">تسویه نشده (بدهی جاری)</span>
											<?php else : ?>
												<span style="color: #10b981; font-weight: bold;">تسویه شده</span>
											<?php endif; ?>
										<?php endif; ?>
									</div>
								</div>
							</div>

							<div style="display: flex; align-items: center; gap: 14px; margin-right: auto;">
								<div style="font-size: 15px; font-weight: bold; color: <?php echo $is_sender ? '#e11d48' : '#10b981'; ?>;">
									<?php echo ( $is_sender ? '-' : '+' ) . number_format( $t->amount ); ?> امتیاز
								</div>

								<?php if ( $is_debt_me ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 0;">
										<input type="hidden" name="action" value="fms_repay_p2p_loan">
										<input type="hidden" name="transfer_id" value="<?php echo esc_attr( $t->id ); ?>">
										<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
										<?php wp_nonce_field( 'fms_repay_p2p_action', 'fms_repay_p2p_nonce' ); ?>
										<button type="submit" <?php echo $balance < floatval( $t->amount ) ? 'disabled' : ''; ?> style="background: #dc2626; color: #ffffff; border: none; padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: <?php echo $balance < floatval( $t->amount ) ? 'not-allowed' : 'pointer'; ?>; opacity: <?php echo $balance < floatval( $t->amount ) ? '0.5' : '1'; ?>;">
											↩️ تسویه بدهی قرض
										</button>
									</form>
								<?php endif; ?>
							</div>
						</div>

						<!-- نمایش کارت‌پستال و متن دست‌نویس در صورت وجود -->
						<?php if ( ! empty( $t->gift_note ) ) : ?>
							<div style="background: rgba(255,255,255,0.85); border: 1px dashed rgba(0,0,0,0.15); border-radius: 8px; padding: 8px 12px; font-size: 12px; color: #334155; margin-top: 4px; line-height: 1.6;">
								💌 <strong>پیام همراه هدیه:</strong> «<?php echo esc_html( $t->gift_note ); ?>»
							</div>
						<?php endif; ?>

					</div>
				<?php endforeach; ?>
			</div>

			<!-- ناوبری صفحه‌بندی -->
			<?php if ( $total_pages > 1 ) : ?>
				<div style="display: flex; justify-content: center; gap: 6px; margin-top: 20px;">
					<?php for ( $i = 1; $i <= $total_pages; $i++ ) : 
						$page_link = add_query_arg( array( 'paged_transfer' => $i, 'active_tab' => 'tab-child-transfer' ), $current_url );
					?>
						<a href="<?php echo esc_url( $page_link ); ?>" style="padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; <?php echo ( $i === $current_page ) ? 'background: #2563eb; color: #fff;' : 'background: #f1f5f9; color: #475569;'; ?>">
							<?php echo $i; ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

<script>
function fmsToggleGiftSection(transferType) {
	var giftSection = document.getElementById('fms_gift_card_section');
	if (giftSection) {
		giftSection.style.display = (transferType === 'gift') ? 'block' : 'none';
	}
}

function fmsSelectTheme(labelEl) {
	var container = document.getElementById('fms_gift_card_section');
	if (!container) return;

	var allBoxes = container.querySelectorAll('.fms-theme-box');
	allBoxes.forEach(function(b) {
		b.style.borderColor = '#cbd5e1';
		b.style.background = '#ffffff';
	});

	var radioInput = labelEl.querySelector('input[type="radio"]');
	if (radioInput) {
		radioInput.checked = true;
	}

	labelEl.style.borderColor = '#3b82f6';
	labelEl.style.background = '#eff6ff';
}
</script>