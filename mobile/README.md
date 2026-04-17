# Mobile (Flutter)

تطبيق بسيط يقرأ GPS ويرسل الموقع إلى Laravel كل **30 ثانية**.

المجلد: `flutter_app/`

## إعداد Laravel

1. في `.env` عيّن مفتاحاً قوياً:

   `MOBILE_LOCATION_API_KEY=your_secret_here`

2. أعد تحميل الإعدادات:

   `php artisan config:clear`

3. شغّل السيرفر على الشبكة (للهاتف):

   `php artisan serve --host=0.0.0.0 --port=8000`

## Endpoint

عنوان السيرفر على **IP الشبكة** (ليس localhost)، مثال:

- `http://192.168.1.105:8000`

## المصادقة

`POST /api/location` يتطلب الرأس:

- `X-Location-Key: <نفس MOBILE_LOCATION_API_KEY>`

## تشغيل Flutter

```bash
cd mobile/flutter_app
flutter pub get
flutter run
```

## بناء APK

```bash
cd mobile/flutter_app
flutter build apk --release
```

الملف: `build/app/outputs/flutter-apk/app-release.apk`

## Payload

POST `/api/location` (JSON):

```json
{
  "vehicle_id": 1,
  "driver_id": 1,
  "latitude": 24.7136,
  "longitude": 46.6753,
  "recorded_at": "2026-04-15T12:30:00.000"
}
```

