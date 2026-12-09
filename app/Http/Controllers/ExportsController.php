<?php

namespace App\Http\Controllers;

use App\Models\BillCategory;
use App\Models\Property;
use App\Models\Tenant;
use App\Services\Exports\ExportDocument;
use App\Services\Exports\ExportService;
use App\Services\Reports\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ExportsController extends Controller
{
    public function index(ExportService $exports): View
    {
        return view('exports.index', [
            'datasets' => $exports->datasets(),
            'reports' => $exports->reports(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'categories' => BillCategory::query()->orderBy('name')->get(),
            'tenants' => Tenant::query()->orderBy('full_name')->get(),
        ]);
    }

    public function download(Request $request, ExportService $exports): Response
    {
        $data = $request->validate([
            'format' => ['required', Rule::in(['xlsx', 'csv', 'pdf'])],
            'dataset' => ['nullable', Rule::in(array_keys($exports->datasets()))],
            'report' => ['nullable', Rule::in(array_keys($exports->reports()))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'property' => ['nullable', 'integer', 'exists:properties,id'],
            'tenant' => ['nullable', 'integer', 'exists:tenants,id'],
        ]);

        $from = isset($data['from']) ? CarbonImmutable::parse($data['from']) : null;
        $to = isset($data['to']) ? CarbonImmutable::parse($data['to']) : null;
        $propertyId = isset($data['property']) ? (int) $data['property'] : null;
        $tenantId = isset($data['tenant']) ? (int) $data['tenant'] : null;

        $document = $data['format'] === 'pdf'
            ? $this->pdfDocument($exports, (string) ($data['report'] ?? ''), $from, $to, $propertyId, $tenantId)
            : $this->dataDocument($exports, $data['format'], (string) ($data['dataset'] ?? ''), $from, $to, $propertyId);

        return $this->downloadResponse($document);
    }

    private function dataDocument(
        ExportService $exports,
        string $format,
        string $dataset,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        ?int $propertyId,
    ): ExportDocument {
        if (! array_key_exists($dataset, $exports->datasets())) {
            throw ValidationException::withMessages(['dataset' => __('exports.invalid_dataset')]);
        }

        return $format === 'csv'
            ? $exports->csv($dataset, $from, $to, $propertyId)
            : $exports->xlsx($dataset, $from, $to, $propertyId);
    }

    private function pdfDocument(
        ExportService $exports,
        string $report,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        ?int $propertyId,
        ?int $tenantId,
    ): ExportDocument {
        if (! array_key_exists($report, $exports->reports())) {
            throw ValidationException::withMessages(['report' => __('exports.invalid_report')]);
        }

        if ($report === 'tenant_statement' && $tenantId === null) {
            throw ValidationException::withMessages(['tenant' => __('exports.tenant_hint')]);
        }

        $period = $from !== null && $to !== null
            ? ReportPeriod::fromInputs('custom', $from->toDateString(), $to->toDateString())
            : ReportPeriod::fromInputs('current_month');

        return $exports->pdf($report, $period, $propertyId, $tenantId);
    }

    private function downloadResponse(ExportDocument $document): Response
    {
        return response($document->content, 200, [
            'Content-Type' => $document->mime,
            'Content-Disposition' => 'attachment; filename="'.$document->filename.'"',
            'Content-Length' => (string) strlen($document->content),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
