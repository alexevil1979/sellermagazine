<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PageController extends Controller
{
    public function howToBuy(string $locale): View
    {
        return view('store.pages.how-to-buy');
    }

    public function faq(string $locale): View
    {
        return view('store.pages.faq');
    }

    public function privacy(string $locale): View
    {
        return view('store.pages.legal', [
            'pageTitle' => __('store.legal.privacy_title'),
            'pageBody' => __('store.legal.privacy_body'),
        ]);
    }

    public function terms(string $locale): View
    {
        return view('store.pages.legal', [
            'pageTitle' => __('store.legal.terms_title'),
            'pageBody' => __('store.legal.terms_body'),
        ]);
    }

    public function refunds(string $locale): View
    {
        return view('store.pages.legal', [
            'pageTitle' => __('store.legal.refunds_title'),
            'pageBody' => __('store.legal.refunds_body'),
        ]);
    }
}
