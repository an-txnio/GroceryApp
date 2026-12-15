<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $table = 'Employee_T';
    protected $primaryKey = 'employee_id';
    public $timestamps = false;

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'role',
        'contact_num',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'employee_id', 'employee_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'employee_id', 'employee_id');
    }
}