<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        if ($this) {
            return [
                "company_name" => $this->company_name,
                "website" => $this->website,
                "industry_type" => $this->industry_type,
                "start_month" => $this->start_month,
                "start_year" => $this->start_year,
                "tax_id" => $this->tax_id,
                "annual_revenue" => $this->annual_revenue,
                "avg_monthly_spend" => $this->avg_monthly_spend,
                'created_at' => UsDateFormat($this->created_at, true),
                'updated_at' => UsDateFormat($this->updated_at, true),
                "company_logo" => $this->company_logo,
                "platform" => $this->platform,
                "user_role" => @$this->pivot->type
            ];
        } else {
            return [];
        }
    }
}
