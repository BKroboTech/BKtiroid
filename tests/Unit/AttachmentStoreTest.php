<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AttachmentStore;
use PHPUnit\Framework\TestCase;

final class AttachmentStoreTest extends TestCase
{
    // A valid 1×1 PNG.
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private string $dir;
    private string $src;

    protected function setUp(): void
    {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bkt-test-' . bin2hex(random_bytes(4));
        $this->dir = $base . DIRECTORY_SEPARATOR . 'uploads';
        $this->src = $base . DIRECTORY_SEPARATOR . 'src';
        mkdir($this->src, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach ([$this->dir, $this->src] as $d) {
            foreach (glob($d . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                unlink($f);
            }
            @rmdir($d);
        }
        @rmdir(dirname($this->dir));
    }

    private function file(string $name, string $content): string
    {
        $path = $this->src . DIRECTORY_SEPARATOR . $name;
        file_put_contents($path, $content);

        return $path;
    }

    public function testStoresPngAndPdfUnderRandomNames(): void
    {
        $store = new AttachmentStore($this->dir);
        $res = $store->store($this->file('a.png', (string) base64_decode(self::PNG)), 'Sonuç <script>.png', UPLOAD_ERR_OK, false);
        self::assertNull($res['error']);
        self::assertSame('image/png', $res['file']['mime']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $res['file']['stored_name']);
        self::assertSame('Sonuç script.png', $res['file']['original_name']);
        self::assertSame(64, strlen($res['file']['sha256']));
        self::assertNotNull($store->path($res['file']['stored_name']));

        $pdf = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";
        $res = $store->store($this->file('b.pdf', $pdf), 'tahlil.pdf', UPLOAD_ERR_OK, false);
        self::assertNull($res['error']);
        self::assertSame('application/pdf', $res['file']['mime']);

        $store->delete($res['file']['stored_name']);
        self::assertNull($store->path($res['file']['stored_name']));
        self::assertNull($store->path('../config/config.php'));
    }

    public function testRejectsDisguisedAndOversizedFiles(): void
    {
        $store = new AttachmentStore($this->dir);
        self::assertSame('lab.error.file_type', $store->store($this->file('x.png', '<html><script>alert(1)</script></html>'), 'x.png', UPLOAD_ERR_OK, false)['error']);
        self::assertSame('lab.error.file_type', $store->store($this->file('x.pdf', "\xFF\xD8\xFFnot really a jpeg"), 'x.pdf', UPLOAD_ERR_OK, false)['error']);
        self::assertSame('lab.error.file_size', $store->store($this->file('e.pdf', ''), 'e.pdf', UPLOAD_ERR_OK, false)['error']);
        self::assertSame('lab.error.file_size', $store->store('/nope', 'big.pdf', UPLOAD_ERR_INI_SIZE, false)['error']);
        self::assertSame('lab.error.file_upload', $store->store('/nope', 'a.pdf', UPLOAD_ERR_OK, false)['error']);
        $heic = "\x00\x00\x00\x18ftypheic\x00\x00\x00\x00mif1heic";
        $res = $store->store($this->file('p.heic', $heic), 'p.heic', UPLOAD_ERR_OK, false);
        self::assertContains($res['error'], ['lab.error.file_heic', 'lab.error.file_type'], 'A broken HEIC is never stored.');
    }
}
