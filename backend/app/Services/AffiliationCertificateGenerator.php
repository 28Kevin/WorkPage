<?php

namespace App\Services;

use App\Models\AffiliationCertificate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Crea y corrige constancias de afiliacion. Consecutivo propio: "CA-2026-000001". */
class AffiliationCertificateGenerator
{
    private const RELATIONS = ['creator'];

    public function __construct(
        private readonly OrderNumberGenerator $orderNumbers,
        private readonly VerificationCodeGenerator $verificationCodes,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $user = null): AffiliationCertificate
    {
        return DB::transaction(function () use ($data, $user) {
            $number = $this->orderNumbers->next(OrderNumberGenerator::AFFILIATION_KEY);

            $certificate = AffiliationCertificate::create([
                ...$this->attributes($data),
                'order_number' => $number,
                'order_code' => $this->formatCode($number),
                'verification_code' => $this->verificationCodes->generate(),
                'issued_at' => now(),
                'created_by' => $user?->id,
            ]);

            return $certificate->load(self::RELATIONS);
        });
    }

    /**
     * Corrige conservando consecutivo y codigo de verificacion: el QR ya
     * impreso debe seguir sirviendo.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(AffiliationCertificate $certificate, array $data): AffiliationCertificate
    {
        return DB::transaction(function () use ($certificate, $data) {
            $certificate->update($this->attributes($data));

            return $certificate->fresh(self::RELATIONS);
        });
    }

    public function formatCode(int $number): string
    {
        return $this->orderNumbers->format($number, null, OrderNumberGenerator::AFFILIATION_PREFIX);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'city' => $data['city'],
            'issue_date' => $data['issue_date'],
            'issue_time' => $data['issue_time'],
            'arl_name' => $data['arl_name'],
            'company_name' => $data['company_name'],
            'work_center' => $data['work_center'],
            'risk_class' => (int) $data['risk_class'],
            'contribution_rate' => (float) $data['contribution_rate'],
            'document_type' => $data['document_type'] ?? 'C',
            'document_number' => $data['document_number'],
            'full_name' => mb_strtoupper($data['full_name']),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'contributor_type' => $data['contributor_type'],
            'status' => $data['status'],
        ];
    }
}
