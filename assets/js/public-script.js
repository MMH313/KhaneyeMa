/**
 * اسکریپت تعاملی کادر: سوئیچ تب‌ها، سوایپ موبایلی، بومی‌سازی و گیمیفیکیشن
 */

function fmsOpenTab(evt, tabId) {
	var i, tabPanes, tabBtns;
	tabPanes = document.getElementsByClassName("fms-tab-pane");
	for (i = 0; i < tabPanes.length; i++) {
		tabPanes[i].classList.remove("active");
	}
	tabBtns = document.getElementsByClassName("fms-tab-btn");
	for (i = 0; i < tabBtns.length; i++) {
		tabBtns[i].classList.remove("active");
	}
	var targetPane = document.getElementById(tabId);
	if (targetPane) {
		targetPane.classList.add("active");
	}
	// پشتیبانی از کلیک روی آیکون یا متن داخل دکمه
	var targetBtn = evt ? (evt.currentTarget || (evt.target ? evt.target.closest('.fms-tab-btn') : null)) : null;
	if (!targetBtn && tabId) {
		targetBtn = document.querySelector(".fms-tab-btn[onclick*='" + tabId + "']");
	}
	if (targetBtn) {
		targetBtn.classList.add("active");
	}

	// همگام‌سازی پارامتر آدرس بدون رفرش برای جلوگیری از پرش با دکمه Back (اصلاح ۲۴ چک‌لیست)
	if (tabId && window.history && window.history.replaceState) {
		var currentUrl = new URL(window.location.href);
		currentUrl.searchParams.set('active_tab', tabId);
		window.history.replaceState({ active_tab: tabId }, '', currentUrl.toString());
	}
}

// واکنش به حرکت با دکمه بازگشت/جلو مرورگر (Popstate)
window.addEventListener('popstate', function(event) {
	var urlParams = new URLSearchParams(window.location.search);
	var activeTabParam = urlParams.get('active_tab');
	if (activeTabParam) {
		fmsOpenTab(null, activeTabParam);
	}
});

document.addEventListener("DOMContentLoaded", function() {
	// ۱. اجرای ضابطه‌مند افکت‌های گیمیفیکیشن، پاپ‌آپ شانس و اعلانات درون‌کادری (v1.3.0)
	var urlParams = new URLSearchParams(window.location.search);
	var msgParam  = urlParams.get('message');

	// جعبه شانس منحصراً در صورت برنده شدن پاداش شگفت‌انگیز باز می‌شود
	if (msgParam === 'surprise_awarded' || window.location.href.indexOf('is_surprise=1') > -1) {
		fmsOpenMysteryBox();
	}

	// پخش افکت جشن صرفاً در رویدادهای مشخص (نه ورود، رفرش عادی یا تغییر سربرگ)
	if (msgParam === 'task_approved_celebrate' || msgParam === 'surprise_awarded') {
		fmsTriggerStarConfetti();
		fmsPlayCheerSound();
	}

	// تبدیل اعلان‌های موجود به ساختار توست استاندارد
	var dismissibleAlerts = document.querySelectorAll(".fms-auto-dismiss, .notice-success");
	dismissibleAlerts.forEach(function(alertBox) {
		var alertText = alertBox.textContent || alertBox.innerText;
		if (alertText && alertText.trim().length > 0) {
			fmsShowToast(alertText.trim(), 'success', 3500);
			if (alertBox.parentNode) alertBox.parentNode.removeChild(alertBox);
		}
	});

// ۲. بومی‌سازی اعداد به فارسی (پس از مکث کوتاه برای رندر کامل)
	setTimeout(fmsPersianizeNumbers, 100);

	// فعال‌سازی سراسری ارسال ایجکس فرم‌های کادر
	fmsBindAjaxForms(document);

// ۳. فعال‌سازی جادوی سوایپ (Swipe to Navigate)
	fmsInitSwipe();

// ۴. حفظ و بازگشایی خودکار سربرگ فعال پس از ارسال فرم یا رفرش
	var urlParams = new URLSearchParams(window.location.search);
	var activeTabParam = urlParams.get('active_tab');
	if (activeTabParam) {
		fmsOpenTab(null, activeTabParam);
	}

	// ۵. قفل موقت دکمه‌های فرم پس از نخستین کلیک (Double-Click Lock - اصلاح ۲۶ چک‌لیست)
	document.querySelectorAll("form:not(.no-lock)").forEach(function(form) {
		form.addEventListener("submit", function(e) {
			if (form.getAttribute("data-submitted") === "true") {
				e.preventDefault();
				return false;
			}
			var submitBtns = form.querySelectorAll("button[type='submit'], input[type='submit']");
			submitBtns.forEach(function(btn) {
				btn.setAttribute("data-orig-text", btn.innerHTML || btn.value);
				btn.style.opacity = "0.7";
				btn.style.pointerEvents = "none";
				if (btn.tagName.toLowerCase() === 'button') {
					btn.innerHTML = "⏳ در حال ثبت...";
				}
			});
			form.setAttribute("data-submitted", "true");
		});
	});
});

// موتور هوشمند تشخیص کشیدن انگشت (Touch Swipe Gestures) - بند ۳
function fmsInitSwipe() {
	var startX = 0;
	var startY = 0;
	var endX = 0;
	var endY = 0;
	var viewport = document.querySelector('.fms-app-viewport');
	
	if (!viewport) return;

	viewport.addEventListener('touchstart', function(e) {
		// اگر لمس روی فیلدهای فرم، دکمه‌ها یا اسلایدر باشد، مانع سوایپ نشود
		var targetTag = e.target.tagName.toLowerCase();
		if (['input', 'textarea', 'select', 'button', 'a'].indexOf(targetTag) > -1) {
			return;
		}
		startX = e.changedTouches[0].clientX;
		startY = e.changedTouches[0].clientY;
	}, { passive: true });

	viewport.addEventListener('touchend', function(e) {
		endX = e.changedTouches[0].clientX;
		endY = e.changedTouches[0].clientY;
		processSwipe();
	}, { passive: true });

	function processSwipe() {
		var diffX = endX - startX;
		var diffY = endY - startY;

		// شرط ۱: آستانه حرکت افقی حداقل ۵۰ پیکسل باشد
		// شرط ۲: بردار افقی به طور محسوسی بزرگتر از بردار عمودی باشد (کاربر قصد اسکرول صفحه را نداشته است)
		if (Math.abs(diffX) > 50 && Math.abs(diffX) > Math.abs(diffY) * 1.5) {
			var nav = document.querySelector('.fms-tabs-nav');
			if (!nav) return;

			var btns = Array.from(nav.querySelectorAll('.fms-tab-btn'));
			var activeBtn = nav.querySelector('.fms-tab-btn.active');
			if (!activeBtn) return;

			var currentIndex = btns.indexOf(activeBtn);

// اصلاح جهت سوایپ در زبان فارسی:
			// کشیدن از چپ به راست (diffX > 0) = رفتن به سربرگ سمت چپ (تب بعدی در راستای دید)
			// کشیدن از راست به چپ (diffX < 0) = رفتن به سربرگ سمت راست (تب قبلی)
			if (diffX > 0 && currentIndex < btns.length - 1) {
				if (window.navigator && window.navigator.vibrate) window.navigator.vibrate(12);
				btns[currentIndex + 1].click();
			} else if (diffX < 0 && currentIndex > 0) {
				if (window.navigator && window.navigator.vibrate) window.navigator.vibrate(12);
				btns[currentIndex - 1].click();
			}
		}
	}
}

