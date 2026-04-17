<?php

/**
 * تعليقات عربية فوق دوال الموارد في التحكم والوسيط والطلبات والدعم فقط.
 */
$root = dirname(__DIR__).'/app';

$verbs = [
    '__construct' => 'تهيئة الوسيط أو الصلاحيات',
    'index' => 'عرض القائمة مع البحث والترتيب والصفحات',
    'show' => 'عرض تفاصيل سجل واحد',
    'create' => 'عرض نموذج الإنشاء',
    'store' => 'التحقق من المدخلات وحفظ السجل الجديد',
    'edit' => 'عرض نموذج التعديل',
    'update' => 'التحقق من المدخلات وتحديث السجل',
    'destroy' => 'حذف السجل',
    'trash' => 'عرض السجلات المحذوفة مؤقتاً',
    'restore' => 'استعادة سجل من سلة المحذوفات',
    'forceDelete' => 'حذف نهائي من قاعدة البيانات',
    'handle' => 'معالجة الطلب كوسيط',
    'share' => 'مشاركة بيانات مع Inertia',
    'rules' => 'قواعد التحقق من الحقول',
    'authorize' => 'التحقق من صلاحية التنفيذ',
    'boot' => 'تسجيل السلوك عند تشغيل النموذج',
    'register' => 'تسجيل الخدمات أو الربط',
    'render' => 'إرجاع استجابة العرض',
    '__invoke' => 'تنفيذ الإجراء لمسار واحد',
    'viewAny' => 'سياسة الوصول: عرض القائمة',
    'view' => 'سياسة الوصول: عرض سجل',
    'delete' => 'سياسة الوصول: الحذف أو حذف المورد',
    'casts' => 'تحويل أنواع الحقول تلقائياً',
];

function shouldProcess(string $path): bool
{
    foreach ([
        'Http/Controllers',
        'Http/Middleware',
        'Http/Requests',
        'Support',
        'Http/Controllers/Concerns',
        'Console/Commands',
        'Models',
        'Policies',
        'Providers',
        'Contracts',
    ] as $needle) {
        if (str_contains($path, str_replace('/', DIRECTORY_SEPARATOR, $needle))) {
            return true;
        }
    }

    return false;
}

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($it as $f) {
    if (! $f->isFile() || $f->getExtension() !== 'php') {
        continue;
    }
    $path = $f->getPathname();
    if (! shouldProcess($path)) {
        continue;
    }
    $lines = file($path);
    if ($lines === false) {
        continue;
    }
    $out = [];
    $n = count($lines);
    for ($i = 0; $i < $n; $i++) {
        $line = $lines[$i];
        if (preg_match('/^(\s+)(public|protected|private)\s+function\s+(\w+)\s*\(/', $line, $m)) {
            $indent = $m[1];
            $method = $m[3];
            $prev = $i > 0 ? trim($lines[$i - 1]) : '';
            $already = str_starts_with($prev, '//') || str_starts_with($prev, '/**') || str_starts_with($prev, '*');
            if (! $already) {
                $desc = $verbs[$method] ?? ('تنفيذ '.$method);
                $out[] = $indent.'// دالة: '.$desc."\n";
            }
        }
        $out[] = $line;
    }
    file_put_contents($path, implode('', $out));
}

echo "Method comments done.\n";
