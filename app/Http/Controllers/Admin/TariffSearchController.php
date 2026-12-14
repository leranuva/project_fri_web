<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\TariffCatalogSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TariffSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $text = trim($request->validate(['q' => ['required', 'string', 'max:100']])['q']);
        $query = DB::table('tariff_entries');
        $fields = ['code', 'description', 'context', 'unit', 'duty', 'notes', 'source', 'page'];

        TariffCatalogSearch::apply($query, $text, $request->boolean('children'));

        return response()->json($query->orderBy('code')->limit(30)->get($fields));
    }
}
