<?php
/**
 * هسته مرکزی منطق سامانه همکاری خانه ما
 * شامل محاسبات امتیازدهی و پردازش‌های پس‌زمینه (Cron Jobs)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم
}

class FMS_Core {

	/**
	 * دریافت مسیر فیزیکی پوشه اختصاصی رسانه‌های سامانه و تضمین وجود فایل امنیتی htaccess
	 *
	 * @return string
	 */
	public static function get_media_dir() {
		$upload_dir = wp_upload_dir();
		$fms_dir    = trailingslashit($upload_dir['basedir'] ) . 'khaneye-ma-media';

		if ( ! file_exists( $fms_dir ) ) {
			wp_mkdir_p( $fms_dir );
		}

		// بررسی و ایجاد خودکار فایل htaccess ضدهات‌لینک و خطای ۴۰۳
		$htaccess_file = trailingslashit($fms_dir ) . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {$rules  = "<IfModule mod_rewrite.c>\n";
			$rules .= "    RewriteEngine Off\n";
			$rules .= "</IfModule>\n";
			$rules .= "<IfModule mod_authz_core.c>\n";
			$rules .= "    Require all granted\n";
			$rules .= "</IfModule>\n";
			$rules .= "<IfModule !mod_authz_core.c>\n";
			$rules .= "    Order allow,deny\n";
			$rules .= "    Allow from all\n";
			$rules .= "</IfModule>\n";
			$rules .= "# رفع خطای ۴۰۳ ناشی از هدر Referer و اعمال CORS\n";
			$rules .= "<IfModule mod_headers.c>\n";
			$rules .= "    Header set Access-Control-Allow-Origin \"*\"\n";
			$rules .= "    Header set Cross-Origin-Resource-Policy \"cross-origin\"\n";
			$rules .= "</IfModule>\n";

			@file_put_contents( $htaccess_file,$rules );
		}

		return $fms_dir;
	}

	/**
	 * دریافت آدرس URL مستقیم پوشه اختصاصی رسانه‌ها با پیشوند امن HTTPS
	 *
	 * @return string
	 */
	public static function get_media_url() {
		$upload_dir = wp_upload_dir();
		$url        = trailingslashit($upload_dir['baseurl'] ) . 'khaneye-ma-media';
		return set_url_scheme( $url, 'https' );
	}

/**
	 * راه‌اندازی کلاس و تنظیم کرون‌جاب‌های خودکار پس‌زمینه (Automation Engine v1.1.0)
	 */
public static function init() {
		// بررسی و اطمینان از سلامت پوشه اختصاصی رسانه‌ها در راه‌اندازی
		self::get_media_dir();

// پردازش‌های ساعتی ایزوله (شکار منقضی‌شده، تایید ۴۸ ساعته و تسویه اقساط معوق)
		add_action( 'fms_hourly_cron_event', array( __CLASS__, 'process_expired_tasks' ) );
		add_action( 'fms_hourly_cron_event', array( __CLASS__, 'process_auto_approvals' ) );
		add_action( 'fms_hourly_cron_event', array( __CLASS__, 'check_overdue_loans' ) );

		// زمان‌بندی کرون‌جاب ساعتی
		if ( ! wp_next_scheduled( 'fms_hourly_cron_event' ) ) {
			wp_schedule_event( time(), 'hourly', 'fms_hourly_cron_event' );
		}

		// پردازش شبانه پایش سپر استمرار (Streak Freeze - اصلاح ۱۱ چک‌لیست v1.2)
		add_action( 'fms_midnight_cron_event', array( __CLASS__, 'process_streak_freezes_midnight' ) );
		if ( ! wp_next_scheduled( 'fms_midnight_cron_event' ) ) {
			$next_midnight = strtotime( 'tomorrow 00:05' );
			wp_schedule_event( $next_midnight, 'daily', 'fms_midnight_cron_event' );
		}

// پردازش روزانه کارهای روتین راس ساعت ۲۳:۰۰ برای روز بعد بر مبنای تقویم شمسی
		add_action( 'fms_daily_recurring_event', array( __CLASS__, 'generate_recurring_tasks' ) );
		if ( ! wp_next_scheduled( 'fms_daily_recurring_event' ) ) {
			$next_23 = strtotime( 'today 23:00' );
			if ( $next_23 <= time() ) {
				$next_23 = strtotime( 'tomorrow 23:00' );
			}
			wp_schedule_event( $next_23, 'daily', 'fms_daily_recurring_event' );
		}

		// پردازشگر دستی تولید کارهای فردا توسط والدین (اصلاح باگ ۲)
		add_action( 'admin_post_fms_manual_generate_tomorrow_tasks', array( __CLASS__, 'handle_manual_generate_recurring_tasks' ) );
	}