function fmsPlayCheerSound() {
	try {
		var AudioContext = window.AudioContext || window.webkitAudioContext;
		if (!AudioContext) return;
		var ctx = new AudioContext();
		var osc = ctx.createOscillator();
		var gain = ctx.createGain();
		osc.connect(gain);
		gain.connect(ctx.destination);
		osc.type = 'sine';
		osc.frequency.setValueAtTime(987.77, ctx.currentTime);
		osc.frequency.setValueAtTime(1318.51, ctx.currentTime + 0.1);
		gain.gain.setValueAtTime(0.1, ctx.currentTime);
		gain.gain.exponentialRampToValueAtTime(0.00001, ctx.currentTime + 0.5);
		osc.start(ctx.currentTime);
		osc.stop(ctx.currentTime + 0.5);
	} catch (e) { console.log("مرورگر از صدا پشتیبانی نمی‌کند."); }
}

function fmsTriggerStarConfetti() {
	var stars = ["⭐", "🌟", "✨", "🚀", "🎉"];
	var centerX = window.innerWidth / 2;
	var centerY = window.innerHeight / 3;

	for (var i = 0; i < 20; i++) {
		var star = document.createElement("div");
		star.className = "fms-star-burst";
		star.innerText = stars[Math.floor(Math.random() * stars.length)];
		star.style.left = centerX + "px";
		star.style.top = centerY + "px";

		var angle = Math.random() * Math.PI * 2;
		var distance = 80 + Math.random() * 160;
		var tx = Math.cos(angle) * distance + "px";
		var ty = Math.sin(angle) * distance + "px";

		star.style.setProperty("--tx", tx);
		star.style.setProperty("--ty", ty);

		document.body.appendChild(star);

		setTimeout(function(el) {
			if (el && el.parentNode) {
				el.parentNode.removeChild(el);
			}
		}, 1200, star);
	}
}

function fmsPersianizeNumbers() {
	var persianMap = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
	var container = document.querySelector('.fms-app-viewport');
	if (!container) return;

	var walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, null, false);
	var node;
	while ((node = walker.nextNode())) {
		// مستثنی کردن تگ‌های ورودی فرم، اسکریپت‌ها و المان‌های پیش‌نمایش رسانه
		var parentTag = node.parentElement ? node.parentElement.tagName.toLowerCase() : '';
		if (['input', 'textarea', 'script', 'style', 'code'].indexOf(parentTag) > -1) {
			continue;
		}

		var text = node.nodeValue;
		// نادیده گرفتن متونی که حاوی آدرس URL یا فیدهای انگلیسی هستند
		if (text.indexOf('http') > -1 || text.indexOf('action=') > -1 || text.indexOf('.jpg') > -1 || text.indexOf('.png') > -1) {
			continue;
		}

		if (/\d/.test(text)) {
			text = text.replace(/\b\d{4,}\b/g, function(match) {
				var num = parseInt(match, 10);
				if (num >= 1390 && num <= 1499) {
					return match;
				}
				return Number(match).toLocaleString('en-US');
			});
			text = text.replace(/\d/g, function(m) {
				return persianMap[m];
			});
			node.nodeValue = text;
		}
	}
}
/**
 * مدیریت انتخاب و بارگذاری تصویر با استفاده از رسانه وردپرس (wp.media)
 * مجهز به استخراج دقیق نام فایل، تشکیل دامنه کامل و شلیک رویدادهای فرم
 */
var fmsMediaFrame = null;

function fmsOpenMediaUploader(inputFieldId, previewBoxId) {
	if (typeof wp === 'undefined' || !wp.media) {
		alert('کتابخانه رسانه وردپرس بارگذاری نشده است.');
		return;
	}

	fmsMediaFrame = wp.media({
		title: 'انتخاب یا بارگذاری تصویر',
		button: { text: 'استفاده از این تصویر' },
		multiple: false,
		library: { type: 'image' }
	});

fmsMediaFrame.on('select', function() {
		var attachment = fmsMediaFrame.state().get('selection').first().toJSON();
		
		// استفاده مستقیم از نام واقعی فایل روی دیسک
		var actualFilename = attachment.filename || '';
		if (!actualFilename && attachment.url) {
			actualFilename = attachment.url.split('?')[0].split('/').pop();
		}

// ساخت آدرس استریم تمیز با حفظ کاراکتر اسلش واقعی در URL
		var origin = window.location.origin;
		var secureUrl = origin + '/wp-admin/admin-post.php?action=fms_serve_media&file=khaneye-ma-media/' + encodeURIComponent(actualFilename);

		// ثبت قطعی در فیلد هدف و تحریک رویدادهای فرم
		var inputEl = document.getElementById(inputFieldId);
		if (inputEl) {
			inputEl.value = secureUrl;
			inputEl.dispatchEvent(new Event('input', { bubbles: true }));
			inputEl.dispatchEvent(new Event('change', { bubbles: true }));
		}

		// نمایش پیش‌نمایش درجا با هدر ضد ۴۰۳
		var previewBox = document.getElementById(previewBoxId);
		if (previewBox) {
			previewBox.innerHTML = '<img src="' + secureUrl + '" referrerpolicy="no-referrer" style="width:44px; height:44px; border-radius:8px; object-fit:cover; border:1px solid #cbd5e1;">' +
				'<button type="button" onclick="fmsRemoveSelectedImage(\'' + inputFieldId + '\', \'' + previewBoxId + '\')" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:3px 8px; border-radius:6px; font-size:11px; cursor:pointer; margin-right:8px;">حذف تصویر</button>';
			previewBox.style.display = 'flex';
		}
	});

	fmsMediaFrame.open();
}

