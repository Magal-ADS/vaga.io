<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\RegistrationPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationPhotoController extends Controller
{
    public function __invoke(int $registration, int $photo): StreamedResponse
    {
        $record = Registration::query()->findOrFail($registration);
        Gate::authorize('view', $record);
        $image = RegistrationPhoto::query()
            ->where('registration_id', $record->id)
            ->findOrFail($photo);

        abort_unless($image->disk === 'local' && Storage::disk('local')->exists($image->path), 404);

        return Storage::disk('local')->response($image->path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
