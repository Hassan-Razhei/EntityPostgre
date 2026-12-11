<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class MediaStreamTraversalTest extends TestCase
{
    private string $publicDir;

    private string $secretFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publicDir = storage_path('app/public/p0-stream-test');
        $this->secretFile = storage_path('app/p0-secret.txt');

        if (! is_dir($this->publicDir)) {
            mkdir($this->publicDir, 0777, true);
        }

        file_put_contents($this->publicDir.'/sample.mp4', 'video-bytes');
        file_put_contents($this->secretFile, 'TOP-SECRET');
    }

    protected function tearDown(): void
    {
        @unlink($this->publicDir.'/sample.mp4');
        @unlink($this->secretFile);

        if (is_dir($this->publicDir)) {
            @rmdir($this->publicDir);
        }

        parent::tearDown();
    }

    public function test_valid_media_file_is_served(): void
    {
        $response = $this->get('/stream/videos/p0-stream-test/sample.mp4');

        $response->assertOk();
        $this->assertSame('video-bytes', $response->streamedContent());
    }

    public function test_encoded_parent_traversal_is_rejected(): void
    {
        $this->get('/stream/videos/..%2Fp0-secret.txt')->assertNotFound();
        $this->get('/stream/videos/%2e%2e%2fp0-secret.txt')->assertNotFound();
    }

    public function test_absolute_path_is_rejected(): void
    {
        $this->get('/stream/videos/%2Fetc%2Fpasswd')->assertNotFound();
    }
}
