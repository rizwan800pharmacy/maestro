<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DepartmentsController extends Controller
{

    public function index(Request $request)
    {
        $keyword  = $request->query('search');
        $perPage = (int) $request->query('per_page', 10);

        $q = Department::query()
            ->when($keyword != "", function ($q) use ($keyword) {
                $q->where('name', 'LIKE', '%' . $keyword . '%');
            })
            ->orderBy('name');

        return $q->paginate($perPage);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'          => 'required|string|unique:departments,slug|max:120',
            'slug'          => 'required|string|unique:departments,slug',
            'description'   => 'nullable|string',
            'is_active'     => 'nullable|boolean'
        ]);

        return Department::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => isset($data['is_active']) ? boolval($data['is_active']) : false
        ]);
    }

    public function update(Request $r, Department $department)
    {
        $data = $r->validate([
            'name'          => 'required|string|max:120|unique:departments,name,' . $department->id,
            'slug'          => 'required|string|max:120|unique:departments,slug,' . $department->id,
            'description'   => 'nullable|string',
            'is_active'     => 'required|boolean',
        ]);

        $department->update([
            'name'          => $data['name'],
            'slug'          => Str::slug($data['name']),
            'description'   => $data['description'] ?? null,
            'is_active'     => isset($data['is_active']) ? boolval($data['is_active']) : false
        ]);

        return $department;
    }

    public function destroy(Department $department)
    {
        $department->delete();
        return response()->json(['ok' => true]);
    }
}
