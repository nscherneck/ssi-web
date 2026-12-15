<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The Sites tab on the Customer page gets an instant search box once the customer has more than 5 sites.
 */
class CustomerSitesSearchTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    private function addSites(int $count)
    {
        $site = (array) DB::table('sites')->find($this->ids['site']);
        unset($site['id']);
        for ($i = 1; $i <= $count; $i++) {
            DB::table('sites')->insert(['name' => "Branch $i", 'slug' => "branch-$i"] + $site);
        }
    }

    public function test_no_search_box_with_five_sites_or_fewer()
    {
        $this->addSites(4); // 5 in all

        $this->get('/customers/' . $this->ids['customer'] . '?tab=sites')->assertStatus(200)
            ->assertDontSee('data-table-search=', false)
            ->assertDontSee('js/table-search.js', false);
    }

    public function test_search_box_with_more_than_five_sites()
    {
        $this->addSites(5); // 6 in all

        $this->get('/customers/' . $this->ids['customer'] . '?tab=sites')->assertStatus(200)
            ->assertSee('data-table-search="#customer-sites-rows"', false)
            ->assertSee('<tbody id="customer-sites-rows">', false)
            ->assertSee('aria-label="Search Sites"', false)
            ->assertSee('No sites match.')
            ->assertSee('js/table-search.js', false);
    }
}
