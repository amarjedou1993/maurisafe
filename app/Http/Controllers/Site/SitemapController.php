<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Response;
use XMLWriter;

/**
 * sitemap.xml: every public page in every language, with hreflang links.
 *
 * Written with XMLWriter rather than a Blade view: a template that starts with
 * "<?xml" breaks on PHP setups where short_open_tag is on (as on some XAMPP
 * and shared-hosting installs), because PHP reads "<?" as the start of code.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');

        foreach ($this->pages() as $page) {
            $xml->startElement('url');
            $xml->writeElement('loc', $page['loc']);
            foreach ($page['alternates'] + ['x-default' => $page['alternates']['en']] as $lang => $href) {
                $xml->startElement('xhtml:link');
                $xml->writeAttribute('rel', 'alternate');
                $xml->writeAttribute('hreflang', $lang);
                $xml->writeAttribute('href', $href);
                $xml->endElement();
            }
            if ($page['lastmod']) {
                $xml->writeElement('lastmod', $page['lastmod']);
            }
            $xml->writeElement('priority', $page['priority']);
            $xml->endElement();
        }

        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** @return list<array{loc: string, alternates: array<string, string>, lastmod: ?string, priority: string}> */
    private function pages(): array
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
        $latest = $latest ? substr((string) $latest, 0, 10) : null;

        $add('home', [], $latest, '1.0');
        $add('courses.index', [], $latest, '0.9');
        $add('about', [], null, '0.7');
        foreach (Course::published()->ordered()->get() as $course) {
            $add('courses.show', ['course' => $course->slug], $course->updated_at?->toDateString(), '0.8');
        }
        $add('reserve', [], null, '0.6');
        $add('contact', [], null, '0.5');

        return $pages;
    }
}
