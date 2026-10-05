<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_successfully_with_login_redirect_links(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('LabLIS');
        $response->assertSee('Sistema de Información de Laboratorio');
        $response->assertSee('Iniciar Sesión');
        $response->assertSee(route('filament.dashboard.auth.login'), false);
    }

    public function test_login_route_redirects_to_filament_login(): void
    {
        $response = $this->get('/login');

        $response->assertRedirect(route('filament.dashboard.auth.login'));
    }

    public function test_authenticated_user_sees_dashboard_link_on_landing_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Dr. Alexander Fleming',
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
        $response->assertSee('Dr. Alexander Fleming');
        $response->assertSee('Ir al Panel');
        $response->assertSee(route('filament.dashboard.pages.dashboard'), false);
    }
}
