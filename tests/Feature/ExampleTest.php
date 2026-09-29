<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_utama_mengarah_ke_login_bagi_tamu(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
