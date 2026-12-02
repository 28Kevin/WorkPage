<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\SortsListings;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAffiliationCertificateRequest;
use App\Http\Requests\UpdateAffiliationCertificateRequest;
use App\Http\Resources\AffiliationCertificateListResource;
use App\Http\Resources\AffiliationCertificateResource;
use App\Models\AffiliationCertificate;
use App\Services\AffiliationCertificateGenerator;
use App\Services\AffiliationCertificatePdfGenerator;
use App\Services\OrderNumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class AffiliationCertificateController extends Controller
{
    use SortsListings;

    private const RELATIONS = ['creator'];

    /** Columnas por las que se puede ordenar el listado. */
    private const SORTABLE = [
        'order_code' => 'order_number',
        'full_name' => 'full_name',
        'document_number' => 'document_number',
        'company_name' => 'company_name',
        'issue_date' => 'issue_date',
        'start_date' => 'start_date',
        'created_at' => 'created_at',
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        $certificates = AffiliationCertificate::query()
            ->when($request->input('status', 'active') === 'active', fn ($q) => $q->active())
            ->when($request->input('status') === 'annulled', fn ($q) => $q->annulled())
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search'));
                $query->where(fn ($q) => $q
                    ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%")
                    ->orWhere('order_code', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%"));
            })
            ->tap(fn ($query) => $this->sorted($query, $request, self::SORTABLE, 'order_code'))
            ->paginate($this->perPage($request))
            ->withQueryString();

        return AffiliationCertificateListResource::collection($certificates);
    }

    public function store(
        StoreAffiliationCertificateRequest $request,
        AffiliationCertificateGenerator $generator,
    ): JsonResponse {
        $certificate = $generator->create($request->validated(), $request->user());

        return AffiliationCertificateResource::make($certificate)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(AffiliationCertificate $affiliation): AffiliationCertificateResource
    {
        return AffiliationCertificateResource::make($affiliation->load(self::RELATIONS));
    }

    public function update(
        UpdateAffiliationCertificateRequest $request,
        AffiliationCertificate $affiliation,
        AffiliationCertificateGenerator $generator,
    ): AffiliationCertificateResource|JsonResponse {
        if ($affiliation->isAnnulled()) {
            return response()->json([
                'message' => 'La constancia está anulada y no puede corregirse.',
            ], Response::HTTP_CONFLICT);
        }

        return AffiliationCertificateResource::make($generator->update($affiliation, $request->validated()));
    }

    /** Anula sin borrar: el QR ya impreso debe seguir respondiendo. */
    public function destroy(Request $request, AffiliationCertificate $affiliation): JsonResponse
    {
        if ($affiliation->isAnnulled()) {
            return response()->json([
                'message' => 'La constancia ya estaba anulada.',
            ], Response::HTTP_CONFLICT);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['reason' => 'motivo de anulación']);

        $affiliation->update([
            'annulled_at' => now(),
            'annulment_reason' => $validated['reason'],
            'annulled_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'La constancia fue anulada. El código QR seguirá respondiendo como documento sin validez.',
            'data' => AffiliationCertificateResource::make($affiliation->load(self::RELATIONS))->resolve(),
        ]);
    }

    /** ?inline=1 para la vista previa; sin el parametro, descarga. */
    public function pdf(
        AffiliationCertificate $affiliation,
        AffiliationCertificatePdfGenerator $pdfGenerator,
        Request $request,
    ) {
        $pdf = $pdfGenerator->make($affiliation);
        $filename = $pdfGenerator->filename($affiliation);

        return $request->boolean('inline')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    public function nextOrderNumber(OrderNumberGenerator $orderNumbers, AffiliationCertificateGenerator $generator): JsonResponse
    {
        $next = $orderNumbers->current(OrderNumberGenerator::AFFILIATION_KEY) + 1;

        return response()->json([
            'next_order_number' => $next,
            'next_order_code' => $generator->formatCode($next),
        ]);
    }
}
