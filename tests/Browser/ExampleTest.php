<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    /**
     * Halaman awal mengarahkan tamu ke formulir login MedStock.id.
     */
    public function test_login_page_renders_in_browser(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->waitForText('Selamat datang kembali')
                ->assertSee('MedStock.id')
                ->assertSee('Masuk');
        });
    }
}
