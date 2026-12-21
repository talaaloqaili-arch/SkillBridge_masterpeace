<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Exchange;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_factories_can_create_skillbridge_categories_and_skills(): void
    {
        $category = Category::factory()->programming()->create();
        $skill = Skill::factory()->python()->for($category)->create();

        $this->assertSame('Programming', $category->name);
        $this->assertSame('Python', $skill->name);
        $this->assertSame($category->id, $skill->category_id);
    }

    public function test_listing_factories_create_clear_teaching_and_learning_data(): void
    {
        $user = User::factory()->student()->create();
        $skill = Skill::factory()->figma()->create();

        $offer = UserSkillListing::factory()->for($user)->for($skill)->offering()->create();
        $request = UserSkillListing::factory()->for($user)->for($skill)->request()->create();

        $this->assertSame('I can teach Figma', $offer->title);
        $this->assertSame('Looking to learn Figma', $request->title);
        $this->assertSame(UserSkillListing::LEARNING, $request->proficiency_level);
    }

    public function test_exchange_factory_gives_requester_the_offered_skill(): void
    {
        $exchange = Exchange::factory()->withRequesterOffer()->create();

        $this->assertDatabaseHas('user_skill_listings', [
            'user_id' => $exchange->requester_id,
            'skill_id' => $exchange->offered_skill_id,
            'listing_type' => UserSkillListing::TYPE_OFFER,
        ]);
    }
}
