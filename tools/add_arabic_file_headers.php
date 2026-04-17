<?php

/**
 * تضيف ترويسة عربية بعد <?php إن لم تكن موجودة (app، routes، migrations).
 */
$root = dirname(__DIR__);
$paths = [
    $root.DIRECTORY_SEPARATOR.'app',
    $root.DIRECTORY_SEPARATOR.'routes',
    $root.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations',
];

$headerMarker = '// اسم الملف:';

$describe = static function (string $rel): string {
    $base = basename($rel, '.php');
    if (str_contains($rel, 'migrations')) {
        return 'هجرة قاعدة البيانات — '.$base;
    }
    if (str_contains($rel, 'Policies')) {
        return 'سياسة صلاحيات النموذج — '.$base;
    }
    if (str_contains($rel, 'Middleware')) {
        return 'وسيط HTTP — '.$base;
    }
    if (str_contains($rel, 'Controllers')) {
        return 'وحدة تحكم — '.$base;
    }
    if (str_contains($rel, 'Models')) {
        return 'نموذج Eloquent — '.$base;
    }
    if (str_contains($rel, 'Requests')) {
        return 'طلب تحقق من المدخلات — '.$base;
    }
    if (str_contains($rel, 'Support')) {
        return 'أدوات مساندة — '.$base;
    }
    if (str_contains($rel, 'Providers')) {
        return 'موفّر خدمة Laravel — '.$base;
    }
    if (str_contains($rel, 'Contracts')) {
        return 'عقد واجهة — '.$base;
    }
    if (str_contains($rel, 'Concerns')) {
        return 'سلوك قابل لإعادة الاستخدام — '.$base;
    }
    if (str_contains($rel, 'Console')) {
        return 'أمر Artisan — '.$base;
    }
    if (str_contains($rel, 'routes')) {
        return 'تعريف المسارات — '.$base;
    }

    return 'ملف تطبيق — '.$base;
};

foreach ($paths as $dir) {
    if (! is_dir($dir)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $f) {
        if (! $f->isFile() || $f->getExtension() !== 'php') {
            continue;
        }
        $file = $f->getPathname();
        $content = file_get_contents($file);
        if ($content === false || str_contains($content, $headerMarker)) {
            continue;
        }
        $rel = str_replace($root.DIRECTORY_SEPARATOR, '', $file);
        $rel = str_replace('\\', '/', $rel);
        $basename = basename($file);
        $desc = $describe($rel);
        $block = "\n// =======================================\n// اسم الملف: {$basename}\n// الوصف: {$desc}\n// =======================================\n\n";

        if (str_starts_with($content, '<?php')) {
            $content = preg_replace('/^<\?php/', '<?php'.$block, $content, 1);
        } else {
            continue;
        }

        file_put_contents($file, $content);
    }
}

echo "Done.\n";
