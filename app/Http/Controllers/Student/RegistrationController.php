<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\RegistrationRequest;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'sr_code'        => 'required|string|max:8',
            'first_name'     => 'required|string',
            'last_name'      => 'required|string',
            'vehicle_type'   => 'required|string',
            'plate_number'   => 'required|string',
            'vehicle_color'  => 'required|string',
            'vehicle_model'  => 'required|string',
        ]);

        $documents = [];

        $fileFields = [
            'guardian_authorization_letter'  => 'Authorization Letter',
            'guardian_valid_id'              => 'Guardian Valid ID',
            'vehicle_official_receipt'       => 'Official Receipt',
            'vehicle_certificate_registration' => 'Certificate of Registration',
            'vehicle_drivers_license'        => "Driver's License",
        ];

        foreach ($fileFields as $field => $label) {
            if ($request->hasFile($field)) {
                $path = $request->file($field)->store('registration_docs', 'public');
                $documents[] = ['label' => $label, 'path' => $path, 'type' => $field];
            }
        }

        RegistrationRequest::create([
            'user_id'   => auth()->id(),
            'type'      => 'registration',
            'status'    => 'pending',
            'documents' => $documents,
        ]);

        return redirect()->route('dashboard')->with('success', 'Registration submitted for review.');
    }

    public function storeRenewal(Request $request)
    {
        $validated = $request->validate([
            'sr_code'        => 'required|string|max:8',
            'first_name'     => 'required|string',
            'last_name'      => 'required|string',
            'vehicle_type'   => 'required|string',
            'plate_number'   => 'required|string',
            'vehicle_color'  => 'required|string',
            'vehicle_model'  => 'required|string',
        ]);

        $documents = [];

        $fileFields = [
            'guardian_authorization_letter'  => 'Authorization Letter',
            'guardian_valid_id'              => 'Guardian Valid ID',
            'vehicle_official_receipt'       => 'Official Receipt',
            'vehicle_certificate_registration' => 'Certificate of Registration',
            'vehicle_drivers_license'        => "Driver's License",
        ];

        foreach ($fileFields as $field => $label) {
            if ($request->hasFile($field)) {
                $path = $request->file($field)->store('registration_docs', 'public');
                $documents[] = ['label' => $label, 'path' => $path, 'type' => $field];
            }
        }

        RegistrationRequest::create([
            'user_id'   => auth()->id(),
            'type'      => 'renewal',
            'status'    => 'pending',
            'documents' => $documents,
        ]);

        return redirect()->route('dashboard')->with('success', 'Renewal request submitted for review.');
    }
}
