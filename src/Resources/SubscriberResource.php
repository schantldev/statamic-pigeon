<?php

namespace SchantlDev\Pigeon\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriberResource extends JsonResource
{
    protected array $columns;

    public function columns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'security_token' => $this->security_token,
            'site_handle' => $this->site_handle,
            'active' => $this->active,
            'tester' => $this->tester,
            'data' => $this->data,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'edit_url' => cp_route('subscribers.edit', $this->id),
        ];
    }
}
