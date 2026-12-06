<?php
/**
 * پیشخوان مدیریت تصاویر و رسانه‌های سامانه همکاری خانه ما (Media Hub)
 * مجهز به استریم امن ضد ۴۰۳ و ردیاب هوشمند تصاویر متصل و رهاشده
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$upload_info = wp_upload_dir();
$media_dir   = trailingslashit( $upload_info['basedir'] ) . 'khaneye-ma-media';
$usage_map   = FMS_Admin::get_media_usage_map();

$files = array();
if ( is_dir( $media_dir ) ) {
	$scanned = scandir( $media_dir );
	foreach ( $scanned as $item ) {
		if ( ! in_array( $item, array( '.', '..', '.htaccess', 'index.php' ), true ) ) {
			$filepath = trailingslashit( $media_dir ) . $item;
			if ( is_file( $filepath ) ) {
				$serve_url = add_query_arg(
					array(
						'action' => 'fms_serve_media',
						'file'   => rawurlencode( $item ),
					),
					admin_url( 'admin-post.php' )
				);

				$files[] = array(
					'name'      => $item,
					'serve_url' => $serve_url,
					'size'      => size_format( filesize( $filepath ), 2 ),
					'perms'     => substr( sprintf( '%o', fileperms( $filepath ) ), -4 ),
					'date'      => date_i18n( 'Y/m/d H:i', filemtime( $filepath ) ),
					'usages'    => isset( $usage_map[ $item ] ) ? $usage_map[ $item ] : array(),
				);
			}
		}
	}
}

$htaccess_status = file_exists( trailingslashit( $media_dir ) . '.htaccess' );
?>

<div class="wrap" style="direction: rtl; font-family: 'Vazirmatn', Tahoma, sans-serif;">
	<h1 style="display:flex; align-items:center; gap:8px;">
		<span>🖼️</span> مدیریت متمرکز رسانه‌ها و تصاویر سامانه
	</h1>
	<p style="color:#64748b; font-size:13px; margin-bottom:20px;">
		تمام تصاویر سامانه از مسیر اختصاصی <code>wp-content/uploads/khaneye-ma-media/</code> خوانده شده و برای جلوگیری از خطای ۴۰۳ از طریق درگاه امن استریم می‌شوند.
	</p>

	<?php if ( isset( $_GET['message'] ) ) : ?>
		<?php if ( 'upload_success' === $_GET['message'] ) : ?>
			<div class="notice notice-success is-dismissible"><p>✅ تصویر با موفقیت آپلود و در مخزن ثبت شد.</p></div>
		<?php elseif ( 'delete_success' === $_GET['message'] ) : ?>
			<div class="notice notice-success is-dismissible"><p>🗑️ تصویر مورد نظر حذف شد.</p></div>
		<?php elseif ( 'upload_failed' === $_GET['message'] ) : ?>
			<div class="notice notice-error is-dismissible"><p>❌ خطا در بارگذاری تصویر.</p></div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- نوار وضعیت سلامت مخزن -->
	<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:16px; margin-bottom:20px; display:flex; flex-wrap:wrap; gap:16px; align-items:center; justify-content:space-between;">
		<div style="display:flex; align-items:center; gap:12px;">
			<div style="width:40px; height:40px; border-radius:50%; background:<?php echo $htaccess_status ? '#ecfdf5' : '#fef2f2'; ?>; display:flex; align-items:center; justify-content:center; font-size:20px;">
				<?php echo $htaccess_status ? '🛡️' : '⚠️'; ?>
			</div>
			<div>
				<strong style="display:block; color:#1e293b; font-size:14px;">وضعیت پوشش امنیتی مخزن</strong>
				<span style="font-size:12px; color:<?php echo $htaccess_status ? '#059669' : '#dc2626'; ?>;">
					<?php echo $htaccess_status ? 'کانفیگ ضد ۴۰۳ (.htaccess) فعال است | سرو از طریق درگاه محافظت‌شده' : 'فایل .htaccess یافت نشد.'; ?>
				</span>
			</div>
		</div>
		<div>
			<span style="font-size:13px; color:#475569; background:#f1f5f9; padding:6px 12px; border-radius:8px;">
				مجموع فایل‌ها: <strong><?php echo count( $files ); ?></strong>
			</span>
		</div>
	</div>

	<!-- باکس بارگذاری تصویر جدید -->
	<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:20px; margin-bottom:25px;">
		<h2 style="font-size:15px; margin-top:0; color:#0f172a;">➕ بارگذاری تصویر جدید</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
			<input type="hidden" name="action" value="fms_upload_media">
			<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-media' ) ); ?>">
			<?php wp_nonce_field( 'fms_upload_media_action', 'fms_upload_nonce' ); ?>

			<input type="file" name="media_file" accept="image/*" required style="padding:6px; border:1px solid #cbd5e1; border-radius:6px; background:#f8fafc;">
			<button type="submit" class="button button-primary">آپلود در مخزن اختصاصی</button>
		</form>
	</div>

	<!-- گالری شبکه‌ای تصاویر همراه با وضعیت مصرف -->
	<h2 style="font-size:15px; color:#0f172a; margin-bottom:12px;">📁 پرونده رسانه‌های موجود</h2>
	
	<?php if ( empty( $files ) ) : ?>
		<div style="background:#f8fafc; border:1px dashed #cbd5e1; border-radius:12px; padding:40px; text-align:center; color:#64748b;">
			هیچ تصویری در مخزن اختصاصی موجود نیست.
		</div>
	<?php else : ?>
		<div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap:16px;">
			<?php foreach ( $files as $file ) : 
				$is_used = ! empty( $file['usages'] );
			?>
				<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; display:flex; flex-direction:column; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
					<div style="height:160px; background:#0f172a; display:flex; align-items:center; justify-content:center; overflow:hidden; position:relative;">
						<img src="<?php echo esc_url( $file['serve_url'] ); ?>" referrerpolicy="no-referrer" alt="<?php echo esc_attr( $file['name'] ); ?>" style="width:100%; height:100%; object-fit:cover; cursor:pointer;" onclick="window.open('<?php echo esc_url( $file['serve_url'] ); ?>', '_blank')">
						
						<div style="position:absolute; top:8px; right:8px;">
							<?php if ( $is_used ) : ?>
								<span style="background:#10b981; color:#fff; font-size:11px; padding:3px 8px; border-radius:6px; font-weight:bold;">در حال استفاده</span>
							<?php else : ?>
								<span style="background:#f97316; color:#fff; font-size:11px; padding:3px 8px; border-radius:6px; font-weight:bold;">⚠️ تصویر رهاشده</span>
							<?php endif; ?>
						</div>
					</div>

					<div style="padding:12px; flex:1; display:flex; flex-direction:column; justify-content:space-between; gap:10px;">
						<div>
							<div style="font-size:13px; font-weight:bold; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo esc_attr( $file['name'] ); ?>">
								<?php echo esc_html( $file['name'] ); ?>
							</div>
							
							<!-- نمایش محل‌های مصرف -->
							<div style="margin-top:8px; font-size:12px; display:flex; flex-direction:column; gap:4px;">
								<?php if ( $is_used ) : ?>
									<?php foreach ( $file['usages'] as $usage ) : ?>
										<span style="background:#f1f5f9; color:#334155; padding:3px 6px; border-radius:4px;">
											<?php echo esc_html( $usage['label'] ); ?>
										</span>
									<?php endforeach; ?>
								<?php else : ?>
									<span style="color:#94a3b8; font-style:italic;">این تصویر در هیچ پاداش یا پروفایلی مصرف نشده است.</span>
								<?php endif; ?>
							</div>

							<div style="font-size:11px; color:#94a3b8; margin-top:8px;">
								حجم: <?php echo esc_html( $file['size'] ); ?> | تاریخ: <?php echo esc_html( $file['date'] ); ?>
							</div>
						</div>

						<div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #f1f5f9; padding-top:8px;">
							<button type="button" class="button button-small" onclick="fmsCopyMediaUrl('<?php echo esc_js( $file['serve_url'] ); ?>')">📋 کپی لینک امن</button>

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('آیا از حذف این تصویر مطمئن هستید؟');" style="margin:0;">
								<input type="hidden" name="action" value="fms_delete_media">
								<input type="hidden" name="file_name" value="<?php echo esc_attr( $file['name'] ); ?>">
								<input type="hidden" name="redirect_url" value="<?php echo esc_url( admin_url( 'admin.php?page=fms-media' ) ); ?>">
								<?php wp_nonce_field( 'fms_delete_media_action', 'fms_del_nonce' ); ?>
								<button type="submit" class="button button-link-delete button-small" style="color:#ef4444;">حذف</button>
							</form>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<script>
function fmsCopyMediaUrl(url) {
	navigator.clipboard.writeText(url).then(function() {
		alert('لینک امن تصویر در کلیپ‌بورد کپی شد:\n' + url);
	});
}
</script>