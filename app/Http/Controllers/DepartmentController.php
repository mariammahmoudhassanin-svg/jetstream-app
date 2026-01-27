<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    // عرض كل الأقسام
    public function index()
    {
        return response()->json(
            Department::all()
        );
    }

    // إضافة قسم جديد
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $department = Department::create([
            'name'   => $validated['name'],
            'status' => 'active',
        ]);

        return response()->json($department, 201);
    }

    // تعديل قسم
    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name'   => 'required|string|max:255',
            'status' => 'in:active,inactive',
        ]);

        $department->update($validated);

        return response()->json($department);
    }

    // تعطيل القسم (مش حذف)
    public function destroy(Department $department)
    {
        $department->update([
            'status' => 'inactive'
        ]);

        return response()->json([
            'message' => 'Department deactivated successfully'
        ]);
    }
}
