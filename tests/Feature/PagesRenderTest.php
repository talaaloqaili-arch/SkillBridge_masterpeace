<?php

namespace Tests\Feature;

use App\Models\AiRoadmap;
use App\Models\Category;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Review;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use App\Mail\ContactMessage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Renders every page with the full demo dataset as guest, student and admin. */
class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render_for_guests(): void
    {
        $listing = SkillListing::active()->first();

        foreach (['/', '/assistant', '/contact', '/listings/'.$listing->id, '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/about')->assertRedirect(route('home').'#about');
        $this->get('/how-it-works')->assertRedirect(route('home').'#how-it-works');
        $this->get('/explore?q=python')->assertRedirect(route('home').'?q=python#explore');
        $this->get('/listings?type=offer&category=programming')
            ->assertRedirect(route('home').'?type=offer&category=programming#listings');
        $this->get('/listings?skill=figma')->assertRedirect(route('home').'?skill=figma#listings');
        $this->get('/')->assertSee($listing->title);
    }

    public function test_flash_messages_render_in_an_accessible_toast_stack(): void
    {
        $this->withSession([
            'success' => 'You have been signed out.',
            'error' => 'Unable to save changes.',
            'warning' => 'Check the submitted details.',
            'info' => 'A new update is available.',
        ])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-flash-stack', false)
            ->assertSee('class="flash flash-toast flash-success"', false)
            ->assertSee('class="flash flash-toast flash-error"', false)
            ->assertSee('class="flash flash-toast flash-warn"', false)
            ->assertSee('class="flash flash-toast flash-info"', false)
            ->assertSee('You have been signed out.')
            ->assertSee('aria-label="Dismiss notification"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('aria-live="assertive"', false);
    }

    public function test_contact_page_uses_the_configured_email_and_links_to_the_faq(): void
    {
        $contactEmail = app(\App\Services\PlatformSettings::class)->get('contact_email');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('<h1 id="contact-title">Contact Us</h1>', false)
            ->assertSee('action="'.route('contact.send').'"', false)
            ->assertSee('name="message"', false)
            ->assertSee('href="mailto:'.$contactEmail.'"', false)
            ->assertSee('href="'.route('home').'#faq"', false)
            ->assertSee('href="'.route('contact').'"', false);
    }

    public function test_contact_form_sends_message_to_the_configured_contact_email(): void
    {
        Mail::fake();
        $contactEmail = app(\App\Services\PlatformSettings::class)->get('contact_email');
        $payload = [
            'name' => 'Sam Student',
            'email' => 'sam@example.com',
            'subject' => 'Question about exchanges',
            'message' => 'I need help finding a learning partner.',
        ];

        $this->from(route('contact'))
            ->post(route('contact.send'), $payload)
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail) use ($contactEmail, $payload): bool {
            $mail->build();

            return $mail->hasTo($contactEmail) && $mail->hasReplyTo($payload['email']);
        });
    }

    public function test_contact_form_requires_valid_contact_details(): void
    {
        Mail::fake();

        $this->from(route('contact'))
            ->post(route('contact.send'), [
                'name' => '',
                'email' => 'not-an-email',
                'message' => '',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['name', 'email', 'message']);

        Mail::assertNotSent(ContactMessage::class);
    }

    public function test_public_search_buttons_use_only_the_accessible_magnifying_glass_icon(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="Search skills"', false)
            ->assertSee('aria-label="Search listings"', false)
            ->assertSee('<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>', false);

        $maya = User::where('email', 'maya@skillbridge.test')->firstOrFail();
        $this->actingAs($maya)->get('/students')
            ->assertOk()
            ->assertSee('aria-label="Search students"', false)
            ->assertSee('<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>', false);
    }

    public function test_home_quick_search_keeps_search_and_category_filter_links(): void
    {
        $category = Category::query()->has('skills')->orderBy('name')->firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('id="quick-search"', false)
            ->assertSee('name="q"', false)
            ->assertSee('data-rotating-placeholder', false)
            ->assertSee('placeholder="Try Python programming..."', false)
            ->assertSee('class="quick-search__pill-icon"', false)
            ->assertSee('href="'.route('home', ['category' => $category->slug]).'#listings"', false);
    }

    public function test_homepage_omits_the_duplicate_recent_listing_carousel(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="popular-listings"', false)
            ->assertSee('id="listings"', false)
            ->assertSee('id="listingResults"', false);
    }

    public function test_landing_explore_shows_only_database_categories(): void
    {
        $categories = Category::query()->has('skills')->withCount('skills')->orderBy('name')->get();
        $html = $this->get('/')
            ->assertOk()
            ->assertSee('<h2 data-reveal="up" data-reveal-delay="70">Explore Skills</h2>', false)
            ->assertSee('aria-label="Skill categories"', false)
            ->getContent();

        preg_match('/<section\b(?=[^>]*\bid="explore")[^>]*>(.*?)<\/section>/s', $html, $matches);
        $this->assertArrayHasKey(1, $matches);
        $section = $matches[1];
        $this->assertSame($categories->count(), substr_count($section, 'class="skill-category-card"'));
        $this->assertStringNotContainsString('skill-tile', $section);
        $this->assertStringNotContainsString('Python', $section);

        foreach ($categories as $category) {
            $this->assertStringContainsString(
                route('skills.categories.show', ['categorySlug' => $category->slug]),
                $section
            );
            $this->assertStringContainsString(
                $category->skills_count.' '.\Illuminate\Support\Str::plural('skill', $category->skills_count),
                $section
            );
        }
    }

    public function test_category_pages_search_skills_and_count_available_learners(): void
    {
        $category = Category::where('name', 'Programming')->firstOrFail();
        $skill = Skill::factory()->create([
            'category_id' => $category->id,
            'name' => 'Distinctive Search Skill',
            'description' => 'A unique phrase for category search testing.',
        ]);
        $learner = User::where('email', 'maya@skillbridge.test')->firstOrFail();
        $inactiveLearner = User::where('email', 'leo@skillbridge.test')->firstOrFail();

        UserSkillListing::factory()->request()->active()->create([
            'user_id' => $learner->id,
            'skill_id' => $skill->id,
        ]);
        UserSkillListing::factory()->request()->active()->create([
            'user_id' => $learner->id,
            'skill_id' => $skill->id,
        ]);
        UserSkillListing::factory()->request()->inactive()->create([
            'user_id' => $inactiveLearner->id,
            'skill_id' => $skill->id,
        ]);

        $categoryUrl = route('skills.categories.show', ['categorySlug' => $category->slug]);
        $this->get($categoryUrl)
            ->assertOk()
            ->assertSee('<li aria-current="page">Programming</li>', false)
            ->assertSee('Back to Categories')
            ->assertSee('1 available learner')
            ->assertSee(route('home', ['skill' => $skill->slug]).'#listings', false);

        $this->get($categoryUrl.'?q=Distinctive')
            ->assertOk()
            ->assertSee('Distinctive Search Skill')
            ->assertDontSee(route('home', ['skill' => 'python']).'#listings', false);

        $this->get($categoryUrl.'?q=not-a-real-skill')
            ->assertOk()
            ->assertSee('No skills found')
            ->assertSee('No skills in Programming match');

        foreach (Category::has('skills')->get() as $availableCategory) {
            $this->get(route('skills.categories.show', ['categorySlug' => $availableCategory->slug]))
                ->assertOk()
                ->assertSee('Back to Categories');
        }

        $this->get('/skills/categories/not-a-real-category')->assertNotFound();
    }

    public function test_skill_filtered_listings_use_a_clear_heading(): void
    {
        $skill = Skill::where('name', 'Python')->firstOrFail();

        $this->get(route('home', ['skill' => $skill->slug]))
            ->assertOk()
            ->assertSee('Explore Python');
    }

    public function test_searches_with_no_results_show_the_branded_empty_state(): void
    {
        $this->followingRedirects()->get('/listings?q=notexistingterm987xyz')
            ->assertOk()
            ->assertSee('No listings match your search');

        $category = Category::where('name', 'Programming')->firstOrFail();
        $this->get(route('skills.categories.show', ['categorySlug' => $category->slug]).'?q=notexistingterm987xyz')
            ->assertOk()
            ->assertSee('No skills found')
            ->assertSee('No skills in Programming match');
    }

    public function test_missing_pages_and_records_use_the_branded_error_page(): void
    {
        \Illuminate\Support\Facades\Route::get('/__test-gone', fn () => abort(410));

        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Browse skills');

        $this->get('/listings/999999999')
            ->assertNotFound()
            ->assertSee('Page not found');

        $this->getJson('/api/this-endpoint-does-not-exist')
            ->assertNotFound()
            ->assertJsonStructure(['message']);

        $this->get('/__test-gone')
            ->assertStatus(410)
            ->assertSee('Page no longer available');
    }

    public function test_server_errors_use_the_branded_error_page(): void
    {
        \Illuminate\Support\Facades\Route::get('/__test-server-error', fn () => abort(500));
        \Illuminate\Support\Facades\Route::get('/__test-feature-unavailable', fn () => abort(501));

        $this->get('/__test-server-error')
            ->assertServerError()
            ->assertSee('Something went wrong')
            ->assertSee('Browse skills');

        $this->get('/__test-feature-unavailable')
            ->assertStatus(501)
            ->assertSee('Feature unavailable');
    }

    public function test_login_page_does_not_display_demo_accounts(): void
    {
        app()->detectEnvironment(fn () => 'local');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Demo accounts')
            ->assertDontSee('admin@skillbridge.test')
            ->assertDontSee('maya@skillbridge.test')
            ->assertDontSee('leo@skillbridge.test')
            ->assertDontSee('Password123');
    }

    public function test_login_and_registration_pages_include_the_shared_video_panel(): void
    {
        foreach (['/login', '/register'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="auth-wrap auth-split', false)
                ->assertSee('class="auth-visual"', false)
                ->assertSee(asset('vedio/istockphoto-2261192314-640_adpp_is.mp4'), false)
                ->assertSee('autoplay muted loop playsinline', false)
                ->assertSee('href="'.route('auth.google.redirect').'"', false)
                ->assertSee('Continue with Google');
        }
    }

    public function test_auth_pages_have_a_header_link_back_to_home(): void
    {
        foreach (['/login', '/register', '/admin/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="b by auth-home-link"', false)
                ->assertSee('href="'.route('home').'" aria-label="Return to the home page"', false)
                ->assertSee('fa-house', false)
                ->assertSee('>Home</span>', false);
        }
    }

    public function test_shared_layouts_provide_a_keyboard_skip_link_to_main_content(): void
    {
        foreach (['/', '/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<a class="skip-link" href="#app">Skip to main content</a>', false)
                ->assertSee('<main id="app" tabindex="-1">', false);
        }

        $student = User::where('email', 'maya@skillbridge.test')->firstOrFail();
        $this->actingAs($student)->get('/dashboard')
            ->assertOk()
            ->assertSee('<a class="skip-link" href="#app">Skip to main content</a>', false)
            ->assertSee('<main class="content" id="app" tabindex="-1">', false)
            ->assertSee('<nav class="side" id="dashboard-sidebar" aria-label="Dashboard navigation">', false)
            ->assertSee('aria-controls="dashboard-sidebar" aria-expanded="false"', false);

        $admin = User::where('email', 'admin@skillbridge.test')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<nav class="side" id="dashboard-sidebar" aria-label="Admin navigation">', false);
    }

    public function test_authentication_and_assistant_pages_have_one_primary_heading(): void
    {
        foreach ([
            '/login' => 'Sign in',
            '/register' => 'Create your student account',
            '/admin/login' => 'Admin',
            '/assistant' => 'Your learning assistant.',
        ] as $url => $heading) {
            $response = $this->get($url)->assertOk()->assertSee($heading);
            preg_match_all('/<h1\b/', $response->getContent(), $matches);

            $this->assertCount(1, $matches[0], $url.' should expose exactly one primary heading.');
        }
    }

    public function test_landing_uses_brand_images_with_matching_extensions(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('src="'.asset('images/logo-header.jpg').'"', false)
            ->assertSee('src="'.asset('images/logo-footer.png').'"', false)
            ->assertSee('type="image/png"', false)
            ->assertSee(asset('images/favicon-black.png'), false)
            ->assertSee('src="'.asset('images/ai-learning-illustration.jpg').'"', false)
            ->assertSee('alt="SkillBridge"', false);
    }

    public function test_font_awesome_icons_are_not_replaced_with_emoji_glyphs(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('font-awesome/6.5.1/css/all.min.css', false)
            ->assertDontSee('emoji-icons.css');
    }

    public function test_public_navigation_targets_landing_sections_in_order(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('~<nav id="nav".*?</nav>~s', $html, $primaryNavigation);
        $navigation = $primaryNavigation[0] ?? '';

        $sections = ['home', 'explore', 'listings', 'how-it-works', 'about'];
        $positions = [];
        foreach ($sections as $section) {
            $this->assertStringContainsString('href="#'.$section.'"', $navigation);
            $this->assertStringContainsString('data-nav-section-link="'.$section.'"', $navigation);
            $positions[] = strpos($navigation, 'href="#'.$section.'"');
        }

        $sortedPositions = $positions;
        sort($sortedPositions);
        $this->assertSame($sortedPositions, $positions);
        $this->assertSame(1, substr_count($navigation, 'aria-current="location"'));
        $this->assertMatchesRegularExpression('~class="on".*aria-current="location"~', $navigation);
    }

    public function test_home_landing_sections_remain_available(): void
    {
        $response = $this->get('/');
        $response
            ->assertOk()
            ->assertSee('Share Your <span class="hero-accent">Skills.</span>', false)
            ->assertSee('images/hero-loop.mp4', false)
            ->assertSee('data-hero-video', false)
            ->assertDontSee('class="chip c1"', false)
            ->assertDontSee('class="chip c2"', false)
            ->assertSee('Learn Something New.')
            ->assertSee('href="#listings"', false)
            ->assertSee('href="#how-it-works"', false)
            ->assertSee('id="home"', false)
            ->assertSee('id="explore"', false)
            ->assertSee('id="listings"', false)
            ->assertSee('id="how-it-works"', false)
            ->assertSee('id="about"', false)
            ->assertSee('id="faq"', false)
            ->assertSee('class="dark about-section"', false)
            ->assertSee('class="concept community-section"', false)
            ->assertSee('class="wrap ai-promo__inner"', false)
            ->assertSee('class="row ai-promo__actions"', false)
            ->assertSee('data-landing-nav', false);

        $html = preg_replace('/\s+/', ' ', $response->getContent());
        $this->assertStringContainsString(' autoplay muted loop playsinline preload="metadata"', $html);
    }

    public function test_landing_listing_cards_show_owner_rating_and_latest_comment(): void
    {
        $exchange = Exchange::factory()->completed()->create();
        $listing = $exchange->listing;
        $listing->forceFill([
            'created_at' => now()->addMinute(),
            'updated_at' => now()->addMinute(),
        ])->save();

        Review::create([
            'exchange_id' => $exchange->id,
            'reviewer_id' => $exchange->requester_id,
            'reviewee_id' => $listing->user_id,
            'rating' => 5,
            'comment' => 'A clear and helpful learning session.',
        ]);

        $unreviewedUser = User::factory()->create();
        $unreviewedListing = SkillListing::factory()->for($unreviewedUser)->create([
            'created_at' => now()->addMinutes(2),
            'updated_at' => now()->addMinutes(2),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-listing-carousel', false)
            ->assertSee('data-listing-track', false)
            ->assertSee('aria-roledescription="carousel"', false)
            ->assertSee('class="card listing-card"', false)
            ->assertSee($listing->title)
            ->assertSee('A clear and helpful learning session.')
            ->assertSee($exchange->requester->name)
            ->assertSee($unreviewedListing->title)
            ->assertSee('No reviews yet.');
    }

    public function test_landing_listing_results_hide_page_number_navigation(): void
    {
        $orderedListings = SkillListing::active()
            ->whereHas('user', fn ($query) => $query->active())
            ->latest()
            ->get();
        $lastPage = (int) ceil($orderedListings->count() / 12);
        $this->assertGreaterThan(2, $lastPage);

        $this->get('/?page=1')
            ->assertOk()
            ->assertDontSee('class="pager pager--landing"', false);

        $headers = [
            'X-SkillBridge-Fragment' => 'listing-results',
            'X-Requested-With' => 'XMLHttpRequest',
        ];
        $this->get('/?page=1', $headers)
            ->assertOk()
            ->assertDontSee('class="pager pager--landing"', false)
            ->assertSee(route('listings.show', $orderedListings->first()), false)
            ->assertDontSee(route('listings.show', $orderedListings->get(12)), false);

        $this->get('/?page=2', $headers)
            ->assertOk()
            ->assertDontSee('class="pager pager--landing"', false)
            ->assertSee(route('listings.show', $orderedListings->get(12)), false)
            ->assertDontSee(route('listings.show', $orderedListings->first()), false);

        $this->get('/?page='.$lastPage)
            ->assertOk()
            ->assertDontSee('class="pager pager--landing"', false);
    }

    public function test_listing_pagination_ajax_returns_only_the_updated_results(): void
    {
        $response = $this->get('/?page=2', [
            'X-SkillBridge-Fragment' => 'listing-results',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk()
            ->assertHeader('X-SkillBridge-Fragment', 'listing-results')
            ->assertSee('data-listing-carousel', false)
            ->assertSee('data-listing-track', false)
            ->assertSee('aria-label="Next listing results"', false)
            ->assertSee('class="card listing-card"', false)
            ->assertDontSee('class="pager pager--landing"', false)
            ->assertDontSee('<!DOCTYPE html>', false);
    }

    public function test_landing_search_ajax_returns_category_and_listing_fragments(): void
    {
        $response = $this->get('/?q=React', [
            'Accept' => 'application/json',
            'X-SkillBridge-Fragment' => 'landing-search',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk()
            ->assertHeader('X-SkillBridge-Fragment', 'landing-search')
            ->assertJsonStructure(['exploreHtml', 'listingResultsHtml']);
        $this->assertStringContainsString('id="explore"', $response->json('exploreHtml'));
        $this->assertStringContainsString('skill-category-card', $response->json('exploreHtml'));
        $this->assertStringNotContainsString('skill-tile', $response->json('exploreHtml'));
    }

    public function test_landing_page_has_no_duplicate_ids(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match_all('/\sid="([^"]+)"/', $html, $matches);
        $counts = array_count_values($matches[1]);
        $duplicates = array_keys(array_filter($counts, fn (int $count) => $count > 1));

        $this->assertSame([], $duplicates);
    }

    public function test_listing_cards_use_the_matching_cover_images(): void
    {
        $category = Category::where('name', 'Programming')->firstOrFail();
        $user = User::factory()->create();
        $titles = [
            'Python essentials — from first lines to a small project',
            'Design with Figma: wireframe to clickable prototype',
            'Content that connects: plan a social campaign',
            'Make sense of data with Excel',
            'Conversational English practice',
            'Build your first Laravel app',
            'Looking for a Figma mentor',
            'Need help with SEO for my side project',
            'Want to learn PHP basics',
            'Teach me Power BI dashboards',
        ];

        foreach ($titles as $index => $title) {
            $skill = Skill::factory()->for($category)->create(['name' => 'Cover test skill '.$index]);
            $createdAt = now()->addSeconds($index + 1);
            SkillListing::factory()->for($user)->for($skill)->create([
                'title' => $title,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $response = $this->get('/')->assertOk();

        foreach ([
            '02_python_essentials.png',
            '03_figma_uiux.png',
            '04_digital_marketing.png',
            '05_excel_data_analysis.png',
            '06_english_conversation.png',
            '07_laravel_app.png',
            '08_figma_mentor.png',
            '09_seo_marketing.png',
            '10_php_basics.png',
            '11_power_bi.png',
        ] as $image) {
            $response->assertSee(asset('images/cards/'.$image), false);
        }
    }

    public function test_listing_card_uses_a_category_cover_for_custom_listing_titles(): void
    {
        $category = Category::where('name', 'Programming')->firstOrFail();
        $skill = Skill::factory()->for($category)->create(['name' => 'Custom programming skill']);
        $listing = SkillListing::factory()->for(User::factory())->for($skill)->create([
            'title' => 'Custom programming lesson',
        ]);

        $this->followingRedirects()->get('/listings?category=programming')
            ->assertOk()
            ->assertSee($listing->title)
            ->assertSee(asset('images/cards/01_laravel_react.png'), false);
    }

    public function test_student_pages_render(): void
    {
        $maya = User::where('email', 'maya@skillbridge.test')->first();
        $exchange = Exchange::involving($maya)->where('status', 'active')->first();
        $other = User::where('email', 'leo@skillbridge.test')->first();
        $listing = $maya->listings()->first();

        $publicListing = $other->listings()->active()->firstOrFail();
        $urls = [
            '/dashboard', '/profile', '/my-skills', '/my-skills/learning', '/availability', '/my-listings',
            '/my-listings/create', '/my-listings/'.$listing->id.'/edit', '/students', '/students?matches=1',
            '/students?category=programming',
            '/students/'.$other->id, '/exchanges/requests', '/exchanges/active', '/exchanges/'.$exchange->id,
            '/sessions', '/messages', '/messages?exchange='.$exchange->id, '/reviews', '/notifications',
            '/roadmaps', '/roadmaps/'.AiRoadmap::first()->id, '/settings', '/listings/'.$publicListing->id,
        ];
        foreach ($urls as $url) {
            $response = $this->actingAs($maya)->get($url);
            $this->assertSame(200, $response->getStatusCode(), "Unexpected response for {$url}.");
        }
        $this->actingAs($maya)->get('/dashboard')
            ->assertOk()
            ->assertSee('Credit balance')
            ->assertSee('aria-label="Credit balance: 1"', false);
    }

    public function test_demo_data_populates_student_requests_and_admin_credit_review(): void
    {
        $maya = User::where('email', 'maya@skillbridge.test')->firstOrFail();
        $this->actingAs($maya)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('dashboard-session-row', false)
            ->assertDontSee('dashboard-request-row', false)
            ->assertDontSee('View session')
            ->assertDontSee('No upcoming sessions')
            ->assertDontSee('No pending requests');

        $admin = User::where('email', 'admin@skillbridge.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin/credits')
            ->assertOk()
            ->assertSee('Lina Mansour')
            ->assertSee('Credit Requests');
    }

    public function test_every_seeded_student_can_open_their_dashboard_pages(): void
    {
        foreach (User::students()->get() as $student) {
            foreach (['/dashboard', '/exchanges/requests', '/exchanges/active', '/sessions', '/messages', '/reviews'] as $url) {
                $this->actingAs($student)->get($url)->assertOk();
            }
            foreach (Exchange::involving($student)->get() as $exchange) {
                $this->actingAs($student)->get('/exchanges/'.$exchange->id)->assertOk();
            }
        }
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::where('role', 'admin')->first();
        $exchange = Exchange::first();

        foreach (['/admin', '/admin/users', '/admin/users?role=student&status=active', '/admin/categories',
            '/admin/categories?edit=1', '/admin/skills', '/admin/skills?edit=1', '/admin/listings', '/admin/exchanges',
            '/admin/exchanges?status=active', '/admin/exchanges/'.$exchange->id, '/admin/reports',
            '/admin/reports?status=resolved', '/admin/settings', '/settings', '/notifications'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // Admin accounts are not authorized for the student dashboard.
        $this->actingAs($admin)->get('/dashboard')
            ->assertForbidden()
            ->assertSee('Access restricted')
            ->assertSee('403');
    }

    public function test_admin_categories_page_has_a_visible_actions_heading(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/categories')
            ->assertOk()
            ->assertSee('<th scope="col">Actions</th>', false)
            ->assertSee('class="actions category-actions"', false);
    }

    public function test_admin_skills_page_uses_the_skills_api(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/skills')
            ->assertOk()
            ->assertSee('id="skillManager"', false)
            ->assertSee('<th scope="col">Actions</th>', false)
            ->assertSee('api/skills')
            ->assertSee('id="skillForm"', false)
            ->assertSee('js/admin/skills.js');
    }

    public function test_admin_listing_actions_are_icon_only_and_accessible(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/listings')
            ->assertOk()
            ->assertSee('listing-admin-actions', false)
            ->assertSee('listing-action-toggle', false)
            ->assertSee('fa-power-off', false)
            ->assertSee('fa-eye', false)
            ->assertSee('fa-trash', false)
            ->assertSee('title="View listing"', false)
            ->assertSee('title="Delete"', false)
            ->assertDontSee('>Deactivate</button>', false)
            ->assertDontSee('>Activate</button>', false);
    }

    public function test_admin_exchanges_table_has_responsive_columns_and_status_badges(): void
    {
        $admin = User::where('email', 'admin@skillbridge.test')->firstOrFail();

        $this->actingAs($admin)->get('/admin/exchanges')
            ->assertOk()
            ->assertSee('class="admin-exchanges-page"', false)
            ->assertSee('class="table admin-exchanges-table"', false)
            ->assertSee('role="region" aria-label="Skill exchanges table"', false)
            ->assertSee('<th scope="col">Requester → Owner</th>', false)
            ->assertSee('<th scope="col">Actions</th>', false)
            ->assertSee('data-label="Requester → Owner"', false)
            ->assertSee('data-label="Actions"', false)
            ->assertSee('class="badge badge-', false)
            ->assertSee('class="b sm admin-exchanges-view"', false);
    }

    public function test_admin_sessions_display_schedule_details_and_responsive_actions(): void
    {
        $admin = User::where('email', 'admin@skillbridge.test')->firstOrFail();
        $session = ExchangeSession::query()->oldest('id')->firstOrFail();

        $this->actingAs($admin)->get('/admin/sessions')
            ->assertOk()
            ->assertSee('class="admin-sessions-page"', false)
            ->assertSee('class="table admin-sessions-table"', false)
            ->assertSee('role="region" aria-label="Sessions table"', false)
            ->assertSee('<th scope="col">Learner → Provider</th>', false)
            ->assertSee('<th scope="col">Actions</th>', false)
            ->assertSee('data-label="When"', false)
            ->assertSee('data-label="Actions"', false)
            ->assertSee(
                '<time class="admin-sessions-date" datetime="'.$session->scheduled_at->toIso8601String().'">'.$session->scheduled_at->format('M j, Y').'</time>',
                false
            )
            ->assertSee('<span class="admin-sessions-time">'.$session->scheduled_at->format('g:i A').'</span>', false)
            ->assertSee('<span class="admin-sessions-duration">Duration: '.$session->duration_minutes.' min</span>', false)
            ->assertSee('class="b sm admin-sessions-review"', false)
            ->assertDontSee(
                $session->scheduled_at->format('M j, Y H:i').$session->duration_minutes.' min',
                false
            );
    }

    public function test_admin_navigation_uses_admin_panel_label(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin');
        $response
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Logout')
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('class="dashboard-header"', false)
            ->assertSee('Dashboard Statistics')
            ->assertSee('class="theme-switch theme-toggle"', false)
            ->assertSee('role="switch" aria-label="Dark mode"', false)
            ->assertSee('From Uiverse.io by Galahhad', false);

        $html = $response->getContent();
        $logoutPosition = strpos($html, 'Logout');
        $themeTogglePosition = strpos($html, 'data-theme-toggle');
        $this->assertNotFalse($logoutPosition);
        $this->assertNotFalse($themeTogglePosition);
        $this->assertLessThan(
            $logoutPosition,
            $themeTogglePosition
        );
    }

    public function test_admin_user_actions_render_as_accessible_icons(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('<th scope="col">Actions</th>', false)
            ->assertSee('class="actions user-actions"', false)
            ->assertSee('class="user-actions-cell"', false)
            ->assertSee('class="b sm icon-action"', false)
            ->assertSee('aria-label="Suspend', false)
            ->assertSee('aria-label="Make admin', false)
            ->assertSee('title="Delete', false)
            ->assertSee('fa-user-slash', false)
            ->assertSee('fa-user-shield', false)
            ->assertDontSee('>Suspend</button>', false)
            ->assertDontSee('>Make admin</button>', false);
    }
}
