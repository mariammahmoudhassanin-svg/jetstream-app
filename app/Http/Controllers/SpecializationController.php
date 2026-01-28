<?php

namespace App\Http\Controllers;

use App\Models\Specialization;
use Illuminate\Http\Request;

class SpecializationController extends Controller
{
    // عرض كل التخصصات
    public function index()
    {
        return response()->json(Specialization::with('department')->get());
    }

    // إضافة تخصص جديد
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
        ]);

        $specialization = Specialization::create([
            'name' => $validated['name'],
            'department_id' => $validated['department_id'],
            'status' => 'active'
        ]);

        return response()->json($specialization, 201);
    }

    // تعديل تخصص
    public function update(Request $request, Specialization $specialization)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'status' => 'in:active,inactive',
        ]);

        $specialization->update($validated);

        return response()->json($specialization);
    }

    // تعطيل تخصص (مش حذف)
    public function destroy(Specialization $specialization)
    {
        $specialization->update(['status' => 'inactive']);

        return response()->json([
            'message' => 'Specialization deactivated successfully'
        ]);
    }
}