/**
	 * محاسبه جامع امتیاز کار بر پایه ارزشیابی توصیفی (نسخه ۱.۲.۰ - اصلاحات ۶، ۷، ۸ و ۹)
	 * مبنا: زمان استاندارد کارشناسی والد * ضریب سختی (حذف تنبیه سرعت عمل)
	 *
	 * @param int   $task_id
	 * @param int   $claimed_time زمان ادعایی یا صرف‌شده
	 * @param int   $rating_tier سطح ارزیابی توصیفی ۵ حالته (۱ تا ۵)
	 * @param int   $self_tier سطح خودارزیابی فرزند (۱ تا ۵)
	 * @param bool  $is_voluntary نشانگر کار خودجوش/داوطلبانه (+۲۵٪)
	 * @param int   $custom_standard_time زمان استاندارد دلخواه کارهای بدون تسک
	 * @return array شامل مقادیر تفکیکی سکه، اعتبار شهروندی، پاداش صداقت و وضعیت نهایی
	 */
	public static function calculate_points_v12( $task_id, $claimed_time, $rating_tier = 5, $self_tier = 0, $is_voluntary = false, $custom_standard_time = 0 ) {
		global $wpdb;
		$tasks_table = $wpdb->prefix . 'fms_tasks';

		$task = null;
		if ( $task_id > 0 ) {
			$task = $wpdb->get_row( $wpdb->prepare( "SELECT type, max_time_allowed, difficulty_multiplier FROM {$tasks_table} WHERE id = %d", $task_id ) );
		}

		// تعیین زمان استاندارد و ضریب سختی کارشناسی والد (اصلاح ۶ چک‌لیست)
		$standard_time  = 0;
		$multiplier     = 1.00;
		$is_citizenship = false;

		if ( $task ) {
			$standard_time  = (int) $task->max_time_allowed;
			$multiplier     = (float) $task->difficulty_multiplier;
			$is_citizenship = ( $task->type === 'citizenship' );
		} elseif ( $custom_standard_time > 0 ) {
			$standard_time = (int) $custom_standard_time;
		} else {
			$standard_time = max( 10, (int) $claimed_time );
		}

		if ( $standard_time <= 0 ) {
			$standard_time = max( 10, (int) $claimed_time );
		}
		if ( $multiplier <= 0 ) {
			$multiplier = 1.00;
		}

		// ارزش پایه استاندارد وظیفه
		$base_value = (float) ( $standard_time * $multiplier );

		// ضرایب ۵ سطحی ارزشیابی توصیفی (اصلاح ۶)
		$tier_factors = array(
			5 => 1.00, // 🌟 عالی
			4 => 0.90, // 👏 خیلی خوب
			3 => 0.75, // 👍 خوب
			2 => 0.50, // 🤏 متوسط
			1 => 0.00, // 🔁 نیازمند بازبینی
		);

		$rating_tier = max( 1, min( 5, (int) $rating_tier ) );
		$factor      = isset( $tier_factors[ $rating_tier ] ) ? $tier_factors[ $rating_tier ] : 1.00;

		// در سطح ۱، کار مستقیماً نیازمند بازبینی شده و امتیاز صفر تعلق می‌گیرد
		if ( 1 === $rating_tier ) {
			return array(
				'final_coins'        => 0.00,
				'reputation_xp'      => 0,
				'status_override'    => 'needs_revision',
				'honesty_bonus_tier' => 'none',
				'honesty_coins'      => 0.00,
				'base_value'         => $base_value,
			);
		}

		// محاسبه امتیاز اولیه بر اساس سطح توصیفی
		$earned_points = $base_value * $factor;

		// اعمال ضریب پیشگامی کارهای داوطلبانه (+۲۵٪ مازاد - اصلاح ۹)
		if ( $is_voluntary ) {
			$earned_points = $earned_points * 1.25;
		}

		// موتور پاداش صداقت ۵ سطحی (اصلاح ۷)
		$honesty_coins      = 0.00;
		$honesty_bonus_tier = 'none';

		if ( $self_tier >= 1 && $self_tier <= 5 ) {
			$diff = abs( (int) $self_tier - (int) $rating_tier );
			if ( 0 === $diff ) {
				// پاداش طلایی: تطابق دقیق سطح انتخابی (+۱۰٪ ارزش پایه)
				$honesty_bonus_tier = 'gold';
				$honesty_coins      = round( $base_value * 0.10, 2 );
			} elseif ( 1 === $diff ) {
				// پاداش نقره‌ای: اختلاف یک سطحی (+۵٪ ارزش پایه)
				$honesty_bonus_tier = 'silver';
				$honesty_coins      = round( $base_value * 0.05, 2 );
			}
		}

		$total_points = round( $earned_points + $honesty_coins, 2 );

		// تفکیک حسابداری وظایف شهروندی (اصلاح ۸): صفر سکه طلا و شارژ مستقیم reputation_xp
		if ( $is_citizenship ) {
			return array(
				'final_coins'        => 0.00,
				'reputation_xp'      => (int) round( $total_points ),
				'status_override'    => 'approved',
				'honesty_bonus_tier' => $honesty_bonus_tier,
				'honesty_coins'      => 0.00,
				'base_value'         => $base_value,
			);
		}

		return array(
			'final_coins'        => $total_points,
			'reputation_xp'      => 0,
			'status_override'    => 'approved',
			'honesty_bonus_tier' => $honesty_bonus_tier,
			'honesty_coins'      => $honesty_coins,
			'base_value'         => $base_value,
		);
	}

	/**
	 * متد سازگاری رو به عقب برای پشتیبانی از فراخوانی‌های قدیمی نسخه ۱.۱
	 */
	public static function calculate_points( $task_id, $claimed_time, $quality_percent ) {
		$tier = 5;
		$q    = (int) $quality_percent;
		if ( $q <= 0 ) {
			$tier = 1;
		} elseif ( $q <= 50 ) {
			$tier = 2;
		} elseif ( $q <= 75 ) {
			$tier = 3;
		} elseif ( $q <= 90 ) {
			$tier = 4;
		} else {
			$tier = 5;
		}

		$res = self::calculate_points_v12( $task_id, $claimed_time, $tier, 0, false );
		return $res['final_coins'];
	}

	/**
	 * کنترل سقف مجاز کارهای داوطلبانه باز در روز (اصلاح ۹ چک‌لیست)
	 * حداکثر ۳ کار داوطلبانه در وضعیت in_progress برای هر فرزند در روز
	 *
	 * @param int $user_id
	 * @return bool
	 */
	public static function can_submit_voluntary_task( $user_id ) {
		global $wpdb;
		$logs_table  = $wpdb->prefix . 'fms_task_logs';
		$today_start = current_time( 'Y-m-d' ) . ' 00:00:00';

		$count = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$logs_table} 
			 WHERE user_id = %d 
			   AND is_voluntary = 1 
			   AND status = 'in_progress' 
			   AND created_at >= %s",
			$user_id,
			$today_start
		) );

		return ( (int) $count < 3 );
	}

/**
	 * پردازش کارهای منقضی‌شده و مدیریت چرخه شکار ۲۴ ساعته (اصلاح ۹ چک‌لیست)
	 */
	public static function process_expired_tasks() {
		global $wpdb;
		$tasks_table = $wpdb->prefix . 'fms_tasks';
		$logs_table  = $wpdb->prefix . 'fms_task_logs';
		$now_mysql   = current_time( 'mysql' );

// ۱. انتقال کارهای منقضی‌شده عادی به تابلوی شکار در ساعت ۲۴:۰۰ (استثنای کارهای شهروندی و روتین)
		$today_date = current_time( 'Y-m-d' );
		$recently_expired = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, assigned_to, difficulty_multiplier FROM {$tasks_table} 
			 WHERE status = 'active' 
			   AND type != 'citizenship' 
			   AND is_bounty = 0 
			   AND is_recurring = 0 
			   AND (parent_task_id IS NULL OR parent_task_id = 0) 
			   AND deadline IS NOT NULL 
			   AND DATE(deadline) <= %s
			   AND deadline < %s",
			$today_date,
			$now_mysql
		) );

		if ( ! empty( $recently_expired ) ) {
			foreach ( $recently_expired as $task ) {
				// ثبت مجری اولیه تعلل‌کننده جهت منع او از شکار کار خود با ضریب ۱.۵
				$original_assignee = (int) $task->assigned_to;
				if ( $original_assignee > 0 ) {
					update_option( 'fms_bounty_original_assignee_' . $task->id, $original_assignee );
				}

				$new_multiplier = round( (float) $task->difficulty_multiplier * 1.5, 2 );
				$new_deadline   = date( 'Y-m-d H:i:s', strtotime( $now_mysql . ' + 24 hours' ) );

				$wpdb->update(
					$tasks_table,
					array(
						'is_bounty'             => 1,
						'difficulty_multiplier' => $new_multiplier,
						'bounty_started_at'     => $now_mysql,
						'deadline'              => $new_deadline,
						'assigned_to'           => 0, // در دسترس سایر فرزندان خانواده
					),
					array( 'id' => $task->id ),
					array( '%d', '%f', '%s', '%s', '%d' ),
					array( '%d' )
				);
			}
		}

		// ۲. خروج قطعی کارهای شکار از چرخه پس از ۲۴ ساعت، مشروط بر اینکه لاگ در جریان (in_progress یا pending) نداشته باشند
		$active_in_flight_task_ids = $wpdb->get_col(
			"SELECT DISTINCT task_id FROM {$logs_table} WHERE status IN ('in_progress', 'pending')"
		);

		$exclude_sql = '';
		if ( ! empty( $active_in_flight_task_ids ) ) {
			$in_placeholders = implode( ',', array_map( 'intval', $active_in_flight_task_ids ) );
			$exclude_sql     = "AND id NOT IN ({$in_placeholders})";
		}

		$wpdb->query( $wpdb->prepare(
			"UPDATE {$tasks_table} 
			 SET status = 'expired' 
			 WHERE status = 'active' 
			   AND is_bounty = 1 
			   AND deadline < %s 
			   {$exclude_sql}",
			$now_mysql
		) );
	}

