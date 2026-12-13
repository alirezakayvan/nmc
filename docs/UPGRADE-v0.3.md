# NMC 0.3.0 — Compact UI and workflow

## پیش‌شرط
این بسته ارتقا برای نسخه v0.2.0 است؛ Migrationهای `2026_01_01_000000_create_domain` و `2026_01_02_000000_upgrade_master_data` باید Ran باشند. این نسخه Migration جدید یا تغییر SQL ندارد. بسته Patch فایل‌های `.env`، `docker-compose.yml`، `Dockerfile`، تنظیمات Proxy، دامپ SQL و Volumeها را بازنویسی نمی‌کند. اگر تغییرات محلی دیگری در فایل‌های PHP، Blade، CSS یا JS دارید قبل از استخراج، diff بررسی کنید.

## نصب روی پروژه موجود

```bash
cd /home/kayvan/Documents/Codes/nmc-production
docker compose exec app php artisan migrate:status
```

ابتدا از سورس، دیتابیس و فایل‌های پیوست پشتیبان تهیه کنید. برای گرفتن Backup سازگار، Nginx موقتاً متوقف می‌شود:

```bash
umask 077
BACKUP_DIR="$HOME/nmc-backups/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"
docker compose stop nginx
docker compose exec -T db sh -c 'mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > "$BACKUP_DIR/database.sql" && test -s "$BACKUP_DIR/database.sql"
tar --exclude=vendor --exclude=.git -czf "$BACKUP_DIR/source.tar.gz" .
docker compose exec -T app tar -czf - -C /app/storage app > "$BACKUP_DIR/attachments.tar.gz"
```

فقط پس از موفقیت Backup ادامه دهید. مسیر فایل دانلودشده را مطابق سیستم خود تغییر دهید (در shell کاربر root، `$HOME` معمولاً `/root` است):

```bash
unzip -o /home/kayvan/Downloads/nmc-compact-ui-v03-patch.zip -d .
docker compose config --quiet
docker compose build app
docker compose up -d --no-deps --force-recreate app
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan view:clear
docker compose up -d --no-deps --force-recreate nginx
docker compose ps
curl -I http://127.0.0.1:8080/
```

برای نسخه موجود از `migrate:fresh`، `down -v`، Seed مجدد داده نمونه یا تغییر APP_KEY استفاده نکنید. دیتابیس و حساب‌ها حفظ می‌شوند. اگر در اجرای v0.2 هنوز Migration دوم Ran نشده، ابتدا راهنمای ارتقای v0.2 را اجرا کنید. بسته کامل برای نصب جدید از README اصلی استفاده می‌کند؛ ابتدا migrate و seed پایه انجام می‌شود.

## تست پذیرش دستی

1. صفحه ورود در مرکز، بدون منوی سمت راست و دکمه تم. ورود با حساب موجود.
2. جدول دستگاه‌ها: ۶ ستون اطلاعات و عملیات. فیلترها بسته‌اند؛ انتخاب ستون و بازنشانی پیش‌فرض. خروجی Excel همچنان تمام ستون‌های تعریف‌شده و نتایج فیلترشده را می‌دهد.
3. باز کردن ثبت و ویرایش دستگاه در مدال. تست خطای اعتبارسنجی و ذخیره بدون خروج از صفحه.
4. تقویم شمسی: انتخاب سال، ماه، روز، امروز و پاک‌کردن. تست اسفند ۱۳۹۹ (۳۰ روز) و ۱۴۰۰ (۲۹ روز). تاریخ ذخیره‌شده را بررسی کنید.
5. ثبت دستگاه بدون الگو: هیچ مرحله‌ای خودکار اضافه نشود؛ افزودن و تنظیم مرحله اختصاصی. ثبت دستگاه با الگو: فقط مراحل الگو و پیش‌نیازها نمایش داده شوند.
6. دستگاه قدیمی: تمام مراحل قبلی، مقادیر خام اکسل و سوابق بدون حذف باقی بمانند. حذف مرحله دارای سابقه، وابستگی یا مقدار خام رد شود.
7. پروژه و قرارداد: ثبت پروژه، انتخاب آن در قرارداد، ویرایش هر دو، حذف قرارداد بدون دستگاه و حذف پروژه بدون قرارداد؛ رد حذف دارای وابستگی.
8. اطلاعات پایه: بخش تعریف جدید بسته، نقش‌ها کنار هم و دکمه ثبت در همان ردیف؛ ویرایش/حذف رکورد بدون وابستگی. وضعیت‌ها و نقش‌های پایه حذف نشوند.
9. داشبورد: شمارش و نمودارهای واقعی؛ حساب manager فقط دستگاه‌های خودش را ببیند.
10. نقش viewer نتواند عملیات نوشتن انجام دهد. بررسی فرم عملیات، توضیح و نام فایل و حذف مجاز آنها؛ دستگاه بایگانی‌شده قابل ویرایش نباشد.
11. Import فایل تازه: فقط داده مرحله غیرخالی و غیرخطادار ثبت شود، بدون تفسیر صفر/یک به تکمیل. Import ثبت‌شده قابل حذف نیست؛ پیش‌نمایش pending قابل لغو است.

## آزمون خودکار و محدودیت

PHP CLI lint روی ۲۴ فایل PHP و Node syntax check انجام شده‌اند. آزمون `tests/Feature/CompactUiTest.php` به مجموعه قبلی اضافه شده است. Laravel vendor، Composer، MySQL و Docker در محیط تهیه بسته موجود نبودند؛ Blade render، اجرای PHPUnit، مرورگر و MySQL واقعاً اجرا نشده‌اند. از دیتابیس اختصاصی با نام منتهی به `_test` که Migrationها و Seeder پایه روی آن اجرا شده استفاده کنید. هیچ تست را روی دیتابیس عملیاتی اجرا نکنید. در محیطی که وابستگی dev نصب است:

```bash
vendor/bin/phpunit --filter CompactUiTest
vendor/bin/phpunit --filter MasterDataTest
```

جزئیات آماده‌سازی دیتابیس تست در `docs/TEST-v0.2.md` است.
