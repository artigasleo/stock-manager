<?php

namespace App\Http\Controllers;

use App\Actions\Nfce\EmitNfce;
use App\Actions\Sale\CreateSale;
use App\Actions\Sale\ListSale;
use App\Actions\Sale\UpdateSaleCustomer;
use App\Actions\Sale\UpdateSaleStatus;
use App\Http\Requests\Sale\StoreSaleRequest;
use App\Http\Requests\Sale\UpdateSaleCustomerRequest;
use App\Http\Requests\Sale\UpdateSaleStatusRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Unit;
use App\Services\Nfce\QrCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class SaleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:sales.view', only: ['index', 'danfe']),
            new Middleware('permission:sales.edit', only: ['store', 'updateStatus', 'updateCustomer', 'emitNfce']),
        ];
    }

    public function index(Request $request, ListSale $action): View
    {
        $perPage = in_array($request->query('per_page'), ['5', '10', '25', '50', 'all'], true)
            ? $request->query('per_page')
            : '25';
        $page = $request->integer('page', 1);

        return view('sales.index', [
            'sales' => $action->execute($perPage, $page),
            'customers' => Customer::orderBy('name')->get(),
            'sellers' => Seller::where('active', true)->orderBy('name')->get(),
            'products' => Product::with('stocks')->orderBy('name')->get(),
            'units' => Unit::where('active', true)->orderBy('name')->get(),
            'defaultUnit' => Unit::default(),
            'usdExchangeRate' => Setting::get('usd_exchange_rate'),
            'perPage' => $perPage,
        ]);
    }

    public function store(
        StoreSaleRequest $request,
        CreateSale $action
    ): RedirectResponse {
        $unit = Unit::findOrFail($request->validated('unit_id'));

        $action->execute($request, $unit, $request->user());

        return redirect()->route('sales.index')->with('success', 'Venda registrada.');
    }

    public function updateStatus(
        UpdateSaleStatusRequest $request,
        Sale $sale,
        UpdateSaleStatus $action
    ): RedirectResponse {
        $action->execute($request, $sale, $request->user());

        return redirect()->route('sales.index')->with('success', 'Status da venda atualizado.');
    }

    public function updateCustomer(
        UpdateSaleCustomerRequest $request,
        Sale $sale,
        UpdateSaleCustomer $action
    ): RedirectResponse {
        $action->execute($request, $sale);

        return redirect()->route('sales.index')->with('success', 'Cliente da venda atualizado.');
    }

    public function danfe(Sale $sale, QrCodeGenerator $qrCodeGenerator): View
    {
        abort_unless($sale->nfce?->status === 'authorized', 404);

        $sale->load('items.product', 'customer', 'seller', 'payments', 'nfce');

        return view('nfce.danfe', [
            'sale' => $sale,
            'nfce' => $sale->nfce,
            'emitente' => config('nfce.emitente'),
            'paymentLabels' => config('payments.methods'),
            'qrCodeSvg' => $qrCodeGenerator->svg($sale->nfce->qrcode_url),
        ]);
    }

    public function emitNfce(Sale $sale, EmitNfce $action): RedirectResponse
    {
        $sale->load('items.product', 'customer', 'unit', 'payments');

        $nfce = $action->execute($sale);

        if ($nfce->status === 'authorized' && $sale->status !== 'invoiced') {
            $sale->update(['status' => 'invoiced']);
        }

        return match ($nfce->status) {
            'authorized' => redirect()->route('sales.index')->with('success', 'NFC-e autorizada.'),
            'rejected' => redirect()->route('sales.index')->with('warning', "NFC-e rejeitada: {$nfce->motivo}"),
            default => redirect()->route('sales.index')->with('warning', "Falha ao emitir NFC-e: {$nfce->erro}"),
        };
    }
}
