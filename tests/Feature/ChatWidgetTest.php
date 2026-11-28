<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.enabled' => true,
            'services.gemini.key' => 'test-only-key',
        ]);
    }

    public function test_client_layout_renders_accessible_chat_widget_and_guest_prompts(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('id="petstation-chat-dialog"', false)
            ->assertSee('aria-labelledby="petstation-chat-title"', false)
            ->assertSee('Hỏi PetStation')
            ->assertSee('Tìm thức ăn phù hợp cho bé')
            ->assertSee('Bảng giá Spa theo cân nặng')
            ->assertSee('Hướng dẫn thanh toán')
            ->assertDontSee('x-html', false)
            ->assertDontSee('Kiểm tra đơn hàng của tôi')
            ->assertDontSee('Lịch Spa sắp tới');
    }

    public function test_authenticated_widget_includes_owned_data_quick_prompts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('Kiểm tra đơn hàng của tôi')
            ->assertSee('Lịch Spa sắp tới');
    }

    public function test_widget_hydrates_escaped_session_history(): void
    {
        $response = $this->withSession([
            'petstation_chat.history' => [
                ['role' => 'user', 'text' => '<img src=x onerror=alert(1)>'],
                ['role' => 'assistant', 'text' => 'Nội dung an toàn'],
            ],
        ])->get(route('home'));

        $response->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('history', false)
            ->assertSee('x-text="message.text"', false);
    }

    public function test_disabled_feature_replaces_composer_with_safe_quick_links(): void
    {
        config(['services.gemini.enabled' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Trợ lý đang tạm nghỉ.')
            ->assertSee('Xem sản phẩm')
            ->assertSee('Dịch vụ Spa')
            ->assertDontSee('id="petstation-chat-input"', false)
            ->assertDontSee('Tìm thức ăn phù hợp cho bé');
    }
}
