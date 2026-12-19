<?php

namespace App\Http\Controllers;

use App\Models\WaTemplate;                    // your model
use Illuminate\Support\Facades\Schema;        // <-- import this

class TemplateController extends Controller
{
    public function index()
    {
        $q = WaTemplate::query();

        // Only add the filter if the column exists (works on DBs without `status`)
        if (Schema::hasColumn('wa_templates', 'status')) {
            $q->where('status', 'approved');
        }

        return $q->orderBy('name')
                 ->get(['id', 'name', 'language', 'placeholders', 'components', 'template', 'button_params', 'parameter_format', 'input_map']);
    }
}
