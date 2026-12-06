<?php

namespace App\Http\Controllers;

use App\Actions\UpdateProfileImage;
use App\Enums\EgyptGovernorate;
use App\Http\Requests\UpdateProfileImageRequest;
use App\Http\Requests\UpdateProfilePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', [
            'user' => $this->authenticatedUser($request),
            'governorates' => EgyptGovernorate::options(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $user->fill($request->safe()->only([
            'name',
            'email',
            'phone',
            'whatsapp_number',
            'address',
            'governorate',
            'bio',
        ]));
        $user->save();

        return redirect()
            ->to(route('profile').'#edit-info')
            ->with('status', __('ui.profile_updated'));
    }

    public function updatePassword(UpdateProfilePasswordRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $user->password = $request->validated('password');
        $user->remember_token = Str::random(60);
        $user->save();

        $request->session()->regenerate();
        Auth::login($user);

        return redirect()
            ->to(route('profile').'#change-password')
            ->with('status', __('ui.password_updated'));
    }

    public function updateAvatar(UpdateProfileImageRequest $request, UpdateProfileImage $action): RedirectResponse
    {
        $file = $request->validated($request->imageField());

        $action->updateAvatar($this->authenticatedUser($request), $file);

        return redirect()
            ->to(route('profile').'#overview')
            ->with('status', __('ui.avatar_updated'));
    }

    public function updateCover(UpdateProfileImageRequest $request, UpdateProfileImage $action): RedirectResponse
    {
        $file = $request->validated($request->imageField());

        $action->updateCover($this->authenticatedUser($request), $file);

        return redirect()
            ->to(route('profile').'#overview')
            ->with('status', __('ui.cover_updated'));
    }

    public function removeAvatar(Request $request, UpdateProfileImage $action): RedirectResponse
    {
        $action->removeAvatar($this->authenticatedUser($request));

        return redirect()
            ->to(route('profile').'#overview')
            ->with('status', __('ui.avatar_removed'));
    }

    public function removeCover(Request $request, UpdateProfileImage $action): RedirectResponse
    {
        $action->removeCover($this->authenticatedUser($request));

        return redirect()
            ->to(route('profile').'#overview')
            ->with('status', __('ui.cover_removed'));
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
