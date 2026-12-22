<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ErrorLogTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/error-log-'.uniqid();
        File::ensureDirectoryExists($this->directory);
        config(['logging.channels.daily.path' => $this->directory.'/laravel.log']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_errors_are_grouped_by_where_they_were_thrown()
    {
        $this->log('2026-12-08', $this->entry('08:00:00', 'No phone 1', 'ERR-AAAAA1')."[stacktrace]\n#0 /var/www/public/index.php(20): handle()\n\"}\n");
        $this->log('2026-12-09', $this->entry('09:00:00', 'No phone 2', 'ERR-AAAAA2')
            ."[2026-12-09 10:00:00] production.INFO: Signed in\n[2026-12-09 11:00:00] production.CRITICAL: Disk full\n");

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/errors')
            ->assertOk()
            ->assertSeeInOrder(['Disk full', 'No phone 2', 'RuntimeException · app/Shop.php:12', 'ERR-AAAAA2, ERR-AAAAA1'])
            ->assertSee('2 times')
            ->assertDontSee('No phone 1')
            ->assertDontSee('Signed in');
    }

    public function test_an_error_reported_by_the_app_is_listed()
    {
        config(['logging.default' => 'daily']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/error-test')->assertStatus(500);

        $this->get('/admin/errors')->assertSee('Test error triggered from the admin zone.')->assertSee('app/Http/Controllers/ShopController.php:')->assertSee('ERR-');
    }

    public function test_only_the_real_admin_sees_the_log()
    {
        $this->get('/admin/errors')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/errors')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'demo_admin']))->get('/admin/errors')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/errors')->assertOk()->assertSee('No errors in the log.');
    }

    private function entry($time, $message, $reference)
    {
        $file = base_path('app/Shop.php');

        return '[2026-12-0'.(str_starts_with($time, '08') ? 8 : 9)." $time] production.ERROR: $message "
            .'{"reference":"'.$reference.'","exception":"[object] (RuntimeException(code: 0): '.$message.' at '.$file.':12)'."\n";
    }

    private function log($day, $content)
    {
        File::put($this->directory."/laravel-$day.log", $content);
    }
}
