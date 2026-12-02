# نظام التصميم — معرض صالح وبابقي

مرجع مختصر للتوكنز والمكوّنات وقواعد الاستخدام. الملف التنفيذي الوحيد للأنماط هو
`public/css/app.css` (لا CSS مضمّن في القوالب).

الاتجاه البصري: فخامة تحريرية هادئة — حبر داكن، عاجي، ذهبي عتيق. خط العناوين
**Amiri**، وخط الواجهة **IBM Plex Sans Arabic**.

---

## 1. الألوان

| التوكن | القيمة | الاستخدام | التباين |
| --- | --- | --- | --- |
| `--ink` | `#101418` | العناوين، الأزرار الداكنة | 16.8:1 على العاجي |
| `--ink-2` | `#1b2029` | النص الأساسي | 14.4:1 على العاجي |
| `--ink-3` | `#2a3140` | حدود التحويم | — |
| `--ivory` | `#f8f5ef` | خلفية الصفحات | — |
| `--ivory-2` | `#f1ece2` | خلفيات ثانوية، فواصل | — |
| `--paper` | `#ffffff` | البطاقات واللوحات | — |
| `--gold` | `#b8912f` | **تعبئة وتزيين فقط** (لا نص على فاتح) | 2.9:1 — لا يصلح للنص |
| `--gold-ink` | `#7d5f10` | نص ذهبي، أيقونات، حدود الحقول، focus | 5.5:1 على الأبيض، 5.4:1 على العاجي |
| `--gold-soft` | `#d8b567` | ذهبي على الخلفيات الداكنة فقط | 9.4:1 على الحبر |
| `--gold-wash` | `#f4ead1` | خلفية شارات وأيقونات ذهبية | — |
| `--gold-line` | `#e7d6a8` | حدود الشارات الذهبية | — |
| `--taupe` | `#6f6759` | نص ثانوي، تلميحات، breadcrumbs | 5.1:1 على العاجي |
| `--line` | `#e6dfd1` | فواصل زخرفية | — |
| `--line-strong` | `#d5cab4` | حدود زخرفية أثقل | — |
| `--line-field` | `#8a8272` | **حدود الحقول التفاعلية** (متطلب 1.4.11) | 3.5:1 على العاجي |
| `--danger` | `#a83b3b` | نص/حدود الخطأ | 5.6:1 على الأبيض |
| `--success-wash` / `--danger-wash` / `--info-wash` | `#eaf5ee` / `#fbeceb` / `#eef2f9` | خلفيات التنبيهات | — |

### قاعدة الذهبي (مهمة)
- الذهبي `--gold` **لا يُستخدم كنص** على العاجي أو الأبيض (يفشل AA بنسبة 2.9:1).
- نص/أيقونة ذهبية على سطح فاتح ← `--gold-ink`.
- نص/أيقونة ذهبية على سطح داكن (الهيرو، الشريط الجانبي، الفوتر، شاشة الدخول) ← `--gold-soft`.
- زر ذهبي = خلفية `--gold` + نص `--ink` (تباين 6.2:1). لا نص أبيض على الذهبي.

### القياسات والظلال
- أنصاف الأقطار: `--r-xs 8px` · `--r-sm 12px` · `--r-md 18px` · `--r-lg 26px` · `--r-pill 999px`.
- الظلال: `--shadow-xs / sm / md` (حبر بشفافية منخفضة).
- حلقة التركيز: `--ring`. مؤشر `:focus-visible` = `2px solid var(--gold-ink)` مع إزاحة 3px.
- الحركة: `--ease`، وكل الانتقالات ≤ 0.6s؛ تُلغى تلقائيًا مع `prefers-reduced-motion`.

---

## 2. الطباعة

