<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Services\FarmSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Facture PDF d'une vente confirmée (ou annulée, marquée « ANNULÉE »). Un brouillon n'a pas
 * de facture : il n'a pas encore de numéro. Accès : SalePolicy::view.
 */
class SaleInvoiceController extends Controller
{
    public function __invoke(int $sale, SaleRepositoryInterface $sales, FarmSettingService $settings): Response
    {
        $model = $sales->findOrFail($sale);
        Gate::authorize('view', $model);
        abort_if($model->status === SaleStatus::Draft, 404);

        $logo = public_path('images/logo.png');

        return Pdf::loadView('pdf.invoice', [
            'sale' => $model,
            'farm' => $settings->get(),
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo)) : null,
        ])->setPaper('a4')->stream("facture-{$model->number}.pdf");
    }
}
