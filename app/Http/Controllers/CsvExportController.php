<?php

namespace App\Http\Controllers;

use App\Enums\ExportType;
use App\Enums\Permission;
use App\Services\CsvExportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement d'un export CSV (admin, finance.view : les exports portent des montants).
 * Période « du … au … » inclusive, au plus 3 ans, jamais dans le futur.
 */
class CsvExportController extends Controller
{
    public const MAX_DAYS = 1096;

    public function __invoke(Request $request, string $type, CsvExportService $exports): StreamedResponse
    {
        Gate::authorize(Permission::FinanceView->value);

        $export = ExportType::tryFrom($type);
        abort_if($export === null, 404);

        $validated = $request->validate([
            'du' => ['required', 'date_format:Y-m-d', 'before_or_equal:au'],
            'au' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $from = CarbonImmutable::createFromFormat('!Y-m-d', $validated['du']) ?: CarbonImmutable::today();
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $validated['au']) ?: CarbonImmutable::today();
        abort_if($from->diffInDays($to) > self::MAX_DAYS, 422, 'Période trop longue (3 ans au plus).');

        return response()->streamDownload(
            function () use ($exports, $export, $from, $to): void {
                $stream = fopen('php://output', 'wb');
                if ($stream === false) {
                    return;
                }
                $exports->write($stream, $export, $from, $to);
                fclose($stream);
            },
            $exports->filename($export, $from, $to),
            ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff'],
        );
    }
}
