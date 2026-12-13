# راهنمای ارتقا NMC 0.1.1 به 0.2.0 — بدون پاک‌کردن دیتابیس

این ارتقا برای نسخه قبلی `nmc-production-pilot-fixed.zip` و نصب دارای MySQL 8.4 تهیه شده است. اگر تغییرات محلی دیگری دارید، قبل از جایگزینی فایل‌ها diff را بررسی کنید. بسته patch فایل `.env`، `docker-compose.yml`، `Dockerfile` و Volumeها را بازنویسی نمی‌کند؛ سورس PHP، Blade، JavaScript، CSS، Migration، دامپ‌ها، فایل زبان، مستندات و `.dockerignore` را به‌روزرسانی می‌کند.

## ۱. بررسی پیش‌شرط و پشتیبان‌گیری

در پوشه فعلی پروژه:

```bash
cd /home/kayvan/Documents/Codes/nmc-production
docker compose ps
docker compose exec app php artisan migrate:status
```

Migration `2026_01_01_000000_create_domain` باید Ran باشد. اگر Pending است یا SQL دامپ قدیمی به صورت ناقص وارد شده، ابتدا وضعیت فعلی را بررسی کنید؛ `migrate:fresh` راه ارتقا نیست.

```bash
umask 077
BACKUP_DIR="$HOME/nmc-backups/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"
docker compose stop nginx
docker compose exec -T db sh -c 'mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > "$BACKUP_DIR/database.sql" && test -s "$BACKUP_DIR/database.sql"
```

فقط در صورت موفقیت دستور Backup ادامه دهید. فایل پشتیبان را در خارج از پوشه پروژه نگه دارید. کد، تنظیمات و فایل‌های پیوست را نیز جداگانه پشتیبان بگیرید:

```bash
tar --exclude=vendor --exclude=.git -czf "$BACKUP_DIR/source.tar.gz" .
docker compose exec -T app tar -czf - -C /app/storage app > "$BACKUP_DIR/attachments.tar.gz"
```

فایل پشتیبان سورس شامل `.env` است و محرمانه محسوب می‌شود. هیچ‌یک از رمزها یا APP_KEY را به اشتراک نگذارید.

## ۲. اعمال patch

`nmc-master-data-v02-patch.zip` را دانلود کنید و مسیر واقعی فایل دانلودشده را جایگزین کنید. ساختار patch نسبت به ریشه پروژه است، نه یک پوشه تو در تو:

```bash
unzip -o "$HOME/Downloads/nmc-master-data-v02-patch.zip" -d .
docker compose config --quiet
docker compose build app
docker compose up -d --no-deps --force-recreate app
```

در نصب فعلی تنظیمات `build.network: host` و Proxy خود را در Compose حفظ کنید. نیازی به بازسازی MySQL نیست. اگر Build شکست خورد، آن را بررسی کنید؛ قبل از اجرای Migration مطمئن شوید فایل جدید داخل کانتینر قرار دارد:

```bash
docker compose exec app ls -l database/migrations/2026_01_02_000000_upgrade_master_data.php
```

## ۳. ارتقای دیتابیس

```bash
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan migrate --force
docker compose exec app php artisan migrate:status
```

Migration دوم `2026_01_02_000000_upgrade_master_data` باید Ran باشد. اگر Migration خطا داد، nginx را روشن نکنید و خروجی کامل Exception (بدون اسرار) را بررسی کنید. Migration مراحل DDL تکمیل‌شده را برای تکرار روی نصب استاندارد تشخیص می‌دهد، اما MySQL DDL را به‌صورت تراکنش سراسری برنمی‌گرداند. در صورت ناسازگاری ساختار دستی، از Backup استفاده کنید و SQL را خودسرانه تکرار نکنید.

```bash
docker compose exec app php artisan db:seed --force
docker compose up -d --no-deps --force-recreate nginx
curl -I http://127.0.0.1:8080/
docker compose ps
```

Seeder مراحل استاندارد در صورت نبودن نگاشت ایجاد می‌کند؛ عنوان یا وضعیت مرحله قبلی را خودکار بازنویسی نمی‌کند. داده‌های نمونه را دوباره Seed نکنید، مگر اینکه عمداً قصد ورود نمونه را داشته باشید.

## ۴. بررسی بعد از ارتقا

- ورود با حساب قبلی (ایمیل و رمز عبور قبلی بدون تغییر باقی می‌ماند).
- `/bases` باید ۱۲ گروه اطلاعات پایه نشان دهد.
- بررسی رکوردهای مشتری، قرارداد، دستگاه و آرشیو قبلی.
- بررسی نقش‌های افراد قدیمی در بخش اشخاص و سازمان‌ها. نام مشترک به تنهایی دلیل ادغام نیست.
- تعریف شخص حقیقی دارای دو نقش؛ بررسی اینکه در فهرست مسئول و سازنده ظاهر می‌شود.
- تعریف نوع دستگاه، واحد و الگوی گردش کار؛ ثبت دستگاه جدید و کنترل پیش‌نیاز، وضعیت و وزن مراحل.
- تست بایگانی با وضعیت دارای ماهیت completed، فیلتر فروشنده و خروجی اکسل.

## ۵. مدیریت حساب مدیر

```bash
docker compose exec app php artisan nmc:list-users
docker compose exec app php artisan nmc:reset-password admin@example.com
```

اگر ایمیل متفاوت است، ایمیل واقعی را از فهرست انتخاب کنید. رمز جدید و تکرار آن به صورت مخفی دریافت می‌شوند؛ طول مجاز ۱۲ تا ۷۲ بایت است. برای ایجاد حساب جدید:

```bash
docker compose exec app php artisan nmc:admin new-admin@example.com --name="نام مدیر"
```

## ۶. بازیابی اضطراری

`migrate:fresh` و `docker compose down -v` را برای ارتقا اجرا نکنید. برای بازگشت کامل، بازیابی باید با نسخه قبلی سورس، فایل `.env`، دیتابیس پشتیبان و فایل‌های پیوست متناظر انجام شود. Migration جدید downgrade خودکار ندارد تا بازگشت احتمالی داده‌ها را حذف نکند. بازیابی SQL روی دیتابیس خالی یا با برنامه بازیابی جداگانه انجام شود، نه با وارد کردن دامپ روی دیتابیس ارتقایافته.

## وضعیت آزمون

در محیط تهیه سورس PHP CLI و Node موجود بودند؛ Docker، MySQL server، Composer و vendor در دسترس نبودند و اتصال به Packagist نیز برقرار نشد. PHP lint و JavaScript syntax check انجام شده‌اند. اجرای واقعی DDL، Blade، آزمون‌ها و Smoke Test وب باید در محیط شما تأیید شوند. راهنمای تست در `docs/TEST-v0.2.md` است.
