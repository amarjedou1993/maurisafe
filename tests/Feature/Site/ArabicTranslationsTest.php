<?php

namespace Tests\Feature\Site;

use App\Support\AuditAction;
use Tests\TestCase;

/** Every English string on the public site has an Arabic translation. */
class ArabicTranslationsTest extends TestCase
{
    public function test_public_site_strings_are_translated(): void
    {
        $ar = json_decode(file_get_contents(lang_path('ar.json')), true);
        $files = array_merge(
            glob(resource_path('views/site/*.blade.php')),
            glob(resource_path('views/site/*/*.blade.php')),
            glob(resource_path('views/errors/*.blade.php')),
            [resource_path('views/layouts/site.blade.php')],
            glob(app_path('Enums/*.php')),
            glob(app_path('Http/Controllers/Site/*.php')),
        );

        $missing = [];
        foreach ($files as $file) {
            preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $m);
            foreach ($m[1] as $key) {
                $key = stripslashes($key);
                if (! isset($ar[$key])) {
                    $missing[] = $key.'  ('.basename($file).')';
                }
            }
        }

        $this->assertSame([], $missing, 'Add these to lang/ar.json');
    }

    /** Every English string in the back office and reviewer portal has an Arabic translation. */
    public function test_back_office_strings_are_translated(): void
    {
        $ar = json_decode(file_get_contents(lang_path('ar.json')), true);
        $files = array_merge(
            glob(resource_path('views/admin/*.blade.php')),
            glob(resource_path('views/admin/*/*.blade.php')),
            glob(resource_path('views/review/*.blade.php')),
            glob(resource_path('views/review/*/*.blade.php')),
            glob(resource_path('views/account/*.blade.php')),
            [
                resource_path('views/layouts/app.blade.php'),
                resource_path('views/partials/toasts.blade.php'),
                resource_path('views/partials/command-palette.blade.php'),
            ],
            glob(app_path('Http/Controllers/Admin/*.php')),
            glob(app_path('Http/Controllers/Review/*.php')),
            // Staff sign-in, and the emails it sends.
            glob(resource_path('views/auth/*.blade.php')),
            [resource_path('views/layouts/auth.blade.php'), resource_path('views/mail/login-code.blade.php')],
            glob(app_path('Http/Controllers/Auth/*.php')),
            glob(app_path('Notifications/*.php')),
        );

        $missing = [];
        foreach ($files as $file) {
            preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $m);
            foreach ($m[1] as $key) {
                $key = stripslashes($key);
                if (! isset($ar[$key])) {
                    $missing[] = $key.'  ('.basename($file).')';
                }
            }
        }

        // Audit action labels are looked up by key, so check the whole list.
        $map = (new \ReflectionClass(AuditAction::class))->getConstant('MAP');
        foreach ($map as [$label]) {
            if (! isset($ar[$label])) {
                $missing[] = $label.'  (AuditAction)';
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Add these to lang/ar.json');
    }
}