function fmsRemoveSelectedImage(inputFieldId, previewBoxId) {
	var inputEl = document.getElementById(inputFieldId);
	if (inputEl) {
		inputEl.value = '';
	}
	var previewBox = document.getElementById(previewBoxId);
	if (previewBox) {
		previewBox.innerHTML = '<span style="font-size:24px;">🎁</span>';
	}
}
/**
 * میکرو-اینتراکشن صندوقچه شانس تربیتی (Mystery Box - اصلاح ۲۶ نسخه ۱.۲)
 */
function fmsOpenMysteryBox() {
	var prizes = [
		{ icon: '🪙✨', title: 'سکه شگفت‌انگیز مضاعف!', desc: 'تلاش درخشانت باعث شد یک جایزه امتیازی ویژه دریافت کنی!' },
		{ icon: '🛡️❄️', title: 'سپر انجماد استمرار!', desc: 'یک سپر محافظ برای نجات زنجیره روزانه‌ات به کیفت اضافه شد.' },
		{ icon: '🎫🎁', title: 'کوپن تخفیف طلایی!', desc: 'یک بن تخفیف هیجان‌انگیز برای خرید از فروشگاه پاداش‌ها باز شد.' }
	];
	var randomPrize = prizes[Math.floor(Math.random() * prizes.length)];

	var modal = document.createElement('div');
	modal.className = 'fms-mystery-modal-backdrop';
	modal.innerHTML = `
		<div class="fms-mystery-card">
			<div class="fms-mystery-chest">🎁</div>
			<div class="fms-mystery-prize-icon">${randomPrize.icon}</div>
			<h3 class="fms-mystery-title">${randomPrize.title}</h3>
			<p class="fms-mystery-desc">${randomPrize.desc}</p>
			<button type="button" class="fms-mystery-btn" onclick="this.closest('.fms-mystery-modal-backdrop').remove()">هورا! دریافت جایزه 🌟</button>
		</div>
	`;

document.body.appendChild(modal);
	fmsTriggerStarConfetti();
	fmsPlayCheerSound();
}

/**
 * ========================================================
 * فریم‌ورک پاپ‌آپ سراسری و توست اعلان درجا (Modal & Toast Core v1.3.0)
 * ========================================================
 */

// باز کردن پاپ‌آپ سراسری به صورت درجا بدون پرش صفحه با پشتیبانی از باتم‌شیت موبایل (v1.4.0)
var fmsSavedScrollPosition = 0;

function fmsOpenModal(title, contentHtml, options) {
	options = options || {};
	var modalBackdrop = document.getElementById('fms-universal-modal');
	var modalTitle    = document.getElementById('fms-modal-title');
	var modalBody     = document.getElementById('fms-modal-body');
	var modalDialog   = modalBackdrop ? modalBackdrop.querySelector('.fms-modal-dialog') : null;

	if (!modalBackdrop || !modalBody) return;

	// ذخیره موقعیت اسکرول فعلی برای جلوگیری از هرگونه پرش در موبایل
	fmsSavedScrollPosition = window.pageYOffset || document.documentElement.scrollTop;

	// تعبیه دستگیره لمسی بالای Bottom-Sheet برای موبایل در صورت عدم وجود
	if (modalDialog && !modalDialog.querySelector('.fms-bottom-sheet-handle')) {
		var handle = document.createElement('div');
		handle.className = 'fms-bottom-sheet-handle';
		modalDialog.insertBefore(handle, modalDialog.firstChild);
	}

	// تعبیه لایه لودینگ و اسپینر درون دیالوگ
	if (modalDialog && !modalDialog.querySelector('.fms-modal-loading-overlay')) {
		var loadingOverlay = document.createElement('div');
		loadingOverlay.className = 'fms-modal-loading-overlay';
		loadingOverlay.innerHTML = '<div class="fms-spinner"></div><span style="font-size:12px; font-weight:bold; color:#1e293b;">در حال پردازش...</span>';
		modalDialog.appendChild(loadingOverlay);
	}

	if (modalTitle) {
		modalTitle.innerHTML = title || 'پیام سیستم';
	}

	modalBody.innerHTML = contentHtml || '';

	modalBackdrop.style.display = 'flex';
	document.body.classList.add('fms-modal-open');

	// فعال‌سازی بومی‌سازی اعداد فارسی، اتصال فرم‌ها و رویداد باز شدن
	setTimeout(function() {
		fmsPersianizeNumbers();
		fmsBindAjaxForms(modalBody);
		if (typeof options.onOpen === 'function') {
			options.onOpen(modalBody);
		}
	}, 50);
}

