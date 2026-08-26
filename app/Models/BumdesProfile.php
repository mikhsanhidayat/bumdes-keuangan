<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'name', 'legal_number', 'address', 'phone', 'email', 'logo_path',
    'report_location', 'director_name', 'treasurer_name', 'director_nip',
    'treasurer_nip', 'signature_path'
])]
class BumdesProfile extends Model
{
    //
}
