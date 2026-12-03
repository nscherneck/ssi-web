<?php

namespace Tests\Feature;

use App\WorkOrder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Work orders: numbering, create / edit / status, activity, the customer page tab,
 * photos and files. Reuses SmokeTest's sample data (customer, site, system, user).
 */
class WorkOrderTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function createWorkOrder(array $overrides = [])
    {
        return $this->post('/workorders', $overrides + [
            'site_id' => $this->ids['site'], 'system_id' => $this->ids['system'],
            'category' => 'Break Fix', 'scope' => 'Panel in trouble, find out why',
            'customer_order' => 'PO-123', 'warranty' => '1',
        ]);
    }

    public function test_numbers_are_the_pacific_date_and_a_daily_sequence()
    {
        // 7:30 AM UTC on Dec 2 is still Dec 1 in Oregon.
        Carbon::setTestNow(Carbon::parse('2026-12-02 07:30:00', 'UTC'));

        $this->createWorkOrder()->assertRedirect('/workorders/261201-0001');
        $this->createWorkOrder()->assertRedirect('/workorders/261201-0002');

        Carbon::setTestNow(Carbon::parse('2026-12-02 09:00:00', 'UTC'));
        $this->createWorkOrder()->assertRedirect('/workorders/261202-0001');
    }

    public function test_old_long_numbers_still_open_and_are_shortened_by_the_migration()
    {
        // Links with the four-digit year still work.
        $this->get('/workorders/20260101-0001')->assertStatus(200)->assertSee('260101-0001');

        DB::table('site_work_orders')->where('number', '260101-0001')->update(['number' => '20260101-0001']);
        $migration = require database_path('migrations/2026_12_01_000004_shorten_work_order_numbers.php');
        $migration->up();

        $this->assertDatabaseHas('site_work_orders', ['number' => '260101-0001']);
        $this->assertDatabaseMissing('site_work_orders', ['number' => '20260101-0001']);
    }

    public function test_create_stores_fields_and_logs_activity()
    {
        $this->createWorkOrder()->assertRedirect();

        $wo = WorkOrder::latest('id')->first();
        $this->assertSame('Open', $wo->status);
        $this->assertSame('Break Fix', $wo->category);
        $this->assertSame('PO-123', $wo->customer_order);
        $this->assertTrue($wo->warranty);
        $this->assertFalse($wo->billed);
        $this->assertSame($this->ids['customer'], $wo->customer->id);
        $this->assertSame(1, Activity::forSubject($wo)->where('description', 'created')->count());

        $this->get($wo->path())->assertStatus(200)->assertSee($wo->number)->assertSee('Acme Corp')->assertSee('created it as Open');
        $this->get('/')->assertStatus(200)->assertSee($wo->number);
    }

    public function test_system_must_be_at_the_chosen_site()
    {
        $otherSite = DB::table('sites')->insertGetId([
            'customer_id' => $this->ids['customer'], 'name' => 'Other', 'slug' => 'other', 'address1' => 'x',
            'city' => 'x', 'state_id' => $this->ids['state'], 'zip' => '1', 'added_by' => $this->user->id,
        ]);

        $this->withExceptionHandling()
            ->createWorkOrder(['site_id' => $otherSite])
            ->assertSessionHasErrors('system_id');
    }

    public function test_only_status_changes_are_logged()
    {
        $this->createWorkOrder();
        $wo = WorkOrder::latest('id')->first();
        $fields = [
            'site_id' => $wo->site_id, 'category' => 'Troubleshoot', 'status' => 'Open',
            'scope' => 'New scope', 'diagnosis' => 'Bad detector', 'work_performed' => 'Replaced it', 'billed' => '1',
        ];

        $this->put($wo->path(), $fields)->assertRedirect($wo->path());
        $wo->refresh();
        $this->assertSame('Bad detector', $wo->diagnosis);
        $this->assertTrue($wo->billed);
        $this->assertFalse($wo->warranty, 'unticked box saves as false');
        $this->assertSame(0, Activity::forSubject($wo)->where('description', 'updated')->count());

        $this->put($wo->path(), ['status' => 'On Hold'] + $fields)->assertRedirect();
        $this->put($wo->path() . '/status', ['status' => 'Closed'])->assertRedirect($wo->path());

        $updates = Activity::forSubject($wo)->where('description', 'updated')->oldest('id')->get();
        $this->assertCount(2, $updates);
        $this->assertSame('Open', $updates[0]->properties['old']['status']);
        $this->assertSame('Closed', $updates[1]->properties['attributes']['status']);
        $this->get($wo->path())->assertSee('from On Hold to Closed');
        $this->get('/')->assertSee('a work order to Closed');
    }

    public function test_customer_page_lists_and_filters_work_orders()
    {
        $this->createWorkOrder(['scope' => 'Alpha job']);
        $this->createWorkOrder(['scope' => 'Bravo job', 'category' => 'ITM']);
        $customer = '/customers/' . $this->ids['customer'];

        $this->get($customer)->assertStatus(200)->assertSee('Work Orders')->assertSee('tab-workorders')->assertSee('Alpha job');
        $this->get($customer . '?tab=workorders&category=ITM')
            ->assertSee('Bravo job')->assertDontSee('Alpha job');
        $this->get($customer . '?q=alpha')->assertSee('Alpha job')->assertDontSee('Bravo job');
        $this->get('/workorders?status=Closed')->assertSee('No work orders match');
    }

    public function test_customers_table_counts_open_work_orders_and_sorts()
    {
        $this->createWorkOrder();
        $this->createWorkOrder();
        $this->createWorkOrder();
        WorkOrder::latest('id')->first()->update(['status' => 'Closed']);
        $name = DB::table('customers')->where('id', $this->ids['customer'])->value('name');
        $open = WorkOrder::where('status', 'Open')->whereIn('site_id', DB::table('sites')->where('customer_id', $this->ids['customer'])->pluck('id'))->count();
        $this->assertGreaterThanOrEqual(2, $open);

        $this->get('/customers')->assertStatus(200)->assertSee('Open Work Orders')
            ->assertSee('?tab=workorders&amp;status=Open" class="ssi-link font-semibold">' . $open . '</a>', false);
        $this->get('/customers?sort=open_work_orders&dir=desc')->assertStatus(200)->assertSee($name);
        $this->get('/customers?sort=sites')->assertStatus(200);
        $this->get('/customers?q=' . urlencode($name))->assertSee($name);
        $this->get('/customers?q=zzz-no-such-customer')->assertSee('No customers match');
    }

    public function test_work_orders_page_shows_open_ones_unless_another_status_is_picked()
    {
        $this->createWorkOrder(['scope' => 'Alpha job']);
        $this->createWorkOrder(['scope' => 'Bravo job', 'status' => 'Closed']);

        $this->get('/workorders')->assertStatus(200)->assertSee('Alpha job')->assertDontSee('Bravo job')
            ->assertSee('data-default="[&quot;Open&quot;]"', false)->assertSee('data-multi-select-all', false);
        $this->get('/workorders?status=Closed')->assertSee('Bravo job')->assertDontSee('Alpha job');
        $this->get('/workorders?status=any')->assertSee('Alpha job')->assertSee('Bravo job');
        // Several statuses at once (the multi-select sends status[]=...).
        $this->createWorkOrder(['scope' => 'Charlie job', 'status' => 'On Hold']);
        $this->get('/workorders?status[]=Closed&status[]=On+Hold')
            ->assertSee('Bravo job')->assertSee('Charlie job')->assertDontSee('Alpha job');
        $this->get('/')->assertSee('>Main', false)->assertSee('href="/workorders"', false);
    }

    public function test_work_orders_queue_rows_have_directions_to_the_site()
    {
        \Illuminate\Support\Facades\DB::table('sites')->where('id', $this->ids['site'])->update(['lat' => 45.52, 'lon' => -122.68]);
        $this->createWorkOrder(['scope' => 'Directions test']);
        $this->get('/workorders')->assertSee('Directions test')
            ->assertSee('data-lat="45.52" data-lon="-122.68"', false);
    }

    public function test_photo_and_file_upload()
    {
        Storage::fake('s3');
        $this->createWorkOrder();
        $wo = WorkOrder::latest('id')->first();

        $this->post($wo->path() . '/photos', [
            'image' => UploadedFile::fake()->image('panel.jpg', 800, 600), 'caption' => 'Panel',
        ])->assertRedirect($wo->path() . '?tab=photos');
        $photo = \App\Photo::latest('id')->first();
        $this->assertSame('App\WorkOrder', $photo->photoable_type);
        Storage::disk('s3')->assertExists("{$photo->path}/{$photo->file_name}.jpg");
        Storage::disk('s3')->assertExists("{$photo->path}/thumbnails/thumb-{$photo->file_name}.jpg");

        $this->post($wo->path() . '/documents', ['document' => UploadedFile::fake()->create('quote.pdf', 10)])->assertRedirect();
        $this->post($wo->path() . '/documents', ['document' => UploadedFile::fake()->create('quote.pdf', 10)])->assertRedirect();
        $names = \App\Document::where('documentable_type', 'App\WorkOrder')->pluck('file_name')->all();
        $this->assertSame(['quote', 'quote (2)'], $names);

        $this->get($wo->path())->assertStatus(200)->assertSee('quote (2).pdf')->assertSee('Panel');
        $this->get('/')->assertSee('a photo on work order');

        // Can't delete a work order that still has photos or files.
        $this->delete($wo->path())->assertRedirect($wo->path());
        $this->assertNotNull($wo->fresh());

        $this->delete('/workorders/photos/' . $photo->id)->assertRedirect();
        foreach (\App\Document::where('documentable_type', 'App\WorkOrder')->get() as $doc) {
            $this->delete('/workorders/documents/' . $doc->id)->assertRedirect();
        }
        $this->delete($wo->path())->assertRedirect('/customers/' . $this->ids['customer'] . '?tab=workorders');
        $this->assertNull($wo->fresh());
    }

    public function test_users_without_the_permission_cannot_see_work_orders()
    {
        $this->user->revokePermissionTo('View Work Order');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        // Spatie's "not authorized" is shown as a flash message and a redirect back.
        $this->withExceptionHandling()->get('/workorders')->assertRedirect();
        $this->get('/customers/' . $this->ids['customer'])->assertStatus(200)->assertDontSee('tab-workorders');
    }

    public function test_permission_migration_grants_to_roles_that_edit_systems()
    {
        $role = \Spatie\Permission\Models\Role::create(['name' => 'Office', 'guard_name' => 'web']);
        $role->givePermissionTo('Edit System');
        \Spatie\Permission\Models\Permission::whereIn('name', ['View Work Order', 'Create Work Order', 'Edit Work Order', 'Delete Work Order'])->get()
            ->each(function ($p) use ($role) { $role->revokePermissionTo($p); });

        $migration = require database_path('migrations/2026_12_01_000003_add_work_order_permissions.php');
        $migration->up();

        $role = $role->fresh();
        $this->assertTrue($role->hasPermissionTo('Edit Work Order'));
        $this->assertFalse($role->hasPermissionTo('Delete Work Order'));
    }
}