// رهگیری و ارسال ناهمگام فرم‌های مشخص با لودینگ یکپارچه و بهینه‌سازی بدون رفرش (v1.4.0)
function fmsBindAjaxForms(context) {
	var scope = context || document;
	var targetForms = scope.querySelectorAll('form.fms-ajax-form:not([data-ajax-bound="true"])');
	
	for (var i = 0; i < targetForms.length; i++) {
		(function(form) {
			form.setAttribute('data-ajax-bound', 'true');
			form.addEventListener('submit', function(e) {
				e.preventDefault();

				var submitBtn = form.querySelector("button[type='submit'], input[type='submit']");
				var origText  = submitBtn ? (submitBtn.innerHTML || submitBtn.value) : '';
				var modalBox  = form.closest('#fms-universal-modal');
				var loader    = modalBox ? modalBox.querySelector('.fms-modal-loading-overlay') : null;

				if (submitBtn) {
					submitBtn.disabled = true;
					if (submitBtn.tagName.toLowerCase() === 'button') {
						submitBtn.innerHTML = '⏳ در حال پردازش...';
					}
				}

				if (loader) {
					loader.classList.add('active');
				}

				var formData = new FormData(form);
				if (!formData.has('is_ajax')) {
					formData.append('is_ajax', '1');
				}

				fetch(form.getAttribute('action') || window.location.href, {
					method: form.getAttribute('method') || 'POST',
					body: formData,
					headers: {
						'X-Requested-With': 'XMLHttpRequest'
					}
				})
				.then(function(res) {
					var contentType = res.headers.get('content-type');
					if (contentType && contentType.indexOf('application/json') !== -1) {
						return res.json();
					} else {
						return res.text().then(function() {
							return {
								success: res.ok,
								data: { message: 'عملیات با موفقیت ثبت شد.', reload: true }
							};
						});
					}
				})
				.then(function(data) {
					if (loader) {
						loader.classList.remove('active');
					}

					if (submitBtn) {
						submitBtn.disabled = false;
						if (submitBtn.tagName.toLowerCase() === 'button') {
							submitBtn.innerHTML = origText;
						}
						form.removeAttribute('data-submitted');
					}

					if (data && data.success) {
						var okMsg = (data.data && data.data.message) ? data.data.message : 'عملیات با موفقیت انجام شد.';
						fmsShowToast(okMsg, 'success', 3500);

						if (modalBox) {
							fmsCloseModal();
						}

						// در صورت وجود دستورالعمل ریلود یا به‌روزرسانی صفحه
						var shouldReload = (data.data && typeof data.data.reload !== 'undefined') ? data.data.reload : true;
						if (shouldReload) {
							setTimeout(function() { window.location.reload(); }, 500);
						}
					} else {
						var errText = (data && data.data && data.data.message) ? data.data.message : 'خطایی در پردازش اطلاعات رخ داد.';
						fmsShowToast(errText, 'error', 4500);
					}
				})
				.catch(function(err) {
					if (loader) {
						loader.classList.remove('active');
					}
					if (submitBtn) {
						submitBtn.disabled = false;
						if (submitBtn.tagName.toLowerCase() === 'button') {
							submitBtn.innerHTML = origText;
						}
						form.removeAttribute('data-submitted');
					}
					fmsShowToast('خطا در برقراری ارتباط با سامانه. لطفاً دوباره تلاش کنید.', 'error', 4500);
				});
			});
		})(targetForms[i]);
	}
}

// بستن پاپ‌آپ سراسری و تثبیت موقعیت اسکرول (v1.4.0)
function fmsCloseModal() {
	var modalBackdrop = document.getElementById('fms-universal-modal');
	if (!modalBackdrop) return;

	// پنهان‌سازی لایه لودینگ در صورت فعال بودن
	var loadingOverlay = modalBackdrop.querySelector('.fms-modal-loading-overlay');
	if (loadingOverlay) {
		loadingOverlay.classList.remove('active');
	}

	modalBackdrop.style.display = 'none';
	document.body.classList.remove('fms-modal-open');

	// برگرداندن موقعیت اسکرول بدون پرش
	window.scrollTo(0, fmsSavedScrollPosition);

	var modalBody = document.getElementById('fms-modal-body');
	if (modalBody) {
		modalBody.innerHTML = '';
	}
}

// بستن مودال با لمس یا کلیک روی فضای تاریک بیرون (Backdrop) با مهار فریم مدیا وردپرس (v1.4.0)
function fmsHandleBackdropClick(e) {
	// اگر فریم رسانه وردپرس در DOM باز است، هیچ واکنشی نشان نده
	if (document.querySelector('.media-modal') || document.querySelector('.media-modal-backdrop')) {
		return;
	}

	if (e && e.target && e.target.id === 'fms-universal-modal') {
		fmsCloseModal();
	}
}

// بستن مودال با کلید Escape با مهار وضعیت باز بودن مدیا وردپرس (v1.4.0)
document.addEventListener('keydown', function(e) {
	if (e.key === 'Escape' || e.keyCode === 27) {
		// اگر مدیا لایبرری وردپرس فعال است، اولویت بستن با خود مدیا وردپرس است و پاپ‌آپ سامانه نباید بسته شود
		if (document.querySelector('.media-modal') || document.querySelector('.media-modal-backdrop')) {
			return;
		}

		var modalBackdrop = document.getElementById('fms-universal-modal');
		if (modalBackdrop && modalBackdrop.style.display === 'flex') {
			fmsCloseModal();
		}
	}
});

// موتور اعلان‌های شناور و بدون پرش (Toast Notification Engine)
function fmsShowToast(message, type, duration) {
	type     = type || 'info';
	duration = duration || 3000;

	var container = document.getElementById('fms-toast-container');
	if (!container) {
		container = document.createElement('div');
		container.id = 'fms-toast-container';
		container.className = 'fms-toast-container';
		document.body.appendChild(container);
	}

	var icons = {
		success: '✅',
		error: '⚠️',
		info: 'ℹ️',
		warning: '🔔'
	};

	var toast = document.createElement('div');
	toast.className = 'fms-toast-item fms-toast-' + type;
	toast.innerHTML = `
		<span class="fms-toast-icon">${icons[type] || '✨'}</span>
		<div class="fms-toast-content">${message}</div>
		<button type="button" class="fms-toast-close" onclick="this.closest('.fms-toast-item').remove()">✕</button>
		<div class="fms-toast-progress" style="animation-duration: ${duration}ms;"></div>
	`;

	container.appendChild(toast);

	// حذف خودکار پس از انقضای تایمر
	setTimeout(function() {
		if (toast && toast.parentNode) {
			toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
			toast.style.opacity = '0';
			toast.style.transform = 'translateY(-15px)';
			setTimeout(function() {
				if (toast.parentNode) toast.parentNode.removeChild(toast);
			}, 400);
		}
	}, duration);
}

/**
 * ========================================================
 * ماژول سراسری جدول زمان‌بندی روزانه ۱۸ ساعته و ناوبری ۵ روزه (v1.4.0)
 * ========================================================
 */
var fmsActiveScheduleDate = '';

