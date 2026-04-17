<?php
// =======================================
// اسم الملف: ReportController.php
// الوصف: وحدة تحكم — ReportController
// =======================================



namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(): Response
    {
        return Inertia::render('Reports/Index');
    }
}
