<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Vendor;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function requests(): StreamedResponse
    {
        $rows = PaymentRequest::with(['project', 'paymentHead', 'requestedBy'])->latest()->get()->map(fn (PaymentRequest $request) => [
            'id' => $request->id,
            'date' => $request->request_date?->toDateString(),
            'project' => $request->project->name,
            'head' => $request->paymentHead->name,
            'payee' => $request->payee_name,
            'amount' => $request->amount,
            'status' => $request->status,
            'requested_by' => $request->requestedBy->name,
        ]);

        return $this->csv('payment-requests.csv', $rows->all());
    }

    public function project(Project $project): StreamedResponse
    {
        $project->load(['paymentRequests.paymentHead', 'receipts', 'invoices']);

        $rows = $project->paymentRequests->map(fn (PaymentRequest $request) => [
            'date' => $request->request_date?->toDateString(),
            'head' => $request->paymentHead->name,
            'payee' => $request->payee_name,
            'amount' => $request->amount,
            'status' => $request->status,
        ]);

        return $this->csv('project-'.$project->id.'-requests.csv', $rows->all());
    }

    public function voucher(PaymentRequest $paymentRequest): Response
    {
        $paymentRequest->load(['project', 'paymentHead', 'requestedBy']);

        $body = $this->simplePdf([
            'Sugs Lloyd Limited',
            'Cash Approval Voucher',
            '',
            "Request #: {$paymentRequest->id}",
            "Date: {$paymentRequest->request_date?->toDateString()}",
            "Project: {$paymentRequest->project->name}",
            "Head: {$paymentRequest->paymentHead->name}",
            "Payee: {$paymentRequest->payee_name}",
            "Amount: Rs. {$paymentRequest->amount}",
            "Status: {$paymentRequest->status}",
            "Requested By: {$paymentRequest->requestedBy->name}",
        ]);

        return response($body, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="voucher-'.$paymentRequest->id.'.pdf"',
        ]);
    }

    public function outstanding(): StreamedResponse
    {
        $rows = Invoice::with(['project', 'receipts'])->get()->map(fn (Invoice $invoice) => [
            'project' => $invoice->project->name,
            'invoice_no' => $invoice->invoice_no,
            'invoice_total' => $invoice->total_amount,
            'received' => $invoice->receipts->sum('amount'),
            'outstanding' => (float) $invoice->total_amount - $invoice->receipts->sum('amount'),
        ]);

        return $this->csv('outstanding-summary.csv', $rows->all());
    }

    public function vendors(): StreamedResponse
    {
        $rows = Vendor::with('purchaseOrders.project')->orderBy('name')->get()->flatMap(function (Vendor $vendor) {
            if ($vendor->purchaseOrders->isEmpty()) {
                return [[
                    'vendor' => $vendor->name,
                    'project' => '',
                    'po_number' => '',
                    'so_number' => '',
                    'po_value' => 0,
                    'status' => 'No PO',
                ]];
            }

            return $vendor->purchaseOrders->map(fn ($po) => [
                'vendor' => $vendor->name,
                'project' => $po->project?->name,
                'po_number' => $po->po_number,
                'so_number' => $po->so_number,
                'po_value' => $po->po_value,
                'status' => $po->status,
            ]);
        });

        return $this->csv('vendor-summary.csv', $rows->all());
    }

    private function csv(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            if ($rows === []) {
                fputcsv($handle, ['No data']);

                return;
            }
            fputcsv($handle, array_keys($rows[0]));
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function simplePdf(array $lines): string
    {
        $escaped = array_map(fn (string $line) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line), $lines);
        $text = "BT\n/F1 14 Tf\n72 760 Td\n";
        foreach ($escaped as $index => $line) {
            if ($index > 0) {
                $text .= "0 -22 Td\n";
            }
            $text .= "({$line}) Tj\n";
        }
        $text .= 'ET';

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n",
            "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            "5 0 obj\n<< /Length ".strlen($text)." >>\nstream\n{$text}\nendstream\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
