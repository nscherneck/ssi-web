<?php
namespace App\Http\Controllers;

use App\Customer;
use App\Photo;
use App\Pin;
use App\Site;
use App\System;
use App\SystemType;
use App\Test;
use App\TestResult;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;

class PagesController extends Controller
{
    /**
     * Customers shown as quick links at the top of the activity (home) page.
     *
     * Customer IDs only exist in the production database, so each link is
     * found by name instead. Every label has a list of LIKE patterns to try,
     * which covers old names (Lumen used to be CenturyLink / Level 3 / Qwest).
     * When several customers match, the one with the most sites wins.
     * A label with no match is simply left off the page.
     */
    const QUICK_LINK_CUSTOMERS = [
        'Lumen'   => ['Lumen%', 'CenturyLink%', 'Century Link%', 'Level 3%', 'Level3%', 'Qwest%'],
        'Verizon' => ['Verizon%'],
        'AT&T'    => ['AT&T%', 'AT & T%', 'ATT %', 'AT and T%'],
    ];
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function home()
    {
        $activityItems = Activity::with(['causer', 'subject'])
            ->orderBy('created_at', 'desc')
            ->take(100)
            ->get();

        $quickLinkCustomers = $this->quickLinkCustomers();

        $pins = Pin::forUser(Auth::user());

        $randomSystemPhoto = $this->randomSystemPhoto();

        return view('home.show', compact('activityItems', 'quickLinkCustomers', 'pins', 'randomSystemPhoto'));
    }

    /**
     * Pick one random photo that belongs to a system, with its site and customer.
     *
     * Only photos whose system still exists are considered. Returns null when
     * there are no system photos, or the photo's site or customer is missing,
     * so the page can just leave the section out.
     *
     * @return \App\Photo|null
     */
    protected function randomSystemPhoto()
    {
        $photo = Photo::where('photoable_type', 'App\System')
            ->whereIn('photoable_id', function ($query) {
                $query->select('id')->from('systems');
            })
            ->inRandomOrder()
            ->with('photoable.site.customer')
            ->first();

        if (! $photo
            || ! $photo->photoable
            || ! $photo->photoable->site
            || ! $photo->photoable->site->customer
        ) {
            return null;
        }

        return $photo;
    }

    /**
     * Look up the quick link customers by name.
     *
     * @return array label => Customer, only for labels that matched a customer
     */
    protected function quickLinkCustomers()
    {
        $found = [];

        foreach (self::QUICK_LINK_CUSTOMERS as $label => $patterns) {
            $customer = Customer::where(function ($query) use ($patterns) {
                foreach ($patterns as $pattern) {
                    $query->orWhere('name', 'like', $pattern);
                }
            })
                ->orderBy('sites_count', 'desc')
                ->first();

            if ($customer) {
                $found[$label] = $customer;
            }
        }

        return $found;
    }

    public function customer()
    {
        return view('customer');
    }

    public function engineering()
    {
        return view('engineering');
    }

    public function serviceHome()
    {
        $customers = Customer::orderBy('name')->get();

        $testResults = TestResult::orderBy('name')->get();

        $systemTypes = SystemType::orderBy('type')->get();

        $tests = Test::orderBy('test_date', 'desc')
            ->with('system.site.customer')
            ->take(100)
            ->get();

        // systems due for test
        $startDateRaw = Carbon::now('America/Los_Angeles')->startOfMonth();

        $startDate = $startDateRaw
            ->subMonth()
            ->toDateString();
        $endDate = $startDateRaw->addMonthsNoOverflow(3)
            ->endOfMonth()
            ->toDateString();

        $systemsDueForTest = System::orderBy('next_test_date', 'asc')
            ->with('site.customer', 'systemType')
            ->where('next_test_date', '!=', null)
            ->whereBetween('next_test_date', [$startDate, $endDate])
            ->get();

        return view(
            'service.home',
            compact(
                'customers',
                'testResults',
                'systemTypes',
                'tests',
                'systemsDueForTest'
            )
        );
    }

    public function serviceMetrics()
    {
        $systemTypes = SystemType::orderBy('type')->withCount('systems')->get();

        $systemsCount = System::count();

        return view(
            'service.metrics',
            compact(
                'systemTypes',
                'systemsCount'
            )
        );
    }

    /**
     * List every system of one type, grouped customer > site > system.
     * Reached by clicking a slice of the "Systems by Type" chart on the
     * Service Metrics page.
     */
    public function systemsByType(SystemType $systemType)
    {
        // System eager loads tests and components by default, which this
        // page does not need, so start with no eager loads.
        $systems = System::query()
            ->setEagerLoads([])
            ->with('site.customer')
            ->where('system_type_id', $systemType->id)
            ->get();

        $customers = $systems
            ->filter(function ($system) {
                return $system->site && $system->site->customer;
            })
            ->groupBy(function ($system) {
                return $system->site->customer->id;
            })
            ->map(function ($customerSystems) {
                return [
                    'customer' => $customerSystems->first()->site->customer,
                    'sites' => $customerSystems
                        ->groupBy('site_id')
                        ->map(function ($siteSystems) {
                            return [
                                'site' => $siteSystems->first()->site,
                                'systems' => $siteSystems->sortBy(function ($system) {
                                    return strtolower($system->name);
                                })->values(),
                            ];
                        })
                        ->sortBy(function ($group) {
                            return strtolower($group['site']->name);
                        })
                        ->values(),
                ];
            })
            ->sortBy(function ($group) {
                return strtolower($group['customer']->name);
            })
            ->values();

        $orphanCount = $systems->count() - $customers->sum(function ($group) {
            return $group['sites']->sum(function ($site) {
                return $site['systems']->count();
            });
        });

        return view(
            'service.systems_by_type',
            compact('systemType', 'systems', 'customers', 'orphanCount')
        );
    }

    public function docs()
    {
        return view('docs');
    }

    public function admin()
    {
        $states = DB::table('states')->orderBy('state')->get();
        return view('admin.home', compact('states'));
    }
}
