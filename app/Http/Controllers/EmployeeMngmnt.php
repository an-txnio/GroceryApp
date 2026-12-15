<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class EmployeeMngmnt extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $employees = Employee::when($search, function ($query, $search) {
                $query->where('first_name', 'LIKE', "%{$search}%")
                      ->orWhere('last_name', 'LIKE', "%{$search}%")
                      ->orWhere('role', 'LIKE', "%{$search}%")
                      ->orWhere('contact_num', 'LIKE', "%{$search}%");
            })
            ->orderBy('employee_id', 'desc')
            ->get();

        return view('employees.index', compact('employees', 'search'));
    }

    public function store(Request $request)
    {
        try {
            DB::statement('CALL AddEmployee(?, ?, ?, ?, ?)', [
                $request->first_name,
                $request->middle_name,
                $request->last_name,
                $request->role,
                $request->contact_num,
            ]);

            return back()->with('success', 'Employee added successfully via SP & BI Trigger!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->withInput()->with('error', "SQL Trigger Blocked Insert: {$sqlError}");
        }
    }

    public function update(Request $request, $id)
    {
        try {
            DB::statement('CALL UpdateEmployee(?, ?, ?, ?, ?, ?)', [
                $id,
                $request->first_name,
                $request->middle_name,
                $request->last_name,
                $request->role,
                $request->contact_num,
            ]);

            return back()->with('success', 'Employee updated successfully via SP & BU Trigger!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->with('error', "SQL Trigger Blocked Update: {$sqlError}");
        }
    }

    public function deactivate($id)
    {
        try {
            DB::statement('CALL DeleteEmployee(?)', [$id]);
            return back()->with('success', 'Employee deactivated.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error deactivating employee.');
        }
    }

    public function restore($id)
    {
        try {
            DB::statement('CALL RestoreEmployee(?)', [$id]);
            return back()->with('success', 'Employee restored.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error restoring employee.');
        }
    }
}