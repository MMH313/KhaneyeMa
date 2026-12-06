<?php
/**
 * هسته مرکزی پنل مدیریت والدین (Admin Controller)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم
}

class FMS_Admin {

	/**
	 * راه‌اندازی منوها، اسکریپت‌ها و دریافت فرم‌ها
	 */
	public static function init() {
		// خاموش کردن اسکریپت ایموجی در پیشخوان برای جلوگیری از کرش فرم‌های مدیریت اعضا
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );

		// بارگذاری اسکریپت نمودار در پیشخوان
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_scripts' ) );

		// ساخت منوها در پیشخوان
		add_action( 'admin_menu', array( __CLASS__, 'add_plugin_menus' ) );

		// پردازش ذخیره کار (ایجاد جدید یا ویرایش)
		add_action( 'admin_post_fms_save_task', array( __CLASS__, 'handle_save_task' ) );
		// پردازش حذف کار
		add_action( 'admin_post_fms_delete_task', array( __CLASS__, 'handle_delete_task' ) );
// پردازش فرم افزودن و ویرایش پاداش جدید به فروشگاه
		add_action( 'admin_post_fms_add_reward', array( __CLASS__, 'handle_add_reward' ) );
		// پردازش حذف پاداش از فروشگاه
		add_action( 'admin_post_fms_delete_reward', array( __CLASS__, 'handle_delete_reward' ) );
		// پردازش ارزیابی و تایید کار فرزند
		add_action( 'admin_post_fms_evaluate_task', array( __CLASS__, 'handle_evaluate_task' ) );
		// پردازش تایید و قیمت‌گذاری پیشنهاد پاداش فرزند
		add_action( 'admin_post_fms_approve_suggestion', array( __CLASS__, 'handle_approve_suggestion' ) );
// پردازش تایید یا رد درخواست وام (پشتیبانی از فرم سنتی و ایجکس)
		add_action( 'admin_post_fms_approve_loan', array( __CLASS__, 'handle_approve_loan' ) );
		add_action( 'wp_ajax_fms_approve_loan', array( __CLASS__, 'handle_approve_loan' ) );
// پردازش ایجاد و ویرایش مشخصات عضو خانواده
		add_action( 'admin_post_fms_save_member', array( __CLASS__, 'handle_save_member' ) );
		// پردازش حذف عضو خانواده
		add_action( 'admin_post_fms_delete_member', array( __CLASS__, 'handle_delete_member' ) );
// پردازش لغو کار (تکرارشونده یا عادی)
		add_action( 'admin_post_fms_cancel_task', array( __CLASS__, 'handle_cancel_task' ) );
		// پردازش تحریک دستی تولید کارهای فردا (اقدام PTASK-05 v1.3.0)
		add_action( 'admin_post_fms_generate_tomorrow_tasks', array( __CLASS__, 'handle_generate_tomorrow_tasks' ) );

		// پردازش تایید یا رد درخواست نقد کردن امتیاز فرزند (پشتیبانی سنتی و ایجکس)
		add_action( 'admin_post_fms_approve_cashout', array( __CLASS__, 'handle_approve_cashout' ) );
		add_action( 'wp_ajax_fms_approve_cashout', array( __CLASS__, 'handle_approve_cashout' ) );

		// پردازش تسویه دستی و کسر امتیاز توسط والد (پشتیبانی سنتی و ایجکس)
		add_action( 'admin_post_fms_cashout_points', array( __CLASS__, 'handle_cashout_points' ) );
		add_action( 'wp_ajax_fms_cashout_points', array( __CLASS__, 'handle_cashout_points' ) );
// پردازش ذخیره نرخ برابری امتیاز با ریال/تومان
		add_action( 'admin_post_fms_save_point_rate', array( __CLASS__, 'handle_save_point_rate' ) );
// پردازش ذخیره تنظیمات سطوح گیمیفیکیشن
		add_action( 'admin_post_fms_save_levels_settings', array( __CLASS__, 'handle_save_levels_settings' ) );
// پردازش ذخیره تنظیمات قوانین وظایف و زمان‌بندی (اقدام WP-03 / فاز ۳)
		add_action( 'admin_post_fms_save_tasks_rules', array( __CLASS__, 'handle_save_tasks_rules' ) );
		// پردازش ذخیره سیاست‌های مالی و اقتصاد خانوادگی (اقدام WP-05 / فاز ۵)
		add_action( 'admin_post_fms_save_economy_settings', array( __CLASS__, 'handle_save_economy_settings' ) );
// پردازش ثبت تحویل پاداش توسط والد (بند ۳۲ و بخش پنجم چک‌لیست)
		add_action( 'admin_post_fms_mark_delivered', array( __CLASS__, 'handle_mark_delivered' ) );
// پردازش تایید پرداخت نقدی و تسویه تعهدات والد (اصلاح ۱۶ چک‌لیست)
		add_action( 'admin_post_fms_mark_cashout_paid', array( __CLASS__, 'handle_mark_cashout_paid' ) );
// پردازش اهدای امتیاز تشویقی والد به فرزند (اقدام PWALT-01 v1.3.0)
		add_action( 'admin_post_fms_parent_gift_points', array( __CLASS__, 'handle_parent_gift_points' ) );
		add_action( 'wp_ajax_fms_parent_gift_points', array( __CLASS__, 'handle_parent_gift_points' ) );

// هدایت خودکار آپلودهای مدیا لایبرری به پوشه اختصاصی khaneye-ma-media
		add_filter( 'wp_handle_upload_prefilter', array( __CLASS__, 'intercept_media_upload' ) );

		// پردازش آپلود مستقیم رسانه به پوشه اختصاصی سامانه
		add_action( 'admin_post_fms_upload_media', array( __CLASS__, 'handle_upload_media' ) );
// پردازش حذف فیزیکی تصویر از پوشه اختصاصی
		add_action( 'admin_post_fms_delete_media', array( __CLASS__, 'handle_delete_media' ) );
		// استریم ایمن فایل جهت دور زدن قطعی خطای ۴۰۳ وب‌سرور و هات‌لینک
		add_action( 'admin_post_fms_serve_media', array( __CLASS__, 'handle_serve_media' ) );
		add_action( 'admin_post_nopriv_fms_serve_media', array( __CLASS__, 'handle_serve_media' ) );
	}

/**
	 * بارگذاری اسکریپت‌های مدیریت: نمودار و کتابخانه چندرسانه‌ای وردپرس (Media Uploader)
	 */
	public static function enqueue_admin_scripts( $hook ) {
		// فراخوانی متد اطمینان از ساختار دیتابیس
		if ( class_exists( 'FMS_DB_Installer' ) && method_exists( 'FMS_DB_Installer', 'maybe_update_schema' ) ) {
			FMS_DB_Installer::maybe_update_schema();
		}

		if ( isset( $_GET['page'] ) && $_GET['page'] === 'fms-dashboard' ) {
			wp_enqueue_script( 'chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '4.4.0', true );
		}

// بارگذاری آپلودر رسانه وردپرس و اسکریپت تعاملی برای تمام صفحات سامانه در پیشخوان (از جمله کیف پول و سطوح)
		if ( isset( $_GET['page'] ) && in_array( $_GET['page'], array( 'fms-rewards', 'fms-dashboard', 'fms-media', 'fms-members', 'fms-ledger' ) ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'fms-public-script', FMS_PLUGIN_URL . 'assets/js/public-script.js', array( 'jquery' ), FMS_VERSION, true );
		}
	}

	/**
	 * ثبت منوی اصلی و زیرمنوها در نوار کناری پیشخوان
	 */
	public static function add_plugin_menus() {
		// منوی اصلی
		add_menu_page(
			'سامانه همکاری خانه ما',
			'خانه ما',
			'manage_options',
			'fms-dashboard',
			array( __CLASS__, 'render_dashboard' ),
			'dashicons-groups',
			25
		);

		// هماهنگ‌سازی دقیق با سربرگ‌های اپلیکیشن والدین (مورد ۴ چک‌لیست)
		add_submenu_page(
			'fms-dashboard',
			'کارتابل و ارزیابی',
			'📊 کارتابل و ارزیابی',
			'manage_options',
			'fms-dashboard',
			array( __CLASS__, 'render_dashboard' )
		);

		add_submenu_page(
			'fms-dashboard',
			'مدیریت کارها',
			'📝 مدیریت کارها',
			'manage_options',
			'fms-tasks',
			array( __CLASS__, 'render_tasks' )
		);

		add_submenu_page(
			'fms-dashboard',
			'⏰ زمان‌بندی و تقویم',
			'⏰ زمان‌بندی و تقویم',
			'manage_options',
			'fms-schedules',
			array( __CLASS__, 'render_schedules_page' )
		);

		add_submenu_page(
			'fms-dashboard',
			'فروشگاه پاداش‌ها',
			'🎁 فروشگاه پاداش‌ها',
			'manage_options',
			'fms-rewards',
			array( __CLASS__, 'render_rewards' )
		);

add_submenu_page(
			'fms-dashboard',
			'مدیریت وام‌ها',
			'💳 مدیریت وام‌ها',
			'manage_options',
			'fms-loans',
			array( __CLASS__, 'render_loans_admin' )
		);

add_submenu_page(
			'fms-dashboard',
			'کیف پول و دفتر کل',
			'💰 کیف پول و دفتر کل',
			'manage_options',
			'fms-ledger',
			array( __CLASS__, 'render_ledger_admin' )
		);
		
add_submenu_page(
			'fms-dashboard',
			'مدیریت رسانه‌ها',
			'🖼️ مدیریت رسانه‌ها',
			'manage_options',
			'fms-media',
			array( __CLASS__, 'render_media' )
		);

		// تنظیمات سامانه (معماری تفکیک تنظیمات از مدیریت محتوا v1.3.0)
		add_submenu_page(
			'fms-dashboard',
			'تنظیمات سامانه',
			'⚙️ تنظیمات سامانه',
			'manage_options',
			'fms-settings',
			array( __CLASS__, 'render_settings' )
		);
	}

	/**
	 * توابع فراخوانی فایل‌های نمایشی (Views)
	 */
	public static function render_dashboard() {
		self::load_view( 'dashboard.php' );
	}

	public static function render_tasks() {
		self::load_view( 'tasks-manager.php' );
	}

	public static function render_rewards() {
		self::load_view( 'rewards-manager.php' );
	}

public static function render_settings() {
		self::load_view( 'settings-main.php' );
	}

	public static function render_members() {
		self::load_view( 'settings-main.php' );
	}

	public static function render_loans_admin() {
		self::load_view( 'loans-manager.php' );
	}

	public static function render_ledger_admin() {
		self::load_view( 'ledger-manager.php' );
	}

	public static function render_store() {
		$file = FMS_PLUGIN_DIR . 'public/views/parent-store.php';
		if ( file_exists( $file ) ) { include $file; } else { echo '<div class="wrap">در حال راه‌اندازی...</div>'; }
	}

	public static function render_loans() {
		$file = FMS_PLUGIN_DIR . 'public/views/parent-loans.php';
		if ( file_exists( $file ) ) { include $file; } else { echo '<div class="wrap">در حال راه‌اندازی...</div>'; }
	}

	public static function render_wallet() {
		$file = FMS_PLUGIN_DIR . 'public/views/parent-wallet.php';
		if ( file_exists( $file ) ) { include $file; } else { echo '<div class="wrap">در حال راه‌اندازی...</div>'; }
	}

    public static function render_schedules_page() {
		include_once FMS_PLUGIN_DIR . 'admin/views/schedules-manager.php';
	}

	/**
	 * متد کمکی برای بارگذاری ایمن فایل‌های رابط کاربری
	 */
	private static function load_view( $file_name ) {
		$view_file = FMS_PLUGIN_DIR . 'admin/views/' . $file_name;
		if ( file_exists( $view_file ) ) {
			require_once $view_file;
		} else {
			echo '<div class="wrap"><h2>خطا: فایل رابط کاربری (' . esc_html( $file_name ) . ') یافت نشد.</h2></div>';
		}
	}

	/**
	 * توابع کمکی تبدیل تاریخ میلادی به شمسی و بالعکس
	 */
	public static function gregorian_to_jalali($g_y, $g_m, $g_d) {
		$g_days_in_month = array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
		$j_days_in_month = array(31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29);
		$gy = $g_y - 1600; $gm = $g_m - 1; $gd = $g_d - 1;
		$g_day_no = 365 * $gy + floor(($gy + 3) / 4) - floor(($gy + 99) / 100) + floor(($gy + 399) / 400);
		for ($i = 0; $i < $gm; ++$i) $g_day_no += $g_days_in_month[$i];
		if ($gm > 1 && (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0))) $g_day_no++;
		$g_day_no += $gd;
		$j_day_no = $g_day_no - 79;
		$j_np = floor($j_day_no / 12053);
		$j_day_no %= 12053;
		$jy = 979 + 33 * $j_np + 4 * floor($j_day_no / 1461);
		$j_day_no %= 1461;
		if ($j_day_no >= 366) { $jy += floor(($j_day_no - 1) / 365); $j_day_no = ($j_day_no - 1) % 365; }
		for ($i = 0; $i < 11 && $j_day_no >= $j_days_in_month[$i]; ++$i) $j_day_no -= $j_days_in_month[$i];
		return array($jy, $i + 1, $j_day_no + 1);
	}

	public static function jalali_to_gregorian($j_y, $j_m, $j_d) {
		$g_days_in_month = array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
		$j_days_in_month = array(31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29);
		$jy = $j_y - 979; $jm = $j_m - 1; $jd = $j_d - 1;
		$j_day_no = 365 * $jy + floor($jy / 33) * 8 + floor(($jy % 33 + 3) / 4);
		for ($i = 0; $i < $jm; ++$i) $j_day_no += $j_days_in_month[$i];
		$j_day_no += $jd;
		$g_day_no = $j_day_no + 79;
		$gy = 1600 + 400 * floor($g_day_no / 146097);
		$g_day_no = $g_day_no % 146097;
		$leap = true;
		if ($g_day_no >= 36525) { $g_day_no--; $gy += 100 * floor($g_day_no / 36524); $g_day_no = $g_day_no % 36524; if ($g_day_no >= 365) $g_day_no++; else $leap = false; }
		$gy += 4 * floor($g_day_no / 1461);
		$g_day_no %= 1461;
		if ($g_day_no >= 366) { $leap = false; $g_day_no--; $gy += floor($g_day_no / 365); $g_day_no %= 365; }
		for ($i = 0; $g_day_no >= $g_days_in_month[$i] + ($i == 1 && $leap); $i++) $g_day_no -= $g_days_in_month[$i] + ($i == 1 && $leap);
		return array($gy, $i + 1, $g_day_no + 1);
	}

	/**
	 * پردازش امن اطلاعات فرم «افزودن/ویرایش کار»
	 */
