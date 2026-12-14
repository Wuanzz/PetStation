<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HttpsUrlTest extends TestCase
{
    use RefreshDatabase;

    public static function urlSchemes(): array
    {
        return [
            'https app url behind http origin' => ['https', false, 'https'],
            'vercel with http app url' => ['http', true, 'https'],
            'local http' => ['http', false, 'http'],
        ];
    }

    #[DataProvider('urlSchemes')]
    public function test_generated_urls_follow_https_configuration(string $configuredScheme, bool $vercel, string $expectedScheme): void
    {
        config(['app.url' => "$configuredScheme://petstation.test", 'app.vercel' => $vercel]);
        URL::forceScheme(null);
        (new AppServiceProvider($this->app))->boot();
        $expected = "$expectedScheme://petstation.test";

        // No forwarded headers: simulate the HTTP origin used by the community runtime.
        $this->get('http://petstation.test/')
            ->assertOk()
            ->assertSee('href="'.$expected.'/build/', false);
        $this->assertSame($expected.'/dashboard', route('dashboard'));
        $this->assertSame($expected.'/build/test.css', asset('build/test.css'));
        $this->get('http://petstation.test/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.$expected.'</loc>', false);

        $user = User::factory()->create();
        $this->post('http://petstation.test/login', [
            'email' => $user->email, 'password' => 'password',
        ])->assertRedirect($expected.'/dashboard');
    }
}
