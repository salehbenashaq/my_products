@extends('layouts.app')

@section('title', 'اتصل بنا — معرض صالح وبابقي')

@section('content')
    @php($contact = config('store.contact'))

    <section class="page-shell">
        <div class="container">
            <div class="page-shell__inner">
                <header class="page-head">
                    <span class="eyebrow">اتصل بنا</span>
                    <h1 class="page-title">يسعدنا أن نسمع منك</h1>
                    <p>سؤال عن قطعة، طلب خاص، أو متابعة شحنة — اختر القناة الأنسب لك وسنكون في انتظارك.</p>
                </header>

                <div class="contact-grid">
                    <div class="contact-card">
                        <span class="contact-card__icon" aria-hidden="true"><i class="fa-solid fa-phone"></i></span>
                        <span class="contact-card__body">
                            <span class="contact-card__label">الهاتف</span>
                            <span class="contact-card__value ltr-value">{{ $contact['phone'] }}</span>
                            <span class="contact-card__note">خلال ساعات العمل</span>
                        </span>
                    </div>

                    <div class="contact-card">
                        <span class="contact-card__icon" aria-hidden="true"><i class="fa-brands fa-whatsapp"></i></span>
                        <span class="contact-card__body">
                            <span class="contact-card__label">واتساب</span>
                            <span class="contact-card__value ltr-value">{{ $contact['whatsapp'] }}</span>
                            <span class="contact-card__note">أسرع وسيلة للرد</span>
                        </span>
                    </div>

                    <div class="contact-card">
                        <span class="contact-card__icon" aria-hidden="true"><i class="fa-regular fa-envelope"></i></span>
                        <span class="contact-card__body">
                            <span class="contact-card__label">البريد الإلكتروني</span>
                            <span class="contact-card__value ltr-value">{{ $contact['email'] }}</span>
                            <span class="contact-card__note">للطلبات والاستفسارات المكتوبة</span>
                        </span>
                    </div>

                    <div class="contact-card">
                        <span class="contact-card__icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
                        <span class="contact-card__body">
                            <span class="contact-card__label">عنوان المعرض</span>
                            <span class="contact-card__value">{{ $contact['address'] }}</span>
                            <span class="contact-card__note">الزيارة بالمعرض متاحة دون موعد</span>
                        </span>
                    </div>
                </div>

                <div class="page-card prose page-card--spaced">
                    <h2>أوقات العمل</h2>
                    <ul>
                        <li>{{ $contact['hours'] }}</li>
                        <li>{{ $contact['hours_note'] }}</li>
                    </ul>

                    <h2>قبل أن تراسلنا</h2>
                    <p>
                        إن كان استفسارك عن طلب قائم، أرفق رقم الطلب الظاهر في صفحة
                        <a href="{{ route('orders.index') }}">طلباتي</a> لنساعدك أسرع.
                        وللأسئلة عن التوصيل أو الاستبدال، تجد الإجابة غالبًا في
                        <a href="{{ route('pages.shipping') }}">الشحن والاستبدال</a>.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
