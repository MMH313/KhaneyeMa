<?php
/**
 * Plugin Name: سامانه همکاری خانه ما
 * Plugin URI:  #
 * Description: سیستم مدیریت و تقسیم کار خانوادگی بر پایه گیمیفیکیشن، اقتصاد امتیازی و تحلیل رفتار فرزندان.
 * Version:     1.0.0
 * Author:      My Family
 * Text Domain: khaneyyema
 */

// جلوگیری از دسترسی مستقیم به فایل‌های افزونه
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تعریف ثابت‌های کلیدی افزونه برای استفاده در سایر فایل‌ها
 */
define( 'FMS_VERSION', '1.0.0' );
define( 'FMS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FMS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * بارگذاری موتور مرکزی تاریخ و گاه‌شماری شمسی (Jalali DateTime Engine)
 */
require_once FMS_PLUGIN_DIR . 'includes/class-fms-datetime.php';

/**
 * بارگذاری کلاس متمرکز احراز هویت و دسترسی‌ها (RBAC)
 */
require_once FMS_PLUGIN_DIR . 'includes/class-fms-auth.php';

/**
 * بارگذاری کلاس نصاب دیتابیس
 */
require_once FMS_PLUGIN_DIR . 'includes/class-fms-db-installer.php';

/**
 * هوک فعال‌سازی افزونه
 * هنگام فعال کردن افزونه در پیشخوان، جداول دیتابیس ساخته/آپدیت می‌شوند
 */
register_activation_hook( __FILE__, array( 'FMS_DB_Installer', 'install' ) );

/**
 * متد راه‌اندازی کلاس‌های اصلی افزونه
 */
function fms_init_plugin() {
	// بارگذاری هسته مرکزی
	require_once FMS_PLUGIN_DIR . 'includes/class-fms-core.php';
	FMS_Core::init();

	// بارگذاری پنل والدین (فقط در محیط پیشخوان)
	if ( is_admin() ) {
		require_once FMS_PLUGIN_DIR . 'admin/class-fms-admin.php';
		FMS_Admin::init();
	} 
	
	// بارگذاری داشبورد فرزندان 
	// (باید همیشه لود شود زیرا پردازش فرم‌های آن توسط admin-post انجام می‌شود)
	require_once FMS_PLUGIN_DIR . 'public/class-fms-public.php';
	FMS_Public::init();
}// اجرای متد راه‌اندازی پس از لود شدن کامل پلاگین‌های وردپرس
add_action( 'plugins_loaded', 'fms_init_plugin' );
