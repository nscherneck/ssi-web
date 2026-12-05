<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

/**
 * A signed-in user with every permission, plus one customer, site, system, test,
 * component and work order. Used by SmokeTest and WorkOrderTest.
 */
trait SeedsSampleData
{
    public static $permissions = [
        'Admin Dashboard',
        'Attach Component', 'Detach Component',
        'View Customer', 'Create Customer', 'Edit Customer', 'Delete Customer',
        'View Site', 'Create Site', 'Edit Site', 'Delete Site',
        'View System', 'Create System', 'Edit System', 'Delete System',
        'Create System Document', 'Create System Photo',
        'View Component', 'Create Component', 'Edit Component', 'Delete Component',
        'View Component Document', 'Create Component Document', 'Delete Component Document',
        'Create Test', 'Edit Test', 'Delete Test',
        'Create Test Deficiency', 'Edit Test Deficiency', 'Delete Test Deficiency',
        'Create Test Note', 'Edit Test Note', 'Delete Test Note',
        'Create Test Document', 'Edit Test Document', 'Delete Test Document',
        'Edit Manufacturer',
        'View Work Order', 'Create Work Order', 'Edit Work Order', 'Delete Work Order',
        'View Job', 'Create Job', 'Edit Job', 'Delete Job',
        'View Contractor', 'Create Contractor', 'Edit Contractor', 'Delete Contractor',
        'View Contact', 'Create Contact', 'Edit Contact', 'Delete Contact',
    ];

    protected $user;
    protected $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSampleData();
        $this->actingAs($this->user);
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

        foreach (self::$permissions as $name) {
            // findOrCreate: the work order permissions already exist (added by a migration).
            $permission = \Spatie\Permission\Models\Permission::findOrCreate($name, 'web');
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

        $workOrder = DB::table('site_work_orders')->insertGetId($t + [
            'number' => '260101-0001', 'site_id' => $site, 'system_id' => $system, 'category' => 'ITM',
            'status' => 'Open', 'scope' => 'Annual inspection of the panel', 'added_by' => $userId,
        ]);
        DB::table('activity_log')->insert($t + [
            'log_name' => 'default', 'description' => 'created', 'subject_id' => $workOrder,
            'subject_type' => 'App\WorkOrder', 'causer_id' => $userId, 'causer_type' => 'App\User',
            'properties' => '{"attributes":{"status":"Open"}}',
        ]);

        $contractor = DB::table('contractors')->insertGetId($t + [
            'number' => '00001', 'name' => 'Northwest Electric', 'city' => 'Salem', 'state_id' => $state,
            'phone' => '503-555-0100', 'email' => 'office@nw-electric.example', 'added_by' => $userId,
        ]);
        $contact = DB::table('contacts')->insertGetId($t + [
            'number' => '00001', 'first_name' => 'Pat', 'last_name' => 'Rivera', 'mobile_phone' => '503-555-0111',
            'email1' => 'pat@nw-electric.example', 'added_by' => $userId,
        ]);
        DB::table('contactables')->insert($t + [
            'contact_id' => $contact, 'contactable_type' => 'App\Contractor', 'contactable_id' => $contractor,
        ]);
        $jobCategory = DB::table('job_categories')->insertGetId($t + ['number' => '00001', 'name' => 'Installation']);
        $job = DB::table('site_jobs')->insertGetId($t + [
            'job_number' => 'J-1001', 'site_id' => $site, 'system_id' => $system, 'contractor_id' => $contractor,
            'status' => 'Open', 'scope' => 'Install new detection in the server room', 'added_by' => $userId,
        ]);
        DB::table('site_job_categories')->insert(['site_job_id' => $job, 'job_category_id' => $jobCategory]);

        $this->ids = [
            'contractor' => '00001', 'contact' => '00001', 'job' => $job, 'job_category' => $jobCategory,
            'work_order' => '260101-0001',
            'customer' => $customer, 'site' => $site, 'system' => $system, 'system_type' => $systemType,
            'test' => $test, 'manufacturer' => $manufacturer, 'component' => $component,
            'state' => $state, 'test_type' => $testType, 'test_result' => $testResult,
        ];
    }
}
