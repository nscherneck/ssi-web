<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The Manufacturers page: a searchable, sortable table.
 */
class ManufacturersTableTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_manufacturers_table_search_and_sort()
    {
        $kidde = DB::table('manufacturers')->find($this->ids['manufacturer']);
        DB::table('manufacturers')->where('id', $kidde->id)->update([
            'phone' => '(503) 555-1212', 'web' => 'https://www.kidde.com/', 'distributor_login' => 'parts.example.com',
        ]);
        DB::table('manufacturers')->insert([
            'name' => 'Zeta Alarms', 'state_id' => $kidde->state_id, 'added_by' => $this->user->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get('/manufacturers')->assertStatus(200)
            ->assertSeeInOrder(['Name', 'Phone', 'Website', 'Distributor Website', 'Components'])
            ->assertSeeInOrder(['Kidde', 'Zeta Alarms'])
            ->assertSee('href="https://www.kidde.com/" target="_blank"', false)
            ->assertSee('>kidde.com<', false)
            ->assertSee('href="https://parts.example.com" target="_blank"', false)
            ->assertSee('tel:5035551212', false);

        $this->get('/manufacturers?q=zeta')->assertSee('Zeta Alarms')->assertDontSee('kidde.com')->assertSee('1 of');
        $this->get('/manufacturers?q=kidde.com')->assertSee('Kidde')->assertDontSee('Zeta Alarms');
        $this->get('/manufacturers?q=nothing-like-this')->assertSee('No manufacturers match');

        // Most components first; blank websites sort last either way.
        $this->get('/manufacturers?sort=components&dir=desc')->assertSeeInOrder(['Kidde', 'Zeta Alarms']);
        $this->get('/manufacturers?sort=web&dir=desc')->assertSeeInOrder(['Kidde', 'Zeta Alarms']);
        $this->get('/manufacturers?sort=name&dir=desc')->assertSeeInOrder(['Zeta Alarms', 'Kidde']);
    }
}
