<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_reachable_for_guests(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Nos produits alimentaires');
    }
}
