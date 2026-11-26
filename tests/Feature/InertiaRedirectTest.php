<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class InertiaRedirectTest extends TestCase
{
    public function test_inertia_redirects_after_mutations_use_get(): void
    {
        Route::middleware('web')->match(['patch', 'put', 'delete'], '/test-inertia-redirect', fn () => redirect('/searches'));

        foreach (['PATCH', 'PUT', 'DELETE'] as $method) {
            $this->call($method, '/test-inertia-redirect', server: ['HTTP_X_INERTIA' => 'true'])
                ->assertStatus(303)
                ->assertRedirect('/searches');
        }
    }
}
