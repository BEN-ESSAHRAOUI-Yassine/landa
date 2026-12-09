<?php

namespace App\Http\Controllers;

use App\Enums\UtilityType;
use App\Models\ExpenseCategory;
use App\Models\Property;
use App\Models\RentPayment;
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
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'tenants' => Tenant::query()->orderBy('full_name')->get(),
            'payments' => RentPayment::query()
                ->with(['charge.contract.unit.property', 'charge.contract.tenant'])
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->limit(500)
                ->get(),
            'utilityTypes' => UtilityType::options(),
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
            'category' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'utility_type' => ['nullable', Rule::enum(UtilityType::class)],
            'tenant' => ['nullable', 'integer', 'exists:tenants,id'],
            'payment' => ['nullable', 'integer', 'exists:rent_payments,id'],
        ]);

        $from = isset($data['from']) ? CarbonImmutable::parse($data['from']) : null;
        $to = isset($data['to']) ? CarbonImmutable::parse($data['to']) : null;
        $propertyId = isset($data['property']) ? (int) $data['property'] : null;
        $categoryId = isset($data['category']) ? (int) $data['category'] : null;
        $utilityType = isset($data['utility_type']) ? UtilityType::from($data['utility_type']) : null;
        $tenantId = isset($data['tenant']) ? (int) $data['tenant'] : null;
        $paymentId = isset($data['payment']) ? (int) $data['payment'] : null;

        $document = match ($data['format']) {
            'pdf' => $this->pdfDocument(
                $exports,
                (string) ($data['report'] ?? ''),
                $from,
                $to,
                $propertyId,
                $categoryId,
                $tenantId,
                $paymentId,
                $utilityType,
            ),
            default => $this->dataDocument(
                $exports,
                $data['format'],
                (string) ($data['dataset'] ?? ''),
                $from,
                $to,
                $propertyId,
                $categoryId,
                $utilityType,
            ),
        };

        return $this->downloadResponse($document);
    }

    private function dataDocument(
        ExportService $exports,
        string $format,
        string $dataset,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        ?int $propertyId,
        ?int $categoryId,
        ?UtilityType $utilityType,
    ): ExportDocument {
        if (! array_key_exists($dataset, $exports->datasets())) {
            throw ValidationException::withMessages([
                'dataset' => __('exports.invalid_dataset'),
            ]);
        }

        return $format === 'csv'
            ? $exports->csv($dataset, $from, $to, $propertyId, $categoryId, $utilityType)
            : $exports->xlsx($dataset, $from, $to, $propertyId, $categoryId, $utilityType);
    }

    private function pdfDocument(
        ExportService $exports,
        string $report,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        ?int $propertyId,
        ?int $categoryId,
        ?int $tenantId,
        ?int $paymentId,
        ?UtilityType $utilityType,
    ): ExportDocument {
        if (! array_key_exists($report, $exports->reports())) {
            throw ValidationException::withMessages([
                'report' => __('exports.invalid_report'),
            ]);
        }

        if ($report === 'tenant_statement' && $tenantId === null) {
            throw ValidationException::withMessages([
                'tenant' => __('exports.tenant_hint'),
            ]);
        }

        if ($report === 'rent_receipt' && $paymentId === null) {
            throw ValidationException::withMessages([
                'payment' => __('exports.receipt_hint'),
            ]);
        }

        $period = $from !== null && $to !== null
            ? ReportPeriod::fromInputs('custom', $from->toDateString(), $to->toDateString())
            : ReportPeriod::fromInputs('current_month');

        return $exports->pdf(
            $report,
            $period,
            $propertyId,
            $categoryId,
            $tenantId,
            $paymentId,
            $utilityType,
        );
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
