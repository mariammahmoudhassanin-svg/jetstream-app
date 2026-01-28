<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv'
        ]);

        $path = $request->file('file')->store('imports');
        $fullPath = \Illuminate\Support\Facades\Storage::path($path);

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($fullPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($fullPath);
        $sheets = $spreadsheet->getSheetNames();

        return response()->json([
            'message' => 'File uploaded successfully',
            'file_path' => $path,
            'sheets' => $sheets
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file_path' => 'required|string',
            'sheet_name' => 'required|string',
        ]);

        $path = \Illuminate\Support\Facades\Storage::path($request->file_path);
        
        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getSheetByName($request->sheet_name);
        
        if (!$sheet) {
            return response()->json(['message' => 'Sheet not found'], 404);
        }

        $rows = $sheet->toArray();
        $headers = $rows[0] ?? [];
        $sample = array_slice($rows, 1, 5);

        return response()->json([
            'headers' => $headers,
            'sample' => $sample
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_path' => 'required|string',
            'sheet_name' => 'required|string',
            'mapping' => 'required|array', // e.g. {'name': 'Student Name', 'national_id': 'ID Number'}
            'specialization_id' => 'required|exists:specializations,id',
            'graduation_year' => 'required|integer',
        ]);

        $path = \Illuminate\Support\Facades\Storage::path($request->file_path);
        
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheetByName($request->sheet_name);
            
            if (!$sheet) {
                 return response()->json(['message' => 'Sheet not found.'], 404);
            }

            $rows = $sheet->toArray();
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error loading file: ' . $e->getMessage()], 500);
        }

        $headers = $rows[0] ?? [];

        // Identify column indices based on mapping headers
        $columnMap = [];
        foreach ($request->mapping as $dbField => $excelHeader) {
            $index = array_search($excelHeader, $headers);
            if ($index !== false) {
                $columnMap[$dbField] = $index;
            }
        }

        // Validate required mapping (Name is essential, National ID is essential if Email is missing)
        if (!isset($columnMap['name'])) {
             return response()->json(['message' => 'Mapping must include a "name" column found in the header.'], 400);
        }
        
        if (!isset($columnMap['email']) && !isset($columnMap['national_id'])) {
             return response()->json(['message' => 'Mapping must include either "email" or "national_id" to uniquely identify users.'], 400);
        }

        $importedCount = 0;
        $errors = [];

        // Skip header
        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            
            $name = $row[$columnMap['name']] ?? null;
            $email = isset($columnMap['email']) ? ($row[$columnMap['email']] ?? null) : null;
            $nationalId = isset($columnMap['national_id']) ? ($row[$columnMap['national_id']] ?? null) : null;

            if (!$name) {
                // If name is missing, skip row
                continue; 
            }

            // Generate email if missing but national_id exists
            if (!$email && $nationalId) {
                $email = "student_{$nationalId}@university.com"; // Example domain
            }

            if (!$email) {
                $errors[] = "Row $i: Skipped because email could not be determined.";
                continue;
            }

            // Other fields
            $mobile = isset($columnMap['mobile']) ? ($row[$columnMap['mobile']] ?? null) : null;
            $address = isset($columnMap['address']) ? ($row[$columnMap['address']] ?? null) : null;
            $grade = isset($columnMap['grade']) ? ($row[$columnMap['grade']] ?? null) : null;
            $percentage = isset($columnMap['percentage']) ? ($row[$columnMap['percentage']] ?? null) : null;
            $totalScore = isset($columnMap['total_score']) ? ($row[$columnMap['total_score']] ?? null) : null;

            try {
                // Check if user exists by Email or National ID
                $query = \App\Models\User::where('email', $email);
                if ($nationalId) {
                    $query->orWhere('national_id', $nationalId);
                }
                
                if ($query->exists()) {
                     // Log duplicate but continue
                     // $errors[] = "Row $i: User with email $email or ID $nationalId already exists.";
                     continue; 
                }

                \App\Models\User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => \Illuminate\Support\Facades\Hash::make('12345678'), // Default password
                    'role' => 'graduate',
                    'specialization_id' => $request->specialization_id,
                    'graduation_year' => $request->graduation_year,
                    'national_id' => $nationalId,
                    'mobile' => $mobile,
                    'address' => $address,
                    'grade' => $grade,
                    'percentage' => $percentage,
                    'total_score' => $totalScore,
                ]);

                $importedCount++;

            } catch (\Exception $e) {
                $errors[] = "Row $i: " . $e->getMessage();
            }
        }

        return response()->json([
            'message' => "Imported $importedCount users successfully.",
            'errors' => $errors
        ]);
    }
}
