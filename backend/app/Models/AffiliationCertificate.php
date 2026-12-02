<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Constancia de afiliacion a riesgos laborales, expedida por el centro medico.
 * Repite los nombres de los demas documentos en lo comun (order_code,
 * verification_code, anulacion) para que el modulo publico los trate igual.
 */
class AffiliationCertificate extends Model
{
    use HasFactory;

    public const TYPE = 'affiliation_certificate';

    public const TYPE_LABEL = 'Constancia de afiliación a riesgos laborales';

    protected $fillable = [
        'order_number',
        'order_code',
        'city',
        'issue_date',
        'issue_time',
        'arl_name',
        'company_name',
        'work_center',
        'risk_class',
        'contribution_rate',
        'document_type',
        'document_number',
        'full_name',
        'start_date',
        'end_date',
        'contributor_type',
        'status',
        'verification_code',
        'issued_at',
        'annulled_at',
        'annulment_reason',
        'annulled_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'issued_at' => 'datetime',
            'annulled_at' => 'datetime',
            'risk_class' => 'integer',
            'contribution_rate' => 'float',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('annulled_at');
    }

    public function scopeAnnulled(Builder $query): Builder
    {
        return $query->whereNotNull('annulled_at');
    }

    public function isAnnulled(): bool
    {
        return $this->annulled_at !== null;
    }

    /** El QR lleva a la misma pagina de verificacion que los demas documentos. */
    public function verificationUrl(): string
    {
        return rtrim(config('app.frontend_url'), '/').'/verificar/'.$this->verification_code;
    }
}
