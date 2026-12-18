<?php

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Invoice;
use App\Models\StockBalance;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsStatsWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $soOpen = \App\Models\SalesOrder::whereIn('status', [SalesOrderStatus::Draft, SalesOrderStatus::Confirmed])->count();
        $poWaiting = \App\Models\PurchaseOrder::where('status', PurchaseOrderStatus::Confirmed)->count();

        $outstanding = (float) Invoice::whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as amount')
            ->value('amount');

        $lowStock = (int) StockBalance::query()
            ->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->whereColumn('stock_balances.qty', '<=', 'products.min_stock')
            ->where('products.min_stock', '>', 0)
            ->count();

        return [
            Stat::make('SO Belum Dikirim', $soOpen)
                ->description('Sales order draft/dikonfirmasi')
                ->color('info')
                ->icon('heroicon-o-clipboard-document-list'),
            Stat::make('PO Menunggu Barang', $poWaiting)
                ->description('Purchase order dikonfirmasi')
                ->color('warning')
                ->icon('heroicon-o-shopping-cart'),
            Stat::make('Piutang Belum Lunas', 'Rp ' . number_format($outstanding, 0, ',', '.'))
                ->description('Total invoice belum dibayar')
                ->color('danger')
                ->icon('heroicon-o-receipt-percent'),
            Stat::make('Stok Di Bawah Minimum', $lowStock)
                ->description('Produk perlu restock')
                ->color($lowStock > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-archive-box'),
        ];
    }
}
