<?php
/**
 * نصب و راه‌اندازی جداول دیتابیس سامانه همکاری خانه ما
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم
}

class FMS_DB_Installer {

	/**
	 * متد اصلی برای ایجاد جداول
	 */
	public static function install() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix . 'fms_';

		// بارگذاری فایل dbDelta وردپرس
		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

// 1. جدول کارها (Tasks) - ارتقای نسخه ۱.۴.۲ (start_date و start_time صلب)
		$sql_tasks = "CREATE TABLE {$prefix}tasks (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			parent_task_id bigint(20) DEFAULT NULL,
			title varchar(255) NOT NULL,
			type varchar(50) NOT NULL,
			difficulty_multiplier decimal(3,2) DEFAULT 1.00,
			max_time_allowed int(11) DEFAULT 0,
			estimated_time int(11) DEFAULT 0,
			expectations text DEFAULT NULL,
			start_time time DEFAULT NULL,
			start_date date DEFAULT NULL,
			deadline datetime DEFAULT NULL,
			bounty_started_at datetime DEFAULT NULL,
			is_bounty tinyint(1) DEFAULT 0,
			assigned_to bigint(20) DEFAULT NULL,
			assigned_users varchar(255) DEFAULT NULL,
			is_shared tinyint(1) DEFAULT 0,
			is_recurring tinyint(1) DEFAULT 0,
			recurring_days varchar(50) DEFAULT NULL,
			scheduled_slot varchar(50) DEFAULT 'afternoon',
			status varchar(50) DEFAULT 'active',
			creator_id bigint(20) NOT NULL,
			PRIMARY KEY  (id),
			KEY parent_task_id (parent_task_id),
			KEY start_time (start_time),
			KEY start_date (start_date),
			KEY status (status)
		) $charset_collate;";
		dbDelta( $sql_tasks );

		// 2. جدول لاگ و ارزیابی (Task Logs) - ارتقای نسخه ۱.۳ (time_deviation_reason)
		$sql_task_logs = "CREATE TABLE {$prefix}task_logs (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			task_id bigint(20) NOT NULL,
			user_id bigint(20) NOT NULL,
			claimed_time int(11) DEFAULT 0,
			self_rating int(11) DEFAULT NULL,
			parent_rating int(11) DEFAULT NULL,
			rating_tier tinyint(2) DEFAULT NULL,
			share_percent int(11) DEFAULT 100,
			final_points decimal(10,2) DEFAULT 0.00,
			child_note text DEFAULT NULL,
			parent_feedback text DEFAULT NULL,
			time_deviation_reason text DEFAULT NULL,
			is_voluntary tinyint(1) DEFAULT 0,
			scheduled_slot varchar(50) DEFAULT 'afternoon',
			planned_time varchar(10) DEFAULT NULL,
			status varchar(50) DEFAULT 'in_progress',
			is_surprise_bonus tinyint(1) DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY task_id (task_id),
			KEY user_id (user_id),
			KEY created_at (created_at),
			KEY status (status)
		) $charset_collate;";
		dbDelta( $sql_task_logs );

// 3. جدول کیف پول (Wallets) - ارتقای نسخه ۱.۳ (last_streak_date, streak_floor)
		$sql_wallets = "CREATE TABLE {$prefix}wallets (
			user_id bigint(20) NOT NULL,
			balance decimal(10,2) DEFAULT 0.00,
			total_earned decimal(10,2) DEFAULT 0.00,
			current_streak int(11) DEFAULT 0,
			last_streak_date date DEFAULT NULL,
			streak_floor int(11) DEFAULT 0,
			streak_freezes int(11) DEFAULT 1,
			reputation_xp bigint(20) DEFAULT 0,
			level int(11) DEFAULT 1,
			PRIMARY KEY  (user_id)
		) $charset_collate;";
		dbDelta( $sql_wallets );

		// 4. جدول تراکنش‌ها (Transactions)
		$sql_transactions = "CREATE TABLE {$prefix}transactions (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			type varchar(50) NOT NULL,
			amount decimal(10,2) NOT NULL,
			reference_id bigint(20) DEFAULT NULL,
			description text DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) $charset_collate;";
		dbDelta( $sql_transactions );

