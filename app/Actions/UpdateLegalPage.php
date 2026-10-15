<?php

namespace App\Actions;

use App\Models\Admin;
use App\Models\LegalPage;
use App\Support\LegalPages;
use App\Support\LegalPageSanitizer;
use Illuminate\Support\Facades\DB;

class UpdateLegalPage
{
    public function __construct(
        private readonly LegalPageSanitizer $sanitizer,
        private readonly LegalPages $legalPages,
    ) {}

    /**
     * @param  array{title: string, slug: string, content: string, is_published: bool}  $data
     */
    public function handle(LegalPage $legalPage, array $data, Admin $admin): LegalPage
    {
        $updatedPage = DB::transaction(function () use ($legalPage, $data, $admin): LegalPage {
            $page = LegalPage::query()->lockForUpdate()->findOrFail($legalPage->getKey());
            $title = $data['title'];
            $content = $this->sanitizer->sanitize($data['content']);
            $contentChanged = $page->title !== $title || $page->content !== $content;
            $isPublished = (bool) $data['is_published'];

            $page->fill([
                'title' => $title,
                'content' => $content,
                'version' => $contentChanged ? $page->version + 1 : $page->version,
                'is_published' => $isPublished,
                'published_at' => $isPublished
                    ? ($page->is_published && $page->published_at ? $page->published_at : now())
                    : null,
                'updated_by_admin_id' => $admin->getKey(),
            ]);
            $page->save();

            if ($contentChanged) {
                $page->revisions()->create([
                    'version' => $page->version,
                    'title' => $page->title,
                    'content' => $page->content,
                    'edited_by_admin_id' => $admin->getKey(),
                ]);
            }

            return $page->refresh();
        });

        $this->legalPages->forget($updatedPage->slug);

        return $updatedPage;
    }
}
