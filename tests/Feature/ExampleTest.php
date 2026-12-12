<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_root_to_default_locale_and_loads_home(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/en');

        $home = $this->get('/en');
        $home->assertStatus(200);
    }
}
