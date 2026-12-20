<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_default_locale_is_portuguese(): void
    {
        $this->assertEquals('pt_BR', app()->getLocale());
        $this->assertEquals('pt_BR', config('app.locale'));
    }

    public function test_validation_messages_are_translated_to_portuguese(): void
    {
        $validator = Validator::make([], [
            'name' => 'required',
            'supplier' => 'required',
            'quantity' => 'required|numeric',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertEquals('O campo nome é obrigatório.', $validator->errors()->first('name'));
        $this->assertEquals('O campo fornecedor é obrigatório.', $validator->errors()->first('supplier'));
        $this->assertEquals('O campo quantidade é obrigatório.', $validator->errors()->first('quantity'));
    }

    public function test_filament_admin_panel_renders_portuguese_navigation(): void
    {
        $user = User::factory()->superAdmin()->create();

        $response = $this->actingAs($user)->get('/admin');

        $response->assertSuccessful();
        $response->assertSee('Painel');
        $response->assertSee('Inventário');
        $response->assertSee('Loja');
        $response->assertSee('Compras');
        $response->assertSee('Vendas');
    }

    public function test_filament_items_resource_displays_portuguese_table_columns(): void
    {
        $user = User::factory()->superAdmin()->create();
        Item::factory()->create(['name' => 'Teclado Mecânico']);

        $response = $this->actingAs($user)->get('/admin/items');

        $response->assertSuccessful();
        $response->assertSee('Teclado Mecânico');
        $response->assertSee('Comprados');
        $response->assertSee('Vendidos');
        $response->assertSee('Estoque');
        $response->assertSee('Nº de compras');
    }

    public function test_filament_purchases_resource_displays_portuguese_table_columns(): void
    {
        $user = User::factory()->superAdmin()->create();
        Purchase::factory()->withLine()->create(['supplier' => 'Distribuidora Tech']);

        $response = $this->actingAs($user)->get('/admin/purchases');

        $response->assertSuccessful();
        $response->assertSee('Distribuidora Tech');
        $response->assertSee('Fornecedor / Loja');
        $response->assertSee('Itens');
        $response->assertSee('Frete');
        $response->assertSee('Desconto');
        $response->assertSee('Custo Total');
    }
}
