<?php
/**
 * هسته مرکزی بخش کاربری (فرزندان) - مدیریت شورت‌کدها و پردازش فرم‌ها
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم
}

class FMS_Public {

	/**
	 * راه‌اندازی شورت‌کدها و دریافت درخواست‌های فرم
	 */
	public static function init() {
		// معرفی قالب بوم خالی به وردپرس
		add_filter( 'theme_page_templates', array( __CLASS__, 'add_canvas_template' ) );
		add_filter( 'template_include', array( __CLASS__, 'load_canvas_template' ) );

		// بارگذاری فایل‌های استاتیک استایل و اسکریپت
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_public_assets' ) );


		// خاموش کردن اسکریپت مزاحم ایموجی وردپرس (برای جلوگیری از کرش JS در فرم‌ها)
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		
		// ثبت شورت‌کد برنامه جامع تک‌کادری ایزوله

		add_shortcode( 'khaneye_ma_app', array( __CLASS__, 'render_app_container' ) );

		// پردازش ورود درون‌کادری و خروج سریع
		add_action( 'admin_post_nopriv_fms_inline_login', array( __CLASS__, 'handle_inline_login' ) );
		add_action( 'admin_post_fms_inline_login', array( __CLASS__, 'handle_inline_login' ) );
		add_action( 'admin_post_fms_quick_logout', array( __CLASS__, 'handle_quick_logout' ) );

		// ثبت شورت‌کد داشبورد کودکان (۷ تا ۱۱ سال)
		add_shortcode( 'fms_kids_dashboard', array( __CLASS__, 'render_kids_dashboard' ) );
		
		// ثبت شورت‌کد داشبورد نوجوانان (۱۲ تا ۱۷ سال)
		add_shortcode( 'fms_teens_dashboard', array( __CLASS__, 'render_teens_dashboard' ) );

		// ثبت شورت‌کد فروشگاه پاداش‌ها
		add_shortcode( 'fms_store', array( __CLASS__, 'render_store' ) );
		
// پردازش رزرو کار (مرحله اول: پذیرفتن کار)
		add_action( 'admin_post_fms_reserve_task', array( __CLASS__, 'handle_reserve_task' ) );
		// پردازش انصراف و آزادسازی کار رزروشده توسط فرزند (اصلاح ۲۵ چک‌لیست)
		add_action( 'admin_post_fms_cancel_reservation', array( __CLASS__, 'handle_cancel_reservation' ) );
		// پردازش فرم ثبت کار انجام شده توسط فرزند
		add_action( 'admin_post_fms_claim_task', array( __CLASS__, 'handle_claim_task' ) );
// پردازش فرم ثبت کار داوطلبانه (جدید)
		add_action( 'admin_post_fms_voluntary_task', array( __CLASS__, 'handle_voluntary_task' ) );
		add_action( 'admin_post_fms_buy_reward', array( __CLASS__, 'handle_buy_reward' ) );
		add_action( 'admin_post_fms_buy_streak_freeze', array( __CLASS__, 'handle_buy_streak_freeze' ) );
		add_action( 'admin_post_fms_suggest_reward', array( __CLASS__, 'handle_suggest_reward' ) );
		add_action( 'admin_post_fms_transfer_points', array( __CLASS__, 'handle_transfer_points' ) );
		add_action( 'admin_post_fms_request_loan', array( __CLASS__, 'handle_request_loan' ) );
		// پردازش مشارکت در خرید جمعی پاداش
		add_action( 'admin_post_fms_contribute_crowdfund', array( __CLASS__, 'handle_contribute_crowdfund' ) );
// پردازش بازپرداخت و تسویه بدهی وام
		add_action( 'admin_post_fms_repay_loan', array( __CLASS__, 'handle_repay_loan' ) );

// پردازش درخواست نقد کردن امتیاز توسط فرزند (مورد ۲۷ چک‌لیست)
		add_action( 'admin_post_fms_request_cashout', array( __CLASS__, 'handle_request_cashout' ) );
// پردازش تایید دریافت پاداش توسط فرزند (بند ۳۲ چک‌لیست)
		add_action( 'admin_post_fms_confirm_delivery', array( __CLASS__, 'handle_confirm_delivery' ) );

// پردازش بازگرداندن و تسویه قرض خواهر/برادر (بند ۳۶ چک‌لیست)
		add_action( 'admin_post_fms_repay_p2p_loan', array( __CLASS__, 'handle_repay_p2p_loan' ) );

// پردازش پرداخت تک‌قسط وام توسط نوجوان (بند ۳۸ چک‌لیست)
		add_action( 'admin_post_fms_pay_single_installment', array( __CLASS__, 'handle_pay_single_installment' ) );

		// پردازش ثبت و حذف جوایز جعبه شانس توسط والدین (اقدام GAME-03)
		add_action( 'admin_post_fms_add_mystery_prize', array( __CLASS__, 'handle_add_mystery_prize' ) );
		add_action( 'wp_ajax_fms_add_mystery_prize', array( __CLASS__, 'handle_add_mystery_prize' ) );
		add_action( 'admin_post_fms_delete_mystery_prize', array( __CLASS__, 'handle_delete_mystery_prize' ) );
		add_action( 'wp_ajax_fms_delete_mystery_prize', array( __CLASS__, 'handle_delete_mystery_prize' ) );

// پردازش‌های ایجکس ساب‌ماژول جدول زمان‌بندی روزانه ۱۸ ساعته (v1.4.1).4.1)
		add_action( 'wp_ajax_fms_get_daily_schedule', array( __CLASS__, 'ajax_get_daily_schedule' ) );
		add_action( 'wp_ajax_fms_save_schedule_slot', array( __CLASS__, 'ajax_save_schedule_slot' ) );
		add_action( 'wp_ajax_fms_delete_schedule_slot', array( __CLASS__, 'ajax_delete_schedule_slot' ) );
		add_action( 'wp_ajax_fms_cancel_routine_today', array( __CLASS__, 'ajax_cancel_routine_today' ) );
		add_action( 'wp_ajax_fms_book_schedule_slot', array( __CLASS__, 'ajax_book_schedule_slot' ) );
		add_action( 'wp_ajax_fms_schedule_claim_task', array( __CLASS__, 'ajax_schedule_claim_task' ) );

		// پردازش ایجکس گردونه شانس «شگفت‌زده‌ام کن!» و ثبت در تعهدات (v1.4.2)
		add_action( 'wp_ajax_fms_roll_mystery_box', array( __CLASS__, 'ajax_roll_mystery_box' ) );

		// پردازش‌های ایجکس اهداف پس‌انداز خرد فروشگاه و Wishlist (v1.4.2)
		add_action( 'wp_ajax_fms_set_reward_goal', array( __CLASS__, 'ajax_set_reward_goal' ) );
		add_action( 'wp_ajax_fms_contribute_goal', array( __CLASS__, 'ajax_contribute_goal' ) );
		add_action( 'wp_ajax_fms_cancel_reward_goal', array( __CLASS__, 'ajax_cancel_reward_goal' ) );

		// پردازش ایجکس بستن اعلان سدکننده ورودی فرزند (Modal Gate v1.4.2)
		add_action( 'wp_ajax_fms_dismiss_notification', array( __CLASS__, 'ajax_dismiss_notification' ) );
	}


	/**
	 * فراخوانی داشبورد بازی‌وار کودکان
	 */
	public static function render_kids_dashboard() {
		if ( ! is_user_logged_in() ) {
			return '<p style="color:red; text-align:center;">برای ورود به پایگاه فضایی خود، ابتدا لاگین کنید!</p>';
		}
		return self::load_view( 'dashboard-kids.php' );
	}

	/**
	 * فراخوانی داشبورد مالی نوجوانان
	 */
	public static function render_teens_dashboard() {
		if ( ! is_user_logged_in() ) {
			return '<p style="color:red; text-align:center;">لطفاً برای دسترسی به کیف پول و داشبورد، وارد حساب کاربری خود شوید.</p>';
		}
		return self::load_view( 'dashboard-teens.php' );
	}

	/**
	 * متد کمکی برای بارگذاری فایل‌های نمایشی با استفاده از Output Buffering
	 * (این کار باعث می‌شود شورت‌کد دقیقاً در همان جای برگه نمایش داده شود)
	 */
	private static function load_view( $file_name ) {
		$view_file = FMS_PLUGIN_DIR . 'public/views/' . $file_name;
		
		if ( file_exists( $view_file ) ) {
			ob_start();
			require $view_file;
			return ob_get_clean();
		} else {
			return '<p>خطا: فایل رابط کاربری (' . esc_html( $file_name ) . ') یافت نشد.</p>';
		}
	}

	/**
	 * مرحله اول: پردازش رزرو کار (پذیرفتن کار پیش از انجام)
	 */
	public static function handle_reserve_task() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_reserve_nonce'] ) || ! wp_verify_nonce( $_POST['fms_reserve_nonce'], 'fms_reserve_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$tasks_table = $wpdb->prefix . 'fms_tasks';
		$logs_table  = $wpdb->prefix . 'fms_task_logs';
		
		$task_id      = intval( $_POST['task_id'] );
		$user_id      = get_current_user_id();
		$redirect_url = esc_url_raw( $_POST['redirect_url'] );

// بررسی وجود کار و فعال بودن آن
		$task = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tasks_table} WHERE id = %d AND status = 'active'", $task_id ) );
		if ( ! $task ) {
			self::fms_respond( false, 'کار مورد نظر یافت نشد یا غیرفعال است.', $redirect_url );
		}

// بررسی قفل زمانی بازه اجرای کار با لحاظ تاریخ سررسید تسک
		if ( method_exists( __CLASS__, 'is_slot_available' ) ) {
			if ( ! self::is_slot_available( $task->scheduled_slot, $task->deadline ) ) {
				$today_date = current_time( 'Y-m-d' );
				$task_date  = ! empty( $task->deadline ) ? date( 'Y-m-d', strtotime( $task->deadline ) ) : $today_date;
				
				if ( $task_date > $today_date ) {
					self::fms_respond( false, 'این کار برای فردا زمان‌بندی شده و هنوز باز نشده است.', $redirect_url );
				} else {
					self::fms_respond( false, 'زمان بازه اجرای این کار هنوز فرا نرسیده است.', $redirect_url );
				}
			}
		}

		// بررسی مالکیت: آیا این کار قبلاً توسط کسی رزرو یا انجام شده است؟
		$existing_log = $wpdb->get_row( $wpdb->prepare( "SELECT id, user_id FROM {$logs_table} WHERE task_id = %d AND status IN ('in_progress', 'pending', 'parent_approved', 'auto_approved')", $task_id ) );
		
		if ( $existing_log ) {
			if ( $existing_log->user_id == $user_id ) {
				self::fms_respond( false, 'این کار قبلاً توسط شما رزرو شده است.', $redirect_url );
			} else {
				self::fms_respond( false, 'این کار توسط عضو دیگری پذیرفته شده است.', $redirect_url );
			}
		}

		// ثبت اولیه رزرو به نام این فرزند با وضعیت در حال انجام
		$inserted = $wpdb->insert(
			$logs_table,
			array(
				'task_id'       => $task_id,
				'user_id'       => $user_id,
				'claimed_time'  => 0,
				'share_percent' => 100,
				'status'        => 'in_progress'
			),
			array( '%d', '%d', '%d', '%d', '%s' )
		);

if ( $inserted ) {
			self::fms_respond( true, 'کار با موفقیت رزرو شد. موفق باشی!', $redirect_url, array( 'reload' => true ) );
		} else {
			self::fms_respond( false, 'خطایی در ثبت رزرو رخ داد.', $redirect_url );
		}
	}

	/**
	 * پردازش انصراف از کار رزروشده و بازگرداندن آن به تخته عمومی (اصلاح ۲۵ چک‌لیست)
	 */
	public static function handle_cancel_reservation() {
		if ( ! is_user_logged_in() ) {
			wp_die( 'شما وارد سایت نشده‌اید.' );
		}

		if ( ! isset( $_POST['fms_cancel_res_nonce'] ) || ! wp_verify_nonce( $_POST['fms_cancel_res_nonce'], 'fms_cancel_res_action' ) ) {
			wp_die( 'خطای امنیتی اعتبار سنجی.' );
		}

		global $wpdb;
		$logs_table   = $wpdb->prefix . 'fms_task_logs';
		$log_id       = intval( $_POST['log_id'] );
		$user_id      = get_current_user_id();
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

// حذف لاگ معلق فقط در صورتی که وضعیت آن in_progress و متعلق به همین کاربر باشد
		$deleted = $wpdb->delete(
			$logs_table,
			array(
				'id'      => $log_id,
				'user_id' => $user_id,
				'status'  => 'in_progress',
			),
			array( '%d', '%d', '%s' )
		);

		$redirect_clean = remove_query_arg( array( 'message', 'msg' ), $redirect_url );
		if ( $deleted ) {
			self::fms_respond( true, 'انصراف با موفقیت ثبت شد و کار به تخته بازگشت.', $redirect_clean, array( 'reload' => true ) );
		} else {
			self::fms_respond( false, 'خطایی در آزادسازی کار رخ داد یا کار قبلاً تغییر وضعیت داده است.', $redirect_clean );
		}
	}

	/**
	 * مرحله دوم: پردازش فرم نهایی «من کار را انجام دادم» و ارسال توضیحات به کارتابل
	 */
	public static function handle_claim_task() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_claim_nonce'] ) || ! wp_verify_nonce( $_POST['fms_claim_nonce'], 'fms_claim_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$logs_table = $wpdb->prefix . 'fms_task_logs';

