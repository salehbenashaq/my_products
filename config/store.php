<?php

/*
|--------------------------------------------------------------------------
| بيانات المعرض
|--------------------------------------------------------------------------
| بيانات تواصل تجريبية للعرض فقط — استبدلها بالبيانات الفعلية قبل النشر.
| مصدر واحد يقرأ منه التذييل وصفحات «اتصل بنا» و«الشحن والاستبدال».
*/

return [

    'orders' => [
        /* المدة التي يستطيع فيها العميل إلغاء طلبه بنفسه (بالدقائق). */
        'cancel_window_minutes' => (int) env('ORDERS_CANCEL_WINDOW_MINUTES', 60),

        /* إلغاء الطلبات المعلقة الأقدم من هذا العدد من الأيام. null = معطّل. */
        'expire_pending_days' => env('ORDERS_EXPIRE_PENDING_DAYS') ? (int) env('ORDERS_EXPIRE_PENDING_DAYS') : null,
    ],

    'contact' => [
        'phone' => '+967 77 123 4567',
        'whatsapp' => '+967 73 456 7890',
        'email' => 'hello@maison-salah.com',
        'address' => 'صنعاء — شارع حدة، مبنى المعرض، الدور الأول',
        'hours' => 'السبت – الخميس، 9 صباحًا – 9 مساءً',
        'hours_note' => 'الجمعة، 4 عصرًا – 9 مساءً',
    ],

    /*
    | نفس بيانات التواصل بالإنجليزية — تُقرأ عند اختيار اللغة الإنجليزية.
    | العنوان ترجمة صوتية للعنوان نفسه، لا موقع مختلف.
    */
    'contact_en' => [
        'phone' => '+967 77 123 4567',
        'whatsapp' => '+967 73 456 7890',
        'email' => 'hello@maison-salah.com',
        'address' => "Sana'a — Hadda Street, Gallery Building, First Floor",
        'hours' => 'Saturday – Thursday, 9 AM – 9 PM',
        'hours_note' => 'Friday, 4 PM – 9 PM',
    ],

];
