# توثيق الـ API

واجهة REST مبنية على Laravel 10 ومحمية بـ **Laravel Sanctum**.
واجهة الموقع (Blade + الجلسات) تعمل بشكل مستقل تمامًا عن هذه الواجهة.

- **الرابط الأساسي:** `http://127.0.0.1:8000/api`
- **التنسيق:** JSON فقط (`Content-Type: application/json` و`Accept: application/json`)
- **المصادقة:** ترويسة `Authorization: Bearer <TOKEN>` في كل مسار محمي
- **العملة:** `SAR`
- **الحد الأقصى:** 60 طلبًا/دقيقة لكل عميل، و6 محاولات دخول/دقيقة

---

## المصادقة

### `POST /api/login` — إصدار توكن

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"user@example.com","password":"secret123","device_name":"postman"}'
```

الاستجابة `201`:

```json
{
  "token": "1|OpJcZV1DwshVD3RvxYguD1mELQoSFYN5uG2ZNbCOd2cccd6e",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "صالح", "email": "user@example.com", "is_admin": false }
}
```

`device_name` اختياري (اسم الجهاز/التطبيق الذي سيظهر مع التوكن).
صلاحية التوكن **1440 دقيقة (24 ساعة)**، وبعدها يعيد استخدامه `401`، كما يعيدها استخدام توكن مُبطَل بـ `logout`.

بيانات خاطئة ← `422`:

```json
{ "message": "بيانات الدخول غير صحيحة.", "errors": { "email": ["بيانات الدخول غير صحيحة."] } }
```

### `GET /api/me` — بيانات المستخدم الحالي

```bash
curl http://127.0.0.1:8000/api/me -H "Authorization: Bearer $TOKEN"
```

(يوجد أيضًا `GET /api/user` كمرادف للتوافق.)

### `POST /api/logout` — إبطال التوكن الحالي

```bash
curl -X POST http://127.0.0.1:8000/api/logout -H "Authorization: Bearer $TOKEN"
```

بعدها يعيد استخدام نفس التوكن `401 Unauthenticated`.

---

## المنتجات والفئات (عامة — بدون توكن)

### `GET /api/products`

| المعامل | الوصف |
|---|---|
| `name` | بحث جزئي في اسم المنتج |
| `category_id` | فلترة بمعرّف الفئة |
| `sort` | `newest` (افتراضي) · `price_asc` · `price_desc` · `name` |
| `page` | رقم الصفحة |
| `per_page` | عدد العناصر (1–50، افتراضي 12) |

```bash
curl "http://127.0.0.1:8000/api/products?name=فنجان&sort=price_asc&per_page=5"
```

```json
{
  "data": [
    {
      "id": 46,
      "name": "فنجان قهوة عربي",
      "description": "فنجان قهوة عربي بحجم صغير...",
      "price": 85,
      "stock": 12,
      "in_stock": true,
      "image_url": "http://127.0.0.1:8000/uploads/products/demo-29-finjan.jpg",
      "category": { "id": 12, "name": "قهوة عربية" },
      "created_at": "2026-11-25T10:48:22+00:00"
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 4, "per_page": 5, "total": 18 }
}
```

### `GET /api/products/{id}`

```bash
curl http://127.0.0.1:8000/api/products/12
```

منتج غير موجود ← `404`.

### `GET /api/categories`

```bash
curl http://127.0.0.1:8000/api/categories
```

```json
{ "data": [ { "id": 7, "name": "عطور", "products_count": 5 } ] }
```

---

## السلة (محمية — تتطلب توكنًا)

سلة الـ API محفوظة في جدول `cart_items` لكل مستخدم، ومنفصلة عن سلة الجلسة في الموقع.

### `GET /api/cart`

```bash
curl http://127.0.0.1:8000/api/cart -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": {
    "items": [
      {
        "product_id": 12,
        "name": "فنجان قهوة عربي",
        "unit_price": 85,
        "quantity": 2,
        "line_total": 170,
        "stock": 12,
        "image_url": "http://127.0.0.1:8000/uploads/products/demo-29-finjan.jpg"
      }
    ],
    "count": 2,
    "subtotal": 170,
    "shipping": 25,
    "total": 195,
    "free_shipping_threshold": 500,
    "currency": "SAR"
  }
}
```

الشحن: 25 ريالًا، ويصبح مجانيًا عند وصول الإجمالي إلى 500 ريال.

### `POST /api/cart/items` — إضافة قطعة

```bash
curl -X POST http://127.0.0.1:8000/api/cart/items \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"product_id":12,"quantity":2}'
```

- `quantity` اختيارية (افتراضي 1، من 1 إلى 99).
- الاستجابة `201` بمحتوى السلة الكامل بعد الإضافة.
- تجاوز المخزون ← `422`:

```json
{ "message": "المتاح من «فنجان قهوة عربي» هو 12 فقط.", "available": 12 }
```

### `PATCH /api/cart/items/{product_id}` — تعديل الكمية

```bash
curl -X PATCH http://127.0.0.1:8000/api/cart/items/12 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"quantity":3}'
```

`quantity: 0` تحذف القطعة من السلة.

### `DELETE /api/cart/items/{product_id}` — حذف قطعة

```bash
curl -X DELETE http://127.0.0.1:8000/api/cart/items/12 -H "Authorization: Bearer $TOKEN"
```

### `DELETE /api/cart` — إفراغ السلة

```bash
curl -X DELETE http://127.0.0.1:8000/api/cart -H "Authorization: Bearer $TOKEN"
```

---

## الطلبات (محمية — تتطلب توكنًا)

### `POST /api/orders` — تحويل السلة إلى طلب

| الحقل | مطلوب | الحد |
|---|---|---|
| `customer_name` | نعم | 120 حرفًا |
| `phone` | نعم | 32 |
| `city` | نعم | 120 |
| `address` | نعم | 500 |
| `notes` | لا | 1000 |

```bash
curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "صالح",
    "phone": "0500000000",
    "city": "صنعاء",
    "address": "شارع حدة",
    "notes": "الاتصال قبل التوصيل"
  }'
