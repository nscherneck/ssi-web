<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Loads the main pages as a logged-in admin and checks that each one renders.
 *
 * This is the safety net for the Laravel upgrades: it runs against a MySQL
 * database built from database/schema/mysql-schema.sql (see .github/workflows/ci.yml),
 * so it exercises the real production table structure.
 */
class SmokeTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    /**
     * Every GET page that takes no special input, with ids filled in from the sample data.
     */
    public static function pageProvider(): array
    {
        // Not listed: /customer, /sales, /fleet and /team. Those routes were already
        // broken before the upgrade (missing view or controller method) and nothing links to them.
        return [
            ['/'],
            ['/engineering'],
            ['/service/home'],
            ['/service/metrics'],
            ['/service/metrics/systemtypes/{system_type}'],
            ['/docs'],
            ['/admin'],
            ['/admin/users'],
            ['/admin/roles'],
            ['/admin/permissions'],
            ['/admin/branchoffices'],
            ['/profile'],
            ['/changepassword'],
            ['/customers'],
            ['/customers/{customer}'],
            ['/sites'],
            ['/sites/{site}'],
            ['/sites/nearest?lat=45.5&lon=-122.6'],
            ['/systems'],
            ['/systems?system_type=1&ssi_install=yes'],
            ['/systems/{system}'],
            ['/systems/{system}?tab=itm'],
            ['/systems/{system}?tab=photos'],
            ['/manufacturers'],
            ['/manufacturers?sort=name'],
            ['/manufacturer/{manufacturer}'],
            ['/components/{component}'],
            ['/components/{component}?tab=installed&q=a&sort=quantity&dir=desc'],
            ['/components/{component}?tab=installed-photos'],
            ['/tests'],
            ['/tests/{test}'],
            ['/createsystemtype'],
            ['/workorders'],
            ['/workorders?status=Open&category=ITM&sort=site&dir=asc&q=panel'],
            ['/workorders/create'],
            ['/workorders/create?site={site}'],
            ['/workorders/{work_order}'],
            ['/workorders/{work_order}?tab=photos'],
            ['/workorders/{work_order}?tab=history'],
            ['/workorders/{work_order}/edit'],
            ['/customers/{customer}?tab=workorders&status=Open&sort=status'],
            ['/customers/{customer}?tab=notes'],
            ['/customers/{customer}?tab=sites'],
            ['/customers/{customer}?tab=jobs'],
            ['/customers/{customer}?tab=contacts'],
            ['/workorders/{work_order}?tab=contacts'],
            ['/jobs'],
            ['/jobs?status=any&category={job_category}&sort=contractor&dir=desc&q=J'],
            ['/jobs/create'],
            ['/jobs/create?site={site}'],
            ['/jobs/{job}'],
            ['/jobs/{job}?tab=history'],
            ['/jobs/{job}/edit'],
            ['/contractors'],
            ['/contractors?q=north&sort=jobs'],
            ['/contractors/create'],
            ['/contractors/{contractor}'],
            ['/contractors/{contractor}?tab=contacts'],
            ['/contractors/{contractor}?tab=jobs'],
            ['/contractors/{contractor}/edit'],
            ['/contacts'],
            ['/contacts?link=contractor&sort=email&q=pat'],
            ['/contacts/create'],
            ['/contacts/create?link=customer&id={customer}'],
            ['/contacts/{contact}'],
            ['/contacts/{contact}?tab=links'],
            ['/contacts/{contact}/edit'],
            ['/admin/jobcategories'],
            ['/admin/jobstatuses'],
            ['/admin/designstatuses'],
            ['/admin/firepermitstatuses'],
            ['/admin/electricalpermitstatuses'],
            ['/jobs?status=any&design_work=yes&fire_permit=1&electrical_permit=1&design=1'],
        ];
    }

    #[DataProvider('pageProvider')]
    public function test_page_renders($path)
    {
        $url = preg_replace_callback('/\{(\w+)\}/', function ($m) {
            return $this->ids[$m[1]];
        }, $path);

        $response = $this->get($url);

        $this->assertEquals(200, $response->getStatusCode(), "GET {$url} returned {$response->getStatusCode()}");
    }

    public function test_login_page_renders_for_guests()
    {
        auth()->logout();

        $this->get('/login')->assertStatus(200);
    }

    public function test_guests_are_redirected_to_login()
    {
        auth()->logout();

        $this->withExceptionHandling()->get('/')->assertRedirect('/login');
    }

    public function test_login_with_correct_password_works()
    {
        auth()->logout();

        $this->post('/login', ['email' => 'smoke-test@example.com', 'password' => 'secret'])
            ->assertRedirect('/home');

        $this->assertAuthenticatedAs($this->user);
        $this->assertNotNull($this->user->fresh()->last_login, 'login listener should set last_login');
    }

    public function test_login_with_wrong_password_fails()
    {
        auth()->logout();

        $this->withExceptionHandling()
            ->post('/login', ['email' => 'smoke-test@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_test_report_pdf_downloads()
    {
        $response = $this->get('/tests/report/' . $this->ids['test']);

        $response->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_weekly_update_email_renders()
    {
        $html = (new \App\Mail\WeeklyUpdate)->render();

        $this->assertNotEmpty($html);
    }

    public function test_create_customer()
    {
        $this->post('/customers', [
            'name' => 'New Customer', 'address1' => '9 Elm St', 'city' => 'Salem',
            'state_id' => (string) $this->ids['state'], 'zip' => '97301',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', ['name' => 'New Customer', 'slug' => 'new-customer']);
        $this->assertDatabaseHas('activity_log', ['description' => 'created', 'subject_type' => 'App\Customer']);
    }

    public function test_create_test_and_note()
    {
        $this->post('/system/' . $this->ids['system'] . '/tests/store', [
            'test_date' => '2026-06-01', 'technician_id' => $this->user->id,
            'test_type_id' => $this->ids['test_type'], 'test_result_id' => $this->ids['test_result'],
        ])->assertRedirect();

        $test = \App\Test::latest('id')->first();
        $this->assertEquals('2026-06-01', $test->test_date->format('Y-m-d'));

        $this->post('/tests/' . $test->id . '/testnotes/store', ['note' => 'All good'])
            ->assertRedirect('/tests/' . $test->id);

        $this->assertDatabaseHas('test_notes', ['test_id' => $test->id, 'note' => 'All good']);
    }

    public function test_update_system_notes_is_logged()
    {
        $this->put('/systems/' . $this->ids['system'], [
            'name' => 'Server Room', 'system_type_id' => $this->ids['system_type'],
            'install_date' => '2015-01-01', 'notes' => 'Updated notes', 'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('systems', ['id' => $this->ids['system'], 'notes' => 'Updated notes']);
        $this->assertDatabaseHas('activity_log', ['description' => 'updated', 'subject_type' => 'App\System', 'subject_id' => $this->ids['system']]);
    }

    public function test_system_components_table_shortens_description_and_category()
    {
        $component = \Illuminate\Support\Facades\DB::table('components_systems')->where('system_id', $this->ids['system'])->value('component_id');
        \Illuminate\Support\Facades\DB::table('components')->where('id', $component)
            ->update(['description' => 'Photoelectric smoke detector with base']);
        // Category 1 is one of the "Detection & controls" categories the System page lists.
        \Illuminate\Support\Facades\DB::table('component_category')->updateOrInsert(['id' => 1], ['name' => 'Initiating Device Detector']);
        \Illuminate\Support\Facades\DB::table('components')->where('id', $component)->update(['component_category_id' => 1]);

        $this->get('/systems/' . $this->ids['system'] . '?tab=components')
            ->assertSee('Photoelectric smoke...')
            ->assertSee('title="Photoelectric smoke detector with base"', false)
            ->assertSee('Initiating Device De...')
            ->assertSee('title="Initiating Device Detector"', false);
    }

    public function test_pin_and_unpin()
    {
        $this->post('/pins', ['type' => 'site', 'id' => $this->ids['site']])->assertRedirect();
        $pin = \App\Pin::first();
        $this->assertNotNull($pin);

        $this->delete('/pins/' . $pin->id)->assertRedirect();
        $this->assertDatabaseMissing('pins', ['id' => $pin->id]);
    }

    public function test_jobs_and_work_orders_can_be_pinned()
    {
        $job = \App\Job::findOrFail($this->ids['job']);
        $this->get($job->path())->assertSee('name="type" value="job"', false);
        $this->post('/pins', ['type' => 'job', 'id' => $job->id])->assertRedirect();

        $this->post('/workorders', [
            'site_id' => $this->ids['site'], 'category' => 'Break Fix', 'scope' => 'Pin me',
        ]);
        $workOrder = \App\WorkOrder::latest('id')->first();
        $this->get($workOrder->path())->assertSee('name="type" value="workorder"', false);
        $this->post('/pins', ['type' => 'workorder', 'id' => $workOrder->id])->assertRedirect();

        $this->assertSame(['job', 'workorder'], \App\Pin::orderBy('id')->get()->pluck('type')->all());
        $this->get($job->path())->assertSee('Pinned');
        $this->get('/')->assertSee('Job ' . $job->job_number)->assertSee('Work Order ' . $workOrder->number);
        $this->get('/profile')->assertSee('Job ' . $job->job_number)->assertSee('Work Order ' . $workOrder->number);
    }

    public function test_up_to_twelve_pins()
    {
        $this->assertSame(12, \App\Pin::MAX_PER_USER);
        \App\Pin::create(['user_id' => auth()->id(), 'pinnable_type' => 'page', 'pinnable_id' => 1]);
        \App\Pin::create(['user_id' => auth()->id(), 'pinnable_type' => 'page', 'pinnable_id' => 2]);
        foreach (range(1, 10) as $n) {
            $site = \Illuminate\Support\Facades\DB::table('sites')->insertGetId([
                'customer_id' => $this->ids['customer'], 'name' => 'Pin Site ' . $n,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->post('/pins', ['type' => 'site', 'id' => $site])->assertSessionHas('flash_message');
        }
        $this->assertSame(12, \App\Pin::count());
        $this->get('/')->assertSee('of 12');

        $this->post('/pins', ['type' => 'customer', 'id' => $this->ids['customer']]);
        $this->assertSame(12, \App\Pin::count());
    }

    public function test_jobs_and_work_orders_list_pages_can_be_pinned()
    {
        $this->get('/jobs')->assertSee('name="page" value="jobs"', false);
        $this->post('/pins', ['page' => 'jobs'])->assertRedirect();
        $this->post('/pins', ['page' => 'workorders'])->assertRedirect();
        $this->post('/pins', ['page' => 'jobs'])->assertRedirect(); // already pinned: no second row
        $this->assertSame(2, \App\Pin::count());

        $this->get('/jobs')->assertSee('Pinned');
        $this->get('/')->assertSee('href="/jobs"', false)->assertSee('href="/workorders"', false);
        $this->get('/profile')->assertSee('Work Orders')->assertSee('List');

        $pin = \App\Pin::where('pinnable_id', 1)->first();
        $this->delete('/pins/' . $pin->id)->assertRedirect();
        $this->assertSame(1, \App\Pin::count());

        // A page pin from a future/removed page number is cleaned up instead of breaking the page.
        \App\Pin::create(['user_id' => auth()->id(), 'pinnable_type' => 'page', 'pinnable_id' => 99]);
        $this->get('/')->assertStatus(200);
        $this->assertSame(1, \App\Pin::count());
    }

    public function test_system_photo_upload_and_rotate()
    {
        \Illuminate\Support\Facades\Storage::fake('s3');

        $this->post('/systems/' . $this->ids['system'] . '/photos', [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('panel.jpg', 800, 600),
            'caption' => 'Panel',
        ])->assertRedirect();

        $photo = \App\Photo::latest('id')->first();
        $full = "{$photo->path}/{$photo->file_name}.{$photo->ext}";
        $thumb = "{$photo->path}/thumbnails/thumb-{$photo->file_name}.{$photo->ext}";
        \Illuminate\Support\Facades\Storage::disk('s3')->assertExists([$full, $thumb]);

        [$width, $height] = getimagesizefromstring(\Illuminate\Support\Facades\Storage::disk('s3')->get($thumb));
        $this->assertSame([300, 300], [$width, $height]);

        // Rotating 90 degrees swaps width and height of the full-size image.
        $this->put('/systems/photos/' . $photo->id . '/rotateleft')->assertRedirect();
        $photo->refresh();
        [$width, $height] = getimagesizefromstring(\Illuminate\Support\Facades\Storage::disk('s3')->get("{$photo->path}/{$photo->file_name}.{$photo->ext}"));
        $this->assertSame([600, 800], [$width, $height]);
    }

    public function test_large_photo_is_shrunk_and_a_failed_upload_leaves_no_photo()
    {
        \Illuminate\Support\Facades\Storage::fake('s3');
        $before = \App\Photo::count();

        // A phone-sized photo is stored at most 3000px on its long side.
        $this->post('/systems/' . $this->ids['system'] . '/photos', [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('big.jpg', 4800, 3600),
        ])->assertRedirect();
        $photo = \App\Photo::latest('id')->first();
        [$width, $height] = getimagesizefromstring(\Illuminate\Support\Facades\Storage::disk('s3')->get("{$photo->path}/{$photo->file_name}.{$photo->ext}"));
        $this->assertSame([3000, 2250], [$width, $height]);
        $this->assertSame($before + 1, \App\Photo::count());

        // A file that can't be read as an image: no photo row is left behind.
        $this->withExceptionHandling()->post('/systems/' . $this->ids['system'] . '/photos', [
            'image' => \Illuminate\Http\UploadedFile::fake()->createWithContent('broken.jpg', str_repeat('x', 100)),
        ])->assertSessionHasErrors('image');
        $this->assertSame($before + 1, \App\Photo::count());

        // Too many pixels to process safely: refused with a message, nothing stored.
        $this->withExceptionHandling()->post('/systems/' . $this->ids['system'] . '/photos', [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('huge.jpg', 9000, 5000),
        ])->assertSessionHasErrors('image');
        $this->assertSame($before + 1, \App\Photo::count());
        $this->from('/systems/' . $this->ids['system'])->followingRedirects()->post('/systems/' . $this->ids['system'] . '/photos', [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('huge.jpg', 9000, 5000),
        ])->assertStatus(200)->assertSee('That photo is too large to process');

        // The photo upload dialog asks the browser to shrink photos first.
        $this->get('/systems/' . $this->ids['system'])->assertSee('data-shrink-photo="3000"', false)
            ->assertSee('js/photo-upload.js', false);
    }

    public function test_several_system_photos_in_one_upload()
    {
        \Illuminate\Support\Facades\Storage::fake('s3');
        $before = \App\Photo::count();
        $url = '/systems/' . $this->ids['system'] . '/photos';

        // The dialog lets you pick several photos.
        $this->get('/systems/' . $this->ids['system'])
            ->assertSee('name="image[]"', false)->assertSee('multiple data-max-files="20"', false)
            ->assertSee('Add Photos');

        // Without the page script, all photos arrive at once: each is stored under its own name.
        $this->post($url, [
            'image' => [
                \Illuminate\Http\UploadedFile::fake()->image('a.jpg', 800, 600),
                \Illuminate\Http\UploadedFile::fake()->image('b.jpg', 600, 800),
                \Illuminate\Http\UploadedFile::fake()->image('c.png', 400, 400),
            ],
            'caption' => 'Riser room',
        ])->assertRedirect('/systems/' . $this->ids['system'] . '?tab=photos')
            ->assertSessionHas('flash_secondary_message', '3 photos added.');

        $photos = \App\Photo::where('id', '>', 0)->latest('id')->take(3)->get();
        $this->assertSame($before + 3, \App\Photo::count());
        $this->assertCount(3, $photos->pluck('file_name')->unique());
        $this->assertSame(['Riser room'], $photos->pluck('caption')->unique()->values()->all());
        foreach ($photos as $photo) {
            \Illuminate\Support\Facades\Storage::disk('s3')->assertExists([
                "{$photo->path}/{$photo->file_name}.{$photo->ext}",
                "{$photo->path}/thumbnails/thumb-{$photo->file_name}.{$photo->ext}",
            ]);
        }

        // A bad file among good ones: the good ones are kept, the bad one is named.
        $this->withExceptionHandling()->post($url, [
            'image' => [
                \Illuminate\Http\UploadedFile::fake()->image('good.jpg', 500, 500),
                \Illuminate\Http\UploadedFile::fake()->createWithContent('broken.jpg', str_repeat('x', 100)),
            ],
        ])->assertRedirect()->assertSessionHasErrors('image');
        $this->assertSame($before + 4, \App\Photo::count());
        $this->assertStringContainsString('broken.jpg', session('errors')->first('image'));

        // The page script sends one photo per request and asks for JSON.
        $this->postJson($url, ['image' => \Illuminate\Http\UploadedFile::fake()->image('d.jpg', 500, 500)])
            ->assertOk()->assertJson(['added' => 1, 'redirect' => '/systems/' . $this->ids['system'] . '?tab=photos']);
        $this->withExceptionHandling()
            ->postJson($url, ['image' => \Illuminate\Http\UploadedFile::fake()->image('huge.jpg', 9000, 5000)])
            ->assertStatus(422)->assertJsonValidationErrors('image');
        $this->assertSame($before + 5, \App\Photo::count());

        // Each photo can have its own caption; one left blank gets the shared caption.
        $this->post($url, [
            'image' => [
                \Illuminate\Http\UploadedFile::fake()->image('e.jpg', 300, 300),
                \Illuminate\Http\UploadedFile::fake()->image('f.jpg', 300, 300),
            ],
            'captions' => ['Control panel', ''],
            'caption' => 'Shared',
        ])->assertRedirect();
        $this->assertSame(['Shared', 'Control panel'],
            \App\Photo::latest('id')->take(2)->pluck('caption')->all());
        $this->postJson($url, [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('g.jpg', 300, 300), 'caption' => 'Just this one',
        ])->assertOk();
        $this->assertSame('Just this one', \App\Photo::latest('id')->first()->caption);
        $before += 3;

        // The dialog has a caption box per photo, filled in by the page script.
        $this->get('/systems/' . $this->ids['system'])
            ->assertSee('data-upload-list', false)->assertSee('name="captions[]"', false);

        // More than 20 at once is refused.
        $many = [];
        for ($i = 0; $i < 21; $i++) {
            $many[] = \Illuminate\Http\UploadedFile::fake()->image("p{$i}.jpg", 10, 10);
        }
        $this->withExceptionHandling()->post($url, ['image' => $many])->assertSessionHasErrors('image');
        $this->assertSame($before + 5, \App\Photo::count());
    }

    public function test_system_page_opens_when_a_photo_file_is_missing()
    {
        \Illuminate\Support\Facades\Storage::fake('s3');
        $id = DB::table('photos')->insertGetId([
            'caption' => 'Lost upload', 'photoable_id' => $this->ids['system'], 'photoable_type' => 'App\System',
            'path' => '/customer-data/system_photos', 'file_name' => 'never_stored', 'ext' => 'jpg',
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get('/systems/' . $this->ids['system'] . '?tab=photos')->assertStatus(200)->assertSee('Lost upload');
        $this->get('/systems/photos/' . $id)->assertStatus(200)->assertSee('File missing');
    }

    public function test_choose_primary_system_photo()
    {
        $now = date('Y-m-d H:i:s');
        $photo = fn ($name, $at) => DB::table('photos')->insertGetId([
            'caption' => $name, 'photoable_id' => $this->ids['system'], 'photoable_type' => 'App\System',
            'path' => 'customer-data/system_photos', 'file_name' => $name, 'ext' => 'jpg',
            'added_by' => $this->user->id, 'created_at' => $at, 'updated_at' => $at,
        ]);
        $older = $photo('older', '2026-01-01 00:00:00');
        $newer = $photo('newer', $now);
        $system = \App\System::find($this->ids['system']);

        // No choice yet: the newest photo is primary.
        $this->assertEquals($newer, $system->primaryPhoto()->id);

        $disk = \Illuminate\Support\Facades\Storage::fake('s3');
        $disk->put('customer-data/system_photos/older.jpg', 'x');
        $disk->put('customer-data/system_photos/newer.jpg', 'x');
        $this->get('/systems/' . $system->id)->assertStatus(200)->assertSee('Make Primary');

        $this->put('/systems/photos/' . $older . '/primary')->assertRedirect($system->path());
        $this->assertEquals($older, $system->fresh()->primaryPhoto()->id);

        // The chosen photo is deleted: back to the newest.
        DB::table('photos')->where('id', $older)->delete();
        $this->assertEquals($newer, $system->fresh()->primaryPhoto()->id);
    }
}
