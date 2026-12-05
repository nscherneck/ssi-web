<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Routes that used to need only a login now need the same permission that shows
 * their button. A signed-in user with no permissions is turned away from each one.
 */
class RoutePermissionsTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public static function guardedRouteProvider(): array
    {
        return [
            ['get', '/tests/report/{test}'],
            ['put', '/system/{system}/update_next_test_date'],
            ['put', '/system/{system}/nullify_next_test_date'],
            ['post', '/systems/{system}/document'],
            ['get', '/createsystemtype'],
            ['post', '/createsystemtype'],
            ['post', '/manufacturers'],
            ['put', '/manufacturers/{manufacturer}'],
            ['post', '/component/{component}/document'],
            ['post', '/system/{system}/tests/store'],
            ['put', '/tests/{test}/update'],
            ['delete', '/tests/{test}/delete'],
            ['post', '/tests/{test}/deficiencies/store'],
            ['post', '/tests/{test}/testnotes/store'],
            ['post', '/tests/{test}/document'],
            ['post', '/systems/{system}/photos'],
        ];
    }

    #[DataProvider('guardedRouteProvider')]
    public function test_users_without_the_permission_are_turned_away($method, $url)
    {
        $this->user->syncPermissions([]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $url = preg_replace_callback('/\{(\w+)\}/', fn ($m) => $this->ids[$m[1]], $url);
        $before = \App\Test::count();

        // Spatie's "not authorized" is shown as a flash message and a redirect back.
        $this->withExceptionHandling()->from('/')->$method($url)->assertRedirect('/');
        $this->assertSame($before, \App\Test::count());
    }

    public function test_system_api_endpoint_is_gone()
    {
        $this->withExceptionHandling()->get('/api/systems')->assertNotFound();
    }

    public function test_next_test_date_still_updates_for_users_with_edit_system()
    {
        $this->put('/system/' . $this->ids['system'] . '/update_next_test_date', ['next_test_date' => '2027-06-01'])
            ->assertRedirect();
        $this->assertSame('2027-06-01', \App\System::find($this->ids['system'])->next_test_date->format('Y-m-d'));
    }

    public function test_document_edit_and_delete_buttons_need_edit_system()
    {
        $doc = \Illuminate\Support\Facades\DB::table('documents')->insertGetId([
            'documentable_id' => $this->ids['system'], 'documentable_type' => 'App\System',
            'added_by' => $this->user->id, 'path' => 'x', 'file_name' => 'manual', 'ext' => 'pdf',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $page = '/systems/' . $this->ids['system'] . '?tab=documents';

        $this->get($page)->assertOk()->assertSee('delete' . $doc . 'SystemDocumentModal', false);

        $this->user->revokePermissionTo('Edit System');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get($page)->assertOk()->assertDontSee('delete' . $doc . 'SystemDocumentModal', false);
        $this->withExceptionHandling()->from('/')->delete('/systems/document/' . $doc)->assertRedirect('/');
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('documents')->where('id', $doc)->exists());
    }
}
