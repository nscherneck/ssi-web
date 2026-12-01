<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The component page: tabbed panel and the Where It's Installed table.
 */
class ComponentPageTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_where_its_installed_table_filters_and_sorts()
    {
        $path = '/components/' . $this->ids['component'];
        $system = DB::table('systems')->find($this->ids['system']);
        DB::table('components_systems')->insert([
            'system_id' => $this->ids['system'], 'component_id' => $this->ids['component'],
            'name' => 'Zulu riser', 'quantity' => 42,
        ]);

        $this->get($path)->assertStatus(200)->assertSee("Where It&#039;s Installed", false)
            ->assertSee('Photos Where Installed')->assertSee('id="panel-details"', false);
        $this->get($path . '?tab=installed')->assertSee('Zulu riser')->assertSee($system->name);
        $this->get($path . '?tab=installed&q=zulu')->assertSee('Zulu riser');
        $this->get($path . '?tab=installed&q=no-such-thing')->assertSee('No systems match')->assertDontSee('Zulu riser');

        // Quantity, largest first: the 42 row comes before the sample row.
        $body = $this->get($path . '?tab=installed&sort=quantity&dir=desc')->getContent();
        $this->assertStringContainsString('tab=installed&amp;sort=', $body);
        $this->assertLessThan(strpos($body, 'pr-7 text-right">2<'), strpos($body, 'pr-7 text-right">42<'));
    }
}
