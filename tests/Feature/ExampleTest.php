<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_to_purchase_orders_index(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('don-nhap.index'));
    }

    public function test_purchase_orders_index_renders_successfully(): void
    {
        $response = $this->get(route('don-nhap.index'));

        $response->assertStatus(200);
    }
}
