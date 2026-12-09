<?php

return [

    /*
    |--------------------------------------------------------------------------
    | رسائل التحقق من المدخلات
    |--------------------------------------------------------------------------
    |
    | القواعد غير المذكورة هنا تعود تلقائيًا إلى اللغة الاحتياطية (en).
    |
    */

    'accepted' => 'يجب قبول :attribute.',
    'array' => 'يجب أن يكون :attribute قائمة.',
    'boolean' => 'قيمة :attribute يجب أن تكون نعم أو لا.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'current_password' => 'كلمة المرور الحالية غير صحيحة.',
    'date' => ':attribute ليس تاريخًا صالحًا.',
    'different' => 'يجب أن يختلف :attribute عن :other.',
    'dimensions' => 'أبعاد :attribute غير مقبولة.',
    'distinct' => 'قيمة :attribute مكرّرة.',
    'email' => 'يجب أن يكون :attribute بريدًا إلكترونيًا صالحًا.',
    'enum' => 'القيمة المختارة في :attribute غير صالحة.',
    'exists' => 'القيمة المختارة في :attribute غير صالحة.',
    'file' => 'يجب أن يكون :attribute ملفًا.',
    'filled' => 'حقل :attribute مطلوب.',
    'image' => 'يجب أن يكون :attribute صورة.',
    'in' => 'القيمة المختارة في :attribute غير صالحة.',
    'integer' => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'max' => [
        'array' => 'يجب ألا يتجاوز :attribute :max عناصر.',
        'file' => 'يجب ألا يتجاوز حجم :attribute :max كيلوبايت.',
        'numeric' => 'يجب ألا يكون :attribute أكبر من :max.',
        'string' => 'يجب ألا يتجاوز :attribute :max حرفًا.',
    ],
    'mimes' => 'يجب أن يكون :attribute ملفًا من نوع: :values.',
    'mimetypes' => 'يجب أن يكون :attribute ملفًا من نوع: :values.',
    'min' => [
        'array' => 'يجب أن يحتوي :attribute على :min عناصر على الأقل.',
        'file' => 'يجب ألا يقل حجم :attribute عن :min كيلوبايت.',
        'numeric' => 'يجب ألا يكون :attribute أقل من :min.',
        'string' => 'يجب ألا يقل :attribute عن :min أحرف.',
    ],
    'not_in' => 'القيمة المختارة في :attribute غير صالحة.',
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'password' => [
        'letters' => 'يجب أن تحتوي :attribute على حرف واحد على الأقل.',
        'mixed' => 'يجب أن تحتوي :attribute على حرف كبير وحرف صغير على الأقل.',
        'numbers' => 'يجب أن تحتوي :attribute على رقم واحد على الأقل.',
        'symbols' => 'يجب أن تحتوي :attribute على رمز واحد على الأقل.',
        'uncompromised' => ':attribute المدخلة ظهرت في تسريب بيانات. يرجى اختيار كلمة مرور أخرى.',
    ],
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_with' => 'حقل :attribute مطلوب عند إدخال :values.',
    'size' => [
        'array' => 'يجب أن يحتوي :attribute على :size عناصر.',
        'file' => 'يجب أن يكون حجم :attribute :size كيلوبايت.',
        'numeric' => 'يجب أن يكون :attribute مساويًا :size.',
        'string' => 'يجب أن يتكوّن :attribute من :size أحرف.',
    ],
    'string' => 'يجب أن يكون :attribute نصًّا.',
    'unique' => ':attribute مستخدم من قبل.',
    'uploaded' => 'تعذّر رفع :attribute.',
    'uuid' => 'يجب أن يكون :attribute معرّف UUID صالحًا.',

    /*
    |--------------------------------------------------------------------------
    | أسماء الحقول كما تظهر في الرسائل
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'phone' => 'رقم الهاتف',
        'password' => 'كلمة المرور',
        'current_password' => 'كلمة المرور الحالية',
        'token' => 'رمز إعادة التعيين',
        'device_name' => 'اسم الجهاز',
        'governorate_id' => 'المحافظة',
        'city' => 'المدينة',
        'address_line' => 'العنوان',
        'description' => 'الوصف',
        'logo' => 'الشعار',
        'title' => 'اسم المنتج',
        'sku' => 'رمز المنتج',
        'type' => 'النوع',
        'status' => 'الحالة',
        'category_id' => 'التصنيف',
        'short_description' => 'الوصف المختصر',
        'price' => 'السعر',
        'sale_price' => 'سعر العرض',
        'main_image' => 'الصورة الرئيسية',
        'gallery' => 'صور المعرض',
        'gallery.*' => 'صورة المعرض',
        'remove_images' => 'الصور المحذوفة',
        'specifications' => 'المواصفات',
        'specifications.*.name' => 'اسم الخاصية',
        'specifications.*.value' => 'قيمة الخاصية',
        'tag_names' => 'الوسوم',
        'tag_names.*' => 'الوسم',
        'product_id' => 'المنتج',
        'image' => 'الصورة',
        'quantity' => 'الكمية',
        'source' => 'مصدر الطلب',
        'items' => 'عناصر الطلب',
        'expected_prices' => 'الأسعار المؤكَّدة',
        'buyer_note' => 'ملاحظة المشتري',
        'idempotency_key' => 'ترويسة Idempotency-Key',
        'subject' => 'الموضوع',
        'body' => 'نص الرسالة',
        'store_order_id' => 'رقم الطلب',
        'order_code' => 'رقم الطلب',
        'note' => 'الملاحظة',
        'reason' => 'السبب',
        'confirmed_amount' => 'المبلغ المستلم',
        'cash_reference' => 'رقم الإيصال',
        'notes' => 'الملاحظات',
        'platform_support_phone' => 'رقم هاتف الدعم',
        'per_page' => 'عدد العناصر في الصفحة',
        'q' => 'نص البحث',
    ],

];