// 5. جدول فروشگاه پاداش‌ها (Rewards) - ارتقای نسخه ۱.۱ (discount_percent)
		$sql_rewards = "CREATE TABLE {$prefix}rewards (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			type varchar(50) NOT NULL,
			price decimal(10,2) NOT NULL,
			discount_percent int(11) DEFAULT 0,
			collected_points decimal(10,2) DEFAULT 0.00,
			description text DEFAULT NULL,
			icon text DEFAULT NULL,
			deadline datetime DEFAULT NULL,
			suggested_by bigint(20) DEFAULT NULL,
			status varchar(50) DEFAULT 'active',
			PRIMARY KEY  (id)
		) $charset_collate;";
		dbDelta( $sql_rewards );

		// 6. جدول وام‌ها (Loans) - ارتقای ستون‌های اقساط و علت وام
		$sql_loans = "CREATE TABLE {$prefix}loans (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			amount decimal(10,2) NOT NULL,
			repayment_weeks int(11) NOT NULL,
			installments_count int(11) DEFAULT 1,
			reason text DEFAULT NULL,
			due_date datetime DEFAULT NULL,
			status varchar(50) DEFAULT 'pending',
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) $charset_collate;";
		dbDelta( $sql_loans );

		// 7. جدول تفکیکی اقساط وام (Loan Installments) - ارتقای نسخه ۱.۱ (auto_deducted, attempt_count)
		$sql_installments = "CREATE TABLE {$prefix}loan_installments (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			loan_id bigint(20) NOT NULL,
			installment_number int(11) NOT NULL,
			amount decimal(10,2) NOT NULL,
			due_date datetime NOT NULL,
			paid_at datetime DEFAULT NULL,
			status varchar(50) DEFAULT 'pending',
			auto_deducted tinyint(1) DEFAULT 0,
			attempt_count int(11) DEFAULT 0,
			PRIMARY KEY  (id),
			KEY loan_id (loan_id),
			KEY due_date (due_date),
			KEY status (status)
		) $charset_collate;";
		dbDelta( $sql_installments );

		// 8. جدول درخواست‌های نقد کردن امتیاز (Cash-out Requests) - ارتقای نسخه ۱.۱ (payout_status, paid_at)
		$sql_cashouts = "CREATE TABLE {$prefix}cashouts (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			points_requested decimal(10,2) NOT NULL,
			points_approved decimal(10,2) DEFAULT NULL,
			amount_fiat decimal(12,2) DEFAULT NULL,
			status varchar(50) DEFAULT 'pending',
			payout_status varchar(50) DEFAULT 'unpaid',
			paid_at datetime DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY status (status)
		) $charset_collate;";
		dbDelta( $sql_cashouts );

// 9. جدول اختصاصی انتقال‌های P2P بین فرزندان - ارتقای نسخه ۱.۲ (card_theme, gift_note)
		$sql_transfers = "CREATE TABLE {$prefix}p2p_transfers (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			sender_id bigint(20) NOT NULL,
			receiver_id bigint(20) NOT NULL,
			amount decimal(10,2) NOT NULL,
			transfer_type varchar(20) NOT NULL DEFAULT 'gift',
			card_theme varchar(50) DEFAULT 'thanks',
			gift_note text DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'completed',
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			repaid_at datetime DEFAULT NULL,
			PRIMARY KEY  (id)
		) $charset_collate;";
		dbDelta( $sql_transfers );

// 10. جدول خریدهای انجام‌شده و رهگیری تحویل پاداش (بند ۳۲)
		$sql_purchases = "CREATE TABLE {$prefix}purchases (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			reward_id bigint(20) NOT NULL,
			reward_title varchar(255) NOT NULL,
			points_paid decimal(10,2) NOT NULL,
			status varchar(50) DEFAULT 'pending_delivery',
			delivered_at datetime DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) $charset_collate;";
		dbDelta( $sql_purchases );

// 11. جدول پاداش‌های جعبه شانس والدین (Mystery Prizes v1.3.0)
		$sql_mystery_prizes = "CREATE TABLE {$prefix}mystery_prizes (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			type varchar(50) NOT NULL,
			reward_value decimal(10,2) DEFAULT 0.00,
			custom_text text DEFAULT NULL,
			drop_weight int(11) DEFAULT 10,
			is_active tinyint(1) DEFAULT 1,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY type (type),
			KEY is_active (is_active)
		) $charset_collate;";
		dbDelta( $sql_mystery_prizes );

