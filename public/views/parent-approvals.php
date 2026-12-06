<?php
/**
 * سربرگ اختصاصی تایید کارهای فرزندان در کادر اپلیکیشن
 * نسخه ۱.۲.۰ - اصلاحات ۱۳ و ۱۵ چک‌لیست
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$logs_table  = $wpdb->prefix . 'fms_task_logs';
$tasks_table = $wpdb->prefix . 'fms_tasks';
$current_url = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" ) . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

// دریافت لیست کارهای در انتظار تایید و نیازمند بازبینی همراه با شاخص‌های نسخه ۱.۳
$pending_logs = $wpdb->get_results( "
	SELECT l.*, 
	       COALESCE(t.title, '🦸‍♂️ کار داوطلبانه و خودجوش فرزند') AS task_title, 
	       COALESCE(t.difficulty_multiplier, 1.0) AS difficulty_multiplier, 
	       COALESCE(t.max_time_allowed, 0) AS max_time_allowed,
	       COALESCE(t.estimated_time, t.max_time_allowed, 0) AS estimated_time,
	       t.expectations,
	       t.is_shared,
	       t.scheduled_slot AS task_slot
	FROM {$logs_table} l 
	LEFT JOIN {$tasks_table} t ON l.task_id = t.id 
	WHERE l.status IN ('pending', 'needs_revision')
	ORDER BY 
		CASE WHEN l.status = 'needs_revision' THEN 1 ELSE 0 END ASC,
		l.id ASC
" );

$current_hour = intval( current_time( 'H' ) );
$show_nightly_talk_banner = ( $current_hour >= 20 || $current_hour < 5 );
?>

<div style="background: #ffffff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 20px; font-family: inherit;">
	
	<!-- پیام‌های بازخورد سیستم -->
	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( 'approved' === $_GET['message'] ) : ?>
			<div style="background: #dcfce7; color: #15803d; border-right: 4px solid #10b981; padding: 12px; border-radius: 8px; font-size: 13px; font-weight: bold; margin-bottom: 15px;">
				✅ کار با موفقیت ارزیابی شد و امتیاز منظور گردید.
			</div>
		<?php elseif ( 'needs_revision' === $_GET['message'] ) : ?>
			<div style="background: #fffbeb; color: #b45309; border-right: 4px solid #f59e0b; padding: 12px; border-radius: 8px; font-size: 13px; font-weight: bold; margin-bottom: 15px;">
				🔁 کار با ثبت یادداشت ارشادی والد، جهت بازبینی به فرزند بازگردانده شد.
			</div>
		<?php elseif ( 'lets_talk_scheduled' === $_GET['message'] ) : ?>
			<div style="background: #eff6ff; color: #1e40af; border-right: 4px solid #3b82f6; padding: 12px; border-radius: 8px; font-size: 13px; font-weight: bold; margin-bottom: 15px;">
				🗣️ کار برای دورهمی و گفت‌وگوی صمیمانه والد و فرزند تعلیق شد.
			</div>
		<?php elseif ( 'rejected' === $_GET['message'] ) : ?>
			<div style="background: #fef2f2; color: #b91c1c; border-right: 4px solid #ef4444; padding: 12px; border-radius: 8px; font-size: 13px; font-weight: bold; margin-bottom: 15px;">
				❌ کار رد شد و امتیازی تعلق نگرفت.
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- بنر آیین دورهمی و گپ شبانه پس از ساعت ۲۰:۰۰ (اصلاح ۱۵) -->
	<?php if ( $show_nightly_talk_banner ) : ?>
		<div style="background: linear-gradient(135deg, #1e1b4b, #312e81); color: #ffffff; border-radius: 12px; padding: 16px 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
			<div style="display: flex; align-items: center; gap: 12px;">
				<span style="font-size: 28px;">🌙</span>
				<div>
					<h4 style="margin: 0 0 4px 0; font-size: 14px; color: #facc15;">وقت دورهمی و گپ شبانه ۵ دقیقه‌ای است!</h4>
					<p style="margin: 0; font-size: 12px; color: #cbd5e1; line-height: 1.5;">
						شب‌ها فرصت ارزشمندی برای مرور مهربانانه دستاوردهای روز فرزند و گفت‌وگوی همدلانه به جای داوری یک‌طرفه است.
					</p>
				</div>
			</div>
			<div style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); padding: 5px 12px; border-radius: 20px; font-size: 11px; color: #e2e8f0;">
				ساعت پیوند و گفت‌وگوی خانواده ❤️
			</div>
		</div>
	<?php endif; ?>

	<h3 style="margin-top:0; color:#0f172a; font-size:16px; border-bottom:2px solid #f1f5f9; padding-bottom:12px; display: flex; justify-content: space-between; align-items: center;">
		<span>✅ کارتابل بررسی و ارزشیابی توصیفی کارها</span>
		<span style="font-size: 12px; font-weight: normal; color: #64748b;"><?php echo count( $pending_logs ); ?> مورد در صف</span>
	</h3>

	<?php if ( empty( $pending_logs ) ) : ?>
		<div style="text-align:center; padding:35px; background:#f8fafc; border-radius:12px; color:#64748b; font-size:14px;">
			🎉 هیچ کاری در انتظار تایید نیست. خسته نباشید!
		</div>
	<?php else : ?>
		<div style="display:flex; flex-direction:column; gap:16px;">
			<?php foreach ( $pending_logs as $log ) : 
				$user_info = get_userdata( $log->user_id );
				$child_name = $user_info ? $user_info->display_name : 'کاربر حذف شده';
				$is_voluntary = ! empty( $log->is_voluntary ) || empty( $log->task_id ) || 0 === intval( $log->task_id );

				$self_rating_val = intval( $log->self_rating );
				$tier_labels = array(
					5 => '🌟 عالی',
					4 => '👏 خیلی خوب',
					3 => '👍 خوب',
					2 => '🤏 متوسط',
					1 => '🔁 نیازمند بازبینی',
				);
				$self_tier_display = isset( $tier_labels[ $self_rating_val ] ) ? $tier_labels[ $self_rating_val ] : ( $self_rating_val > 0 ? $self_rating_val . '٪' : 'ثبت نشده' );
			?>
				<div style="border:1px solid <?php echo ( 'needs_revision' === $log->status ) ? '#fde68a' : '#cbd5e1'; ?>; border-radius:12px; padding:16px; background:<?php echo ( 'needs_revision' === $log->status ) ? '#fffdf7' : '#f8fafc'; ?>;">
					<div style="display:flex; justify-content:space-between; margin-bottom:12px; flex-wrap: wrap; gap: 8px;">
						<div>
							<div style="display: flex; align-items: center; gap: 8px;">
								<strong style="color:#1e293b; font-size:15px;"><?php echo esc_html( $log->task_title ); ?></strong>
								<?php if ( $is_voluntary ) : ?>
									<span style="background: #e0e7ff; color: #4338ca; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;">🌱 خودجوش / داوطلبانه (+۲۵٪)</span>
								<?php endif; ?>
								<?php if ( 'needs_revision' === $log->status ) : ?>
									<span style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;">در حال بازبینی</span>
								<?php endif; ?>
							</div>

							<div style="font-size:12px; color:#64748b; margin-top:4px;">
								انجام‌دهنده: <strong style="color:#3b82f6;"><?php echo esc_html( $child_name ); ?></strong> | 
								زمان ادعایی: <strong><?php echo esc_html( $log->claimed_time ); ?> دقیقه</strong>
								<?php if ( intval( $log->estimated_time ) > 0 ) : ?>
									| زمان برآوردی: <strong><?php echo esc_html( $log->estimated_time ); ?> دقیقه</strong>
								<?php endif; ?>
								| خودارزیابی فرزند: <strong style="color: #2563eb;"><?php echo esc_html( $self_tier_display ); ?></strong>
								<?php if ( ! empty( $log->share_percent ) && intval( $log->share_percent ) < 100 ) : ?>
									| سهم ادعایی: <strong style="color: #7c3aed;"><?php echo esc_html( $log->share_percent ); ?>٪</strong>
								<?php endif; ?>
							</div>

<?php 
							$claimed_t = intval( $log->claimed_time );
							$est_t     = intval( $log->estimated_time );
							$has_deviation = ( $est_t > 0 && $claimed_t > $est_t );
							$dev_diff      = $claimed_t - $est_t;
							?>

							<?php if ( $has_deviation ) : ?>
								<div style="background: #fff1f2; border: 2px solid #f43f5e; padding: 10px 14px; border-radius: 8px; margin-top: 8px;">
									<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
										<span style="font-size: 12px; font-weight: bold; color: #9f1239;">
											⏱️ هشدار انحراف زمان: +<?php echo $dev_diff; ?> دقیقه بیشتر از حد استاندارد
										</span>
										<span style="background: #ffe4e6; color: #9f1239; font-size: 11px; font-weight: bold; padding: 2px 8px; border-radius: 4px;">
											انتظار والد: <?php echo $est_t; ?> دقیقه | ادعای فرزند: <?php echo $claimed_t; ?> دقیقه
										</span>
									</div>
									<div style="font-size: 12px; color: #881337; line-height: 1.5;">
										<strong>علت عنوان‌شده توسط فرزند:</strong> 
										<?php if ( ! empty( $log->time_deviation_reason ) ) : ?>
											«<?php echo esc_html( $log->time_deviation_reason ); ?>»
										<?php else : ?>
											<span style="color: #e11d48; font-style: italic;">(هیچ دلیلی ثبت نکرده است!)</span>
										<?php endif; ?>
									</div>
								</div>
							<?php elseif ( ! empty( $log->time_deviation_reason ) ) : ?>
								<div style="background: #fffbeb; border: 1px solid #fde68a; padding: 8px 12px; border-radius: 6px; font-size: 12px; color: #92400e; margin-top: 8px;">
									⏱️ <strong>توضیح زمان فرزند:</strong> <?php echo esc_html( $log->time_deviation_reason ); ?>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $log->child_note ) ) : ?>
								<div style="background: #ffffff; border: 1px dashed #cbd5e1; padding: 6px 10px; border-radius: 6px; font-size: 12px; color: #334155; margin-top: 6px;">
									📝 <strong>توضیحات فرزند:</strong> <?php echo esc_html( $log->child_note ); ?>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $log->expectations ) ) : ?>
								<div style="background: #f0fdf4; border: 1px dashed #86efac; padding: 6px 10px; border-radius: 6px; font-size: 11px; color: #166534; margin-top: 6px;">
									🎯 <strong>ملاک‌های کیفی مدنظر شما برای این کار:</strong> <?php echo esc_html( $log->expectations ); ?>
								</div>
							<?php endif; ?>

							<?php
							// کنترل مجموع درصدهای ادعایی در کارهای تیمی
							if ( ! empty( $log->is_shared ) && $log->task_id > 0 ) {
								$total_claimed_share = (int) $wpdb->get_var( $wpdb->prepare(
									"SELECT SUM(share_percent) FROM {$logs_table} WHERE task_id = %d AND status IN ('pending', 'parent_approved', 'auto_approved')",
									$log->task_id
								) );
								if ( $total_claimed_share !== 100 && $total_claimed_share > 0 ) {
									echo '<div style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; padding:4px 8px; border-radius:6px; font-size:11px; font-weight:bold; margin-top:6px; display:inline-block;">⚠️ مغایرت درصد سهم (مجموع سهم‌های ثبت‌شده: ' . esc_html( $total_claimed_share ) . '٪)</div>';
								}
							}
							?>
						</div>
					</div>

<!-- کلید مینی‌مال فراخوان پاپ‌آپ داوری والد (v1.4.0) -->
					<div style="display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 12px; border-top: 1px dashed #cbd5e1; padding-top: 10px;">
						<button type="button" onclick="fmsOpenParentEvalModal(<?php echo $log->id; ?>)" style="background: #2563eb; color: #ffffff; border: none; padding: 9px 18px; border-radius: 8px; font-size: 12.5px; font-weight: bold; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 5px rgba(37,99,235,0.25);">
							<span>⚖️ بررسی و داوری عملکرد</span>
						</button>
					</div>

					<!-- مخزن پنهان قالب فرم داوری جهت بارگذاری در پاپ‌آپ سراسری -->
					<div id="fms_eval_template_<?php echo $log->id; ?>" style="display: none;" data-eval-title="<?php echo esc_attr( $child_name . ' • ' . $log->task_title ); ?>">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fms-ajax-form" id="fms_eval_form_<?php echo $log->id; ?>" style="display: flex; flex-direction: column; gap: 14px;">
							<input type="hidden" name="action" value="fms_evaluate_task">
							<input type="hidden" name="log_id" value="<?php echo esc_attr( $log->id ); ?>">
							<input type="hidden" name="eval_difficulty" value="<?php echo esc_attr( $log->difficulty_multiplier ); ?>">
							<input type="hidden" name="redirect_url" value="<?php echo esc_url( $current_url ); ?>">
							<?php wp_nonce_field( 'fms_eval_action', 'fms_eval_nonce' ); ?>

							<!-- کارت خلاصه عملکرد و انحراف زمان در صدر مودال -->
							<div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 14px;">
								<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; flex-wrap: wrap; gap: 6px;">
									<span style="font-size: 12.5px; color: #1e293b; font-weight: bold;">👤 فرزند: <?php echo esc_html( $child_name ); ?></span>
									<span style="font-size: 11.5px; color: #2563eb; font-weight: bold; background: #eff6ff; padding: 2px 8px; border-radius: 6px;">
										خودارزیابی فرزند: <?php echo esc_html( $self_tier_display ); ?>
									</span>
								</div>
								<div style="font-size: 12px; color: #64748b;">
									زمان اعلام‌شده: <strong><?php echo esc_html( $log->claimed_time ); ?> دقیقه</strong>
									<?php if ( intval( $log->estimated_time ) > 0 ) : ?>
										| انتظار والد: <strong><?php echo esc_html( $log->estimated_time ); ?> دقیقه</strong>
									<?php endif; ?>
								</div>
							</div>

							<!-- فیلد ورودی زمان کارشناسی والد همراه با محاسبه زنده -->
							<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; background: #ffffff; padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1;">
								<div style="display: flex; align-items: center; gap: 8px;">
									<label style="font-size: 12px; font-weight: bold; color: #334155; white-space: nowrap;">⏱️ زمان کارشناسی والد (دقیقه):</label>
									<input type="number" name="eval_time" id="eval_time_<?php echo $log->id; ?>" value="<?php echo esc_attr( $log->claimed_time ); ?>" min="1" max="600" oninput="fmsRecalculateEvaluation(<?php echo $log->id; ?>, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo (int)$self_rating_val; ?>)" style="width: 75px; padding: 6px 8px; border: 1px solid #94a3b8; border-radius: 6px; font-size: 12.5px; text-align: center; font-weight: bold; color: #0f172a; background: #fff;">
								</div>

								<!-- تخمین امتیاز نهایی به صورت زنده -->
								<div id="live_score_preview_<?php echo $log->id; ?>" style="font-size: 12px; font-weight: bold; color: #166534; background: #dcfce7; padding: 5px 12px; border-radius: 10px; border: 1px solid #bbf7d0;">
									امتیاز نهایی: <?php echo round( (int)$log->claimed_time * (float)$log->difficulty_multiplier, 1 ); ?> 🪙
								</div>
							</div>
							
							<!-- انتخابگر توصیفی ۵ سطحی استاندارد با ایموجی معتبر -->
							<div>
								<label style="font-size: 12px; font-weight: bold; color: #334155; display: block; margin-bottom: 6px;">
									کیفیت انجام کار از نگاه والد:
								</label>
								<div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px;">
									<label class="fms-parent-rating-card selected" onclick="fmsSelectParentTier(this, <?php echo $log->id; ?>, 5, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo (int)$self_rating_val; ?>)" style="border: 2px solid #2563eb; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #eff6ff; display: block;">
										<input type="radio" name="rating_tier" value="5" checked style="display: none;">
										<div style="font-size: 18px;">🌟</div>
										<div style="font-size: 11px; font-weight: bold;">عالی</div>
									</label>
									<label class="fms-parent-rating-card" onclick="fmsSelectParentTier(this, <?php echo $log->id; ?>, 4, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo (int)$self_rating_val; ?>)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
										<input type="radio" name="rating_tier" value="4" style="display: none;">
										<div style="font-size: 18px;">👏</div>
										<div style="font-size: 11px; font-weight: bold;">خیلی خوب</div>
									</label>
									<label class="fms-parent-rating-card" onclick="fmsSelectParentTier(this, <?php echo $log->id; ?>, 3, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo (int)$self_rating_val; ?>)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
										<input type="radio" name="rating_tier" value="3" style="display: none;">
										<div style="font-size: 18px;">👍</div>
										<div style="font-size: 11px; font-weight: bold;">خوب</div>
									</label>
									<label class="fms-parent-rating-card" onclick="fmsSelectParentTier(this, <?php echo $log->id; ?>, 2, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo (int)$self_rating_val; ?>)" style="border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff; display: block;">
										<input type="radio" name="rating_tier" value="2" style="display: none;">
										<div style="font-size: 18px;">🙂</div>
										<div style="font-size: 11px; font-weight: bold;">متوسط</div>
									</label>
									<label class="fms-parent-rating-card" onclick="fmsSelectParentTier(this, <?php echo $log->id; ?>, 1, <?php echo (float)$log->difficulty_multiplier; ?>, <?php echo (int)$self_rating_val; ?>)" style="border: 1.5px solid #f87171; border-radius: 8px; padding: 8px 4px; text-align: center; cursor: pointer; background: #fff5f5; display: block; color: #991b1b;">
										<input type="radio" name="rating_tier" value="1" style="display: none;">
										<div style="font-size: 18px;">🔁</div>
										<div style="font-size: 11px; font-weight: bold;">بازبینی</div>
									</label>
								</div>
							</div>

							<!-- کادر یادداشت ارشادی والد -->
							<div id="feedback_box_<?php echo $log->id; ?>" style="display: <?php echo ( ! empty( $log->parent_feedback ) ) ? 'block' : 'none'; ?>;">
								<label style="display: block; font-size: 11.5px; font-weight: bold; color: #991b1b; margin-bottom: 4px;">
									💡 یادداشت مربی‌گری برای فرزند (چه چیزی را اصلاح کند؟):
								</label>
								<textarea name="parent_feedback" rows="2" placeholder="عزیزم، لطفاً این قسمت را با دقت بیشتری اصلاح کن..." style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #fca5a5; font-family: inherit; font-size: 12px; box-sizing: border-box;"><?php echo esc_textarea( $log->parent_feedback ); ?></textarea>
							</div>

							<!-- دکمه‌های عملیاتی درون مودال -->
							<div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px;">
								<button type="submit" name="eval_action" value="approve" style="flex: 1.5; min-width: 120px; background: #10b981; color: white; border: none; padding: 11px; border-radius: 8px; font-size: 12.5px; font-weight: bold; cursor: pointer;">
									✅ تایید و ثبت امتیاز
								</button>

								<!-- دکمه پاداش شگفت‌انگیز ۲ برابری -->
								<button type="submit" name="eval_action" value="approve_2x" style="min-width: 90px; background: #f59e0b; color: white; border: none; padding: 11px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer;" onclick="return confirm('تایید با پاداش ۲ برابر شگفت‌انگیز؟');">
									🎁 پاداش 2x
								</button>

								<!-- دکمه گفت‌وگوی صمیمانه -->
								<button type="submit" name="eval_action" value="lets_talk" style="background: #3b82f6; color: white; border: none; padding: 11px 14px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer;">
									🗣️ گفت‌وگو
								</button>

								<button type="submit" name="eval_action" value="reject" style="background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 11px 14px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; margin-right: auto;" onclick="return confirm('آیا از رد کامل این کار مطمئن هستید؟');">
									❌ رد
								</button>
							</div>
						</form>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<script>
// باز کردن پاپ‌آپ داوری و ارزیابی والد همراه با عنوان در هدر (v1.4.0)
function fmsOpenParentEvalModal(logId) {
	var tpl = document.getElementById('fms_eval_template_' + logId);
	if (!tpl) return;

	var evalTitle = tpl.getAttribute('data-eval-title') || '';
	var modalHeader = evalTitle ? ('⚖️ داوری: ' + evalTitle) : '⚖️ بررسی و ارزشیابی کار';
	
	fmsOpenModal(modalHeader, tpl.innerHTML);

	// فعال‌سازی مجدد سابمیت ایجکس فرم در پاپ‌آپ
	setTimeout(function() {
		var modalDialog = document.getElementById('fms-universal-modal');
		if (modalDialog && typeof fmsBindAjaxForms === 'function') {
			fmsBindAjaxForms(modalDialog);
		}
	}, 50);
}

// انتخاب سطح توصیفی والد درون مودال
function fmsSelectParentTier(cardEl, logId, tierValue, difficulty, selfRating) {
	var form = cardEl.closest('form');
	if (!form) return;

	var cards = form.querySelectorAll('.fms-parent-rating-card');
	cards.forEach(function(c) {
		c.style.borderColor = '#cbd5e1';
		c.style.background = '#ffffff';
	});

	if (tierValue === 1) {
		cardEl.style.borderColor = '#ef4444';
		cardEl.style.background = '#fee2e2';
	} else {
		cardEl.style.borderColor = '#2563eb';
		cardEl.style.background = '#eff6ff';
	}

	var radio = cardEl.querySelector('input[name="rating_tier"]');
	if (radio) {
		radio.checked = true;
	}

	fmsRecalculateEvaluation(logId, difficulty, selfRating);
}

// تابع محاسبه زنده، تنظیم باکس بازبینی و محاسبه پاداش صداقت
function fmsRecalculateEvaluation(logId, difficulty, selfRating) {
	var modalContainer = document.getElementById('fms-universal-modal');
	var form = modalContainer ? modalContainer.querySelector('#fms_eval_form_' + logId) : document.getElementById('fms_eval_form_' + logId);
	var previewBox = modalContainer ? modalContainer.querySelector('#live_score_preview_' + logId) : document.getElementById('live_score_preview_' + logId);
	var feedbackBox = modalContainer ? modalContainer.querySelector('#feedback_box_' + logId) : document.getElementById('feedback_box_' + logId);
	var timeInput = modalContainer ? modalContainer.querySelector('#eval_time_' + logId) : document.getElementById('eval_time_' + logId);

	if (!form || !previewBox || !timeInput) return;

	var timeVal = Math.max(1, parseInt(timeInput.value, 10) || 0);

	// پیدا کردن رادیوی انتخاب‌شده فقط از درون همین فرم
	var checkedRadio = form.querySelector('input[name="rating_tier"]:checked');
	var tier = checkedRadio ? parseInt(checkedRadio.value, 10) : 5;

	// مدیریت نمایش کادر یادداشت بازبینی
	if (feedbackBox) {
		if (tier === 1) {
			feedbackBox.style.display = 'block';
			var textarea = feedbackBox.querySelector('textarea');
			if (textarea) textarea.focus();
		} else {
			feedbackBox.style.display = 'none';
		}
	}

	// در حالت بازبینی امتیاز صفر است
	if (tier === 1) {
		previewBox.innerHTML = 'وضعیت: بازبینی (۰ امتیاز) 🔁';
		previewBox.style.color = '#991b1b';
		previewBox.style.background = '#fee2e2';
		previewBox.style.borderColor = '#fca5a5';
		return;
	}

	// ضرایب ارزشیابی توصیفی (سطح ۵: ۱.۰، سطح ۴: ۰.۹، سطح ۳: ۰.۷۵، سطح ۲: ۰.۵)
	var tierMultipliers = { 5: 1.0, 4: 0.9, 3: 0.75, 2: 0.5 };
	var qFactor = tierMultipliers[tier] || 1.0;
	var baseScore = timeVal * difficulty * qFactor;

	// محاسبه پاداش صداقت
	var honestyBonus = 0;
	if (selfRating > 0) {
		if (selfRating === tier) {
			honestyBonus = baseScore * 0.10; // +۱۰٪ کلید طلایی صداقت
		} else if (Math.abs(selfRating - tier) === 1) {
			honestyBonus = baseScore * 0.05; // +۵٪ کلید نقره‌ای صداقت
		}
	}

	var finalScore = Math.round((baseScore + honestyBonus) * 10) / 10;
	var extraText = (honestyBonus > 0) ? ' <span style="font-size:10px; color:#15803d;">(+صداقت)</span>' : '';

	previewBox.innerHTML = 'امتیاز نهایی: ' + finalScore + ' 🪙' + extraText;
	previewBox.style.color = '#166534';
	previewBox.style.background = '#dcfce7';
	previewBox.style.borderColor = '#bbf7d0';
}
</script>