/**
	 * تایید خودکار کارهای انجام‌شده منحصراً پس از توقف ۴۸ ساعته در کارتابل والد (اصلاح ۷ چک‌لیست)
	 */
	public static function process_auto_approvals() {
		global $wpdb;
		$logs_table         = $wpdb->prefix . 'fms_task_logs';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

// واکشی لاگ‌های در انتظار با مصونیت کامل وضعیت needs_revision (اصلاح ۱۲ چک‌لیست)
		$matured_logs = $wpdb->get_results(
			"SELECT * FROM {$logs_table} 
			 WHERE status = 'pending' 
			   AND status != 'needs_revision' 
			   AND created_at IS NOT NULL 
			   AND created_at <= DATE_SUB(NOW(), INTERVAL 48 HOUR)"
		);

		if ( empty( $matured_logs ) ) {
			return;
		}

		foreach ( $matured_logs as $log ) {
			// محاسبه امتیاز بر اساس سهم و کیفیت ۱۰۰٪
			$earned_base = self::calculate_points( $log->task_id, $log->claimed_time, 100 );
			$share_ratio = ( isset( $log->share_percent ) && $log->share_percent > 0 ) ? ( (float) $log->share_percent / 100 ) : 1.0;
			$points      = round( $earned_base * $share_ratio, 2 );

			// ۱. تغییر وضعیت لاگ به تایید خودکار با ثبت کیفیت کامل
			$wpdb->update(
				$logs_table,
				array(
					'status'        => 'auto_approved',
					'parent_rating' => 100,
					'final_points'  => $points,
				),
				array( 'id' => $log->id ),
				array( '%s', '%d', '%f' ),
				array( '%d' )
			);

			// ۲. افزایش موجودی و درآمد کل کیف پول فرزند
			$wpdb->query( $wpdb->prepare(
				"UPDATE {$wallets_table} SET balance = balance + %f, total_earned = total_earned + %f WHERE user_id = %d",
				$points,
				$points,
				$log->user_id
			) );

			// ۳. درج رکورد حسابداری در جدول تراکنش‌ها
			$wpdb->insert(
				$transactions_table,
				array(
					'user_id'      => $log->user_id,
					'type'         => 'earn',
					'amount'       => $points,
					'reference_id' => $log->id,
					'description'  => 'تایید خودکار سیستمی (سپری شدن ۴۸ ساعت در کارتابل والد)',
					'created_at'   => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%f', '%d', '%s', '%s' )
			);
		}
	}

/**
	 * تولید خودکار کارهای روتین برای فردا بر مبنای تقویم هجری شمسی (اصلاح باگ ۲)
	 *
	 * @return int تعداد وظایف ایجادشده
	 */
	public static function generate_recurring_tasks() {
		global $wpdb;
		$tasks_table = $wpdb->prefix . 'fms_tasks';

		// محاسبه ایندکس روز هفته فردا در تقویم ایران (شنبه = 0 تا جمعه = 6)
		$tomorrow_ts    = strtotime( '+1 day', current_time( 'timestamp' ) );
		$tomorrow_index = ( ( (int) gmdate( 'w', $tomorrow_ts ) + 1 ) % 7 );

		// تاریخ شروع صلب فردا و ددلاین نمونه اجرایی (ساعت ۲۳:۵۹:۵۹ فردا)
		$tomorrow_date_str = date( 'Y-m-d', $tomorrow_ts );
		$tomorrow_deadline = date( 'Y-m-d 23:59:59', $tomorrow_ts );

		// واکشی الگوهای روتین فعال
		$routine_templates = $wpdb->get_results(
			"SELECT * FROM {$tasks_table} WHERE is_recurring = 1 AND status = 'active'"
		);

		if ( empty( $routine_templates ) ) {
			return 0;
		}

		$created_count = 0;

		foreach ( $routine_templates as $template ) {
			// بررسی تطابق روز فردا با روزهای انتخابی الگو
			if ( ! empty( $template->recurring_days ) ) {
				$days_array = array_map( 'trim', explode( ',', (string) $template->recurring_days ) );
				$legacy_abbr = strtolower( gmdate( 'D', $tomorrow_ts ) );

				$matches_index = in_array( (string) $tomorrow_index, $days_array, true );
				$matches_abbr  = in_array( $legacy_abbr, $days_array, true );

				if ( ! $matches_index && ! $matches_abbr ) {
					continue; // فردا روز اجرای این الگو نیست
				}
			}

// بررسی هوشمند تسک موجود برای فردا (بر مبنای الگوی مادر یا عنوان در همان تاریخ)
			$existing_task_id = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$tasks_table} 
				 WHERE (parent_task_id = %d OR title LIKE %s) 
				   AND DATE(deadline) = DATE(%s) 
				   AND status != 'cancelled' 
				 LIMIT 1",
				$template->id,
				$wpdb->esc_like( $template->title ) . '%',
				$tomorrow_deadline
			) );

			// استخراج ساعت صلب و استنتاج اسلات مطابق قاعده مرزی (Cross-Slot Policy v1.4.2)
			$tpl_start_time = ! empty( $template->start_time ) ? $template->start_time : null;
			$inferred_slot  = ! empty( $tpl_start_time ) ? self::infer_slot_from_time( $tpl_start_time ) : ( ! empty( $template->scheduled_slot ) ? $template->scheduled_slot : 'morning' );

			// استخراج نام روز هفته و تاریخ شمسی فردا جهت تمایز عنوان
			$days_persian = array( 'شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه' );
			$day_label    = isset( $days_persian[ $tomorrow_index ] ) ? $days_persian[ $tomorrow_index ] : '';
			
			list( $tom_jy, $tom_jm, $tom_jd ) = class_exists( 'FMS_Admin' ) 
				? FMS_Admin::gregorian_to_jalali( (int) gmdate( 'Y', $tomorrow_ts ), (int) gmdate( 'm', $tomorrow_ts ), (int) gmdate( 'd', $tomorrow_ts ) )
				: array( '', '', '' );
			
			$date_tag = ( ! empty( $tom_jy ) ) ? sprintf( ' [%s %04d/%02d/%02d]', $day_label, $tom_jy, $tom_jm, $tom_jd ) : " [{$day_label}]";
			$instance_title = $template->title . $date_tag;

			// استخراج لیست مجریان انتسابی الگو
			$target_uids = array();
			if ( ! empty( $template->assigned_users ) ) {
				$target_uids = array_values( array_filter( array_map( 'intval', explode( ',', (string) $template->assigned_users ) ) ) );
			} elseif ( ! empty( $template->assigned_to ) && (int) $template->assigned_to > 0 ) {
				$target_uids = array( (int) $template->assigned_to );
			}

			// الف) اگر کار مشارکتی (تیمی) است یا مجری خاصی ندارد: یک رکورد واحد ثبت یا به‌روزرسانی می‌شود
			if ( 1 === (int) $template->is_shared || empty( $target_uids ) ) {
				$existing_task_id = $wpdb->get_var( $wpdb->prepare(
					"SELECT id FROM {$tasks_table} 
					 WHERE (parent_task_id = %d OR title LIKE %s) 
					   AND DATE(deadline) = DATE(%s) 
					   AND status != 'cancelled' 
					 LIMIT 1",
					$template->id,
					$wpdb->esc_like( $template->title ) . '%',
					$tomorrow_deadline
				) );

				if ( ! empty( $existing_task_id ) ) {
					$wpdb->update(
						$tasks_table,
						array(
							'type'                  => $template->type,
							'difficulty_multiplier' => $template->difficulty_multiplier,
							'max_time_allowed'      => $template->max_time_allowed,
							'estimated_time'        => isset( $template->estimated_time ) ? $template->estimated_time : $template->max_time_allowed,
							'expectations'          => isset( $template->expectations ) ? $template->expectations : null,
							'start_time'            => $tpl_start_time,
							'start_date'            => $tomorrow_date_str,
							'scheduled_slot'        => $inferred_slot,
							'assigned_to'           => $template->assigned_to,
							'assigned_users'        => ! empty( $template->assigned_users ) ? $template->assigned_users : null,
							'is_shared'             => $template->is_shared,
						),
						array( 'id' => $existing_task_id )
					);
				} else {
					$inserted = $wpdb->insert(
						$tasks_table,
						array(
							'parent_task_id'        => $template->id,
							'title'                 => $instance_title,
							'type'                  => $template->type,
							'difficulty_multiplier' => $template->difficulty_multiplier,
							'max_time_allowed'      => $template->max_time_allowed,
							'estimated_time'        => isset( $template->estimated_time ) ? $template->estimated_time : $template->max_time_allowed,
							'expectations'          => isset( $template->expectations ) ? $template->expectations : null,
							'start_time'            => $tpl_start_time,
							'start_date'            => $tomorrow_date_str,
							'scheduled_slot'        => $inferred_slot,
							'deadline'              => $tomorrow_deadline,
							'bounty_started_at'     => null,
							'is_bounty'             => 0,
							'assigned_to'           => $template->assigned_to,
							'assigned_users'        => ! empty( $template->assigned_users ) ? $template->assigned_users : null,
							'is_shared'             => $template->is_shared,
							'is_recurring'          => 0,
							'recurring_days'        => null,
							'status'                => 'active',
							'creator_id'            => $template->creator_id,
						)
					);
					if ( $inserted ) {
						$created_count++;
					}
				}
			} 
			// ب) کار غیرمشارکتی با تخصیص چندگانه: ایجاد یا به‌روزرسانی نمونه مستقل به ازای تک‌تک فرزندان
			else {
				foreach ( $target_uids as $uid ) {
					$existing_child_task_id = $wpdb->get_var( $wpdb->prepare(
						"SELECT id FROM {$tasks_table} 
						 WHERE parent_task_id = %d 
						   AND assigned_to = %d 
						   AND DATE(deadline) = DATE(%s) 
						   AND status != 'cancelled' 
						 LIMIT 1",
						$template->id,
						$uid,
						$tomorrow_deadline
					) );

					if ( ! empty( $existing_child_task_id ) ) {
						$wpdb->update(
							$tasks_table,
							array(
								'type'                  => $template->type,
								'difficulty_multiplier' => $template->difficulty_multiplier,
								'max_time_allowed'      => $template->max_time_allowed,
								'estimated_time'        => isset( $template->estimated_time ) ? $template->estimated_time : $template->max_time_allowed,
								'expectations'          => isset( $template->expectations ) ? $template->expectations : null,
								'start_time'            => $tpl_start_time,
								'start_date'            => $tomorrow_date_str,
								'scheduled_slot'        => $inferred_slot,
							),
							array( 'id' => $existing_child_task_id )
						);
					} else {
						$inserted = $wpdb->insert(
							$tasks_table,
							array(
								'parent_task_id'        => $template->id,
								'title'                 => $instance_title,
								'type'                  => $template->type,
								'difficulty_multiplier' => $template->difficulty_multiplier,
								'max_time_allowed'      => $template->max_time_allowed,
								'estimated_time'        => isset( $template->estimated_time ) ? $template->estimated_time : $template->max_time_allowed,
								'expectations'          => isset( $template->expectations ) ? $template->expectations : null,
								'start_time'            => $tpl_start_time,
								'start_date'            => $tomorrow_date_str,
								'scheduled_slot'        => $inferred_slot,
								'deadline'              => $tomorrow_deadline,
								'bounty_started_at'     => null,
								'is_bounty'             => 0,
								'assigned_to'           => $uid,
								'assigned_users'        => (string) $uid,
								'is_shared'             => 0,
								'is_recurring'          => 0,
								'recurring_days'        => null,
								'status'                => 'active',
								'creator_id'            => $template->creator_id,
							)
						);
						if ( $inserted ) {
							$created_count++;
						}
					}
				}
			}
		}

		return $created_count;
	}

