<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Email is optional on customers and manufacturers.
 */
class OptionalEmailTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_customer_can_be_edited_with_a_blank_email()
    {
        $this->withExceptionHandling();

        $this->put('/customers/' . $this->ids['customer'], [
            'name' => 'Acme Corp', 'address1' => '1 Main St', 'city' => 'Portland',
            'state_id' => (string) $this->ids['state'], 'zip' => '97201', 'email' => '',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('customers', ['id' => $this->ids['customer'], 'email' => null, 'zip' => '97201']);
    }

    public function test_a_bad_customer_email_is_still_refused_and_shown()
    {
        $this->withExceptionHandling();

        $this->from('/customers/' . $this->ids['customer'])->followingRedirects()->put('/customers/' . $this->ids['customer'], [
            'name' => 'Acme Corp', 'address1' => '1 Main St', 'city' => 'Portland',
            'state_id' => (string) $this->ids['state'], 'zip' => '97201', 'email' => 'not an email',
        ])->assertSee('must be a valid email address');
    }

    public function test_manufacturer_can_be_added_and_edited_without_an_email()
    {
        $this->withExceptionHandling();

        $data = ['name' => 'Kidde', 'address1' => '1 Fire Way', 'city' => 'Mebane', 'state_id' => $this->ids['state'], 'zip' => '27302'];
        $this->post('/manufacturers', $data + ['email' => ''])->assertSessionHasNoErrors();
        $id = \App\Manufacturer::where('name', 'Kidde')->value('id');
        $this->assertNotNull($id);

        $this->put('/manufacturers/' . $id, ['email' => '', 'city' => 'Durham'] + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('manufacturers', ['id' => $id, 'city' => 'Durham', 'email' => null]);
    }
}
