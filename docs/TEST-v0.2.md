# تست NMC 0.2.0

## بررسی انجام‌شده در محیط تهیه سورس

- PHP CLI lint برای فایل‌های PHP در app, routes, database/migrations, database/seeders, config, bootstrap, tests, lang.
- Node.js syntax check برای public/app.js.
- بررسی سازگاری نام‌های SQL با اصلاح source_row_number قبلی و اجتناب از rank به عنوان شناسه خام.
- بررسی ساختار بسته و دامپ‌های SQL، بدون اجرای واقعی SQL روی سرور.

## آزمون‌های یکپارچگی تهیه‌شده، اما اجرا نشده

`tests/Feature/MasterDataTest.php` شامل نمایش فرم‌ها، رد فیلد نامرتبط، عدم تکرار مشتری، محدودیت نوع هویت، چندنقشی، ادغام هویت با حفظ شناسه، غیرفعال‌سازی، رد نقش اشتباه برای دستگاه و کاربر، وابستگی مراحل، Snapshot، وضعیت تکمیل سفارشی، بایگانی/بازیابی، و ورود اطلاعات آزمایشی است.

برای اجرای آزمون، دیتابیس مستقل با پسوند `_test` بسازید. آزمون جدید روی دیتابیس بدون این پسوند Skip می‌شود. **روی دیتابیس عملیاتی آزمون اجرا نکنید.**

```bash
docker compose exec db mysql -uroot -p
```

پس از وارد کردن رمز root دیتابیس، در MySQL (اگر نام کاربر برنامه nmc نیست، آن را جایگزین کنید):

```sql
CREATE DATABASE nmc_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
GRANT ALL PRIVILEGES ON nmc_test.* TO 'nmc'@'%';
EXIT;
```

در ترمینال:

```bash
docker compose exec app php artisan optimize:clear
docker compose exec -e DB_DATABASE=nmc_test app php artisan migrate --force
docker compose exec -e DB_DATABASE=nmc_test app php artisan db:seed --force
docker compose exec -e APP_ENV=testing -e DB_DATABASE=nmc_test -e SESSION_DRIVER=array -e CACHE_STORE=array app vendor/bin/phpunit
```

در صورت عدم نصب dev dependencies، Composer در Image باید با dev dependencies نصب شده باشد. این بسته Composer lock جدید ندارد و نصب وابستگی‌ها در محیط تهیه سورس انجام نشده است. آزمون‌های یکپارچگی جدید با DatabaseTransactions داده‌های تست خود را Rollback می‌کنند، ولی دیتابیس تست همچنان باید جدا باشد.

## تست پذیرش پیشنهادی در مرورگر

۱. با حساب مدیر وارد شوید و هر ۱۲ گروه اطلاعات پایه را باز کنید.
۲. نوع کار، نوع دستگاه، مشتری، واحد، شخص چندنقشی و دو مرحله تعریف کنید.
۳. یک الگوی کار با دو مرحله ایجاد کنید؛ مرحله دوم را وابسته به مرحله اول کنید. وزن ۲۰ و ۸۰ تعیین کنید.
۴. قرارداد و دستگاه ثبت کنید و الگو را انتخاب کنید. قبل از تکمیل مرحله اول، شروع مرحله دوم باید رد شود. با تکمیل اول، پیشرفت ۲۰٪ و با تکمیل هر دو ۱۰۰٪ می‌شود.
۵. وضعیت سفارشی با ماهیت completed تعریف کنید و بایگانی/بازیابی را آزمایش کنید.
۶. شخص یا اولویت را غیرفعال کنید؛ در ثبت جدید نباید قابل انتخاب باشد. دستگاه قبلی باید همچنان مرجع خود را حفظ کند.
۷. ورود Excel جدید و بررسی داده خام و گزارش مغایرت را تست کنید.
۸. خروجی جدول را با فیلتر وضعیت، اولویت و فروشنده دریافت کنید.
۹. با Viewer و Manager، کنترل دسترسی به `/bases` و رکوردهای دیگر را بررسی کنید.

محدودیت: در محیط تهیه سورس Docker، Composer، Laravel vendor و MySQL server در دسترس نبودند؛ PHPUnit، Blade واقعی، DDL و رفتار HTTP اجرا نشده‌اند. این سند نتیجه قبولی این آزمون‌ها نیست.
