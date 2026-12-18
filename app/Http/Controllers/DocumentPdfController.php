<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\SupplierBill;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DocumentPdfController extends Controller
{
    public function __invoke(string $type, int $id, Request $request): Response
    {
        $pdf = app(PdfService::class);

        return match ($type) {
            'po' => $pdf->stream('pdf.purchase-order', [
                'document' => PurchaseOrder::with(['supplier', 'warehouse', 'items.product.unit', 'items.uom'])->findOrFail($id),
                'title' => 'PURCHASE ORDER',
                'statusLabel' => PurchaseOrder::findOrFail($id)->status->label(),
            ], 'PO-' . $id . '.pdf'),
            'so' => $pdf->stream('pdf.sales-order', [
                'document' => SalesOrder::with(['customer', 'warehouse', 'items.product.unit', 'items.uom'])->findOrFail($id),
                'title' => 'SALES ORDER',
                'statusLabel' => SalesOrder::findOrFail($id)->status->label(),
            ], 'SO-' . $id . '.pdf'),
            'invoice' => $pdf->stream('pdf.invoice', [
                'document' => Invoice::with(['customer', 'salesOrder', 'salesOrder.items'])->findOrFail($id),
                'title' => 'INVOICE',
                'statusLabel' => Invoice::findOrFail($id)->status->label(),
            ], 'INV-' . $id . '.pdf'),
            'bill' => $pdf->stream('pdf.supplier-bill', [
                'document' => SupplierBill::with(['supplier', 'purchaseOrder'])->findOrFail($id),
                'title' => 'TAGIHAN PEMASOK',
                'statusLabel' => SupplierBill::findOrFail($id)->status->label(),
            ], 'BILL-' . $id . '.pdf'),
            'receipt' => $pdf->stream('pdf.payment-receipt', [
                'document' => Payment::with(['account', 'createdBy'])->findOrFail($id),
                'title' => 'BUKTI PEMBAYARAN',
                'statusLabel' => \App\Enums\PaymentDirection::from(Payment::findOrFail($id)->direction->value)->label(),
            ], 'PAY-' . $id . '.pdf'),
            'dn' => $pdf->stream('pdf.delivery-note', [
                'document' => \App\Models\DeliveryNote::with(['salesOrder.customer', 'salesOrder.items.product.unit', 'picking.items.product'])->findOrFail($id),
                'title' => 'SURAT JALAN',
                'statusLabel' => 'Dikirim',
            ], 'DN-' . $id . '.pdf'),
            default => abort(404),
        };
    }
}
