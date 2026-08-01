<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    // La home consulta la tabla products (ver routes/web.php) -- sin esto, sqlite
    // :memory: no tiene el esquema si este test corre solo o antes que cualquier
    // otro test con RefreshDatabase.
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/es');

        $response->assertStatus(200);
    }

    public function test_the_root_url_redirects_to_spanish_when_the_browser_locale_is_unsupported(): void
    {
        $response = $this->withHeaders(['Accept-Language' => 'fr'])->get('/');

        $response->assertRedirect('/es');
    }

    public function test_the_root_url_redirects_to_english_when_the_browser_prefers_it(): void
    {
        $response = $this->withHeaders(['Accept-Language' => 'en-US,en;q=0.9'])->get('/');

        $response->assertRedirect('/en');
    }
}