public static function handle_save_task() {
		FMS_Auth::check_parent_access();
		$current_uid = get_current_user_id();
		if ( ! isset( $_POST['fms_save_task_nonce'] ) || ! wp_verify_nonce( $_POST['fms_save_task_nonce'], 'fms_save_task_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		$tasks_table = $wpdb->prefix . 'fms_tasks';
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-tasks' );

$task_id        = isset( $_POST['task_id'] ) ? intval( $_POST['task_id'] ) : 0;
		$title          = sanitize_text_field( $_POST['task_title'] );
		$type           = sanitize_text_field( $_POST['task_type'] ); 
		$difficulty     = isset( $_POST['difficulty_multiplier'] ) ? floatval( $_POST['difficulty_multiplier'] ) : 1.00;
		$max_time       = isset( $_POST['max_time_allowed'] ) ? intval( $_POST['max_time_allowed'] ) : 0;
		
		// فیلدهای جدید نسخه ۱.۳: زمان مورد انتظار والد و انتظارات کیفی (PTASK-02)
		$estimated_time = isset( $_POST['estimated_time'] ) ? intval( $_POST['estimated_time'] ) : $max_time;
		$expectations   = isset( $_POST['expectations'] ) ? sanitize_textarea_field( $_POST['expectations'] ) : '';

		$scheduled_slot = isset( $_POST['scheduled_slot'] ) ? sanitize_text_field( $_POST['scheduled_slot'] ) : 'afternoon';
		if ( ! in_array( $scheduled_slot, array( 'morning', 'afternoon', 'evening', 'night' ), true ) ) {
			$scheduled_slot = 'afternoon';
		}
		
		// پردازش ماتریس تخصیص سه‌گانه نسخه ۱.۳ (PTASK-01)
		$assign_mode    = isset( $_POST['assign_mode'] ) ? sanitize_text_field( $_POST['assign_mode'] ) : 'single';
		$selected_users = ( isset( $_POST['assigned_users'] ) && is_array( $_POST['assigned_users'] ) ) 
			? array_values( array_filter( array_map( 'intval', $_POST['assigned_users'] ) ) ) 
			: array();

		// در صورت عدم انتخاب فرزند در حالت‌های چندگانه، دریافت خودکار تمام فرزندان خانواده
		if ( empty( $selected_users ) && in_array( $assign_mode, array( 'parallel', 'team' ), true ) ) {
			$all_children = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : array();
			foreach ( $all_children as $child_obj ) {
				$selected_users[] = $child_obj->ID;
			}
		}

		// استخراج زمان شروع صلب و استنتاج خودکار اسلات (Cross-Slot Policy v1.4.2)
		$start_time_val = null;
		if ( ! empty( $_POST['start_time'] ) ) {
			$raw_st = sanitize_text_field( $_POST['start_time'] );
			$start_time_val = ( strlen( $raw_st ) === 5 ) ? $raw_st . ':00' : $raw_st;
		} elseif ( isset( $_POST['start_time_hour'] ) && isset( $_POST['start_time_minute'] ) ) {
			$start_time_val = str_pad( intval( $_POST['start_time_hour'] ), 2, '0', STR_PAD_LEFT ) . ':' . str_pad( intval( $_POST['start_time_minute'] ), 2, '0', STR_PAD_LEFT ) . ':00';
		}
		if ( ! empty( $start_time_val ) ) {
			if ( class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'infer_slot_from_time' ) ) {
				$scheduled_slot = FMS_Core::infer_slot_from_time( $start_time_val );
			}
		}

		// پردازش کارهای تکرارشونده
		$is_recurring   = isset( $_POST['is_recurring'] ) ? 1 : 0;
		$recurring_days = null;
		if ( $is_recurring && ! empty( $_POST['recurring_days'] ) && is_array( $_POST['recurring_days'] ) ) {
			$recurring_days = implode( ',', array_map( 'sanitize_text_field', $_POST['recurring_days'] ) );
		}

		// پردازش صلب تاریخ شروع کار (start_date)
		$start_date_val = current_time( 'Y-m-d' );
		$s_year  = isset( $_POST['start_date_year'] ) ? intval( $_POST['start_date_year'] ) : 0;
		$s_month = isset( $_POST['start_date_month'] ) ? intval( $_POST['start_date_month'] ) : 0;
		$s_day   = isset( $_POST['start_date_day'] ) ? intval( $_POST['start_date_day'] ) : 0;

		if ( $s_year > 0 && $s_month > 0 && $s_day > 0 ) {
			list($s_gy, $s_gm, $s_gd) = self::jalali_to_gregorian( $s_year, $s_month, $s_day );
			$start_date_val = sprintf( '%04d-%02d-%02d', $s_gy, $s_gm, $s_gd );
		}

		// پردازش قطعی و مستقل تاریخ سررسید نهایی (بدون بازنویسی با تاریخ شروع)
		$deadline = null;
		$d_year  = isset( $_POST['deadline_year'] ) ? intval( $_POST['deadline_year'] ) : 0;
		$d_month = isset( $_POST['deadline_month'] ) ? intval( $_POST['deadline_month'] ) : 0;
		$d_day   = isset( $_POST['deadline_day'] ) ? intval( $_POST['deadline_day'] ) : 0;
		$th      = isset( $_POST['deadline_hour'] ) ? intval( $_POST['deadline_hour'] ) : 23;
		$tm      = isset( $_POST['deadline_minute'] ) ? intval( $_POST['deadline_minute'] ) : 59;

		if ( $d_year > 0 && $d_month > 0 && $d_day > 0 ) {
			if ( class_exists( 'FMS_DateTime' ) ) {
				$deadline = FMS_DateTime::jalali_to_mysql_datetime( $d_year, $d_month, $d_day, $th, $tm );
			} else {
				list($gy, $gm, $gd) = self::jalali_to_gregorian( $d_year, $d_month, $d_day );
				$deadline = sprintf( '%04d-%02d-%02d %02d:%02d:00', $gy, $gm, $gd, $th, $tm );
			}
		} else {
			// فال‌بک: در صورت خالی بودن ددلاین، پایان همان روز شروع ددلاین شود
			$deadline = $start_date_val . ' 23:59:59';
		}

		$status = isset( $_POST['task_status'] ) ? sanitize_text_field( $_POST['task_status'] ) : 'active';

		// در حالت ویرایش کار موجود
		if ( $task_id > 0 ) {
			$assigned_to    = ( ! empty( $selected_users ) && count( $selected_users ) === 1 ) ? $selected_users[0] : null;
			$assigned_users = ( ! empty( $selected_users ) && count( $selected_users ) > 1 ) ? implode( ',', $selected_users ) : null;
			$is_shared      = ( 'team' === $assign_mode && count( $selected_users ) > 1 ) ? 1 : 0;

			$data = array(
				'title'                 => $title,
				'type'                  => $type,
				'difficulty_multiplier' => $difficulty,
				'max_time_allowed'      => $max_time,
				'estimated_time'        => $estimated_time,
				'expectations'          => $expectations,
				'start_time'            => $start_time_val,
				'start_date'            => $start_date_val,
				'deadline'              => $deadline,
				'assigned_to'           => $assigned_to,
				'assigned_users'        => $assigned_users,
				'is_shared'             => $is_shared,
				'is_recurring'          => $is_recurring,
				'recurring_days'        => $recurring_days,
				'scheduled_slot'        => $scheduled_slot,
				'status'                => $status,
			);
			$wpdb->update( $tasks_table, $data, array( 'id' => $task_id ) );
			$msg = 'task_updated';
		} else {
			// الف) سناریوی تخصیص چندگانه (موازی همگانی یا عادی با انتخاب چند فرزند): تولید کار مستقل به ازای تک‌تک فرزندان
			if ( ( 'parallel' === $assign_mode || 'single' === $assign_mode ) && count( $selected_users ) > 1 ) {
				foreach ( $selected_users as $uid ) {
					$wpdb->insert(
						$tasks_table,
						array(
							'title'                 => $title,
							'type'                  => $type,
							'difficulty_multiplier' => $difficulty,
							'max_time_allowed'      => $max_time,
							'estimated_time'        => $estimated_time,
							'expectations'          => $expectations,
							'start_time'            => $start_time_val,
							'start_date'            => $start_date_val,
							'deadline'              => $deadline,
							'assigned_to'           => $uid,
							'assigned_users'        => null,
							'is_shared'             => 0,
							'is_recurring'          => $is_recurring,
							'recurring_days'        => $recurring_days,
							'scheduled_slot'        => $scheduled_slot,
							'status'                => $status,
							'creator_id'            => $current_uid,
						)
					);
				}
				$msg = 'task_added';
			} 
			// ب) سناریوی تخصیص تیمی مشارکتی (یک رکورد واحد مشترک با تسهیم سهم)
			elseif ( 'team' === $assign_mode && ! empty( $selected_users ) ) {
				$wpdb->insert(
					$tasks_table,
					array(
						'title'                 => $title,
						'type'                  => $type,
						'difficulty_multiplier' => $difficulty,
						'max_time_allowed'      => $max_time,
						'estimated_time'        => $estimated_time,
						'expectations'          => $expectations,
						'start_time'            => $start_time_val,
						'start_date'            => $start_date_val,
						'deadline'              => $deadline,
						'assigned_to'           => null,
						'assigned_users'        => implode( ',', $selected_users ),
						'is_shared'             => 1,
						'is_recurring'          => $is_recurring,
						'recurring_days'        => $recurring_days,
						'scheduled_slot'        => $scheduled_slot,
						'status'                => $status,
						'creator_id'            => $current_uid,
					)
				);
				$msg = 'task_added';
			} 
			// ج) سناریوی تک‌فرزند یا آزاد (عمومی)
			else {
				$assigned_to = ( count( $selected_users ) === 1 ) ? $selected_users[0] : null;
				$wpdb->insert(
					$tasks_table,
					array(
						'title'                 => $title,
						'type'                  => $type,
						'difficulty_multiplier' => $difficulty,
						'max_time_allowed'      => $max_time,
						'estimated_time'        => $estimated_time,
						'expectations'          => $expectations,
						'start_time'            => $start_time_val,
						'start_date'            => $start_date_val,
						'deadline'              => $deadline,
						'assigned_to'           => $assigned_to,
						'assigned_users'        => null,
						'is_shared'             => 0,
						'is_recurring'          => $is_recurring,
						'recurring_days'        => $recurring_days,
						'scheduled_slot'        => $scheduled_slot,
						'status'                => $status,
						'creator_id'            => $current_uid,
					)
				);
				$msg = 'task_added';
			}
		}
// 5. بازگشت به صفحه با پیغام موفقیت و تثبیت در تب مدیریت کارها (مورد ۷ چک‌لیست)
		$redirect_clean = remove_query_arg( array( 'message', 'task_saved', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-tasks' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}


	/**
	 * پردازش حذف یک کار
	 */
	public static function handle_delete_task() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) wp_die( 'عدم دسترسی.' );
		if ( ! isset( $_POST['fms_delete_task_nonce'] ) || ! wp_verify_nonce( $_POST['fms_delete_task_nonce'], 'fms_delete_task_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		$task_id = intval($_POST['delete_task_id']);
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-tasks' );

		if ( $task_id > 0 ) {
			$wpdb->delete( $wpdb->prefix . 'fms_tasks', array('id' => $task_id), array('%d') );
		}

		wp_safe_redirect( add_query_arg( 'message', 'task_deleted', $redirect_url ) );
		exit;
	}


/**
	 * پردازش امن اطلاعات فرم «افزودن یا ویرایش پاداش» (موارد ۹ و ۱۰ چک‌لیست)
	 */
	public static function handle_add_reward() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) {
			wp_die( 'عدم دسترسی.' );
		}

		if ( ! isset( $_POST['fms_add_reward_nonce'] ) || ! wp_verify_nonce( $_POST['fms_add_reward_nonce'], 'fms_add_reward_action' ) ) {
			wp_die( 'خطای امنیتی. لطفاً فرم را مجدداً ارسال نمایید.' );
		}

		global $wpdb;
		$rewards_table = $wpdb->prefix . 'fms_rewards';

		$reward_id    = isset( $_POST['reward_id'] ) ? intval( $_POST['reward_id'] ) : 0;
		$title        = sanitize_text_field( $_POST['reward_title'] );
		$type         = sanitize_text_field( $_POST['reward_type'] );
		$price        = floatval( $_POST['reward_price'] );
		$description  = isset( $_POST['reward_description'] ) ? sanitize_textarea_field( $_POST['reward_description'] ) : '';
		$icon_url     = isset( $_POST['reward_icon'] ) ? sanitize_text_field( $_POST['reward_icon'] ) : '🎁';
		$status       = isset( $_POST['reward_status'] ) && in_array( $_POST['reward_status'], array( 'active', 'draft' ) ) ? $_POST['reward_status'] : 'active';
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-rewards' );

		// پردازش اعضای مجاز پاداش (هدفمندی و سهم برابر WP-14.2.1)
		$target_mode  = isset( $_POST['reward_target_mode'] ) ? sanitize_text_field( $_POST['reward_target_mode'] ) : 'all';
		$target_users = null;
		if ( 'custom' === $target_mode && ! empty( $_POST['target_users'] ) && is_array( $_POST['target_users'] ) ) {
			$target_users = implode( ',', array_values( array_filter( array_map( 'intval', $_POST['target_users'] ) ) ) );
		}

		// پردازش تاریخ انقضا (در صورت تنظیم)
		$expiry = NULL;
		$jy = isset( $_POST['expiry_year'] ) ? intval( $_POST['expiry_year'] ) : 0;
		$jm = isset( $_POST['expiry_month'] ) ? intval( $_POST['expiry_month'] ) : 0;
		$jd = isset( $_POST['expiry_day'] ) ? intval( $_POST['expiry_day'] ) : 0;

		if ( $jy > 0 && $jm > 0 && $jd > 0 ) {
			list( $gy, $gm, $gd ) = self::jalali_to_gregorian( $jy, $jm, $jd );
			$expiry = sprintf( "%04d-%02d-%02d 23:59:59", $gy, $gm, $gd );
		}

		$data = array(
			'title'       => $title,
			'type'        => $type,
			'price'       => $price,
			'status'      => $status,
		);
		$format = array( '%s', '%s', '%f', '%s' );

		// بررسی دینامیک وجود ستون‌های توضیحات، آیکون، انقضا و اعضای مجاز در دیتابیس
		$cols = $wpdb->get_col( "DESC {$rewards_table}", 0 );
		if ( in_array( 'description', $cols ) ) {
			$data['description'] = $description;
			$format[] = '%s';
		}
		if ( in_array( 'icon', $cols ) ) {
			$data['icon'] = $icon_url;
			$format[] = '%s';
		}
		if ( in_array( 'deadline', $cols ) ) {
			$data['deadline'] = $expiry;
			$format[] = '%s';
		}
		if ( in_array( 'target_users', $cols ) ) {
			$data['target_users'] = $target_users;
			$format[] = '%s';
		}

		if ( $reward_id > 0 ) {
			$wpdb->update( $rewards_table, $data, array( 'id' => $reward_id ), $format, array( '%d' ) );
			$msg = 'reward_updated';
		} else {
			$wpdb->insert( $rewards_table, $data, $format );
			$msg = 'reward_added';
		}

// ریدایرکت اصلاح‌شده و حفظ قطعی تب فروشگاه درون کادر (مورد ۱۰ چک‌لیست)
		$redirect_clean  = remove_query_arg( array( 'message', 'reward_saved', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-rewards' ), $redirect_clean );
		
		// در صورتی که نشانی پیشخوان ادمین بود، بازگشت به تب فروشگاه حفظ شود
		if ( false !== strpos( $redirect_target, 'tab=' ) || false !== strpos( $redirect_target, 'page=fms-rewards' ) ) {
			$redirect_target = add_query_arg( 'active_tab', 'tab-parent-rewards', $redirect_target );
		}
		
		wp_safe_redirect( $redirect_target );
		exit;
	}

	/**
	 * پردازش حذف پاداش از فروشگاه
	 */
	public static function handle_delete_reward() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) {
			wp_die( 'عدم دسترسی.' );
		}

		if ( ! isset( $_POST['fms_delete_reward_nonce'] ) || ! wp_verify_nonce( $_POST['fms_delete_reward_nonce'], 'fms_delete_reward_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$rewards_table = $wpdb->prefix . 'fms_rewards';
		$reward_id     = intval( $_POST['delete_reward_id'] );
		$redirect_url  = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-rewards' );

		if ( $reward_id > 0 ) {
			$wpdb->delete( $rewards_table, array( 'id' => $reward_id ), array( '%d' ) );
		}

$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-tasks' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}

	/**
	 * دریافت تنظیمات قوانین وظایف و زمان‌بندی با مقادیر پیش‌فرض (v1.3.0)
	 */
	public static function get_tasks_rules_settings() {
		$defaults = array(
			'slots' => array(
				'morning'   => array( 'title' => 'صبحگاه', 'start' => '05:00', 'end' => '12:00', 'active' => 1 ),
				'afternoon' => array( 'title' => 'عصرگاه', 'start' => '12:00', 'end' => '17:00', 'active' => 1 ),
				'evening'   => array( 'title' => 'غروب',   'start' => '17:00', 'end' => '21:00', 'active' => 1 ),
				'night'     => array( 'title' => 'شبانگاه', 'start' => '21:00', 'end' => '05:00', 'active' => 1 ),
			),
			'max_deviation_percent' => 20, // درصد سقف مجاز انحراف زمان
			'cron_hour'             => 23, // ساعت اجرای کران تولید کارهای فردا
			'auto_approve_hours'    => 48, // مهلت تایید خودکار
		);

		$saved = get_option( 'fms_tasks_rules', array() );
		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * پردازش امن ذخیره تنظیمات قوانین وظایف و زمان‌بندی (v1.3.0)
	 */
	public static function handle_save_tasks_rules() {
		FMS_Auth::check_parent_access();

		if ( ! isset( $_POST['fms_tasks_rules_nonce'] ) || ! wp_verify_nonce( $_POST['fms_tasks_rules_nonce'], 'fms_tasks_rules_action' ) ) {
			wp_die( 'خطای امنیتی اعتبار سنجی.' );
		}

		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-settings&tab=schedule' );

		$slots = array();
		if ( isset( $_POST['slots'] ) && is_array( $_POST['slots'] ) ) {
			foreach ( $_POST['slots'] as $key => $slot_data ) {
				$key = sanitize_key( $key );
				$slots[ $key ] = array(
					'title'  => sanitize_text_field( $slot_data['title'] ),
					'start'  => sanitize_text_field( $slot_data['start'] ),
					'end'    => sanitize_text_field( $slot_data['end'] ),
					'active' => isset( $slot_data['active'] ) ? 1 : 0,
				);
			}
		}

		$max_deviation = isset( $_POST['max_deviation_percent'] ) ? max( 0, min( 100, intval( $_POST['max_deviation_percent'] ) ) ) : 20;
		$cron_hour     = isset( $_POST['cron_hour'] ) ? max( 0, min( 23, intval( $_POST['cron_hour'] ) ) ) : 23;
		$auto_approve  = isset( $_POST['auto_approve_hours'] ) ? max( 12, min( 168, intval( $_POST['auto_approve_hours'] ) ) ) : 48;

		$settings = array(
			'slots'                 => $slots,
			'max_deviation_percent' => $max_deviation,
			'cron_hour'             => $cron_hour,
			'auto_approve_hours'    => $auto_approve,
		);

update_option( 'fms_tasks_rules', $settings );

		$redirect_clean  = remove_query_arg( array( 'message', 'settings_saved' ), $redirect_url );
		$redirect_target = add_query_arg( 'message', 'tasks_rules_saved', $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}

	/**
	 * پردازش هوشمند ارزیابی والدین (نسخه ۱.۲: ارزشیابی توصیفی ۵ سطحی، یادداشت مربی‌گری و آیین گفت‌وگو)
	 */
	public static function handle_evaluate_task() {
		// پشتیبانی از نقش والد (مدیر وردپرس یا دارای متادیتای parent)
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) wp_die( 'عدم دسترسی.' );

		if ( ! isset( $_POST['fms_eval_nonce'] ) || ! wp_verify_nonce( $_POST['fms_eval_nonce'], 'fms_eval_action' ) ) wp_die( 'خطای امنیتی.' );

		global $wpdb;
		$logs_table         = $wpdb->prefix . 'fms_task_logs';
		$tasks_table        = $wpdb->prefix . 'fms_tasks';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		$log_id          = intval( $_POST['log_id'] );
		$eval_action     = sanitize_text_field( $_POST['eval_action'] ); // approve, approve_2x, reject, lets_talk
		$rating_tier     = isset( $_POST['rating_tier'] ) ? intval( $_POST['rating_tier'] ) : 5;
		$parent_feedback = isset( $_POST['parent_feedback'] ) ? sanitize_textarea_field( $_POST['parent_feedback'] ) : '';
		$redirect_url    = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-dashboard' );

		// واکشی لاگ مورد ارزیابی
		$log = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$logs_table} WHERE id = %d AND status IN ('pending', 'in_progress', 'needs_revision')", $log_id ) );
		if ( ! $log ) wp_die( 'این کار یافت نشد یا قبلاً ارزیابی شده است.' );

		// عملیات «بیا با هم صحبت کنیم» (اصلاح ۱۵ چک‌لیست v1.2)
		if ( 'lets_talk' === $eval_action ) {
			$feedback_note = ! empty( $parent_feedback ) ? $parent_feedback : 'عزیزم، بیا سر فرصت در دورهمی شبانه چند دقیقه درباره این کار با هم گفت‌وگو کنیم. ❤️';
			$wpdb->update(
				$logs_table,
				array(
					'status'          => 'needs_revision',
					'rating_tier'     => 1,
					'parent_feedback' => $feedback_note,
				),
				array( 'id' => $log_id )
			);
			$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
			wp_safe_redirect( add_query_arg( array( 'message' => 'lets_talk_scheduled', 'active_tab' => 'tab-parent-approvals' ), $redirect_clean ) );
			exit;
		}

		if ( 'reject' === $eval_action ) {
			// رد کردن کار
			$wpdb->update(
				$logs_table,
				array(
					'status'          => 'rejected',
					'parent_rating'   => 0,
					'rating_tier'     => 1,
					'parent_feedback' => $parent_feedback,
				),
				array( 'id' => $log_id )
			);
			$msg = 'rejected';
		} elseif ( 'approve' === $eval_action || 'approve_2x' === $eval_action ) {

			// خواندن مقادیر ویرایش‌شده زمان و سختی کارشناسی والد در صورت ارسال
			$eval_time       = isset( $_POST['eval_time'] ) ? intval( $_POST['eval_time'] ) : intval( $log->claimed_time );
			$eval_difficulty = isset( $_POST['eval_difficulty'] ) ? floatval( $_POST['eval_difficulty'] ) : 1.0;

			if ( $log->task_id > 0 ) {
				$wpdb->update( $tasks_table, array( 'difficulty_multiplier' => $eval_difficulty, 'max_time_allowed' => $eval_time ), array( 'id' => $log->task_id ) );
			}

			// خودارزیابی فرزند (نگاشت درصدی یا سطحی)
			$self_tier = 0;
			if ( ! empty( $log->self_rating ) ) {
				$sr = intval( $log->self_rating );
				$self_tier = ( $sr <= 5 ) ? $sr : ( $sr <= 50 ? 2 : ( $sr <= 75 ? 3 : ( $sr <= 90 ? 4 : 5 ) ) );
			}

			$is_voluntary = ! empty( $log->is_voluntary );

			// محاسبه جامع از طریق هسته محاسباتی نسخه ۱.۲
			$calc = FMS_Core::calculate_points_v12(
				$log->task_id,
				$eval_time,
				$rating_tier,
				$self_tier,
				$is_voluntary,
				$eval_time
			);

			// اگر سطح ۱ انتخاب شده باشد، کار نیازمند بازبینی می‌شود (اصلاح ۱۳)
			if ( 1 === $rating_tier || 'needs_revision' === $calc['status_override'] ) {
				$wpdb->update(
					$logs_table,
					array(
						'status'          => 'needs_revision',
						'rating_tier'     => 1,
						'claimed_time'    => $eval_time,
						'final_points'    => 0.00,
						'parent_feedback' => ! empty( $parent_feedback ) ? $parent_feedback : 'نیازمند بازبینی و هماهنگی مجدد.',
					),
					array( 'id' => $log_id )
				);
				$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
				wp_safe_redirect( add_query_arg( array( 'message' => 'needs_revision', 'active_tab' => 'tab-parent-approvals' ), $redirect_clean ) );
				exit;
			}

$share_ratio   = ( isset( $log->share_percent ) && $log->share_percent > 0 ) ? ( floatval( $log->share_percent ) / 100 ) : 1.0;
			$base_points   = round( floatval( $calc['final_coins'] ) * $share_ratio, 2 );
			$reputation_xp = intval( round( intval( $calc['reputation_xp'] ) * $share_ratio ) );

			// بونوس هم‌افزایی کار تیمی (+۲۰٪ Synergy Bonus - اصلاح ۲۳ چک‌لیست v1.2)
			$synergy_bonus = 0.0;
			$task_is_shared = false;
			if ( $log->task_id > 0 ) {
				$task_is_shared = (int) $wpdb->get_var( $wpdb->prepare( "SELECT is_shared FROM {$tasks_table} WHERE id = %d", $log->task_id ) ) === 1;
			}
			if ( $task_is_shared && $base_points > 0 ) {
				$synergy_bonus = round( $base_points * 0.20, 2 ); // ۲۰٪ مازاد هم‌افزایی
			}

			$bonus_points      = 0.0;
			$is_surprise_bonus = 0;
			if ( 'approve_2x' === $eval_action ) {
				$bonus_points      = $base_points; // ۱۰۰٪ پاداش مازاد شگفت‌انگیز
				$is_surprise_bonus = 1;
			}

			$total_awarded = $base_points + $bonus_points + $synergy_bonus;

			// به‌روزرسانی لاگ با سطح ارزشیابی توصیفی و بازخورد والد
			$wpdb->update(
				$logs_table,
				array(
					'status'             => 'parent_approved',
					'rating_tier'        => $rating_tier,
					'parent_rating'      => $rating_tier * 20,
					'claimed_time'       => $eval_time,
					'final_points'       => $total_awarded,
					'parent_feedback'    => $parent_feedback,
					'is_surprise_bonus'  => $is_surprise_bonus,
				),
				array( 'id' => $log_id )
			);

// اعمال قانون تنفس مالی ۵۰٪ بر امتیاز جدید (اقدام WP-07 v1.3.0)
			$restructured = array( 'free_income' => $total_awarded, 'deducted_debt' => 0.0 );
			if ( class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'apply_debt_restructuring' ) && $total_awarded > 0 ) {
				$restructured = FMS_Core::apply_debt_restructuring( $log->user_id, $total_awarded );
			}
			$final_wallet_credit = (float) $restructured['free_income'];

			// به‌روزرسانی کیف پول و گیمیفیکیشن با قاعده کف محفوظ دستاورد (v1.4.2)
			$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $log->user_id ) );
			if ( $wallet ) {
				$new_balance = floatval( $wallet->balance ) + $final_wallet_credit;
				$new_total   = floatval( $wallet->total_earned ) + $total_awarded;
				$new_xp      = intval( $wallet->reputation_xp ) + $reputation_xp;
				$new_streak  = intval( $wallet->current_streak ) + 1;
				$old_level   = isset( $wallet->level ) ? max( 1, intval( $wallet->level ) ) : 1;

				// استخراج سطوح ۱۱‌گانه مصوب
				$levels_settings = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_levels_settings' )
					? FMS_Admin::get_levels_settings()
					: (array) get_option( 'fms_levels_settings', array() );

				$historical_score = $new_total + $new_xp;
				$calculated_level = 1;

				if ( ! empty( $levels_settings ) && is_array( $levels_settings ) ) {
					$rev_levels = $levels_settings;
					krsort( $rev_levels );
					foreach ( $rev_levels as $lvl_num => $lvl_data ) {
						$min_pts    = isset( $lvl_data['min_points'] ) ? floatval( $lvl_data['min_points'] ) : 0;
						$min_streak = isset( $lvl_data['min_streak'] ) ? intval( $lvl_data['min_streak'] ) : 0;

						if ( $historical_score >= $min_pts && $new_streak >= $min_streak ) {
							$calculated_level = intval( $lvl_num );
							break;
						}
					}
				}

				// قانون طلایی: سطح هرگز به عقب بازنمی‌گردد
				$final_level   = max( $old_level, $calculated_level );
				$current_floor = isset( $levels_settings[ $final_level ]['min_streak'] ) ? intval( $levels_settings[ $final_level ]['min_streak'] ) : 0;

				$wpdb->update(
					$wallets_table,
					array(
						'balance'        => $new_balance,
						'total_earned'   => $new_total,
						'reputation_xp'  => $new_xp,
						'current_streak' => $new_streak,
						'streak_floor'   => $current_floor,
						'level'          => $final_level,
					),
					array( 'user_id' => $log->user_id )
				);
			} else {
				$wpdb->insert(
					$wallets_table,
					array(
						'user_id'        => $log->user_id,
						'balance'        => $total_awarded,
						'total_earned'   => $total_awarded,
						'reputation_xp'  => $reputation_xp,
						'current_streak' => 1,
						'streak_freezes' => 1,
						'level'          => 1,
					)
				);
			}

			// سند اول: امتیاز دستمزد پایه و کیفیت کار
			if ( $base_points > 0 ) {
				$desc_extra = '';
				if ( 'gold' === $calc['honesty_bonus_tier'] ) {
					$desc_extra = ' (شامل پاداش طلایی صداقت)';
				} elseif ( 'silver' === $calc['honesty_bonus_tier'] ) {
					$desc_extra = ' (شامل پاداش نقره‌ای صداقت)';
				}

				$wpdb->insert(
					$transactions_table,
					array(
						'user_id'      => $log->user_id,
						'type'         => 'earn',
						'amount'       => $base_points,
						'reference_id' => $log_id,
						'description'  => 'تایید کار با ارزشیابی سطح ' . $rating_tier . $desc_extra,
						'created_at'   => current_time( 'mysql' ),
					)
				);
			}

// سند دوم: پاداش شگفت‌انگیز والدین (2x)
			if ( $bonus_points > 0 ) {
				$wpdb->insert(
					$transactions_table,
					array(
						'user_id'      => $log->user_id,
						'type'         => 'earn',
						'amount'       => $bonus_points,
						'reference_id' => $log_id,
						'description'  => '🎁 پاداش شگفت‌انگیز والدین (۲x)',
						'created_at'   => current_time( 'mysql' ),
					)
				);
			}

			// سند سوم: ثبت بونوس هم‌افزایی کار تیمی (+۲۰٪ Synergy Bonus - اصلاح ۲۳)
			if ( $synergy_bonus > 0 ) {
				$wpdb->insert(
					$transactions_table,
					array(
						'user_id'      => $log->user_id,
						'type'         => 'earn',
						'amount'       => $synergy_bonus,
						'reference_id' => $log_id,
						'description'  => '🤝 پاداش هم‌افزایی کار تیمی (+۲۰٪ Synergy Bonus)',
						'created_at'   => current_time( 'mysql' ),
					)
				);
			}

			$msg = 'approved';
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-approvals' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}



/**
	 * پردازش تایید یا رد درخواست وام با امکان ویرایش مبلغ، مهلت و تعداد اقساط (مورد ۱۳ چک‌لیست)
	 */
	public static function handle_approve_loan() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		$is_ajax     = wp_doing_ajax();

		if ( ! $is_parent ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'عدم دسترسی مجاز.' ) );
			}
			wp_die( 'عدم دسترسی.' );
		}
		
		if ( ! isset( $_POST['fms_approve_loan_nonce'] ) || ! wp_verify_nonce( $_POST['fms_approve_loan_nonce'], 'fms_approve_loan_action' ) ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'خطای امنیتی اعتبار نانس.' ) );
			}
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$loans_table        = $wpdb->prefix . 'fms_loans';
		$installments_table = $wpdb->prefix . 'fms_loan_installments';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		$loan_id      = isset( $_POST['loan_id'] ) ? intval( $_POST['loan_id'] ) : 0;
		$decision     = isset( $_POST['loan_decision'] ) ? sanitize_text_field( $_POST['loan_decision'] ) : 'approve';
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-loans' );

		$loan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$loans_table} WHERE id = %d AND status = 'pending'", $loan_id ) );
		if ( ! $loan ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'وام یافت نشد یا قبلاً بررسی شده است.' ) );
			}
			wp_die( 'وام یافت نشد یا قبلاً بررسی شده است.' );
		}

		if ( $decision === 'reject' ) {
			$wpdb->update( $loans_table, array( 'status' => 'rejected' ), array( 'id' => $loan_id ) );
			$msg = 'loan_rejected';

			if ( $is_ajax ) {
				wp_send_json_success( array(
					'message' => '❌ درخواست وام با موفقیت رد شد.',
					'loan_id' => $loan_id,
					'action'  => 'rejected'
				) );
			}
		} elseif ( $decision === 'approve' ) {
			// مقادیر ویرایش‌شده توسط والد (مورد ۱۳)
			$amount       = isset( $_POST['approved_amount'] ) ? floatval( $_POST['approved_amount'] ) : floatval( $loan->amount );
			$weeks        = isset( $_POST['approved_weeks'] ) ? max( 1, intval( $_POST['approved_weeks'] ) ) : intval( $loan->repayment_weeks );
			$installments = isset( $_POST['approved_installments'] ) ? max( 1, intval( $_POST['approved_installments'] ) ) : 1;

			$first_due_date = date( 'Y-m-d H:i:s', strtotime( '+' . round( $weeks / $installments, 1 ) . ' weeks' ) );
			$final_due_date = date( 'Y-m-d H:i:s', strtotime( '+' . $weeks . ' weeks' ) );

			// به‌روزرسانی مشخصات وام
			$wpdb->update( 
				$loans_table, 
				array( 
					'amount'             => $amount,
					'repayment_weeks'    => $weeks,
					'installments_count' => $installments,
					'status'             => 'active', 
					'due_date'           => $final_due_date 
				), 
				array( 'id' => $loan_id ) 
			);

			// ایجاد رکوردهای اقساط در جدول wp_fms_loan_installments
			$installment_amount = round( $amount / $installments, 2 );
			$days_interval      = round( ( $weeks * 7 ) / $installments );

			for ( $i = 1; $i <= $installments; $i++ ) {
				$inst_due = date( 'Y-m-d H:i:s', strtotime( '+' . ( $i * $days_interval ) . ' days' ) );
				// برای قسط آخر کسری گرد کردن لحاظ می‌شود
				$inst_amt = ( $i === $installments ) ? ( $amount - ( $installment_amount * ( $installments - 1 ) ) ) : $installment_amount;

				$wpdb->insert(
					$installments_table,
					array(
						'loan_id'            => $loan_id,
						'installment_number' => $i,
						'amount'             => $inst_amt,
						'due_date'           => $inst_due,
						'status'             => 'pending'
					),
					array( '%d', '%d', '%f', '%s', '%s' )
				);
			}

			// واریز به کیف پول فرزند
			$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance + %f WHERE user_id = %d", $amount, $loan->user_id ) );

			// ثبت تراکنش در دفتر کل
			$wpdb->insert( $transactions_table, array(
				'user_id'      => $loan->user_id,
				'type'         => 'loan_get',
				'amount'       => $amount,
				'reference_id' => $loan_id,
				'description'  => 'دریافت وام امتیازی از والدین (' . $installments . ' قسط)',
				'created_at'   => current_time( 'mysql' )
			) );
			$msg = 'loan_approved';

			if ( $is_ajax ) {
				wp_send_json_success( array(
					'message' => '✅ وام با موفقیت تایید و مبلغ به کیف پول فرزند واریز شد.',
					'loan_id' => $loan_id,
					'action'  => 'approved'
				) );
			}
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-loans' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}
/**
	 * پردازش ایجاد عضو جدید یا ویرایش اعضای خانواده
	 */
	public static function handle_save_member() {
		// دسترسی: مدیر وردپرس یا کاربری که نقش والد دارد
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) {
			wp_die( 'شما اجازه دسترسی به این بخش را ندارید.' );
		}

		if ( ! isset( $_POST['fms_member_nonce'] ) || ! wp_verify_nonce( $_POST['fms_member_nonce'], 'fms_save_member_action' ) ) {
			wp_die( 'خطای امنیتی. لطفاً فرم را دوباره بارگذاری کنید.' );
		}

$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-settings&tab=members' );
		$is_create    = isset( $_POST['fms_member_action_type'] ) && $_POST['fms_member_action_type'] === 'create';
		$family_role  = isset( $_POST['member_family_role'] ) && $_POST['member_family_role'] === 'parent' ? 'parent' : 'child';
		$age_group    = isset( $_POST['member_age_group'] ) && in_array( $_POST['member_age_group'], array( 'kid', 'teen' ) ) ? $_POST['member_age_group'] : 'kid';
		$avatar       = sanitize_text_field( $_POST['member_avatar'] );

		if ( $is_create ) {
			$username     = sanitize_user( $_POST['member_username'] );
			$display_name = sanitize_text_field( $_POST['member_display_name'] );
			$password     = $_POST['member_password'];

			if ( empty( $username ) || empty( $password ) ) {
				wp_die( 'نام کاربری و رمز عبور الزامی است.' );
			}

			if ( username_exists( $username ) ) {
				wp_safe_redirect( add_query_arg( 'member_error', 'user_exists', $redirect_url ) );
				exit;
			}

			$user_id = wp_create_user( $username, $password, $username . '@khaneyema.local' );
			if ( is_wp_error( $user_id ) ) {
				wp_die( $user_id->get_error_message() );
			}

			wp_update_user( array(
				'ID'           => $user_id,
				'display_name' => ! empty( $display_name ) ? $display_name : $username,
				'role'         => 'subscriber'
			) );

			// ذخیره نقش در خانواده، رده سنی و آواتار
			update_user_meta( $user_id, 'fms_family_role', $family_role );
			update_user_meta( $user_id, 'fms_age_group', $age_group );
			update_user_meta( $user_id, 'fms_avatar', ! empty( $avatar ) ? $avatar : ( $family_role === 'parent' ? '👑' : '🚀' ) );

			// ایجاد کیف پول اولیه
			global $wpdb;
			$wallets_table = $wpdb->prefix . 'fms_wallets';
			$wpdb->replace(
				$wallets_table,
				array( 'user_id' => $user_id, 'balance' => 0.00, 'total_earned' => 0.00, 'current_streak' => 0, 'level' => 1 ),
				array( '%d', '%f', '%f', '%d', '%d' )
			);

			wp_safe_redirect( add_query_arg( 'member_added', '1', $redirect_url ) );
			exit;

		} else {
			// ویرایش عضو موجود
			$user_id      = intval( $_POST['member_user_id'] );
			$display_name = sanitize_text_field( $_POST['member_display_name'] );

			if ( $user_id > 0 ) {
				if ( ! empty( $display_name ) ) {
					wp_update_user( array(
						'ID'           => $user_id,
						'display_name' => $display_name,
					) );
				}

				update_user_meta( $user_id, 'fms_family_role', $family_role );
				update_user_meta( $user_id, 'fms_age_group', $age_group );
				update_user_meta( $user_id, 'fms_avatar', $avatar );

				if ( ! empty( $_POST['member_new_pass'] ) ) {
					wp_set_password( $_POST['member_new_pass'], $user_id );
				}
			}

			wp_safe_redirect( add_query_arg( 'member_updated', '1', $redirect_url ) );
			exit;
		}
	}

