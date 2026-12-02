<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Response;

/** sitemap.xml: every public page in every language, with hreflang links. */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $locales = array_keys(config('maurisafe.locales'));
        $pages = [];

        $add = function (string $name, array $params, ?string $lastmod, string $priority) use (&$pages, $locales) {
            $urls = collect($locales)->mapWithKeys(fn ($l) => [$l => localized_route($name, $params, $l)])->all();
            foreach ($urls as $url) {
                $pages[] = ['loc' => $url, 'alternates' => $urls, 'lastmod' => $lastmod, 'priority' => $priority];
            }
        };

        $latest = Course::published()->max('updated_at');
        $add('home', [], $latest ? substr((string) $latest, 0, 10) : null, '1.0');
        $add('courses.index', [], $latest ? substr((string) $latest, 0, 10) : null, '0.9');
        foreach (Course::published()->ordered()->get() as $course) {
            $add('courses.show', ['course' => $course->slug], $course->updated_at?->toDateString(), '0.8');
        }
        $add('reserve', [], null, '0.6');
        $add('contact', [], null, '0.5');

        return response()
            ->view('site.sitemap', ['pages' => $pages], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
