<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiChatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'agent_id' => $this->agent_id,
            'role' => $this->role,
            'status' => $this->status,
            'message' => $this->message,
            'discovery_data' => $this->discovery_data,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
