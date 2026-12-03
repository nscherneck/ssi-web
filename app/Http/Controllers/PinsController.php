<?php
namespace App\Http\Controllers;

use App\Pin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Lets each user pin up to Pin::MAX_PER_USER (12) customers, sites, systems, manufacturers,
 * components, jobs or work orders to their activity page, and remove or reorder them from their profile page.
 */
class PinsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Pin a customer, site, system, manufacturer or component for the current user.
     */
    public function store(Request $request)
    {
        if ($request->filled('page')) {
            return $this->storePage($request);
        }

        $this->validate($request, [
            'type' => 'required|in:' . implode(',', array_keys(Pin::TYPES)),
            'id'   => 'required|integer',
        ]);

        $user = Auth::user();
        $class = Pin::TYPES[$request->input('type')];
        $item = $class::find($request->input('id'));

        if (! $item) {
            flash('Error!', 'That ' . $request->input('type') . ' no longer exists.', 'danger');
            return redirect()->back();
        }

        if (Pin::findFor($user, $item)) {
            flash('Already pinned', $this->itemName($item) . ' is already pinned.');
            return redirect()->back();
        }

        $pins = Pin::forUser($user);

        if ($pins->count() >= Pin::MAX_PER_USER) {
            flash(
                'Pin limit reached',
                'You can pin up to ' . Pin::MAX_PER_USER . ' items. Remove one from your profile page first.',
                'warning'
            );
            return redirect()->back();
        }

        Pin::create([
            'user_id'       => $user->id,
            'pinnable_type' => $class,
            'pinnable_id'   => $item->id,
            'sort_order'    => $pins->count() ? $pins->max('sort_order') + 1 : 0,
        ]);

        flash('Pinned!', $this->itemName($item) . ' was added to your activity page.', 'success');
        return redirect()->back();
    }

    /**
     * Pin a list page (a key of Pin::PAGES, e.g. jobs) for the current user.
     */
    protected function storePage(Request $request)
    {
        $this->validate($request, ['page' => 'required|in:' . implode(',', array_keys(Pin::PAGES))]);

        $user = Auth::user();
        $key = $request->input('page');
        $page = Pin::PAGES[$key];

        if (! $user->can($page[4])) {
            abort(403);
        }
        if (Pin::findPageFor($user, $key)) {
            flash('Already pinned', $page[1] . ' is already pinned.');
            return redirect()->back();
        }
        if (! $this->roomForAnother($user)) {
            return redirect()->back();
        }

        Pin::create([
            'user_id'       => $user->id,
            'pinnable_type' => Pin::PAGE_TYPE,
            'pinnable_id'   => $page[0],
            'sort_order'    => $this->nextSortOrder($user),
        ]);

        flash('Pinned!', $page[1] . ' was added to your activity page.', 'success');
        return redirect()->back();
    }

    /**
     * False (with a warning) when the user already has the most pins allowed.
     */
    protected function roomForAnother($user)
    {
        if (Pin::forUser($user)->count() >= Pin::MAX_PER_USER) {
            flash(
                'Pin limit reached',
                'You can pin up to ' . Pin::MAX_PER_USER . ' items. Remove one from your profile page first.',
                'warning'
            );
            return false;
        }

        return true;
    }

    protected function nextSortOrder($user)
    {
        $pins = Pin::forUser($user);

        return $pins->count() ? $pins->max('sort_order') + 1 : 0;
    }

    /**
     * Remove one of the current user's pins.
     */
    public function destroy(Pin $pin)
    {
        $this->authorizePin($pin);

        $pin->delete();
        $this->renumber();

        flash('Unpinned', 'The pin was removed.', 'success');
        return redirect()->back();
    }

    /**
     * Move one of the current user's pins up or down one place.
     */
    public function move(Request $request, Pin $pin)
    {
        $this->authorizePin($pin);

        $this->validate($request, ['direction' => 'required|in:up,down']);

        $pins = Pin::forUser(Auth::user())->values();
        $index = $pins->search(function ($p) use ($pin) {
            return (int) $p->id === (int) $pin->id;
        });
        $swapWith = $request->input('direction') === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && $swapWith >= 0 && $swapWith < $pins->count()) {
            $ordered = $pins->all();
            $moving = $ordered[$index];
            $ordered[$index] = $ordered[$swapWith];
            $ordered[$swapWith] = $moving;

            foreach ($ordered as $position => $p) {
                if ((int) $p->sort_order !== $position) {
                    $p->sort_order = $position;
                    $p->save();
                }
            }
        }

        return redirect()->back();
    }

    /**
     * Only the owner of a pin may change it.
     */
    protected function authorizePin(Pin $pin)
    {
        if ((int) $pin->user_id !== (int) Auth::id()) {
            abort(403);
        }
    }

    /**
     * Number the current user's pins 0, 1, 2... in their current order.
     */
    protected function renumber()
    {
        foreach (Pin::forUser(Auth::user()) as $position => $p) {
            if ((int) $p->sort_order !== $position) {
                $p->sort_order = $position;
                $p->save();
            }
        }
    }

    protected function itemName($item)
    {
        return Pin::labelFor($item);
    }
}
