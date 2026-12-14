<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Accreditation;
use App\Enums\CourseStatus;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseTranslation;
use App\Support\Audit;
use App\Support\CourseImage;
use App\Support\ListView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Courses: what the public course pages show. Text is kept per language
 * (English and Arabic side by side); a course appears on the site once published.
 * Courses are archived, never deleted, so old requests keep their link.
 */
class CourseController extends Controller
{
    /** Text fields kept per language, with their maximum length. */
    private const TEXT = [
        'title' => 255, 'summary' => 500, 'overview' => 10000, 'target_audience' => 3000,
        'duration_text' => 255, 'certification' => 255, 'awarding_body' => 255, 'assessment' => 255,
        'delivery_options' => 255, 'cta_label' => 80, 'meta_title' => 255, 'meta_description' => 320,
    ];

    /** List fields kept per language, typed one item per line. */
    private const LISTS = ['objectives', 'practical_skills'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([CourseStatus::Published->value, CourseStatus::Draft->value])],
            'category' => ['nullable', Rule::in(array_keys(Course::CATEGORIES))],
            'accreditation' => ['nullable', Rule::enum(Accreditation::class)],
        ]);

        $list = ListView::from($request, [
            'position' => fn ($q, $dir) => $q->orderByRaw("case status when 'published' then 0 else 1 end ".$dir)->orderBy('sort_order', $dir),
            'title' => fn ($q, $dir) => $q->orderBy(CourseTranslation::select('title')->whereColumn('course_id', 'courses.id')
                ->where('locale', app()->getLocale())->limit(1), $dir),
            'status' => 'status',
            'next' => fn ($q, $dir) => $q->orderByRaw('next_session_on is null')->orderBy('next_session_on', $dir),
            'updated' => 'updated_at',
        ], 'position');

        // Archived courses live on the Archive page, not here.
        $base = fn () => Course::query()
            ->where('status', '!=', CourseStatus::Archived)
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($filters['accreditation'] ?? null, fn ($q, $a) => $q->where('accreditation', $a))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('slug', 'like', $like)
                    ->orWhereHas('translations', fn ($t) => $t->where('title', 'like', $like)));
            });

        $courses = $list->paginate($base()
            ->with(['translations'])
            ->withCount(['sessions as upcoming_count' => fn ($q) => $q->where('status', SessionStatus::Scheduled)->whereDate('starts_on', '>=', today())])
            ->withMin(['sessions as next_session_on' => fn ($q) => $q->where('status', SessionStatus::Scheduled)->whereDate('starts_on', '>=', today())], 'starts_on')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status)));

        $counts = $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.courses.index', [
            'courses' => $courses,
            'list' => $list,
            'filters' => $filters,
            'counts' => [
                '' => $counts->sum(),
                'published' => (int) ($counts['published'] ?? 0),
                'draft' => (int) ($counts['draft'] ?? 0),
            ],
            'archived' => Course::where('status', CourseStatus::Archived)->count(),
        ]);
    }

    public function create(): View
    {
        $course = new Course([
            'status' => CourseStatus::Draft,
            'duration_days' => 1,
            'sort_order' => ((int) Course::max('sort_order')) + 10,
        ]);

        return view('admin.courses.create', ['course' => $course, 'en' => new CourseTranslation, 'ar' => new CourseTranslation]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $texts, $image] = $this->validated($request);

        $course = DB::transaction(function () use ($data, $texts, $request) {
            $course = Course::create($data + [
                'status' => CourseStatus::Draft,
                'created_by' => $request->user()->getKey(),
                'updated_by' => $request->user()->getKey(),
            ]);
            $this->saveTexts($course, $texts);

            return $course;
        });

        if ($image) {
            $course->forceFill(CourseImage::store($course, $image))->save();
        }

        Audit::record('course.created', $course, [], ['slug' => $course->slug, 'title' => $texts['en']['title']]);

        if ($request->input('intent') === 'publish') {
            return $this->publish($request, $course);
        }

        return redirect()->route('admin.courses.edit', $course)
            ->with('status', __('“:title” saved as a draft. It is not on the public site yet.', ['title' => $texts['en']['title']]));
    }

    public function edit(Course $course): View
    {
        $course->load('translations');

        $sessions = $course->sessions()
            ->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', 'declined')], 'participants')
            ->where('status', '!=', SessionStatus::Cancelled)
            ->whereDate('starts_on', '>=', today())
            ->orderBy('starts_on')
            ->limit(5)
            ->get();

        // Dates already held stay reachable from the course, to edit them or add trainees.
        $pastSessions = $course->sessions()
            ->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', 'declined')], 'participants')
            ->where('status', '!=', SessionStatus::Cancelled)
            ->whereNull('archived_at')
            ->whereDate('starts_on', '<', today())
            ->orderByDesc('starts_on')
            ->limit(5)
            ->get();

        $history = AuditLog::with('user')
            ->where('auditable_type', $course->getMorphClass())
            ->where('auditable_id', $course->getKey())
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.courses.edit', [
            'course' => $course,
            'en' => $course->translations->firstWhere('locale', 'en') ?? new CourseTranslation,
            'ar' => $course->translations->firstWhere('locale', 'ar') ?? new CourseTranslation,
            'sessions' => $sessions,
            'pastSessions' => $pastSessions,
            'history' => $history,
            'missing' => $this->missingForPublishing($course),
            'requestCount' => $course->registrations()->count(),
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        [$data, $texts, $image] = $this->validated($request, $course);
        $course->load('translations');

        $before = $this->snapshot($course);
        $oldImage = $course->image_path;

        DB::transaction(function () use ($course, $data, $texts, $request) {
            $course->fill($data + ['updated_by' => $request->user()->getKey()])->save();
            $this->saveTexts($course, $texts);
        });

        if ($image) {
            $course->forceFill(CourseImage::store($course, $image))->save();
            CourseImage::delete($oldImage);
        } elseif ($request->boolean('remove_image') && $oldImage) {
            $course->forceFill(['image_path' => null, 'image_width' => null, 'image_height' => null])->save();
            CourseImage::delete($oldImage);
        }

        $after = $this->snapshot($course->refresh()->load('translations'));
        [$old, $new] = $this->diff($before, $after);
        if ($oldImage !== $course->image_path) {
            $old['photo'] = $oldImage ? __('yes') : __('none');
            $new['photo'] = $course->image_path ? ($oldImage ? __('replaced') : __('added')) : __('removed');
        }

        if ($new !== []) {
            Audit::record('course.updated', $course, $old, $new);
        }

        if ($request->input('intent') === 'publish' && $course->status !== CourseStatus::Published) {
            return $this->publish($request, $course);
        }

        $message = $new === [] ? __('Nothing to change.')
            : ($course->isLive() ? __('Saved. The public page shows the changes now.') : __('Changes saved.'));

        return redirect()->route('admin.courses.edit', $course)->with('status', $message);
    }

    public function publish(Request $request, Course $course): RedirectResponse
    {
        if ($missing = $this->missingForPublishing($course->load('translations'))) {
            return redirect()->route('admin.courses.edit', $course)
                ->withErrors(['publish' => __('Add the missing text before publishing: :list.', ['list' => implode(', ', $missing)])]);
        }

        $old = $course->status->value;
        $course->forceFill([
            'status' => CourseStatus::Published,
            'published_at' => $course->published_at && $course->published_at->isPast() ? $course->published_at : now(),
            'updated_by' => $request->user()->getKey(),
        ])->save();
        Audit::record('course.published', $course, ['status' => $old], ['status' => 'published']);

        return redirect()->route('admin.courses.edit', $course)
            ->with('status', __('“:title” is live on the public site, in English and Arabic.', ['title' => $course->translation('en')->title]));
    }

    public function unpublish(Request $request, Course $course): RedirectResponse
    {
        return $this->moveTo($request, $course, CourseStatus::Draft, 'course.unpublished',
            __('“:title” is back to draft and no longer on the public site.', ['title' => $course->translation('en')->title]));
    }

    public function archive(Request $request, Course $course): RedirectResponse
    {
        return $this->moveTo($request, $course, CourseStatus::Archived, 'course.archived',
            __('“:title” is archived. Its history and requests are kept.', ['title' => $course->translation('en')->title]));
    }

    public function restore(Request $request, Course $course): RedirectResponse
    {
        return $this->moveTo($request, $course, CourseStatus::Draft, 'course.restored',
            __('“:title” is back as a draft. Publish it when it is ready.', ['title' => $course->translation('en')->title]));
    }

    private function moveTo(Request $request, Course $course, CourseStatus $status, string $action, string $message): RedirectResponse
    {
        $old = $course->status;
        if ($old !== $status) {
            $course->forceFill([
                'status' => $status,
                'archived_at' => $status === CourseStatus::Archived ? now() : null,
                'updated_by' => $request->user()->getKey(),
            ])->save();
            Audit::record($action, $course, ['status' => $old->value], ['status' => $status->value]);
        }

        if ($request->input('back') === 'archive') {
            return redirect()->route('admin.archive.index', ['type' => 'courses'])->with('status', $message);
        }

        return redirect()->route('admin.courses.edit', $course)->with('status', $message);
    }

    /**
     * Delete an archived course for good (from the Archive page). Only possible
     * while no request points at it, so the inbox never loses its history.
     */
    public function destroy(Course $course): RedirectResponse
    {
        if ($course->status !== CourseStatus::Archived) {
            return back()->withErrors(['action' => __('Archive the course first. Only archived courses can be deleted.')]);
        }
        if ($course->registrations()->exists()) {
            return back()->withErrors(['action' => __('This course has requests, so it cannot be deleted. It stays in the archive: the requests keep their link.')]);
        }

        $title = $course->translation('en')->title;
        DB::transaction(function () use ($course) {
            $course->sessions()->get()->each->delete();
            $course->delete();
        });
        Audit::record('course.deleted', $course, ['slug' => $course->slug, 'title' => $title]);

        return redirect()->route('admin.archive.index', ['type' => 'courses'])
            ->with('status', __('“:title” is deleted.', ['title' => $title]));
    }

    /**
     * What still has to be written before the course can go public.
     *
     * @return list<string>
     */
    private function missingForPublishing(Course $course): array
    {
        $missing = [];
        $labels = [
            'en' => [__('English title'), __('English summary')],
            'ar' => [__('Arabic title'), __('Arabic summary')],
        ];
        foreach ($labels as $locale => [$title, $summary]) {
            $t = $course->translations->firstWhere('locale', $locale);
            if (! filled($t?->title)) {
                $missing[] = $title;
            }
            if (! filled($t?->summary)) {
                $missing[] = $summary;
            }
        }

        return $missing;
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, array<string, mixed>>, 2: ?UploadedFile}
     */
    private function validated(Request $request, ?Course $course = null): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('t.en.title')))]);

        $rules = [
            'slug' => ['required', 'string', 'max:120', 'alpha_dash:ascii', Rule::unique('courses', 'slug')->ignore($course)],
            'category' => ['nullable', Rule::in(array_keys(Course::CATEGORIES))],
            'accreditation' => ['nullable', Rule::enum(Accreditation::class)],
            'duration_days' => ['nullable', 'numeric', 'min:0.5', 'max:60', 'multiple_of:0.5'],
            'duration_hours' => ['nullable', 'integer', 'min:1', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'is_featured' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.CourseImage::MAX_KB, 'dimensions:min_width='.CourseImage::MIN_WIDTH],
            'remove_image' => ['boolean'],
            'modules' => ['array', 'max:20'],
            'modules.*.en.title' => ['nullable', 'string', 'max:160'],
            'modules.*.en.description' => ['nullable', 'string', 'max:600'],
            'modules.*.ar.title' => ['nullable', 'string', 'max:160'],
            'modules.*.ar.description' => ['nullable', 'string', 'max:600'],
        ];
        foreach (['en', 'ar'] as $locale) {
            foreach (self::TEXT as $field => $max) {
                $rules["t.{$locale}.{$field}"] = ['nullable', 'string', 'max:'.$max];
            }
            foreach (self::LISTS as $field) {
                $rules["t.{$locale}.{$field}"] = ['nullable', 'string', 'max:6000'];
            }
        }
        $rules['t.en.title'] = ['required', 'string', 'max:255'];

        $names = ['slug' => __('web address'), 'image' => __('photo'), 't.en.title' => __('English title')];
        foreach (self::TEXT + array_flip(self::LISTS) as $field => $_) {
            $names["t.ar.{$field}"] = __('Arabic text');
        }

        $valid = $request->validate($rules, [
            'image.dimensions' => __('The photo must be at least :px pixels wide, so it stays sharp on large screens.', ['px' => CourseImage::MIN_WIDTH]),
            'image.max' => __('The photo must be smaller than :mb MB.', ['mb' => CourseImage::MAX_KB / 1024]),
        ], $names);

        $data = Arr::only($valid, ['slug', 'category', 'accreditation', 'duration_days', 'duration_hours']);
        $data['sort_order'] = (int) ($valid['sort_order'] ?? 0);
        $data['is_featured'] = $request->boolean('is_featured');

        // Course highlights: English and Arabic are typed side by side, one pair per row.
        $modules = ['en' => [], 'ar' => []];
        foreach ($valid['modules'] ?? [] as $row) {
            foreach (['en', 'ar'] as $locale) {
                $title = trim((string) ($row[$locale]['title'] ?? ''));
                $description = trim((string) ($row[$locale]['description'] ?? ''));
                if ($title !== '' || $description !== '') {
                    $modules[$locale][] = ['title' => $title, 'description' => $description];
                }
            }
        }

        $texts = [];
        foreach (['en', 'ar'] as $locale) {
            $in = $valid['t'][$locale] ?? [];
            $row = [];
            foreach (array_keys(self::TEXT) as $field) {
                $value = isset($in[$field]) ? trim(str_replace("\r\n", "\n", $in[$field])) : '';
                $row[$field] = $value === '' ? null : $value;
            }
            foreach (self::LISTS as $field) {
                $items = array_values(array_filter(array_map(
                    fn ($line) => trim(preg_replace('/^\s*[-•*]\s*/u', '', $line)),
                    preg_split('/\R/u', (string) ($in[$field] ?? '')),
                ), fn ($line) => $line !== ''));
                $row[$field] = $items ?: null;
            }
            $row['modules'] = $modules[$locale] ?: null;
            $texts[$locale] = $row;
        }

        return [$data, $texts, $request->file('image')];
    }

    /** Writes the English and Arabic rows. Arabic is skipped while it is completely empty. */
    private function saveTexts(Course $course, array $texts): void
    {
        foreach ($texts as $locale => $row) {
            $empty = collect($row)->filter(fn ($v) => filled($v))->isEmpty();
            $existing = $course->translations()->where('locale', $locale)->first();

            if ($empty && $locale !== 'en') {
                $existing?->delete();

                continue;
            }

            if ($empty) {
                continue;
            }

            // The column needs a value: an empty title means "not written yet" (and blocks publishing).
            $row['title'] ??= '';

            $course->translations()->updateOrCreate(['locale' => $locale], $row);
        }
    }

    /** Flat view of everything editable, for the audit diff. */
    private function snapshot(Course $course): array
    {
        $out = [
            'slug' => $course->slug,
            'category' => $course->category,
            'accreditation' => $course->accreditation?->value,
            'duration_days' => $course->duration_days,
            'duration_hours' => $course->duration_hours,
            'sort_order' => $course->sort_order,
            'is_featured' => (bool) $course->is_featured,
        ];
        foreach ($course->translations as $t) {
            foreach (array_merge(array_keys(self::TEXT), self::LISTS, ['modules']) as $field) {
                $out[$t->locale.'.'.$field] = $t->{$field};
            }
        }

        return $out;
    }

    /**
     * Short fields keep old and new values; long text only names what changed.
     *
     * @return array{0: array, 1: array}
     */
    private function diff(array $before, array $after): array
    {
        $old = $new = $changedText = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
            $a = $before[$key] ?? null;
            $b = $after[$key] ?? null;
            if ($a == $b) {
                continue;
            }
            $short = ! str_contains($key, '.') || in_array(Str::after($key, '.'), ['title', 'cta_label'], true);
            if ($short && ! is_array($a) && ! is_array($b)) {
                $old[$key] = $a;
                $new[$key] = $b;
            } else {
                $changedText[] = $key;
            }
        }
        if ($changedText) {
            $new['text'] = $changedText;
        }

        return [$old, $new];
    }
}
