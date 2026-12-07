<?php
/**
 * File: tests/Unit/PublicFileResolverTest.php
 * Ringkasan: File ini menguji resolver file statis di server.php untuk memblokir path traversal, file source PHP, dan file tersembunyi, sambil tetap melayani aset publik yang valid.
 */


namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Regresi untuk celah path traversal di server.php:
 * `/%2e%2e%2f.env`, `..%2fstorage/...`, dan file source PHP tidak boleh
 * pernah dilayani sebagai file statis.
 */
class PublicFileResolverTest extends TestCase
{
    private string $root;
    private $resolve;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'shoesshop-router-'.bin2hex(random_bytes(6));

        mkdir($this->root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'assets', 0777, true);
        mkdir($this->root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app', 0777, true);
        mkdir($this->root.DIRECTORY_SEPARATOR.'.git', 0777, true);

        file_put_contents($this->root.DIRECTORY_SEPARATOR.'.env', 'APP_KEY=SECRET');
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'.git'.DIRECTORY_SEPARATOR.'config', 'secret');
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'private.jpg', 'PRIVATE');
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'index.php', '<?php echo 1;');
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'app.js', 'ok');
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'robots.txt', 'robots');

        $this->resolve = require dirname(__DIR__, 2).'/bootstrap/public-file-resolver.php';
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->root);

        parent::tearDown();
    }

    /**
     * Resolver melayani file statis publik yang valid seperti aset JS dan robots.txt.
     */
    public function test_serves_real_public_files(): void
    {
        $resolver = $this->resolve;

        $this->assertSame(
            realpath($this->root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'app.js'),
            $resolver($this->root.DIRECTORY_SEPARATOR.'public', '/assets/app.js'),
        );

        $this->assertSame(
            realpath($this->root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'robots.txt'),
            $resolver($this->root.DIRECTORY_SEPARATOR.'public', '/robots.txt'),
        );
    }

    /**
     * Resolver memblokir berbagai varian path traversal termasuk encoded dan null byte.
     */
    public function test_blocks_path_traversal_variants(): void
    {
        $resolver = $this->resolve;
        $public = $this->root.DIRECTORY_SEPARATOR.'public';

        foreach ([
            '/%2e%2e%2f.env',
            '/../.env',
            '/..%2f.env',
            '/%2e%2e/.env',
            '/..%5c.env',
            '/%2e%2e%5c.env',
            '/%2e%2e%2f.git%2fconfig',
            '/%2e%2e%2fstorage%2fapp%2fprivate.jpg',
            '/../../../../etc/passwd',
            "/\0.env",
        ] as $uri) {
            $this->assertNull($resolver($public, $uri), "URI harus ditolak: {$uri}");
        }
    }

    /**
     * Resolver memblokir source PHP dan file tersembunyi seperti .htaccess.
     */
    public function test_blocks_php_source_and_hidden_files(): void
    {
        $resolver = $this->resolve;
        $public = $this->root.DIRECTORY_SEPARATOR.'public';

        $this->assertNull($resolver($public, '/index.php'));

        file_put_contents($public.DIRECTORY_SEPARATOR.'.htaccess', 'deny');

        $this->assertNull($resolver($public, '/.htaccess'));
    }

    /**
     * Resolver memblokir URI root dan string kosong.
     */
    public function test_blocks_root_and_empty_uri(): void
    {
        $resolver = $this->resolve;
        $public = $this->root.DIRECTORY_SEPARATOR.'public';

        $this->assertNull($resolver($public, '/'));
        $this->assertNull($resolver($public, ''));
    }

    private function deleteDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($path);
    }
}
