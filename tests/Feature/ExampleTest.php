<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_first_launch_redirects_to_local_business_setup(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('business.getRegister'));
    }

    public function test_first_run_business_registration_page_is_renderable(): void
    {
        $response = $this->get(route('business.getRegister'));

        $response->assertOk();
    }

    public function test_login_page_is_renderable(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }

    public function test_uploads_are_served_from_persistent_local_storage(): void
    {
        Storage::disk('local')->put('test-offline-upload.txt', 'offline-upload-ok');

        $expectedPath = Storage::disk('local')->path('test-offline-upload.txt');

        try {
            $response = $this->get('/uploads/test-offline-upload.txt');

            $response->assertOk();
            $this->assertInstanceOf(\\Symfony\\Component\\HttpFoundation\\BinaryFileResponse::class, $response->baseResponse);
            $this->assertSame(realpath($expectedPath), realpath($response->baseResponse->getFile()->getPathname()));
            $this->assertSame('offline-upload-ok', file_get_contents($expectedPath));
        } finally {
            Storage::disk('local')->delete('test-offline-upload.txt');
        }
    }

    public function test_upload_route_rejects_path_traversal(): void
    {
        $response = $this->get('/uploads/%2e%2e%2f.env');

        $response->assertNotFound();
    }
}