```

الاستجابة `201`:

```json
{
  "data": {
    "id": 14,
    "status": "pending",
    "status_label": "قيد المراجعة",
    "customer": { "name": "صالح", "phone": "0500000000", "city": "صنعاء", "address": "شارع حدة", "notes": "الاتصال قبل التوصيل" },
    "subtotal": 170,
    "shipping": 25,
    "total": 195,
    "items": [
      { "product_id": 12, "product_name": "فنجان قهوة عربي", "unit_price": 85, "quantity": 2, "line_total": 170 }
    ],
    "created_at": "2026-12-02T21:07:39+00:00"
  }
}
```

سلوك الإنشاء:

- يتم داخل معاملة واحدة (`DB::transaction`) مع قفل صفوف المنتجات (`lockForUpdate`) بترتيب `id` ثابت.
- الكميات تُقرأ داخل قفل المستخدم، والخُصم شرطي (`stock >= quantity`) فلا يصبح المخزون سالبًا أبدًا.
- تُفرَّغ السلة داخل نفس المعاملة، فأي إرسال لاحق يجدها فارغة ولا يُنشئ طلبًا ثانيًا.
- سلة فارغة ← `422`: `"سلتك فارغة، أضف قطعة واحدة على الأقل قبل إتمام الطلب."`
- مخزون ناقص ← `422` مع `errors.cart` يحتوي تفاصيل كل قطعة.

### تكرار الطلب — `Idempotency-Key`

لأن الشبكة قد تنقطع بعد إرسال الطلب، أرسل مفتاحًا فريدًا مع كل عملية إنشاء:

```bash
curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: order-8f3c1a9b" \
  -d '{"customer_name":"صالح","phone":"0500000000","city":"صنعاء","address":"شارع حدة"}'
