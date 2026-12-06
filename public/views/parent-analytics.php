<?php
/**
 * سربرگ اختصاصی تحلیل و نمودار والدین در کادر اپلیکیشن
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$logs_table = $wpdb->prefix . 'fms_task_logs';

$children = class_exists( 'FMS_Auth' ) ? FMS_Auth::get_children() : get_users( array( 'role__not_in' => array( 'administrator' ) ) );
$days_keys   = array();
$days_labels = array();

$persian_day_names = array(
	'Sat' => 'شنبه',
	'Sun' => 'یکشنبه',
	'Mon' => 'دوشنبه',
	'Tue' => 'سه‌شنبه',
	'Wed' => 'چهارشنبه',
	'Thu' => 'پنج‌شنبه',
	'Fri' => 'جمعه'
);

for ( $i = 6; $i >= 0; $i-- ) {
	$ts           = strtotime( "-$i days", current_time( 'timestamp' ) );
	$day_sql_date = date( 'Y-m-d', $ts );
	$day_short    = date( 'D', $ts );
	$fa_day_name  = isset( $persian_day_names[ $day_short ] ) ? $persian_day_names[ $day_short ] : $day_short;

	$j_label = $fa_day_name;
	if ( class_exists( 'FMS_Admin' ) && method_exists( 'FMS_Admin', 'gregorian_to_jalali' ) ) {
		list( $jy, $jm, $jd ) = FMS_Admin::gregorian_to_jalali( date( 'Y', $ts ), date( 'm', $ts ), date( 'd', $ts ) );
		$j_label .= ' (' . $jm . '/' . $jd . ')';
	}

	$days_keys[]   = $day_sql_date;
	$days_labels[] = $j_label;
}

$wallets_table         = $wpdb->prefix . 'fms_wallets';
$chart_datasets        = array();
$demotivated_children  = array();
$streak_break_children = array();
$hoarding_children     = array();
$palette               = array( '#3b82f6', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6' );
$color_idx             = 0;

foreach ( $children as $child ) {
	$child_id   = $child->ID;
	$child_name = $child->display_name;

	$wallet  = $wpdb->get_row( $wpdb->prepare( "SELECT balance, current_streak, streak_freezes FROM {$wallets_table} WHERE user_id = %d", $child_id ) );
	$balance = $wallet ? floatval( $wallet->balance ) : 0;
	$streak  = $wallet ? intval( $wallet->current_streak ) : 0;
	$freezes = $wallet ? intval( $wallet->streak_freezes ) : 0;

	// آمار کارهای تاییدشده کل و هفته اخیر
	$all_approved_count = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(id) FROM {$logs_table} WHERE user_id = %d AND status IN ('parent_approved', 'auto_approved')",
		$child_id
	) );
	$week_approved_count = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(id) FROM {$logs_table} WHERE user_id = %d AND status IN ('parent_approved', 'auto_approved') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
		$child_id
	) );

	// ۱. تشخیص افت انگیزه هفتگی (گفت‌وگوی همدلانه)
	if ( $all_approved_count >= 5 && $week_approved_count <= 1 ) {
		$demotivated_children[] = $child_name;
	}

	// ۲. شکست استمرار (صفر شدن زنجیره بدون داشتن سپر در کاربری که سابقه فعالیت داشته است)
	if ( $all_approved_count >= 4 && 0 === $streak && 0 === $freezes ) {
		$streak_break_children[] = array( 'id' => $child_id, 'name' => $child_name );
	}

	// ۳. انباشت نقدینگی بالا (موجودی بالای ۳۰۰ امتیاز بدون مصرف - پیشنهاد پاداش جمعی/تجربی)
	if ( $balance >= 300 ) {
		$hoarding_children[] = array( 'name' => $child_name, 'balance' => $balance );
	}

	// استخراج زمان واقعی روزانه بر مبنای دقایق واقعی تقویم
	$daily_minutes = array();
	foreach ( $days_keys as $day_date ) {
		$minutes = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COALESCE(SUM(claimed_time), 0) 
			 FROM {$logs_table} 
			 WHERE user_id = %d 
			   AND status IN ('parent_approved', 'auto_approved', 'pending') 
			   AND DATE(created_at) = %s",
			$child_id,
			$day_date
		) );
		$daily_minutes[] = $minutes;
	}

	$current_color    = $palette[ $color_idx % count( $palette ) ];
	$chart_datasets[] = array(
		'label'           => $child_name,
		'data'            => $daily_minutes,
		'borderColor'     => $current_color,
		'backgroundColor' => $current_color . '22',
		'borderWidth'     => 2,
		'fill'            => true,
		'tension'         => 0.35,
		'pointRadius'     => 4
	);
	$color_idx++;
}
?>

<!-- بلوک جامع هشدارهای مربی‌گری فعال (Active Pedagogical Advisories) -->
<?php if ( ! empty( $streak_break_children ) || ! empty( $hoarding_children ) || ! empty( $demotivated_children ) ) : ?>
	<div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">

		<!-- ۱. شکست استمرار و پیشنهاد سپر انجماد تشویقی -->
		<?php foreach ( $streak_break_children as $sbc ) : ?>
			<div style="background: #eff6ff; border-right: 4px solid #3b82f6; border-radius: 10px; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
				<div>
					<strong style="color: #1e40af; font-size: 13px;">🛡️ پیشنهاد مربی‌گری: احیای زنجیره استمرار برای <?php echo esc_html( $sbc['name'] ); ?></strong>
					<p style="margin: 4px 0 0 0; color: #1e3a8a; font-size: 12px; line-height: 1.5;">
						زنجیره روزانه این فرزند به پایان رسیده و سپر محافظ ندارد. برای پیشگیری از دلسردی، می‌توانید یک سپر تشویقی به او هدیه دهید.
					</p>
				</div>
				<button type="button" class="button" onclick="fmsOpenTab(null, 'tab-parent-wallet')" style="background: #2563eb; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: bold; cursor: pointer;">
					🎁 اهدای هدیه در کیف پول
				</button>
			</div>
		<?php endforeach; ?>

		<!-- ۲. انباشت امتیاز بالا و هدایت به اهداف خانوادگی و تجربی -->
		<?php if ( ! empty( $hoarding_children ) ) : ?>
			<div style="background: #fdf4ff; border-right: 4px solid #c026d3; border-radius: 10px; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
				<div>
					<strong style="color: #86198f; font-size: 13px;">🎯 فرصت تربیتی: هدایت نقدینگی به اهداف جمعی و خاطره‌ساز</strong>
					<p style="margin: 4px 0 0 0; color: #701a75; font-size: 12px; line-height: 1.5;">
						موجودی امتیاز برخی فرزندان افزایش زیادی داشته است. پیشنهاد می‌شود یک <strong>پاداش تجربی خانوادگی</strong> در فروشگاه تعریف کنید تا روحیه مشارکت تقویت شود.
					</p>
				</div>
				<button type="button" class="button" onclick="fmsOpenTab(null, 'tab-parent-store')" style="background: #a21caf; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: bold; cursor: pointer;">
					⛺ تعریف پاداش در فروشگاه
				</button>
			</div>
		<?php endif; ?>

		<!-- ۳. افت مشارکت و دعوت به گفت‌وگوی شبانه -->
		<?php if ( ! empty( $demotivated_children ) ) : ?>
			<div style="background: #fffbeb; border-right: 4px solid #f59e0b; border-radius: 10px; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
				<div>
					<strong style="color: #b45309; font-size: 13px;">💬 نگاه مشاوره‌ای: افت مشارکت در روزهای اخیر</strong>
					<p style="margin: 4px 0 0 0; color: #78350f; font-size: 12px; line-height: 1.5;">
						مشارکت <strong><?php echo esc_html( implode( '، ', $demotivated_children ) ); ?></strong> کاهش داشته است. به جای تکالیف دستوری، پیشنهاد می‌شود در دورهمی شبانه یک گفت‌وگوی کوتاه و صمیمانه با هم داشته باشید.
					</p>
				</div>
				<span style="background: #fef3c7; color: #92400e; padding: 5px 12px; border-radius: 6px; font-size: 11px; font-weight: bold;">
					نیاز به شنیدن و همدلی ❤️
				</span>
			</div>
		<?php endif; ?>

	</div>
<?php endif; ?>

<div style="background: #ffffff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
	<h3 style="margin-top:0; color:#0f172a; font-size:16px; border-bottom:2px solid #f1f5f9; padding-bottom:12px;">📈 تحلیل روند مشارکت (۷ روز گذشته)</h3>

	<div style="position: relative; height: 300px; width: 100%;">
		<canvas id="fmsParticipationChartApp"></canvas>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
var fmsAnalyticsChartInstance = null;

function fmsInitOrUpdateChart() {
	if ( typeof Chart === 'undefined' ) return;
	var canvas = document.getElementById('fmsParticipationChartApp');
	if ( ! canvas ) return;

	// عدم اجرای رندر چارت در صورتی که سربرگ هنوز نامرئی است
	if ( canvas.offsetParent === null ) return;

	var ctx = canvas.getContext('2d');
	if ( fmsAnalyticsChartInstance ) {
		fmsAnalyticsChartInstance.destroy();
	}

	try {
		fmsAnalyticsChartInstance = new Chart(ctx, {
			type: 'line',
			data: {
				labels: <?php echo json_encode( $days_labels ); ?>,
				datasets: <?php echo json_encode( $chart_datasets ); ?>
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				resizeDelay: 200,
				plugins: {
					legend: {
						position: 'top',
						rtl: true,
						labels: {
							font: { family: 'Vazirmatn, Tahoma', size: 12 }
						}
					},
					tooltip: {
						rtl: true,
						bodyFont: { family: 'Vazirmatn, Tahoma' },
						titleFont: { family: 'Vazirmatn, Tahoma' },
						callbacks: {
							label: function(context) {
								return context.dataset.label + ': ' + context.parsed.y + ' دقیقه تلاش';
							}
						}
					}
				},
				scales: {
					y: {
						beginAtZero: true,
						title: {
							display: true,
							text: 'مدت تلاش (دقیقه)',
							font: { family: 'Vazirmatn, Tahoma', size: 11 }
						}
					},
					x: {
						ticks: {
							font: { family: 'Vazirmatn, Tahoma', size: 11 }
						}
					}
				}
			}
		});
	} catch (err) {
		console.warn('تلاش برای رندر نمودار با خطا مهار شد:', err);
	}
}

document.addEventListener('DOMContentLoaded', function() {
	// بررسی رندر اولیه فقط در صورتی که تب تحلیل در آغاز فعال باشد
	var parentPane = document.getElementById('tab-parent-analytics');
	if ( parentPane && parentPane.classList.contains('active') ) {
		setTimeout(fmsInitOrUpdateChart, 200);
	}
});

// نوسازی ایمن نمودار هنگام کلیک بر سربرگ تحلیل
window.addEventListener('click', function(e) {
	if ( e.target && e.target.closest && e.target.closest('.fms-tab-btn[onclick*="tab-parent-analytics"]') ) {
		setTimeout(fmsInitOrUpdateChart, 250);
	}
});
</script>
