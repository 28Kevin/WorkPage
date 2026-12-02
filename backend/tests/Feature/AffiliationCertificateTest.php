<?php

namespace Tests\Feature;

use App\Models\AffiliationCertificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Constancias de afiliacion: alta, correccion, anulacion, PDF y verificacion por QR. */
class AffiliationCertificateTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'city' => 'Bogotá',
            'issue_date' => '2026-11-30',
            'issue_time' => '07:20:13',
            'arl_name' => 'Seguros de Vida Suramericana S.A.',
            'company_name' => 'SC&M Soluciones Constructivas y Mantenimiento SAS',
            'work_center' => '0000000001 CONSTRUCCION',
            'risk_class' => 5,
            'contribution_rate' => 6.96,
            'document_type' => 'C',
            'document_number' => '1087699',
            'full_name' => 'Gonzalez Meneses Cesar Andres',
            'start_date' => '2026-12-01',
            'end_date' => null,
            'contributor_type' => 'Dependiente',
            'status' => 'Por iniciar',
            ...$overrides,
        ];
    }

    private function create(array $overrides = []): array
    {
        return $this->actingAs(User::factory()->create())
            ->postJson('/api/affiliations', $this->payload($overrides))
            ->assertCreated()
            ->json('data');
    }

    public function test_it_creates_a_constancy_with_its_own_consecutive(): void
    {
        $first = $this->create();
        $second = $this->create();

        $this->assertSame('CA-2026-000001', $first['order_code']);
        $this->assertSame('CA-2026-000002', $second['order_code']);
        $this->assertSame('GONZALEZ MENESES CESAR ANDRES', $first['full_name']);
        $this->assertSame('07:20:13', $first['issue_time']);
        $this->assertSame('2026-12-01', $first['start_date']);
    }

    public function test_it_validates_the_dates_and_the_document(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/affiliations', $this->payload([
                'document_number' => '10.876',
                'start_date' => '2026-12-01',
                'end_date' => '2026-11-01',
                'risk_class' => 9,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number', 'end_date', 'risk_class']);
    }

    public function test_correcting_keeps_the_consecutive_and_the_qr(): void
    {
        $created = $this->create();

        $updated = $this->putJson("/api/affiliations/{$created['id']}", $this->payload(['full_name' => 'Otro Nombre Completo']))
            ->assertOk()
            ->json('data');

        $this->assertSame($created['order_code'], $updated['order_code']);
        $this->assertSame($created['verification']['code'], $updated['verification']['code']);
        $this->assertSame('OTRO NOMBRE COMPLETO', $updated['full_name']);
    }

    public function test_the_pdf_is_issued_in_the_name_of_the_medical_center(): void
    {
        $created = $this->create();

        $response = $this->get("/api/affiliations/{$created['id']}/pdf")->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('Constancia afiliacion GONZALEZ MENESES CESAR ANDRES', $response->headers->get('content-disposition'));
    }

    public function test_the_qr_verifies_and_reports_annulment(): void
    {
        $created = $this->create();
        $code = $created['verification']['code'];

        $this->getJson("/api/public/verify/{$code}")
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('document_type', AffiliationCertificate::TYPE);

        $this->deleteJson("/api/affiliations/{$created['id']}", ['reason' => 'Error de digitación'])->assertOk();

        $this->getJson("/api/public/verify/{$code}")
            ->assertStatus(410)
            ->assertJsonPath('annulled', true);

        // Anulada no se corrige.
        $this->putJson("/api/affiliations/{$created['id']}", $this->payload())->assertConflict();
    }

    public function test_the_listing_searches_and_hides_annulled(): void
    {
        $kept = $this->create();
        $annulled = $this->create(['document_number' => '555']);
        $this->deleteJson("/api/affiliations/{$annulled['id']}", ['reason' => 'Duplicada por error']);

        $this->getJson('/api/affiliations?search=1087699')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kept['id']);

        $this->getJson('/api/affiliations?status=annulled')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $annulled['id']);
    }

    public function test_guests_cannot_use_the_module(): void
    {
        $this->getJson('/api/affiliations')->assertUnauthorized();
    }
}