// تغییر روز در پنجره ۵ روزه و واکشی کامل برنامه‌ها بدون رفرش (v1.4.0)
function fmsSelectScheduleDate(targetDate, btnEl) {
	fmsActiveScheduleDate = targetDate;

	var btns = document.querySelectorAll('.fms-nav-day-btn');
	btns.forEach(function(b) {
		b.classList.remove('active');
	});

	if (btnEl) {
		btnEl.classList.add('active');
	}

	var nonceEl = document.getElementById('fms_schedule_global_nonce');
	var nonce = nonceEl ? nonceEl.value : '';
	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	var formData = new FormData();
	formData.append('action', 'fms_get_daily_schedule');
	formData.append('schedule_date', targetDate);
	if (nonce) formData.append('nonce', nonce);

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res && res.success) {
			fmsRenderScheduleMatrixDOM(res.data);
		}
	})
	.catch(function(err) {
		console.error('خطا در دریافت برنامه‌های تاریخ:', err);
	});
}

// بازسازی کامل اسلات‌های ۷۲گانه در هر ۴ بازه زمانی
function fmsRenderScheduleMatrixDOM(data) {
	var entries = data.entries || [];
	var inProgress = data.in_progress || [];

	// ۱. پاکسازی کلیه اسلات‌های ۷۲گانه
	var allSlotBodies = document.querySelectorAll('.fms-slot-body');
	allSlotBodies.forEach(function(slotEl) {
		var timeKey = slotEl.id.replace('slot_body_', '').replace('_', ':');
		var parts = timeKey.split(':');
		var h = parseInt(parts[0], 10);
		var m = parseInt(parts[1], 10) + 15;
		if (m === 60) { m = 0; h++; }
		var nextTime = (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;

		slotEl.innerHTML = '<div class="fms-empty-slot-trigger" ' +
			'onclick="fmsOpenTeenTapModal(\'' + timeKey + '\', \'' + nextTime + '\')" ' +
			'style="width: 100%; height: 22px; cursor: pointer; border-radius: 4px; transition: background 0.15s ease;" ' +
			'onmouseover="this.style.background=\'#f1f5f9\';" onmouseout="this.style.background=\'transparent\';" ' +
			'title="لمس برای ثبت برنامه در ساعت ' + timeKey + '"></div>';
	});

	// ۲. نشاندن رکوردهای جدول دوازدهم
	entries.forEach(function(entry) {
		var eStart = (entry.start_time || '').substring(0, 5);
		var eEnd   = (entry.end_time || '').substring(0, 5);
		var slotId = 'slot_body_' + eStart.replace(':', '_');
		var targetSlot = document.getElementById(slotId);

		if (targetSlot) {
			var bg = '#eff6ff', border = '#3b82f6', txt = '#1d4ed8';

			if (entry.status === 'approved') {
				bg = '#f0fdf4'; border = '#22c55e'; txt = '#15803d';
			} else if (entry.status === 'pending' || entry.block_type === 'voluntary') {
				bg = '#fffbeb'; border = '#f59e0b'; txt = '#b45309';
			} else if (entry.block_type === 'fixed_event') {
				bg = '#faf5ff'; border = '#a855f7'; txt = '#7e22ce';
			}

			var recBadge = entry.is_recurring == 1 ? '<span style="font-size:10px; background:#f3e8ff; color:#7e22ce; padding:1px 4px; border-radius:4px; margin-right:4px;">رویداد تکراری</span>' : '';

			targetSlot.innerHTML = '<div class="fms-schedule-active-block" style="width: 100%; background: ' + bg + '; border: 1.5px solid ' + border + '; border-radius: 6px; padding: 4px 8px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">' +
				'<div style="display: flex; align-items: center; gap: 6px;">' +
					'<span style="font-size: 10.5px; font-weight: bold; color: ' + txt + '; background: rgba(255,255,255,0.7); padding: 1px 5px; border-radius: 4px;">' + eStart + ' - ' + eEnd + '</span>' +
					'<strong style="font-size: 12px; color: #0f172a;">' + (entry.title || '') + '</strong>' +
					recBadge +
				'</div>' +
				'<button type="button" onclick="fmsDeleteScheduleSlot(' + entry.id + ')" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 12px; padding: 0 4px;" title="حذف برنامه">✕</button>' +
			'</div>';
		}
	});
}

// باز کردن پاپ‌آپ ثبت برنامه در اسلات انتخابی
function fmsOpenAddScheduleModal(defaultStart, defaultEnd) {
	var tpl = document.getElementById('fms_schedule_slot_modal_template');
	if (!tpl) return;

	fmsOpenModal('➕ ثبت برنامه در جدول زمانی', tpl.innerHTML);

	setTimeout(function() {
		var modalDialog = document.getElementById('fms-universal-modal');
		if (modalDialog) {
			var dateInput = modalDialog.querySelector('input[name="schedule_date"]');
			if (dateInput && fmsActiveScheduleDate) dateInput.value = fmsActiveScheduleDate;

			var startSel = modalDialog.querySelector('select[name="start_time"]');
			if (startSel && defaultStart) startSel.value = defaultStart;

			var endSel = modalDialog.querySelector('select[name="end_time"]');
			if (endSel && defaultEnd) endSel.value = defaultEnd;
		}
	}, 60);
}

// ارسال ایجکس فرم زمان‌بندی
function fmsSubmitScheduleSlotForm(form) {
	var formData = new FormData(form);
	formData.append('action', 'fms_save_schedule_slot');

	var nonceEl = document.getElementById('fms_schedule_global_nonce');
	if (nonceEl && !formData.has('nonce')) {
		formData.append('nonce', nonceEl.value);
	}

	var submitBtn = form.querySelector('button[type="submit"]');
	if (submitBtn) submitBtn.disabled = true;

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res && res.success) {
			fmsShowToast(res.data.message || 'برنامه ثبت شد.', 'success', 3000);
			fmsCloseModal();
			var activeBtn = document.querySelector('.fms-nav-day-btn.active');
			fmsSelectScheduleDate(fmsActiveScheduleDate || (activeBtn ? activeBtn.getAttribute('data-date') : ''), activeBtn);
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در ثبت برنامه.', 'error', 3500);
			if (submitBtn) submitBtn.disabled = false;
		}
	})
	.catch(function(err) {
		fmsShowToast('خطا در ارتباط با سرور.', 'error', 3500);
		if (submitBtn) submitBtn.disabled = false;
	});

	return false;
}

