<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

/**
 * صفحات المعرض التعريفية والسياسات (ثابتة المحتوى).
 */
class PageController extends Controller
{
    public function about()
    {
        return view('pages.about', [
            'productCount' => Product::count(),
            'categoryCount' => Category::count(),
        ]);
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function shipping()
    {
        return view('pages.shipping');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }
}
