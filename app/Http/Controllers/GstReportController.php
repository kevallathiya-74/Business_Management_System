<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\Exports\ExportService;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class GstReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ExportService $exportService,
        private readonly ReportController $reportController,
    ) {}

    public function index(Request $request): View
    {
        $context = $this->reportController->resolveFilterContext($request);
        $gstData = $this->reportService->gstReport(
            $context['businessId'],
            $context['activeBranchIds'],
            $context['filters'],
            true
        );

        return view('gst.index', [
            'gst' => $gstData,
            'filters' => $context['filters'],
            'branches' => $context['branches'],
            'warehouses' => $context['warehouses'],
            'products' => Product::where('business_id', $context['businessId'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']),
            'categories' => Category::where('business_id', $context['businessId'])->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, string $format): Response
    {
        $format = strtolower($format);
        if (! in_array($format, ['xlsx', 'csv', 'pdf'], true)) {
            abort(404);
        }

        $context = $this->reportController->resolveFilterContext($request);
        $gstData = $this->reportService->gstReport(
            $context['businessId'],
            $context['activeBranchIds'],
            $context['filters'],
            false
        );

        $section = $request->string('section', 'register')->toString();
        $meta = $this->reportController->buildExportMeta(
            $section === 'hsn' ? 'GST HSN-wise Summary' : 'GST Branch & Date-wise Output Register',
            $context
        );
        $meta['note'] = 'Net Output GST: INR ' . number_format($gstData['output']['total_tax'], 2)
            . ' | Net Input GST: INR ' . number_format($gstData['input']['total_tax'], 2)
            . ' | Net GST Liability: INR ' . number_format($gstData['net_liability'], 2);

        if ($section === 'hsn') {
            $headings = ['HSN Code', 'Description', 'Qty', 'Taxable', 'CGST', 'SGST', 'IGST', 'Cess', 'Total Tax', 'Total Amount'];
            $rows = $gstData['hsn_rows']->map(fn ($r) => [
                $r->hsn_code,
                $r->hsn_description,
                number_format((float) $r->total_qty, 4, '.', ''),
                number_format((float) $r->taxable_amount, 2, '.', ''),
                number_format((float) $r->cgst_amount, 2, '.', ''),
                number_format((float) $r->sgst_amount, 2, '.', ''),
                number_format((float) $r->igst_amount, 2, '.', ''),
                number_format((float) $r->cess_amount, 2, '.', ''),
                number_format((float) $r->total_tax, 2, '.', ''),
                number_format((float) $r->total_amount, 2, '.', ''),
            ])->all();
            $totalsRow = [
                'Total',
                '',
                number_format((float) $gstData['hsn_rows']->sum('total_qty'), 4, '.', ''),
                number_format((float) $gstData['hsn_rows']->sum('taxable_amount'), 2, '.', ''),
                number_format((float) $gstData['hsn_rows']->sum('cgst_amount'), 2, '.', ''),
                number_format((float) $gstData['hsn_rows']->sum('sgst_amount'), 2, '.', ''),
                number_format((float) $gstData['hsn_rows']->sum('igst_amount'), 2, '.', ''),
                number_format((float) $gstData['hsn_rows']->sum('cess_amount'), 2, '.', ''),
                number_format((float) $gstData['hsn_rows']->sum('total_tax'), 2, '.', ''),
                number_format((float) $gstData['hsn_rows']->sum('total_amount'), 2, '.', ''),
            ];
            $filename = 'bms_gst_hsn_' . now()->format('Ymd_His');
        } else {
            $headings = ['Date', 'Branch', 'GSTIN', 'Invoices', 'Taxable', 'CGST', 'SGST', 'IGST', 'Cess', 'Total Tax'];
            $rows = $gstData['rows']->map(fn ($r) => [
                $r->period_date,
                $r->branch_name,
                $r->branch_gstin,
                (int) $r->invoice_count,
                number_format((float) $r->taxable_amount, 2, '.', ''),
                number_format((float) $r->cgst_amount, 2, '.', ''),
                number_format((float) $r->sgst_amount, 2, '.', ''),
                number_format((float) $r->igst_amount, 2, '.', ''),
                number_format((float) $r->cess_amount, 2, '.', ''),
                number_format((float) $r->total_tax, 2, '.', ''),
            ])->all();
            $totalsRow = [
                'Total',
                '',
                '',
                (int) $gstData['rows']->sum('invoice_count'),
                number_format((float) $gstData['rows']->sum('taxable_amount'), 2, '.', ''),
                number_format((float) $gstData['rows']->sum('cgst_amount'), 2, '.', ''),
                number_format((float) $gstData['rows']->sum('sgst_amount'), 2, '.', ''),
                number_format((float) $gstData['rows']->sum('igst_amount'), 2, '.', ''),
                number_format((float) $gstData['rows']->sum('cess_amount'), 2, '.', ''),
                number_format((float) $gstData['rows']->sum('total_tax'), 2, '.', ''),
            ];
            $filename = 'bms_gst_report_' . now()->format('Ymd_His');
        }

        return match ($format) {
            'xlsx' => $this->exportService->exportXlsx($filename, $headings, $rows, $totalsRow, $meta),
            'csv' => $this->exportService->exportCsv($filename, $headings, $rows, $totalsRow, $meta),
            'pdf' => $this->exportService->exportPdf($filename, $headings, $rows, $totalsRow, $meta, true),
        };
    }
}
