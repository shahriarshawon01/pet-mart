<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class RoleModules extends Model
{

    use HasFactory;
    protected $table = 'roles_modules';

    protected $fillable = ['role_id', 'module_id', 'status'];

    public function validate($input = [])
    {
        $validate = Validator::make($input, [
            'role_id' => 'required',
            'modules' => 'required|array|min:1',
        ]);

        return $validate;
    }
}
