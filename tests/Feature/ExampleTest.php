<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_client_layout_does_not_render_removed_top_announcement_bar(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertDontSee('Miễn phí vận chuyển cho đơn từ 399.000đ', false)
            ->assertDontSee('399.000đ', false)
            ->assertDontSee('Đặt lịch Spa trực tuyến', false)
            ->assertSee('sticky top-0', false);
    }
}