| الصنف | الحجم | الاستخدام |
| --- | --- | --- |
| `.display` | `clamp(38px, 5.2vw, 68px)` | عنوان الهيرو |
| `.page-title` | `clamp(28px, 3vw, 40px)` | عنوان الصفحة |
| `.section-head h2` | `clamp(24px, 2.4vw, 32px)` | عنوان قسم |
| `.panel__title` | `20px` | عنوان لوحة إدارية |
| `.eyebrow` | `12px / 600` | تسمية فوق العنوان، بلون `--gold-ink` |
| `.lead` | `clamp(16px, 1.4vw, 18px)` | مقدمة |
| `.small` | `13px` | نص صغير |

- **لا `letter-spacing` ولا `text-transform: uppercase` على نص عربي** — يكسر اتصال الحروف. تُستخدم فقط في الكلمات اللاتينية.
- النص الأساسي `15.5px / 1.7`.

---

## 3. المكوّنات

**الأزرار** `.btn` + مُعدِّل: `--gold` (الإجراء الأساسي) · `--dark` · `--outline` · `--quiet` (إلغاء) · `--danger` · `--sm` · `--block`. زر أيقوني: `.icon-btn`. صف أزرار: `.btn-row` و`.btn-row--center`.

**النماذج** `.field` + `.input` / `.select` / `.textarea`، حالات `is-invalid`، رسائل `.field__error` و`.field__hint`. رفع الملفات: `.file-drop`. الشبكة: `.form-grid` + `.field--full`. الحقول تحتاج تسمية مرتبطة بـ `for/id`؛ التسميات المخفية بصريًا تستخدم `.sr-only`.

**التنبيهات** `.alert--success` / `--error` / `--info`، وتُضاف `--spaced` عند وقوفها مباشرة قبل لوحة. الحاوية `.alerts` للرسائل المتتابعة.

**الشارات** `.badge` · `--gold` (مدير) · `--dark`.

**المتجر**: `.site-header` + `.brand` + `.site-nav` + `.user-pill` + `.cart-link` (`__label` / `__count`)؛ صفحة المجموعة `.catalog-page` + `.catalog-hero` (`__copy` / `__title` / `__lead` / `__actions` / `__stats`) + `.catalog-toolbar` + `.catalog-search` + `.catalog-chips` + `.chip` (`__count`) + `.catalog-meta`؛ الشبكة `.catalog-grid` + بطاقة `.product-card` (`__cover` / `__hit` / `__cat` / `__badge` / `__add` / `__body` / `__title` / `__foot` / `__price` / `__ref`)؛ `.product-detail` (`__layout` / `__media` / `__monogram` / `__cat` / `__info` / `__title` / `__price` / `__desc` / `__meta` / `__actions` / `__perks`) + `.crumbs`؛ `.empty` + `.empty__icon`؛ `.pagination`; `.site-footer`.

**السلة والطلبات**: `.cart-page` + `.cart-layout` + `.cart-list` + `.cart-item` (`__media` / `__body` / `__controls` / `__line`) + `.qty` (`__value`) + `.cart-summary` (`__rows` / `__row` / `__total` / `__note`)؛ `.checkout-page` + `.checkout-layout` + `.checkout-summary__items`؛ `.order-page` + `.order-card` + `.order-meta` + `.order-items` + `.order-address`.

**قائمة الطلبات (طلباتي)**: `.orders-page` (يستخدم `.cart-page` للحشوة) + `.orders-list` + `.order-row` (`__head` / `__id` / `__label` / `__num` / `__date` / `__chips` / `__foot` / `__count` / `__total`) + `.order-chip` (`--more`) + `.orders-foot`. الحالة تُعرض بشارات `.badge--gold` (قيد المراجعة/مؤكد) و`.badge--dark` (قيد التوصيل/مكتمل) و`.badge` الافتراضية (ملغي). التواريخ تُصاغ بـ `->locale('ar')->translatedFormat('j F Y')` لأن لغة التطبيق إنجليزية.