/**
	 * پردازش حذف امن عضو خانواده با تراکنش اتمیک دیتابیس (اصلاح ۱۸ چک‌لیست)
	 */
	public static function handle_delete_member() {
		FMS_Auth::check_parent_access();

		if ( ! isset( $_POST['fms_delete_nonce'] ) || ! wp_verify_nonce( $_POST['fms_delete_nonce'], 'fms_delete_member_action' ) ) {
			wp_die( 'خطای امنیتی. لطفاً دوباره تلاش کنید.' );
		}

		$current_uid  = get_current_user_id();
		$user_id      = intval( $_POST['delete_user_id'] );
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		// جلوگیری از حذف خود کاربر جاری
		if ( $user_id === $current_uid ) {
			wp_die( 'شما نمی‌توانید حساب کاربری خودتان را حذف کنید!' );
		}

		// جلوگیری از حذف مدیر اصلی وردپرس توسط والدهای غیرمدیر
		if ( user_can( $user_id, 'manage_options' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( 'امکان حذف مدیر ارشد سیستم وجود ندارد.' );
		}

		global $wpdb;

		// آغاز تراکنش امن دیتابیس
		$wpdb->query( 'START TRANSACTION' );

		try {
			// ۱. پاک‌سازی کیف پول
			$wpdb->delete( $wpdb->prefix . 'fms_wallets', array( 'user_id' => $user_id ), array( '%d' ) );

			// ۲. پاک‌سازی دفتر کل تراکنش‌ها
			$wpdb->delete( $wpdb->prefix . 'fms_transactions', array( 'user_id' => $user_id ), array( '%d' ) );

			// ۳. پاک‌سازی لاگ وظایف
			$wpdb->delete( $wpdb->prefix . 'fms_task_logs', array( 'user_id' => $user_id ), array( '%d' ) );

			// ۴. پاک‌سازی درخواست‌های نقد کردن
			$wpdb->delete( $wpdb->prefix . 'fms_cashouts', array( 'user_id' => $user_id ), array( '%d' ) );

			// ۵. پاک‌سازی وام‌ها و اقساط وابسته
			$user_loan_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}fms_loans WHERE user_id = %d", $user_id ) );
			if ( ! empty( $user_loan_ids ) ) {
				$placeholders = implode( ',', array_map( 'intval', $user_loan_ids ) );
				$wpdb->query( "DELETE FROM {$wpdb->prefix}fms_loan_installments WHERE loan_id IN ($placeholders)" );
			}
			$wpdb->delete( $wpdb->prefix . 'fms_loans', array( 'user_id' => $user_id ), array( '%d' ) );

			// ۶. پاک‌سازی انتقال‌های P2P
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}fms_p2p_transfers WHERE sender_id = %d OR receiver_id = %d", $user_id, $user_id ) );

			// ۷. پاک‌سازی خریدهای پاداش
			$wpdb->delete( $wpdb->prefix . 'fms_purchases', array( 'user_id' => $user_id ), array( '%d' ) );

			// ۸. حذف حساب کاربری از پایگاه داده وردپرس
			require_once( ABSPATH . 'wp-admin/includes/user.php' );
			$deleted = wp_delete_user( $user_id );

			if ( ! $deleted ) {
				throw new Exception( 'خطا در حذف کاربر وردپرس.' );
			}

			// تایید و ثبت نهایی تغییرات
			$wpdb->query( 'COMMIT' );
			$msg = 'member_deleted';

		} catch ( Exception $e ) {
			// بازگردانی کامل تغییرات در صورت بروز هرگونه خطا
			$wpdb->query( 'ROLLBACK' );
			wp_die( 'خطا در حذف امن عضو خانواده: ' . esc_html( $e->getMessage() ) );
		}

		wp_safe_redirect( add_query_arg( 'member_deleted', '1', $redirect_url ) );
		exit;
	}

	/**
	 * پردازش لغو کار (تغییر وضعیت به لغوشده)
	 */
	public static function handle_cancel_task() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		
		if ( ! $is_parent ) {
			wp_die( 'عدم دسترسی.' );
		}

		if ( ! isset( $_POST['fms_cancel_task_nonce'] ) || ! wp_verify_nonce( $_POST['fms_cancel_task_nonce'], 'fms_cancel_task_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$tasks_table = $wpdb->prefix . 'fms_tasks';
		$task_id     = intval( $_POST['task_id'] );

		// تغییر وضعیت کار به cancelled (لغو شده)
		$wpdb->update( 
			$tasks_table, 
			array( 'status' => 'cancelled' ), 
			array( 'id' => $task_id ),
			array( '%s' ),
			array( '%d' )
		);

		$redirect_url = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( $_SERVER['HTTP_REFERER'] ) : admin_url( 'admin.php?page=fms-tasks' );
		wp_safe_redirect( add_query_arg( 'task_cancelled', '1', $redirect_url ) );
		exit;
	}
		/**
	 * پردازش تایید و قیمت‌گذاری پاداش پیشنهادی فرزند
	 */
	public static function handle_approve_suggestion() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) wp_die( 'عدم دسترسی.' );

		global $wpdb;
		$reward_id = intval($_POST['reward_id']);
		$price     = floatval($_POST['reward_price']);
		$action    = sanitize_text_field($_POST['suggestion_action']); // approve یا reject
		$redirect_url = esc_url_raw($_POST['redirect_url']);

		if ($action === 'approve') {
			$wpdb->update( $wpdb->prefix . 'fms_rewards', array('price' => $price, 'status' => 'active'), array('id' => $reward_id) );
		} else {
			$wpdb->delete( $wpdb->prefix . 'fms_rewards', array('id' => $reward_id) );
		}
		wp_safe_redirect( $redirect_url );
		exit;
	}


