@extends('layouts.app')

@section('title', 'عن المعرض — معرض صالح وبابقي')

@section('content')
    <section class="page-shell">
        <div class="container">
            <div class="page-shell__inner">
                <header class="page-head">
                    <span class="eyebrow">عن المعرض</span>
                    <h1 class="page-title">حكاية معرض صالح وبابقي</h1>
                    <p>معرضٌ صغير بعدد القطع، كبير بالعناية التي تُمنح لكل واحدة منها. نختار ما نعرضه كما لو كنّا نختاره لأنفسنا.</p>
                </header>

                <div class="page-card prose">
                    <h2>من أين بدأنا</h2>
                    <p>
                        بدأ المعرض عام 2026 بفكرة بسيطة: أن يجد الزائر قطعةً تستحق مكانها، لا رفًّا مزدحمًا
                        بما لا معنى له. اخترنا أن نُبقي المجموعة محدودة، وأن نُضيف إليها على مهل، حتى تبقى
                        كل قطعة قادرة على الوقوف وحدها.
                    </p>

                    <h2>كيف نختار</h2>
                    <p>
                        تمرّ كل قطعة قبل عرضها بثلاثة أسئلة: هل صُنعت بإتقان؟ هل ستبقى جميلة بعد سنوات؟
                        وهل سيسعد من يقتنيها؟ ما يجتاز الأسئلة الثلاثة فقط هو ما يظهر في المجموعة.
                    </p>

                    <h2>ما نعِدك به</h2>
                    <ul>
                        <li>وصفٌ صادق لكل قطعة، بلا مبالغة ولا تفاصيل مخفيّة.</li>
                        <li>تغليف لائق يحمي القطعة ويجعلها جاهزة كهدية.</li>
                        <li>ردّ واضح على استفساراتك خلال ساعات العمل.</li>
                        <li>سياسة استبدال عادلة إن لم تكن القطعة كما وصفت.</li>
                    </ul>
                </div>

                <dl class="about-facts">
                    <div>
                        <dt>تأسّس</dt>
                        <dd>2026</dd>
                    </div>
                    <div>
                        <dt>قطعة في المجموعة</dt>
                        <dd>{{ $productCount }}</dd>
                    </div>
                    <div>
                        <dt>فئة</dt>
                        <dd>{{ $categoryCount }}</dd>
                    </div>
                </dl>

                <div class="btn-row">
                    <a href="{{ route('products.index') }}" class="btn btn--gold">
                        <i class="fa-solid fa-gem" aria-hidden="true"></i>
                        تصفّح المجموعة
                    </a>
                    <a href="{{ route('pages.contact') }}" class="btn btn--outline">تواصل معنا</a>
                </div>
            </div>
        </div>
    </section>
@endsection
