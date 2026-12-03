<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Services\ExpenseService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement d'un justificatif de dépense : fichier sur le disque privé, servi seulement
 * après autorisation (ExpensePolicy::view). Jamais d'URL publique (CLAUDE.md, section 8).
 */
class ExpenseAttachmentController extends Controller
{
    public function __invoke(int $expense, ExpenseRepositoryInterface $expenses): StreamedResponse
    {
        $model = $expenses->findOrFail($expense);
        Gate::authorize('view', $model);

        $path = $model->attachment_path;
        abort_if($path === null || ! Storage::disk(ExpenseService::DISK)->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        // inline : PDF et images s'ouvrent dans le navigateur ; nom neutre, sans donnée saisie.
        return Storage::disk(ExpenseService::DISK)->response($path, "justificatif-depense-{$model->id}.{$extension}", [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
