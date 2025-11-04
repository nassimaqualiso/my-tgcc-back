<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RolesResource;
use Illuminate\Http\Request;
use Exception;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::query()
            ->when($request->filled('name'), function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->input('name') . '%');
            })
            ->when(!$request->user()->hasAnyRole(['super admin']), function ($query) {
                $query->whereNotIn('name', ['super admin']);
            })
            // ->when($request->filled('created_at'), function ($query) use ($request) {
            //     $dates = explode('to', $request->input('created_at'));
            //     $start = trim($dates[0] ?? null);
            //     $end = trim($dates[1] ?? null);

            //     $query->where('created_at', '>=', $start);
            //     if ($end) {
            //         $query->where('created_at', '<=', $end);
            //     }
            // })
            ->when(!empty(request('created_at_start')) || !empty(request('created_at_end')), function ($query) {
                $filterableDates = [
                    'created_at_start' => 'created_at',
                    'created_at_end' => 'created_at',
                ];

                foreach ($filterableDates as $key => $column) {
                    if (!empty(request($key))) {
                        $operator = Str::endsWith($key, 'start') ? '>=' : '<=';
                        $query->whereDate($column, $operator, request($key));
                    }
                }
            })
            // ->orderBy($request->input('sort_key', 'name'), $request->input('order', 'ASC'))
            ->orderBy(request('sort_key', 'name'),
                in_array(strtolower(request('order', 'asc')), ['asc', 'desc']) ? strtolower(request('order', 'asc')) : 'asc'
            )
            ->paginate($request->input('per_page', 10));

        return RolesResource::collection($roles);
    }

    public function getAllPermissions(Request $request)
    {
        $data = Permission::query()
            ->whereNotNull('group_name')
            ->when(!$request->user()->hasAnyRole(['super admin']), function ($query) {
                $query->whereNotIn('group_name', ['product_types', 'counting_types']);
            })
            ->when($request->filled('group_name'), function ($query) use ($request) {
                $query->where('group_name', $request->input('group_name'));
            })
            ->when(!$request->filled('group_name'), function ($query) {
                $query->whereNot('group_name', 'direct_permissions');
            })
            ->orderBy('id', 'asc')
            ->get(['id', 'name', 'group_name'])
            ->groupBy('group_name');

        return sendResponse($data);
    }


    public function show(Role $role)
    {
        return new RolesResource($role->load('permissions'));
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'nullable|string|exists:permissions,name'
        ]);
        $role->syncPermissions($request->permissions);
        return new RolesResource($role->load('permissions'));
    }

    public function store(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|string|not_in:' . implode(',', Role::pluck('name')?->toArray()),
        ]);

        $role = Role::create([
            'name' => $request->name,
            'slug' => Str::slug($role, '_'),
            'guard_name' => 'api'
        ]);

        return new RolesResource($role);
    }

    function duplicateRole(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|string|unique:roles,name'
        ]);

        $newRoleName = $request->name;

        // Create a new role with the new name
        $newRole = Role::create([
            'slug' => Str::slug($newRoleName, '_'),
            'name' => $newRoleName,
            'guard_name' => 'api'
        ]);

        // Copy permissions from the existing role to the new role
        $newRole->syncPermissions($role->permissions);

        return new RolesResource($newRole);
    }
}
