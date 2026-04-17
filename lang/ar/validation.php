<?php

return [
    'required' => 'حقل :attribute مطلوب.',
    'numeric' => 'حقل :attribute يجب أن يكون رقمًا.',
    'max' => [
        'array' => 'حقل :attribute يجب ألا يحتوي على أكثر من :max عنصر.',
        'file' => 'يجب ألا يتجاوز حجم ملف :attribute :max كيلوبايت.',
        'numeric' => 'حقل :attribute يجب ألا يتجاوز :max.',
        'string' => 'حقل :attribute يجب ألا يزيد عن :max حرفًا.',
    ],
    'min' => [
        'array' => 'حقل :attribute يجب أن يحتوي على :min عنصرًا على الأقل.',
        'file' => 'حقل :attribute يجب ألا يقل عن :min كيلوبايت.',
        'numeric' => 'حقل :attribute يجب ألا يقل عن :min.',
        'string' => 'حقل :attribute يجب ألا يقل عن :min حرفًا.',
    ],
    'image' => 'حقل :attribute يجب أن يكون صورة.',
    'mimes' => 'حقل :attribute يجب أن يكون ملفًا من النوع: :values.',
    'unique' => 'قيمة :attribute مستخدمة مسبقاً.',
    'regex' => 'تنسيق حقل :attribute غير صالح.',
    'in' => 'قيمة حقل :attribute غير صالحة.',
    'attributes' => [
        'plate_number' => 'رقم اللوحة',
        'vehicle_type' => 'نوع المركبة',
        'name' => 'الاسم',
        'phone' => 'الهاتف',
        'date' => 'التاريخ',
        'profile_image' => 'الصورة الشخصية',
        'id_image' => 'صورة الهوية',
        'license_image' => 'صورة شهادة القيادة',
        'id_card_image' => 'صورة الهوية / البطاقة',
        'passport_image' => 'صورة جواز السفر',
        'role_id' => 'الدور',
        'display_name' => 'الاسم المعروض',
        'description' => 'الوصف',
    ],
];
