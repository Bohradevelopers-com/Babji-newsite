<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Support\HomepageContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Stores the current (Figma) homepage content in site_settings so every value shows up in
 * the admin. Bundled images are copied to the public disk so FileUpload fields can preview them.
 * Safe to re-run: existing rows are left alone unless --force style overwrite is wanted
 * (set HOMEPAGE_SEED_OVERWRITE=1).
 */
class HomepageContentSeeder extends Seeder
{
    public function run(): void
    {
        $overwrite = (bool) env('HOMEPAGE_SEED_OVERWRITE', false);
        $defaults = HomepageContent::defaults();

        foreach (HomepageContent::SECTIONS as $key) {
            $value = $defaults[$key];
            if ($key === 'testimonials') {
                unset($value['items']);
            }
            $value = $this->copyImages($value);

            $row = SiteSetting::firstOrNew(['key' => $key]);
            if ($row->exists && ! $overwrite) {
                continue;
            }
            $row->value = $value;
            $row->save();
        }

        if (Testimonial::count() === 0) {
            foreach ($defaults['testimonials']['items'] as $i => $t) {
                Testimonial::create([
                    'name' => $t['name'],
                    'role' => $t['role'],
                    'avatar' => $this->copyImages($t['avatar']),
                    'quote' => $t['quote'],
                    'stars' => $t['stars'],
                    'highlight' => $t['highlight'],
                    'is_active' => true,
                    'sort' => $i + 1,
                ]);
            }
        }

        HomepageContent::flush();
    }

    /** images/foo.png (public/) -> homepage/foo.png on the public disk. */
    private function copyImages(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->copyImages($v), $value);
        }
        if (is_string($value) && str_starts_with($value, 'images/') && is_file(public_path($value))) {
            $target = 'homepage/'.substr($value, 7);
            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents(public_path($value)));
            }

            return $target;
        }

        return $value;
    }
}
