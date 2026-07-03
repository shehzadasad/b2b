<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'short_address' => $this->short_address,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'zip' => $this->zip,
            "country"=> $this->country,
            'created_at' => UsDateFormat($this->created_at,true),
            'updated_at' =>  UsDateFormat($this->updated_at,true),
        ];
    }
}
