<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'whatsapp' => $this->whatsapp,
            'avatar_url' => $this->avatarUrl(),
            'initials' => $this->initials(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