/**
	 * پردازشگر درخواست دستی تولید کارهای فردا توسط والد با تفکیک وضعیت (اصلاح باگ ۲)
	 */
	public static function handle_manual_generate_recurring_tasks() {
		$current_uid = get_current_user_id();
		$is_parent   = current_user_can( 'manage_options' ) || get_user_meta( $current_uid, 'fms_family_role', true ) === 'parent';
		if ( ! $is_parent ) {
			wp_die( 'عدم دسترسی.' );
		}

		if ( ! isset( $_POST['fms_gen_tasks_nonce'] ) || ! wp_verify_nonce( $_POST['fms_gen_tasks_nonce'], 'fms_gen_tasks_action' ) ) {
			wp_die( 'خطای امنیتی.' );
		}

		$redirect_url   = ! empty( $_POST['redirect_url'] ) ? esc_url_raw( $_POST['redirect_url'] ) : home_url();
		$redirect_clean = remove_query_arg( array( 'message', 'msg' ), $redirect_url );

		$count = self::generate_recurring_tasks();

		$msg_code = ( $count > 0 ) ? 'tomorrow_tasks_generated' : 'tomorrow_tasks_none';

		$target_url = add_query_arg(
			array(
				'message'    => $msg_code,
				'gen_count'  => $count,
				'active_tab' => 'tab-parent-tasks',
			),
			$redirect_clean
		);

		wp_safe_redirect( $target_url );
		exit;
	}

