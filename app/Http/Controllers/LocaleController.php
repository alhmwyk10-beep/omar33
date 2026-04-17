<?php
// =======================================
// اسم الملف: LocaleController.php
// الوصف: وحدة تحكم — LocaleController
// =======================================



namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    // دالة: تنفيذ الإجراء لمسار واحد
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, ['en', 'ar'], true)) {
            $request->session()->put('locale', $locale);
        }

        return back()->with('status', __('messages.updated'));
    }
}
