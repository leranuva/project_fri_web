<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\TariffCatalogSearch;
use App\Support\ThemePalette;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TariffCatalogController extends Controller
{
    private const SOURCE_FILE = 'tariffs/arancel-comex-002-2023.pdf';
    private const BOOK_DIRECTORY = 'app/private/tariffs/book';

    public function index(Request $request): View
    {
        $levels = [4 => 'Partida', 6 => 'Subpartida SA', 8 => 'Subpartida NANDINA', 10 => 'Subpartida nacional'];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'chapter' => ['nullable', 'string', 'regex:/^[0-9]{2}$/D'],
            'level' => ['nullable', Rule::in(array_map('strval', array_keys($levels)))],
            'parent' => ['nullable', 'string', 'regex:/^(?:[0-9]{4}|[0-9]{6}|[0-9]{8})$/D'],
        ]);
        $catalog = DB::table('tariff_entries');
        $chapters = (clone $catalog)->selectRaw('SUBSTR(code, 1, 2) as chapter')
            ->distinct()->orderBy('chapter')->pluck('chapter');
        $query = clone $catalog;
        $text = trim($filters['q'] ?? '');

        if ($text !== '') {
            TariffCatalogSearch::apply($query, $text);
        }
        if (isset($filters['chapter'])) {
            $query->where('code', 'like', $filters['chapter'].'%');
        }
        if (isset($filters['level'])) {
            $query->whereRaw('LENGTH(code) = ?', [(int) $filters['level']]);
        }

        $parent = null;
        if (isset($filters['parent'])) {
            $parent = (clone $catalog)->where('code', $filters['parent'])->first(['code', 'description']);
            abort_unless($parent, 404);
            TariffCatalogSearch::apply($query, $parent->code, true);
        }

        $entries = $query->orderBy('code')->paginate(25)->withQueryString()
            ->through(function (object $entry): object {
                $entry->display_code = self::displayCode($entry->code);

                return $entry;
            });
        $hasPdf = Storage::disk('local')->exists(self::SOURCE_FILE);

        $hasBook = is_file(storage_path(self::BOOK_DIRECTORY.'/index.html'));

        return view('admin.tariff-catalog.index', compact('entries', 'chapters', 'levels', 'filters', 'parent', 'hasPdf', 'hasBook'));
    }

    public function book(?string $asset = null): BinaryFileResponse
    {
        $asset ??= 'index.html';
        abort_unless(preg_match('/\A(?:[A-Za-z0-9_~-][A-Za-z0-9_.~-]*\/)*[A-Za-z0-9_~-][A-Za-z0-9_.~-]*\z/D', $asset), 404);

        $types = [
            'html' => 'text/html; charset=UTF-8',
            'js' => 'text/javascript; charset=UTF-8',
            'css' => 'text/css; charset=UTF-8',
            'json' => 'application/json',
            'webmanifest' => 'application/manifest+json',
            'png' => 'image/png',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'txt' => 'text/plain; charset=UTF-8',
        ];
        $type = $types[pathinfo($asset, PATHINFO_EXTENSION)] ?? null;
        $directory = realpath(storage_path(self::BOOK_DIRECTORY));
        abort_unless($directory && $type, 404);
        $path = realpath($directory.DIRECTORY_SEPARATOR.$asset);
        abort_unless($path && str_starts_with($path, $directory.DIRECTORY_SEPARATOR) && is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function bookTheme(): Response
    {
        $variables = ThemePalette::cssVariables(app('branding.theme-palette'));

        return response(":root { $variables }", 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function document(): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists(self::SOURCE_FILE), 404);

        return response()->file($disk->path(self::SOURCE_FILE), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Arancel-COMEX-002-2023.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private static function displayCode(string $code): string
    {
        return strlen($code) === 4
            ? implode('.', str_split($code, 2))
            : substr($code, 0, 4).'.'.implode('.', str_split(substr($code, 4), 2));
    }
}