/**
	 * بررسی و تسویه خودکار ۴۸ ساعته اقساط معوق وام‌ها (اصلاح ۱۰ چک‌لیست)
	 */
	public static function check_overdue_loans() {
		global $wpdb;
		$loans_table        = $wpdb->prefix . 'fms_loans';
		$installments_table = $wpdb->prefix . 'fms_loan_installments';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$now_mysql          = current_time( 'mysql' );

		// ۱. به‌روزرسانی برچسب معوق برای وام‌های سررسیدشده
		$wpdb->query( $wpdb->prepare(
			"UPDATE {$loans_table} SET status = 'overdue' WHERE status = 'active' AND due_date IS NOT NULL AND due_date < %s",
			$now_mysql
		) );

		// ۲. استخراج اقساطی که بیش از ۴۸ ساعت از موعد سررسید آن‌ها سپری شده و هنوز تسویه نشده‌اند
		$overdue_installments = $wpdb->get_results(
			"SELECT i.*, l.user_id 
			 FROM {$installments_table} i 
			 JOIN {$loans_table} l ON i.loan_id = l.id 
			 WHERE i.status = 'pending' 
			   AND i.due_date <= DATE_SUB(NOW(), INTERVAL 48 HOUR)"
		);

		if ( empty( $overdue_installments ) ) {
			return;
		}

		foreach ( $overdue_installments as $inst ) {
			$user_id     = (int) $inst->user_id;
			$inst_amount = (float) $inst->amount;

			// بررسی موجودی کیف پول فرزند
			$wallet  = $wpdb->get_row( $wpdb->prepare( "SELECT balance FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
			$balance = $wallet ? (float) $wallet->balance : 0.0;

			if ( $balance >= $inst_amount ) {
				// کسر سیستمی مبلغ قسط از کیف پول
				$wpdb->query( $wpdb->prepare(
					"UPDATE {$wallets_table} SET balance = balance - %f WHERE user_id = %d",
					$inst_amount,
					$user_id
				) );

				// ثبت قسط به عنوان پرداخت‌شده سیستمی
				$wpdb->update(
					$installments_table,
					array(
						'status'        => 'paid',
						'paid_at'       => $now_mysql,
						'auto_deducted' => 1,
						'attempt_count' => (int) $inst->attempt_count + 1,
					),
					array( 'id' => $inst->id ),
					array( '%s', '%s', '%d', '%d' ),
					array( '%d' )
				);

				// ثبت رکورد کسر در تراکنش‌ها
				$wpdb->insert(
					$transactions_table,
					array(
						'user_id'      => $user_id,
						'type'         => 'loan_repay',
						'amount'       => $inst_amount,
						'reference_id' => $inst->id,
						'description'  => "کسر خودکار قسط {$inst->installment_number} وام (پس از ۴۸ ساعت تاخیر)",
						'created_at'   => $now_mysql,
					),
					array( '%d', '%s', '%f', '%d', '%s', '%s' )
				);

				// اگر تمام اقساط این وام پرداخت شده باشند، وضعیت پرونده وام را به paid تغییر بده
				$remaining = (int) $wpdb->get_var( $wpdb->prepare(
					"SELECT COUNT(id) FROM {$installments_table} WHERE loan_id = %d AND status = 'pending'",
					$inst->loan_id
				) );
				if ( 0 === $remaining ) {
					$wpdb->update( $loans_table, array( 'status' => 'paid' ), array( 'id' => $inst->loan_id ) );
				}
			} else {
				// موجودی کافی نیست؛ افزایش شمارنده تلاش و علامت‌گذاری قسط
				$wpdb->update(
					$installments_table,
					array(
						'attempt_count' => (int) $inst->attempt_count + 1,
					),
					array( 'id' => $inst->id ),
					array( '%d' ),
					array( '%d' )
				);

				// پرونده وام در وضعیت معوق نگه داشته می‌شود
				$wpdb->update( $loans_table, array( 'status' => 'overdue' ), array( 'id' => $inst->loan_id ) );
			}
		}
	}
		/**
	 * به‌روزرسانی کیف پول، زنجیره استمرار (Streak) و سطح (Level) فرزند
	 * این متد از این پس مرجع تمام واریزی‌های سیستم خواهد بود.
	 */
	public static function update_user_gamification( $user_id, $points ) {
		global $wpdb;
		$wallets_table = $wpdb->prefix . 'fms_wallets';

		$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d", $user_id ) );

		if ( ! $wallet ) {
			// ساخت کیف پول اولیه اگر وجود نداشت
			$wpdb->insert( $wallets_table, array(
				'user_id'        => $user_id,
				'balance'        => $points,
				'total_earned'   => $points,
				'current_streak' => 1,
				'level'          => 1
			) );
			return;
		}

		// محاسبه مجموع امتیازات جدید
		$new_balance = floatval( $wallet->balance ) + $points;
		$new_total   = floatval( $wallet->total_earned ) + $points;
		$old_level   = isset( $wallet->level ) ? max( 1, intval( $wallet->level ) ) : 1;

		// منطق هوشمند استمرار روزانه
		$today_date      = current_time( 'Y-m-d' );
		$last_award_date = get_user_meta( $user_id, 'fms_last_streak_awarded_date', true );
		$new_streak      = intval( $wallet->current_streak );

		if ( $last_award_date !== $today_date ) {
			$new_streak++;
			update_user_meta( $user_id, 'fms_last_streak_awarded_date', $today_date );

			// ثبت روزانه ۱ امتیاز تشویقی استمرار در دفتر کل
			$transactions_table = $wpdb->prefix . 'fms_transactions';
			$wpdb->insert(
				$transactions_table,
				array(
					'user_id'      => $user_id,
					'type'         => 'earn',
					'amount'       => 1.0,
					'reference_id' => 0,
					'description'  => '🔥 پاداش حفظ استمرار روزانه (روز ' . $new_streak . ')',
					'created_at'   => current_time( 'mysql' ),
				)
			);
			$new_balance += 1.0;
			$new_total   += 1.0;
		}

		// استخراج جدول تنظیمات سطوح ۱۱‌گانه رسمی سامانه (fms_levels_settings)
		$levels_settings = class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'get_levels_settings' )
			? FMS_Admin::get_levels_settings()
			: (array) get_option( 'fms_levels_settings', array() );

		// محاسبه سطح جدید با انطباق بر کل امتیاز تاریخی (سکه + XP) و استمرار
		$rep_xp           = isset( $wallet->reputation_xp ) ? floatval( $wallet->reputation_xp ) : 0.0;
		$historical_score = $new_total + $rep_xp;

		$calculated_level = 1;
		if ( ! empty( $levels_settings ) && is_array( $levels_settings ) ) {
			$rev_levels = $levels_settings;
			krsort( $rev_levels ); // بررسی نزولی از سطح ۱۱ به ۱
			foreach ( $rev_levels as $lvl_num => $lvl_data ) {
				$min_pts    = isset( $lvl_data['min_points'] ) ? floatval( $lvl_data['min_points'] ) : 0;
				$min_streak = isset( $lvl_data['min_streak'] ) ? intval( $lvl_data['min_streak'] ) : 0;

				if ( $historical_score >= $min_pts && $new_streak >= $min_streak ) {
					$calculated_level = intval( $lvl_num );
					break;
				}
			}
		}

		// قانون طلایی عدم تنزل سطح (Ratchet / Non-Degrading Level Policy v1.4.2):
		// سطح هرگز به عقب بازنمی‌گردد و همواره حداکثر سطح قبلی و سطح محاسبه‌شده جدید است.
		$final_level = max( $old_level, $calculated_level );

		// استخراج کف استمرار محفوظ سطح جاری
		$current_floor = 0;
		if ( isset( $levels_settings[ $final_level ]['min_streak'] ) ) {
			$current_floor = intval( $levels_settings[ $final_level ]['min_streak'] );
		}

		// ذخیره اتمیک و دائمی مقادیر در دیتابیس بدون امکان تنزل سطح
		$wpdb->update(
			$wallets_table,
			array(
				'balance'        => $new_balance,
				'total_earned'   => $new_total,
				'current_streak' => $new_streak,
				'streak_floor'   => $current_floor,
				'level'          => $final_level,
			),
			array( 'user_id' => $user_id ),
			array( '%f', '%f', '%d', '%d', '%d' ),
			array( '%d' )
		);
	}
	/**
	 * بررسی امکان شکار تسک توسط فرزند (اصلاح ۱۰ چک‌لیست)
	 * فرد تعلل‌کننده اولیه اجازه شکار کار خود با ضریب ۱.۵ را ندارد
	 *
	 * @param int $task_id
	 * @param int $user_id
	 * @return bool
	 */
	public static function can_claim_bounty_task( $task_id, $user_id ) {
		$original_assignee = (int) get_option( 'fms_bounty_original_assignee_' . $task_id, 0 );
		if ( $original_assignee > 0 && $original_assignee === (int) $user_id ) {
			return false;
		}
		return true;
	}

/**
	 * پایش شبانه استمرار، مصرف خودکار سپر و سقوط به کف سطح (اقدامات GAME-01 و GAME-02 v1.3.0)
	 */
	public static function process_streak_freezes_midnight() {
		global $wpdb;
		$wallets_table = $wpdb->prefix . 'fms_wallets';
		$logs_table    = $wpdb->prefix . 'fms_task_logs';

		// بازه روز گذشته (پایش ۲۴ ساعت قبلی در ساعت ۰۰:۰۵ بامداد)
		$yesterday_ts    = strtotime( '-1 day', current_time( 'timestamp' ) );
		$yesterday_start = date( 'Y-m-d 00:00:00', $yesterday_ts );
		$yesterday_end   = date( 'Y-m-d 23:59:59', $yesterday_ts );
		$yesterday_date  = date( 'Y-m-d', $yesterday_ts );

		$wallets = $wpdb->get_results( "SELECT user_id, current_streak, streak_freezes, streak_floor, level FROM {$wallets_table} WHERE current_streak > 0" );

		if ( empty( $wallets ) ) {
			return;
		}

		foreach ( $wallets as $w ) {
			$user_id = (int) $w->user_id;

			// اگر سپر دستی فعال شده باشد، زنجیره در امان است
			$manual_frozen = get_user_meta( $user_id, 'fms_streak_manually_frozen_date', true );
			if ( $manual_frozen === $yesterday_date ) {
				continue;
			}

			// بررسی انجام و ثبت حداقل یک کار در طول روز گذشته
			$has_activity = $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$logs_table} 
				 WHERE user_id = %d 
				   AND status IN ('parent_approved', 'auto_approved', 'pending') 
				   AND created_at BETWEEN %s AND %s",
				$user_id,
				$yesterday_start,
				$yesterday_end
			) );

			if ( 0 === (int) $has_activity ) {
				$freezes = (int) $w->streak_freezes;
				if ( $freezes > 0 ) {
					// مصرف اتمیک یک سپر استمرار و حفظ زنجیره
					$wpdb->query( $wpdb->prepare(
						"UPDATE {$wallets_table} 
						 SET streak_freezes = streak_freezes - 1 
						 WHERE user_id = %d AND streak_freezes > 0",
						$user_id
					) );
					update_user_meta( $user_id, 'fms_streak_auto_frozen_date', $yesterday_date );
				} else {
					// عدم ریست سطح: استمرار به کف استمرار سطح جاری بازمی‌گردد اما سطح (level) دست‌نخورده باقی می‌ماند
					$floor = isset( $w->streak_floor ) ? intval( $w->streak_floor ) : 0;
					$wpdb->update(
						$wallets_table,
						array( 'current_streak' => $floor ),
						array( 'user_id' => $user_id ),
						array( '%d' ),
						array( '%d' )
					);
					update_user_meta( $user_id, 'fms_streak_dropped_to_floor_date', $yesterday_date );
				}
			}
		}
	}

	/**
	 * فعال‌سازی دستی سپر محافظ استمرار توسط فرزند (اقدام GAME-02 v1.3.0)
	 *
	 * @param int $user_id
	 * @return bool
	 */
	public static function activate_manual_streak_freeze( $user_id ) {
		global $wpdb;
		$wallets_table = $wpdb->prefix . 'fms_wallets';
		$user_id       = intval( $user_id );

		$wallet = $wpdb->get_row( $wpdb->prepare( "SELECT streak_freezes FROM {$wallets_table} WHERE user_id = %d", $user_id ) );
		if ( ! $wallet || intval( $wallet->streak_freezes ) < 1 ) {
			return false;
		}

		$today = current_time( 'Y-m-d' );
		$already_frozen = get_user_meta( $user_id, 'fms_streak_manually_frozen_date', true );
		if ( $already_frozen === $today ) {
			return true; // امروز قبلاً بیمه شده است
		}

		// کسر اتمیک یک سپر
		$updated = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wallets_table} SET streak_freezes = streak_freezes - 1 WHERE user_id = %d AND streak_freezes > 0",
			$user_id
		) );

		if ( $updated ) {
			update_user_meta( $user_id, 'fms_streak_manually_frozen_date', $today );
			return true;
		}

		return false;
	}

	/**
	 * موتور قرعه‌کشی و اعطای جوایز چهارگانه جعبه شانس (اقدام GAME-03 v1.3.0)
	 *
	 * @param int   $user_id
	 * @param float $base_points امتیاز پایه کار
	 * @return array
	 */
	public static function roll_mystery_prize( $user_id, $base_points = 10.0 ) {
		global $wpdb;
		$prizes_table       = $wpdb->prefix . 'fms_mystery_prizes';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';
		$transactions_table = $wpdb->prefix . 'fms_transactions';

		// واکشی پاداش‌های شانس فعال تعریف‌شده توسط والد
		$custom_prizes = $wpdb->get_results( "SELECT * FROM {$prizes_table} WHERE is_active = 1" );

		// استخر پیش‌فرض جوایز چهارگانه
		$prize_pool = array(
			array( 'type' => 'double_coins', 'weight' => 40, 'title' => '🪙 سکه طلا مضاعف (۲ برابر)', 'value' => $base_points ),
			array( 'type' => 'freeze_shield', 'weight' => 30, 'title' => '🛡️ یک سپر محافظ استمرار اضافه', 'value' => 1 ),
			array( 'type' => 'discount_coupon', 'weight' => 20, 'title' => '🎫 کوپن تخفیف ۱۰٪ در فروشگاه', 'value' => 10 ),
		);

		// ترکیب جوایز تعریف‌شده والد در استخر
		if ( ! empty( $custom_prizes ) ) {
			foreach ( $custom_prizes as $cp ) {
				$prize_pool[] = array(
					'type'   => $cp->prize_type,
					'weight' => max( 5, intval( $cp->drop_rate ) ),
					'title'  => $cp->title,
					'value'  => $cp->value_amount,
				);
			}
		}

		// قرعه‌کشی وزنی تصادفی (Weighted Random)
		$total_weight = 0;
		foreach ( $prize_pool as $p ) {
			$total_weight += $p['weight'];
		}

		$rand_val = mt_rand( 1, max( 1, $total_weight ) );
		$selected_prize = $prize_pool[0];
		$current_weight = 0;

		foreach ( $prize_pool as $p ) {
			$current_weight += $p['weight'];
			if ( $rand_val <= $current_weight ) {
				$selected_prize = $p;
				break;
			}
		}

		// اعطای پاداش به کاربر متناسب با نوع
		switch ( $selected_prize['type'] ) {
			case 'double_coins':
			case 'coins':
				$award_amount = floatval( $selected_prize['value'] );
				if ( $award_amount <= 0 ) {
					$award_amount = $base_points;
				}
				$wpdb->query( $wpdb->prepare(
					"UPDATE {$wallets_table} SET balance = balance + %f, total_earned = total_earned + %f WHERE user_id = %d",
					$award_amount,
					$award_amount,
					$user_id
				) );
				$wpdb->insert(
					$transactions_table,
					array(
						'user_id'      => $user_id,
						'type'         => 'earn',
						'amount'       => $award_amount,
						'reference_id' => 0,
						'description'  => '🎁 پاداش جعبه شانس: ' . $selected_prize['title'],
						'created_at'   => current_time( 'mysql' ),
					)
				);
				break;

			case 'freeze_shield':
			case 'streak_freeze':
				$shields = max( 1, intval( $selected_prize['value'] ) );
				$wpdb->query( $wpdb->prepare(
					"UPDATE {$wallets_table} SET streak_freezes = streak_freezes + %d WHERE user_id = %d",
					$shields,
					$user_id
				) );
				break;

			case 'discount_coupon':
				$discount = max( 5, intval( $selected_prize['value'] ) );
				update_user_meta( $user_id, 'fms_mystery_coupon_discount', $discount );
				update_user_meta( $user_id, 'fms_mystery_coupon_active', 1 );
				break;

default:
				// پاداش دلخواه تجربی یا هدیه والد
				update_user_meta( $user_id, 'fms_last_custom_prize_won', $selected_prize['title'] );
				break;
		}

		return $selected_prize;
	}

	/**
	 * اعمال هوشمند قانون تنفس مالی ۵۰٪ هنگام واریز درآمد کار جدید (اقدام WP-07 v1.3.0)
	 * تضمین واریز حداقل ۵۰٪ درآمد جدید به موجودی آزاد جهت حفظ انگیزه و جلوگیری از ورشکستگی روانی
	 *
	 * @param int   $user_id     شناسه فرزند
	 * @param float $task_income درآمد ناخالص کار تاییدشده
	 * @return array شامل سهم واریزی آزاد و سهم کسرشده بابت بدهی معوق
	 */
	public static function apply_debt_restructuring( $user_id, $task_income ) {
		global $wpdb;
		$loans_table        = $wpdb->prefix . 'fms_loans';
		$installments_table = $wpdb->prefix . 'fms_loan_installments';
		$transactions_table = $wpdb->prefix . 'fms_transactions';
		$wallets_table      = $wpdb->prefix . 'fms_wallets';

		$user_id     = (int) $user_id;
		$task_income = (float) $task_income;

		if ( $task_income <= 0 || $user_id <= 0 ) {
			return array( 'free_income' => 0.0, 'deducted_debt' => 0.0 );
		}

		// استخراج قدیمی‌ترین قسط معوق یا سررسیدشده بازپرداخت‌نشده فرزند
		$pending_inst = $wpdb->get_row( $wpdb->prepare(
			"SELECT i.*, l.id AS loan_id 
			 FROM {$installments_table} i 
			 JOIN {$loans_table} l ON i.loan_id = l.id 
			 WHERE l.user_id = %d 
			   AND i.status = 'pending' 
			   AND i.due_date <= NOW() 
			 ORDER BY i.due_date ASC, i.installment_number ASC 
			 LIMIT 1",
			$user_id
		) );

		// اگر بدهی معوقی وجود نداشت، کل درآمد آزاد است
		if ( ! $pending_inst ) {
			return array( 'free_income' => $task_income, 'deducted_debt' => 0.0 );
		}

		// سقف مجاز کسر برای بدهی: حداکثر ۵۰٪ درآمد جدید
		$max_allowed_deduction = floor( $task_income * 0.5 );
		$inst_amount           = (float) $pending_inst->amount;

		// مبلغی که عملاً بابت قسط کسر می‌شود
		$deduct_amount = min( $inst_amount, $max_allowed_deduction );

		// حداقل ۵۰٪ درآمد کار تضمین‌شده به صورت نقد آزاد می‌ماند
		$free_income = $task_income - $deduct_amount;

		if ( $deduct_amount > 0 ) {
			$now_mysql = current_time( 'mysql' );

			if ( $deduct_amount >= $inst_amount ) {
				// قسط به طور کامل تسویه شد
				$wpdb->update(
					$installments_table,
					array(
						'status'        => 'paid',
						'paid_at'       => $now_mysql,
						'auto_deducted' => 1,
					),
					array( 'id' => $pending_inst->id ),
					array( '%s', '%s', '%d' ),
					array( '%d' )
				);

				// بررسی تسویه کامل کل پرونده وام
				$rem_count = (int) $wpdb->get_var( $wpdb->prepare(
					"SELECT COUNT(id) FROM {$installments_table} WHERE loan_id = %d AND status = 'pending'",
					$pending_inst->loan_id
				) );
				if ( 0 === $rem_count ) {
					$wpdb->update( $loans_table, array( 'status' => 'paid' ), array( 'id' => $pending_inst->loan_id ) );
				}
			} else {
				// تسویه بخشی از قسط در چارچوب تنفس مالی
				$wpdb->update(
					$installments_table,
					array( 'amount' => $inst_amount - $deduct_amount ),
					array( 'id' => $pending_inst->id ),
					array( '%f' ),
					array( '%d' )
				);
			}

			// ثبت سند مجزای کسر بابت تنفس مالی در دفتر کل
			$wpdb->insert(
				$transactions_table,
				array(
					'user_id'      => $user_id,
					'type'         => 'loan_repay',
					'amount'       => -$deduct_amount,
					'reference_id' => $pending_inst->id,
					'description'  => "کسر بابت قسط {$pending_inst->installment_number} وام در چارچوب قانون تنفس مالی ۵۰٪",
					'created_at'   => $now_mysql,
				),
				array( '%d', '%s', '%f', '%d', '%s', '%s' )
			);
		}

return array(
			'free_income'   => $free_income,
			'deducted_debt' => $deduct_amount,
		);
	}

