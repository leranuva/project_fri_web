<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTariffPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_find_and_assign_a_tariff_without_using_its_duty(): void
    {
        $this->withoutVite();

        DB::table('tariff_entries')->insert([
            [
                'code' => '8471',
                'description' => 'Máquinas automáticas',
                'search_text' => 'maquinas automaticas',
                'source' => 'COMEX 002-2023',
                'page' => 340,
                'duty' => null,
            ],
            [
                'code' => '8471300000',
                'description' => 'Máquinas portátiles',
                'search_text' => 'maquinas portatiles',
                'source' => 'COMEX 002-2023',
                'page' => 340,
                'duty' => '0',
            ],
        ]);

        $catalogRoute = route('admin.tariff-catalog.index');
        $this->get($catalogRoute)->assertRedirect(route('login'));
        $this->getJson(route('admin.tariff-catalog.search', ['q' => '84.71']))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get($catalogRoute)->assertOk()->assertSee('Arancel del Ecuador')->assertSee('84.71');
        $this->get(route('admin.tariff-catalog.index', ['chapter' => '84', 'level' => '10', 'q' => 'portátil']))
            ->assertOk()->assertSee('8471.30.00.00')->assertDontSee('Máquinas automáticas');
        $this->get(route('admin.tariff-catalog.index', ['parent' => '8471']))
            ->assertOk()->assertSee('8471.30.00.00');
        $this->get(route('admin.products.create'))->assertOk()->assertSee('Buscar partida o subpartida');
        $this->getJson(route('admin.tariff-catalog.search', ['q' => '84.71']))
            ->assertOk()->assertJsonCount(2);
        $this->getJson(route('admin.tariff-catalog.search', ['q' => '84.71', 'children' => 1]))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.code', '8471300000');
        $this->getJson(route('admin.tariff-catalog.search', ['q' => 'máquinas portátiles']))
            ->assertOk()->assertJsonPath('0.code', '8471300000');

        $fields = [
            'key' => 'portatil-prueba',
            'name' => 'Portátil',
            'ad_valorem' => '0.25',
            'arancel_especifico' => '3.50',
            'arancel_code' => 'manual',
            'tariff_entry_code' => '8471300000',
        ];
        $this->post(route('admin.products.store'), $fields)->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('key', $fields['key'])->firstOrFail();
        $this->assertSame('8471.30.00', $product->arancel_code);
        $this->assertSame('8471.30.00.00', $product->arancel_subpartida);
        $this->assertSame('0.2500', $product->ad_valorem);
        $this->assertEquals(3.50, $product->arancel_especifico);

        $edit = route('admin.products.edit', $product);
        $this->get($edit)->assertOk()->assertSee('Quitar vínculo y editar códigos');
        $this->from($edit)->patch(route('admin.products.update', $product), array_replace($fields, [
            'tariff_entry_code' => '8471',
        ]))->assertSessionHasErrors('tariff_entry_code');

        $this->patch(route('admin.products.update', $product), array_replace($fields, [
            'tariff_entry_code' => null,
            'arancel_subpartida' => 'manual',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertNull($product->tariff_entry_code);
        $this->assertSame('manual', $product->arancel_subpartida);
        $this->assertSame('0.2500', $product->ad_valorem);
    }
}