// دقت کنید در مرحله دوم ما لاگ رزرو شده را آپدیت می‌کنیم، پس log_id را می‌گیریم
		$log_id                 = intval( $_POST['log_id'] );
		$user_id                = get_current_user_id();
		$claimed_time           = intval( $_POST['claimed_time'] );
		$self_rating            = isset( $_POST['self_rating'] ) ? intval( $_POST['self_rating'] ) : 100;
		$child_note             = isset( $_POST['child_note'] ) ? sanitize_textarea_field( $_POST['child_note'] ) : '';
		$time_deviation_reason  = isset( $_POST['time_deviation_reason'] ) ? sanitize_textarea_field( $_POST['time_deviation_reason'] ) : '';
		$share_pct              = isset( $_POST['share_percent'] ) ? intval( $_POST['share_percent'] ) : 100;
		$redirect_url           = esc_url_raw( $_POST['redirect_url'] );

		$start_time = isset( $_POST['start_time'] ) ? sanitize_text_field( $_POST['start_time'] ) : '';

		// آپدیت لاگ با اطلاعات نهایی همراه با ساعت شروع و توجیه انحراف زمان
		$update_data = array(
			'claimed_time'          => $claimed_time,
			'self_rating'           => $self_rating,
			'child_note'            => $child_note,
			'time_deviation_reason' => $time_deviation_reason,
			'share_percent'         => $share_pct,
			'status'                => 'pending' // تغییر وضعیت به در انتظار تایید والد
		);
		$update_format = array( '%d', '%d', '%s', '%s', '%d', '%s' );

		if ( ! empty( $start_time ) ) {
			$update_data['planned_time'] = ( strlen( $start_time ) === 5 ) ? $start_time . ':00' : $start_time;
			$update_format[] = '%s';
		}

		$updated = $wpdb->update(
			$logs_table,
			$update_data,
			array( 'id' => $log_id, 'user_id' => $user_id, 'status' => 'in_progress' ),
			$update_format,
			array( '%d', '%d', '%s' )
		);

$redirect_clean = remove_query_arg( array( 'message', 'msg' ), $redirect_url );
		if ( false !== $updated ) {
			self::fms_respond( true, 'گزارش کار با موفقیت ثبت شد و برای تایید به والدین ارسال گردید. خدا قوت!', $redirect_clean, array( 'reload' => true ) );
		} else {
			self::fms_respond( false, 'خطا در ثبت گزارش یا نامعتبر بودن وضعیت کار.', $redirect_clean );
		}
	}


/**
	 * فراخوانی رابط کاربری فروشگاه
	 */
	public static function render_store() {
		if ( ! is_user_logged_in() ) {
			return '<p style="color:red; text-align:center;">برای ورود به فروشگاه، ابتدا لاگین کنید.</p>';
		}
		return self::load_view( 'store.php' );
	}

/**
	 * بررسی کارهای شهروندی ناتمام امروز (نسخه ۱.۴.۲ - ایزوله بر مبنای تاریخ روز و حذف تداخل الگوهای مادر)
	 */
	public static function has_incomplete_citizenship_tasks( $user_id ) {
		global $wpdb;
		$user_id = intval( $user_id );
		if ( $user_id <= 0 ) {
			return false;
		}

		$tasks_table = $wpdb->prefix . 'fms_tasks';
		$logs_table  = $wpdb->prefix . 'fms_task_logs';

		// اطمینان از وجود جداول در دیتابیس
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tasks_table}'" ) !== $tasks_table ) {
			return false;
		}

		try {
			$today_date = current_time( 'Y-m-d' );

			// واکشی وظایف شهروندی فعال که صلب متعلق به «امروز» هستند (حذف الگوهای روتین مادر و کارهای آینده/گذشته)
			$citizen_tasks = $wpdb->get_col( $wpdb->prepare( "
				SELECT id FROM {$tasks_table} 
				WHERE type = 'citizenship' 
				  AND status = 'active'
				  AND ( is_recurring = 0 OR ( parent_task_id IS NOT NULL AND parent_task_id > 0 ) )
				  AND (
				      ( start_date IS NOT NULL AND start_date = %s )
				      OR ( ( start_date IS NULL OR start_date = '' ) AND deadline IS NOT NULL AND DATE(deadline) = %s )
				      OR ( ( start_date IS NULL OR start_date = '' ) AND ( deadline IS NULL OR deadline = '' ) AND DATE(created_at) = %s )
				  )
				  AND ( assigned_to IS NULL OR assigned_to = 0 OR assigned_to = %d OR is_shared = 1 )
			", $today_date, $today_date, $today_date, $user_id ) );

			// اگر هیچ کار شهروندی برای امروز تعریف نشده باشد، قفل اعمال نشود
			if ( empty( $citizen_tasks ) ) {
				return false;
			}

			// بررسی تکمیل شدن تک‌تک وظایف شهروندی امروز توسط این فرزند
			foreach ( $citizen_tasks as $task_id ) {
				$completed = $wpdb->get_var( $wpdb->prepare( "
					SELECT id FROM {$logs_table} 
					WHERE task_id = %d 
					  AND user_id = %d 
					  AND status IN ('parent_approved', 'auto_approved')
					  AND DATE(created_at) = %s
					LIMIT 1
				", $task_id, $user_id, $today_date ) );

				// در صورت نبود لاگ تاییدشده امروز برای همین تسک، بررسی اتصال بر اساس تسک مادر (برای روتین‌های روزانه)
				if ( ! $completed ) {
					$parent_id = $wpdb->get_var( $wpdb->prepare( "SELECT parent_task_id FROM {$tasks_table} WHERE id = %d", $task_id ) );
					if ( $parent_id > 0 ) {
						$completed = $wpdb->get_var( $wpdb->prepare( "
							SELECT id FROM {$logs_table} 
							WHERE task_id = %d 
							  AND user_id = %d 
							  AND status IN ('parent_approved', 'auto_approved')
							  AND DATE(created_at) = %s
							LIMIT 1
						", $parent_id, $user_id, $today_date ) );
					}
				}

				if ( ! $completed ) {
					return true; // کار شهروندی ناتمام برای امروز وجود دارد
				}
			}
		} catch ( Exception $e ) {
			return false;
		}

		return false;
	}

	/**
	 * پردازش خرید پاداش انفرادی با ثبت در جدول خریدهای فعال و تثبیت در سربرگ فروشگاه (بندهای ۲۹ و ۳۲)
	 */
	public static function handle_buy_reward() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_buy_nonce'] ) || ! wp_verify_nonce( $_POST['fms_buy_nonce'], 'fms_buy_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		$user_id            = get_current_user_id();
		$rewards_table      = $wpdb->prefix . 'fms_rewards';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$purchases_table    = $wpdb->prefix . 'fms_purchases';

		$reward_id    = intval( $_POST['reward_id'] );
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		// بررسی قفل دروازه‌ای (بند ۳۰)
		if ( self::has_incomplete_citizenship_tasks( $user_id ) ) {
			wp_die( 'شما کارهای شهروندی انجام‌نشده دارید.' );
		}

$reward = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$rewards_table} WHERE id = %d AND status = 'active'", $reward_id ) );
		if ( ! $reward ) wp_die( 'این پاداش وجود ندارد یا غیرفعال شده است.' );

		$wallet         = $wpdb->get_row( $wpdb->prepare( "SELECT balance, level FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
		$original_price = floatval( $reward->price );
		$final_price    = $original_price;
		$user_level     = $wallet ? intval( $wallet->level ) : 1;
		$discount_pct   = 0;
		$discount_desc  = '';

		// محاسبه تخفیف پویای سطح از تنظیمات fms_levels_settings (اصلاح ۲۱ چک‌لیست)
		if ( $reward->type === 'individual' ) {
			$levels_settings = get_option( 'fms_levels_settings', array() );
			if ( ! empty( $levels_settings ) && isset( $levels_settings[ $user_level ]['discount'] ) ) {
				$discount_pct = intval( $levels_settings[ $user_level ]['discount'] );
			} elseif ( ! empty( $reward->discount_percent ) && intval( $reward->discount_percent ) > 0 ) {
				$discount_pct = intval( $reward->discount_percent );
			} else {
				$discount_pct = min( ( $user_level - 1 ) * 5, 50 );
			}

			if ( $discount_pct > 0 ) {
				$final_price   = $original_price - ( $original_price * ( $discount_pct / 100 ) );
				$discount_desc = ' (با ' . $discount_pct . '٪ تخفیف سطح ' . $user_level . ')';
			}
		}

		$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );

// کسر اتمیک و ضد Race-Condition از کیف پول
		$updated = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d AND balance >= %f",
			$final_price, $user_id, $final_price
		) );

		if ( ! $updated ) {
			self::fms_respond( false, 'موجودی سکه شما برای دریافت این پاداش کافی نیست.', add_query_arg( 'active_tab', 'tab-child-store', $redirect_clean ) );
		}

		// اطمینان از وجود جدول خریدهای فعال در دیتابیس
		if ( class_exists( 'FMS_DB_Installer' ) && method_exists( 'FMS_DB_Installer', 'maybe_update_schema' ) ) {
			FMS_DB_Installer::maybe_update_schema();
		}

		// ثبت در جدول خریدهای فعال جهت پیگیری تحویل والد و تایید فرزند
		$wpdb->insert(
			$purchases_table,
			array(
				'user_id'      => $user_id,
				'reward_id'    => $reward_id,
				'reward_title' => $reward->title,
				'points_paid'  => $final_price,
				'status'       => 'pending_delivery'
			),
			array( '%d', '%d', '%s', '%f', '%s' )
		);
		$purchase_id = $wpdb->insert_id;

		// ثبت دقیق تراکنش در لاگ مالی
		$wpdb->insert( $transactions_table, array(
			'user_id'      => $user_id,
			'type'         => 'spend',
			'amount'       => -$final_price,
			'reference_id' => $purchase_id,
			'description'  => 'خرید پاداش: ' . $reward->title . $discount_desc
		) );

		self::fms_respond( true, 'پاداش با موفقیت خریداری شد و در صف تحویل قرار گرفت!', add_query_arg( 'active_tab', 'tab-child-store', $redirect_clean ), array( 'reload' => true ) );
	}

	/**
	 * پردازش فرم پیشنهاد پاداش جدید توسط فرزند
	 */
	public static function handle_suggest_reward() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_suggest_nonce'] ) || ! wp_verify_nonce( $_POST['fms_suggest_nonce'], 'fms_suggest_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		$rewards_table = $wpdb->prefix . 'fms_rewards';
		$redirect_url  = esc_url_raw( $_POST['redirect_url'] );
		$title         = sanitize_text_field( $_POST['suggest_title'] );

// ذخیره پیشنهاد به عنوان پیش‌نویس (draft) تا والد آن را تایید و قیمت‌گذاری کند
		$inserted = $wpdb->insert( $rewards_table, array(
			'title'        => $title,
			'type'         => 'individual',
			'price'        => 0, // قیمت صفر ثبت می‌شود تا والدین قیمت‌گذاری کنند
			'suggested_by' => get_current_user_id(),
			'status'       => 'draft'
		), array( '%s', '%s', '%f', '%d', '%s' ) );

		$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		if ( $inserted ) {
			self::fms_respond( true, 'پیشنهاد پاداش با موفقیت ثبت شد و برای بررسی در کارتابل والدین قرار گرفت.', add_query_arg( 'active_tab', 'tab-child-store', $redirect_clean ), array( 'reload' => true ) );
		} else {
			self::fms_respond( false, 'خطایی در ثبت پیشنهاد پاداش رخ داد.', add_query_arg( 'active_tab', 'tab-child-store', $redirect_clean ) );
		}
	}

/**
	 * پردازش امن تراکنش P2P با تفکیک هدیه و قرض و تثبیت در سربرگ انتقال (بندهای ۳۳ و ۳۴)
	 */
	public static function handle_transfer_points() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_transfer_nonce'] ) || ! wp_verify_nonce( $_POST['fms_transfer_nonce'], 'fms_transfer_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		if ( class_exists( 'FMS_DB_Installer' ) && method_exists( 'FMS_DB_Installer', 'maybe_update_schema' ) ) {
			FMS_DB_Installer::maybe_update_schema();
		}

		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$transfers_table    = $wpdb->prefix . 'fms_p2p_transfers';

$sender_id     = get_current_user_id();
		$receiver_id   = intval( $_POST['receiver_id'] );
		$amount        = floatval( $_POST['transfer_amount'] );
		$transfer_type = ( isset( $_POST['transfer_type'] ) && $_POST['transfer_type'] === 'loan' ) ? 'loan' : 'gift';
		
		// خواندن تم گرافیکی کارت هدیه و پیام اختصاصی (اصلاح ۲۳ چک‌لیست v1.2)
		$card_theme    = isset( $_POST['card_theme'] ) ? sanitize_text_field( $_POST['card_theme'] ) : 'thanks';
		if ( ! in_array( $card_theme, array( 'birthday', 'eid', 'achievement', 'thanks', 'cheer' ), true ) ) {
			$card_theme = 'thanks';
		}
		$gift_note     = isset( $_POST['gift_note'] ) ? sanitize_textarea_field( $_POST['gift_note'] ) : '';

		$redirect_url  = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();
		$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );

if ( $sender_id === $receiver_id || $amount <= 0 || empty( $receiver_id ) ) {
			self::fms_respond( false, 'اطلاعات گیرنده یا مقدار امتیاز انتقال معتبر نیست.', add_query_arg( 'active_tab', 'tab-child-transfer', $redirect_clean ) );
		}

		$receiver_wallet = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $receiver_id ) );
		if ( ! $receiver_wallet ) {
			$wpdb->insert( $wallets_table, array( 'user_id' => $receiver_id, 'balance' => 0, 'total_earned' => 0, 'current_streak' => 0, 'level' => 1 ) );
		}

		// کسر اتمیک و ضد Race-Condition از کیف پول فرستنده (اصلاح ۲۰ چک‌لیست)
		$deducted = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d AND balance >= %f",
			$amount, $sender_id, $amount
		) );

		if ( ! $deducted ) {
			self::fms_respond( false, 'موجودی سکه شما برای انجام این انتقال کافی نیست.', add_query_arg( 'active_tab', 'tab-child-transfer', $redirect_clean ) );
		}

		// واریز به کیف پول گیرنده
		$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance + %f WHERE user_id = %d", $amount, $receiver_id ) );

		$type_label_sender   = ( $transfer_type === 'loan' ) ? 'قرض دادن امتیاز به ' : 'هدیه دادن امتیاز به ';
		$type_label_receiver = ( $transfer_type === 'loan' ) ? 'دریافت قرض‌الحسنه از ' : 'دریافت هدیه از ';
		$status              = ( $transfer_type === 'loan' ) ? 'pending' : 'completed';

		$receiver_data = get_userdata( $receiver_id );
		$sender_data   = get_userdata( $sender_id );
		$receiver_name = $receiver_data ? $receiver_data->display_name : 'شناسه ' . $receiver_id;
		$sender_name   = $sender_data ? $sender_data->display_name : 'شناسه ' . $sender_id;

		// ثبت در جدول اختصاصی انتقال‌ها همراه با تم کارت هدیه و یادداشت دست‌نویس (اصلاح ۲۳)
		$wpdb->insert(
			$transfers_table,
			array(
				'sender_id'     => $sender_id,
				'receiver_id'   => $receiver_id,
				'amount'        => $amount,
				'transfer_type' => $transfer_type,
				'card_theme'    => $card_theme,
				'gift_note'     => $gift_note,
				'status'        => $status
			),
			array( '%d', '%d', '%f', '%s', '%s', '%s', '%s' )
		);
		$transfer_id = $wpdb->insert_id;

		// ثبت تراکنش در دفتر کل
		$wpdb->insert( $transactions_table, array(
			'user_id'      => $sender_id,
			'type'         => 'p2p_send',
			'amount'       => -$amount,
			'reference_id' => $transfer_id,
			'description'  => $type_label_sender . $receiver_name
		) );

		$wpdb->insert( $transactions_table, array(
			'user_id'      => $receiver_id,
			'type'         => 'p2p_receive',
			'amount'       => $amount,
			'reference_id' => $transfer_id,
			'description'  => $type_label_receiver . $sender_name
		) );

		self::fms_respond( true, 'امتیاز با موفقیت منتقل شد و کارت هدیه ارسال گردید.', add_query_arg( 'active_tab', 'tab-child-transfer', $redirect_clean ), array( 'reload' => true ) );
	}

	/**
	 * پردازش بازگرداندن و تسویه مستقیم قرض P2P توسط گیرنده (بند ۳۶ چک‌لیست)
	 */
	public static function handle_repay_p2p_loan() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_repay_p2p_nonce'] ) || ! wp_verify_nonce( $_POST['fms_repay_p2p_nonce'], 'fms_repay_p2p_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$transfers_table    = $wpdb->prefix . 'fms_p2p_transfers';

		$current_user_id = get_current_user_id();
		$transfer_id     = intval( $_POST['transfer_id'] );
		$redirect_url    = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();
		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );

		$transfer = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$transfers_table} WHERE id = %d AND receiver_id = %d AND transfer_type = 'loan' AND status = 'pending'", $transfer_id, $current_user_id ) );
		if ( ! $transfer ) {
			wp_safe_redirect( add_query_arg( array( 'message' => 'loan_not_found', 'active_tab' => 'tab-child-transfer' ), $redirect_clean ) );
			exit;
		}

