<?php

namespace App\Http\Controllers;

use App\Models\PlatformAdvertisement;
use App\Support\EgyptianMobileNumber;
use Illuminate\Http\RedirectResponse;

class PlatformAdvertisementContactController extends Controller
{
    public function store(PlatformAdvertisement $platformAdvertisement): RedirectResponse
    {
        abort_unless(
            $platformAdvertisement->is_active
                && filled($platformAdvertisement->image_path)
                && filled($platformAdvertisement->alt_text),
            404,
        );

        $whatsappNumber = $platformAdvertisement->whatsapp_number;

        abort_unless(
            is_string($whatsappNumber)
                && preg_match(EgyptianMobileNumber::validationPattern(), $whatsappNumber) === 1,
            404,
        );

        $platformAdvertisement->clicks()->create();

        $internationalNumber = '20'.substr($whatsappNumber, 1);
        $message = 'مرحباً، رأيت إعلانكم على سوق وأود الاستفسار.';

        return redirect()->away(
            'https://wa.me/'.$internationalNumber.'?text='.rawurlencode($message),
        );
    }
}
