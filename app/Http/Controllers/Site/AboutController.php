<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\StructuredData;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        return view('site.about', [
            'schema' => StructuredData::graph(
                StructuredData::organization(),
                StructuredData::breadcrumbs([
                    __('Home') => localized_route('home'),
                    __('About') => localized_route('about'),
                ]),
            ),
        ]);
    }
}