// حذف اسلات با ایجکس
function fmsDeleteScheduleSlot(slotId) {
	if (!confirm('آیا از حذف این برنامه اطمینان دارید؟')) return;

	var nonceEl = document.getElementById('fms_schedule_global_nonce');
	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	var formData = new FormData();
	formData.append('action', 'fms_delete_schedule_slot');
	formData.append('slot_id', slotId);
	if (nonceEl) formData.append('nonce', nonceEl.value);

fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res && res.success) {
			fmsShowToast(res.data.message || 'برنامه حذف شد.', 'info', 2500);
			var activeBtn = document.querySelector('.fms-nav-day-btn.active');
			fmsSelectScheduleDate(fmsActiveScheduleDate || (activeBtn ? activeBtn.getAttribute('data-date') : ''), activeBtn);
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در حذف برنامه.', 'error', 3500);
		}
	})
	.catch(function(err) {
		fmsShowToast('خطا در ارتباط با سرور.', 'error', 3500);
	});
}

/**
 * ========================================================
 * موتور تعاملی ماتریس ۱۸ ساعته و پاپ‌آپ دوگانه Tap-to-Range (v1.4.1)
 * ========================================================
 */

// ۱. باز کردن پاپ‌آپ دوگانه با لمس اسلات خالی (Tap-to-Range)
function fmsOpenTeenTapModal(startTime, defaultEnd, taskData) {
	taskData = taskData || null;
	var targetDate = fmsActiveScheduleDate || (document.querySelector('.fms-nav-day-btn.active') ? document.querySelector('.fms-nav-day-btn.active').getAttribute('data-date') : '');

	var modalHtml = `
		<div class="fms-dual-modal-tabs" style="display:flex; border-bottom:2px solid #e2e8f0; margin-bottom:14px; gap:8px;">
			<button type="button" id="fms-tab-btn-schedule" class="fms-modal-subtab active" onclick="fmsSwitchModalSubTab('schedule')" style="flex:1; padding:8px; border:none; background:transparent; border-bottom:3px solid #2563eb; font-weight:bold; color:#2563eb; cursor:pointer;">📅 ثبت در خط زمان</button>
			<button type="button" id="fms-tab-btn-voluntary" class="fms-modal-subtab" onclick="fmsSwitchModalSubTab('voluntary')" style="flex:1; padding:8px; border:none; background:transparent; border-bottom:3px solid transparent; font-weight:bold; color:#64748b; cursor:pointer;">🌟 کار داوطلبانه (+۲۵٪)</button>
		</div>

		<!-- تب اول: ثبت رویداد یا اتصال به وظیفه در خط زمان -->
		<div id="fms-subtab-pane-schedule" class="fms-subtab-pane">
			<form id="fms-tap-schedule-form" onsubmit="return fmsSubmitTapBookSlot(this);">
				<input type="hidden" name="schedule_date" value="${targetDate}">
				<input type="hidden" name="start_time" value="${startTime}">
				<input type="hidden" name="book_type" value="${taskData ? 'task' : 'event'}">
				<input type="hidden" name="task_id" value="${taskData ? taskData.id : 0}">

				<div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:10px 12px; margin-bottom:12px; font-size:12px; color:#0369a1; display:flex; justify-content:space-between; align-items:center;">
					<span>🕒 زمان شروع انتخاب‌شده:</span>
					<strong style="font-size:14px;">${startTime}</strong>
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:5px; color:#334155;">عنوان فعالیت:</label>
					<input type="text" name="title" class="fms-input" value="${taskData ? taskData.title : ''}" placeholder="مثال: مطالعه حسابان، کلاس زبان، ورزش..." required style="width:100%; box-sizing:border-box;">
				</div>

				<div class="fms-form-group" style="margin-bottom:16px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:6px; color:#334155;">مدت زمان فعالیت:</label>
					<div class="fms-duration-chips" style="display:flex; gap:6px; flex-wrap:wrap;">
						<button type="button" class="fms-chip-btn active" data-duration="15" onclick="fmsSelectDurationChip(this, 15)" style="flex:1; min-width:55px; padding:6px; border:1px solid #2563eb; background:#eff6ff; color:#2563eb; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۱۵ د</button>
						<button type="button" class="fms-chip-btn" data-duration="30" onclick="fmsSelectDurationChip(this, 30)" style="flex:1; min-width:55px; padding:6px; border:1px solid #cbd5e1; background:#ffffff; color:#475569; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۳۰ د</button>
						<button type="button" class="fms-chip-btn" data-duration="45" onclick="fmsSelectDurationChip(this, 45)" style="flex:1; min-width:55px; padding:6px; border:1px solid #cbd5e1; background:#ffffff; color:#475569; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۴۵ د</button>
						<button type="button" class="fms-chip-btn" data-duration="60" onclick="fmsSelectDurationChip(this, 60)" style="flex:1; min-width:55px; padding:6px; border:1px solid #cbd5e1; background:#ffffff; color:#475569; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۶۰ د</button>
						<button type="button" class="fms-chip-btn" data-duration="90" onclick="fmsSelectDurationChip(this, 90)" style="flex:1; min-width:55px; padding:6px; border:1px solid #cbd5e1; background:#ffffff; color:#475569; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۹۰ د</button>
					</div>
					<input type="hidden" name="duration" id="fms-selected-duration" value="15">
				</div>

				<button type="submit" class="fms-btn-submit" style="width:100%; padding:11px; background:#2563eb; color:#fff; border:none; border-radius:10px; font-weight:bold; cursor:pointer;">📌 تثبیت در جدول زمان‌بندی</button>
			</form>
		</div>

		<!-- تب دوم: ثبت مستقیم کار داوطلبانه -->
		<div id="fms-subtab-pane-voluntary" class="fms-subtab-pane" style="display:none;">
			<form id="fms-tap-voluntary-form" onsubmit="return fmsSubmitTapBookSlot(this);">
				<input type="hidden" name="schedule_date" value="${targetDate}">
				<input type="hidden" name="start_time" value="${startTime}">
				<input type="hidden" name="book_type" value="voluntary">
				<input type="hidden" name="task_id" value="0">

				<div style="background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:10px 12px; margin-bottom:12px; font-size:12px; color:#b45309; line-height:1.5;">
					⚡ این کار پس از ثبت به کارتابل داوری والدین ارسال شده و شامل <strong>۲۵٪ بونوس پیشگامی</strong> خواهد شد.
				</div>

				<div class="fms-form-group" style="margin-bottom:12px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:5px; color:#334155;">عنوان کار داوطلبانه:</label>
					<input type="text" name="title" class="fms-input" placeholder="مثال: مرتب کردن قفسه کتاب‌ها، تمیزکاری سینک..." required style="width:100%; box-sizing:border-box;">
				</div>

				<div class="fms-form-group" style="margin-bottom:16px;">
					<label style="display:block; font-size:12px; font-weight:bold; margin-bottom:6px; color:#334155;">تخمین زمان موردنیاز:</label>
					<div class="fms-duration-chips" style="display:flex; gap:6px; flex-wrap:wrap;">
						<button type="button" class="fms-chip-btn active" data-duration="15" onclick="fmsSelectDurationChip(this, 15, 'vol')" style="flex:1; min-width:55px; padding:6px; border:1px solid #d97706; background:#fef3c7; color:#b45309; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۱۵ د</button>
						<button type="button" class="fms-chip-btn" data-duration="30" onclick="fmsSelectDurationChip(this, 30, 'vol')" style="flex:1; min-width:55px; padding:6px; border:1px solid #cbd5e1; background:#ffffff; color:#475569; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۳۰ د</button>
						<button type="button" class="fms-chip-btn" data-duration="45" onclick="fmsSelectDurationChip(this, 45, 'vol')" style="flex:1; min-width:55px; padding:6px; border:1px solid #cbd5e1; background:#ffffff; color:#475569; border-radius:8px; font-weight:bold; font-size:11.5px; cursor:pointer;">۴۵ د</button>
					</div>
					<input type="hidden" name="duration" id="fms-selected-duration-vol" value="15">
				</div>

				<button type="submit" class="fms-btn-submit" style="width:100%; padding:11px; background:#d97706; color:#fff; border:none; border-radius:10px; font-weight:bold; cursor:pointer;">🦸‍♂️ ثبت کار داوطلبانه و ارسال به والدین</button>
			</form>
		</div>
	`;

	fmsOpenModal('➕ جانمایی در ساعت ' + startTime, modalHtml);
}

