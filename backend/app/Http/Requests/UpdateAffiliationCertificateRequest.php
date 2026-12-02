<?php

namespace App\Http\Requests;

/**
 * Corregir valida igual que crear. El consecutivo y el codigo de verificacion
 * se conservan: una constancia ya impresa debe seguir verificando con su QR.
 */
class UpdateAffiliationCertificateRequest extends StoreAffiliationCertificateRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules();
    }
}
