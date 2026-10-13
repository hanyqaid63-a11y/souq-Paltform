<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PostContactClick;

class PostContactClickPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function view(Admin $admin, PostContactClick $postContactClick): bool
    {
        return true;
    }
}
