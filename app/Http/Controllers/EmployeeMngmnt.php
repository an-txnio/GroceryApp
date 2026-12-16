<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeMngmnt extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $sort   = $request->input('sort', 'id_desc');

        $employees = Employee::when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('employee_id', 'LIKE', "%{$search}%")
                      ->orWhere('first_name', 'LIKE', "%{$search}%")
                      ->orWhere('middle_name', 'LIKE', "%{$search}%")
                      ->orWhere('last_name', 'LIKE', "%{$search}%")
                      ->orWhere('role', 'LIKE', "%{$search}%")
                      ->orWhere('contact_num', 'LIKE', "%{$search}%");
                });
            })
            ->when($sort === 'id_asc', function ($query) {
                $query->orderBy('employee_id', 'asc');
            }, function ($query) {
                $query->orderBy('employee_id', 'desc');
            })
            ->get();

        return view('employees.index', compact('employees', 'search', 'sort'));
    }

    public function store(Request $request)
    {
        try {
            DB::statement('CALL SP_AddEmployee(?, ?, ?, ?, ?)', [
                $request->first_name,
                $request->middle_name,
                $request->last_name,
                $request->role,
                $request->contact_num,
            ]);

            return back()->with('success', 'Employee added successfully via SP_AddEmployee & TR_Employee_In_Validate!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->withInput()->with('error', "TR_Employee_In_Validate / SP_AddEmployee Blocked Insert: {$sqlError}");
        }
    }

    public function update(Request $request, $id)
    {
        try {
            DB::statement('CALL SP_UpdateEmployee(?, ?, ?, ?, ?, ?)', [
                (int) $id,
                $request->first_name,
                $request->middle_name,
                $request->last_name,
                $request->role,
                $request->contact_num,
            ]);

            return back()->with('success', 'Employee updated successfully via SP_UpdateEmployee & TR_Employee_Up_Validate!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->with('error', "TR_Employee_Up_Validate / SP_UpdateEmployee Blocked Update: {$sqlError}");
        }
    }

    public function deactivate($id)
    {
        try {
            DB::statement('CALL SP_DeactivateEmployee(?)', [(int) $id]);
            return back()->with('success', 'Employee deactivated via SP_DeactivateEmployee.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error deactivating employee via SP_DeactivateEmployee.');
        }
    }

    public function restore($id)
    {
        try {
            DB::statement('CALL SP_RestoreEmployee(?)', [(int) $id]);
            return back()->with('success', 'Employee restored via SP_RestoreEmployee.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error restoring employee via SP_RestoreEmployee.');
        }
    }
}