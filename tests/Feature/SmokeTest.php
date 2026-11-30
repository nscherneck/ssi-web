<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\DatabaseTransactions;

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

    public function setUp()
    {
        parent::setUp();
        $this->seedSampleData();
        $this->actingAs($this->user);
    }

    /**
     * Every GET page that takes no special input, with ids filled in from the sample data.
     */
    public function pageProvider()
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

    /**
     * @dataProvider pageProvider
     */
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
        app(\Spatie\Permission\PermissionRegistrar::class)->registerPermissions();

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
        ];
    }
}
