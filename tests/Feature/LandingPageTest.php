<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_root_shows_the_brand_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Feito a quatro mãos')
            ->assertSee('Pra quem a gente faz')
            ->assertSee('Como encomendar');
    }

    public function test_landing_page_has_no_link_to_the_staff_area(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('/admin')
            ->assertDontSee('/painel');
    }

    public function test_landing_page_shows_configured_contacts(): void
    {
        config([
            'landing.whatsapp' => '(11) 99999-0000',
            'landing.whatsapp_url' => 'https://wa.me/5511999990000',
            'landing.instagram' => 'geegee.botons',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('WhatsApp (11) 99999-0000')
            ->assertSee('href="https://wa.me/5511999990000"', false)
            ->assertSee('@geegee.botons');
    }
}