// 12. جدول زمان‌بندی روزانه ۱۸ ساعته و کارهای داوطلبانه (Daily Schedules v1.4.1)
		$sql_daily_schedules = "CREATE TABLE {$prefix}daily_schedules (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			schedule_date date NOT NULL,
			start_time time NOT NULL,
			end_time time NOT NULL,
			scheduled_slot varchar(50) NOT NULL DEFAULT 'morning',
			block_type varchar(50) NOT NULL DEFAULT 'fixed_event',
			task_id bigint(20) DEFAULT NULL,
			log_id bigint(20) DEFAULT NULL,
			title varchar(255) NOT NULL,
			description text DEFAULT NULL,
			status varchar(50) NOT NULL DEFAULT 'scheduled',
			creator_role varchar(20) NOT NULL DEFAULT 'child',
			is_recurring tinyint(1) DEFAULT 0,
			recurring_days varchar(50) DEFAULT NULL,
			is_cancelled tinyint(1) DEFAULT 0,
			cancel_reason varchar(255) DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY schedule_date (schedule_date),
			KEY start_time (start_time),
			KEY scheduled_slot (scheduled_slot),
			KEY block_type (block_type),
			KEY task_id (task_id),
			KEY log_id (log_id),
			KEY status (status),
			KEY status_cancelled (status, is_cancelled),
			KEY user_schedule_time (user_id, schedule_date, start_time),
			KEY user_schedule_status (user_id, schedule_date, status)
		) $charset_collate;";
		dbDelta( $sql_daily_schedules );

		// 13. جدول اهداف پس‌انداز خرد پاداش‌ها و Wishlist (Reward Goals v1.4.2)
		$sql_reward_goals = "CREATE TABLE {$prefix}reward_goals (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			reward_id bigint(20) NOT NULL,
			target_points decimal(10,2) NOT NULL,
			saved_points decimal(10,2) DEFAULT 0.00,
			status varchar(50) DEFAULT 'in_progress',
			achieved_at datetime DEFAULT NULL,
			claimed_at datetime DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY reward_id (reward_id),
			KEY status (status),
			KEY user_goal_status (user_id, status)
		) $charset_collate;";
		dbDelta( $sql_reward_goals );

		// 14. جدول اعلانات برجسته سدکننده ورودی و هدایا (Modal Notifications Gate v1.4.2)
		$sql_notifications = "CREATE TABLE {$prefix}notifications (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			sender_id bigint(20) NOT NULL,
			type varchar(50) NOT NULL,
			title varchar(255) NOT NULL,
			message text DEFAULT NULL,
			card_theme varchar(50) DEFAULT 'proud',
			points_awarded decimal(10,2) DEFAULT 0.00,
			payload_json text DEFAULT NULL,
			priority varchar(20) DEFAULT 'high',
			is_seen tinyint(1) DEFAULT 0,
			seen_at datetime DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY is_seen (is_seen),
			KEY user_unseen (user_id, is_seen)
		) $charset_collate;";
		dbDelta( $sql_notifications );
	}
/**
	 * ارتقای خودکار ساختار دیتابیس بدون نیاز به غیرفعال‌سازی افزونه (Zero-Downtime Migration v1.4.2)
	 */
