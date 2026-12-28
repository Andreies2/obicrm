<?php

namespace Modules\Billing\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Billing\Models\Invoice;
use Modules\Billing\Services\ClientBankExchangeParser;
use Modules\Counterparties\Models\Company;

class OneCIntegrationController extends Controller
{
    public function companies(): JsonResponse
    {
        return response()->json([
            'data' => Company::all(['id', 'name', 'inn', 'kpp', 'ogrn', 'legal_address', 'balance']),
        ]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $query = Invoice::with(['ownCompany:id,name,inn', 'company:id,name,inn', 'items']);
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return response()->json(['data' => $query->latest('id')->limit(200)->get()]);
    }

    public function uploadBankExchange(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        if (empty($raw) && $request->hasFile('file')) {
            $raw = file_get_contents($request->file('file')->getRealPath());
        }

        $stats = ClientBankExchangeParser::importFromContent((string) $raw);
        return response()->json(['status' => 'ok', 'result' => $stats]);
    }
}