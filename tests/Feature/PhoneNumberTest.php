<?php

namespace Tests\Feature;

use App\Contact;
use App\Contractor;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Phone and fax numbers are saved as (555) 555-5555 (plus " x123" for an extension).
 */
class PhoneNumberTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_numbers_are_formatted()
    {
        foreach ([
            '5035550100' => '(503) 555-0100',
            '503-555-0100' => '(503) 555-0100',
            '503.555.0100' => '(503) 555-0100',
            ' (503)555-0100 ' => '(503) 555-0100',
            '+1 503 555 0100' => '(503) 555-0100',
            '1-503-555-0100' => '(503) 555-0100',
            '(503) 555-0100' => '(503) 555-0100',
            '503-555-0100 x12' => '(503) 555-0100 x12',
            '503-555-0100 ext. 12' => '(503) 555-0100 x12',
            '5035550100ext12' => '(503) 555-0100 x12',
            '503 555 0100 #4' => '(503) 555-0100 x4',
            '' => '',
        ] as $input => $expected) {
            $this->assertSame($expected, PhoneNumber::format($input), $input);
        }
    }

    public function test_numbers_that_are_not_ten_digits_are_refused()
    {
        foreach (['555-0100', '503-555-01000', '2-503-555-0100', 'call the office', '503-CALL-NOW'] as $input) {
            $this->assertNull(PhoneNumber::format($input), $input);
        }
    }

    public function test_customer_phone_and_fax_are_formatted_on_save()
    {
        $this->post('/customers', [
            'name' => 'Beta Inc', 'address1' => '5 Oak St', 'city' => 'Salem', 'state_id' => (string) $this->ids['state'],
            'zip' => '97301', 'phone' => '503.555.0123', 'fax' => '15035550124',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', ['name' => 'Beta Inc', 'phone' => '(503) 555-0123', 'fax' => '(503) 555-0124']);
    }

    public function test_invalid_customer_phone_is_refused_with_a_message()
    {
        $this->withExceptionHandling();
        $data = [
            'name' => 'Beta Inc', 'address1' => '5 Oak St', 'city' => 'Salem', 'state_id' => (string) $this->ids['state'],
            'zip' => '97301', 'phone' => '555-0123',
        ];
        $this->from('/customers')->post('/customers', $data)->assertRedirect('/customers')->assertSessionHasErrors('phone');
        $this->assertDatabaseMissing('customers', ['name' => 'Beta Inc']);

        // The add-customer form is in a dialog, so the error shows at the top of the page.
        $this->from('/customers')->followingRedirects()->post('/customers', $data)
            ->assertSee('The phone must be a 10-digit phone number, like (555) 555-5555.');
    }

    public function test_site_phone_is_formatted_on_update()
    {
        $this->put('/sites/' . $this->ids['site'], [
            'name' => 'Warehouse', 'address1' => '2 Main St', 'city' => 'Portland', 'state_id' => $this->ids['state'],
            'zip' => '97201', 'branch_office_id' => DB::table('branch_offices')->value('id'),
            'phone' => '503 555 0150 ext 7', 'fax' => '',
        ])->assertRedirect();

        $this->assertDatabaseHas('sites', ['id' => $this->ids['site'], 'phone' => '(503) 555-0150 x7', 'fax' => null]);
    }

    public function test_contact_phones_are_formatted_and_checked()
    {
        $this->withExceptionHandling();
        $this->post('/contacts', ['first_name' => 'Sam', 'mobile_phone' => '5415550190', 'office_phone' => '541-555-0191 x3'])
            ->assertRedirect();
        $contact = Contact::where('first_name', 'Sam')->first();
        $this->assertSame('(541) 555-0190', $contact->mobile_phone);
        $this->assertSame('(541) 555-0191 x3', $contact->office_phone);

        $this->from('/contacts/create')->post('/contacts', ['first_name' => 'Kim', 'mobile_phone' => '12345'])
            ->assertRedirect('/contacts/create')->assertSessionHasErrors('mobile_phone');
    }

    public function test_an_old_unformatted_number_does_not_block_editing_something_else()
    {
        $this->withExceptionHandling();
        DB::table('contractors')->where('number', '00001')->update(['phone' => 'see office']);

        // Saving the form with the old value untouched still works.
        $this->put('/contractors/00001', ['name' => 'Northwest Electric Co', 'phone' => 'see office'])
            ->assertRedirect('/contractors/00001')->assertSessionHasNoErrors();
        $this->assertSame('see office', Contractor::where('number', '00001')->value('phone'));

        // A changed value has to be a phone number, and is formatted.
        $this->put('/contractors/00001', ['name' => 'Northwest Electric Co', 'phone' => 'call Bob'])
            ->assertSessionHasErrors('phone');
        $this->put('/contractors/00001', ['name' => 'Northwest Electric Co', 'phone' => '503-555-0100'])
            ->assertSessionHasNoErrors();
        $this->assertSame('(503) 555-0100', Contractor::where('number', '00001')->value('phone'));
    }

    public function test_manufacturer_and_branch_office_numbers_are_formatted()
    {
        $this->post('/manufacturers', [
            'name' => 'Kidde', 'address1' => '1 Fire Way', 'city' => 'Mebane', 'state_id' => $this->ids['state'],
            'zip' => '27302', 'email' => 'info@kidde.example', 'phone' => '919-555-0100', 'fax' => '9195550101',
        ])->assertRedirect();
        $this->assertDatabaseHas('manufacturers', ['name' => 'Kidde', 'phone' => '(919) 555-0100', 'fax' => '(919) 555-0101']);

        $this->post('/admin/branchoffices', [
            'name' => 'Bend', 'address1' => '9 Bond St', 'city' => 'Bend', 'state' => $this->ids['state'], 'zip' => '97701', 'latitude' => 44.05, 'longitude' => -121.31, 'phone' => '541.555.0100',
        ])->assertRedirect();
        $this->assertDatabaseHas('branch_offices', ['name' => 'Bend', 'phone' => '(541) 555-0100']);
    }
}
