<?php

namespace App\Http\Resources;

use App\Models\AffiliationCertificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AffiliationCertificate */
class AffiliationCertificateResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document_type' => AffiliationCertificate::TYPE,
            'document_type_label' => AffiliationCertificate::TYPE_LABEL,
            'order_number' => $this->order_number,
            'order_code' => $this->order_code,

            'city' => $this->city,
            'issue_date' => $this->issue_date->toDateString(),
            'issue_time' => substr((string) $this->issue_time, 0, 8),
            'arl_name' => $this->arl_name,
            'company_name' => $this->company_name,
            'work_center' => $this->work_center,
            'risk_class' => $this->risk_class,
            'contribution_rate' => $this->contribution_rate,

            'worker_document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'full_name' => $this->full_name,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'contributor_type' => $this->contributor_type,
            'status' => $this->status,

            'issued_at' => $this->issued_at?->toIso8601String(),

            'verification' => [
                'code' => $this->verification_code,
                'url' => $this->verificationUrl(),
            ],

            'annulment' => [
                'annulled' => $this->isAnnulled(),
                'annulled_at' => $this->annulled_at?->toIso8601String(),
                'reason' => $this->annulment_reason,
            ],

            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'pdf_url' => route('api.affiliations.pdf', $this->id),
        ];
    }
}
