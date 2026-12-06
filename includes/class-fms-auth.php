<?php
/**
 * کلاس متمرکز مدیریت دسترسی، احراز هویت و اعتبارسنجی نقش‌ها (RBAC & Isolation)
 * نسخه ۱.۱.۰ - بندهای ۱۷، ۱۸ و ۱۹ چک‌لیست
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FMS_Auth {

	/**
	 * بررسی جامع نقش والد (مدیر کل وردپرس یا متادیتای والد خانوادگی)
	 *
	 * @param int $user_id شناسه کاربر (در صورت صفر، کاربر جاری بررسی می‌شود)
	 * @return bool
	 */
	public static function is_parent( $user_id = 0 ) {
		if ( empty( $user_id ) ) {
			$user_id = get_current_user_id();
		}

		if ( empty( $user_id ) ) {
			return false;
		}

		// بررسی دسترسی مدیریت وردپرس
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}

		// بررسی متادیتای نقش خانواده
		$family_role = get_user_meta( $user_id, 'fms_family_role', true );
		return ( 'parent' === $family_role );
	}

	/**
	 * محافظت سراسری از اکشن‌های والدینی در فرم‌ها (admin-post)
	 * در صورت عدم صلاحیت، اجرای اسکریپت را متوقف می‌سازد.
	 */
	public static function check_parent_access() {
		if ( ! is_user_logged_in() || ! self::is_parent() ) {
			wp_die( 'شما مجوز دسترسی والدینی به این بخش را ندارید.', 'عدم دسترسی', array( 'response' => 403 ) );
		}
	}

	/**
	 * بررسی نقش فرزند (کودک یا نوجوان)
	 *
	 * @param int $user_id
	 * @return bool
	 */
public static function is_child( $user_id = 0 ) {
		if ( empty( $user_id ) ) {
			$user_id = get_current_user_id();
		}

		if ( empty( $user_id ) ) {
			return false;
		}

		// اگر کاربر والد باشد، فرزند محسوب نمی‌شود
		if ( self::is_parent( $user_id ) ) {
			return false;
		}

		return true;
	}

	/**
	 * استخراج فهرست معتبر فرزندان خانواده (حذف قطعی والدین مدیر و غیرمدیر)
	 *
	 * @return WP_User[]
	 */
	public static function get_children() {
		$all_users = get_users( array(
			'role__not_in' => array( 'administrator' ),
		) );

		$children = array();
		foreach ( $all_users as $user ) {
			// اگر کاربر والد نباشد، فرزند خانواده است
			if ( ! self::is_parent( $user->ID ) ) {
				$children[] = $user;
			}
		}

		return $children;
	}
}