// سوئیچ تب‌های درونی پاپ‌آپ دوگانه
function fmsSwitchModalSubTab(tabName) {
	var paneSch = document.getElementById('fms-subtab-pane-schedule');
	var paneVol = document.getElementById('fms-subtab-pane-voluntary');
	var btnSch  = document.getElementById('fms-tab-btn-schedule');
	var btnVol  = document.getElementById('fms-tab-btn-voluntary');

	if (tabName === 'schedule') {
		if (paneSch) paneSch.style.display = 'block';
		if (paneVol) paneVol.style.display = 'none';
		if (btnSch) { btnSch.style.color = '#2563eb'; btnSch.style.borderBottomColor = '#2563eb'; }
		if (btnVol) { btnVol.style.color = '#64748b'; btnVol.style.borderBottomColor = 'transparent'; }
	} else {
		if (paneSch) paneSch.style.display = 'none';
		if (paneVol) paneVol.style.display = 'block';
		if (btnVol) { btnVol.style.color = '#d97706'; btnVol.style.borderBottomColor = '#d97706'; }
		if (btnSch) { btnSch.style.color = '#64748b'; btnSch.style.borderBottomColor = 'transparent'; }
	}
}

// انتخاب چیپ مدت زمان در پاپ‌آپ
function fmsSelectDurationChip(btnEl, duration, mode) {
	mode = mode || 'sch';
	var parentContainer = btnEl.closest('.fms-duration-chips');
	if (parentContainer) {
		var chips = parentContainer.querySelectorAll('.fms-chip-btn');
		chips.forEach(function(c) {
			c.classList.remove('active');
			c.style.background = '#ffffff';
			c.style.borderColor = '#cbd5e1';
			c.style.color = '#475569';
		});
	}

	btnEl.classList.add('active');
	if (mode === 'vol') {
		btnEl.style.background = '#fef3c7';
		btnEl.style.borderColor = '#d97706';
		btnEl.style.color = '#b45309';
		var hiddenInput = document.getElementById('fms-selected-duration-vol');
		if (hiddenInput) hiddenInput.value = duration;
	} else {
		btnEl.style.background = '#eff6ff';
		btnEl.style.borderColor = '#2563eb';
		btnEl.style.color = '#2563eb';
		var hiddenInput = document.getElementById('fms-selected-duration');
		if (hiddenInput) hiddenInput.value = duration;
	}
}

// ۲. ارسال ایجکس رزرو اسلات (اکشن fms_book_schedule_slot)
function fmsSubmitTapBookSlot(formEl) {
	var formData = new FormData(formEl);
	formData.append('action', 'fms_book_schedule_slot');

	var nonceEl = document.getElementById('fms_schedule_global_nonce');
	if (nonceEl && !formData.has('nonce')) {
		formData.append('nonce', nonceEl.value);
	}

	var submitBtn = formEl.querySelector("button[type='submit']");
	if (submitBtn) {
		submitBtn.disabled = true;
		submitBtn.innerHTML = '⏳ در حال ثبت...';
	}

	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res && res.success) {
			fmsShowToast(res.data.message || 'اسلات با موفقیت ثبت شد.', 'success', 3000);
			fmsCloseModal();
			var activeBtn = document.querySelector('.fms-nav-day-btn.active');
			fmsSelectScheduleDate(fmsActiveScheduleDate || (activeBtn ? activeBtn.getAttribute('data-date') : ''), activeBtn);
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در ثبت اسلات.', 'error', 3500);
			if (submitBtn) {
				submitBtn.disabled = false;
				submitBtn.innerHTML = 'تلاش مجدد';
			}
		}
	})
	.catch(function(err) {
		fmsShowToast('خطا در برقراری ارتباط با سامانه.', 'error', 3500);
		if (submitBtn) {
			submitBtn.disabled = false;
			submitBtn.innerHTML = 'تلاش مجدد';
		}
	});

	return false;
}

