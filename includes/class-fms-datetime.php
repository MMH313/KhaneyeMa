<?php
/**
 * موتور مرکزی تاریخ و گاه‌شماری شمسی (Jalali DateTime Engine)
 * سامانه همکاری خانه ما - نسخه ۱.۱.۰
 * 
 * تبدیل دقیق دوطرفه میلادی و شمسی، روزهای هفته و فرمت‌بندی خروجی بدون وابستگی خارجی.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم
}

class FMS_DateTime {

	/**
	 * نقشه نام روزهای رسمی هفته در گاه‌شماری هجری شمسی
	 */
	public static $weekdays = array(
		0 => 'شنبه',
		1 => 'یکشنبه',
		2 => 'دوشنبه',
		3 => 'سه‌شنبه',
		4 => 'چهارشنبه',
		5 => 'پنج‌شنبه',
		6 => 'جمعه',
	);

	/**
	 * نقشه نام ماه‌های هجری شمسی
	 */
	public static $months = array(
		1  => 'فروردین',
		2  => 'اردیبهشت',
		3  => 'خرداد',
		4  => 'تیر',
		5  => 'مرداد',
		6  => 'شهریور',
		7  => 'مهر',
		8  => 'آبان',
		9  => 'آذر',
		10 => 'دی',
		11 => 'بهمن',
		12 => 'اسفند',
	);

	/**
	 * تبدیل تاریخ میلادی به هجری شمسی (الگوریتم دقیق ریاضی جلالی)
	 *
	 * @param int $g_y سال میلادی
	 * @param int $g_m ماه میلادی
	 * @param int $g_d روز میلادی
	 * @return array آرایه شامل [سال شمسی, ماه شمسی, روز شمسی]
	 */
	public static function gregorian_to_jalali( $g_y, $g_m, $g_d ) {
		$g_y = (int) $g_y;
		$g_m = (int) $g_m;
		$g_d = (int) $g_d;

		$g_days_in_month = array( 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
		$j_days_in_month = array( 31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29 );

		$gy = $g_y - 1600;
		$gm = $g_m - 1;
		$gd = $g_d - 1;

		$g_day_no = 365 * $gy + (int) ( ( $gy + 3 ) / 4 ) - (int) ( ( $gy + 99 ) / 100 ) + (int) ( ( $gy + 399 ) / 400 );

		for ( $i = 0; $i < $gm; ++$i ) {
			$g_day_no += $g_days_in_month[ $i ];
		}
		if ( $gm > 1 && ( ( $g_y % 4 == 0 && $g_y % 100 != 0 ) || ( $g_y % 400 == 0 ) ) ) {
			$g_day_no++;
		}
		$g_day_no += $gd;

		$j_day_no = $g_day_no - 79;

		$j_np = (int) ( $j_day_no / 12053 );
		$j_day_no = $j_day_no % 12053;

		$jy = 979 + 33 * $j_np + 4 * (int) ( $j_day_no / 1461 );
		$j_day_no %= 1461;

		if ( $j_day_no >= 366 ) {
			$jy += (int) ( ( $j_day_no - 1 ) / 365 );
			$j_day_no = ( $j_day_no - 1 ) % 365;
		}

		for ( $i = 0; $i < 11 && $j_day_no >= $j_days_in_month[ $i ]; ++$i ) {
			$j_day_no -= $j_days_in_month[ $i ];
		}
		$jm = $i + 1;
		$jd = $j_day_no + 1;

		return array( (int) $jy, (int) $jm, (int) $jd );
	}

	/**
	 * تبدیل تاریخ هجری شمسی به میلادی
	 *
	 * @param int $j_y سال شمسی
	 * @param int $j_m ماه شمسی
	 * @param int $j_d روز شمسی
	 * @return array آرایه شامل [سال میلادی, ماه میلادی, روز میلادی]
	 */
	public static function jalali_to_gregorian( $j_y, $j_m, $j_d ) {
		$j_y = (int) $j_y;
		$j_m = (int) $j_m;
		$j_d = (int) $j_d;

		$jy = $j_y - 979;
		$jm = $j_m - 1;
		$jd = $j_d - 1;

		$j_day_no = 365 * $jy + (int) ( $jy / 33 ) * 8 + (int) ( ( ( $jy % 33 ) + 3 ) / 4 );
		for ( $i = 0; $i < $jm; ++$i ) {
			$j_day_no += ( $i < 6 ) ? 31 : 30;
		}
		$j_day_no += $jd;

		$g_day_no = $j_day_no + 79;

		$gy = 1600 + 400 * (int) ( $g_day_no / 146097 );
		$g_day_no = $g_day_no % 146097;

		$leap = true;
		if ( $g_day_no >= 36525 ) {
			$g_day_no--;
			$gy += 100 * (int) ( $g_day_no / 36524 );
			$g_day_no = $g_day_no % 36524;

			if ( $g_day_no >= 365 ) {
				$g_day_no++;
			} else {
				$leap = false;
			}
		}

		$gy += 4 * (int) ( $g_day_no / 1461 );
		$g_day_no %= 1461;

		if ( $g_day_no >= 366 ) {
			$leap = false;
			$g_day_no--;
			$gy += (int) ( $g_day_no / 365 );
			$g_day_no = $g_day_no % 365;
		}

		$g_days_in_month = array( 31, ( ( $leap && ( $gy % 4 == 0 && $gy % 100 != 0 ) || ( $gy % 400 == 0 ) ) ? 29 : 28 ), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
		for ( $i = 0; $i < 12 && $g_day_no >= $g_days_in_month[ $i ]; ++$i ) {
			$g_day_no -= $g_days_in_month[ $i ];
		}
		$gm = $i + 1;
		$gd = $g_day_no + 1;

		return array( (int) $gy, (int) $gm, (int) $gd );
	}

	/**
	 * استخراج ایندکس عددی روز هفته در تقویم ایران (شنبه = ۰ تا جمعه = ۶)
	 *
	 * @param int|null $timestamp تایم‌استمپ ورودی (اختیاری؛ پیش‌فرض زمان فعلی وردپرس)
	 * @return int عدد ۰ تا ۶
	 */
	public static function get_persian_weekday_index( $timestamp = null ) {
		if ( null === $timestamp ) {
			$timestamp = current_time( 'timestamp' );
		}
		// date('w') در PHP: یکشنبه = 0, دوشنبه = 1, ..., شنبه = 6
		$php_w = (int) gmdate( 'w', (int) $timestamp );
		// نگاشت به استاندارد ایران: شنبه = 0, یکشنبه = 1, ..., جمعه = 6
		return ( $php_w + 1 ) % 7;
	}

	/**
	 * نام روز هفته به فارسی
	 *
	 * @param int|null $timestamp
	 * @return string نام روز (شنبه تا جمعه)
	 */
	public static function get_persian_weekday_name( $timestamp = null ) {
		$idx = self::get_persian_weekday_index( $timestamp );
		return isset( self::$weekdays[ $idx ] ) ? self::$weekdays[ $idx ] : '';
	}

	/**
	 * تبدیل ورودی‌های فرم والد (سال، ماه، روز، ساعت، دقیقه شمسی) به زمان استاندارد دیتابیس MySQL
	 *
	 * @param int $j_y سال شمسی
	 * @param int $j_m ماه شمسی
	 * @param int $j_d روز شمسی
	 * @param int $hour ساعت (پیش‌فرض 23)
	 * @param int $minute دقیقه (پیش‌فرض 59)
	 * @return string تاریخ به فرمت Y-m-d H:i:s میلادی
	 */
	public static function jalali_to_mysql_datetime( $j_y, $j_m, $j_d, $hour = 23, $minute = 59 ) {
		list( $gy, $gm, $gd ) = self::jalali_to_gregorian( $j_y, $j_m, $j_d );
		return sprintf( '%04d-%02d-%02d %02d:%02d:00', $gy, $gm, $gd, (int) $hour, (int) $minute );
	}

	/**
	 * فرمت‌بندی تاریخ شمسی با تضمین عدم درج کاما و ویرگول روی رقم سال
	 *
	 * @param string $format فرمت (پیش‌فرض 'Y/m/d' یا فرمت‌های متنی)
	 * @param int|null $timestamp
	 * @return string تاریخ شمسی قالب‌بندی‌شده
	 */
	public static function date( $format = 'Y/m/d', $timestamp = null ) {
		if ( null === $timestamp ) {
			$timestamp = current_time( 'timestamp' );
		} elseif ( is_string( $timestamp ) && ! is_numeric( $timestamp ) ) {
			$timestamp = strtotime( $timestamp );
		}

		$timestamp = (int) $timestamp;
		$gy = (int) gmdate( 'Y', $timestamp );
		$gm = (int) gmdate( 'n', $timestamp );
		$gd = (int) gmdate( 'j', $timestamp );

		list( $jy, $jm, $jd ) = self::gregorian_to_jalali( $gy, $gm, $gd );

		$weekday_name = self::get_persian_weekday_name( $timestamp );
		$month_name   = isset( self::$months[ $jm ] ) ? self::$months[ $jm ] : '';

		// جایگزینی کاراکترهای فرمت
		$replacements = array(
			'Y' => sprintf( '%04d', $jy ),                         // سال ۴ رقمی (تضمین بدون ویرگول)
			'y' => sprintf( '%02d', $jy % 100 ),                   // سال ۲ رقمی
			'm' => sprintf( '%02d', $jm ),                         // ماه ۲ رقمی با صفر
			'n' => (string) $jm,                                   // ماه بدون صفر
			'd' => sprintf( '%02d', $jd ),                         // روز ۲ رقمی با صفر
			'j' => (string) $jd,                                   // روز بدون صفر
			'F' => $month_name,                                    // نام کامل ماه شمسی
			'l' => $weekday_name,                                  // نام روز هفته فارسی
			'H' => gmdate( 'H', $timestamp ),                      // ساعت ۲۴ ساعته
			'i' => gmdate( 'i', $timestamp ),                      // دقیقه
			's' => gmdate( 's', $timestamp ),                      // ثانیه
		);

		$output = '';
		$len = strlen( $format );
		for ( $i = 0; $i < $len; $i++ ) {
			$char = $format[ $i ];
			if ( isset( $replacements[ $char ] ) ) {
				$output .= $replacements[ $char ];
			} else {
				$output .= $char;
			}
		}

		// حذف نهایی هرگونه کاما یا ویرگول فارسی از سال شمسی
		$output = str_replace( array( ',', '٬' ), '', $output );
		return $output;
	}
}

/**
 * تابع سراسری هلپر تاریخ شمسی جهت استفاده آسان در تمامی کنترلرها و Viewها
 *
 * @param string $format فرمت مدنظر (مثلاً 'l، j F Y' یا 'Y/m/d H:i')
 * @param int|string|null $timestamp
 * @return string تاریخ تمیز شمسی
 */
function fms_jdate( $format = 'Y/m/d', $timestamp = null ) {
	return FMS_DateTime::date( $format, $timestamp );
}