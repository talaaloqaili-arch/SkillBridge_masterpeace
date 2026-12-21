<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_route_redirects_to_its_landing_section(): void
    {
        $this->get('/about')
            ->assertRedirect(route('home').'#about');
    }

    public function test_about_content_and_callout_render_on_the_landing_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('Good things grow when we share.')
            ->assertSee('A community, not a classroom.')
            ->assertSee('What you can do here')
            ->assertSee('Browse skills')
            ->assertSee(route('home').'#listings', false);
    }
}
