<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_guests_are_redirected_to_login_from_the_landing(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
