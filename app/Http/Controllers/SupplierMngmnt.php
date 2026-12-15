<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class SupplierMngmnt extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $suppliers = Supplier::when($search, function ($query, $search) {
                $query->where('supplier_name', 'LIKE', "%{$search}%")
                      ->orWhere('email_address', 'LIKE', "%{$search}%")
                      ->orWhere('contact_num', 'LIKE', "%{$search}%")
                      ->orWhere('address', 'LIKE', "%{$search}%");
            })
            ->orderBy('supplier_id', 'desc')
            ->get();

        return view('suppliers.index', compact('suppliers', 'search'));
    }

    public function store(Request $request)
    {
        try {
            DB::statement('CALL AddSupplier(?, ?, ?, ?)', [
                $request->supplier_name,
                $request->email_address,
                $request->contact_num,
                $request->address,
            ]);

            return back()->with('success', 'Supplier added successfully via SP & BI Trigger!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->withInput()->with('error', "SQL Trigger Blocked Insert: {$sqlError}");
        }
    }

    public function update(Request $request, $id)
    {
        try {
            DB::statement('CALL UpdateSupplier(?, ?, ?, ?, ?)', [
                $id,
                $request->supplier_name,
                $request->email_address,
                $request->contact_num,
                $request->address,
            ]);

            return back()->with('success', 'Supplier updated successfully via SP & BU Trigger!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->with('error', "SQL Trigger Blocked Update: {$sqlError}");
        }
    }

    public function deactivate($id)
    {
        try {
            DB::statement('CALL DeleteSupplier(?)', [$id]);
            return back()->with('success', 'Supplier deactivated.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error deactivating supplier.');
        }
    }

    public function restore($id)
    {
        try {
            DB::statement('CALL RestoreSupplier(?)', [$id]);
            return back()->with('success', 'Supplier restored.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error restoring supplier.');
        }
    }
}