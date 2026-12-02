<?php

namespace App\Services;

use App\Models\AffiliationCertificate;
use App\Support\Branding;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfWrapper;
use Illuminate\Support\Str;

/**
 * Constancia de afiliacion en PDF: una hoja carta con el membrete del centro
 * medico, que es quien expide y responde por el documento.
 */
class AffiliationCertificatePdfGenerator
{
    private const MONTHS = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    public function __construct(private readonly QrCodeGenerator $qr) {}

    public function make(AffiliationCertificate $certificate): PdfWrapper
    {
        $branding = Branding::all();
        $date = $certificate->issue_date;

        return Pdf::loadView('pdf.affiliation-certificate', [
            'certificate' => $certificate,
            'center' => $branding['center'],
            'logo' => $branding['identity']['logo'],
            'palette' => $branding['theme']['palette'],

            // "Bogotá, 30 de noviembre de 2026", como el encabezado del formato.
            'heading' => sprintf('%s, %d de %s de %s', $certificate->city, $date->day, self::MONTHS[$date->month], $date->year),
            'generatedAt' => $date->format('d/m/Y').' '.substr((string) $certificate->issue_time, 0, 8),

            'qr' => $this->qr->dataUri($certificate->verificationUrl()),
            'verificationUrl' => $certificate->verificationUrl(),
        ])->setPaper('letter');
    }

    public function filename(AffiliationCertificate $certificate): string
    {
        $name = $this->sanitizeForFilename((string) $certificate->full_name);

        return trim('Constancia afiliacion '.$name.' - '.$certificate->order_code, ' -').'.pdf';
    }

    /** Misma regla que los demas documentos: fuera lo que Windows rechaza. */
    private function sanitizeForFilename(string $value): string
    {
        $clean = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], ' ', $value);
        $clean = preg_replace('~[\x00-\x1F]+~u', ' ', $clean) ?? '';
        $clean = trim(preg_replace('~\s+~u', ' ', $clean) ?? '');

        return Str::limit($clean, 80, '');
    }
}