/**
	 * پردازش تسویه دستی و کسر امتیاز با اصلاح ریدایرکت و ایجکس (مورد ۱۶ چک‌لیست)
	 */
	public static function handle_cashout_points() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		$is_ajax     = wp_doing_ajax();

		if ( ! $is_parent ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'عدم دسترسی مجاز.' ) );
			}
			wp_die( 'عدم دسترسی.' );
		}

		// بررسی امنیتی نانس فرم دستی
		$nonce_valid = false;
		if ( isset( $_POST['fms_cashout_manual_nonce'] ) && wp_verify_nonce( $_POST['fms_cashout_manual_nonce'], 'fms_cashout_manual_action' ) ) {
			$nonce_valid = true;
		} elseif ( isset( $_POST['fms_cashout_nonce'] ) && wp_verify_nonce( $_POST['fms_cashout_nonce'], 'fms_cashout_action' ) ) {
			$nonce_valid = true;
		}

		if ( ! $nonce_valid ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'خطای اعتبارسنجی نانس امنیتی.' ) );
			}
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$child_id     = isset( $_POST['child_id'] ) ? intval( $_POST['child_id'] ) : 0;
		$points       = isset( $_POST['cashout_amount'] ) ? floatval( $_POST['cashout_amount'] ) : 0.0;
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-ledger' );

		if ( $child_id <= 0 || $points <= 0 ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'مقدار امتیاز یا فرزند انتخاب‌شده نامعتبر است.' ) );
			}
			$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
			wp_safe_redirect( add_query_arg( array( 'message' => 'cashout_error', 'active_tab' => 'tab-parent-wallet' ), $redirect_clean ) );
			exit;
		}

		$wallets_table = $wpdb->prefix . 'fms_wallets';
		$wallet        = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $child_id ) );

		if ( ! $wallet || $wallet->balance < $points ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'موجودی آزاد فرزند کمتر از میزان درخواستی است!' ) );
			}
			$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
			wp_safe_redirect( add_query_arg( array( 'message' => 'cashout_error', 'active_tab' => 'tab-parent-wallet' ), $redirect_clean ) );
			exit;
		}

		// کسر موجودی و ثبت سند در دفتر کل
		$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d", $points, $child_id ) );
		
		$rate         = floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) );
		$currency     = get_option( 'fms_point_currency_unit', 'تومان' );
		$toman_amount = number_format( $points * $rate );

		$wpdb->insert( $wpdb->prefix . 'fms_transactions', array(
			'user_id'     => $child_id,
			'type'        => 'cashout',
			'amount'      => -$points,
			'description' => 'تسویه دستی و کسر امتیاز توسط والد (معادل ' . $toman_amount . ' ' . $currency . ')',
			'created_at'  => current_time( 'mysql' )
		) );

		if ( $is_ajax ) {
			wp_send_json_success( array(
				'message' => '⚖️ امتیاز با موفقیت کسر شد و سند مالی در دفتر کل ثبت گردید.',
				'reload'  => true
			) );
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => 'cashout_success', 'active_tab' => 'tab-parent-wallet' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}

