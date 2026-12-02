<?php

namespace App\Http\Resources;

use App\Models\AffiliationCertificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AffiliationCertificate */
class AffiliationCertificateListResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'full_name' => $this->full_name,
            'document_number' => $this->document_number,
            'company_name' => $this->company_name,
            'arl_name' => $this->arl_name,
            'issue_date' => $this->issue_date->toDateString(),
            'start_date' => $this->start_date->toDateString(),
            'annulled' => $this->annulled_at !== null,
            'created_at' => $this->created_at?->toIso8601String(),
            'pdf_url' => route('api.affiliations.pdf', $this->id),
        ];
    }
}
