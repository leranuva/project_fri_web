<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TariffSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $text = trim($request->validate(['q' => ['required', 'string', 'max:100']])['q']);
        $query = DB::table('tariff_entries');
        $fields = ['code', 'description', 'context', 'unit', 'duty', 'notes', 'source', 'page'];

        if (preg_match('/^[0-9.\s]+$/D', $text)) {
            $code = preg_replace('/[^0-9]/', '', $text);
            if (strlen($code) < 2 || strlen($code) > 10) {
                return response()->json([]);
            }
            $query->where('code', 'like', $code.'%');
            if ($request->boolean('children')) {
                $query->where('code', '!=', $code);
            }
        } else {
            $terms = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($text)), -1, PREG_SPLIT_NO_EMPTY);
            $terms = array_values(array_filter($terms, fn (string $term): bool => strlen($term) >= 2));
            if ($terms === []) {
                return response()->json([]);
            }
            foreach (array_slice($terms, 0, 8) as $term) {
                $query->where('search_text', 'like', '%'.$term.'%');
            }
        }

        return response()->json($query->orderBy('code')->limit(30)->get($fields));
    }
}
