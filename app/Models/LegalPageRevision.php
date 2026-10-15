<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['legal_page_id', 'version', 'title', 'content', 'edited_by_admin_id'])]
class LegalPageRevision extends Model
{
    public const UPDATED_AT = null;

    public function legalPage(): BelongsTo
    {
        return $this->belongsTo(LegalPage::class);
    }

    public function editedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'edited_by_admin_id');
    }
}
