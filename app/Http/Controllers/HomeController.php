<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home.index', [
            'siteName'        => Setting::get('site_name', 'Douyin Downloader'),
            'siteDescription' => Setting::get('site_description'),
        ]);
    }
}