public static function maybe_update_schema() {
		global $wpdb;

		// ۱. ارتقای جدول وظایف (wp_fms_tasks) - اصلاح ۱ و ارتقای نسخه ۱.۳
		$tasks_table = $wpdb->prefix . 'fms_tasks';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tasks_table}'" ) === $tasks_table ) {
			$task_cols = $wpdb->get_col( "DESC {$tasks_table}", 0 );
			if ( ! empty( $task_cols ) ) {
				if ( ! in_array( 'parent_task_id', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN parent_task_id bigint(20) DEFAULT NULL AFTER id, ADD INDEX (parent_task_id);" );
				}
				if ( ! in_array( 'assigned_users', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN assigned_users varchar(255) DEFAULT NULL AFTER assigned_to;" );
				}
				if ( ! in_array( 'bounty_started_at', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN bounty_started_at datetime DEFAULT NULL AFTER deadline;" );
				}
				if ( ! in_array( 'scheduled_slot', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN scheduled_slot varchar(50) DEFAULT 'afternoon' AFTER recurring_days;" );
				}
				if ( ! in_array( 'estimated_time', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN estimated_time int(11) DEFAULT 0 AFTER max_time_allowed;" );
				}
				if ( ! in_array( 'expectations', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN expectations text DEFAULT NULL AFTER estimated_time;" );
				}
				if ( ! in_array( 'start_time', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN start_time time DEFAULT NULL AFTER expectations, ADD INDEX (start_time);" );
				}
				if ( ! in_array( 'start_date', $task_cols ) ) {
					$wpdb->query( "ALTER TABLE {$tasks_table} ADD COLUMN start_date date DEFAULT NULL AFTER start_time, ADD INDEX (start_date);" );
					// مقداردهی خودکار کارهای پیشین: استخراج تاریخ شروع از روی تاریخ سررسید موجود
					$wpdb->query( "UPDATE {$tasks_table} SET start_date = DATE(deadline) WHERE start_date IS NULL AND deadline IS NOT NULL;" );
				}
			}
		}

		// ۲. ارتقای جدول لاگ وظایف (wp_fms_task_logs) - اصلاح ۲ و ارتقای نسخه ۱.۳
		$logs_table = $wpdb->prefix . 'fms_task_logs';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$logs_table}'" ) === $logs_table ) {
			$log_cols = $wpdb->get_col( "DESC {$logs_table}", 0 );
			if ( ! empty( $log_cols ) ) {
				if ( ! in_array( 'created_at', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN created_at datetime DEFAULT CURRENT_TIMESTAMP, ADD INDEX (created_at);" );
				}
				if ( ! in_array( 'is_surprise_bonus', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN is_surprise_bonus tinyint(1) DEFAULT 0 AFTER status;" );
				}
				if ( ! in_array( 'rating_tier', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN rating_tier tinyint(2) DEFAULT NULL AFTER parent_rating;" );
				}
				if ( ! in_array( 'is_voluntary', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN is_voluntary tinyint(1) DEFAULT 0 AFTER child_note;" );
				}
				if ( ! in_array( 'parent_feedback', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN parent_feedback text DEFAULT NULL AFTER child_note;" );
				}
				if ( ! in_array( 'time_deviation_reason', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN time_deviation_reason text DEFAULT NULL AFTER parent_feedback;" );
				}
				if ( ! in_array( 'scheduled_slot', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN scheduled_slot varchar(50) DEFAULT 'afternoon' AFTER is_voluntary;" );
				}
				if ( ! in_array( 'planned_time', $log_cols ) ) {
					$wpdb->query( "ALTER TABLE {$logs_table} ADD COLUMN planned_time varchar(10) DEFAULT NULL AFTER scheduled_slot;" );
				}
			}
		}

		// ۳. ارتقای جدول کیف پول (wp_fms_wallets) - اصلاح ۳ و ارتقای نسخه ۱.۳
		$wallets_table = $wpdb->prefix . 'fms_wallets';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wallets_table}'" ) === $wallets_table ) {
			$wallet_cols = $wpdb->get_col( "DESC {$wallets_table}", 0 );
			if ( ! empty( $wallet_cols ) ) {
				if ( ! in_array( 'last_streak_date', $wallet_cols ) ) {
					$wpdb->query( "ALTER TABLE {$wallets_table} ADD COLUMN last_streak_date date DEFAULT NULL AFTER current_streak;" );
				}
				if ( ! in_array( 'streak_floor', $wallet_cols ) ) {
					$wpdb->query( "ALTER TABLE {$wallets_table} ADD COLUMN streak_floor int(11) DEFAULT 0 AFTER last_streak_date;" );
				}
				if ( ! in_array( 'streak_freezes', $wallet_cols ) ) {
					$wpdb->query( "ALTER TABLE {$wallets_table} ADD COLUMN streak_freezes int(11) DEFAULT 1 AFTER streak_floor;" );
				}
				if ( ! in_array( 'reputation_xp', $wallet_cols ) ) {
					$wpdb->query( "ALTER TABLE {$wallets_table} ADD COLUMN reputation_xp bigint(20) DEFAULT 0 AFTER streak_freezes;" );
				}
			}
		}

		// ۴. ارتقای جدول پاداش‌ها (wp_fms_rewards)
		$rewards_table = $wpdb->prefix . 'fms_rewards';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$rewards_table}'" ) === $rewards_table ) {
			$reward_cols = $wpdb->get_col( "DESC {$rewards_table}", 0 );
			if ( ! empty( $reward_cols ) ) {
				if ( ! in_array( 'discount_percent', $reward_cols ) ) {
					$wpdb->query( "ALTER TABLE {$rewards_table} ADD COLUMN discount_percent int(11) DEFAULT 0 AFTER price;" );
				}
				if ( ! in_array( 'description', $reward_cols ) ) {
					$wpdb->query( "ALTER TABLE {$rewards_table} ADD COLUMN description text DEFAULT NULL AFTER collected_points;" );
				}
				if ( ! in_array( 'icon', $reward_cols ) ) {
					$wpdb->query( "ALTER TABLE {$rewards_table} ADD COLUMN icon text DEFAULT NULL AFTER description;" );
				}
				if ( ! in_array( 'deadline', $reward_cols ) ) {
					$wpdb->query( "ALTER TABLE {$rewards_table} ADD COLUMN deadline datetime DEFAULT NULL AFTER icon;" );
				}
				if ( ! in_array( 'target_users', $reward_cols ) ) {
					$wpdb->query( "ALTER TABLE {$rewards_table} ADD COLUMN target_users varchar(255) DEFAULT NULL AFTER suggested_by;" );
				}
			}
		}

		// ۵. ارتقای جدول وام‌ها (wp_fms_loans)
		$loans_table = $wpdb->prefix . 'fms_loans';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$loans_table}'" ) === $loans_table ) {
			$loan_cols = $wpdb->get_col( "DESC {$loans_table}", 0 );
			if ( ! empty( $loan_cols ) ) {
				if ( ! in_array( 'installments_count', $loan_cols ) ) {
					$wpdb->query( "ALTER TABLE {$loans_table} ADD COLUMN installments_count int(11) DEFAULT 1 AFTER repayment_weeks;" );
				}
				if ( ! in_array( 'reason', $loan_cols ) ) {
					$wpdb->query( "ALTER TABLE {$loans_table} ADD COLUMN reason text DEFAULT NULL AFTER installments_count;" );
				}
			}
		}

		// ۶. ارتقا و ایجاد جدول تفکیکی اقساط وام (wp_fms_loan_installments)
		$installments_table = $wpdb->prefix . 'fms_loan_installments';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$installments_table}'" ) !== $installments_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$installments_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				loan_id bigint(20) NOT NULL,
				installment_number int(11) NOT NULL,
				amount decimal(10,2) NOT NULL,
				due_date datetime NOT NULL,
				paid_at datetime DEFAULT NULL,
				status varchar(50) DEFAULT 'pending',
				auto_deducted tinyint(1) DEFAULT 0,
				attempt_count int(11) DEFAULT 0,
				PRIMARY KEY  (id),
				KEY loan_id (loan_id),
				KEY due_date (due_date),
				KEY status (status)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		} else {
			$inst_cols = $wpdb->get_col( "DESC {$installments_table}", 0 );
			if ( ! empty( $inst_cols ) ) {
				if ( ! in_array( 'auto_deducted', $inst_cols ) ) {
					$wpdb->query( "ALTER TABLE {$installments_table} ADD COLUMN auto_deducted tinyint(1) DEFAULT 0 AFTER status;" );
				}
				if ( ! in_array( 'attempt_count', $inst_cols ) ) {
					$wpdb->query( "ALTER TABLE {$installments_table} ADD COLUMN attempt_count int(11) DEFAULT 0 AFTER auto_deducted;" );
				}
			}
		}

		// ۷. ارتقا و ایجاد جدول درخواست‌های نقد کردن امتیاز (wp_fms_cashouts)
		$cashouts_table = $wpdb->prefix . 'fms_cashouts';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$cashouts_table}'" ) !== $cashouts_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$cashouts_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				user_id bigint(20) NOT NULL,
				points_requested decimal(10,2) NOT NULL,
				points_approved decimal(10,2) DEFAULT NULL,
				amount_fiat decimal(12,2) DEFAULT NULL,
				status varchar(50) DEFAULT 'pending',
				payout_status varchar(50) DEFAULT 'unpaid',
				paid_at datetime DEFAULT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY status (status)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		} else {
			$cash_cols = $wpdb->get_col( "DESC {$cashouts_table}", 0 );
			if ( ! empty( $cash_cols ) ) {
				if ( ! in_array( 'payout_status', $cash_cols ) ) {
					$wpdb->query( "ALTER TABLE {$cashouts_table} ADD COLUMN payout_status varchar(50) DEFAULT 'unpaid' AFTER status;" );
				}
				if ( ! in_array( 'paid_at', $cash_cols ) ) {
					$wpdb->query( "ALTER TABLE {$cashouts_table} ADD COLUMN paid_at datetime DEFAULT NULL AFTER payout_status;" );
				}
			}
		}

		// ۸. ارتقا و ایجاد جدول انتقال‌های P2P (wp_fms_p2p_transfers) - اصلاح ۴
		$transfers_table = $wpdb->prefix . 'fms_p2p_transfers';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$transfers_table}'" ) !== $transfers_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$transfers_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				sender_id bigint(20) NOT NULL,
				receiver_id bigint(20) NOT NULL,
				amount decimal(10,2) NOT NULL,
				transfer_type varchar(20) NOT NULL DEFAULT 'gift',
				card_theme varchar(50) DEFAULT 'thanks',
				gift_note text DEFAULT NULL,
				status varchar(20) NOT NULL DEFAULT 'completed',
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				repaid_at datetime DEFAULT NULL,
				PRIMARY KEY  (id)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		} else {
			$p2p_cols = $wpdb->get_col( "DESC {$transfers_table}", 0 );
			if ( ! empty( $p2p_cols ) ) {
				if ( ! in_array( 'card_theme', $p2p_cols ) ) {
					$wpdb->query( "ALTER TABLE {$transfers_table} ADD COLUMN card_theme varchar(50) DEFAULT 'thanks' AFTER transfer_type;" );
				}
				if ( ! in_array( 'gift_note', $p2p_cols ) ) {
					$wpdb->query( "ALTER TABLE {$transfers_table} ADD COLUMN gift_note text DEFAULT NULL AFTER card_theme;" );
				}
			}
		}

