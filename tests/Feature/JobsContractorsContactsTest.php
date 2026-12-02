<?php

namespace Tests\Feature;

use App\Contact;
use App\Contractor;
use App\Job;
use App\JobCategory;
use App\JobStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Jobs, contractors, contacts (and their links) and job categories.
 * Sample data: contractor 00001 with contact 00001, job J-1001, category Installation.
 */
class JobsContractorsContactsTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_contractors_get_the_next_five_digit_number()
    {
        $this->post('/contractors', ['name' => 'Acme Sprinkler', 'city' => 'Bend', 'state_id' => $this->ids['state']])
            ->assertRedirect('/contractors/00002');

        $this->get('/contractors/00002')->assertStatus(200)->assertSee('Acme Sprinkler')->assertSee('Bend, OR');
        $this->get('/contractors?q=sprink')->assertSee('Acme Sprinkler')->assertDontSee('Northwest Electric');
    }

    public function test_contractor_with_jobs_cannot_be_deleted()
    {
        $this->delete('/contractors/00001')->assertRedirect('/contractors/00001');
        $this->assertDatabaseHas('contractors', ['number' => '00001']);

        $id = Contractor::where('number', '00001')->value('id');
        Job::query()->delete();
        $this->delete('/contractors/00001')->assertRedirect('/contractors');
        $this->assertDatabaseMissing('contractors', ['number' => '00001']);
        // Its contact is kept, only unlinked.
        $this->assertDatabaseHas('contacts', ['number' => '00001']);
        $this->assertDatabaseMissing('contactables', ['contactable_type' => 'App\Contractor', 'contactable_id' => $id]);
    }

    public function test_new_contact_can_be_created_already_linked_to_a_customer()
    {
        $this->get('/contacts/create?link=customer&id=' . $this->ids['customer'])
            ->assertStatus(200)->assertSee('It will be added to Acme Corp.');

        $this->post('/contacts', [
            'first_name' => 'Sam', 'last_name' => 'Lee', 'email1' => 'sam@acme.example',
            'link' => 'customer', 'link_id' => $this->ids['customer'],
        ])->assertRedirect('/customers/' . $this->ids['customer'] . '?tab=contacts');

        $contact = Contact::where('first_name', 'Sam')->first();
        $this->assertSame('00002', $contact->number);
        $this->get('/customers/' . $this->ids['customer'] . '?tab=contacts')->assertStatus(200)->assertSee('Sam Lee');
    }

    public function test_existing_contact_links_to_sites_and_work_orders_and_unlinks()
    {
        $contact = Contact::where('number', '00001')->first();
        $workOrder = \App\WorkOrder::where('number', $this->ids['work_order'])->first();

        $this->post('/contactlinks', ['contact_id' => $contact->id, 'link' => 'workorder', 'link_id' => $workOrder->id])
            ->assertRedirect($workOrder->path() . '?tab=contacts');
        $this->post('/contactlinks', ['contact_id' => $contact->id, 'link' => 'site', 'link_id' => $this->ids['site']])
            ->assertRedirect('/sites/' . $this->ids['site'] . '#contacts');
        // Linking twice does nothing.
        $this->post('/contactlinks', ['contact_id' => $contact->id, 'link' => 'site', 'link_id' => $this->ids['site']]);

        $this->assertSame(3, DB::table('contactables')->where('contact_id', $contact->id)->count());
        $this->get($workOrder->path() . '?tab=contacts')->assertSee('Pat Rivera');
        $this->get('/sites/' . $this->ids['site'])->assertSee('Pat Rivera');
        $this->get('/contacts/00001?tab=links')->assertSee('Northwest Electric')->assertSee('Warehouse')->assertSee('Work Order ' . $workOrder->number);

        $this->delete('/contacts/00001/links/workorder/' . $workOrder->id, ['back' => 'contact'])->assertRedirect('/contacts/00001');
        $this->assertSame(2, DB::table('contactables')->where('contact_id', $contact->id)->count());
        $this->get('/contacts?link=site')->assertSee('Rivera');
        $this->get('/contacts?link=customer')->assertDontSee('Rivera, Pat');
    }

    public function test_deleting_a_contact_removes_its_links()
    {
        $this->delete('/contacts/00001')->assertRedirect('/contacts');
        $this->assertDatabaseMissing('contacts', ['number' => '00001']);
        $this->assertSame(0, DB::table('contactables')->count());
    }

    public function test_job_create_with_categories_and_unique_number()
    {
        $second = JobCategory::createNumbered(['name' => 'Service']);
        $this->assertSame('00002', $second->number);
        $contractorId = Contractor::where('number', '00001')->value('id');

        $data = [
            'job_number' => 'J-2002', 'site_id' => $this->ids['site'], 'contractor_id' => $contractorId,
            'status' => 'Open', 'scope' => 'Replace panel', 'categories' => [$this->ids['job_category'], $second->id],
        ];
        $this->post('/jobs', $data)->assertRedirect();
        $job = Job::where('job_number', 'J-2002')->first();
        $this->assertSame(['Installation', 'Service'], $job->categories->pluck('name')->all());
        $this->assertSame($this->ids['customer'], $job->customer->id);
        $this->assertSame(1, Activity::forSubject($job)->where('description', 'created')->count());

        // The job number must be unique.
        $this->withExceptionHandling()->from('/jobs/create')->post('/jobs', $data)->assertSessionHasErrors('job_number');
        // ...but saving a job with its own number is fine.
        $this->put($job->path(), ['categories' => [$second->id]] + $data)->assertRedirect($job->path());
        $this->assertSame(['Service'], $job->fresh()->categories->pluck('name')->all());

        $this->get($job->path())->assertSee('J-2002')->assertSee('Northwest Electric')->assertSee('Service');
        $this->get('/jobs?category=' . $second->id)->assertSee('J-2002')->assertDontSee('J-1001');
        $this->get('/customers/' . $this->ids['customer'] . '?tab=jobs')->assertSee('J-2002')->assertSee('J-1001');
        $this->get('/contractors/00001?tab=jobs')->assertSee('J-2002');
    }

    public function test_job_status_change_is_logged_and_shown_in_the_feed()
    {
        $job = Job::find($this->ids['job']);
        $this->put($job->path() . '/status', ['status' => 'Closed'])->assertRedirect($job->path());
        $this->assertSame('Closed', $job->fresh()->status);

        $this->get($job->path() . '?tab=history')->assertSee('changed the status from Open to Closed');
        $this->get('/')->assertStatus(200)->assertSee('Job J-1001');
        // Closed jobs are hidden from the default (Open) Jobs page.
        $this->get('/jobs')->assertDontSee('J-1001');
        $this->get('/jobs?status=any')->assertSee('J-1001');
    }

    public function test_system_must_be_at_the_jobs_site()
    {
        $other = DB::table('sites')->insertGetId([
            'customer_id' => $this->ids['customer'], 'branch_office_id' => DB::table('branch_offices')->value('id'), 'name' => 'Office', 'slug' => 'office',
            'address1' => '3 Main St', 'city' => 'Portland', 'state_id' => $this->ids['state'], 'zip' => '97201',
        ]);
        $this->withExceptionHandling()->from('/jobs/create')->post('/jobs', [
            'job_number' => 'J-3', 'site_id' => $other, 'system_id' => $this->ids['system'],
            'contractor_id' => Contractor::value('id'), 'status' => 'Open',
        ])->assertSessionHasErrors('system_id');
    }

    public function test_job_categories_admin()
    {
        $this->post('/admin/jobcategories', ['name' => 'Retrofit'])->assertRedirect('/admin/jobcategories');
        $retrofit = JobCategory::where('name', 'Retrofit')->first();
        $this->assertSame('00002', $retrofit->number);

        $this->withExceptionHandling()->post('/admin/jobcategories', ['name' => 'Retrofit'])->assertSessionHasErrors('name');

        $this->put('/admin/jobcategories/' . $retrofit->id, ['name' => 'Upgrade']);
        $this->assertSame('Upgrade', $retrofit->fresh()->name);
        $this->get('/admin/jobcategories')->assertSee('Upgrade')->assertSee('00002');

        // In use: not deleted.
        $this->delete('/admin/jobcategories/' . $this->ids['job_category']);
        $this->assertDatabaseHas('job_categories', ['id' => $this->ids['job_category']]);
        $this->delete('/admin/jobcategories/' . $retrofit->id);
        $this->assertDatabaseMissing('job_categories', ['id' => $retrofit->id]);
    }

    public function test_pages_need_their_permissions()
    {
        $user = \App\User::create([
            'first_name' => 'No', 'last_name' => 'Perms', 'email' => 'none@example.com', 'password' => bcrypt('x'),
        ]);
        $this->actingAs($user);
        foreach (['/jobs', '/contractors', '/contacts', '/admin/jobcategories', '/contacts/00001'] as $url) {
            // The app sends unauthorized users back with an "Access Denied" message.
            $this->withExceptionHandling()->get($url)->assertRedirect()->assertSessionHas('flash_message', 'Access Denied.');
        }
    }

    public function test_menus_link_the_new_pages()
    {
        $this->get('/')->assertSee('href="/jobs"', false)->assertSee('href="/contractors"', false)->assertSee('href="/contacts"', false);
        $this->get('/admin')->assertSee('href="/admin/jobcategories"', false);
    }

    public function test_job_statuses_start_with_open_on_hold_closed()
    {
        $this->assertSame(['Open', 'On Hold', 'Closed'], JobStatus::names());
        $this->assertSame('Open', JobStatus::defaultName());
        $this->assertSame('badge-warning', JobStatus::badgeFor('On Hold'));
    }

    public function test_added_status_can_be_used_on_jobs_and_filtered()
    {
        $this->post('/admin/jobstatuses', ['name' => 'Scheduled', 'color' => 'secondary'])->assertRedirect('/admin/jobstatuses');
        $this->assertSame('00004', JobStatus::where('name', 'Scheduled')->value('number'));

        $job = Job::find($this->ids['job']);
        $this->put($job->path() . '/status', ['status' => 'Scheduled'])->assertRedirect($job->path());
        $this->assertSame('Scheduled', $job->fresh()->status);
        $this->get('/jobs?status=Scheduled')->assertSee('J-1001')->assertSee('badge-secondary', false);
        $this->get('/jobs')->assertDontSee('J-1001');

        // Not a status: refused.
        $this->withExceptionHandling()->put($job->path() . '/status', ['status' => 'Nope'])->assertSessionHasErrors('status');
    }

    public function test_renaming_a_status_renames_it_on_its_jobs()
    {
        $open = JobStatus::where('name', 'Open')->first();
        $this->put('/admin/jobstatuses/' . $open->id, ['name' => 'Active', 'color' => 'info'])->assertRedirect('/admin/jobstatuses');

        $this->assertSame('Active', Job::find($this->ids['job'])->status);
        $this->assertSame('Active', JobStatus::defaultName());
        $this->get('/jobs')->assertSee('J-1001');
    }

    public function test_reordering_changes_the_default_status()
    {
        $closed = JobStatus::where('name', 'Closed')->first();
        $this->put('/admin/jobstatuses/' . $closed->id . '/move', ['direction' => 'up']);
        $this->put('/admin/jobstatuses/' . $closed->id . '/move', ['direction' => 'up']);
        $this->put('/admin/jobstatuses/' . $closed->id . '/move', ['direction' => 'up']); // already first

        $this->assertSame(['Closed', 'Open', 'On Hold'], JobStatus::orderBy('sort_order')->pluck('name')->all());
        $this->get('/jobs/create')->assertSee('<option value="Closed" selected', false);
    }

    public function test_status_in_use_cannot_be_deleted()
    {
        $open = JobStatus::where('name', 'Open')->first();
        $this->delete('/admin/jobstatuses/' . $open->id);
        $this->assertDatabaseHas('job_statuses', ['name' => 'Open']);

        $onHold = JobStatus::where('name', 'On Hold')->first();
        $this->delete('/admin/jobstatuses/' . $onHold->id);
        $this->assertDatabaseMissing('job_statuses', ['name' => 'On Hold']);
        $this->assertSame(['Open', 'Closed'], JobStatus::names());
        $this->get('/admin/jobstatuses')->assertStatus(200);
    }
}
