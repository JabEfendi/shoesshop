<?php
/**
 * File: tests/Feature/ApplicationBootTest.php
 * Ringkasan: File ini memastikan aplikasi Laravel dapat boot melalui HTTP kernel seperti alur public/index.php, mencegah regresi error BindingResolutionException config saat request pertama.
 */


namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * File ini memastikan aplikasi Laravel dapat boot melalui HTTP kernel seperti alur public/index.
 */
class ApplicationBootTest extends TestCase
{
    /**
     * Kernel HTTP merespon request /login dengan status 200 mengikuti alur boot index.php.
     */
    public function test_http_kernel_boots_the_same_way_index_php_does(): void
    {
        // Reproduksi alur public/index.php / server.php: instance aplikasi baru,
        // kernel di-resolve lalu request di-handle sebelum harness tes sempat
        // mem-boot config. Dulu config() di bootstrap/app.php membuat request
        // fatal (BindingResolutionException: Target class [config]).
        $script = <<<'PHP'
putenv('SECURITY_CSP_ENABLED=true');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(Illuminate\Http\Request::create('/login', 'GET'));
echo $response->getStatusCode();
PHP;

        $result = Process::path(base_path())->timeout(120)->run([PHP_BINARY, '-r', $script]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame('200', trim($result->output()));
    }
}
