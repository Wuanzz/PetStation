<?php

namespace Tests\Feature;

use App\Models\User;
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

    public function test_client_layout_renders_monochrome_footer_with_valid_links(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, preg_match('/<footer\b[^>]*>.*?<\/footer>/s', $html, $matches));
        $footerHtml = $matches[0];

        $this->assertStringContainsString('bg-slate-950', $footerHtml);
        $this->assertStringContainsString('border-t border-slate-800/80', $footerHtml);
        $this->assertStringNotContainsString('href="#"', $footerHtml);
        $this->assertStringNotContainsString('bg-orange-', $footerHtml);
        $this->assertStringNotContainsString('text-orange-', $footerHtml);
        $this->assertStringNotContainsString('text-teal-', $footerHtml);
        $this->assertStringNotContainsString('rounded-xl', $footerHtml);

        $expectedTexts = [
            'PetStation',
            'Hệ thống cung cấp sản phẩm chăm sóc thú cưng chính hãng và dịch vụ Spa chuẩn quy trình tại TP. Hồ Chí Minh.',
            'Hỗ trợ thanh toán: Tiền mặt (COD) • Chuyển khoản VietQR • Cổng VNPay',
            'Khám phá',
            'Trang chủ',
            'Cửa hàng sản phẩm',
            'Dịch vụ Spa',
            'Giỏ hàng',
            'Tài khoản &amp; Tiện ích',
            'Hồ sơ thú cưng',
            'Lịch sử đơn hàng',
            'Lịch hẹn Spa của tôi',
            'Thông tin &amp; Hỗ trợ',
            'TP. Hồ Chí Minh, Việt Nam',
            '08:30 – 20:30 (Thứ 2 – Chủ nhật)',
            'Tư vấn trực tuyến 24/7 qua Trợ lý AI ngay trên website.',
            '© ' . date('Y') . ' PetStation. Bảo lưu mọi quyền.',
            'Chăm sóc tận tâm • Minh bạch &amp; An toàn',
        ];

        foreach ($expectedTexts as $text) {
            $this->assertStringContainsString($text, $footerHtml);
        }

        $expectedUrls = [
            route('home'),
            route('shop.index'),
            route('spa.index'),
            route('cart.index'),
            route('my-pets.index'),
            route('my-orders.index'),
            route('my-appointments.index'),
        ];

        foreach ($expectedUrls as $url) {
            $this->assertStringContainsString('href="' . $url . '"', $footerHtml);
        }
    }

    public function test_client_footer_links_work_for_guests_and_authenticated_customers(): void
    {
        foreach ([
            route('home'),
            route('shop.index'),
            route('spa.index'),
            route('cart.index'),
        ] as $publicUrl) {
            $this->get($publicUrl)->assertOk();
        }

        foreach ([
            route('my-pets.index'),
            route('my-orders.index'),
            route('my-appointments.index'),
        ] as $protectedUrl) {
            $this->get($protectedUrl)->assertRedirect(route('login'));
        }

        $customer = User::factory()->create();

        foreach ([
            route('my-pets.index'),
            route('my-orders.index'),
            route('my-appointments.index'),
        ] as $protectedUrl) {
            $this->actingAs($customer)->get($protectedUrl)->assertOk();
        }
    }
}