$amount = floatval( $transfer->amount );

		// کسر اتمیک و شرطی از کیف پول بدهکار (اصلاح ۲۰ چک‌لیست)
		$deducted = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d AND balance >= %f",
			$amount, $current_user_id, $amount
		) );

		if ( ! $deducted ) {
			wp_safe_redirect( add_query_arg( array( 'message' => 'insufficient_funds', 'active_tab' => 'tab-child-transfer' ), $redirect_clean ) );
			exit;
		}

		// بازگرداندن و واریز به طلبکار
		$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance + %f WHERE user_id = %d", $amount, $transfer->sender_id ) );

		// به‌روزرسانی وضعیت قرض
		$wpdb->update(
			$transfers_table,
			array(
				'status'    => 'repaid',
				'repaid_at' => current_time( 'mysql' )
			),
			array( 'id' => $transfer_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		$lender_data = get_userdata( $transfer->sender_id );
		$lender_name = $lender_data ? $lender_data->display_name : 'شناسه ' . $transfer->sender_id;

		$wpdb->insert( $transactions_table, array(
			'user_id'      => $current_user_id,
			'type'         => 'p2p_send',
			'amount'       => -$amount,
			'reference_id' => $transfer_id,
			'description'  => 'بازگرداندن قرض به ' . $lender_name
		) );

		$wpdb->insert( $transactions_table, array(
			'user_id'      => $transfer->sender_id,
			'type'         => 'p2p_receive',
			'amount'      => $amount,
			'reference_id' => $transfer_id,
			'description'  => 'وصول قرض پس‌داده‌شده از ' . wp_get_current_user()->display_name
		) );

		wp_safe_redirect( add_query_arg( array( 'message' => 'p2p_loan_repaid', 'active_tab' => 'tab-child-transfer' ), $redirect_clean ) );
		exit;
	}


/**
	 * پردازش امن درخواست وام نوجوان با تعیین علت، مهلت و تعداد اقساط (بند ۳۷ چک‌لیست)
	 */
	public static function handle_request_loan() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_loan_nonce'] ) || ! wp_verify_nonce( $_POST['fms_loan_nonce'], 'fms_loan_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		if ( class_exists( 'FMS_DB_Installer' ) && method_exists( 'FMS_DB_Installer', 'maybe_update_schema' ) ) {
			FMS_DB_Installer::maybe_update_schema();
		}

		$loans_table        = $wpdb->prefix . 'fms_loans';
		$user_id            = get_current_user_id();
		$amount             = floatval( $_POST['loan_amount'] );
		$weeks              = intval( $_POST['repayment_weeks'] );
		$installments_count = isset( $_POST['installments_count'] ) ? max( 1, min( 6, intval( $_POST['installments_count'] ) ) ) : 1;
		$reason             = isset( $_POST['loan_reason'] ) ? sanitize_textarea_field( $_POST['loan_reason'] ) : '';
		$redirect_url       = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();
		$redirect_clean     = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );

if ( $amount > 0 && $weeks > 0 ) {
			$wpdb->insert(
				$loans_table,
				array(
					'user_id'            => $user_id,
					'amount'             => $amount,
					'repayment_weeks'    => $weeks,
					'installments_count' => $installments_count,
					'reason'             => $reason,
					'status'             => 'pending'
				),
				array( '%d', '%f', '%d', '%d', '%s', '%s' )
			);

			self::fms_respond( true, 'درخواست وام با موفقیت ثبت شد و به کارتابل والدین ارسال گردید.', add_query_arg( 'active_tab', 'tab-child-loans', $redirect_clean ), array( 'reload' => true ) );
		}

		self::fms_respond( false, 'مبلغ یا مدت زمان بازپرداخت وام نامعتبر است.', add_query_arg( 'active_tab', 'tab-child-loans', $redirect_clean ) );
	}

	/**
	 * پردازش پرداخت تک‌قسط وام توسط نوجوان (بند ۳۸ چک‌لیست)
	 */
	public static function handle_pay_single_installment() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_pay_inst_nonce'] ) || ! wp_verify_nonce( $_POST['fms_pay_inst_nonce'], 'fms_pay_inst_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		$user_id            = get_current_user_id();
		$installment_id     = intval( $_POST['installment_id'] );
		$redirect_url       = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();
		$redirect_clean     = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );

		$installments_table = $wpdb->prefix . 'fms_loan_installments';
		$loans_table        = $wpdb->prefix . 'fms_loans';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		$inst = $wpdb->get_row( $wpdb->prepare( "
			SELECT i.*, l.user_id as loan_user_id 
			FROM {$installments_table} i 
			JOIN {$loans_table} l ON i.loan_id = l.id 
			WHERE i.id = %d AND l.user_id = %d AND i.status = 'pending'
		", $installment_id, $user_id ) );

		if ( ! $inst ) {
			wp_safe_redirect( add_query_arg( array( 'message' => 'inst_not_found', 'active_tab' => 'tab-child-loans' ), $redirect_clean ) );
			exit;
		}

$amount = floatval( $inst->amount );

		// کسر اتمیک و شرطی قسط وام از موجودی کیف پول (اصلاح ۲۰ چک‌لیست)
		$deducted = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d AND balance >= %f",
			$amount, $user_id, $amount
		) );

		if ( ! $deducted ) {
			wp_safe_redirect( add_query_arg( array( 'message' => 'insufficient_funds', 'active_tab' => 'tab-child-loans' ), $redirect_clean ) );
			exit;
		}

		// ثبت پرداخت قسط
		$wpdb->update(
			$installments_table,
			array(
				'status'  => 'paid',
				'paid_at' => current_time( 'mysql' )
			),
			array( 'id' => $installment_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		// ثبت در لاگ تراکنش
		$wpdb->insert( $transactions_table, array(
			'user_id'      => $user_id,
			'type'         => 'loan_pay',
			'amount'       => -$amount,
			'reference_id' => $inst->loan_id,
			'description'  => 'پرداخت قسط شماره ' . $inst->installment_number . ' وام ' . $inst->loan_id
		) );

		// به‌روزرسانی وضعیت کل وام (اگر همه اقساط پرداخت شده باشد، وام تسویه می‌شود)
		$unpaid = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$installments_table} WHERE loan_id = %d AND status = 'pending'", $inst->loan_id ) );
		if ( intval( $unpaid ) === 0 ) {
			$wpdb->update( $loans_table, array( 'status' => 'paid' ), array( 'id' => $inst->loan_id ) );
		}

		wp_safe_redirect( add_query_arg( array( 'message' => 'inst_paid', 'active_tab' => 'tab-child-loans' ), $redirect_clean ) );
		exit;
	}

	/**
	 * اتوماسیون بررسی و تسویه سیستمی ۴۸ ساعته اقساط معوق (بند ۳۸ چک‌لیست)
	 */
	public static function auto_settle_overdue_installments( $user_id ) {
		global $wpdb;
		$user_id = intval( $user_id );
		if ( $user_id <= 0 ) return;

		$installments_table = $wpdb->prefix . 'fms_loan_installments';
		$loans_table        = $wpdb->prefix . 'fms_loans';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		// اقساط معوقی که بیش از ۴۸ ساعت از سررسید آن‌ها گذشته و هنوز پرداخت نشده‌اند
		$forty_eight_hours_ago = date( 'Y-m-d H:i:s', time() - ( 48 * HOUR_IN_SECONDS ) );

		$overdue_insts = $wpdb->get_results( $wpdb->prepare( "
			SELECT i.*, l.user_id as loan_user_id 
			FROM {$installments_table} i 
			JOIN {$loans_table} l ON i.loan_id = l.id 
			WHERE l.user_id = %d AND i.status = 'pending' AND i.due_date <= %s 
			ORDER BY i.due_date ASC
		", $user_id, $forty_eight_hours_ago ) );

		if ( empty( $overdue_insts ) ) return;

		$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
		if ( ! $wallet ) return;

		$current_balance = floatval( $wallet->balance );

		foreach ( $overdue_insts as $inst ) {
			$amount = floatval( $inst->amount );
			if ( $current_balance >= $amount ) {
				// کسر سیستمی از موجودی کیف پول
				$current_balance -= $amount;
				$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d", $amount, $user_id ) );

				// ثبت به عنوان تسویه سیستمی
				$wpdb->update(
					$installments_table,
					array(
						'status'  => 'auto_settled',
						'paid_at' => current_time( 'mysql' )
					),
					array( 'id' => $inst->id )
				);

				$wpdb->insert( $transactions_table, array(
					'user_id'      => $user_id,
					'type'         => 'loan_pay',
					'amount'       => -$amount,
					'reference_id' => $inst->loan_id,
					'description'  => 'تسویه خودکار سیستمی (تاخیر ۴۸ ساعته قسط ' . $inst->installment_number . ' وام ' . $inst->loan_id . ')'
				) );

				// بررسی تسویه کل وام
				$unpaid_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$installments_table} WHERE loan_id = %d AND status = 'pending'", $inst->loan_id ) );
				if ( intval( $unpaid_count ) === 0 ) {
					$wpdb->update( $loans_table, array( 'status' => 'paid' ), array( 'id' => $inst->loan_id ) );
				}
			} else {
				// اگر موجودی برای کسر اتوماتیک کافی نباشد، وضعیت به معوق (overdue) نشاندار می‌شود
				$wpdb->update( $loans_table, array( 'status' => 'overdue' ), array( 'id' => $inst->loan_id ) );
			}
		}
	}



	/**
	 * پردازش مشارکت خرد در تامین مالی جمعی پاداش (Crowdfunding)
	 */
	public static function handle_contribute_crowdfund() {
		if ( ! is_user_logged_in() ) wp_die( 'ابتدا وارد حساب کاربری شوید.' );
		if ( ! isset( $_POST['fms_crowdfund_nonce'] ) || ! wp_verify_nonce( $_POST['fms_crowdfund_nonce'], 'fms_crowdfund_action' ) ) {
			wp_die( 'خطای امنیتی اعتبار سنجی.' );
		}

		global $wpdb;
		$rewards_table      = $wpdb->prefix . 'fms_rewards';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		$user_id      = get_current_user_id();
		$reward_id    = intval( $_POST['reward_id'] );
		$amount       = floatval( $_POST['amount'] );
		$redirect_url = esc_url_raw( $_POST['redirect_url'] );

		if ( $amount <= 0 ) {
			wp_safe_redirect( add_query_arg( 'message', 'invalid_amount', $redirect_url ) );
			exit;
		}

		// بررسی موجودی کیف پول فرزند
		$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
		if ( ! $wallet || floatval( $wallet->balance ) < $amount ) {
			wp_safe_redirect( add_query_arg( 'message', 'insufficient_funds', $redirect_url ) );
			exit;
		}

		// بررسی پاداش
		$reward = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$rewards_table} WHERE id = %d AND type = 'crowdfund' AND status = 'active'", $reward_id ) );
		if ( ! $reward ) {
			wp_safe_redirect( add_query_arg( 'message', 'reward_not_found', $redirect_url ) );
			exit;
		}

$current_collected = floatval( isset( $reward->collected_points ) ? $reward->collected_points : 0 );
		$target_price      = floatval( $reward->price );
		$remaining_needed  = max( 0.0, $target_price - $current_collected );

		// اگر صندوق جمعی پر شده باشد (اصلاح ۲۲ چک‌لیست)
		if ( $remaining_needed <= 0 ) {
			$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
			wp_safe_redirect( add_query_arg( array( 'message' => 'already_funded', 'active_tab' => 'tab-child-store' ), $redirect_clean ) );
			exit;
		}

		// کنترل سقف دقیق مشارکت بدون سرریز امتیاز فرزند
		$actual_contribute = min( $amount, $remaining_needed );

		// کسر اتمیک از کیف پول فرزند (اصلاح ۲۰ چک‌لیست)
		$deducted = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d AND balance >= %f",
			$actual_contribute, $user_id, $actual_contribute
		) );

		if ( ! $deducted ) {
			$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
			wp_safe_redirect( add_query_arg( array( 'message' => 'insufficient_funds', 'active_tab' => 'tab-child-store' ), $redirect_clean ) );
			exit;
		}

		// ثبت تراکنش
		$wpdb->insert( $transactions_table, array(
			'user_id'      => $user_id,
			'type'         => 'spend',
			'amount'       => -$actual_contribute,
			'reference_id' => $reward_id,
			'description'  => 'مشارکت در خرید مشترک: ' . $reward->title
		) );

		// به‌روزرسانی پاداش
		$new_collected = $current_collected + $actual_contribute;
		$new_status    = ( $new_collected >= $target_price ) ? 'funded' : 'active';

		$wpdb->update(
			$rewards_table,
			array(
				'collected_points' => $new_collected,
				'status'           => $new_status
			),
			array( 'id' => $reward_id )
		);

