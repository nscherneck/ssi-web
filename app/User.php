<?php
namespace App;

use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Traits\CausesActivity;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use Notifiable, CausesActivity, HasRoles;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'last_login',
        'is_service_technician',
        'is_installation_technician',
        ];

    protected $hidden = [
        'password',
        'remember_token',
        ];

    protected $casts = [

        'last_login' => 'datetime',

    ];

    /**
     * Whether this user is an administrator: holds a role named "admin"
     * (any case) or has the "Admin Dashboard" permission, directly or
     * through a role.
     *
     * @return bool
     */
    public function isAdmin()
    {
        foreach ($this->roles as $role) {
            if (strtolower($role->name) === 'admin') {
                return true;
            }
        }

        try {
            return $this->hasPermissionTo('Admin Dashboard');
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
            return false;
        }
    }

    public function customers()
    {
        return $this->hasMany('App\Test');
    }

    public function sites()
    {
        return $this->hasMany('App\Test');
    }

    public function systems()
    {
        return $this->hasMany('App\Test');
    }

    public function tests()
    {
        return $this->hasMany('App\Test');
    }

    public function testDeficiencies()
    {
        return $this->hasMany('App\TestDeficiency');
    }

    public function manufacturers()
    {
        return $this->hasMany('App\Manufacturer');
    }

    public function workOrders()
    {
        return $this->hasMany('App\WorkOrder', 'added_by');
    }

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function getInitialsAttribute()
    {
        return strtoupper(mb_substr((string) $this->first_name, 0, 1) . mb_substr((string) $this->last_name, 0, 1));
    }

    public function getFormattedLastLoginAttribute()
    {
        return $this->last_login
            ->timezone('America/Los_Angeles')
            ->format('F j, Y - g:ia');
    }

    public function scopeIsServiceTechnician($query)
    {
        return $query->where('is_service_technician', 1);
    }
}
