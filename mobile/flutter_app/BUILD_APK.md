# بناء APK (Release)

## ما تم تنفيذه من الطرف الآلي

- `flutter pub get` — نجح (الاعتماديات جاهزة).

## لماذا قد يفشل `flutter build apk --release` على جهازك

1. **NDK تالف أو غير مكتمل**  
   رسالة مثل: `NDK ... did not have a source.properties file`  
   **الحل:** من Android Studio → **SDK Manager** → تبويب **SDK Tools** → فعّل **NDK (Side by side)** → Apply (ليتم التحميل من جديد).

2. **انقطاع الشبكة / حجب Google**  
   Gradle و `sdkmanager` يحتاجان تحميل حزم من الإنترنت. إذا ظهر `Connection timed out` أو `Failed to download any source lists`، راجع الاتصال أو الـ VPN/الجدار الناري.

3. **JAVA_HOME**  
   لأمر `sdkmanager` من الطرفية، عيّن مثلاً:  
   `JAVA_HOME=C:\Program Files\Android\Android Studio\jbr`

## الأمر بعد إصلاح البيئة

```bash
cd mobile/flutter_app
flutter build apk --release
```

الملف الناتج:

`build/app/outputs/flutter-apk/app-release.apk`