```

| المحاولة | الاستجابة |
|---|---|
| أول مرة | `201` وطلب جديد |
| إعادة الإرسال بنفس المفتاح | `200` ونفس الطلب (`data.id` نفسه) بلا خصم مخزون جديد |

- المفتاح: 1–80 محرفًا من `A-Z a-z 0-9 . _ : -`، ويُتذكر لمدة 24 ساعة لكل مستخدم.
- مفتاح جديد في كل عملية شراء (لا تعِد استخدام المفتاح لطلب مختلف).
- بدون ترويسة: الطلب الثاني لا يُنشئ طلبًا جديدًا لأن السلة أُفرغت داخل المعاملة (يعيد `422` سلة فارغة).
- طلب آخر لنفس المستخدم ما زال قيد التنفيذ ← `409` مع `Retry-After: 1`؛ أعد المحاولة بنفس المفتاح.

### `GET /api/orders` — طلبات المستخدم الحالي

```bash
curl "http://127.0.0.1:8000/api/orders?page=1" -H "Authorization: Bearer $TOKEN"
```

تصفيح: 10 طلبات في الصفحة، مع `items_count`.

### `GET /api/orders/{id}` — تفاصيل طلب

```bash
curl http://127.0.0.1:8000/api/orders/14 -H "Authorization: Bearer $TOKEN"
```

طلب مستخدم آخر ← `403` «لا تملك صلاحية عرض هذا الطلب.»

---

## الحالات الشائعة

| الرمز | المعنى |
|---|---|
| `200` | نجاح |
| `201` | أُنشئ المورد (توكن، سطر سلة، طلب) |
| `401` | توكن مفقود أو غير صالح أو مُبطل |
| `403` | التوكن صحيح لكن لا تملك الملكية |
| `404` | المورد غير موجود |
| `409` | طلب سابق لنفس المستخدم قيد المعالجة — أعد المحاولة |
| `422` | خطأ تحقق — تفاصيله في `errors` |
| `429` | تجاوز حد الطلبات |

## مثال سريع كامل

```bash
BASE=http://127.0.0.1:8000/api

TOKEN=$(curl -s -X POST $BASE/login \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com","password":"secret123","device_name":"cli"}' \
  | sed -n 's/.*"token":"\([^"]*\)".*/\1/p')

curl -s "$BASE/products?per_page=3" -H "Accept: application/json"
curl -s -X POST $BASE/cart/items -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" -d '{"product_id":12,"quantity":1}'
curl -s -X POST $BASE/orders -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"customer_name":"صالح","phone":"0500000000","city":"صنعاء","address":"شارع حدة"}'
curl -s $BASE/orders -H "Authorization: Bearer $TOKEN"
curl -s -X POST $BASE/logout -H "Authorization: Bearer $TOKEN"
```

> ملاحظة: على Windows/Git Bash، أرسل الطلبات التي تحتوي نصًا عربيًا من ملف UTF-8 باستخدام `--data-binary @payload.json`، لأن ترميز الطرفية قد يفسد المحارف.

## حدود الاستخدام والتشغيل الآمن

- `POST /api/login` محدود بـ 6 محاولات في الدقيقة، و`POST /checkout` في الموقع بـ 10 في الدقيقة.
- `POST /api/orders` يقبل `Idempotency-Key` لإرجاع نفس الطلب (200) بدل إنشاء طلب ثانٍ.
- قبل النشر: `APP_DEBUG=false` و`APP_ENV=production`، وضبط `APP_URL` و`CORS_ALLOWED_ORIGINS`، وتشغيل `php artisan config:cache`.

## كود الخصم

أضف `coupon_code` إلى جسم `POST /api/orders` (اختياري). يُحسب الخصم على المجموع الفرعي،
ويظهر في الحقلين `discount` و`coupon_code` في الطلب. كود غير موجود أو منتهٍ أو مستنفد
أو أقل من الحد الأدنى يُرجع `422` مع `errors.coupon_code`، ولا يُنشَأ طلب.

## API الإدارة (Sanctum + Abilities)

تسجيل الدخول يعطي المدير توكنًا بصلاحيات `['buyer', 'admin']`، والمشتري `['buyer']`.
كل مسارات `/api/admin/*` تتطلب `abilities:admin` وتُرجع `403` لأي توكن آخر.

| المسار | الوصف |
| --- | --- |
| `GET /api/admin/stats` | الإيرادات الشهرية والإجمالية، الطلبات حسب الحالة، عدد المنتجات والمستخدمين |
| `GET /api/admin/orders` | كل الطلبات، مع فلتر `status` وتصفيح |
| `GET /api/admin/orders/{id}` | تفاصيل طلب لأي عميل |
| `PUT /api/admin/orders/{id}/status` | تحديث الحالة؛ الإلغاء يعيد المخزون مرة واحدة ويرسل بريدًا |
| `GET /api/admin/products` | منتجات الإدارة مع بحث وتصفيح |
| `POST /api/admin/products` | إضافة منتج |
| `PUT /api/admin/products/{id}` | تعديل منتج |
| `DELETE /api/admin/products/{id}` | حذف منتج |

المواصفة الكاملة القابلة للاستيراد في Swagger/Postman: [`docs/openapi.yaml`](openapi.yaml).
