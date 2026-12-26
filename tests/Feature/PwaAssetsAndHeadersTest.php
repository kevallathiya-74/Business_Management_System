<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaAssetsAndHeadersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_webmanifest_is_valid_and_all_icons_exist(): void
    {
        $path = public_path('manifest.webmanifest');
        $this->assertFileExists($path);

        $manifest = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($manifest);
        $this->assertSame('Aarambh Billing', $manifest['name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $iconFile = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($iconFile, "Missing icon: {$icon['src']}");
        }
    }

    public function test_service_worker_and_offline_fallback_exist_with_safe_rules(): void
    {
        $swPath = public_path('sw.js');
        $offlinePath = public_path('offline.html');

        $this->assertFileExists($swPath);
        $this->assertFileExists($offlinePath);

        $sw = (string) file_get_contents($swPath);
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("caches.match('/offline.html')", $sw);

        $offline = (string) file_get_contents($offlinePath);
        $this->assertStringContainsString('Aarambh Billing', $offline);
    }

    public function test_guest_and_authenticated_layouts_include_pwa_meta_and_manifest(): void
    {
        $guest = $this->get('/');
        $guest->assertOk();
        $guest->assertSee('manifest.webmanifest');
        $guest->assertSee('apple-touch-icon.png');
        $guest->assertSee('name="theme-color"', false);

        $admin = User::where('email', 'admin@bms.local')->firstOrFail();
        $auth = $this->actingAs($admin)->get(route('dashboard'));
        $auth->assertOk();
        $auth->assertSee('manifest.webmanifest');
        $auth->assertSee('apple-touch-icon.png');
        $auth->assertSee('name="theme-color"', false);
        $auth->assertSee('data-app-version', false);
        $auth->assertSee('Update now');
        $auth->assertSee('$store.pwa.isInstalled && $store.pwa.updateAvailable', false);

        $versionJson = json_decode((string) file_get_contents(public_path('build/version.json')), true);
        $this->assertIsArray($versionJson);
        $this->assertSame('v1.0.0', $versionJson['version']);
        $this->assertSame('1.0.0', $versionJson['semver']);
        $auth->assertSee($versionJson['version']);
    }
}
