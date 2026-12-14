<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TariffReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:review,missing'],
        ]);
        $source = json_decode(
            file_get_contents(database_path('data/tariff-review-report.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $review = $source['review'];
        $missingNotes = $source['missing'];

        $products = Product::active()->orderBy('name')->get([
            'id', 'key', 'name', 'arancel_code', 'arancel_subpartida', 'description',
        ]);
        $digits = static fn (?string $value): string => preg_replace('/\D/', '', $value ?? '');
        $nationalCodes = $products->pluck('arancel_subpartida')->map($digits)
            ->filter(fn (string $code) => strlen($code) === 10)->unique()->values();
        $catalog = DB::table('tariff_entries')->whereIn('code', $nationalCodes)
            ->pluck('description', 'code');

        $entries = $products->flatMap(function (Product $product) use ($review, $missingNotes, $digits, $catalog) {
            $classification = $catalog->get($digits($product->arancel_subpartida));
            $case = $review[$product->key] ?? null;
            $missing = $digits($product->arancel_code) === '' || $digits($product->arancel_subpartida) === '';

            if ($case && ($classification === null || $digits($case['audited_subheading']) === $digits($product->arancel_subpartida))) {
                return [[
                    'product' => $product,
                    'status' => 'review',
                    'problem' => $case['problem'],
                    'needed' => $case['needed'],
                    'classification' => $classification,
                    'missing' => $missing,
                ]];
            }

            if ($missing) {
                $fields = match (true) {
                    $digits($product->arancel_code) === '' && $digits($product->arancel_subpartida) === '' => 'el código arancelario y la subpartida',
                    $digits($product->arancel_code) === '' => 'el código arancelario',
                    default => 'la subpartida',
                };
                return [[
                    'product' => $product,
                    'status' => 'missing',
                    'problem' => "La ficha activa no tiene registrado $fields.",
                    'needed' => $missingNotes[$product->key]
                        ?? ($product->description ?: 'Identificar el producto con una ficha técnica que indique su función, composición y configuración.'),
                    'classification' => $classification,
                    'missing' => true,
                ]];
            }

            return [];
        });

        $counts = [
            'review' => $entries->where('status', 'review')->count(),
            'missing' => $entries->where('missing', true)->count(),
        ];
        $query = Str::lower(Str::ascii(trim($filters['q'] ?? '')));
        $status = $filters['status'] ?? '';
        $rows = $entries->filter(function (array $entry) use ($query, $status): bool {
            $product = $entry['product'];
            $text = implode(' ', [$product->name, $product->key, $product->arancel_code, $product->arancel_subpartida]);

            return ($status === '' || ($status === 'missing' ? $entry['missing'] : $entry['status'] === 'review'))
                && ($query === '' || str_contains(Str::lower(Str::ascii($text)), $query));
        });

        return view('admin.tariff-report.index', compact('rows', 'counts', 'filters'));
    }
}
