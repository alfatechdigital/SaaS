<?php

namespace App\Http\Resources;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ActivityLog
 */
class ActivityLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->translatedAction(),
            'actionType' => ActivityAction::fromActionString($this->action)?->value,
            'entityType' => $this->entity_type->value,
            'entityTypeLabel' => $this->entity_type->label(),
            'entityId' => $this->entity_id,
            'details' => $this->translatedDetails(),
            'performedById' => $this->performed_by_id,
            'performedByName' => $this->whenLoaded('performedBy', fn () => $this->performedBy?->name),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }

    /**
     * The stored template in the reader's locale; legacy rows pass through.
     */
    private function translatedAction(): string
    {
        return __($this->action, [
            'entity' => mb_strtolower($this->entity_type->label()),
        ]);
    }

    /**
     * Translate the stored ":entity <state>: <name>" template, keeping the name.
     */
    private function translatedDetails(): ?string
    {
        $details = $this->details;

        if ($details === null || $details === '') {
            return $details;
        }

        [$template, $name] = array_pad(explode(': ', $details, 2), 2, null);

        $translated = __($template, ['entity' => $this->entity_type->label()]);

        return $name === null ? $translated : $translated.': '.$name;
    }
}