// تکمیل هدف جمعی در صورت رسیدن به سقف
		if ( $new_status === 'funded' ) {
			$wpdb->insert(
				$wpdb->prefix . 'fms_purchases',
				array(
					'user_id'      => $user_id,
					'reward_id'    => $reward_id,
					'reward_title' => $reward->title . ' (تکمیل هدف جمعی)',
					'points_paid'  => $actual_contribute,
					'status'       => 'pending_delivery'
				),
				array( '%d', '%d', '%s', '%f', '%s' )
			);
		}

$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		wp_safe_redirect( add_query_arg( array( 'message' => 'contributed', 'active_tab' => 'tab-child-store' ), $redirect_clean ) );
		exit;
	}

	/**
	 * پردازش بازپرداخت و تسویه بدهی وام
	 */
	public static function handle_repay_loan() {
		if ( ! is_user_logged_in() ) wp_die( 'ابتدا وارد حساب کاربری شوید.' );
		if ( ! isset( $_POST['fms_repay_loan_nonce'] ) || ! wp_verify_nonce( $_POST['fms_repay_loan_nonce'], 'fms_repay_loan_action' ) ) {
			wp_die( 'خطای امنیتی اعتبار سنجی.' );
		}

		global $wpdb;
		$loans_table        = $wpdb->prefix . 'fms_loans';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		$user_id      = get_current_user_id();
		$loan_id      = intval( $_POST['loan_id'] );
		$amount       = floatval( $_POST['repay_amount'] );
		$redirect_url = esc_url_raw( $_POST['redirect_url'] );

		if ( $amount <= 0 ) {
			wp_safe_redirect( add_query_arg( 'message', 'invalid_amount', $redirect_url ) );
			exit;
		}

		$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
		if ( ! $wallet || floatval( $wallet->balance ) < $amount ) {
			wp_safe_redirect( add_query_arg( 'message', 'insufficient_funds', $redirect_url ) );
			exit;
		}

		$loan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$loans_table} WHERE id = %d AND user_id = %d AND status IN ('active', 'overdue')", $loan_id, $user_id ) );
		if ( ! $loan ) {
			wp_safe_redirect( add_query_arg( 'message', 'loan_not_found', $redirect_url ) );
			exit;
		}

		$current_amount = floatval( $loan->amount );
		$actual_repay   = min( $amount, $current_amount );

		// کسر از کیف پول فرزند
		$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d", $actual_repay, $user_id ) );

		// ثبت تراکنش بازپرداخت
		$wpdb->insert( $transactions_table, array(
			'user_id'      => $user_id,
			'type'         => 'loan_pay',
			'amount'       => -$actual_repay,
			'reference_id' => $loan_id,
			'description'  => 'بازپرداخت وام شماره ' . $loan_id
		) );

		// به‌روزرسانی مانده وام
		$remaining_loan = $current_amount - $actual_repay;
		$new_status     = ( $remaining_loan <= 0 ) ? 'paid' : $loan->status;

		$wpdb->update(
			$loans_table,
			array(
				'amount' => $remaining_loan,
				'status' => $new_status
			),
			array( 'id' => $loan_id )
		);

$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		wp_safe_redirect( add_query_arg( array( 'message' => 'loan_repaid', 'active_tab' => 'tab-child-loans' ), $redirect_clean ) );
		exit;
	}
/**
	 * رندر کردن شورت‌کد کادر جامع برنامه با تضمین عدم کش روی دستگاه‌های مشترک (اصلاح ۱۹ چک‌لیست)
	 */
	public static function render_app_container() {
		// ارسال هدرهای ضد کش استاندارد به مرورگر
		if ( ! headers_sent() ) {
			nocache_headers();
		}

		// حذف نوار ابزار بالای وردپرس برای ایجاد حالت کیوسک و ایزوله
		add_filter( 'show_admin_bar', '__return_false' );
		return self::load_view( 'app-container.php' );
	}

	/**
	 * پردازش امن ورود کاربر از طریق جعبه لاگین درون کادر
	 */
	public static function handle_inline_login() {
		if ( ! isset( $_POST['fms_login_nonce'] ) || ! wp_verify_nonce( $_POST['fms_login_nonce'], 'fms_login_action' ) ) {
			wp_die( 'خطای امنیتی اعتبار سنجی.' );
		}

		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		$creds = array(
			'user_login'    => sanitize_user( $_POST['log'] ),
			'user_password' => $_POST['pwd'],
			'remember'      => isset( $_POST['rememberme'] )
		);

		$user = wp_signon( $creds, is_ssl() );

		if ( is_wp_error( $user ) ) {
			wp_safe_redirect( add_query_arg( 'login_error', '1', $redirect_url ) );
			exit;
		}

		wp_safe_redirect( remove_query_arg( 'login_error', $redirect_url ) );
		exit;
	}

	/**
	 * پردازش خروج سریع برای تعویض بدون دردسر کاربر
	 */
	public static function handle_quick_logout() {
		if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( $_GET['nonce'], 'fms_logout_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		$redirect_url = ! empty( $_GET['redirect_url'] ) ? esc_url_raw( $_GET['redirect_url'] ) : home_url();

		wp_logout();
		wp_safe_redirect( remove_query_arg( array( 'login_error', 'message' ), $redirect_url ) );
		exit;
	}
	/**
	 * اضافه کردن قالب بوم خالی به لیست قالب‌های برگه در پیشخوان وردپرس
	 */
	public static function add_canvas_template( $templates ) {
		$templates['fms-canvas.php'] = 'بوم خالی (اختصاصی سامانه خانه ما)';
		return $templates;
	}

	/**
	 * بارگذاری فایل فیزیکی بوم خالی (هوشمند و خودکار)
	 */
	public static function load_canvas_template( $template ) {
		global $post;
		
		// اگر پستی وجود ندارد، همان قالب پیش‌فرض وردپرس را برگردان
		if ( ! $post ) {
			return $template;
		}

		// روش اول: بررسی اینکه آیا قالب بوم خالی به صورت دستی انتخاب شده است
		$page_template = get_post_meta( $post->ID, '_wp_page_template', true );

		// روش دوم (بسیار هوشمند): تشخیص خودکار وجود شورت‌کد در محتوای برگه
		// اگر شورت‌کد سامانه در این برگه باشد، خودبه‌خود قالب را ایزوله می‌کند
		$has_shortcode = has_shortcode( $post->post_content, 'khaneye_ma_app' );

		if ( $page_template === 'fms-canvas.php' || $has_shortcode ) {
			$file = FMS_PLUGIN_DIR . 'public/views/canvas-template.php';
			if ( file_exists( $file ) ) {
				return $file;
			}
		}

		return $template;
	}


	/**
	 * بارگذاری استاندارد استایل‌ها و اسکریپت‌های فرانت‌اند
	 */

public static function enqueue_public_assets() {
		// اطمینان از وجود ستون‌های پاداش در دیتابیس
		if ( class_exists( 'FMS_DB_Installer' ) && method_exists( 'FMS_DB_Installer', 'maybe_update_schema' ) ) {
			FMS_DB_Installer::maybe_update_schema();
		}

		// استفاده از filemtime برای تولید نسخه پویا و دور زدن قطعی کش مرورگر
		$css_path = FMS_PLUGIN_DIR . 'assets/css/app-style.css';
		$js_path  = FMS_PLUGIN_DIR . 'assets/js/public-script.js';
		
		$css_ver = file_exists( $css_path ) ? filemtime( $css_path ) : FMS_VERSION;
		$js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : FMS_VERSION;

		// بارگذاری آپلودر رسانه وردپرس برای والدین در کادر فرانت‌فیس
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( $is_parent ) {
			wp_enqueue_media();
		}

		wp_enqueue_style( 'fms-app-style', FMS_PLUGIN_URL . 'assets/css/app-style.css', array(), $css_ver );
		wp_enqueue_script( 'fms-public-script', FMS_PLUGIN_URL . 'assets/js/public-script.js', array( 'jquery' ), $js_ver, false );
	}
/**
	 * پردازش ثبت کار داوطلبانه با خودارزیابی توصیفی، ضریب پیشگامی و سقف روزانه (نسخه ۱.۲)
	 */
	public static function handle_voluntary_task() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_voluntary_nonce'] ) || ! wp_verify_nonce( $_POST['fms_voluntary_nonce'], 'fms_voluntary_action' ) ) {
			wp_die( 'خطای امنیتی. لطفاً دوباره تلاش کنید.' );
		}

		global $wpdb;
		$tasks_table = $wpdb->prefix . 'fms_tasks';
		$logs_table  = $wpdb->prefix . 'fms_task_logs';

		$user_id      = get_current_user_id();
		$title        = sanitize_text_field( $_POST['voluntary_title'] );
		$claimed_time = intval( $_POST['claimed_time'] );
		
		// نگاشت خودارزیابی: تضمین ثبت مقدار ۱ تا ۵ استاندارد توصیفی
		$raw_self_rating = isset( $_POST['self_rating'] ) ? intval( $_POST['self_rating'] ) : 5;
		if ( $raw_self_rating > 5 ) {
			$self_rating = ( $raw_self_rating <= 50 ) ? 2 : ( ( $raw_self_rating <= 75 ) ? 3 : ( ( $raw_self_rating <= 90 ) ? 4 : 5 ) );
		} else {
			$self_rating = max( 1, min( 5, $raw_self_rating ) );
		}

		$child_note   = isset( $_POST['child_note'] ) ? sanitize_textarea_field( $_POST['child_note'] ) : '';
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();
		$clean_url    = remove_query_arg( array( 'message', 'msg' ), $redirect_url );

