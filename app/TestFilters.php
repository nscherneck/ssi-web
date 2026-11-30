<?php
namespace App;

class TestFilters extends QueryFilter
{
    // Older links use ?date_range[]=from&date_range[]=to.
    public function date_range($dates)
    {
        if (empty($dates[0]) || empty($dates[1])) {
            return $this->builder;
        }
        return $this->builder->whereBetween('test_date', [$dates[0], $dates[1]]);
    }

    // The ITM page sends each end on its own, so either one can be left blank.
    public function date_from($date)
    {
        return $this->builder->whereDate('test_date', '>=', $date);
    }

    public function date_to($date)
    {
        return $this->builder->whereDate('test_date', '<=', $date);
    }

    public function technician($technician_id)
    {
        return $this->builder->where('technician_id', $technician_id);
    }

    public function test_type($test_type_id)
    {
        return $this->builder->where('test_type_id', $test_type_id);
    }

    public function test_result($test_result_id)
    {
        return $this->builder->where('test_result_id', $test_result_id);
    }

    // Through the test's system, so it also works for tests whose own customer_id is empty.
    public function customer($customer_id)
    {
        return $this->builder->whereHas('system.site', function ($site) use ($customer_id) {
            $site->where('customer_id', $customer_id);
        });
    }

    public function system_type($system_type_id)
    {
        return $this->builder->whereHas('system', function ($system) use ($system_type_id) {
            $system->where('system_type_id', $system_type_id);
        });
    }

    public function added_by($added_by)
    {
        return $this->builder->where('added_by', $added_by);
    }
}
