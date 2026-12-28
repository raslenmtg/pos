<?php

namespace Tests\\Feature;

use Tests\\TestCase;

class ExampleTest extends TestCase
{
    public function test_first_launch_redirects_to_local_business_setup(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('business.getRegister'));
    }

    public function test_login_page_is_renderable(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }
}
