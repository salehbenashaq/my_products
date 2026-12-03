# دليل النشر والتشغيل

المتطلبات: PHP 8.3+، MySQL 8، Composer 2، خادم ويب يشير إلى `public/`، وHTTPS.

## 1) متغيرات البيئة للإنتاج

| المتغير | القيمة المطلوبة | لماذا |
| --- | --- | --- |
| `APP_ENV` | `production` | يوقف أدوات التطوير |
| `APP_DEBUG` | `false` | لا يعرض تفاصيل الأخطاء للزوار |
| `APP_URL` | `https://your-domain` | روابط وCORS صحيحة |
| `APP_KEY` | مُولَّد مسبقًا | لا تغيّره بعد أول طلب |
| `SESSION_SECURE_COOKIE` | `true` | كوكي الجلسة على HTTPS فقط |
| `SESSION_ENCRYPT` | `true` (مستحسن) | تشفير محتوى الجلسة |
| `DB_*` | مستخدم مخصّص بصلاحيات الجدولين فقط | لا تستخدم root |
| `QUEUE_CONNECTION` | `database` أو `redis` | إخراج البريد من مسار الطلب |
| `MAIL_MAILER`/`MAIL_HOST` | SMTP حقيقي | إشعارات الطلبات |
| `LOG_LEVEL` | `warning` | تقليل السجلات والبيانات الحساسة |
| `ORDERS_CANCEL_WINDOW_MINUTES` | `60` | مدة إلغاء العميل لطلبه |
| `ORDERS_EXPIRE_PENDING_DAYS` | `3` أو فارغ | إلغاء الطلبات المعلقة القديمة تلقائيًا (مغلق افتراضيًا) |

بعد ضبط `.env`:

```bash
php artisan key:generate --force   # مرة واحدة فقط لمشروع جديد
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 2) النشر عبر Docker

```bash
cp .env.example .env   # عدّل القيم
docker compose build
docker compose up -d
docker compose exec app php artisan migrate --force
```

الخدمات: `app` (Apache + PHP 8.3)، `queue` (عامل قائمة انتظار)، `db` (MySQL 8).
البيانات في وحدات تخزين دائمة: `dbdata`, `uploads`, `storage`.

## 3) النشر على خادم عادي

```bash
chmod +x deploy.sh
./deploy.sh main
```

يغطي: سحب الكود، `composer install --no-dev`، الترحيلات، كاش الإعدادات/المسارات/القوالب، الصلاحيات، وإعادة تشغيل العمال.

## 4) المهام المجدولة

أضف إلى crontab:

```cron
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

المهام المسجّلة في `app/Console/Kernel.php`:

| المهمة | التوقيت | الوصف |
| --- | --- | --- |
| `db:backup --keep-days=7` | يوميًا 01:30 | نسخة مضغوطة إلى `storage/backups` وحذف الأقدم من 7 أيام |
| `orders:expire-pending --days=N` | يوميًا 03:00 | يعمل فقط عند ضبط `ORDERS_EXPIRE_PENDING_DAYS` |

تشغيل يدوي:

```bash
php artisan db:backup --keep-days=14
php artisan orders:expire-pending --days=3 --dry-run
```

## 5) المراقبة والبحث (اختياري — يحتاج حسابًا أو خادمًا)

- **Sentry للأخطاء:** `composer require sentry/sentry-laravel` ثم `php artisan sentry:publish --dsn=...` واضبط `SENTRY_LARAVEL_DSN` في `.env`. المفتاح لا يُحفظ في المستودع.
- **Meilisearch للبحث:** شغّل خادم Meilisearch، ثم `composer require laravel/scout` واضبط `SCOUT_DRIVER=meilisearch`. اليوم البحث يعمل داخل MySQL على الاسم والوصف بالعربية والإنجليزية مع ترتيب المطابقات الاسمية أولًا (`Product::scopeSearch`).

## 6) قائمة تحقق قبل الإطلاق

- [ ] `composer audit` بلا تحذيرات حرجة (Laravel 10 منتهي الدعم — الترقية مطلوبة).
- [ ] `php artisan test` أخضر.
- [ ] نسخة احتياطية تجريبية مستعادة بنجاح.
- [ ] HTTPS + `SESSION_SECURE_COOKIE=true`.
- [ ] بريد حقيقي مُختبَر (طلب تجريبي يصل للعميل).
- [ ] عامل قائمة انتظار يعمل تحت supervisor/systemd.
- [ ] مراقبة السجلات ومعالجة الأخطاء (Sentry أو ما يعادله).
