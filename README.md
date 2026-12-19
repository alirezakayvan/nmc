
# NMC Production | نسخه 0.2.0 — ارتقای اطلاعات پایه

PHP 8.3، Laravel 12، MySQL 8.4، Blade فارسی و Docker Compose. داده‌های اکسل نمونه و اختیاری هستند. مرکز اطلاعات پایه و مدل ارتباطی در نسخه 0.2 به‌روزرسانی شده است.

## نصب موجود (پیشنهادی برای کاربر نسخه 0.1.1)

از بسته `nmc-master-data-v02-patch.zip` و راهنمای `docs/UPGRADE-v0.2.md` استفاده کنید. دیتابیس و تنظیمات فعلی را حفظ کنید. **migrate:fresh یا down -v اجرا نکنید.**

## نصب تازه

```sh
cp .env.example .env
```

رمزهای DB_PASSWORD و DB_ROOT_PASSWORD را اختصاصی تعیین کنید. کلید را با پیشوند کامل `base64:` در `.env` بگذارید. برای تولید کلید معتبر بدون نمایش در گفتگو:

```sh
KEY=$(openssl rand -base64 32)
sed -i "s|^APP_KEY=.*|APP_KEY=base64:${KEY}|" .env
unset KEY
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan nmc:admin admin@example.com --name="مدیر سیستم"
```

پورت پیش‌فرض فقط روی localhost: http://127.0.0.1:8080 . رمز مدیر مخفیانه و با تکرار دریافت می‌شود. هیچ حساب پیش‌فرضی در دامپ نیست. برای محیط سازمانی HTTPS و SESSION_SECURE_COOKIE=true تنظیم شود. اگر از Proxy یا Compose سفارشی استفاده می‌کنید، تنظیم محلی خودتان را حفظ کنید.

## داده آزمایشی اختیاری

```sh
docker compose exec app php artisan db:seed --class=SampleSeeder --force
```

یا فایل سازگار Excel را از بخش ورود اکسل بارگذاری و پس از پیش‌نمایش ثبت کنید. داده‌های مبهم یا مرجع غیرفعال در review باقی می‌مانند؛ اطلاعات موجود خودکار بازنویسی نمی‌شوند.

## دامپ‌های مستقل SQL (جایگزین Migration، فقط دیتابیس خالی)

- `database/sql/nmc-empty-v02.sql`: ساختار و اطلاعات پایه، بدون نمونه.
- `database/sql/nmc-sample-dump.sql`: ساختار، اطلاعات پایه و ردیف‌های خام نمونه Excel.

هر دو شامل ثبت دو migration هستند. دامپ نمونه حاوی staging است و پس از ورود در دیتابیس خالی برای تبدیل آن به جداول عملیاتی اجرا کنید:

```sh
docker compose exec app php artisan nmc:apply-sample 1
docker compose exec app php artisan nmc:admin admin@example.com
```

دامپ را روی دیتابیس موجود وارد نکنید. برای نصب موجود، مسیر Migration ارتقایی توصیه می‌شود.

## حساب کاربری

```sh
docker compose exec app php artisan nmc:list-users
docker compose exec app php artisan nmc:reset-password admin@example.com
```

## پشتیبان‌گیری و مستندات

- `docs/UPGRADE-v0.2.md`: Backup، ارتقا، بررسی و بازیابی.
- `docs/MASTER-DATA.md`: مدل رابطه‌ای، قواعد اعتبارسنجی، تصمیم‌های طراحی و محدودیت‌ها.
- `docs/TEST-v0.2.md`: دستورهای تست روی دیتابیس جدا.
- `docs/php-lint.txt`: گزارش Syntax PHP.

PHP lint و Node syntax check موفق بوده‌اند. Composer، MySQL server و Docker در محیط تهیه سورس موجود نبودند؛ اجرای واقعی migrations، Laravel/Blade، تست‌ها و استقرار باید در محیط هدف تأیید شوند. Composer lock در بسته تولید نشده است. این یک نسخه توسعه پایلوت است، نه محصول تأییدشده Production.


## v0.4 — Developer mode
See `docs/UPGRADE-v0.4.md` for the optional Compose bind mounts, dashboard filters, completed vs archive views and regression checklist.

## v0.6
See docs/UPGRADE-v0.6.md and docs/TEST-v0.6.md. About metadata is configured through NMC_DEVELOPER, NMC_ORGANIZATION and NMC_SUPPORT environment variables. Help uses schematic assets and a browser fixture screenshot, not production data.
