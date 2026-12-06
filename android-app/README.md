# اپ اندرویدی خانه ما (WebView)

اپ ساده اندرویدی که سایت وردپرسی https://km.mmhosseini.ir (با پلاگین سامانه همکاری خانه ما) را داخل WebView اجرا می‌کند.

## ساخت APK

1. پوشه android-app را دانلود و باز کنید.
2. در Android Studio: File > Open و پوشه android-app را انتخاب کنید.
3. صبر کنید تا Gradle سینک شود.
4. Build > Build Bundle(s)/APK(s) > Build APK(s).
5. APK در app/build/outputs/apk/debug/ ساخته می‌شود.

## نکات

- نشانی سایت در فایل MainActivity.kt در متغیر siteUrl قابل تغییر است.
- ورود کاربران و مدیریت نقش‌ها از طریق خود سایت وردپرسی انجام می‌شود.
- برای انتشار در گوگل‌پلی نیاز به امضای release و نسخه release build دارید.
