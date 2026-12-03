#!/usr/bin/env bash
# نشر على خادم Linux بعد سحب آخر إصدار من git.
# الاستخدام: ./deploy.sh [branch]
set -euo pipefail

BRANCH="${1:-main}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

cd "$APP_DIR"

echo "==> تفعيل وضع الصيانة"
php artisan down --retry=15 || true

echo "==> سحب الكود ($BRANCH)"
git pull --ff-only origin "$BRANCH"

echo "==> تنصيب اعتماديات الإنتاج"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "==> تشغيل الترحيلات"
php artisan migrate --force

echo "==> تنظيف وتخزين الإعدادات والمسارات والقوالب"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

echo "==> الصلاحيات"
chown -R www-data:www-data storage bootstrap/cache public/uploads || true
chmod -R ug+rwX storage bootstrap/cache

echo "==> إعادة تشغيل العمال"
php artisan queue:restart || true

echo "==> إيقاف وضع الصيانة"
php artisan up

echo "تم النشر بنجاح."
