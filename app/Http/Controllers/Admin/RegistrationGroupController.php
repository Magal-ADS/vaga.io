<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RegistrationGroupController extends Controller
{
    public function __invoke(Request $request, int $registration): RedirectResponse
    {
        $record = Registration::query()->findOrFail($registration);
        Gate::authorize('update', $record);
        abort_if($record->status === RegistrationStatus::Canceled, 409);
        $data = $request->validate(['joined_group' => ['required', 'boolean']]);
        $joined = (bool) $data['joined_group'];

        if ($record->joined_group !== $joined) {
            DB::transaction(function () use ($request, $record, $joined): void {
                $before = ['joined_group' => $record->joined_group];
                $record->update(['joined_group' => $joined]);
                AuditLog::query()->create([
                    'user_id' => $request->user()->id,
                    'auditable_type' => Registration::class,
                    'auditable_id' => $record->id,
                    'action' => 'registration.group_updated',
                    'before_values' => $before,
                    'after_values' => ['joined_group' => $joined],
                    'ip_address' => $request->ip(),
                ]);
            });
        }

        return back()
            ->with('success', $joined
                ? 'Entrada no grupo confirmada. Esta inscrição saiu da lista “Ainda não entrou” e agora aparece em “Já entrou”.'
                : 'Participante marcado como fora do grupo. Esta inscrição agora aparece na lista “Ainda não entrou”.')
            ->with('group_update', $joined ? 'joined' : 'missing');
    }
}
