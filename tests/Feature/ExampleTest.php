<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('tour')) {
            $this->markTestSkipped('Landing page requires tour table.');
        }

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
