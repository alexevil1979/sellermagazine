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
            'pageType' => 'privacy',
            'pageTitle' => __('store.legal.privacy_title'),
            'pageBody' => __('store.legal.privacy_body'),
            'sections' => (array) __('store.legal.privacy_sections'),
            'lastUpdated' => date('Y-m-d'),
        ]);
    }

    public function terms(string $locale): View
    {
        return view('store.pages.legal', [
            'pageType' => 'terms',
            'pageTitle' => __('store.legal.terms_title'),
            'pageBody' => __('store.legal.terms_body'),
            'sections' => (array) __('store.legal.terms_sections'),
            'lastUpdated' => date('Y-m-d'),
        ]);
    }

    public function refunds(string $locale): View
    {
        return view('store.pages.legal', [
            'pageType' => 'refunds',
            'pageTitle' => __('store.legal.refunds_title'),
            'pageBody' => __('store.legal.refunds_body'),
            'sections' => (array) __('store.legal.refunds_sections'),
            'lastUpdated' => date('Y-m-d'),
        ]);
    }
}
