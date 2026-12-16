<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierMngmnt extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $sort   = $request->input('sort', 'id_desc');

        $suppliers = Supplier::when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('supplier_id', 'LIKE', "%{$search}%")
                      ->orWhere('supplier_name', 'LIKE', "%{$search}%")
                      ->orWhere('email_address', 'LIKE', "%{$search}%")
                      ->orWhere('contact_num', 'LIKE', "%{$search}%")
                      ->orWhere('address', 'LIKE', "%{$search}%");
                });
            })
            ->when($sort === 'id_asc', function ($query) {
                $query->orderBy('supplier_id', 'asc');
            }, function ($query) {
                $query->orderBy('supplier_id', 'desc');
            })
            ->get();

        return view('suppliers.index', compact('suppliers', 'search', 'sort'));
    }

    public function store(Request $request)
    {
        try {
            DB::statement('CALL SP_AddSupplier(?, ?, ?, ?)', [
                $request->supplier_name,
                $request->email_address,
                $request->contact_num,
                $request->address,
            ]);

            return back()->with('success', 'Supplier added successfully via SP_AddSupplier & TR_Supplier_In_Validate!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->withInput()->with('error', "TR_Supplier_In_Validate / SP_AddSupplier Blocked Insert: {$sqlError}");
        }
    }

    public function update(Request $request, $id)
    {
        try {
            DB::statement('CALL SP_UpdateSupplier(?, ?, ?, ?, ?)', [
                (int) $id,
                $request->supplier_name,
                $request->email_address,
                $request->contact_num,
                $request->address,
            ]);

            return back()->with('success', 'Supplier updated successfully via SP_UpdateSupplier & TR_Supplier_Up_Validate!');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->with('error', "TR_Supplier_Up_Validate / SP_UpdateSupplier Blocked Update: {$sqlError}");
        }
    }

    public function deactivate($id)
    {
        try {
            DB::statement('CALL SP_DeactivateSupplier(?)', [(int) $id]);
            return back()->with('success', 'Supplier deactivated via SP_DeactivateSupplier.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error deactivating supplier via SP_DeactivateSupplier.');
        }
    }

    public function restore($id)
    {
        try {
            DB::statement('CALL SP_RestoreSupplier(?)', [(int) $id]);
            return back()->with('success', 'Supplier restored via SP_RestoreSupplier.');
        } catch (QueryException $e) {
            return back()->with('error', $e->errorInfo[2] ?? 'Error restoring supplier via SP_RestoreSupplier.');
        }
    }
}
