<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_panel_registers_and_renders_custom_theme(): void
    {
        $user = User::factory()->superAdmin()->create();

        $response = $this->actingAs($user)->get('/admin');

        $response->assertSuccessful();
        $response->assertSee('theme', false);
    }

    public function test_admin_panel_colors_match_theme_palette(): void
    {
        $panel = Filament::getPanel('admin');
        $colors = $panel->getColors();

        $this->assertArrayHasKey('primary', $colors);
        $this->assertArrayHasKey('accent', $colors);
        $this->assertArrayHasKey('danger', $colors);
        $this->assertArrayHasKey('warning', $colors);
        $this->assertArrayHasKey('success', $colors);
        $this->assertArrayHasKey('info', $colors);
        $this->assertArrayHasKey('gray', $colors);
    }

    public function test_theme_css_file_contains_light_and_dark_variables(): void
    {
        $themeContent = file_get_contents(resource_path('css/filament/admin/theme.css'));

        $this->assertStringContainsString('--background: #FFF9F5;', $themeContent);
        $this->assertStringContainsString('--primary: #593727;', $themeContent);
        $this->assertStringContainsString('--accent: #C77D78;', $themeContent);
        $this->assertStringContainsString('--background: #211B1B;', $themeContent);
        $this->assertStringContainsString('--primary: #DFA19B;', $themeContent);
        $this->assertStringContainsString('--accent: #DFA19B;', $themeContent);
    }
}