**الإدارة**: `.admin-shell` + `.admin-side/.admin-nav` + `.admin-topbar` + `.admin-content`؛ `.page-head`؛ `.stats/.stat`؛ `.panel` + `.panel__head` + `.panel__body` + `.panel__foot`؛ `.table-wrap` + `.table` (+ `--compact`). على الهاتف أضف `table--stack` للجداول ذات الأعمدة المتعددة، وكل خلية تحمل `data-label` تظهر تسميتها قبل القيمة؛ الخلية الرئيسية `.cell-main` وخلية الأزرار `.cell-actions-cell` بلا تسمية.

**المصادقة**: `.auth-split` + `.auth-aside` (لوحة العلامة: `.auth-aside__top` / `__body` / `__points` / `__foot` / `__seal`) + `.auth-main` + `.auth-inner` + `.auth-card` + `.auth-form`؛ تُخفى اللوحة تحت 900px ويظهر `.auth-brand` أعلى البطاقة. أيقونات الحقول: `.field-control` (الأيقونة تُزين فقط، والحقل يحتفظ بـ `label`). صفحات الأخطاء: `.error-page` + `.error-card` (+ `--gold` للأيقونة الذهبية).

**أصناف مساعدة**: `.sr-only` · `.flash-slot` · `.cell-inline` · `.panel__foot` · `.table--compact` · `.empty--flush` / `--compact` · `.image-preview--fluid` / `.image-placeholder--fluid` · `.field__hint--spaced` · `.admin-nav__label--spaced` · `.alert--spaced` · `.btn-row--center`.

---

## 4. قواعد العمل

1. لا أنماط مضمّنة في القوالب؛ أضف صنفًا في `app.css` بدل `style=""`.
2. لا تكرار لقاعدة قائمة: عدّل القاعدة الأصلية أو أضف مُعدِّلًا `--variant`.
3. استخدم الخصائص المنطقية (`margin-inline`, `inset-inline-start`, `padding-inline`) لدعم RTL.
4. كل صورة تحتاج `alt` وصفيًا، والأيقونات الزخرفية `aria-hidden="true"`.
5. أي لون نصّي جديد يجب أن يحقق 4.5:1 (أو 3:1 لنص ≥ 24px / ≥ 18.66px عريض)، وحدود المكوّنات 3:1.

---

## 5. الاستجابة

نقاط الكسر (mobile-first غير مستخدم؛ القواعد تنازلية):

- **≤ 1100px**: شبكة `.catalog-grid` ثلاثة أعمدة، الشريط الجانبي 224px.
- **≤ 900px**: هيرو المجموعة عمود واحد، البحث بعرض كامل، السلة وإتمام الطلب عمود واحد والملخص غير لاصق، لوحة الإدارة بشريط جانبي أفقي قابل للتمرير (`.admin-side`)، `admin-grid` عمود واحد.
- **≤ 720px**: هيدر المتجر بصفّين مع تنقّل قابل للتمرير (نص السلة يُخفى)، الجداول `table--stack` تصبح بطاقات، شبكة البطاقات عمودان، شرائح الفئات تمرير أفقي.
- **≤ 520px**: شريط تبويبات الإدارة بالنص فقط (الأيقونات تُخفى وتبقى أسماء واضحة)، أزرار صفحة الإدارة بعرض كامل، شبكة الإحصاءات عمودان، وبطاقات الكتالوج بحشوة وخطوط أصغر (عنوان 16px).
- **≤ 420px**: إخفاء سطر العلامة الثانوي، أزرار النماذج بعرض كامل، وضبط أزرار الصفحات.
- **≤ 360px**: الإحصاءات عمود واحد.

قواعد: لا تعتمد على الأيقونة وحدها في التنقّل (أخفِ الأيقونة وأبقِ النص)، وارفع أهداف اللمس إلى 44px تحت `@media (pointer: coarse)`، واستخدم `100svh` بعد `100vh` لتجنّب قفزة شريط المتصفح على الهاتف. لا تفترض عرضًا ثابتًا: كل ما يمكن أن يفيض (العناوين، البريد، أسماء المنتجات) يستخدم `overflow-wrap` أو `ellipsis`.