// ۹. ایجاد جدول خریدهای انجام‌شده در صورت عدم وجود
		$purchases_table = $wpdb->prefix . 'fms_purchases';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$purchases_table}'" ) !== $purchases_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$purchases_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				user_id bigint(20) NOT NULL,
				reward_id bigint(20) NOT NULL,
				reward_title varchar(255) NOT NULL,
				points_paid decimal(10,2) NOT NULL,
				status varchar(50) DEFAULT 'pending_delivery',
				delivered_at datetime DEFAULT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}

// ۱۰. ایجاد جدول پاداش‌های جعبه شانس والدین در صورت عدم وجود (v1.3.0)
		$mystery_table = $wpdb->prefix . 'fms_mystery_prizes';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$mystery_table}'" ) !== $mystery_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$mystery_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				title varchar(255) NOT NULL,
				type varchar(50) NOT NULL,
				reward_value decimal(10,2) DEFAULT 0.00,
				custom_text text DEFAULT NULL,
				drop_weight int(11) DEFAULT 10,
				is_active tinyint(1) DEFAULT 1,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY type (type),
				KEY is_active (is_active)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}

// ۱۱. ایجاد جدول زمان‌بندی روزانه ۱۸ ساعته و کارهای داوطلبانه در صورت عدم وجود (v1.4.1)
		$schedules_table = $wpdb->prefix . 'fms_daily_schedules';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$schedules_table}'" ) !== $schedules_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$schedules_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				user_id bigint(20) NOT NULL,
				schedule_date date NOT NULL,
				start_time time NOT NULL,
				end_time time NOT NULL,
				scheduled_slot varchar(50) NOT NULL DEFAULT 'morning',
				block_type varchar(50) NOT NULL DEFAULT 'fixed_event',
				task_id bigint(20) DEFAULT NULL,
				log_id bigint(20) DEFAULT NULL,
				title varchar(255) NOT NULL,
				description text DEFAULT NULL,
				status varchar(50) NOT NULL DEFAULT 'scheduled',
				creator_role varchar(20) NOT NULL DEFAULT 'child',
				is_recurring tinyint(1) DEFAULT 0,
				recurring_days varchar(50) DEFAULT NULL,
				is_cancelled tinyint(1) DEFAULT 0,
				cancel_reason varchar(255) DEFAULT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY schedule_date (schedule_date),
				KEY start_time (start_time),
				KEY scheduled_slot (scheduled_slot),
				KEY block_type (block_type),
				KEY task_id (task_id),
				KEY log_id (log_id),
				KEY status (status),
				KEY status_cancelled (status, is_cancelled),
				KEY user_schedule_time (user_id, schedule_date, start_time),
				KEY user_schedule_status (user_id, schedule_date, status)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		} else {
			$sch_cols = $wpdb->get_col( "DESC {$schedules_table}", 0 );
			if ( ! empty( $sch_cols ) ) {
				if ( ! in_array( 'is_cancelled', $sch_cols ) ) {
					$wpdb->query( "ALTER TABLE {$schedules_table} ADD COLUMN is_cancelled tinyint(1) DEFAULT 0 AFTER recurring_days;" );
				}
				if ( ! in_array( 'cancel_reason', $sch_cols ) ) {
					$wpdb->query( "ALTER TABLE {$schedules_table} ADD COLUMN cancel_reason varchar(255) DEFAULT NULL AFTER is_cancelled;" );
				}
				$indices = $wpdb->get_results( "SHOW INDEX FROM {$schedules_table}" );
				$has_status_cancel_idx = false;
				if ( ! empty( $indices ) ) {
					foreach ( $indices as $idx ) {
						if ( $idx->Key_name === 'status_cancelled' ) {
							$has_status_cancel_idx = true;
							break;
						}
					}
				}
				if ( ! $has_status_cancel_idx ) {
					$wpdb->query( "ALTER TABLE {$schedules_table} ADD INDEX status_cancelled (status, is_cancelled);" );
				}
			}
		}

		// ۱۲. ساخت جدول سیزدهم اهداف پس‌انداز پاداش‌ها در صورت عدم وجود (wp_fms_reward_goals v1.4.2)
		$goals_table = $wpdb->prefix . 'fms_reward_goals';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$goals_table}'" ) !== $goals_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql_goals = "CREATE TABLE {$goals_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				user_id bigint(20) NOT NULL,
				reward_id bigint(20) NOT NULL,
				target_points decimal(10,2) NOT NULL,
				saved_points decimal(10,2) DEFAULT 0.00,
				status varchar(50) DEFAULT 'in_progress',
				achieved_at datetime DEFAULT NULL,
				claimed_at datetime DEFAULT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY reward_id (reward_id),
				KEY status (status),
				KEY user_goal_status (user_id, status)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql_goals );
		}

		// ۱۳. ساخت جدول چهاردهم اعلانات برجسته و هدایا در صورت عدم وجود (wp_fms_notifications v1.4.2)
		$notif_table = $wpdb->prefix . 'fms_notifications';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$notif_table}'" ) !== $notif_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql_notif = "CREATE TABLE {$notif_table} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				user_id bigint(20) NOT NULL,
				sender_id bigint(20) NOT NULL,
				type varchar(50) NOT NULL,
				title varchar(255) NOT NULL,
				message text DEFAULT NULL,
				card_theme varchar(50) DEFAULT 'proud',
				points_awarded decimal(10,2) DEFAULT 0.00,
				payload_json text DEFAULT NULL,
				priority varchar(20) DEFAULT 'high',
				is_seen tinyint(1) DEFAULT 0,
				seen_at datetime DEFAULT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY is_seen (is_seen),
				KEY user_unseen (user_id, is_seen)
			) $charset_collate;";
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql_notif );
		}
	}
}