<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\LegalPage;

class LegalPagePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function view(Admin $admin, LegalPage $legalPage): bool
    {
        return true;
    }

    public function update(Admin $admin, LegalPage $legalPage): bool
    {
        return true;
    }

    public function create(Admin $admin): bool
    {
        return false;
    }

    public function delete(Admin $admin, LegalPage $legalPage): bool
    {
        return false;
    }
}
