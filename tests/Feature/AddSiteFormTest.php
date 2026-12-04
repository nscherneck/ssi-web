<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The Add Site form on the Customer page starts blank, even though the page lists existing sites.
 */
class AddSiteFormTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_add_site_form_is_blank_with_notes_placeholder()
    {
        $this->get('/customers/' . $this->ids['customer'] . '?tab=sites')->assertStatus(200)
            ->assertSee('id="addSiteModal"', false)
            ->assertSee('>Warehouse</a>', false)
            ->assertDontSee('value="Warehouse"', false)
            ->assertSee('placeholder="Include access information, instructions, etc. here."></textarea>', false);
    }
}
