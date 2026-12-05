<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Str;

class DuplicateRegistration
{
    public function exists(Event $event, array $data, string $birthDate): bool
    {
        $phones = $this->phones($data);
        if ($phones === []) {
            return false;
        }

        return $event->registrations()->active()->whereDate('birth_date', $birthDate)
            ->where(fn ($query) => $query->whereIn('phone', $phones)
                ->orWhereIn('guardian_one_phone', $phones)
                ->orWhereIn('guardian_two_phone', $phones))
            ->get(['full_name'])
            ->contains(fn (Registration $record) => $this->name($record->full_name) === $this->name($data['full_name']));
    }

    private function phones(array $data): array
    {
        return array_values(array_unique(array_filter([
            $data['phone'] ?? null,
            $data['guardian_one_phone'] ?? null,
            $data['guardian_two_phone'] ?? null,
        ])));
    }

    private function name(string $value): string
    {
        return Str::lower(preg_replace('/\s+/u', ' ', trim(Str::ascii($value))));
    }
}
