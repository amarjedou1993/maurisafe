<?php

namespace Tests\Feature\Site;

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
}
