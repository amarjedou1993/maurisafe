<?php

namespace App\Support;

use App\Enums\DeliveryMode;
use App\Models\Course;
use App\Models\CourseSession;

/** schema.org JSON-LD for the public pages. */
class StructuredData
{
    public static function organization(): array
    {
        $contact = config('maurisafe.contact');

        return [
            '@type' => 'EducationalOrganization',
            '@id' => localized_route('home', [], 'en').'#organization',
            'name' => 'Maurisafe Training',
            'alternateName' => ['Maurisafe', 'موريسيف'],
            'url' => localized_route('home'),
            'logo' => asset('assets/img/maurisafe-logo.svg'),
            'email' => $contact['email'],
            'telephone' => $contact['phone_link'],
            'foundingDate' => $contact['founded'],
            'description' => __('Certified HSE training and consultancy for high-risk industries across Mauritania.'),
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Nouakchott',
                'postOfficeBoxNumber' => $contact['po_box'],
                'addressCountry' => $contact['country'],
            ],
            'areaServed' => ['@type' => 'Country', 'name' => 'Mauritania'],
            'sameAs' => [],
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => localized_route('home', [], 'en').'#website',
            'name' => __('Maurisafe'),
            'url' => localized_route('home'),
            'inLanguage' => app()->getLocale(),
            'publisher' => ['@id' => localized_route('home', [], 'en').'#organization'],
        ];
    }

    public static function course(Course $course): array
    {
        $t = $course->translation();
        $data = [
            '@type' => 'Course',
            'name' => $t->title,
            'description' => $t->meta_description ?: $t->summary,
            'url' => $course->url(),
            'inLanguage' => app()->getLocale(),
            'provider' => ['@id' => localized_route('home', [], 'en').'#organization'],
        ];

        if ($course->imageUrl()) {
            $data['image'] = $course->imageUrl();
        }
        if ($t->certification) {
            $data['educationalCredentialAwarded'] = $t->certification;
        }
        if ($t->practical_skills) {
            $data['teaches'] = $t->practical_skills;
        }

        $sessions = $course->relationLoaded('upcomingSessions') ? $course->upcomingSessions : collect();
        $data['hasCourseInstance'] = $sessions->map(fn (CourseSession $s) => array_filter([
            '@type' => 'CourseInstance',
            'courseMode' => $s->delivery_mode === DeliveryMode::Online ? 'Online' : 'Onsite',
            'startDate' => $s->starts_on->toDateString(),
            'endDate' => ($s->ends_on ?? $s->starts_on)->toDateString(),
            'inLanguage' => $s->language->value,
            'location' => [
                '@type' => 'Place',
                'name' => $s->location ?: 'Maurisafe Training',
                'address' => ['@type' => 'PostalAddress', 'addressLocality' => $s->city ?: 'Nouakchott', 'addressCountry' => 'MR'],
            ],
            'offers' => $s->fee_amount !== null ? [
                '@type' => 'Offer',
                'price' => (string) $s->fee_amount,
                'priceCurrency' => $s->currency,
                'category' => 'Paid',
                'url' => localized_route('reserve', ['session' => $s->id]),
            ] : null,
        ]))->values()->all();

        if ($data['hasCourseInstance'] === []) {
            unset($data['hasCourseInstance']);
        }

        return $data;
    }

    /** @param array<string, string> $crumbs label => url */
    public static function breadcrumbs(array $crumbs): array
    {
        $i = 0;

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->map(fn ($url, $name) => [
                '@type' => 'ListItem',
                'position' => ++$i,
                'name' => $name,
                'item' => $url,
            ])->values()->all(),
        ];
    }

    /** Wrap several nodes in one @graph document. */
    public static function graph(array ...$nodes): array
    {
        return ['@context' => 'https://schema.org', '@graph' => $nodes];
    }
}