// ۳. لغو موردی رویداد روتین برای تاریخ جاری (Single Cancellation)
function fmsCancelRoutineToday(scheduleId, dateVal) {
	if (!confirm('آیا مطمئن هستید که این برنامه روتین صرفاً برای امروز لغو شود؟\n(الگوی هفتگی این برنامه برای هفته‌های آینده بدون تغییر باقی خواهد ماند)')) {
		return;
	}

	var nonceEl = document.getElementById('fms_schedule_global_nonce');
	var ajaxUrl = (typeof window.ajaxurl !== 'undefined') ? window.ajaxurl : '/wp-admin/admin-ajax.php';

	var formData = new FormData();
	formData.append('action', 'fms_cancel_routine_today');
	formData.append('schedule_id', scheduleId);
	formData.append('schedule_date', dateVal || fmsActiveScheduleDate || '');
	if (nonceEl) formData.append('nonce', nonceEl.value);

	fetch(ajaxUrl, {
		method: 'POST',
		body: formData,
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(res) {
		if (res && res.success) {
			fmsShowToast(res.data.message || 'برنامه برای امروز لغو شد.', 'info', 3000);
			var activeBtn = document.querySelector('.fms-nav-day-btn.active');
			fmsSelectScheduleDate(fmsActiveScheduleDate || (activeBtn ? activeBtn.getAttribute('data-date') : ''), activeBtn);
		} else {
			fmsShowToast((res.data && res.data.message) ? res.data.message : 'خطا در لغو موردی برنامه.', 'error', 3500);
		}
	})
	.catch(function(err) {
		fmsShowToast('خطا در برقراری ارتباط با سرور.', 'error', 3500);
	});
}

// ۴. بازنویسی موتور رندرینگ ماتریس با الگوریتم چیدمان بدون هم‌پوشانی و اشتراک اسلات
function fmsRenderScheduleMatrixDOM(data) {
	var entries = data.entries || [];
	var targetDate = data.date || fmsActiveScheduleDate;

	// پاکسازی کامل اسلات‌ها
	var allSlotBodies = document.querySelectorAll('.fms-slot-body');
	allSlotBodies.forEach(function(slotEl) {
		var timeKey = slotEl.id.replace('slot_body_', '').replace('_', ':');
		var parts = timeKey.split(':');
		var h = parseInt(parts[0], 10);
		var m = parseInt(parts[1], 10) + 15;
		if (m === 60) { m = 0; h++; }
		var nextTime = (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;

		slotEl.innerHTML = '<div class="fms-empty-slot-trigger" ' +
			'onclick="fmsOpenTeenTapModal(\'' + timeKey + '\', \'' + nextTime + '\')" ' +
			'style="width: 100%; height: 26px; cursor: pointer; border-radius: 6px; transition: background 0.15s ease;" ' +
			'onmouseover="this.style.background=\'#eff6ff\';" onmouseout="this.style.background=\'transparent\';" ' +
			'title="لمس برای ثبت برنامه در ساعت ' + timeKey + '"></div>';
	});

	// اولویت‌بندی رویدادها: اول رویدادهای صلب، سپس وظایف
	entries.sort(function(a, b) {
		if (a.block_type === 'fixed_event' && b.block_type !== 'fixed_event') return -1;
		if (a.block_type !== 'fixed_event' && b.block_type === 'fixed_event') return 1;
		return (a.start_time || '').localeCompare(b.start_time || '');
	});

	// استقرار کارت‌ها با رعایت Row-Span و وضعیت لغو
	entries.forEach(function(entry) {
		var eStart = (entry.start_time || '').substring(0, 5);
		var eEnd   = (entry.end_time || '').substring(0, 5);
		var slotId = 'slot_body_' + eStart.replace(':', '_');
		var targetSlot = document.getElementById(slotId);

		if (targetSlot) {
			var isCancelled = (parseInt(entry.is_cancelled, 10) === 1 || entry.status === 'cancelled');
			var bg = '#eff6ff', border = '#3b82f6', txt = '#1d4ed8';

			if (isCancelled) {
				bg = '#f1f5f9'; border = '#cbd5e1'; txt = '#64748b';
			} else if (entry.status === 'approved') {
				bg = '#f0fdf4'; border = '#22c55e'; txt = '#15803d';
			} else if (entry.status === 'pending' || entry.block_type === 'voluntary') {
				bg = '#fffbeb'; border = '#f59e0b'; txt = '#b45309';
			} else if (entry.block_type === 'fixed_event') {
				bg = '#faf5ff'; border = '#a855f7'; txt = '#7e22ce';
			}

			// محاسبه دقایق جهت اعمال کلاس span
			var sParts = eStart.split(':'), eParts = eEnd.split(':');
			var dur = (parseInt(eParts[0], 10) * 60 + parseInt(eParts[1], 10)) - (parseInt(sParts[0], 10) * 60 + parseInt(sParts[1], 10));
			if (dur <= 0) dur = 15;
			var spanClass = 'span-' + Math.min(12, Math.max(1, Math.round(dur / 15)));

			var cancelBadge = isCancelled ? '<span class="fms-cancel-badge">لغو برای امروز</span>' : '';
			var cardClass = 'fms-schedule-active-block ' + spanClass + (isCancelled ? ' is-cancelled-card' : '');

			var actionsHtml = '';
			if (!isCancelled && parseInt(entry.is_recurring, 10) === 1) {
				actionsHtml += '<button type="button" onclick="fmsCancelRoutineToday(' + entry.id + ', \'' + targetDate + '\')" style="background:none; border:none; color:#f59e0b; cursor:pointer; font-size:11px; padding:0 3px;" title="لغو فقط برای امروز">🚫</button>';
			}
			actionsHtml += '<button type="button" onclick="fmsDeleteScheduleSlot(' + entry.id + ')" style="background:none; border:none; color:#ef4444; cursor:pointer; font-size:11px; padding:0 3px;" title="حذف برنامه">✕</button>';

			targetSlot.innerHTML = '<div class="' + cardClass + '" style="width:100%; background:' + bg + '; border:1.5px solid ' + border + '; border-radius:7px; padding:4px 8px; display:flex; justify-content:space-between; align-items:center; box-sizing:border-box;">' +
				'<div style="display:flex; align-items:center; gap:6px; overflow:hidden;">' +
					'<span style="font-size:10px; font-weight:bold; color:' + txt + '; background:rgba(255,255,255,0.7); padding:1px 5px; border-radius:4px; flex-shrink:0;">' + eStart + ' - ' + eEnd + '</span>' +
					'<strong class="card-title" style="font-size:11.5px; color:' + (isCancelled ? '#94a3b8' : '#0f172a') + '; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + (entry.title || '') + '</strong>' +
					cancelBadge +
				'</div>' +
				'<div style="display:flex; align-items:center; gap:4px; flex-shrink:0;">' + actionsHtml + '</div>' +
			'</div>';
		}
	});
}
