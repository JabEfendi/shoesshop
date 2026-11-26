<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class ApplicationBootTest extends TestCase
{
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
