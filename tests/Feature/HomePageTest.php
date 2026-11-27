<?php

use App\Models\PriceTier;
use App\Models\Sport;
use App\Models\Template;
use Database\Seeders\SportSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SportSeeder::class);
});

test('home page lists active templates with the lowest price of their sport', function () {
    $football = Sport::where('code', 'football')->first();
    PriceTier::factory()->for($football)->create(['bundle' => 'shirt_shorts', 'min_qty' => 10, 'unit_price' => 180000]);
    PriceTier::factory()->for($football)->create(['bundle' => 'shirt_shorts', 'min_qty' => 20, 'unit_price' => 160000]);
    $active = Template::factory()->for($football)->create(['name' => 'Mẫu Sấm Sét']);
    Template::factory()->for($football)->create(['is_active' => false]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('featured', 1)
            ->where('featured.0.id', $active->id)
            ->where('featured.0.sportName', 'Bóng đá')
            ->where('featured.0.price', 160000)
            ->where('featured.0.image', null)
        );
});

test('home page sends bundles and price tiers per sport for the quick estimate', function () {
    $football = Sport::where('code', 'football')->first();
    PriceTier::factory()->for($football)->create(['bundle' => 'shirt', 'min_qty' => 20, 'unit_price' => 120000]);
    PriceTier::factory()->for($football)->create(['bundle' => 'shirt', 'min_qty' => 10, 'unit_price' => 140000]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->has('sports', 3)
            ->where('sports.0.code', 'football')
            ->where('sports.0.bundles.0', ['value' => 'shirt_shorts', 'label' => 'Áo + quần'])
            ->where('sports.0.tiers.shirt', [
                ['min' => 10, 'price' => 140000],
                ['min' => 20, 'price' => 120000],
            ])
        );
});

test('home page marks only templates created in the last 30 days as new', function () {
    $football = Sport::where('code', 'football')->first();
    $old = Template::factory()->for($football)->create(['sort_order' => 1, 'created_at' => now()->subDays(31)]);
    $fresh = Template::factory()->for($football)->create(['sort_order' => 2]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('featured.0.id', $old->id)
            ->where('featured.0.isNew', false)
            ->where('featured.1.id', $fresh->id)
            ->where('featured.1.isNew', true)
        );
});