/**
	 * استنتاج خودکار بازه‌های ۴گانه شبانه‌روز بر پایه ساعت شروع صلب و قاعده مرزی (Cross-Slot Policy v1.4.2)
	 * در صورت تداخل یا هم‌پوشانی میان دو بازه، ساعت شروع مبنای تعیین هویت و بازه اول خواهد بود.
	 *
	 * @param string|null $time ساعت در قالب HH:MM یا HH:MM:SS
	 * @return string بازه استنتاج‌شده: morning, afternoon, evening, night
	 */
	public static function infer_slot_from_time( $time ) {
		if ( empty( $time ) ) {
			return 'morning';
		}

		$time_parts = explode( ':', trim( (string) $time ) );
		$hour       = isset( $time_parts[0] ) ? (int) $time_parts[0] : 0;

		// 🌅 صبحگاه: ۰۶:۰۰ تا ۱۱:۵۹ (شروع ۶ تا قبل از ۱۲)
		if ( $hour >= 6 && $hour < 12 ) {
			return 'morning';
		}

		// ☀️ عصرگاه: ۱۲:۰۰ تا ۱۶:۵۹ (شروع ۱۲ تا قبل از ۱۷)
		if ( $hour >= 12 && $hour < 17 ) {
			return 'afternoon';
		}

		// 🌆 غروب: ۱۷:۰۰ تا ۲۰:۵۹ (شروع ۱۷ تا قبل از ۲۱)
		if ( $hour >= 17 && $hour < 21 ) {
			return 'evening';
		}

		// 🌙 شبانگاه: ۲۱:۰۰ تا ۰۵:۵۹ (ساعت ۲۱ تا ۲۴ شب و بامداد تا قبل از ۶)
		return 'night';
	}

	/**
	 * اعتبارسنجی افق زمانی یک‌طرفه (Monotonic Time Horizon v1.4.2)
	 * کارها به محض فرارسیدن بازه، تا پایان روز (ساعت ۲۴:۰۰) باز می‌مانند.
	 *
	 * @param string $slot
	 * @param string|null $deadline
	 * @return bool
	 */
	public static function is_slot_accessible( $slot, $deadline = null ) {
		if ( empty( $slot ) || 'anytime' === $slot ) {
			return true;
		}

		if ( ! empty( $deadline ) ) {
			$today_date = current_time( 'Y-m-d' );
			$task_date  = date( 'Y-m-d', strtotime( $deadline ) );
			if ( $task_date > $today_date ) {
				return false; // کار مربوط به روزهای آینده است
			}
			if ( $task_date < $today_date ) {
				return true; // کار مربوط به گذشته است
			}
		}

		$current_hour = (int) current_time( 'H' );

// افق یک‌طرفه: از ساعت شروع بازه به بعد، تا ساعت ۲۴ باز است (استانداردسازی با ماتریس روزانه v1.4.2)
		switch ( $slot ) {
			case 'morning':
				// شروع از ۰۶:۰۰ صبح تا ۲۴:۰۰ شب
				return ( $current_hour >= 6 );
			case 'afternoon':
				// شروع از ۱۲:۰۰ ظهر تا ۲۴:۰۰ شب
				return ( $current_hour >= 12 );
			case 'evening':
				// شروع از ۱۷:۰۰ عصر تا ۲۴:۰۰ شب
				return ( $current_hour >= 17 );
			case 'night':
				// شروع از ۲۱:۰۰ شب تا ۲۴:۰۰ شب (یا بامداد قبل از ۰۶:۰۰)
				return ( $current_hour >= 21 || $current_hour < 6 );
			default:
				return true;
		}
	}

	/**
	 * امکان پیش‌رزرو کارهای بازه بعدی از یک بازه قبل‌تر (Advance Booking v1.4.1)
	 *
	 * @param string $slot
	 * @return bool
	 */
	public static function is_slot_advance_bookable( $slot ) {
		if ( empty( $slot ) || 'anytime' === $slot ) {
			return true;
		}

		$current_hour = (int) current_time( 'H' );

		// مجاز بودن پیش‌رزرو نوبت بعد از یک بازه قبل‌تر
		switch ( $slot ) {
			case 'morning':
				return true;
			case 'afternoon':
				// بازه بعد از صبح؛ از ۵ صبح به بعد قابل پیش‌رزرو است
				return ( $current_hour >= 5 );
			case 'evening':
				// بازه بعد از بعدازظهر؛ از ۱۲ ظهر به بعد قابل پیش‌رزرو است
				return ( $current_hour >= 12 );
			case 'night':
				// بازه بعد از غروب؛ از ۱۷ عصر به بعد قابل پیش‌رزرو است
				return ( $current_hour >= 17 );
			default:
				return true;
		}
	}

	/**
	 * لغو موردی یک رویداد روتین برای یک تاریخ مشخص بدون تغییر در الگوی هفتگی (v1.4.1)
	 *
	 * @param int    $schedule_id شناسه رکورد روتین در جدول ۱۲
	 * @param string $date تاریخ لغو (Y-m-d)
	 * @param string $reason علت لغو (استثنا، بیماری، تعطیلی و...)
	 * @return bool
	 */
	public static function cancel_schedule_instance( $schedule_id, $date, $reason = '' ) {
		global $wpdb;
		$schedules_table = $wpdb->prefix . 'fms_daily_schedules';

		$schedule_id = (int) $schedule_id;
		$date        = sanitize_text_field( $date );
		$reason      = sanitize_text_field( $reason );

		$routine = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$schedules_table} WHERE id = %d",
			$schedule_id
		) );

		if ( ! $routine ) {
			return false;
		}

		// بررسی وجود رکورد لغو برای همین تاریخ
		$existing_record = $wpdb->get_row( $wpdb->prepare(
			"SELECT id FROM {$schedules_table} 
			 WHERE user_id = %d 
			   AND schedule_date = %s 
			   AND start_time = %s 
			   AND (id = %d OR task_id = %d)",
			$routine->user_id,
			$date,
			$routine->start_time,
			$routine->id,
			$routine->task_id
		) );

		if ( $existing_record ) {
			// به‌روزرسانی پرچم لغو رکورد موجود
			return (bool) $wpdb->update(
				$schedules_table,
				array(
					'is_cancelled'  => 1,
					'cancel_reason' => $reason,
					'status'        => 'cancelled',
				),
				array( 'id' => $existing_record->id ),
				array( '%d', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			// درج رکورد مشتق‌شده لغوشده برای تاریخ جاری
			return (bool) $wpdb->insert(
				$schedules_table,
				array(
					'user_id'        => $routine->user_id,
					'schedule_date'  => $date,
					'start_time'     => $routine->start_time,
					'end_time'       => $routine->end_time,
					'scheduled_slot' => $routine->scheduled_slot,
					'block_type'     => $routine->block_type,
					'task_id'        => $routine->task_id,
					'log_id'         => $routine->log_id,
					'title'          => $routine->title,
					'description'    => $routine->description,
					'status'         => 'cancelled',
					'creator_role'   => $routine->creator_role,
					'is_recurring'   => 0, // نمونه لغوشده مستقل است
					'recurring_days' => null,
					'is_cancelled'   => 1,
					'cancel_reason'  => $reason,
				),
				array(
					'%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s'
				)
			);
		}
	}

}