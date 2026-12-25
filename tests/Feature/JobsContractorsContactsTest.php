<?php

namespace Tests\Feature;

use App\Contact;
use App\Contractor;
use App\Job;
use App\JobCategory;
use App\JobStatus;
use App\JobTrackingStatus;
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

    public function test_creating_editing_and_deleting_a_contact_shows_in_the_feed()
    {
        $this->post('/contacts', ['first_name' => 'Sam', 'last_name' => 'Lee'])->assertRedirect('/contacts/00002');
        $contact = Contact::where('number', '00002')->first();
        $this->assertSame(1, Activity::forSubject($contact)->where('description', 'created')->count());
        $this->get('/')->assertSee('created a contact')->assertSee('Sam Lee')->assertSee('/contacts/00002', false);

        // Saving without a change logs nothing; a real change logs "updated".
        $this->put('/contacts/00002', ['first_name' => 'Sam', 'last_name' => 'Lee']);
        $this->assertSame(0, Activity::forSubject($contact)->where('description', 'updated')->count());
        $this->put('/contacts/00002', ['first_name' => 'Sam', 'last_name' => 'Lee', 'title' => 'Owner']);
        $this->assertSame(1, Activity::forSubject($contact)->where('description', 'updated')->count());
        $this->get('/')->assertSee('updated a contact');

        $this->delete('/contacts/00002')->assertRedirect('/contacts');
        $this->assertSame(1, Activity::where('subject_type', 'App\Contact')->where('subject_id', $contact->id)->where('description', 'deleted')->count());
        $this->get('/')->assertStatus(200)->assertSee('deleted a contact (Sam Lee)')->assertSee('a contact that has since been deleted');
    }

    public function test_notes_on_contractors_and_contacts_and_fax_on_contacts()
    {
        $this->get('/contractors/create')->assertSee('name="notes"', false);
        $this->post('/contractors', ['name' => 'Delta Alarm', 'notes' => "Gate code 1234\nAsk for Pat"])
            ->assertRedirect('/contractors/00002');
        $this->get('/contractors/00002')->assertSee('Gate code 1234')->assertSee('Ask for Pat');

        $this->get('/contacts/create')->assertSee('name="fax"', false)->assertSee('name="notes"', false);
        $this->post('/contacts', ['first_name' => 'Rae', 'title' => 'Facilities Manager', 'fax' => '503.555.0199', 'notes' => 'Prefers email.'])
            ->assertRedirect('/contacts/00002');
        $contact = Contact::where('first_name', 'Rae')->first();
        $this->assertSame('(503) 555-0199', $contact->fax);
        $this->get('/contacts/00002')->assertSee('(503) 555-0199')->assertSee('Prefers email.')->assertSee('Facilities Manager');
        $this->get('/contacts?q=facilities')->assertSee('Rae')->assertSee('Facilities Manager');

        $this->withExceptionHandling()->from('/contacts/create')->post('/contacts', ['first_name' => 'Bad', 'fax' => '12'])->assertSessionHasErrors('fax');
    }

    public function test_quick_link_cards_show_the_label_without_the_customer_name()
    {
        \Illuminate\Support\Facades\DB::table('customers')->where('id', $this->ids['customer'])->update(['name' => 'Verizon Wireless']);
        $html = $this->get('/')->assertSee('Quick Links')->getContent();
        $cards = substr($html, strpos($html, 'id="h-quick"'));
        $cards = substr($cards, 0, strpos($cards, '</section>'));
        $this->assertStringContainsString('>Verizon</span>', $cards);
        $this->assertStringNotContainsString('Verizon Wireless', $cards);
    }

    public function test_contractor_page_has_directions_to_its_address()
    {
        $this->post('/contractors', ['name' => 'Far Away Fire', 'address1' => '12 Elm St', 'city' => 'Bend',
            'state_id' => $this->ids['state'], 'zip' => '97701'])->assertRedirect('/contractors/00002');
        $this->get('/contractors/00002')->assertSee('js-map-chooser', false)
            ->assertSee('data-address="12 Elm St, Bend, OR 97701"', false);

        // No address: no button.
        $this->post('/contractors', ['name' => 'Nowhere Inc']);
        $this->get('/contractors/00003')->assertDontSee('js-map-chooser', false);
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
        // The Jobs page shows every status unless one is picked.
        $this->get('/jobs')->assertSee('J-1001')->assertSee('data-multi-select-all', false);
        $this->get('/jobs?status=any')->assertSee('J-1001');
        $this->get('/jobs?status=Open')->assertDontSee('J-1001');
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
        $this->get('/jobs?status=Open')->assertDontSee('J-1001');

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

    protected function tracking($kind, $name)
    {
        return JobTrackingStatus::where('kind', $kind)->where('name', $name)->first();
    }

    public function test_design_and_permit_statuses_are_saved_on_a_job()
    {
        $contractorId = Contractor::where('number', '00001')->value('id');
        $data = [
            'job_number' => 'J-5005', 'site_id' => $this->ids['site'], 'contractor_id' => $contractorId, 'status' => 'Open',
            'design_work' => '1',
            'design_status_id' => $this->tracking('design', 'In Progress')->id,
            'fire_permit_status_id' => $this->tracking('fire_permit', 'Applied')->id,
            'electrical_permit_status_id' => $this->tracking('electrical_permit', 'Not Required')->id,
        ];
        $this->post('/jobs', $data)->assertRedirect();
        $job = Job::where('job_number', 'J-5005')->first();
        $this->assertTrue($job->design_work);
        $this->assertSame('In Progress', $job->designStatus->name);
        $this->assertSame('Applied', $job->firePermitStatus->name);
        $this->assertSame('Not Required', $job->electricalPermitStatus->name);
        $this->get($job->path())->assertSee('Design Status')->assertSee('In Progress')->assertSee('Applied');

        $this->get('/jobs?status=any&fire_permit=' . $this->tracking('fire_permit', 'Applied')->id)
            ->assertSee('J-5005')->assertDontSee('J-1001');
        $this->get('/jobs?status=any&design_work=no')->assertSee('J-1001')->assertDontSee('J-5005');

        // Unticking Design Work clears the Design Status.
        $this->put($job->path(), ['design_work' => null] + $data)->assertRedirect($job->path());
        $job->refresh();
        $this->assertFalse($job->design_work);
        $this->assertNull($job->design_status_id);
        $this->get($job->path())->assertDontSee('Design Status');
    }

    public function test_a_status_of_the_wrong_kind_is_refused()
    {
        $job = Job::find($this->ids['job']);
        $this->withExceptionHandling()->from($job->path() . '/edit')->put($job->path(), [
            'job_number' => 'J-1001', 'site_id' => $this->ids['site'], 'contractor_id' => $job->contractor_id, 'status' => 'Open',
            'fire_permit_status_id' => $this->tracking('design', 'Complete')->id,
        ])->assertSessionHasErrors('fire_permit_status_id');
    }

    public function test_permit_status_admin_pages()
    {
        $this->post('/admin/firepermitstatuses', ['name' => 'Waiting on AHJ', 'color' => 'warning'])->assertRedirect('/admin/firepermitstatuses');
        $added = $this->tracking('fire_permit', 'Waiting on AHJ');
        $this->assertNotNull($added);
        // Same name is fine in another list.
        $this->post('/admin/electricalpermitstatuses', ['name' => 'Waiting on AHJ', 'color' => 'warning']);
        $this->assertNotNull($this->tracking('electrical_permit', 'Waiting on AHJ'));
        $this->withExceptionHandling()->post('/admin/firepermitstatuses', ['name' => 'Waiting on AHJ', 'color' => 'info'])
            ->assertSessionHasErrors('name');

        $this->put('/admin/firepermitstatuses/' . $added->id, ['name' => 'With AHJ', 'color' => 'info']);
        $this->assertSame('With AHJ', $added->fresh()->name);
        $this->get('/admin/firepermitstatuses')->assertSee('With AHJ')->assertDontSee('Waiting on AHJ');

        // An id from another list is not found here.
        $this->withExceptionHandling()->put('/admin/designstatuses/' . $added->id, ['name' => 'X', 'color' => 'info'])->assertStatus(404);

        $this->put('/admin/firepermitstatuses/' . $added->id . '/move', ['direction' => 'up']);
        $this->assertSame('With AHJ', JobTrackingStatus::ofKind('fire_permit')->reverse()->values()[1]->name);

        Job::where('id', $this->ids['job'])->update(['fire_permit_status_id' => $added->id]);
        $this->delete('/admin/firepermitstatuses/' . $added->id);
        $this->assertNotNull($added->fresh());
        Job::where('id', $this->ids['job'])->update(['fire_permit_status_id' => null]);
        $this->delete('/admin/firepermitstatuses/' . $added->id);
        $this->assertNull($added->fresh());
    }

    public function test_admin_menu_lists_the_status_pages()
    {
        $this->get('/admin')->assertSee('Design Statuses')->assertSee('Fire Permit Statuses')->assertSee('Electrical Permit Statuses');
    }

    public function test_contractor_is_optional_on_a_job()
    {
        $this->post('/jobs', [
            'job_number' => 'J-NC1', 'site_id' => $this->ids['site'], 'status' => 'Open', 'contractor_id' => '',
        ])->assertRedirect();
        $job = Job::where('job_number', 'J-NC1')->first();
        $this->assertNull($job->contractor_id);

        $this->get($job->path())->assertStatus(200)->assertSee('No contractor');
        $this->get('/jobs')->assertStatus(200)->assertSee('J-NC1');
        $this->get('/customers/' . $this->ids['customer'] . '?tab=jobs')->assertStatus(200)->assertSee('J-NC1');
    }

    public function test_jobs_page_filters_take_several_values()
    {
        $contractorId = Contractor::where('number', '00001')->value('id');
        $service = JobCategory::createNumbered(['name' => 'Service']);
        $base = ['site_id' => $this->ids['site'], 'contractor_id' => $contractorId];
        $this->post('/jobs', $base + ['job_number' => 'J-HOLD', 'status' => 'On Hold', 'categories' => [$service->id],
            'fire_permit_status_id' => $this->tracking('fire_permit', 'Issued')->id]);
        $this->post('/jobs', $base + ['job_number' => 'J-CLOSED', 'status' => 'Closed',
            'fire_permit_status_id' => $this->tracking('fire_permit', 'Applied')->id]);

        // Nothing picked: every job.
        $this->get('/jobs')->assertSee('J-1001')->assertSee('J-HOLD')->assertSee('J-CLOSED');

        // Several statuses.
        $this->get('/jobs?status[]=Open&status[]=On+Hold')
            ->assertSee('J-1001')->assertSee('J-HOLD')->assertDontSee('J-CLOSED')
            ->assertSee('Open, On Hold');
        // Indexed form (what sort and page links build) and the old single value both work.
        $this->get('/jobs?status[0]=Closed&status[1]=On+Hold')->assertSee('J-CLOSED')->assertSee('J-HOLD')->assertDontSee('J-1001');
        $this->get('/jobs?status=Closed')->assertSee('J-CLOSED')->assertDontSee('J-HOLD');
        $this->get('/jobs?status=any')->assertSee('J-1001')->assertSee('J-CLOSED');

        // Several categories: a job with any of them.
        $this->get('/jobs?category[]=' . $this->ids['job_category'] . '&category[]=' . $service->id)
            ->assertSee('J-1001')->assertSee('J-HOLD')->assertDontSee('J-CLOSED');

        // Several permit statuses.
        $this->get('/jobs?fire_permit[]=' . $this->tracking('fire_permit', 'Issued')->id . '&fire_permit[]=' . $this->tracking('fire_permit', 'Applied')->id)
            ->assertSee('J-HOLD')->assertSee('J-CLOSED')->assertDontSee('J-1001');

        // Sort links keep every picked value.
        $this->get('/jobs?status[]=Open&status[]=Closed')
            ->assertSee(htmlspecialchars('status%5B0%5D=Open&status%5B1%5D=Closed'), false);
    }

    public function test_documents_can_be_added_edited_and_deleted()
    {
        \Illuminate\Support\Facades\Storage::fake('s3');
        $job = Job::find($this->ids['job']);
        $bid = \App\JobDocumentCategory::where('name', 'Bid')->firstOrFail(); // seeded by the migration
        $permit = \App\JobDocumentCategory::create(['name' => 'Permit']);

        $this->get($job->path())->assertStatus(200)->assertSee('Documents')->assertSee('No documents yet.')
            ->assertSee('>Permit</option>', false);
        // Old Bid Documents links open the Documents tab.
        $this->get($job->path() . '?tab=bids')->assertSee('id="panel-documents" role="tabpanel" aria-labelledby="tab-documents" >', false);

        $file = fn () => \Illuminate\Http\UploadedFile::fake()->create('bid set.pdf', 10);
        $this->post($job->path() . '/documents', ['document' => $file(), 'description' => 'Rev A drawings', 'job_document_category_id' => $bid->id])
            ->assertRedirect($job->path() . '?tab=documents');
        $this->post($job->path() . '/documents', ['document' => $file()])->assertRedirect();
        $this->withExceptionHandling()->from($job->path())->post($job->path() . '/documents', ['document' => $file(), 'job_document_category_id' => 999999])
            ->assertSessionHasErrors('job_document_category_id');

        $docs = \App\JobDocument::where('job_id', $job->id)->orderBy('id')->get();
        $this->assertCount(2, $docs);
        $this->assertSame(['bid set', 'bid set (2)'], $docs->pluck('file_name')->all());
        $this->assertSame($bid->id, $docs[0]->job_document_category_id);
        $this->assertNull($docs[1]->job_document_category_id);
        $this->assertSame($this->user->id, $docs[0]->added_by);
        $this->assertNull($docs[0]->updated_by);
        \Illuminate\Support\Facades\Storage::disk('s3')->assertExists("customer-data/job_documents/{$job->id}/bid set (2).pdf");

        $this->put($docs[0]->path(), ['description' => 'Rev B drawings', 'job_document_category_id' => $permit->id])
            ->assertRedirect($job->path() . '?tab=documents');
        $this->assertSame($this->user->id, $docs[0]->fresh()->updated_by);
        $this->assertSame($permit->id, $docs[0]->fresh()->job_document_category_id);

        $this->get($job->path() . '?tab=documents')->assertStatus(200)
            ->assertSee('bid set (2).pdf')->assertSee('Rev B drawings')->assertSee('Permit')
            ->assertSee('Added by ' . $this->user->full_name)->assertSee('Edited by ' . $this->user->full_name)
            // The add dialog is the upload form, not a copy of the last document's edit form.
            ->assertSee('action="' . $job->path() . '/documents" method="POST"  enctype="multipart/form-data"', false);

        // A job with documents can't be deleted.
        $this->delete($job->path())->assertRedirect($job->path());
        $this->assertNotNull($job->fresh());

        foreach ($docs as $doc) {
            $this->delete($doc->path())->assertRedirect($job->path() . '?tab=documents');
        }
        $this->assertSame(0, \App\JobDocument::where('job_id', $job->id)->count());
        \Illuminate\Support\Facades\Storage::disk('s3')->assertMissing("customer-data/job_documents/{$job->id}/bid set.pdf");
    }

    public function test_documents_need_edit_job_to_change()
    {
        $job = Job::find($this->ids['job']);
        $doc = \App\JobDocument::create([
            'job_id' => $job->id, 'path' => 'x', 'file_name' => 'bid', 'ext' => 'pdf', 'added_by' => $this->user->id,
        ]);
        $this->user->revokePermissionTo('Edit Job');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get($job->path() . '?tab=documents')->assertStatus(200)->assertSee('bid.pdf')->assertDontSee('Add Document');
        // Spatie's "not authorized" is a flash message and a redirect back.
        $this->withExceptionHandling()->from($job->path())->put($doc->path(), ['description' => 'x'])->assertRedirect($job->path());
        $this->withExceptionHandling()->from($job->path())->delete($doc->path())->assertRedirect($job->path());
        $this->assertNull($doc->fresh()->description);
    }

    public function test_admin_can_add_rename_and_delete_job_document_categories()
    {
        $this->user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('Admin Dashboard', 'web'));
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get('/admin/jobdocumentcategories')->assertStatus(200)->assertSee('Job Document Categories')->assertSee('Bid');

        $this->post('/admin/jobdocumentcategories', ['name' => 'Submittal'])->assertRedirect('/admin/jobdocumentcategories');
        $this->withExceptionHandling()->from('/admin/jobdocumentcategories')->post('/admin/jobdocumentcategories', ['name' => 'Submittal'])->assertSessionHasErrors('name');
        $category = \App\JobDocumentCategory::where('name', 'Submittal')->firstOrFail();

        $this->put('/admin/jobdocumentcategories/' . $category->id, ['name' => 'Submittals'])->assertRedirect();
        $this->assertSame('Submittals', $category->fresh()->name);

        // A category in use can't be deleted.
        $doc = \App\JobDocument::create(['job_id' => $this->ids['job'], 'job_document_category_id' => $category->id, 'path' => 'x', 'file_name' => 'a', 'ext' => 'pdf']);
        $this->delete('/admin/jobdocumentcategories/' . $category->id)->assertRedirect();
        $this->assertNotNull($category->fresh());

        $doc->delete();
        $this->delete('/admin/jobdocumentcategories/' . $category->id)->assertRedirect('/admin/jobdocumentcategories');
        $this->assertNull($category->fresh());
    }

    public function test_documents_tab_has_filters_when_there_are_several_documents()
    {
        $job = Job::find($this->ids['job']);
        $bid = \App\JobDocumentCategory::where('name', 'Bid')->firstOrFail();
        $make = fn ($name, $cat) => \App\JobDocument::create([
            'job_id' => $job->id, 'job_document_category_id' => $cat, 'path' => 'x', 'file_name' => $name, 'ext' => 'pdf',
        ]);

        $make('first', $bid->id);
        // One document: no filters.
        $this->get($job->path() . '?tab=documents')->assertDontSee('data-doc-filter-search', false);

        $make('second', null);
        $this->get($job->path() . '?tab=documents')->assertStatus(200)
            ->assertSee('data-doc-filter-search', false)
            ->assertSee('<option value="' . $bid->id . '">Bid</option>', false)
            ->assertSee('<option value="none">No category</option>', false)
            ->assertSee('data-doc-category="' . $bid->id . '"', false)
            ->assertSee('data-doc-category=""', false)
            ->assertSee('js/job-documents-filter.js', false);
    }

    public function test_documents_tab_offers_list_and_thumbnails_with_file_type_icons()
    {
        $job = Job::find($this->ids['job']);
        foreach (['pdf', 'xlsx', 'dwg'] as $ext) {
            \App\JobDocument::create(['job_id' => $job->id, 'path' => 'x', 'file_name' => 'plan', 'ext' => $ext]);
        }

        $this->assertSame(['icon' => 'file-pdf', 'color' => 'text-red-600', 'label' => 'PDF'], (new \App\JobDocument(['ext' => 'PDF']))->fileType());
        $this->assertSame('file-word', (new \App\JobDocument(['ext' => 'docx']))->fileType()['icon']);
        $this->assertSame(['file-other', 'XYZ'], array_values(array_intersect_key((new \App\JobDocument(['ext' => 'xyz']))->fileType(), ['icon' => 1, 'label' => 1])));

        $this->get($job->path() . '?tab=documents')->assertStatus(200)
            ->assertSee('data-doc-view="list"', false)->assertSee('data-doc-view="thumbnails"', false)
            ->assertSee('data-doc-view-panel="thumbnails" hidden', false)
            ->assertSee('>Thumbnails</span>', false)
            ->assertSee('title="PDF"', false)->assertSee('title="Excel"', false)->assertSee('>DWG</span>', false);
    }
}