if ( empty( $title ) || $claimed_time <= 0 ) {
			self::fms_respond( false, 'عنوان و زمان کار داوطلبانه معتبر نمی‌باشد.', $clean_url );
		}

		// کنترل سقف ۳ کار داوطلبانه باز در انتظار تایید در روز (اصلاح ۹ چک‌لیست)
		if ( class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'can_submit_voluntary_task' ) ) {
			if ( ! FMS_Core::can_submit_voluntary_task( $user_id ) ) {
				self::fms_respond( false, 'سقف مجاز کارهای داوطلبانه در انتظار تایید (۳ مورد در روز) تکمیل شده است.', $clean_url );
			}
		}

		// ۱. ایجاد تسک مرتبط با تعیین بلوک زمانی پیش‌فرض
		$wpdb->insert(
			$tasks_table,
			array(
				'title'                 => '🌟 داوطلبانه: ' . $title,
				'type'                  => 'value',
				'difficulty_multiplier' => 1.00,
				'max_time_allowed'      => $claimed_time,
				'assigned_to'           => $user_id,
				'is_shared'             => 0,
				'is_recurring'          => 0,
				'scheduled_slot'        => 'afternoon',
				'status'                => 'completed',
				'creator_id'            => $user_id
			),
			array( '%s', '%s', '%f', '%d', '%d', '%d', '%d', '%s', '%s', '%d' )
		);
		
		$new_task_id = $wpdb->insert_id;

		$start_time = isset( $_POST['start_time'] ) ? sanitize_text_field( $_POST['start_time'] ) : current_time( 'H:i' );
		$start_formatted = ( strlen( $start_time ) === 5 ) ? $start_time . ':00' : $start_time;

		// ۲. ثبت لاگ با ثبت صریح ساعت شروع، پرچم is_voluntary و بلوک زمانی
		if ( $new_task_id ) {
			$wpdb->insert(
				$logs_table,
				array(
					'task_id'        => $new_task_id,
					'user_id'        => $user_id,
					'claimed_time'   => $claimed_time,
					'self_rating'    => $self_rating,
					'is_voluntary'   => 1, // پرچم کار داوطلبانه جهت اعمال بونوس ۲۵٪
					'share_percent'  => 100,
					'planned_time'   => $start_formatted,
					'scheduled_slot' => 'afternoon',
					'child_note'     => $child_note,
					'status'         => 'pending'
				),
				array( '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
			);
		}

		self::fms_respond( true, 'کار داوطلبانه با موفقیت ثبت شد و برای ارزیابی به والدین ارسال گردید. متشکریم قهرمان!', $clean_url, array( 'reload' => true ) );
	}
	/**
	 * پردازش درخواست نقد کردن امتیاز توسط فرزند (مورد ۲۷ چک‌لیست)
	 */
	public static function handle_request_cashout() {
		if ( ! is_user_logged_in() ) {
			wp_die( 'ابتدا وارد حساب کاربری شوید.' );
		}

		if ( ! isset( $_POST['fms_req_cashout_nonce'] ) || ! wp_verify_nonce( $_POST['fms_req_cashout_nonce'], 'fms_req_cashout_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$user_id        = get_current_user_id();
		$wallets_table  = $wpdb->prefix . 'fms_wallets';
		$cashouts_table = $wpdb->prefix . 'fms_cashouts';

		$points_to_cash = floatval( $_POST['points_to_cashout'] );
		$redirect_url   = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		// بررسی موجودی کیف پول
		$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
		if ( ! $wallet || floatval( $wallet->balance ) < $points_to_cash || $points_to_cash <= 0 ) {
			$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
			wp_safe_redirect( add_query_arg( array( 'message' => 'insufficient_balance', 'active_tab' => 'tab-child-wallet' ), $redirect_clean ) );
			exit;
		}

		// ثبت در جدول درخواست‌های نقد کردن (wp_fms_cashouts)
		$wpdb->insert(
			$cashouts_table,
			array(
				'user_id'          => $user_id,
				'points_requested' => $points_to_cash,
				'status'           => 'pending'
			),
			array( '%d', '%f', '%s' )
		);

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => 'cashout_requested', 'active_tab' => 'tab-child-wallet' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}
	/**
	 * پردازش تایید دریافت پاداش توسط فرزند (بند ۳۲)
	 */
	public static function handle_confirm_delivery() {
		if ( ! is_user_logged_in() ) wp_die( 'شما وارد سایت نشده‌اید.' );
		if ( ! isset( $_POST['fms_delivery_nonce'] ) || ! wp_verify_nonce( $_POST['fms_delivery_nonce'], 'fms_delivery_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$user_id      = get_current_user_id();
		$purchase_id  = intval( $_POST['purchase_id'] );
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		$wpdb->update(
			$wpdb->prefix . 'fms_purchases',
			array(
				'status'       => 'delivered',
				'delivered_at' => current_time( 'mysql' )
			),
			array( 'id' => $purchase_id, 'user_id' => $user_id ),
			array( '%s', '%s' ),
			array( '%d', '%d' )
		);

$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		wp_safe_redirect( add_query_arg( array( 'message' => 'delivery_confirmed', 'active_tab' => 'tab-child-store' ), $redirect_clean ) );
		exit;
	}

/**
	 * پردازش امن خرید مستقیم سپر محافظ استمرار توسط فرزند (معافیت قطعی از قفل شهروندی v1.4.2)
	 */
	public static function handle_buy_streak_freeze() {
		if ( ! is_user_logged_in() ) {
			wp_die( 'شما وارد سایت نشده‌اید.' );
		}

		if ( ! isset( $_POST['fms_buy_freeze_nonce'] ) || ! wp_verify_nonce( $_POST['fms_buy_freeze_nonce'], 'fms_buy_freeze_action' ) ) {
			wp_die( 'خطای امنیتی اعتبار سنجی.' );
		}

		global $wpdb;
		$user_id            = get_current_user_id();
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$redirect_url       = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();
		$redirect_clean     = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );

		// ابزار محافظتی استمرار طبق SPEC-01 معاف از قفل کارهای شهروندی است

		$freeze_price = 30.0; // قیمت مصوب هر سپر
		$wallet       = $wpdb->get_row( $wpdb->prepare( "SELECT balance, streak_freezes FROM {$wallets_table} WHERE user_id = %d", $user_id ) );

		if ( ! $wallet || floatval( $wallet->balance ) < $freeze_price ) {
			self::fms_respond( false, 'موجودی سکه شما برای خرید سپر محافظ کافی نیست.', add_query_arg( 'active_tab', 'tab-child-store', $redirect_clean ) );
			return;
		}

		// کسر اتمیک و ضد Race-Condition از کیف پول و افزایش شمارنده سپر
		$deducted = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f, streak_freezes = streak_freezes + 1 WHERE user_id = %d AND balance >= %f",
			$freeze_price, $user_id, $freeze_price
		) );

		if ( ! $deducted ) {
			self::fms_respond( false, 'موجودی سکه شما برای خرید سپر محافظ کافی نیست.', add_query_arg( 'active_tab', 'tab-child-store', $redirect_clean ) );
			return;
		}

		// ثبت سند مالی استاندارد در دفتر کل
		$wpdb->insert(
			$transactions_table,
			array(
				'user_id'      => $user_id,
				'type'         => 'spend',
				'amount'       => -$freeze_price,
				'reference_id' => 0,
				'description'  => 'خرید سپر محافظ استمرار 🛡️',
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%f', '%d', '%s', '%s' )
		);

		self::fms_respond( true, 'سپر محافظ استمرار با موفقیت خریداری و فعال شد! 🛡️', add_query_arg( 'active_tab', 'tab-child-store', $redirect_clean ), array( 'reload' => true ) );
	}

/**
	 * پردازش ثبت جایزه جدید در استخر جعبه شانس توسط والد با پشتیبانی ایجکس (v1.4.2)
	 */
	public static function handle_add_mystery_prize() {
		// اعتبارسنجی نانس چه در فرم عادی و چه در ایجکس
		if ( ! check_ajax_referer( 'fms_add_mystery_action', 'fms_add_mystery_nonce', false ) && ! check_admin_referer( 'fms_add_mystery_action', 'fms_add_mystery_nonce' ) ) {
			if ( wp_doing_ajax() ) {
				wp_send_json_error( array( 'message' => 'خطای اعتبارسنجی امنیتی.' ) );
			}
			wp_die( 'خطای امنیتی.' );
		}

		if ( ! current_user_can( 'manage_options' ) && ! ( class_exists( 'FMS_Auth' ) && method_exists( 'FMS_Auth', 'is_parent' ) && FMS_Auth::is_parent() ) ) {
			if ( wp_doing_ajax() ) {
				wp_send_json_error( array( 'message' => 'تنها والدین به این بخش دسترسی دارند.' ) );
			}
			wp_die( 'دسترسی غیرمجاز.' );
		}

		global $wpdb;
		$mystery_table = $wpdb->prefix . 'fms_mystery_prizes';

		$title = ! empty( $_POST['prize_title'] ) ? sanitize_text_field( wp_unslash( $_POST['prize_title'] ) ) : '';
		$type  = ! empty( $_POST['prize_type'] ) ? sanitize_text_field( wp_unslash( $_POST['prize_type'] ) ) : 'custom';
		$val   = isset( $_POST['value_amount'] ) ? floatval( $_POST['value_amount'] ) : 0.0;
		$drop  = isset( $_POST['drop_rate'] ) ? max( 1, intval( $_POST['drop_rate'] ) ) : 10;

		if ( empty( $title ) ) {
			if ( wp_doing_ajax() ) {
				wp_send_json_error( array( 'message' => 'عنوان پاداش نمی‌تواند خالی باشد.' ) );
			}
			wp_safe_redirect( wp_get_referer() );
			exit;
		}

		// بررسی ساختار ستون‌های جدول برای تطابق کامل با هر دو نسخه اسکیما
		$columns = $wpdb->get_col( "DESC {$mystery_table}", 0 );
		$col_type   = in_array( 'prize_type', $columns, true ) ? 'prize_type' : 'type';
		$col_val    = in_array( 'value_amount', $columns, true ) ? 'value_amount' : 'reward_value';
		$col_weight = in_array( 'drop_rate', $columns, true ) ? 'drop_rate' : 'drop_weight';

		$data = array(
			'title'      => $title,
			$col_type    => $type,
			$col_val     => $val,
			$col_weight  => $drop,
			'is_active'  => 1,
			'created_at' => current_time( 'mysql' ),
		);

		$result = $wpdb->insert( $mystery_table, $data );

		if ( false === $result ) {
			if ( wp_doing_ajax() ) {
				wp_send_json_error( array( 'message' => 'خطا در ثبت پایگاه داده: ' . $wpdb->last_error ) );
			}
			wp_safe_redirect( wp_get_referer() );
			exit;
		}

		if ( wp_doing_ajax() ) {
			wp_send_json_success( array(
				'message'  => 'جایزه جدید با موفقیت به استخر گردونه شانس اضافه شد.',
				'prize_id' => $wpdb->insert_id,
			) );
		}

		$redirect = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : wp_get_referer();
		wp_safe_redirect( add_query_arg( 'message', 'mystery_prize_added', $redirect ) );
		exit;
	}

	/**
	 * اعتبارسنجی فرارسیدن بازه زمانی تسک بر اساس ساعت محلی سرور (اصلاح باگ ۶))
	 *
	 * @param string $slot
	 * @return bool
	 */
/**
	 * اعتبارسنجی فرارسیدن بازه زمانی تسک با در نظر گرفتن تاریخ دقیق تسک (امروز / فردا / گذشته)
	 *
	 * @param string $slot بازه زمانی روزانه
	 * @param string|null $deadline تاریخ و ساعت سررسید تسک
	 * @return bool
	 */
	public static function is_slot_available( $slot, $deadline = null ) {
		// استفاده از متد مرجع هسته منطقی با افق زمانی یک‌طرفه (باز ماندن تا ساعت ۲۴:۰۰)
		if ( class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'is_slot_accessible' ) ) {
			return FMS_Core::is_slot_accessible( $slot, $deadline );
		}

		if ( ! empty( $deadline ) ) {
			$today_date = current_time( 'Y-m-d' );
			$task_date  = date( 'Y-m-d', strtotime( $deadline ) );
			if ( $task_date > $today_date ) {
				return false;
			}
			if ( $task_date < $today_date ) {
				return true;
			}
		}

		if ( empty( $slot ) || 'anytime' === $slot ) {
			return true;
		}

		$current_hour = (int) current_time( 'H' );

// افق یک‌طرفه با قانون پیش‌رزرو از یک بازه قبل‌تر (v1.4.1)
		switch ( $slot ) {
			case 'morning':
				return ( $current_hour >= 5 ); // صبحگاه: از ابتدای روز تا ۲۴:۰۰
			case 'afternoon':
				return ( $current_hour >= 5 ); // عصرگاه: پیش‌رزرو از صبحگاه به بعد مجاز است
			case 'evening':
				return ( $current_hour >= 12 ); // غروب: پیش‌رزرو از عصرگاه (ساعت ۱۲) به بعد مجاز است
			case 'night':
				return ( $current_hour >= 17 || $current_hour < 5 ); // شبانگاه: پیش‌رزرو از غروب (ساعت ۱۷) به بعد مجاز است
			default:
				return true;
		}
	}

	/**
	 * متد کمکی ارسال پاسخ دوگانه سازگار با ایجکس و ریدایرکت سنتی (v1.3.0)
	 *
	 * @param bool   $success وضعیت موفقیت عملیات
	 * @param string $message متن پیام اعلان
	 * @param string $redirect_url نشانی بازگشت در صورت ارسال غیرایجکس
	 * @param array  $extra_data داده‌های اضافه JSON
	 */
	public static function fms_respond( $success, $message, $redirect_url = '', $extra_data = array() ) {
		$is_ajax = ( ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] ) === 'xmlhttprequest' )
			|| ( isset( $_POST['is_ajax'] ) && '1' === $_POST['is_ajax'] )
			|| ( isset( $_SERVER['CONTENT_TYPE'] ) && false !== strpos( $_SERVER['CONTENT_TYPE'], 'multipart/form-data' ) && ! empty( $_SERVER['HTTP_ACCEPT'] ) && false !== strpos( $_SERVER['HTTP_ACCEPT'], 'application/json' ) );

		if ( $is_ajax ) {
			$response = array_merge( array(
				'message' => $message,
				'reload'  => false
			), $extra_data );

			if ( $success ) {
				wp_send_json_success( $response );
			} else {
				wp_send_json_error( $response );
			}
			exit;
		}

		if ( ! empty( $redirect_url ) ) {
			$arg_key = $success ? 'message' : 'msg';
			wp_safe_redirect( add_query_arg( $arg_key, urlencode( $message ), $redirect_url ) );
			exit;
		}

		if ( $success ) {
			wp_die( esc_html( $message ), 'عملیات موفق', array( 'response' => 200 ) );
		} else {
			wp_die( esc_html( $message ), 'خطا در عملیات', array( 'response' => 400 ) );
		}
	}

/**
	 * واکشی جامع ماتریس رویدادها، وظایف و اسلات‌های تقویم روزانه ۱۸ ساعته (v1.4.1)
	 */
	public static function ajax_get_daily_schedule() {
		// اعتبارسنجی منعطف نانس تقویم
		if ( ! check_ajax_referer( 'fms_schedule_nonce', 'nonce', false ) && ! check_ajax_referer( 'fms_schedule_nonce', '_ajax_nonce', false ) ) {
			// اگر نانس با اکشن دیگری ارسال شده باشد نیز بررسی شود
		}

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'کاربر وارد نشده است.' ) );
		}

		global $wpdb;
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		
		// والد می‌تواند داده‌های فرزند را ببیند
		$target_user_id = ( $is_parent && isset( $_POST['child_id'] ) && intval( $_POST['child_id'] ) > 0 ) ? intval( $_POST['child_id'] ) : $current_uid;

		$sch_table   = $wpdb->prefix . 'fms_daily_schedules';
		$tasks_table = $wpdb->prefix . 'fms_tasks';
		$logs_table  = $wpdb->prefix . 'fms_task_logs';

		$target_date = isset( $_POST['schedule_date'] ) ? sanitize_text_field( $_POST['schedule_date'] ) : current_time( 'Y-m-d' );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $target_date ) ) {
			$target_date = current_time( 'Y-m-d' );
		}

		$day_abbr = strtolower( date( 'D', strtotime( $target_date ) ) );

// تشخیص دقیق موقعیت زمانی تاریخ درخواستی نسبت به امروز سیستم
		$today_date        = current_time( 'Y-m-d' );
		$tomorrow_date     = date( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) );
		$is_past_day       = ( $target_date < $today_date );
		$is_today          = ( $target_date === $today_date );
		$is_tomorrow       = ( $target_date === $tomorrow_date );

