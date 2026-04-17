<?php

return [
    'title' => 'مصروف',
    'title_plural' => 'المصاريف',
    'assignment_summary_trip' => 'سيُربط هذا المصروف بآخر رحلة لك: :label (المعرّف #:id).',
    'create_trip_first_driver' => 'أنشئ رحلة واحدة على الأقل أولاً. تُربط المصاريف بأحدث رحلة لك.',
    'driver_account_missing_link' => 'يجب ربط حسابك بسجل سائق. اطلب من المدير تعيين «سائق مرتبط» في ملف المستخدم.',
    'edit_blocked_maintenance' => 'هذا المصروف مرتبط بسجل صيانة. عدّل أو احذف من صفحة الصيانة.',
    'delete_blocked_maintenance' => 'هذا المصروف مرتبط بالصيانة. احذف سجل الصيانة بدلاً من ذلك.',
    'fields' => [
        'trip_id' => 'رقم الرحلة',
        'amount' => 'المبلغ',
        'type' => 'النوع',
        'description' => 'الوصف',
        'maintenance_id' => 'معرّف الصيانة',
        'office_rent_amount' => 'إيجار مكتب دور',
        'office_rent_receipt' => 'صورة وصل مكتب دور',
        'scale_rent_amount' => 'إيجار قبان',
        'scale_rent_receipt' => 'صورة وصل قبان',
        'fuel_invoice' => 'فاتورة الوقود (صورة)',
        'office_cost' => 'مصروف مكتب',
        'road_cost' => 'مصروف طريق',
        'border_cost' => 'مصروف عبور',
        'maintenance_cost' => 'مصروف صيانة',
        'fuel_cost' => 'مصروف مازوت',
        'notes' => 'ملاحظات',
    ],
    'types' => [
        'maintenance' => 'صيانة',
        'fuel' => 'وقود',
        'other' => 'أخرى',
    ],
];
