<?php

namespace Database\Seeders;

use App\Models\LegalPage;
use App\Support\LegalPageSanitizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class LegalPageSeeder extends Seeder
{
    public function run(LegalPageSanitizer $sanitizer): void
    {
        foreach ([
            'terms' => ['title' => 'الشروط والأحكام', 'file' => 'terms-default-ar.html'],
            'privacy' => ['title' => 'سياسة الخصوصية', 'file' => 'privacy-default-ar.html'],
        ] as $slug => $defaults) {
            $content = $sanitizer->sanitize(File::get(base_path('docs/legal/'.$defaults['file'])));

            LegalPage::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $defaults['title'],
                    'content' => $content,
                    'version' => 1,
                    'is_published' => false,
                ],
            );
        }
    }
}