/**
	 * پردازش بررسی، ویرایش و تایید/رد درخواست نقد کردن امتیاز فرزند (مورد ۱۷ چک‌لیست)
	 */
	public static function handle_approve_cashout() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		$is_ajax     = wp_doing_ajax();

		if ( ! $is_parent ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'عدم دسترسی مجاز.' ) );
			}
			wp_die( 'عدم دسترسی.' );
		}

		if ( ! isset( $_POST['fms_cashout_nonce'] ) || ! wp_verify_nonce( $_POST['fms_cashout_nonce'], 'fms_cashout_action' ) ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'خطای اعتبارسنجی نانس.' ) );
			}
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$cashouts_table     = $wpdb->prefix . 'fms_cashouts';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		$request_id   = isset( $_POST['cashout_id'] ) ? intval( $_POST['cashout_id'] ) : 0;
		$decision     = isset( $_POST['cashout_decision'] ) ? sanitize_text_field( $_POST['cashout_decision'] ) : 'approve';
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-ledger' );

		$req = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$cashouts_table} WHERE id = %d AND status = 'pending'", $request_id ) );
		if ( ! $req ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'درخواست یافت نشد یا قبلاً بررسی شده است.' ) );
			}
			wp_die( 'درخواست یافت نشد یا قبلاً بررسی شده است.' );
		}

		if ( $decision === 'reject' ) {
			$wpdb->update( $cashouts_table, array( 'status' => 'rejected' ), array( 'id' => $request_id ) );
			$msg = 'req_rejected';

			if ( $is_ajax ) {
				wp_send_json_success( array(
					'message'    => '❌ درخواست نقد کردن با موفقیت رد شد.',
					'cashout_id' => $request_id,
					'action'     => 'rejected'
				) );
			}
		} elseif ( $decision === 'approve' ) {
			$approved_points = isset( $_POST['approved_points'] ) ? floatval( $_POST['approved_points'] ) : floatval( $req->points_requested );
			
			$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $req->user_id ) );
			if ( ! $wallet || $wallet->balance < $approved_points ) {
				if ( $is_ajax ) {
					wp_send_json_error( array( 'message' => 'موجودی آزاد فرزند برای این میزان تسویه ناکافی است!' ) );
				}
				$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
				wp_safe_redirect( add_query_arg( array( 'message' => 'insufficient_funds', 'active_tab' => 'tab-parent-wallet' ), $redirect_clean ) );
				exit;
			}

			$rate     = floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) );
			$currency = get_option( 'fms_point_currency_unit', 'تومان' );
			$fiat     = $approved_points * $rate;

			// کسر از موجودی کیف پول فرزند
			$wpdb->query( $wpdb->prepare( "UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d", $approved_points, $req->user_id ) );

			// به‌روزرسانی درخواست نقد کردن
			$wpdb->update(
				$cashouts_table,
				array(
					'points_approved' => $approved_points,
					'amount_fiat'     => $fiat,
					'status'          => 'approved'
				),
				array( 'id' => $request_id )
			);

			// ثبت در دفتر کل تراکنش‌ها
			$wpdb->insert( $transactions_table, array(
				'user_id'      => $req->user_id,
				'type'         => 'cashout',
				'amount'       => -$approved_points,
				'reference_id' => $request_id,
				'description'  => 'تایید درخواست نقد کردن ' . $approved_points . ' امتیاز (معادل ' . number_format( $fiat ) . ' ' . $currency . ')',
				'created_at'   => current_time( 'mysql' )
			) );

			$msg = 'req_approved';

			if ( $is_ajax ) {
				wp_send_json_success( array(
					'message'    => '✅ درخواست نقد کردن تایید، موجودی کسر و در دفتر کل ثبت شد.',
					'cashout_id' => $request_id,
					'action'     => 'approved'
				) );
			}
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-wallet' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}

	/**
	 * پردازش ذخیره نرخ برابری امتیاز با ریال/تومان (مورد ۱۸ چک‌لیست)
	 */
	public static function handle_save_point_rate() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) wp_die( 'عدم دسترسی.' );

		if ( ! isset( $_POST['fms_rate_nonce'] ) || ! wp_verify_nonce( $_POST['fms_rate_nonce'], 'fms_rate_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		$rate         = floatval( $_POST['point_to_fiat_rate'] );
		$currency     = sanitize_text_field( $_POST['point_currency_unit'] );
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-ledger' );

		if ( $rate > 0 ) {
			update_option( 'fms_point_to_fiat_rate', $rate );
			update_option( 'fms_point_currency_unit', $currency );
			$msg = 'rate_saved';
		} else {
			$msg = 'rate_error';
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-wallet' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}
/**
	 * دریافت تنظیمات پویای سطوح کاربری با معماری دوگانه کودک و نوجوان (نسخه ۱.۲)
	 */
	public static function get_levels_settings() {
		$saved = get_option( 'fms_levels_settings', false );

		if ( ! empty( $saved ) && is_array( $saved ) ) {
			return $saved;
		}

		// مقادیر استاندارد پیش‌فرض با تفکیک روان‌شناختی کودک و نوجوان
		return array(
			1 => array(
				'level_number'     => 1,
				'min_points'       => 0,
				'min_streak'       => 0,
				'discount_percent' => 0,
				'kid' => array(
					'title'       => 'قهرمان نوپا',
					'badge_icon'  => '🌱',
					'storyline'   => 'هر سفر بزرگی با یک قدم مهربان و منظم آغاز می‌شود.',
					'theme_color' => '#10b981'
				),
				'teen' => array(
					'title'       => 'عضو تازه‌وارد',
					'badge_icon'  => '🚀',
					'storyline'   => 'ورود به دنیای استقلال، مسئولیت‌پذیری و عاملیت فردی.',
					'theme_color' => '#0ea5e9'
				)
			),
			2 => array(
				'level_number'     => 2,
				'min_points'       => 150,
				'min_streak'       => 3,
				'discount_percent' => 5,
				'kid' => array(
					'title'       => 'کاوشگر پرتلاش',
					'badge_icon'  => '⭐',
					'storyline'   => 'ستاره‌های خانه به احترام پشتکار روزمره‌ات می‌درخشند!',
					'theme_color' => '#3b82f6'
				),
				'teen' => array(
					'title'       => 'پیشگام منضبط',
					'badge_icon'  => '⚡',
					'storyline'   => 'انضباط در انجام تعهدات، اولین نشانه خوداتکایی و اعتماد است.',
					'theme_color' => '#6366f1'
				)
			),
			3 => array(
				'level_number'     => 3,
				'min_points'       => 350,
				'min_streak'       => 7,
				'discount_percent' => 10,
				'kid' => array(
					'title'       => 'شوالیه نظم و یاری',
					'badge_icon'  => '🛡️',
					'storyline'   => 'قلعه آرامش خانه با دست‌های توانای تو مرتب و شاداب می‌ماند.',
					'theme_color' => '#8b5cf6'
				),
				'teen' => array(
					'title'       => 'استراتژیست مسئول',
					'badge_icon'  => '🎯',
					'storyline'   => 'مدیریت زمان و حضور موثر در اهداف جمعی، از تو یک تکیه‌گاه می‌سازد.',
					'theme_color' => '#8b5cf6'
				)
			),
			4 => array(
				'level_number'     => 4,
				'min_points'       => 700,
				'min_streak'       => 14,
				'discount_percent' => 15,
				'kid' => array(
					'title'       => 'فرمانده خورشیدی',
					'badge_icon'  => '👑',
					'storyline'   => 'نور همکاری و پیشگامی تو، الگوی درخشان تمام خانه است.',
					'theme_color' => '#f59e0b'
				),
				'teen' => array(
					'title'       => 'مدیر ارشد خانواده',
					'badge_icon'  => '💎',
					'storyline'   => 'تسلط کامل بر تعهدات مالی و اجتماعی؛ شایستگی بالاترین سطح اعتماد.',
					'theme_color' => '#f59e0b'
				)
			),
			5 => array(
				'level_number'     => 5,
				'min_points'       => 1200,
				'min_streak'       => 30,
				'discount_percent' => 25,
				'kid' => array(
					'title'       => 'افسانه درخشان خانه',
					'badge_icon'  => '🏆',
					'storyline'   => 'تو روح همکاری و افتخار جاویدان خانواده ما هستی!',
					'theme_color' => '#ef4444'
				),
				'teen' => array(
					'title'       => 'سفیر افتخار و اقتدار',
					'badge_icon'  => '🪐',
					'storyline'   => 'رسیدن به اوج بلوغ فکری، تعهد تزلزل‌ناپذیر و مدیریت هوشمند زندگی.',
					'theme_color' => '#ec4899'
				)
			)
		);
	}

	/**
	 * پردازش پویا و ذخیره سطوح با آستانه‌های مشترک و هویت دوگانه کودک و نوجوان
	 */
	public static function handle_save_levels_settings() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) wp_die( 'عدم دسترسی.' );

		if ( ! isset( $_POST['fms_levels_nonce'] ) || ! wp_verify_nonce( $_POST['fms_levels_nonce'], 'fms_levels_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-ledger' );
		$levels_post  = isset( $_POST['levels'] ) && is_array( $_POST['levels'] ) ? $_POST['levels'] : array();

		$clean_settings = array();
		$index = 1;

		foreach ( $levels_post as $lvl ) {
			$min_points = isset( $lvl['min_points'] ) ? floatval( $lvl['min_points'] ) : 0;
			$min_streak = isset( $lvl['min_streak'] ) ? intval( $lvl['min_streak'] ) : 0;
			$discount   = isset( $lvl['discount_percent'] ) ? max( 0, min( 50, intval( $lvl['discount_percent'] ) ) ) : 0;

// بخش هویتی کودک
			$kid_title  = ! empty( $lvl['kid']['title'] ) ? sanitize_text_field( $lvl['kid']['title'] ) : ( 'قهرمان سطح ' . $index );
			$kid_raw_ic = ! empty( $lvl['kid']['badge_icon'] ) ? trim( $lvl['kid']['badge_icon'] ) : '🌟';
			$kid_icon   = ( filter_var( $kid_raw_ic, FILTER_VALIDATE_URL ) || strpos( $kid_raw_ic, 'action=fms_serve_media' ) !== false ) ? esc_url_raw( $kid_raw_ic ) : sanitize_text_field( $kid_raw_ic );
			$kid_story  = ! empty( $lvl['kid']['storyline'] ) ? sanitize_textarea_field( $lvl['kid']['storyline'] ) : '';
			$kid_color  = ! empty( $lvl['kid']['theme_color'] ) ? sanitize_hex_color( $lvl['kid']['theme_color'] ) : '#3b82f6';

			// بخش هویتی نوجوان
			$teen_title  = ! empty( $lvl['teen']['title'] ) ? sanitize_text_field( $lvl['teen']['title'] ) : ( 'پیشگام سطح ' . $index );
			$teen_raw_ic = ! empty( $lvl['teen']['badge_icon'] ) ? trim( $lvl['teen']['badge_icon'] ) : '⚡';
			$teen_icon   = ( filter_var( $teen_raw_ic, FILTER_VALIDATE_URL ) || strpos( $teen_raw_ic, 'action=fms_serve_media' ) !== false ) ? esc_url_raw( $teen_raw_ic ) : sanitize_text_field( $teen_raw_ic );
			$teen_story  = ! empty( $lvl['teen']['storyline'] ) ? sanitize_textarea_field( $lvl['teen']['storyline'] ) : '';
			$teen_color  = ! empty( $lvl['teen']['theme_color'] ) ? sanitize_hex_color( $lvl['teen']['theme_color'] ) : '#6366f1';

			$clean_settings[ $index ] = array(
				'level_number'     => $index,
				'min_points'       => $min_points,
				'min_streak'       => $min_streak,
				'discount_percent' => $discount,
				'kid' => array(
					'title'       => $kid_title,
					'badge_icon'  => $kid_icon,
					'storyline'   => $kid_story,
					'theme_color' => $kid_color
				),
				'teen' => array(
					'title'       => $teen_title,
					'badge_icon'  => $teen_icon,
					'storyline'   => $teen_story,
					'theme_color' => $teen_color
				),
				// سازگاری رو به عقب برای متغیرهای تک‌مقداری
				'title' => $teen_title,
				'color' => $teen_color
			);
			$index++;
		}

		if ( ! empty( $clean_settings ) ) {
			// مرتب‌سازی بر مبنای حداقل امتیاز صعودی
			uasort( $clean_settings, function( $a, $b ) {
				return $a['min_points'] <=> $b['min_points'];
			} );
			
			// بازنشانی کلیدهای مرتب ۱ تا N
			$reindexed = array();
			$n = 1;
			foreach ( $clean_settings as $row ) {
				$row['level_number'] = $n;
				$reindexed[ $n ] = $row;
				$n++;
			}

			update_option( 'fms_levels_settings', $reindexed );
			$msg = 'levels_saved';
		} else {
			$msg = 'levels_empty';
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'active_tab' => 'tab-parent-wallet' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}
/**
	 * ثبت تحویل فیزیکی پاداش توسط والد (اصلاح ۱۶ چک‌لیست)
	 */
	public static function handle_mark_delivered() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) {
			wp_die( 'عدم دسترسی.' );
		}

		if ( ! isset( $_POST['fms_mark_delivered_nonce'] ) || ! wp_verify_nonce( $_POST['fms_mark_delivered_nonce'], 'fms_mark_delivered_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$purchase_id  = intval( $_POST['purchase_id'] );
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		$wpdb->update(
			$wpdb->prefix . 'fms_purchases',
			array(
				'status'       => 'delivered',
				'delivered_at' => current_time( 'mysql' ),
			),
			array( 'id' => $purchase_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => 'item_delivered', 'active_tab' => 'tab-parent-commitments' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}

	/**
	 * ثبت پرداخت قطعی و تسویه وجه نقد به فرزند توسط والد (اصلاح ۱۶ چک‌لیست)
	 */
	public static function handle_mark_cashout_paid() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) {
			wp_die( 'عدم دسترسی.' );
		}

		if ( ! isset( $_POST['fms_mark_cashout_paid_nonce'] ) || ! wp_verify_nonce( $_POST['fms_mark_cashout_paid_nonce'], 'fms_mark_cashout_paid_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		global $wpdb;
		$cashout_id   = intval( $_POST['cashout_id'] );
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		$wpdb->update(
			$wpdb->prefix . 'fms_cashouts',
			array(
				'payout_status' => 'paid',
				'paid_at'       => current_time( 'mysql' ),
			),
			array( 'id' => $cashout_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => 'cashout_paid', 'active_tab' => 'tab-parent-commitments' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}
	/**
	 * رندر صفحه اختصاصی مدیریت رسانه‌ها
	 */
	public static function render_media() {
		self::ensure_media_directory_setup();
		self::load_view( 'media-manager.php' );
	}

	/**
	 * ساخت پوشه اختصاصی khaneye-ma-media و فایل .htaccess ضدهات‌لینک و CORS
	 */
	public static function ensure_media_directory_setup() {
		$upload = wp_upload_dir();
		$fms_dir = trailingslashit( $upload['basedir'] ) . 'khaneye-ma-media';

		if ( ! file_exists( $fms_dir ) ) {
			wp_mkdir_p( $fms_dir );
		}

		$htaccess_file = trailingslashit( $fms_dir ) . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$htaccess_content = "<IfModule mod_rewrite.c>\n" .
				"    RewriteEngine Off\n" .
				"</IfModule>\n" .
				"<IfModule mod_authz_core.c>\n" .
				"    Require all granted\n" .
				"</IfModule>\n" .
				"<IfModule !mod_authz_core.c>\n" .
				"    Order allow,deny\n" .
				"    Allow from all\n" .
				"</IfModule>\n" .
				"# حل مشکل خطای ۴۰۳ ناشی از هدرهای Referer و هات‌لینک\n" .
				"<IfModule mod_headers.c>\n" .
				"    Header set Access-Control-Allow-Origin \"*\"\n" .
				"    Header set Cross-Origin-Resource-Policy \"cross-origin\"\n" .
				"</IfModule>\n";
			file_put_contents( $htaccess_file, $htaccess_content );
		}

		$index_file = trailingslashit( $fms_dir ) . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			file_put_contents( $index_file, '<?php // Silence is golden.' );
		}
	}

	/**
	 * فیلتر مسیر آپلود وردپرس برای هدایت به پوشه اختصاصی سامانه
	 */
	public static function custom_upload_dir( $dirs ) {
		$dirs['subdir'] = '/khaneye-ma-media';
		$dirs['path']   = $dirs['basedir'] . '/khaneye-ma-media';
		$dirs['url']    = set_url_scheme( $dirs['baseurl'] . '/khaneye-ma-media', 'https' );
		return $dirs;
	}

	/**
	 * پردازش آپلود مستقیم فایل به پوشه اختصاصی
	 */
	public static function handle_upload_media() {
		FMS_Auth::check_parent_access();

		if ( ! isset( $_POST['fms_upload_nonce'] ) || ! wp_verify_nonce( $_POST['fms_upload_nonce'], 'fms_upload_media_action' ) ) {
			wp_die( 'خطای امنیتی در آپلود فایل.' );
		}

		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-media' );

		if ( ! empty( $_FILES['media_file']['name'] ) ) {
			self::ensure_media_directory_setup();

			add_filter( 'upload_dir', array( __CLASS__, 'custom_upload_dir' ) );
			require_once( ABSPATH . 'wp-admin/includes/file.php' );
			require_once( ABSPATH . 'wp-admin/includes/image.php' );

			$upload_overrides = array( 'test_form' => false );
			$movefile = wp_handle_upload( $_FILES['media_file'], $upload_overrides );
			remove_filter( 'upload_dir', array( __CLASS__, 'custom_upload_dir' ) );

			if ( $movefile && ! isset( $movefile['error'] ) ) {
				@chmod( $movefile['file'], 0644 );
				$msg = 'upload_success';
			} else {
				$msg = 'upload_failed';
			}
		} else {
			$msg = 'no_file';
		}

		wp_safe_redirect( add_query_arg( 'message', $msg, $redirect_url ) );
		exit;
	}

	/**
	 * پردازش حذف فایل از پوشه اختصاصی
	 */
	public static function handle_delete_media() {
		FMS_Auth::check_parent_access();

		if ( ! isset( $_POST['fms_del_nonce'] ) || ! wp_verify_nonce( $_POST['fms_del_nonce'], 'fms_delete_media_action' ) ) {
			wp_die( 'خطای امنیتی در حذف فایل.' );
		}

		$filename     = sanitize_file_name( $_POST['file_name'] );
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-media' );

		$upload    = wp_upload_dir();
		$file_path = trailingslashit( $upload['basedir'] ) . 'khaneye-ma-media/' . $filename;

if ( file_exists( $file_path ) && is_file( $file_path ) && ! in_array( $filename, array( '.htaccess', 'index.php' ), true ) ) {
			@unlink( $file_path );
			$msg = 'delete_success';
		} else {
			$msg = 'file_not_found';
		}

		wp_safe_redirect( add_query_arg( 'message', $msg, $redirect_url ) );
		exit;
	}

/**
	 * متصل کردن فیلتر مسیر اختصاصی هنگام آپلود فایل
	 */
	public static function intercept_media_upload( $file ) {
		self::ensure_media_directory_setup();
		add_filter( 'upload_dir', array( __CLASS__, 'custom_upload_dir' ) );
		return $file;
	}

	/**
	 * استریم مستقیم تصویر با هدرهای خروجی معتبر برای دور زدن خطای ۴۰۳ فایروال و هات‌لینک
	 */
	public static function handle_serve_media() {
		if ( empty( $_GET['file'] ) ) {
			status_header( 404 );
			exit( 'فایل مشخص نشده است.' );
		}

$raw_file   = wp_unslash( $_GET['file'] );
		$raw_file   = rawurldecode( $raw_file ); // تبدیل قطعی %2F به اسلش و رمزگشایی کاراکترهای خاص
		$upload_dir = wp_upload_dir();
		$basedir    = trailingslashit( $upload_dir['basedir'] );

		// ۱. حذف پیشوند khaneye-ma-media (با اسلش یا بدون اسلش) برای رسیدن به نام خالص
		$filename = $raw_file;
		if ( 0 === strpos( $filename, 'khaneye-ma-media/' ) ) {
			$filename = substr( $filename, 17 );
		} elseif ( 0 === strpos( $filename, 'khaneye-ma-media' ) ) {
			$filename = substr( $filename, 16 );
		}
		$filename = ltrim( $filename, '/' );

		// ۲. کاندیدهای احتمالی نام فایل
		$candidates = array(
			$filename,
			rawurldecode( $filename ),
			urldecode( $filename ),
			sanitize_file_name( $filename ),
			sanitize_file_name( rawurldecode( $filename ) )
		);

		// ۳. بازسازی کدهای هگزادسیمال بدون % (مانند D985 -> %D9%85)
		if ( preg_match( '/^([0-9a-fA-F]{2})+(\.[a-zA-Z0-9]+)$/', $filename ) || strpos( $filename, 'D8' ) !== false || strpos( $filename, 'D9' ) !== false ) {
			$name_part = pathinfo( $filename, PATHINFO_FILENAME );
			$ext_part  = pathinfo( $filename, PATHINFO_EXTENSION );
			$reconstructed = preg_replace( '/([0-9a-fA-F]{2})/', '%$1', $name_part );
			$candidates[] = urldecode( $reconstructed ) . '.' . $ext_part;
			$candidates[] = rawurldecode( $reconstructed ) . '.' . $ext_part;
		}

		$candidates = array_unique( array_filter( $candidates ) );

		$file_path = '';
		$media_dir = $basedir . 'khaneye-ma-media/';

		// ۴. جستجوی مستقیم نام‌های کاندید در پوشه اختصاصی
		foreach ( $candidates as $cand ) {
			$cand_path = $media_dir . $cand;
			if ( file_exists( $cand_path ) && is_file( $cand_path ) ) {
				$file_path = $cand_path;
				break;
			}
		}

		// ۵. جستجو در کل پوشه uploads در صورت آپلود در مسیر دیگر
		if ( empty( $file_path ) ) {
			foreach ( $candidates as $cand ) {
				$cand_rel = $basedir . ltrim( $cand, '/' );
				if ( file_exists( $cand_rel ) && is_file( $cand_rel ) ) {
					$file_path = $cand_rel;
					break;
				}
			}
		}

		// ۶. اسکن کامل پوشه اختصاصی برای تطابق نام بر اساس پسوند و کلمات کلیدی
		if ( ( empty( $file_path ) || ! file_exists( $file_path ) ) && is_dir( $media_dir ) ) {
			$dir_files = scandir( $media_dir );
			$ext_target = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
			foreach ( $dir_files as $df ) {
				if ( $df === '.' || $df === '..' || $df === '.htaccess' || $df === 'index.php' ) {
					continue;
				}
				if ( strtolower( pathinfo( $df, PATHINFO_EXTENSION ) ) === $ext_target ) {
					// تطبیق نام‌های فارسی یا مقایسه شباهت رشته‌ای
					if ( in_array( $df, $candidates, true ) || in_array( rawurldecode( $df ), $candidates, true ) ) {
						$file_path = $media_dir . $df;
						break;
					}
				}
			}
		}

		if ( ! file_exists( $file_path ) || ! is_file( $file_path ) ) {
			status_header( 404 );
			exit( 'تصویر یافت نشد.' );
		}

		$filetype  = wp_check_filetype( $file_path );
		$mime_type = ! empty( $filetype['type'] ) ? $filetype['type'] : 'image/jpeg';

		if ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: ' . $mime_type );
		header( 'Content-Length: ' . filesize( $file_path ) );
		header( 'Cache-Control: public, max-age=86400' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Cross-Origin-Resource-Policy: cross-origin' );

		readfile( $file_path );
		exit;
	}

	/**
	 * استخراج نقشه محل مصرف فایل‌های تصویری در کل پایگاه داده سامانه
	 */
	public static function get_media_usage_map() {
		global $wpdb;
		$usage_map = array();

		// ۱. جستجو در پاداش‌های فروشگاه
		$rewards = $wpdb->get_results( "SELECT id, title, icon FROM {$wpdb->prefix}fms_rewards WHERE icon IS NOT NULL AND icon != ''" );
		if ( ! empty( $rewards ) ) {
			foreach ( $rewards as $r ) {
				$filename = basename( parse_url( $r->icon, PHP_URL_PATH ) );
				if ( ! empty( $filename ) ) {
					$usage_map[ $filename ][] = array(
						'type'  => 'reward',
						'label' => '🎁 پاداش: ' . $r->title,
					);
				}
			}
		}

		// ۲. جستجو در آواتار اعضای خانواده
		$users = $wpdb->get_results( "SELECT u.ID, u.display_name, m.meta_value AS avatar FROM {$wpdb->users} u INNER JOIN {$wpdb->usermeta} m ON u.ID = m.user_id WHERE m.meta_key = 'fms_avatar' AND m.meta_value LIKE '%khaneye-ma-media%'" );
		if ( ! empty( $users ) ) {
			foreach ( $users as $u ) {
				$filename = basename( parse_url( $u->avatar, PHP_URL_PATH ) );
				if ( ! empty( $filename ) ) {
					$usage_map[ $filename ][] = array(
						'type'  => 'avatar',
						'label' => '👤 آواتار: ' . $u->display_name,
					);
				}
			}
		}

return $usage_map;
	}

/**
	 * پردازش امن اهدای امتیاز تشویقی والد به فرزند (اقدام PWALT-01 v1.3.0)
	 */
	public static function handle_parent_gift_points() {
		FMS_Auth::check_parent_access();

		$is_ajax = wp_doing_ajax();

		if ( ! isset( $_POST['fms_parent_gift_nonce'] ) || ! wp_verify_nonce( $_POST['fms_parent_gift_nonce'], 'fms_parent_gift_action' ) ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'خطای امنیتی. لطفاً دوباره تلاش کنید.' ) );
			}
			wp_die( 'خطای امنیتی. لطفاً دوباره تلاش کنید.' );
		}

		global $wpdb;
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		$child_id     = isset( $_POST['child_id'] ) ? intval( $_POST['child_id'] ) : 0;
		$amount       = isset( $_POST['gift_amount'] ) ? floatval( $_POST['gift_amount'] ) : 0.0;
		$card_theme   = isset( $_POST['card_theme'] ) ? sanitize_text_field( $_POST['card_theme'] ) : 'proud';
		$gift_note    = isset( $_POST['gift_note'] ) ? sanitize_text_field( $_POST['gift_note'] ) : '';
		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		if ( $child_id <= 0 || $amount <= 0 ) {
			if ( $is_ajax ) {
				wp_send_json_error( array( 'message' => 'لطفاً فرزند و مقدار معتبر امتیاز را انتخاب کنید.' ) );
			}
			$redirect_clean = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
			wp_safe_redirect( add_query_arg( array( 'message' => 'gift_error', 'active_tab' => 'tab-parent-wallet' ), $redirect_clean ) );
			exit;
		}

// پردازش مقصد هدیه: کیف پول آزاد یا واریز مستقیم به هدف پس‌انداز (v1.4.2)
		$gift_dest = isset( $_POST['gift_destination'] ) ? sanitize_text_field( $_POST['gift_destination'] ) : 'wallet';
		$is_to_goal = ( 0 === strpos( $gift_dest, 'goal_' ) );
		$target_goal_id = $is_to_goal ? intval( substr( $gift_dest, 5 ) ) : 0;

		$goals_table     = $wpdb->prefix . 'fms_reward_goals';
		$rewards_table   = $wpdb->prefix . 'fms_rewards';
		$notif_table     = $wpdb->prefix . 'fms_notifications';
		$purchases_table = $wpdb->prefix . 'fms_purchases';
		$goal_completed  = false;
		$goal_title      = '';

		// تم‌های نمایشی برای شرح سند مالی
		$theme_titles = array(
			'proud'     => 'مایه افتخار',
			'effort'    => 'تحسین پشتکار',
			'kindness'  => 'مهربانی و اخلاق',
			'celebrate' => 'جشن پیشرفت',
		);
		$theme_label = isset( $theme_titles[ $card_theme ] ) ? $theme_titles[ $card_theme ] : 'تشویق';

		if ( $is_to_goal && $target_goal_id > 0 ) {
			// واریز مستقیم به هدف پس‌انداز
			$goal = $wpdb->get_row( $wpdb->prepare(
				"SELECT g.*, r.title AS reward_title FROM {$goals_table} g JOIN {$rewards_table} r ON g.reward_id = r.id WHERE g.id = %d AND g.user_id = %d AND g.status = 'in_progress'",
				$target_goal_id, $child_id
			) );

			if ( $goal ) {
				$goal_title = $goal->reward_title;
				$new_saved = floatval( $goal->saved_points ) + $amount;
				$goal_completed = ( $new_saved >= floatval( $goal->target_points ) );

				$u_goal_data = array( 'saved_points' => $new_saved );
				$u_goal_fmt  = array( '%f' );
				if ( $goal_completed ) {
					$u_goal_data['status']      = 'achieved';
					$u_goal_data['achieved_at'] = current_time( 'mysql' );
					$u_goal_fmt[]               = '%s';
					$u_goal_fmt[]               = '%s';
				}

				$wpdb->update( $goals_table, $u_goal_data, array( 'id' => $target_goal_id ), $u_goal_fmt, array( '%d' ) );

				// ثبت سند مالی در دفتر کل
				$desc = '💝 کمک والدین به هدف پس‌انداز (' . $goal_title . ') - ' . $theme_label;
				if ( ! empty( $gift_note ) ) $desc .= ': ' . $gift_note;

				$wpdb->insert(
					$transactions_table,
					array(
						'user_id'      => $child_id,
						'type'         => 'parent_gift',
						'amount'       => $amount,
						'reference_id' => $target_goal_id,
						'description'  => $desc,
						'created_at'   => current_time( 'mysql' ),
					),
					array( '%d', '%s', '%f', '%d', '%s', '%s' )
				);

				// در صورت تکمیل، ورود به صف تحویل
				if ( $goal_completed ) {
					$wpdb->insert(
						$purchases_table,
						array(
							'user_id'      => $child_id,
							'reward_id'    => $goal->reward_id,
							'reward_title' => $goal->reward_title . ' (تکمیل هدف با کمک والدین)',
							'points_paid'  => $goal->target_points,
							'status'       => 'pending_delivery',
							'created_at'   => current_time( 'mysql' ),
						),
						array( '%d', '%d', '%s', '%f', '%s', '%s' )
					);
				}
			}
		} else {
			// شارژ کیف پول آزاد فرزند با محافظت از سطح (v1.4.2)
			$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $child_id ) );
			if ( $wallet ) {
				$new_balance = floatval( $wallet->balance ) + $amount;
				$new_total   = floatval( $wallet->total_earned ) + $amount;
				$old_level   = isset( $wallet->level ) ? max( 1, intval( $wallet->level ) ) : 1;

				$wpdb->update(
					$wallets_table,
					array(
						'balance'      => $new_balance,
						'total_earned' => $new_total,
						'level'        => $old_level,
					),
					array( 'user_id' => $child_id )
				);
			} else {
				$wpdb->insert(
					$wallets_table,
					array(
						'user_id'        => $child_id,
						'balance'        => $amount,
						'total_earned'   => $amount,
						'reputation_xp'  => 0,
						'current_streak' => 1,
						'streak_freezes' => 1,
						'level'          => 1,
					)
				);
			}

			$desc = '🎁 هدیه تشویقی والدین (' . $theme_label . ')';
			if ( ! empty( $gift_note ) ) $desc .= ': ' . $gift_note;

			$wpdb->insert(
				$transactions_table,
				array(
					'user_id'      => $child_id,
					'type'         => 'parent_gift',
					'amount'       => $amount,
					'reference_id' => get_current_user_id(),
					'description'  => $desc,
					'created_at'   => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%f', '%d', '%s', '%s' )
			);
		}

		// ثبت اعلان سدکننده ورودی فرزند (Modal Gate v1.4.2)
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$notif_table}'" ) === $notif_table ) {
			$notif_title = $is_to_goal ? ('💝 هدیه ویژه بابا و مامان برای هدف «' . $goal_title . '»!') : '🎁 یک هدیه تشویقی از طرف والدین داری!';
			$notif_content = array(
				'amount'         => $amount,
				'card_theme'     => $card_theme,
				'theme_label'    => $theme_label,
				'note'           => $gift_note,
				'is_to_goal'     => $is_to_goal,
				'goal_title'     => $goal_title,
				'goal_completed' => $goal_completed,
			);

			$wpdb->insert(
				$notif_table,
				array(
					'user_id'    => $child_id,
					'title'      => $notif_title,
					'message'    => wp_json_encode( $notif_content ),
					'type'       => 'parent_gift',
					'priority'   => 'high',
					'is_seen'    => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
		}

		// پاسخ استاندارد در صورت ارسال ایجکس
		if ( $is_ajax ) {
			wp_send_json_success( array(
				'message' => '🎁 امتیاز تشویقی با موفقیت اهدا شد و در دفتر کل ثبت گردید.',
				'reload'  => true,
			) );
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => 'gift_awarded', 'active_tab' => 'tab-parent-wallet' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}

/**
	 * پردازش تحریک دستی تولید وظایف تکرارشونده برای فردا (اقدام PTASK-05 v1.3.0)
	 */
	public static function handle_generate_tomorrow_tasks() {
		FMS_Auth::check_parent_access();

		$valid_nonce = false;
		if ( isset( $_POST['fms_gen_tasks_nonce'] ) ) {
			if ( wp_verify_nonce( $_POST['fms_gen_tasks_nonce'], 'fms_gen_tasks_action' ) || wp_verify_nonce( $_POST['fms_gen_tasks_nonce'], 'fms_gen_tomorrow_action' ) ) {
				$valid_nonce = true;
			}
		}
		if ( ! $valid_nonce ) {
			wp_die( 'خطای امنیتی. لطفاً دوباره تلاش کنید.' );
		}

		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();

		// فراخوانی متد صحیح هسته (generate_recurring_tasks)
		$count = 0;
		if ( class_exists( 'FMS_Core' ) && method_exists( 'FMS_Core', 'generate_recurring_tasks' ) ) {
			$count = FMS_Core::generate_recurring_tasks();
			$msg   = ( $count > 0 ) ? 'tomorrow_tasks_generated' : 'tomorrow_tasks_none';
		} else {
			$msg = 'tomorrow_tasks_failed';
		}

		$redirect_clean  = remove_query_arg( array( 'message', 'active_tab', 'gen_count' ), $redirect_url );
		$redirect_target = add_query_arg( array( 'message' => $msg, 'gen_count' => $count, 'active_tab' => 'tab-parent-tasks' ), $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}
	/**
	 * دریافت تنظیمات پویای سیاست‌های مالی و اقتصاد خانواده (اقدام WP-05 v1.3.0)
	 *
	 * @return array
	 */
	public static function get_economy_settings() {
		$defaults = array(
			'point_rate'              => floatval( get_option( 'fms_point_to_fiat_rate', 1000 ) ),
			'currency_unit'           => sanitize_text_field( get_option( 'fms_point_currency_unit', 'تومان' ) ),
			'max_cashout_per_request' => 100,
			'freeze_price'            => 30,
		);

		$saved = get_option( 'fms_economy_settings', array() );
		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * پردازش امن ذخیره سیاست‌های مالی و نرخ‌های اقتصاد خانواده (اقدام WP-05 v1.3.0)
	 */
	public static function handle_save_economy_settings() {
		FMS_Auth::check_parent_access();

		if ( ! isset( $_POST['fms_save_economy_nonce'] ) || ! wp_verify_nonce( $_POST['fms_save_economy_nonce'], 'fms_save_economy_action' ) ) {
			wp_die( 'خطای امنیتی. لطفاً دوباره تلاش کنید.' );
		}

		$redirect_url = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : admin_url( 'admin.php?page=fms-settings&tab=economy' );

		$point_rate    = isset( $_POST['point_rate'] ) ? max( 0.0, floatval( $_POST['point_rate'] ) ) : 1000.0;
		$currency_unit = isset( $_POST['currency_unit'] ) ? sanitize_text_field( $_POST['currency_unit'] ) : 'تومان';
		$max_cashout   = isset( $_POST['max_cashout_per_request'] ) ? max( 1, intval( $_POST['max_cashout_per_request'] ) ) : 100;
		$freeze_price  = isset( $_POST['freeze_price'] ) ? max( 1, intval( $_POST['freeze_price'] ) ) : 30;

		$settings = array(
			'point_rate'              => $point_rate,
			'currency_unit'           => $currency_unit,
			'max_cashout_per_request' => $max_cashout,
			'freeze_price'            => $freeze_price,
		);

		update_option( 'fms_economy_settings', $settings );

		// حفظ سازگاری رو به عقب با آپشن‌های قدیمی
		update_option( 'fms_point_to_fiat_rate', $point_rate );
		update_option( 'fms_point_currency_unit', $currency_unit );

		$redirect_clean  = remove_query_arg( array( 'message', 'settings_saved' ), $redirect_url );
		$redirect_target = add_query_arg( 'message', 'economy_settings_saved', $redirect_clean );
		wp_safe_redirect( $redirect_target );
		exit;
	}

}