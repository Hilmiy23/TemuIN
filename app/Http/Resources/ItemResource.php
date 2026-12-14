<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_code' => $this->ticketCode(),
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'title' => $this->title,
            'description' => $this->description,
            'verification_question' => $this->verification_question,
            'specific_location' => $this->specific_location,
            'incident_date' => $this->incident_date?->toDateString(),
            'photo_url' => $this->photoUrl(),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'is_taken_down' => $this->is_taken_down,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'location' => new LocationResource($this->whenLoaded('location')),
            'reporter' => new PublicUserResource($this->whenLoaded('user')),
            'claims_count' => $this->whenCounted('claims'),
            'comments_count' => $this->whenCounted('comments'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'links' => [
                'self' => route('api.items.show', $this->id),
            ],
        ];
    }
}
