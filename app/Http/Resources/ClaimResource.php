<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClaimResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'answer' => $this->answer,
            'decision_note' => $this->decision_note,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'can_confirm' => $viewer?->can('confirm', $this->resource) ?? false,
            'can_cancel' => $viewer?->can('cancel', $this->resource) ?? false,
            'proof_photo_url' => $this->proofPhotoUrl(),
            'claimant' => new PublicUserResource($this->whenLoaded('claimant')),
            'item' => new ItemResource($this->whenLoaded('item')),
            'contact' => $viewer ? $this->contactFor($viewer) : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