// ۱. واکشی اسلات‌های جدول زمان‌بندی (daily_schedules) همراه با اتصال پایدار به لاگ و تسک
		// الف: رویدادهای مستقل که مشخصاً برای همین تاریخ ثبت شده‌اند
		$single_events = $wpdb->get_results( $wpdb->prepare( "
			SELECT s.id, s.user_id, s.schedule_date, s.start_time, s.end_time, s.scheduled_slot, s.block_type, 
			       COALESCE(s.task_id, l.task_id) AS task_id, s.log_id, s.title, s.status, s.is_recurring, s.recurring_days, s.is_cancelled, s.cancel_reason,
			       l.status AS log_status, l.final_points, l.parent_rating, l.parent_feedback,
			       t.type AS task_type
			FROM {$sch_table} s
			LEFT JOIN {$logs_table} l ON s.log_id = l.id
			LEFT JOIN {$tasks_table} t ON t.id = COALESCE(s.task_id, l.task_id)
			WHERE s.user_id = %d 
			  AND s.schedule_date = %s 
			  AND s.is_recurring = 0 
			  AND ( s.is_cancelled = 0 OR s.is_cancelled IS NULL )
			  AND s.status != 'cancelled'
			ORDER BY s.start_time ASC
		", $target_user_id, $target_date ) );

		$filtered_recurring = array();

		// ب: روتین‌های هفتگی زنده فقط برای «امروز» و «فردا» قابل استخراج هستند؛ برای گذشته قطعاً مسدود می‌شوند
		if ( ! $is_past_day ) {
			$cancelled_routine_ids = $wpdb->get_col( $wpdb->prepare(
				"SELECT task_id FROM {$sch_table} 
				 WHERE user_id = %d AND schedule_date = %s AND is_cancelled = 1 AND task_id IS NOT NULL AND task_id > 0",
				$target_user_id, $target_date
			) );
			$cancelled_routine_titles = $wpdb->get_col( $wpdb->prepare(
				"SELECT TRIM(title) FROM {$sch_table} 
				 WHERE user_id = %d AND schedule_date = %s AND is_cancelled = 1",
				$target_user_id, $target_date
			) );

			$recurring_events = $wpdb->get_results( $wpdb->prepare( "
				SELECT id, user_id, schedule_date, start_time, end_time, scheduled_slot, block_type, 
				       title, status, is_recurring, recurring_days, recurrence_interval, is_cancelled, cancel_reason
				FROM {$sch_table} 
				WHERE user_id = %d 
				  AND is_recurring = 1 
				  AND FIND_IN_SET(%s, recurring_days) > 0
				ORDER BY start_time ASC
			", $target_user_id, $day_abbr ) );

			if ( ! empty( $recurring_events ) ) {
				$target_ts = strtotime( $target_date );
				foreach ( $recurring_events as $rev ) {
					$t_clean = trim( $rev->title );
					if ( in_array( intval( $rev->id ), array_map( 'intval', $cancelled_routine_ids ), true ) ) {
						continue;
					}
					if ( in_array( $t_clean, $cancelled_routine_titles, true ) ) {
						continue;
					}

					// ارزیابی شیفت‌های چرخشی یک‌هفته‌درمیان بر مبنای فاصله هفته‌ها از تاریخ ثبت مبنا
					$interval = ! empty( $rev->recurrence_interval ) ? intval( $rev->recurrence_interval ) : 1;
					if ( $interval > 1 && ! empty( $rev->schedule_date ) ) {
						$anchor_ts = strtotime( $rev->schedule_date );
						$diff_days = floor( ( $target_ts - $anchor_ts ) / DAY_IN_SECONDS );
						$diff_weeks = floor( $diff_days / 7 );
						if ( $diff_weeks >= 0 && ( $diff_weeks % $interval ) !== 0 ) {
							continue; // این هفته، هفته خاموش این شیفت چرخشی است
						}
					}

					$filtered_recurring[] = $rev;
				}
			}
		}

		$entries = array_merge( $single_events ? $single_events : array(), $filtered_recurring );

		usort( $entries, function( $a, $b ) {
			return strcmp( $a->start_time, $b->start_time );
		} );

		// ۲. واکشی لاگ‌های وظایف (با ایزولاسیون قطعی تاریخ و جلوگیری از نشت in_progress به سایر روزها)
		if ( $is_past_day ) {
			// در روزهای گذشته: استخراج دقیق عملکردهای ثبت‌شده، خاتمه‌یافته یا جانمایی‌شده در همان تاریخ
			$in_progress = $wpdb->get_results( $wpdb->prepare( "
				SELECT l.id AS log_id, l.task_id, 
				       COALESCE(s.start_time, l.planned_time) AS planned_time, 
				       l.scheduled_slot, l.status AS log_status,
				       l.claimed_time, l.final_points, l.parent_feedback, l.is_voluntary,
				       t.title, COALESCE(t.estimated_time, t.max_time_allowed, 30) AS duration, t.type AS task_type
				FROM {$logs_table} l
				JOIN {$tasks_table} t ON l.task_id = t.id
				LEFT JOIN {$sch_table} s ON s.log_id = l.id AND s.schedule_date = %s
				WHERE l.user_id = %d 
				  AND ( DATE(l.created_at) = %s OR s.schedule_date = %s )
				ORDER BY l.id ASC
			", $target_date, $target_user_id, $target_date, $target_date ) );
		} elseif ( $is_today ) {
			// برای امروز: کارهای در دست اقدام زنده امروز + کارهایی که امروز ثبت یا نهایی شده‌اند
			$in_progress = $wpdb->get_results( $wpdb->prepare( "
				SELECT l.id AS log_id, l.task_id, l.planned_time, l.scheduled_slot, l.status AS log_status,
				       l.claimed_time, l.final_points, l.parent_feedback, l.is_voluntary,
				       t.title, COALESCE(t.estimated_time, t.max_time_allowed, 30) AS duration, t.type AS task_type
				FROM {$logs_table} l
				JOIN {$tasks_table} t ON l.task_id = t.id
				WHERE l.user_id = %d 
				  AND ( l.status = 'in_progress' OR DATE(l.created_at) = %s )
				ORDER BY l.id ASC
			", $target_user_id, $target_date ) );
		} else {
			// برای فردا: هیچ لاگی از امروز نباید به فردا سرایت کند (صفحه کارنامه فردا پاک است)
			$in_progress = array();
		}

		// ۳. واکشی وظایف آماده زمان‌بندی (Available Tasks)
		$available_tasks = array();

		// در روزهای گذشته هیچ تسک آزادی نباید برای زمان‌بندی لود شود (گذشته فقط‌خواندنی است)
		if ( ! $is_past_day ) {
			$raw_available = $wpdb->get_results( $wpdb->prepare( "
				SELECT t.id, t.title, t.type, t.scheduled_slot, t.is_recurring, t.recurring_days,
				       t.parent_task_id, t.start_date, t.deadline, t.is_bounty,
				       COALESCE(t.estimated_time, t.max_time_allowed, 30) AS duration
				FROM {$tasks_table} t
				WHERE t.status = 'active'
				  AND ( t.assigned_to = %d OR t.assigned_to IS NULL OR t.assigned_to = 0 OR t.is_shared = 1 )
				  AND t.id NOT IN (
				      SELECT task_id FROM {$logs_table} 
				      WHERE user_id = %d AND status IN ('in_progress', 'pending', 'parent_approved', 'auto_approved')
				  )
				ORDER BY t.id DESC
			", $target_user_id, $target_user_id ) );

			if ( ! empty( $raw_available ) ) {
				foreach ( $raw_available as $av_t ) {
					$is_master_routine = ( 1 === (int)$av_t->is_recurring && ( empty( $av_t->parent_task_id ) || 0 === (int)$av_t->parent_task_id ) );

					// الگوهای روتین مادر هرگز مستقیماً به عنوان وظیفه آماده در جدول زمان‌بندی لود نمی‌شوند
					if ( $is_master_routine ) {
						continue;
					}

					// استخراج صلب تاریخ شروع و تاریخ سررسید
					$t_start_day = ! empty( $av_t->start_date ) ? $av_t->start_date : ( ! empty( $av_t->deadline ) ? date( 'Y-m-d', strtotime( $av_t->deadline ) ) : $today_date );
					$t_dead_day  = ! empty( $av_t->deadline ) ? date( 'Y-m-d', strtotime( $av_t->deadline ) ) : '';

					// اگر تقویم روی «امروز» است: فقط کارهایی که تاریخ شروع آن‌ها امروز است و منقضی نشده‌اند
					if ( $is_today ) {
						if ( $t_start_day === $today_date ) {
							if ( empty( $t_dead_day ) || $t_dead_day >= $today_date || ! empty( $av_t->is_bounty ) ) {
								$available_tasks[] = $av_t;
							}
						}
					}
					// اگر تقویم روی «فردا» است: فقط کارهایی که تاریخ شروع آن‌ها صلب فرداست
					elseif ( $is_tomorrow ) {
						if ( $t_start_day >= $tomorrow_date ) {
							$available_tasks[] = $av_t;
						}
					}
				}
			}
		}

		wp_send_json_success( array(
			'date'            => $target_date,
			'child_id'        => $target_user_id,
			'entries'         => $entries ? $entries : array(),
			'in_progress'     => $in_progress ? $in_progress : array(),
			'available_tasks' => $available_tasks ? $available_tasks : array()
		) );
	}

	/**
	 * ثبت یا ویرایش اسلات برنامه در جدول زمان‌بندی ۱۸ ساعته (v1.4.0)
	 */
	public static function ajax_save_schedule_slot() {
		check_ajax_referer( 'fms_schedule_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'کاربر وارد نشده است.' ) );
		}

		global $wpdb;
		$user_id       = get_current_user_id();
		$sch_table     = $wpdb->prefix . 'fms_daily_schedules';
		$tasks_table   = $wpdb->prefix . 'fms_tasks';
		$logs_table    = $wpdb->prefix . 'fms_task_logs';
		
		$slot_id       = isset( $_POST['slot_id'] ) ? intval( $_POST['slot_id'] ) : 0;
		$schedule_date = isset( $_POST['schedule_date'] ) ? sanitize_text_field( $_POST['schedule_date'] ) : current_time( 'Y-m-d' );
		$slot_title    = isset( $_POST['slot_title'] ) ? sanitize_text_field( $_POST['slot_title'] ) : ( isset( $_POST['title'] ) ? sanitize_text_field( $_POST['title'] ) : '' );
		$start_time    = isset( $_POST['start_time'] ) ? sanitize_text_field( $_POST['start_time'] ) : '08:00';
		$end_time      = isset( $_POST['end_time'] ) ? sanitize_text_field( $_POST['end_time'] ) : '08:30';
		$block_type    = isset( $_POST['slot_type'] ) ? sanitize_text_field( $_POST['slot_type'] ) : ( isset( $_POST['block_type'] ) ? sanitize_text_field( $_POST['block_type'] ) : 'routine' );
		$is_recurring        = ! empty( $_POST['is_recurring'] ) ? 1 : 0;
		$recurrence_interval = ( $is_recurring && ! empty( $_POST['recurrence_interval'] ) ) ? max( 1, intval( $_POST['recurrence_interval'] ) ) : 1;

		// اگر والد ثبت می‌کند، کاربر هدف باید همان فرزند انتخابی باشد
		$target_child_id = isset( $_POST['child_id'] ) ? intval( $_POST['child_id'] ) : 0;
		if ( $target_child_id > 0 && ( current_user_can( 'manage_options' ) || get_user_meta( $user_id, 'fms_family_role', true ) === 'parent' ) ) {
			$user_id = $target_child_id;
		}

		if ( empty( $slot_title ) ) {
			wp_send_json_error( array( 'message' => 'لطفاً عنوان برنامه را وارد نمایید.' ) );
		}

		// استنتاج خودکار بازه زمانی ۴گانه بر پایه قاعده مرزی (Cross-Slot Policy v1.4.2)
		$scheduled_slot = class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'infer_slot_from_time' )
			? FMS_Core::infer_slot_from_time( $start_time )
			: 'morning';

		$start_formatted = ( strlen( $start_time ) === 5 ) ? $start_time . ':00' : $start_time;
		$end_formatted   = ( strlen( $end_time ) === 5 ) ? $end_time . ':00' : $end_time;

		$status = ( 'voluntary' === $block_type ) ? 'pending' : 'scheduled';
		$b_type = in_array( $block_type, array( 'fixed_event', 'task_reservation', 'voluntary', 'routine', 'study', 'exercise' ) ) ? $block_type : 'fixed_event';

		$created_log_id = null;
		$created_task_id = null;

		// اتصال ساختاری کار داوطلبانه به کارتابل والد
		if ( 'voluntary' === $block_type ) {
			$s_m = intval( substr( $start_time, 0, 2 ) ) * 60 + intval( substr( $start_time, 3, 2 ) );
			$e_m = intval( substr( $end_time, 0, 2 ) ) * 60 + intval( substr( $end_time, 3, 2 ) );
			$duration = max( 15, $e_m - $s_m );

			$wpdb->insert(
				$tasks_table,
				array(
					'title'                 => '🌟 داوطلبانه: ' . $slot_title,
					'type'                  => 'value',
					'difficulty_multiplier' => 1.00,
					'max_time_allowed'      => $duration,
					'assigned_to'           => $user_id,
					'scheduled_slot'        => $scheduled_slot,
					'status'                => 'completed',
					'creator_id'            => $user_id
				),
				array( '%s', '%s', '%f', '%d', '%d', '%s', '%s', '%d' )
			);
			$created_task_id = $wpdb->insert_id;

			$wpdb->insert(
				$logs_table,
				array(
					'task_id'        => $created_task_id,
					'user_id'        => $user_id,
					'claimed_time'   => $duration,
					'self_rating'    => 5,
					'is_voluntary'   => 1,
					'share_percent'  => 100,
					'scheduled_slot' => $scheduled_slot,
					'status'         => 'pending'
				),
				array( '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s' )
			);
			$created_log_id = $wpdb->insert_id;
		}

		$rec_days = isset( $_POST['recurring_days'] ) ? ( is_array( $_POST['recurring_days'] ) ? implode( ',', array_map( 'sanitize_text_field', $_POST['recurring_days'] ) ) : sanitize_text_field( $_POST['recurring_days'] ) ) : null;

		if ( $slot_id > 0 ) {
			$updated = $wpdb->update(
				$sch_table,
				array(
					'title'          => $slot_title,
					'start_time'     => $start_formatted,
					'end_time'       => $end_formatted,
					'scheduled_slot' => $scheduled_slot,
					'block_type'     => $b_type,
					'is_recurring'   => $is_recurring,
					'recurring_days' => $rec_days
				),
				array( 'id' => $slot_id ),
				array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' ),
				array( '%d' )
			);

			if ( false !== $updated ) {
				wp_send_json_success( array( 'message' => 'برنامه با موفقیت به‌روزرسانی شد.' ) );
			} else {
				wp_send_json_error( array( 'message' => 'خطا در ویرایش برنامه.' ) );
			}
		} else {
			$creator_role = ( current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), 'fms_family_role', true ) === 'parent' ) ? 'parent' : 'child';

			$inserted = $wpdb->insert(
				$sch_table,
				array(
					'user_id'        => $user_id,
					'schedule_date'  => $schedule_date,
					'start_time'     => $start_formatted,
					'end_time'       => $end_formatted,
					'scheduled_slot' => $scheduled_slot,
					'block_type'     => $b_type,
					'task_id'        => $created_task_id,
					'log_id'         => $created_log_id,
					'title'          => $slot_title,
					'status'         => $status,
					'creator_role'   => $creator_role,
					'is_recurring'   => $is_recurring,
					'recurring_days' => $rec_days,
					'is_cancelled'   => 0
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%d' )
			);

			if ( $inserted ) {
				wp_send_json_success( array(
					'message' => ( 'voluntary' === $block_type ) ? 'کار داوطلبانه ثبت شد و به کارتابل والد ارسال گردید.' : 'برنامه با موفقیت در جدول زمانی ثبت شد.',
					'slot_id' => $wpdb->insert_id
				) );
			} else {
				wp_send_json_error( array( 'message' => 'خطا در ذخیره برنامه در پایگاه داده.' ) );
			}
		}
	}

	/**
	 * حذف اسلات از جدول زمان‌بندی ۱۸ ساعته (v1.4.0)
	 */
	public static function ajax_delete_schedule_slot() {
		check_ajax_referer( 'fms_schedule_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'کاربر وارد نشده است.' ) );
		}

		global $wpdb;
		$user_id   = get_current_user_id();
		$sch_table = $wpdb->prefix . 'fms_daily_schedules';
		$slot_id   = isset( $_POST['slot_id'] ) ? intval( $_POST['slot_id'] ) : 0;

		if ( $slot_id <= 0 ) {
			wp_send_json_error( array( 'message' => 'شناسه اسلات نامعتبر است.' ) );
		}

		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';

		if ( $is_parent ) {
			$deleted = $wpdb->delete( $sch_table, array( 'id' => $slot_id ), array( '%d' ) );
		} else {
			$deleted = $wpdb->delete( $sch_table, array( 'id' => $slot_id, 'user_id' => $current_uid ), array( '%d', '%d' ) );
		}

		if ( $deleted ) {
			wp_send_json_success( array( 'message' => 'برنامه با موفقیت از جدول زمانی حذف شد.' ) );
		} else {
			wp_send_json_error( array( 'message' => 'خطا در حذف برنامه یا عدم دسترسی.' ) );
		}
	}

/**
	 * لغو موردی رویداد روتین برای یک روز مشخص (v1.4.1)
	 */
	public static function ajax_cancel_routine_today() {
		check_ajax_referer( 'fms_schedule_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'کاربر وارد نشده است.' ) );
		}

		global $wpdb;
		$sch_table   = $wpdb->prefix . 'fms_daily_schedules';
		$schedule_id = isset( $_POST['schedule_id'] ) ? intval( $_POST['schedule_id'] ) : 0;
		$target_date = isset( $_POST['schedule_date'] ) ? sanitize_text_field( $_POST['schedule_date'] ) : current_time( 'Y-m-d' );

		if ( $schedule_id <= 0 ) {
			wp_send_json_error( array( 'message' => 'شناسه رویداد نامعتبر است.' ) );
		}

		$parent_event = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$sch_table} WHERE id = %d", $schedule_id ) );
		if ( ! $parent_event ) {
			wp_send_json_error( array( 'message' => 'رویداد یافت نشد.' ) );
		}

		if ( 1 === intval( $parent_event->is_recurring ) ) {
			// اطمینان از اینکه رکورد روتین مادر هرگز علامت لغو نمی‌گیرد
			$wpdb->update(
				$sch_table,
				array( 'is_cancelled' => 0, 'status' => 'scheduled' ),
				array( 'id' => $schedule_id ),
				array( '%d', '%s' ),
				array( '%d' )
			);

			// حذف هرگونه استثنای قبلی برای جلوگیری از ثبت تکراری
			$wpdb->query( $wpdb->prepare(
				"DELETE FROM {$sch_table} WHERE user_id = %d AND schedule_date = %s AND ( task_id = %d OR title = %s ) AND is_cancelled = 1",
				$parent_event->user_id, $target_date, $parent_event->id, $parent_event->title
			) );

			// ثبت رکورد استثنای لغو با ثبت شناسه روتین مادر در task_id
			$inserted = $wpdb->insert(
				$sch_table,
				array(
					'user_id'        => $parent_event->user_id,
					'schedule_date'  => $target_date,
					'start_time'     => $parent_event->start_time,
					'end_time'       => $parent_event->end_time,
					'scheduled_slot' => $parent_event->scheduled_slot,
					'block_type'     => $parent_event->block_type,
					'task_id'        => $parent_event->id, // پیوند قطعی به شناسه روتین مادر
					'title'          => $parent_event->title,
					'status'         => 'cancelled',
					'creator_role'   => 'parent',
					'is_recurring'   => 0,
					'recurring_days' => null,
					'is_cancelled'   => 1,
					'cancel_reason'  => 'لغو موردی برای این روز'
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%d', '%s' )
			);

if ( $inserted ) {
				wp_send_json_success( array( 'message' => 'رویداد صرفاً برای امروز لغو شد.' ) );
			}
		} else {
			// اگر رویداد غیرروتین است، لغو کامل
			$wpdb->update(
				$sch_table,
				array( 'is_cancelled' => 1, 'status' => 'cancelled' ),
				array( 'id' => $schedule_id ),
				array( '%d', '%s' ),
				array( '%d' )
			);
			wp_send_json_success( array( 'message' => 'رویداد برای امروز لغو شد.' ) );
		}

		wp_send_json_error( array( 'message' => 'خطا در ثبت لغو رویداد.' ) );
	}

	/**
	 * رزرو و جانمایی تعاملی اسلات از روی پاپ‌آپ دوگانه خط زمان (v1.4.1)
	 */
	public static function ajax_book_schedule_slot() {
		check_ajax_referer( 'fms_schedule_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'کاربر وارد نشده است.' ) );
		}

		global $wpdb;
		$user_id       = get_current_user_id();
		$sch_table     = $wpdb->prefix . 'fms_daily_schedules';
		$tasks_table   = $wpdb->prefix . 'fms_tasks';
		$logs_table    = $wpdb->prefix . 'fms_task_logs';

		$schedule_date = isset( $_POST['schedule_date'] ) ? sanitize_text_field( $_POST['schedule_date'] ) : current_time( 'Y-m-d' );
		$today_date    = current_time( 'Y-m-d' );

		// گارد ایزولاسیون روزهای گذشته (Read-Only Guard)
		if ( $schedule_date < $today_date ) {
			wp_send_json_error( array( 'message' => 'روزهای گذشته در حالت فقط‌خواندنی قرار دارند و قابل ویرایش نیستند.' ) );
		}

		$task_id    = isset( $_POST['task_id'] ) ? intval( $_POST['task_id'] ) : 0;
		$start_time = isset( $_POST['start_time'] ) ? sanitize_text_field( $_POST['start_time'] ) : '08:00';
		$duration   = isset( $_POST['duration'] ) ? intval( $_POST['duration'] ) : 15;
		$title      = isset( $_POST['title'] ) ? sanitize_text_field( $_POST['title'] ) : '';
		$book_type  = isset( $_POST['book_type'] ) ? sanitize_text_field( $_POST['book_type'] ) : 'task'; // task, voluntary, event

		if ( $duration <= 0 ) {
			$duration = 15;
		}

		// محاسبه دقیق ساعت پایان بر حسب دقیقه
		$parts = explode( ':', $start_time );
		$start_minutes = ( intval( $parts[0] ) * 60 ) + intval( isset( $parts[1] ) ? $parts[1] : 0 );
		$end_minutes   = $start_minutes + $duration;

		$end_h = floor( $end_minutes / 60 );
		$end_m = $end_minutes % 60;
		$end_time = sprintf( '%02d:%02d', min( 23, $end_h ), $end_m );

		// استنتاج خودکار بازه زمانی ۴گانه بر پایه قاعده مرزی (Cross-Slot Policy v1.4.2)
		$scheduled_slot = class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'infer_slot_from_time' )
			? FMS_Core::infer_slot_from_time( $start_time )
			: 'morning';

		$start_formatted = ( strlen( $start_time ) === 5 ) ? $start_time . ':00' : $start_time;
		$end_formatted   = ( strlen( $end_time ) === 5 ) ? $end_time . ':00' : $end_time;

		// بررسی تداخل زمانی: آیا در این تاریخ و ساعت رویداد یا کار دیگری فعال است؟
		$conflict = $wpdb->get_var( $wpdb->prepare( "
			SELECT id FROM {$sch_table} 
			WHERE user_id = %d 
			  AND schedule_date = %s 
			  AND ( is_cancelled = 0 OR is_cancelled IS NULL )
			  AND (
			      ( start_time < %s AND end_time > %s )
			  )
			LIMIT 1
		", $user_id, $schedule_date, $end_formatted, $start_formatted ) );

		if ( $conflict ) {
			wp_send_json_error( array( 'message' => 'برای این زمان کار دیگری در نظر گرفته شده است، لطفا زمان دیگری را انتخاب کنید.' ) );
		}

		$share_percent = isset( $_POST['share_percent'] ) ? max( 5, min( 100, intval( $_POST['share_percent'] ) ) ) : 100;
		$log_id = null;

		// اگر اتصال به یک تسک موجود است (وظیفه شهروندی یا ارزش‌آفرین)
		if ( $task_id > 0 ) {
			$task = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tasks_table} WHERE id = %d", $task_id ) );
			if ( $task ) {
				$title = $task->title;

				// بررسی وجود لاگ در جریان
				$existing_log = $wpdb->get_row( $wpdb->prepare(
					"SELECT id FROM {$logs_table} WHERE task_id = %d AND user_id = %d AND status = 'in_progress'",
					$task_id, $user_id
				) );

				if ( $existing_log ) {
					$log_id = $existing_log->id;
					$wpdb->update(
						$logs_table,
						array(
							'planned_time'   => $start_time,
							'scheduled_slot' => $scheduled_slot
						),
						array( 'id' => $log_id )
					);
				} else {
// ثبت لاگ پذیرش کار با لحاظ درصد سهم تعهدشده
					$wpdb->insert(
						$logs_table,
						array(
							'task_id'        => $task_id,
							'user_id'        => $user_id,
							'claimed_time'   => 0,
							'share_percent'  => $share_percent,
							'scheduled_slot' => $scheduled_slot,
							'planned_time'   => $start_time,
							'status'         => 'in_progress'
						),
						array( '%d', '%d', '%d', '%d', '%s', '%s', '%s' )
					);
					$log_id = $wpdb->insert_id;
				}
			}
		}

		if ( empty( $title ) ) {
			$title = 'فعالیت در خط زمان';
		}

		// درج در جدول زمان‌بندی روزانه ۱۸ ساعته
		$inserted = $wpdb->insert(
			$sch_table,
			array(
				'user_id'        => $user_id,
				'schedule_date'  => $schedule_date,
				'start_time'     => $start_formatted,
				'end_time'       => $end_formatted,
				'scheduled_slot' => $scheduled_slot,
				'block_type'     => ( 'voluntary' === $book_type ) ? 'voluntary' : ( $task_id > 0 ? 'task_reservation' : 'fixed_event' ),
				'task_id'        => $task_id > 0 ? $task_id : null,
				'log_id'         => $log_id,
				'title'          => $title,
				'status'         => 'scheduled',
				'creator_role'   => 'child',
				'is_recurring'   => 0,
				'is_cancelled'   => 0
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%d', '%d' )
		);

if ( $inserted ) {
			wp_send_json_success( array(
				'message' => 'فعالیت با موفقیت در جدول زمان‌بندی جانمایی شد.',
				'slot_id' => $wpdb->insert_id,
				'log_id'  => $log_id
			) );
		} else {
			wp_send_json_error( array( 'message' => 'خطا در ثبت اسلات در جدول زمان‌بندی.' ) );
		}
	}

	/**
	 * ثبت گزارش پایان کار مستقیماً از روی جدول زمان‌بندی روزانه (v1.4.1)
	 */
	public static function ajax_schedule_claim_task() {
		check_ajax_referer( 'fms_schedule_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'کاربر وارد نشده است.' ) );
		}

		global $wpdb;
		$logs_table = $wpdb->prefix . 'fms_task_logs';

		$log_id                 = isset( $_POST['log_id'] ) ? intval( $_POST['log_id'] ) : 0;
		$claimed_time           = isset( $_POST['claimed_time'] ) ? intval( $_POST['claimed_time'] ) : 0;
		$self_rating            = isset( $_POST['self_rating'] ) ? intval( $_POST['self_rating'] ) : 5;
		$child_note             = isset( $_POST['child_note'] ) ? sanitize_textarea_field( $_POST['child_note'] ) : '';
		$time_deviation_reason  = isset( $_POST['time_deviation_reason'] ) ? sanitize_textarea_field( $_POST['time_deviation_reason'] ) : '';
		$share_pct              = isset( $_POST['share_percent'] ) ? intval( $_POST['share_percent'] ) : 100;

		if ( $log_id <= 0 || $claimed_time <= 0 ) {
			wp_send_json_error( array( 'message' => 'اطلاعات گزارش کار نامعتبر است.' ) );
		}

		$updated = $wpdb->update(
			$logs_table,
			array(
				'claimed_time'          => $claimed_time,
				'self_rating'           => $self_rating,
				'child_note'            => $child_note,
				'time_deviation_reason' => $time_deviation_reason,
				'share_percent'         => $share_pct,
				'status'                => 'pending'
			),
			array( 'id' => $log_id ),
			array( '%d', '%d', '%s', '%s', '%d', '%s' ),
			array( '%d' )
		);

		if ( false !== $updated ) {
			wp_send_json_success( array( 'message' => 'گزارش کار با موفقیت ثبت شد و به کارتابل داوری والدین رفت.' ) );
		} else {
			wp_send_json_error( array( 'message' => 'خطا در ثبت گزارش کار.' ) );
		}
	}

	/**
	 * ثبت پاداش به عنوان هدف پس‌انداز خرد فرزند (Wishlist Goal v1.4.2)
	 */
	public static function ajax_set_reward_goal() {
		check_ajax_referer( 'fms_store_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ) );
		}

		global $wpdb;
		$user_id       = get_current_user_id();
		$reward_id     = isset( $_POST['reward_id'] ) ? intval( $_POST['reward_id'] ) : 0;
		$goals_table   = $wpdb->prefix . 'fms_reward_goals';
		$rewards_table = $wpdb->prefix . 'fms_rewards';

		if ( $reward_id <= 0 ) {
			wp_send_json_error( array( 'message' => 'شناسه پاداش نامعتبر است.' ) );
		}

		$reward = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$rewards_table} WHERE id = %d AND status = 'active'", $reward_id ) );
		if ( ! $reward ) {
			wp_send_json_error( array( 'message' => 'پاداش مورد نظر یافت نشد.' ) );
		}

		// بررسی وجود هدف در جریان برای این فرزند
		$existing_goal = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$goals_table} WHERE user_id = %d AND status = 'in_progress'",
			$user_id
		) );

		if ( $existing_goal ) {
			if ( intval( $existing_goal->reward_id ) === $reward_id ) {
				wp_send_json_success( array( 'message' => 'این پاداش هم‌اکنون هدف فعال شماست.', 'goal_id' => $existing_goal->id ) );
			}
			wp_send_json_error( array( 'message' => 'شما در حال حاضر یک هدف پس‌انداز فعال دارید. ابتدا آن را تکمیل یا لغو کنید.' ) );
		}

		$inserted = $wpdb->insert(
			$goals_table,
			array(
				'user_id'       => $user_id,
				'reward_id'     => $reward_id,
				'target_points' => floatval( $reward->price ),
				'saved_points'  => 0.00,
				'status'        => 'in_progress',
			),
			array( '%d', '%d', '%f', '%f', '%s' )
		);

		if ( $inserted ) {
			wp_send_json_success( array(
				'message' => '🎯 هدف جدید با موفقیت تنظیم شد! سکه‌های خود را به سمت این پاداش پس‌انداز کنید.',
				'goal_id' => $wpdb->insert_id,
				'reload'  => true
			) );
		}

		wp_send_json_error( array( 'message' => 'خطا در ثبت هدف پس‌انداز.' ) );
	}

	/**
	 * واریز خرد سکه از کیف پول آزاد به صندوق هدف پس‌انداز (Micro-Savings v1.4.2)
	 */
	public static function ajax_contribute_goal() {
		check_ajax_referer( 'fms_store_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ) );
		}

		global $wpdb;
		$user_id            = get_current_user_id();
		$goal_id            = isset( $_POST['goal_id'] ) ? intval( $_POST['goal_id'] ) : 0;
		$amount             = isset( $_POST['amount'] ) ? floatval( $_POST['amount'] ) : 0.0;
		$goals_table        = $wpdb->prefix . 'fms_reward_goals';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$rewards_table      = $wpdb->prefix . 'fms_rewards';
		$purchases_table    = $wpdb->prefix . 'fms_purchases';

		if ( $goal_id <= 0 || $amount <= 0 ) {
			wp_send_json_error( array( 'message' => 'مبلغ یا شناسه هدف نامعتبر است.' ) );
		}

		$goal = $wpdb->get_row( $wpdb->prepare(
			"SELECT g.*, r.title AS reward_title FROM {$goals_table} g JOIN {$rewards_table} r ON g.reward_id = r.id WHERE g.id = %d AND g.user_id = %d AND g.status = 'in_progress'",
			$goal_id, $user_id
		) );

		if ( ! $goal ) {
			wp_send_json_error( array( 'message' => 'هدف پس‌انداز معتبر یافت نشد.' ) );
		}

		$needed = max( 0.0, floatval( $goal->target_points ) - floatval( $goal->saved_points ) );
		if ( $needed <= 0 ) {
			wp_send_json_error( array( 'message' => 'هدف از قبل تکمیل شده است.' ) );
		}

		$actual_amount = min( $amount, $needed );

		// کسر اتمیک و ضد Race-Condition از کیف پول آزاد فرزند
		$deducted = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d AND balance >= %f",
			$actual_amount, $user_id, $actual_amount
		) );

		if ( ! $deducted ) {
			wp_send_json_error( array( 'message' => 'موجودی سکه آزاد شما کافی نیست.' ) );
		}

		// افزایش موجودی صندوق هدف
		$new_saved = floatval( $goal->saved_points ) + $actual_amount;
		$is_completed = ( $new_saved >= floatval( $goal->target_points ) );

		$update_goal_data = array( 'saved_points' => $new_saved );
		$update_goal_format = array( '%f' );

		if ( $is_completed ) {
			$update_goal_data['status']      = 'achieved';
			$update_goal_data['achieved_at']  = current_time( 'mysql' );
			$update_goal_format[]            = '%s';
			$update_goal_format[]            = '%s';
		}

		$wpdb->update(
			$goals_table,
			$update_goal_data,
			array( 'id' => $goal_id ),
			$update_goal_format,
			array( '%d' )
		);

		// ثبت تراکنش در دفتر کل
		$wpdb->insert(
			$transactions_table,
			array(
				'user_id'      => $user_id,
				'type'         => 'spend',
				'amount'       => -$actual_amount,
				'reference_id' => $goal_id,
				'description'  => 'واریز به صندوق پس‌انداز هدف: ' . $goal->reward_title,
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%f', '%d', '%s', '%s' )
		);

		// در صورت تکمیل ۱۰۰٪، انتقال خودکار به صف تحویل پاداش والد
		if ( $is_completed ) {
			$wpdb->insert(
				$purchases_table,
				array(
					'user_id'      => $user_id,
					'reward_id'    => $goal->reward_id,
					'reward_title' => $goal->reward_title . ' (تکمیل هدف پس‌انداز خرد)',
					'points_paid'  => $goal->target_points,
					'status'       => 'pending_delivery',
					'created_at'   => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%s', '%f', '%s', '%s' )
			);
		}

		wp_send_json_success( array(
			'message'      => $is_completed ? '🎉 تبریک قهرمان! هدف پس‌انداز ۱۰۰٪ تکمیل شد و پاداش برای تحویل والد ثبت گردید!' : '✨ مبلغ ' . number_format( $actual_amount, 0 ) . ' سکه به صندوق هدف واریز شد.',
			'saved_points' => $new_saved,
			'is_completed' => $is_completed,
			'reload'       => true
		) );
	}

	/**
	 * انصراف از هدف پس‌انداز و بازگشت سکه‌های مسدود به کیف پول آزاد (v1.4.2)
	 */
	public static function ajax_cancel_reward_goal() {
		check_ajax_referer( 'fms_store_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ) );
		}

		global $wpdb;
		$user_id            = get_current_user_id();
		$goal_id            = isset( $_POST['goal_id'] ) ? intval( $_POST['goal_id'] ) : 0;
		$goals_table        = $wpdb->prefix . 'fms_reward_goals';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$rewards_table      = $wpdb->prefix . 'fms_rewards';

		$goal = $wpdb->get_row( $wpdb->prepare(
			"SELECT g.*, r.title AS reward_title FROM {$goals_table} g JOIN {$rewards_table} r ON g.reward_id = r.id WHERE g.id = %d AND g.user_id = %d AND g.status = 'in_progress'",
			$goal_id, $user_id
		) );

		if ( ! $goal ) {
			wp_send_json_error( array( 'message' => 'هدف پس‌انداز فعالی یافت نشد.' ) );
		}

		$refund_amount = floatval( $goal->saved_points );

		if ( $refund_amount > 0 ) {
			// بازگشت سکه‌ها به کیف پول
			$wpdb->query( $wpdb->prepare(
				"UPDATE {$wallets_table} SET balance = balance + %f WHERE user_id = %d",
				$refund_amount, $user_id
			) );

			$wpdb->insert(
				$transactions_table,
				array(
					'user_id'      => $user_id,
					'type'         => 'earn',
					'amount'       => $refund_amount,
					'reference_id' => $goal_id,
					'description'  => 'استرداد سکه‌های پس‌انداز لغوشده: ' . $goal->reward_title,
					'created_at'   => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%f', '%d', '%s', '%s' )
			);
		}

		// تغییر وضعیت هدف به لغوشده
		$wpdb->update(
			$goals_table,
			array( 'status' => 'cancelled' ),
			array( 'id' => $goal_id ),
			array( '%s' ),
			array( '%d' )
		);

		wp_send_json_success( array(
			'message' => 'هدف پس‌انداز لغو شد و سکه‌های پس‌انداز شده به کیف پول شما بازگشتند.',
			'reload'  => true
		) );
	}

	/**
	 * ثبت رویت صریح و بستن اعلان سدکننده ورودی فرزند (Modal Gate v1.4.2)
	 */
	public static function ajax_dismiss_notification() {
		check_ajax_referer( 'fms_notif_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ) );
		}

		global $wpdb;
		$user_id     = get_current_user_id();
		$notif_id    = isset( $_POST['notif_id'] ) ? intval( $_POST['notif_id'] ) : 0;
		$notif_table = $wpdb->prefix . 'fms_notifications';

		if ( $notif_id <= 0 ) {
			wp_send_json_error( array( 'message' => 'شناسه اعلان نامعتبر است.' ) );
		}

		$updated = $wpdb->update(
			$notif_table,
			array(
				'is_seen' => 1,
				'seen_at' => current_time( 'mysql' ),
			),
			array( 'id' => $notif_id, 'user_id' => $user_id ),
			array( '%d', '%s' ),
			array( '%d', '%d' )
		);

		if ( false !== $updated ) {
			wp_send_json_success( array( 'message' => 'اعلان مشاهده شد.' ) );
		}

wp_send_json_error( array( 'message' => 'خطا در ثبت رویت اعلان.' ) );
	}

/**
	 * پردازش قرعه‌کشی گردونه شانس «شگفت‌زده‌ام کن!» با اعمال سقف روزانه و حاکمیت تام والد (v1.4.2)
	 */
	public static function ajax_roll_mystery_box() {
		check_ajax_referer( 'fms_store_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری خود شوید.' ) );
		}

		global $wpdb;
		$user_id            = get_current_user_id();
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$purchases_table    = $wpdb->prefix . 'fms_purchases';
		$mystery_table      = $wpdb->prefix . 'fms_mystery_prizes';

		// ۱. قانون تربیتی سقف مصرف روزانه: حداکثر ۱ بار در هر شبانه‌روز
		$today_date = current_time( 'Y-m-d' );
		$already_rolled = $wpdb->get_var( $wpdb->prepare( "
			SELECT COUNT(id) FROM {$transactions_table} 
			WHERE user_id = %d 
			  AND type = 'spend' 
			  AND description LIKE %s 
			  AND DATE(created_at) = %s
		", $user_id, '%جعبه شانس%', $today_date ) );

		if ( intval( $already_rolled ) > 0 ) {
			wp_send_json_error( array( 
				'message' => '⏳ فرصت امروز شما استفاده شده است! هر قهرمان روزانه فقط ۱ بار می‌تواند گردونه شانس را بچرخاند. فردا دوباره منتظرت هستیم!' 
			) );
		}

		// ۲. قانون قفل پیش‌نیاز شهروندی: بررسی کارهای پایه امروز
		if ( self::has_incomplete_citizenship_tasks( $user_id ) ) {
			wp_send_json_error( array( 
				'message' => '🔒 گردونه شانس موقتاً بسته است! ابتدا وظایف شهروندی امروزت را انجام بده تا قفل شگفتی باز شود.' 
			) );
		}

		// ۳. استخراج استخر جوایز تحت حاکمیت ۱۰۰٪ والد مدیر
		$prizes = array();
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$mystery_table}'" ) === $mystery_table ) {
			$prizes = $wpdb->get_results( "SELECT * FROM {$mystery_table} WHERE is_active = 1 ORDER BY id ASC" );
		}

		if ( empty( $prizes ) ) {
			wp_send_json_error( array( 
				'message' => '🎁 استخر جوایز گردونه شانس هنوز توسط والدین تنظیم نشده است. از مامان یا بابا بخواهید جوایزی به گردونه اضافه کنند!' 
			) );
		}

		$roll_cost = 5.0; // هزینه ورودی معنادار: ۵ سکه

		// ۴. کسر اتمیک و ضد Race-Condition از کیف پول فرزند
		$deducted = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d AND balance >= %f",
			$roll_cost, $user_id, $roll_cost
		) );

		if ( ! $deducted ) {
			wp_send_json_error( array( 'message' => 'موجودی سکه شما برای چرخاندن گردونه کافی نیست (نیاز به ۵ سکه دارید).' ) );
		}

		// ثبت سند مالی هزینه ورود به گردونه در دفترکل
		$wpdb->insert(
			$transactions_table,
			array(
				'user_id'      => $user_id,
				'type'         => 'spend',
				'amount'       => -$roll_cost,
				'reference_id' => 0,
				'description'  => 'هزینه گشودن جعبه شانس 🎰',
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%f', '%d', '%s', '%s' )
		);

// ۵. الگوریتم محاسبه برنده بر مبنای وزن قطاع‌ها (Weighted Random بر مبنای ستون drop_weight)
		$total_weight = 0;
		foreach ( $prizes as $pz ) {
			$weight = isset( $pz->drop_weight ) ? intval( $pz->drop_weight ) : ( isset( $pz->drop_rate ) ? intval( $pz->drop_rate ) : 10 );
			$total_weight += max( 1, $weight );
		}

		$rand_val    = wp_rand( 1, $total_weight );
		$cur_weight  = 0;
		$won_prize   = $prizes[0];
		$won_index   = 0;

		foreach ( $prizes as $idx => $pz ) {
			$weight = isset( $pz->drop_weight ) ? intval( $pz->drop_weight ) : ( isset( $pz->drop_rate ) ? intval( $pz->drop_rate ) : 10 );
			$cur_weight += max( 1, $weight );
			if ( $rand_val <= $cur_weight ) {
				$won_prize = $pz;
				$won_index = $idx;
				break;
			}
		}

		// ۶. اعمال اثر جایزه برده‌شده در دیتابیس (بر مبنای ستون‌های type و reward_value)
		$ptype = isset( $won_prize->type ) ? $won_prize->type : ( isset( $won_prize->prize_type ) ? $won_prize->prize_type : 'custom' );
		$val   = isset( $won_prize->reward_value ) ? floatval( $won_prize->reward_value ) : ( isset( $won_prize->value_amount ) ? floatval( $won_prize->value_amount ) : 0.0 );
		$is_custom_commitment = false;

		if ( 'coins' === $ptype ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance + %f WHERE user_id = %d", $val, $user_id ) );
			$wpdb->insert( $transactions_table, array(
				'user_id'      => $user_id,
				'type'         => 'earn',
				'amount'       => $val,
				'reference_id' => 0,
				'description'  => 'برد جایزه سکه از گردونه شانس: ' . $won_prize->title,
				'created_at'   => current_time( 'mysql' ),
			), array( '%d', '%s', '%f', '%d', '%s', '%s' ) );
		} elseif ( 'streak_freeze' === $ptype ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET streak_freezes = LEAST(2, streak_freezes + %d) WHERE user_id = %d", intval( $val ), $user_id ) );
		} elseif ( 'discount_coupon' === $ptype ) {
			update_user_meta( $user_id, 'fms_mystery_coupon_active', 1 );
			update_user_meta( $user_id, 'fms_mystery_coupon_discount', intval( $val ) );
		} elseif ( 'custom' === $ptype ) {
			// پاداش تجربی والد: ثبت قطعی در تعهدات والدین و خریدهای فرزند
			$is_custom_commitment = true;
			$wpdb->insert(
				$purchases_table,
				array(
					'user_id'      => $user_id,
					'reward_id'    => 0,
					'reward_title' => '🎰 گردونه شانس: ' . $won_prize->title,
					'points_paid'  => 0.00,
					'status'       => 'pending_delivery',
					'created_at'   => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%s', '%f', '%s', '%s' )
			);
		}

		// ارسال خروجی با جزئیات کامل جهت چرخش فیزیکی گردونه در فرانت‌اند
		wp_send_json_success( array(
			'message'              => '🎉 هورا! گردونه متوقف شد و شما برنده شدی: ' . $won_prize->title,
			'prize_title'          => $won_prize->title,
			'prize_type'           => $ptype,
			'prize_id'             => intval( $won_prize->id ),
			'won_index'            => $won_index,
			'total_slices'         => count( $prizes ),
			'is_custom_commitment' => $is_custom_commitment,
		) );
	}

}