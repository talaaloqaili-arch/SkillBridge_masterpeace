<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HowItWorksPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_how_it_works_page_renders_steps_faqs_and_blade_interactions(): void
    {
        $this->get('/how-it-works')
            ->assertOk()
            ->assertViewIs('pages.how')
            ->assertSee('<title>How It Works · SkillBridge</title>', false)
            ->assertSee('Three simple steps. A two-way win.')
            ->assertSee('Browse listings to find a peer whose skills match what you want to learn.')
            ->assertSee('Request an exchange, schedule sessions, and take turns teaching and learning.')
            ->assertSee('Chat, learn, then review each other.')
            ->assertSee('Share the skills you know')
            ->assertSee('Do I need to be an expert to teach?')
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee(route('explore.skills'), false)
            ->assertSee('Join SkillBridge');
    }
}
