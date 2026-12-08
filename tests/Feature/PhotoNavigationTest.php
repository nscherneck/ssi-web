<?php

namespace Tests\Feature;

use App\Photo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Previous / Next arrows on a single photo's page, in the order the gallery shows the photos.
 */
class PhotoNavigationTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    private function addPhoto($type, $id, $createdAt)
    {
        $photo = Photo::create([
            'photoable_type' => $type, 'photoable_id' => $id, 'path' => 'x', 'file_name' => uniqid('p'),
            'ext' => 'jpg', 'caption' => '', 'added_by' => $this->user->id,
        ]);
        $photo->created_at = $createdAt;
        $photo->save();

        return $photo;
    }

    public function test_system_photo_has_arrows_to_its_neighbours_newest_first()
    {
        \Illuminate\Support\Facades\Storage::fake('s3');
        $old = $this->addPhoto('App\System', $this->ids['system'], '2026-01-01 08:00:00');
        $mid = $this->addPhoto('App\System', $this->ids['system'], '2026-02-01 08:00:00');
        $new = $this->addPhoto('App\System', $this->ids['system'], '2026-03-01 08:00:00');
        // Another system's photo is not part of the set.
        $this->addPhoto('App\System', $this->ids['system'] + 1000, '2026-02-15 08:00:00');

        $this->get('/systems/photos/' . $mid->id)->assertOk()
            ->assertSee('Photo 2 of 3')
            ->assertSee('href="/systems/photos/' . $new->id . '" data-photo-nav="previous"', false)
            ->assertSee('href="/systems/photos/' . $old->id . '" data-photo-nav="next"', false);

        // Ends of the set have one arrow only.
        $this->get('/systems/photos/' . $new->id)->assertSee('Photo 1 of 3')
            ->assertDontSee('data-photo-nav="previous"', false)->assertSee('data-photo-nav="next"', false);
        $this->get('/systems/photos/' . $old->id)->assertSee('Photo 3 of 3')
            ->assertSee('data-photo-nav="previous"', false)->assertDontSee('data-photo-nav="next"', false);
    }

    public function test_single_photo_and_component_photos()
    {
        \Illuminate\Support\Facades\Storage::fake('s3');
        $only = $this->addPhoto('App\System', $this->ids['system'], '2026-01-01 08:00:00');
        $this->get('/systems/photos/' . $only->id)->assertOk()
            ->assertDontSee('data-photo-nav', false)->assertDontSee('Photo 1 of 1');

        // Same created_at: the higher id counts as newer, matching the gallery.
        $a = $this->addPhoto('App\Component', $this->ids['component'], '2026-01-01 08:00:00');
        $b = $this->addPhoto('App\Component', $this->ids['component'], '2026-01-01 08:00:00');
        $this->get('/components/photos/' . $a->id)->assertOk()->assertSee('Photo 2 of 2')
            ->assertSee('href="/components/photos/' . $b->id . '" data-photo-nav="previous"', false);
    }
}
