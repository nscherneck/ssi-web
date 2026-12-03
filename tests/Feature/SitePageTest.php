<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The Site page: a full-width map and a settings-style panel of sections (?tab=...).
 */
class SitePageTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_site_page_shows_sections()
    {
        $path = '/sites/' . $this->ids['site'];

        $this->get($path)->assertStatus(200)
            ->assertSee('id="site-tabs"', false)
            ->assertSee('id="map"', false)
            ->assertSeeInOrder(['Site Info', 'Notes', 'Systems', 'Work Orders', 'Jobs', 'Contacts', 'Travel'])
            ->assertSee('260101-0001')
            ->assertSee('J-1001')
            ->assertSee('id="panel-info" role="tabpanel" aria-labelledby="tab-info" >', false);

        // ?tab= opens that section; unknown tabs fall back to Site Info.
        $this->get($path . '?tab=systems')->assertSee('id="tab-systems" aria-controls="panel-systems" aria-selected="true"', false);
        $this->get($path . '?tab=nope')->assertSee('id="tab-info" aria-controls="panel-info" aria-selected="true"', false);

        // Work order filters open the Work Orders section and only list this site's work orders.
        $this->get($path . '?status=Closed')
            ->assertSee('id="tab-workorders" aria-controls="panel-workorders" aria-selected="true"', false)
            ->assertDontSee('260101-0001');

        $site = DB::table('sites')->find($this->ids['site']);
        $other = DB::table('sites')->insertGetId([
            'customer_id' => $this->ids['customer'], 'name' => 'Other Site', 'address1' => '9 Side St',
            'city' => 'Salem', 'state_id' => $site->state_id, 'zip' => '97301',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/sites/' . $other . '?tab=workorders')->assertStatus(200)->assertDontSee('260101-0001')
            ->assertDontSee('J-1001');
    }
}
