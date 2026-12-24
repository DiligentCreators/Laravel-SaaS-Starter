<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    /**
     * Show the privacy policy page.
     */
    public function privacy(): Response
    {
        return Inertia::render('privacy');
    }

    /**
     * Show the terms of service page.
     */
    public function terms(): Response
    {
        return Inertia::render('terms');
    }

    /**
     * Show the public contact form.
     */
    public function contact(): Response
    {
        return Inertia::render('contact');
    }
}
