<?php

namespace App\Filters;

use App\Site;
use App\Customer;
use Illuminate\Support\Facades\DB;

class SystemFilter extends Filters
{
    protected $filters = [
        'name',
        'type',
        'customer',
        'components',
        'panel',
        'active',
        'ssi_test_account',
        'ssi_install',
        'test_range',
        'next_test',
        'branch_office',
        'components_min',
        'components_max',
        'tested_from',
        'tested_to',
        'next_from',
        'next_to',
    ];

    // Total quantity of components on the system, as SQL.
    const COMPONENTS_SQL = '(select coalesce(sum(components_systems.quantity), 0) from components_systems where components_systems.system_id = systems.id)';

    /**
     * @param  string Description
     * @return [type]
     */
    protected function name($name)
    {
        return $this->builder->where('systems.name', 'like', '%' . $name . '%');
    }

    /**
     * @param  string Description
     * @return [type]
     */
    protected function type($type)
    {
        if (is_array($type)) {
            return $this->builder->whereIn('system_type_id', $type);
        }
        return $this->builder->where('system_type_id', $type);
    }

    /**
     * @param  string Description
     * @return [type]
     */
    protected function customer($customer)
    {
        if (is_array($customer)) {
            return $this->builder->whereHas('site', function ($query) use ($customer) {
                $query->whereIn('customer_id', $customer);
            });
        }
        return $this->builder->whereHas('site', function ($query) use ($customer) {
            $query->where('customer_id', $customer);
        });
    }

    /**
     * @param  string Description
     * @return [type]
     */
    protected function components($components)
    {
        natsort($components);
        $components = array_values($components);
        if (sizeof($components) > 1) {
            return $this->builder->whereRaw(self::COMPONENTS_SQL . ' between ? and ?', [(int) $components[0], (int) $components[1]]);
        }
    }

    protected function components_min($min)
    {
        return $this->builder->whereRaw(self::COMPONENTS_SQL . ' >= ?', [(int) $min]);
    }

    protected function components_max($max)
    {
        return $this->builder->whereRaw(self::COMPONENTS_SQL . ' <= ?', [(int) $max]);
    }

    /**
     * @param  string Description
     * @return [type]
     */
    protected function panel($panel)
    {
        if (is_array($panel)) {
            return $this->builder->whereHas('components', function ($query) use ($panel) {
                $query->whereIn('component_id', $panel);
            });
        }
        return $this->builder->whereHas('components', function ($query) use ($panel) {
            $query->where('component_id', $panel);
        });
    }
    
    /**
     * @param  string Description
     * @return [type]
     */
    protected function active($active)
    {
        return $this->yesNo('is_active', $active);
    }

    /**
     * @param  string Description
     * @return [type]
     */
    protected function ssi_test_account($ssi_test_account)
    {
        return $this->yesNo('ssi_test_acct', $ssi_test_account);
    }

    /**
     * @param  string Description
     * @return [type]
     */
    protected function ssi_install($ssi_install)
    {
        return $this->yesNo('ssi_install', $ssi_install);
    }

    /**
     * @param  string Description
     * @return [type]
     */
    protected function test_range($test_range)
    {
        natsort($test_range);
        $test_range = array_values($test_range);
        if (sizeof($test_range) > 1) {
            return $this->builder->whereHas('tests', function ($query) use ($test_range) {
                $query->whereBetween('test_date', $test_range);
            });
        }
    }
    
    /**
     * @param  string Description
     * @return [type]
     */
    protected function next_test($next_test)
    {
        natsort($next_test);
        $next_test = array_values($next_test);
        if (sizeof($next_test) > 1) {
            return $this->builder->whereBetween('next_test_date', $next_test);
        }
    }
    
    /**
     * @param  string Description
     * @return [type]
     */
    protected function branch_office($branch_office)
    {
        // if ($branch_office[0] == 0) {
        //     return $this->builder->whereHas('site', function ($query) use ($branch_office) {
        //         $query->whereNotIn('branch_office_id', $branch_office);
        //     });
        // }
        return $this->builder->whereHas('site', function ($query) use ($branch_office) {
            $query->whereIn('branch_office_id', (array) $branch_office);
        });
    }

    // Has a test on or after this date (and on or before tested_to, when that is set too,
    // so both ends apply to the same test).
    protected function tested_from($from)
    {
        $to = $this->request->input('tested_to');
        return $this->builder->whereHas('tests', function ($query) use ($from, $to) {
            $query->whereDate('test_date', '>=', $from);
            if ($to) {
                $query->whereDate('test_date', '<=', $to);
            }
        });
    }

    protected function tested_to($to)
    {
        if ($this->request->input('tested_from')) {
            return $this->builder; // handled by tested_from
        }
        return $this->builder->whereHas('tests', function ($query) use ($to) {
            $query->whereDate('test_date', '<=', $to);
        });
    }

    protected function next_from($from)
    {
        return $this->builder->whereDate('next_test_date', '>=', $from);
    }

    protected function next_to($to)
    {
        return $this->builder->whereDate('next_test_date', '<=', $to);
    }

    /**
     * Yes/no columns. The Systems page sends "yes" or "no" (a bare 0 would be dropped as
     * empty). Arrays of 1/0 (old saved links) still work, with [3] meaning "match nothing".
     */
    protected function yesNo($column, $value)
    {
        if ($value === 'yes' || $value === 'no') {
            return $this->builder->where($column, $value === 'yes' ? 1 : 0);
        }
        $values = (array) $value;
        if ($values[0] == 3) {
            return $this->builder->whereNotIn($column, [0, 1]);
        }
        return $this->builder->whereIn($column, $values);
    }
}
