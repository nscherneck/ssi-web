<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Each user's last sort is remembered per table (App\Support\TableSort):
 * a table opened without ?sort= comes back the way they left it.
 */
class TableSortTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    private function saved($table)
    {
        return DB::table('table_sorts')->where('user_id', $this->user->id)->where('table_key', $table)->first();
    }

    public function test_index_tables_remember_the_last_sort()
    {
        $pages = [
            'customers' => ['/customers', 'location'],
            'sites' => ['/sites', 'city'],
            'systems' => ['/systems', 'type'],
            'tests' => ['/tests', 'result'],
            'workorders' => ['/workorders', 'status'],
            'jobs' => ['/jobs', 'status'],
            'contractors' => ['/contractors', 'location'],
            'contacts' => ['/contacts', 'email'],
            'manufacturers' => ['/manufacturers', 'components'],
        ];

        foreach ($pages as $table => [$url, $sort]) {
            $this->get($url . '?sort=' . $sort . '&dir=desc')->assertStatus(200);
            $saved = $this->saved($table);
            $this->assertNotNull($saved, $table . ' sort was not saved');
            $this->assertSame([$sort, 'desc'], [$saved->sort, $saved->dir], $table);

            // Coming back without sort params uses the saved sort.
            $this->get($url)->assertStatus(200)
                ->assertSee('name="sort" value="' . $sort . '"', false)
                ->assertSee('name="dir" value="desc"', false);
        }
    }

    public function test_url_sort_wins_and_bad_values_are_ignored()
    {
        $this->get('/customers?sort=sites&dir=asc');
        $this->get('/customers?sort=name&dir=desc')->assertSee('name="sort" value="name"', false);
        $this->assertSame(['name', 'desc'], [$this->saved('customers')->sort, $this->saved('customers')->dir]);

        // A sort the table doesn't have is not saved, and the saved one stays.
        $this->get('/customers?sort=nonsense')->assertStatus(200);
        $this->assertSame('name', $this->saved('customers')->sort);

        // A saved sort the table no longer has falls back to the default.
        DB::table('table_sorts')->where('user_id', $this->user->id)->update(['sort' => 'gone']);
        $this->get('/customers')->assertStatus(200)->assertSee('name="sort" value="name"', false);

        // Other users keep their own sort.
        $this->assertSame(0, DB::table('table_sorts')->where('user_id', '!=', $this->user->id)->count());
    }

    public function test_tab_tables_remember_their_sort_separately()
    {
        $customer = \App\Customer::withoutGlobalScopes()->find($this->ids['customer']);
        $site = \App\Site::find($this->ids['site']);

        $this->get($customer->path() . '?tab=workorders&sort=site&dir=asc')->assertStatus(200);
        $this->assertSame('site', $this->saved('customer.workorders')->sort);
        $this->assertNull($this->saved('workorders'));

        // Opening the customer page plainly keeps General Info open but sorts the tab's table.
        $page = $this->get($customer->path())->assertStatus(200);
        $page->assertSee('name="sort" value="site"', false);
        $this->assertStringContainsString('id="panel-info" role="tabpanel" aria-labelledby="tab-info" >', preg_replace('/\s+>/', ' >', $page->getContent()));

        $this->get($site->path() . '?tab=workorders&sort=category&dir=desc')->assertStatus(200);
        $this->assertSame('category', $this->saved('site.workorders')->sort);
        $this->get($site->path())->assertSee('name="sort" value="category"', false);

        $component = '/components/' . $this->ids['component'];
        $this->get($component . '?tab=installed&sort=site&dir=desc')->assertStatus(200);
        $this->assertSame('site', $this->saved('component.installed')->sort);
        $this->get($component)->assertSee('name="sort" value="site"', false);

        $manufacturer = '/manufacturer/' . $this->ids['manufacturer'];
        $this->get($manufacturer . '?sort=component_category_id')->assertStatus(200);
        $this->assertSame('component_category_id', $this->saved('manufacturer.components')->sort);
        $this->get($manufacturer . '?sort=drop_table')->assertStatus(200);
        $this->assertSame('component_category_id', $this->saved('manufacturer.components')->sort);
    }
}
