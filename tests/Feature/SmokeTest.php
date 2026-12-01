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
    use DatabaseTransactions;

    const PERMISSIONS = [
        'Admin Dashboard',
        'Attach Component', 'Detach Component',
        'View Customer', 'Create Customer', 'Edit Customer', 'Delete Customer',
        'View Site', 'Create Site', 'Edit Site', 'Delete Site',
        'View System', 'Create System', 'Edit System', 'Delete System',
        'Create System Document', 'Create System Photo',
        'View Component', 'Create Component', 'Edit Component', 'Delete Component',
        'View Component Document', 'Create Component Document', 'Delete Component Document',
        'Create Test', 'Edit Test', 'Delete Test',
        'Create Test Deficiency', 'Create Test Note',
        'Create Test Document', 'Edit Test Document', 'Delete Test Document',
        'Edit Manufacturer',
    ];

    protected $user;
    protected $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSampleData();
        $this->actingAs($this->user);
    }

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
            ['/api/systems'],
            ['/manufacturers'],
            ['/manufacturers?sort=name'],
            ['/manufacturer/{manufacturer}'],
            ['/components/{component}'],
            ['/tests'],
            ['/tests/{test}'],
            ['/createsystemtype'],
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

    public function test_pin_and_unpin()
    {
        $this->post('/pins', ['type' => 'site', 'id' => $this->ids['site']])->assertRedirect();
        $pin = \App\Pin::first();
        $this->assertNotNull($pin);

        $this->delete('/pins/' . $pin->id)->assertRedirect();
        $this->assertDatabaseMissing('pins', ['id' => $pin->id]);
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
        $this->get('/systems/' . $system->id)->assertStatus(200)->assertSee('Make primary');

        $this->put('/systems/photos/' . $older . '/primary')->assertRedirect($system->path());
        $this->assertEquals($older, $system->fresh()->primaryPhoto()->id);

        // The chosen photo is deleted: back to the newest.
        DB::table('photos')->where('id', $older)->delete();
        $this->assertEquals($newer, $system->fresh()->primaryPhoto()->id);
    }

    protected function seedSampleData()
    {
        $now = date('Y-m-d H:i:s');
        $t = ['created_at' => $now, 'updated_at' => $now];

        $state = DB::table('states')->insertGetId(['state' => 'Oregon', 'abbreviated' => 'OR']);

        $userId = DB::table('users')->insertGetId($t + [
            'first_name' => 'Test', 'last_name' => 'Admin',
            'email' => 'smoke-test@example.com', 'password' => bcrypt('secret'),
            'is_service_technician' => 1,
        ]);
        $this->user = \App\User::find($userId);

        foreach (self::PERMISSIONS as $name) {
            $permission = \Spatie\Permission\Models\Permission::create(['name' => $name, 'guard_name' => 'web']);
            $this->user->givePermissionTo($permission);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $branch = DB::table('branch_offices')->insertGetId([
            'name' => 'Main', 'address1' => '1 Main St', 'city' => 'Portland', 'state_id' => $state, 'zip' => '97201',
        ]);

        $customer = DB::table('customers')->insertGetId($t + [
            'name' => 'Acme Corp', 'slug' => 'acme-corp', 'address1' => '1 Main St', 'city' => 'Portland',
            'state_id' => $state, 'zip' => '97201', 'added_by' => $userId,
        ]);

        $site = DB::table('sites')->insertGetId($t + [
            'customer_id' => $customer, 'branch_office_id' => $branch, 'name' => 'Warehouse', 'slug' => 'warehouse',
            'address1' => '2 Main St', 'city' => 'Portland', 'state_id' => $state, 'zip' => '97201',
            'lat' => 45.52, 'lon' => -122.67, 'added_by' => $userId,
        ]);

        $systemType = DB::table('system_types')->insertGetId($t + ['type' => 'Clean Agent', 'test_interval' => 12]);

        $system = DB::table('systems')->insertGetId($t + [
            'site_id' => $site, 'system_type_id' => $systemType, 'name' => 'Server Room', 'slug' => 'server-room',
            'install_date' => '2015-01-01', 'ssi_install' => 1, 'ssi_test_acct' => 1,
            'next_test_date' => '2027-01-01', 'is_active' => 1, 'added_by' => $userId,
        ]);

        $testType = DB::table('test_types')->insertGetId($t + ['name' => 'Annual']);
        $testResult = DB::table('test_results')->insertGetId($t + ['name' => 'Pass']);

        $test = DB::table('tests')->insertGetId($t + [
            'test_date' => '2026-01-15', 'technician_id' => $userId, 'system_id' => $system, 'site_id' => $site,
            'customer_id' => $customer, 'test_result_id' => $testResult, 'test_type_id' => $testType,
            'added_by' => $userId,
        ]);

        $manufacturer = DB::table('manufacturers')->insertGetId($t + [
            'name' => 'Kidde', 'state_id' => $state, 'added_by' => $userId,
        ]);
        $category = DB::table('component_category')->insertGetId(['name' => 'Detector']);
        $component = DB::table('components')->insertGetId($t + [
            'manufacturer_id' => $manufacturer, 'model' => 'PE-3', 'component_category_id' => $category,
        ]);
        DB::table('components_systems')->insert([
            'system_id' => $system, 'component_id' => $component, 'quantity' => 2,
        ]);

        DB::table('activity_log')->insert($t + [
            'log_name' => 'default', 'description' => 'created', 'subject_id' => $system,
            'subject_type' => 'App\System', 'causer_id' => $userId, 'causer_type' => 'App\User',
        ]);

        $this->ids = [
            'customer' => $customer, 'site' => $site, 'system' => $system, 'system_type' => $systemType,
            'test' => $test, 'manufacturer' => $manufacturer, 'component' => $component,
            'state' => $state, 'test_type' => $testType, 'test_result' => $testResult,
        ];
    }
}
