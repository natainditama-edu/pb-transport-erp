<?php

use App\Libraries\IdentityPhotoStorage;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class IdentityPhotoStorageTest extends CIUnitTestCase
{
    private string $dir;
    private IdentityPhotoStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir     = sys_get_temp_dir() . '/pb-id-test-' . bin2hex(random_bytes(4));
        $this->storage = new IdentityPhotoStorage($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function testStoresJpegUnderRandomUuidName(): void
    {
        $name = $this->storage->storeFromPath($this->makeImage('png'));

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.jpg$/', $name);
        $path = $this->storage->pathFor($name);
        $this->assertNotNull($path);
        $this->assertSame('image/jpeg', (new finfo(FILEINFO_MIME_TYPE))->file($path));
    }

    public function testStripsExifMetadata(): void
    {
        $source = $this->makeImage('jpeg');
        // Insert an APP1 Exif segment with a GPS marker right after the JPEG SOI marker.
        $payload = "Exif\0\0GPS-LATITUDE-8.6705";
        $segment = "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
        $bytes   = file_get_contents($source);
        file_put_contents($source, substr($bytes, 0, 2) . $segment . substr($bytes, 2));
        $this->assertStringContainsString('GPS-LATITUDE', file_get_contents($source));

        $stored = file_get_contents($this->storage->pathFor($this->storage->storeFromPath($source)));

        $this->assertStringNotContainsString('Exif', $stored);
        $this->assertStringNotContainsString('GPS-LATITUDE', $stored);
    }

    public function testRejectsScriptDisguisedAsImage(): void
    {
        $fake = tempnam(sys_get_temp_dir(), 'pb') . '.jpg';
        file_put_contents($fake, '<?php echo "pwned"; ?>');

        $this->expectException(DomainException::class);
        try {
            $this->storage->storeFromPath($fake);
        } finally {
            unlink($fake);
        }
    }

    public function testRejectsUnsupportedImageType(): void
    {
        $gif = $this->makeImage('gif');

        $this->expectException(DomainException::class);
        $this->storage->storeFromPath($gif);
    }

    public function testPathForRefusesNamesItDidNotIssue(): void
    {
        $this->assertNull($this->storage->pathFor('../../.env'));
        $this->assertNull($this->storage->pathFor('photo.php'));
        $this->assertNull($this->storage->pathFor(null));
        $this->assertNull($this->storage->pathFor('0d2aa872-6605-4843-8032-8f29f1a3b782.jpg'));
    }

    public function testDownscalesLargeImages(): void
    {
        $name = $this->storage->storeFromPath($this->makeImage('png', 3200, 1000));
        [$w, $h] = getimagesize($this->storage->pathFor($name));

        $this->assertSame(IdentityPhotoStorage::MAX_EDGE, $w);
        $this->assertSame(500, $h);
    }

    private function makeImage(string $type, int $w = 120, int $h = 80): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
        $path = tempnam(sys_get_temp_dir(), 'pb') . '.' . $type;
        match ($type) {
            'png'  => imagepng($img, $path),
            'jpeg' => imagejpeg($img, $path),
            'gif'  => imagegif($img, $path),
        };
        imagedestroy($img);

        return $path;
    }
}
