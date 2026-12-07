<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_landing_is_reachable_without_authentication(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }
}
