# NMC 0.4 — ارتقا و محیط توسعه

این Patch برای نسخه 0.3 است. فایل اصلی Compose، Dockerfile، .env و Volumeها تغییر نمی‌کنند. Migration جدید ندارد. ابتدا از دیتابیس و سورس و پیوست‌ها پشتیبان بگیرید. Patch را در ریشه پروژه استخراج کنید. فقط یک بار تنظیم توسعه زیر را اعمال کنید:

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml config --quiet
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --no-build
docker compose -f docker-compose.yml -f docker-compose.dev.yml restart nginx
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan optimize:clear
```

همه دستورات بعدی را با همان دو فایل Compose اجرا کنید. فایل توسعه اختیاری است؛ Production همچنان از Image معمولی استفاده می‌کند. مسیرهای app, routes, resources, public, config, database, tests از میزبان به صورت read-only mount می‌شوند؛ vendor داخل Image و storage در Volume فعلی باقی می‌مانند. تغییر این مسیرها نیازی به Build ندارد؛ در صورت کش Blade/route/config دستور optimize:clear را بزنید و مرورگر را Ctrl+F5 کنید. برای تغییر وابستگی‌های Composer، Dockerfile، PHP، bootstrap یا سایر مسیرهای mount نشده همچنان Build لازم است. تغییر env نیازمند recreate است نه Build. بعد از recreate برنامه، nginx را restart کنید تا آدرس upstream مجدداً resolve شود. در صورت استفاده از Compose قدیمی و خطای no such service، از --no-deps استفاده نکنید و نسخه را با docker compose version بررسی کنید.

## تعریف فهرست‌ها
- /devices : دستگاه‌های بایگانی‌نشده که معنای وضعیت آنها completed نیست.
- /devices?view=completed : تمام دستگاه‌های با معنای وضعیت completed، اعم از بایگانی‌شده و نشده.
- /devices?view=late : جاری و موعد تحویل پیش از امروز.
- /devices?archive=1 : دستگاه‌های دارای archived_at. مسیر view=archive نیز معتبر است.
- خروجی Excel، صفحه‌بندی و فیلترها همین محدوده را رعایت می‌کنند.
- تکمیل دستگاه با همان کنترل مراحل الزامی نسخه قبل انجام می‌شود. تکمیل به‌تنهایی بایگانی نمی‌کند. بازیابی از بایگانی به معنی تغییر وضعیت تکمیل نیست؛ برای برگشت به فهرست جاری باید وضعیت را تغییر دهید. رکورد بایگانی‌شده در فهرست ساخته‌شده هم دیده می‌شود اما قابل ویرایش نیست تا بازیابی شود. تعداد کارت‌های داشبورد جمع‌پذیر نیستند چون برخی زیرمجموعه هم‌اند.

## کنترل دستی
- دستگاه نمونه را تکمیل و بررسی کنید که از جاری به ساخته‌شده منتقل شود؛ archived_at بدون تغییر بماند.
- روی هر کارت داشبورد کلیک کنید و تعداد رکوردهای صفحه را با کارت تطبیق دهید؛ خروجی Excel نیز بررسی شود.
- در جدول بیش از یک صفحه ایجاد کنید و فارسی بودن شمارنده، صفحه جاری و حفظ فیلتر را بررسی کنید.
- در جزئیات دستگاه، ثبت توضیح تنها، فایل تنها، هر دو و ورودی خالی را بررسی کنید؛ حذف عملیات کنار ذخیره است.
- در تم روشن/تاریک، تأیید حذف و ویرایش دستگاه، انصراف و Escape، و رنگ فیلدهای autofill را بررسی کنید.
- تست PHPUnit فقط روی دیتابیس جداگانه با پسوند _test اجرا شود. فایل tests/Feature/CompactUiTest.php شامل تست‌های جدید است. در این محیط Laravel/MySQL/Compose واقعی در دسترس نبودند؛ تست‌های یکپارچگی اجرا نشده‌اند.
