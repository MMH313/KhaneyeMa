<?php
/**
 * Template Name: بوم خالی (اختصاصی سامانه خانه ما)
 * 
 * این قالب برای حذف هدر، فوتر و تمام استایل‌های قالب وردپرس 
 * و نمایش یکپارچه کادر سامانه طراحی شده است.
 */

// جلوگیری از اجرای افزونه‌ها و استایل‌های غیرضروری قالب
define( 'WP_USE_THEMES', false );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
	<title><?php bloginfo('name'); ?> - سامانه خانه ما</title>
	
	<?php 
	// فقط فایل‌های ضروری وردپرس و افزونه‌ها (مثل استایل‌های خودمان) لود شوند
	wp_head(); 
	?>
	
	<style>
		/* ریست کردن استایل‌های پایه برای بوم خالی */
		html, body {
			margin: 0 !important;
			padding: 0 !important;
			width: 100%;
			height: 100vh;
			background-color: #f1f5f9; /* رنگ پس‌زمینه ملایم */
			display: flex;
			align-items: center;
			justify-content: center;
			overflow-x: hidden;
		}
		
		#wpadminbar {
			display: none !important; /* اطمینان از مخفی ماندن نوار ادمین */
		}
		
		/* اطمینان از اینکه کادر ما در مرکز صفحه قرار می‌گیرد */
		.fms-app-viewport {
			margin: 0 auto !important;
			height: 96vh; /* تنظیم ارتفاع برای پر کردن صفحه با کمی حاشیه */
			max-height: 900px;
		}
	</style>
</head>
<body <?php body_class(); ?>>

	<?php 
	// حلقه وردپرس برای اجرای شورت‌کد داخل برگه
	if ( have_posts() ) : 
		while ( have_posts() ) : the_post();
			the_content();
		endwhile;
	endif; 
	?>

	<?php 
	// اسکریپت‌های ضروری وردپرس در فوتر
	wp_footer(); 
	?>
</body>
</html>
