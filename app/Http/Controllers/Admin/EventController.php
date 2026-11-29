<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Event::class);

        return view('admin.events.index', [
            'events' => Event::query()->withCount('registrations')->orderBy('starts_on')->get(),
        ]);
    }

    public function show(int $event): View
    {
        $record = Event::query()->withCount('registrations')->findOrFail($event);
        Gate::authorize('view', $record);

        return view('admin.events.show', ['event' => $record]);
    }
}
