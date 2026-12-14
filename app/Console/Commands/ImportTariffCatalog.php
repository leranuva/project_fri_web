<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ImportTariffCatalog extends Command
{
    protected $signature = 'tariff:import {file : Ruta a un archivo JSON normalizado} {--source=COMEX 002-2023 : Identificador de la fuente}';

    protected $description = 'Importa el catálogo arancelario de referencia sin modificar productos ni tasas';

    public function handle(): int
    {
        $path = $this->argument('file');
        $contents = is_file($path) ? @file_get_contents($path) : false;

        if ($contents === false) {
            $this->error('No se pudo leer el catálogo.');

            return self::FAILURE;
        }

        $entries = json_decode($contents, true);
        $source = $this->option('source');
        $data = Validator::make(['entries' => $entries, 'source' => $source], [
            'source' => ['required', 'string', 'max:80'],
            'entries' => ['required', 'array', 'list', 'min:1'],
            'entries.*.code' => ['required', 'string', 'regex:/^(?:[0-9]{4}|[0-9]{6}|[0-9]{8}|[0-9]{10})$/D'],
            'entries.*.description' => ['required', 'string', 'max:10000'],
            'entries.*.context' => ['nullable', 'string', 'max:10000'],
            'entries.*.parent_code' => ['nullable', 'string', 'regex:/^(?:[0-9]{4}|[0-9]{6}|[0-9]{8})$/D'],
            'entries.*.unit' => ['nullable', 'string', 'max:64'],
            'entries.*.duty' => ['nullable', 'string', 'max:10000'],
            'entries.*.notes' => ['nullable', 'string', 'max:10000'],
            'entries.*.page' => ['required', 'integer', 'min:1', 'max:65535'],
        ])->validate();

        $codes = array_column($data['entries'], 'code');
        if (count($codes) !== count(array_unique($codes, SORT_STRING))) {
            $this->error('El catálogo contiene códigos duplicados.');

            return self::FAILURE;
        }

        // A source can be reimported, but must not silently replace a different edition.
        DB::transaction(function () use ($data): void {
            $source = $data['source'];
            $other = DB::table('tariff_entries')->where('source', '!=', $source)->exists();
            if ($other) {
                throw new \RuntimeException('El catálogo instalado pertenece a otra edición.');
            }

            foreach (array_chunk($data['entries'], 250) as $chunk) {
                $rows = array_map(function (array $entry) use ($source): array {
                    return [
                        'code' => $entry['code'],
                        'parent_code' => $entry['parent_code'] ?? null,
                        'description' => $entry['description'],
                        'context' => $entry['context'] ?? null,
                        'unit' => $entry['unit'] ?? null,
                        'duty' => $entry['duty'] ?? null,
                        'notes' => $entry['notes'] ?? null,
                        'search_text' => Str::lower(Str::ascii($entry['description'].' '.($entry['context'] ?? ''))),
                        'source' => $source,
                        'page' => $entry['page'],
                    ];
                }, $chunk);

                DB::table('tariff_entries')->upsert($rows, ['code'], [
                    'parent_code', 'description', 'context', 'unit', 'duty', 'notes', 'search_text', 'source', 'page',
                ]);
            }
        });

        $this->info(count($data['entries']).' entradas del arancel importadas.');

        return self::SUCCESS;
    }
}
