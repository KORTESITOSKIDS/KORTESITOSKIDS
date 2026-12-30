<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class TeamMemberDetailResource extends TeamMemberResource
{
    // What a person's page needs loaded.
    public const RELATIONS = ['staffInvitation.invitedBy', 'phoneCountry', 'worker.workerType', 'worker.services', 'worker.shifts.businessHour'];

    public function toArray(Request $request): array
    {
        $invitation = $this->staffInvitation;
        $joined = ! $invitation?->isPending();

        return [
            ...parent::toArray($request),
            'member_since' => $joined ? ($invitation?->accepted_at ?? $this->created_at)->toJSON() : null,
            'invited_by' => $joined ? $invitation?->invitedBy?->name : null,
            'phone' => $this->phone === null ? null : [
                'iso_code' => $this->phoneCountry?->iso_code,
                'dial_code' => $this->phoneCountry?->dial_code,
                'number' => $this->phone,
            ],
            'bio' => $this->worker?->bio,
            'services' => $this->worker?->services->sortBy('name')
                ->map(fn ($service) => ['slug' => $service->slug, 'name' => $service->name])->values() ?? [],
            'shifts' => $this->worker ? WorkerShiftResource::collection($this->worker->shifts) : [],
            'shifts_updated_at' => $this->worker?->shiftsVersion(),
        ];
    }
}
