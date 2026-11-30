<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class Role extends Model
{
    use HasFactory;

    /** Seeded first by RoleSeeder. This role always has every permission. */
    public const SUPER_ADMIN_ID = 1;

    protected $table = 'roles';

    protected $fillable = ['name', 'display_name', 'status'];

    public function validate($input = [])
    {
        $validate = Validator::make($input, [
            'name' => 'required',
        ]);

        return $validate;
    }
}
