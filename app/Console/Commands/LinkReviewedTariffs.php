<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LinkReviewedTariffs extends Command
{
    protected $signature = 'tariff:link-reviewed {--apply : Guarda los vínculos revisados}';

    protected $description = 'Revisa o aplica los vínculos confirmados con el catálogo COMEX 002-2023';

    public function handle(): int
    {
        $reviewed = json_decode(
            file_get_contents(database_path('data/comex-002-2023-product-links.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $apply = $this->option('apply');
        $counts = DB::transaction(function () use ($reviewed, $apply): array {
            $counts = ['ready' => 0, 'linked' => 0, 'pending' => 0];
            $codes = DB::table('tariff_entries')->where('source', 'COMEX 002-2023')
                ->whereIn('code', array_column($reviewed, 'tariff_entry_code'))
                ->pluck('code')->all();

            foreach ($reviewed as $entry) {
                $query = DB::table('products')->where('key', $entry['key']);
                if ($apply) {
                    $query->lockForUpdate();
                }
                $product = $query->first(['id', 'arancel_code', 'arancel_subpartida', 'tariff_entry_code']);
                $code = $entry['tariff_entry_code'];

                if (! $product
                    || $product->arancel_code !== $entry['arancel_code']
                    || $product->arancel_subpartida !== $entry['arancel_subpartida']
                    || ! in_array($code, $codes, true)
                    || ($product->tariff_entry_code !== null && $product->tariff_entry_code !== $code)) {
                    $counts['pending']++;

                    continue;
                }

                if ($product->tariff_entry_code === $code) {
                    $counts['linked']++;

                    continue;
                }

                $counts['ready']++;
                if ($apply) {
                    DB::table('products')->where('id', $product->id)->update(['tariff_entry_code' => $code]);
                }
            }

            return $counts;
        });

        $label = $apply ? 'Vínculos aplicados' : 'Vínculos listos para aplicar';
        $this->info($label.': '.$counts['ready']);
        $this->line('Ya vinculados: '.$counts['linked']);
        $this->line('Omitidos por diferencias o datos ausentes: '.$counts['pending']);

        return self::SUCCESS;
    }
}
