<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HowItWorksPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_how_it_works_route_redirects_to_its_landing_section(): void
    {
        $this->get('/how-it-works')
            ->assertRedirect(route('home').'#how-it-works');
    }

    public function test_steps_and_faqs_render_on_the_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Three simple steps. A two-way win.')
            ->assertSee('Browse listings to find a peer whose skills match what you want to learn.')
            ->assertSee('Request an exchange, schedule sessions, and take turns teaching and learning.')
            ->assertSee('Chat, learn, then review each other.')
            ->assertSee('Share the skills you know')
            ->assertSee('Do I need to be an expert to teach?')
            ->assertSee('class="faq-intro__illustration"', false)
            ->assertSee('class="faq-accordion"', false)
            ->assertSee('aria-controls="faq-answer-0"', false)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee(route('home').'#explore', false)
            ->assertSee('Join SkillBridge');
    }
}
