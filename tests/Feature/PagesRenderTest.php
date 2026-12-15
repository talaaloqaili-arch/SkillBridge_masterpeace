<?php

namespace Tests\Feature;

use App\Models\AiRoadmap;
use App\Models\Category;
use App\Models\Exchange;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        foreach (['/', '/about', '/how-it-works', '/assistant', '/explore', '/explore?q=python', '/listings',
            '/listings?type=offer&category=programming', '/listings?skill=figma', '/listings/'.$listing->id, '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/listings')->assertSee($listing->title);
    }

    public function test_public_search_buttons_use_only_the_accessible_magnifying_glass_icon(): void
    {
        foreach ([
            ['/', 'Search skills'],
            ['/explore', 'Search skills'],
            ['/listings', 'Search listings'],
        ] as [$url, $label]) {
            $this->get($url)
                ->assertOk()
                ->assertSee('aria-label="'.$label.'"', false)
                ->assertSee('<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>', false);
        }

        $maya = User::where('email', 'maya@skillbridge.test')->firstOrFail();
        $this->actingAs($maya)->get('/students')
            ->assertOk()
            ->assertSee('aria-label="Search students"', false)
            ->assertSee('<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>', false);
    }

    public function test_searches_with_no_results_show_the_branded_empty_state(): void
    {
        $this->get('/listings?q=notexistingterm987xyz')
            ->assertOk()
            ->assertSee('No listings match your search');

        $this->get('/explore?q=notexistingterm987xyz')
            ->assertOk()
            ->assertSee('No skills found')
            ->assertSee('Nothing matches');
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

    public function test_header_displays_the_custom_logo_image(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('src="'.asset('images/logo-footer.png').'"', false)
            ->assertSee('src="'.asset('images/logo-footer.png').'"', false)
            ->assertSee('alt="SkillBridge"', false);
    }

    public function test_font_awesome_icons_are_not_replaced_with_emoji_glyphs(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('font-awesome/6.5.1/css/all.min.css', false)
            ->assertDontSee('emoji-icons.css');
    }

    public function test_public_navigation_uses_named_routes_and_marks_the_current_page(): void
    {
        $listing = SkillListing::active()->firstOrFail();
        $pages = [
            ['/', 'home', 'Home'],
            ['/explore', 'explore.skills', 'Explore Skills'],
            ['/listings', 'listings.browse', 'Browse Listings'],
            ['/listings/'.$listing->id, 'listings.browse', 'Browse Listings'],
            ['/how-it-works', 'how', 'How It Works'],
        ];

        foreach ($pages as [$path, $routeName, $label]) {
            $html = $this->get($path)->assertOk()->getContent();
            $activeLink = '~href="'.preg_quote(route($routeName), '~').'" class="on"\s+aria-current="page"\s*>\s*'.preg_quote($label, '~').'</a>~';
            $this->assertSame(1, preg_match($activeLink, $html));
            $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        }
    }

    public function test_home_landing_sections_remain_available(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Share Your <span class="hero-accent">Skills.</span>', false)
            ->assertSee('Learn Something New.')
            ->assertSee('href="#listings"', false)
            ->assertSee('href="#how-it-works"', false)
            ->assertSee('id="top"', false)
            ->assertSee('id="explore"', false)
            ->assertSee('id="listings"', false)
            ->assertSee('id="how-it-works"', false)
            ->assertSee('id="about"', false);

    }

    public function test_listing_cards_use_the_matching_cover_images(): void
    {
        $response = $this->get('/listings')->assertOk();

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

        $this->get('/listings?category=programming')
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
            ->assertSee('Leo Nasser')
            ->assertSee('Python essentials');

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

    public function test_admin_skills_page_uses_the_skills_api(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/skills')
            ->assertOk()
            ->assertSee('id="skillManager"', false)
            ->assertSee('api/skills')
            ->assertSee('id="skillForm"', false)
            ->assertSee('js/admin/skills.js');
    }

    public function test_admin_navigation_uses_admin_panel_label(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin');
        $response
            ->assertOk()
            ->assertSee('Admin Panel')
            ->assertSee('Logout');

        $html = $response->getContent();
        $logoutPosition = strpos($html, '>Logout</button>');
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
