<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The Sites page: filters, sorting and the map following the table.
 */
class SitesTableTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_sites_filter_and_sort()
    {
        $site = DB::table('sites')->find($this->ids['site']);
        $customer = DB::table('customers')->find($this->ids['customer']);
        $other = DB::table('sites')->insertGetId([
            'customer_id' => $this->ids['customer'], 'name' => 'Zebra Annex', 'address1' => '9 Side St',
            'city' => 'Nowhereville', 'state_id' => $site->state_id, 'zip' => '99999',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get('/sites')->assertStatus(200)->assertSee('Zebra Annex')->assertSee($site->name)
            ->assertSee('data-site-id="' . $other . '"', false)->assertSee('Clear Filters');
        $this->get('/sites?q=nowhereville')->assertSee('Zebra Annex')->assertDontSee('data-site-id="' . $site->id . '"', false);
        $this->get('/sites?q=' . urlencode($customer->name))->assertSee('Zebra Annex')->assertSee($site->name);
        $this->get('/sites?systems=no')->assertSee('Zebra Annex')->assertDontSee('data-site-id="' . $site->id . '"', false);
        $this->get('/sites?systems=yes')->assertDontSee('data-site-id="' . $other . '"', false);
        $this->get('/sites?customer=' . $this->ids['customer'] . '&state=' . $site->state_id)->assertSee('Zebra Annex');
        $this->get('/sites?q=no-such-site-anywhere')->assertSee('No sites match');
        foreach (['customer', 'site', 'address', 'city', 'state', 'zip', 'systems'] as $sort) {
            $this->get('/sites?sort=' . $sort . '&dir=desc')->assertStatus(200);
        }
        // Site names sort: Zebra Annex comes last ascending.
        $body = $this->get('/sites?sort=site&dir=asc&customer=' . $this->ids['customer'])->getContent();
        $this->assertGreaterThan(strpos($body, 'data-site-id="' . $site->id . '"'), strpos($body, 'data-site-id="' . $other . '"'));
    }
}
