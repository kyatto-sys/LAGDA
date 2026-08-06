<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\RegistrationRequest;
use Illuminate\Http\Request;

// CONTROLLER NG STUDENT REGISTRATION
// Dito hinahawakan ang mga FORM ng estudyante:
// - store(): ang unang registration (BAGONG estudyante, walang account pa)
// - showAdditional()/storeAdditional(): magdagdag ng pangalawang sasakyan
// - storeRenewal(): mag-renew ng sticker
// Lahat ng submissions ay nagiging RegistrationRequest na may status 'pending',
// at ang admin ang mag-a-approve o mag-reject nito. Ang mga isinumiteng
// dokumento (PDFs) ay iniimbak sa storage at ang mga sagot sa form ay
// naka-JSON sa `form_data`.
class RegistrationController extends Controller
{
    // AKSIYON: isumite ang unang registration form (para sa bagong estudyante).
    public function store(Request $request)
    {
        $validated = $request->validate([
            'sr_code'         => 'required|string|max:8',
            'first_name'      => 'required|string|max:255',
            'middle_name'     => 'nullable|string|max:255',
            'last_name'       => 'required|string|max:255',
            'gsuite_account'  => 'required|email|max:255',
            'contact_number'  => 'required|string|max:11',
            'full_address_street'    => 'nullable|string|max:255',
            'full_address_province'  => 'nullable|string|max:255',
            'full_address_city'      => 'nullable|string|max:255',
            'postal_code'     => 'nullable|string|max:4',
            'own_vehicle'     => 'nullable|string',
            'guardian_name'       => 'nullable|string|max:255',
            'guardian_contact'    => 'nullable|string|max:11',
            'guardian_address_street'   => 'nullable|string|max:255',
            'guardian_address_province' => 'nullable|string|max:255',
            'guardian_address_city'     => 'nullable|string|max:255',
            'guardian_postal_code' => 'nullable|string|max:4',
            'plate_number'    => 'required|string|max:50',
            'vehicle_color'   => 'required|string|max:50',
            'vehicle_model'   => 'required|string|max:255',
            'vehicle_type'    => 'required|string|max:50',
            'guardian_authorization_letter'    => 'nullable|file|mimes:pdf|max:10240',
            'guardian_valid_id'                => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'vehicle_official_receipt'         => 'nullable|file|mimes:pdf|max:10240',
            'vehicle_certificate_registration' => 'nullable|file|mimes:pdf|max:10240',
            'vehicle_drivers_license'          => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

    // PAGBABANTAY: bawal magrehistro ng higit sa 2 sasakyan bawat SR code.
    // (Hindi pa registered ang estudyante kaya wala pang user_id — form lang muna.)
    $existingUser = \App\Models\User::where('sr_code', $validated['sr_code'])->first();
        if ($existingUser && $existingUser->vehicles()->count() >= 2) {
            return redirect()->back()->withErrors(['sr_code' => 'This SR code already has 2 registered vehicles. No more vehicles can be added.'])->withInput();
        }

        $formData = $request->only([
            'sr_code', 'first_name', 'middle_name', 'last_name',
            'gsuite_account', 'contact_number',
            'full_address_street', 'full_address_province',
            'full_address_city', 'postal_code',
            'own_vehicle',
            'guardian_name', 'guardian_contact',
            'guardian_address_street', 'guardian_address_province',
            'guardian_address_city', 'guardian_postal_code',
            'plate_number', 'vehicle_color', 'vehicle_model', 'vehicle_type',
        ]);

        // Ang mga isinumiteng file (OR, CR, license, atbp.) ay iniimbak sa
        // public disk, at ang kanilang mga path ay naka-save sa `documents` array.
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
                try {
                    $path = $request->file($field)->store('registration_docs', 'public');
                    $documents[] = ['label' => $label, 'path' => $path, 'type' => $field];
                } catch (\Throwable $e) {
                    return redirect()->back()->withErrors(["Failed to upload $label. Please try again."])->withInput();
                }
            }
        }

        try {
            RegistrationRequest::create([
                'user_id'   => null,
                'type'      => 'registration',
                'status'    => 'pending',
                'documents' => $documents,
                'form_data' => $formData,
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withErrors(['Failed to submit registration. Please try again.'])->withInput();
        }

        return redirect()->route('login')->with('success', 'Your registration has been submitted for review. You will receive your login credentials via email once approved.');
    }

    // AKSIYON: ipakita ang form para sa PANGALAWANG sasakyan (additional vehicle).
    // May limit na 2 sasakyan bawat estudyante — kung puno na, ibabalik.
    public function showAdditional()
    {
        $user = auth()->user();
        if ($user->vehicles()->count() >= 2) {
            return redirect()->route('vehicle.show')
                ->with('error', 'You already have 2 registered vehicles.');
        }

        $req = \App\Models\RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->first();
        $data = $req->form_data ?? [];

        return view('auth.additional_vehicle', compact('data'));
    }

    // AKSIYON: isumite ang pangalawang sasakyan (naka-login na ang estudyante,
    // kaya may user_id ito — hindi gaya ng unang registration).
    public function storeAdditional(Request $request)
    {
        $user = auth()->user();

        if ($user->vehicles()->count() >= 2) {
            return redirect()->route('vehicle.show')
                ->with('error', 'You already have 2 registered vehicles.');
        }

        $validated = $request->validate([
            'plate_number'  => 'required|string|max:50',
            'vehicle_color' => 'required|string|max:50',
            'vehicle_model' => 'required|string|max:255',
            'vehicle_type'  => 'required|string|max:50',
            'own_vehicle'   => 'nullable|string',
            'guardian_name'         => 'nullable|string|max:255',
            'guardian_contact'      => 'nullable|string|max:11',
            'guardian_address_street'     => 'nullable|string|max:255',
            'guardian_address_province'   => 'nullable|string|max:100',
            'guardian_address_city'       => 'nullable|string|max:100',
            'guardian_postal_code'        => 'nullable|string|max:4',
            'vehicle_official_receipt'       => 'required|file|mimes:pdf|max:10240',
            'vehicle_certificate_registration' => 'required|file|mimes:pdf|max:10240',
            'vehicle_drivers_license'        => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'guardian_authorization_letter'  => 'nullable|file|mimes:pdf|max:10240',
            'guardian_valid_id'              => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        // Carry over full personal info from original registration
        $origReq = \App\Models\RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->first();
        $origData = $origReq->form_data ?? [];

        $formData = [
            'sr_code'              => $origData['sr_code'] ?? $user->sr_code,
            'gsuite_account'       => $origData['gsuite_account'] ?? $user->email,
            'first_name'           => $origData['first_name'] ?? $user->name,
            'middle_name'          => $origData['middle_name'] ?? null,
            'last_name'            => $origData['last_name'] ?? null,
            'contact_number'       => $origData['contact_number'] ?? null,
            'full_address_street'  => $origData['full_address_street'] ?? null,
            'full_address_province'=> $origData['full_address_province'] ?? null,
            'full_address_city'    => $origData['full_address_city'] ?? null,
            'postal_code'          => $origData['postal_code'] ?? null,
            'own_vehicle'          => $request->own_vehicle,
            'plate_number'         => $validated['plate_number'],
            'vehicle_color'        => $validated['vehicle_color'],
            'vehicle_model'        => $validated['vehicle_model'],
            'vehicle_type'         => $validated['vehicle_type'],
        ];

        if ($request->own_vehicle !== 'on') {
            $formData['guardian_name']              = $validated['guardian_name'] ?? null;
            $formData['guardian_contact']           = $validated['guardian_contact'] ?? null;
            $formData['guardian_address_street']    = $validated['guardian_address_street'] ?? null;
            $formData['guardian_address_province']  = $validated['guardian_address_province'] ?? null;
            $formData['guardian_address_city']      = $validated['guardian_address_city'] ?? null;
            $formData['guardian_postal_code']       = $validated['guardian_postal_code'] ?? null;
        }

        $documents = [];
        $fileFields = [
            'vehicle_official_receipt'       => 'Official Receipt',
            'vehicle_certificate_registration' => 'Certificate of Registration',
            'vehicle_drivers_license'        => "Driver's License",
        ];

        if ($request->own_vehicle !== 'on') {
            $fileFields['guardian_authorization_letter'] = 'Authorization Letter';
            $fileFields['guardian_valid_id'] = 'Guardian Valid ID';
        }

        foreach ($fileFields as $field => $label) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                if ($file->getSize() > 10 * 1024 * 1024) {
                    return redirect()->back()->withErrors(["$label exceeds the 10MB file size limit."])->withInput();
                }
                try {
                    $path = $file->store('registration_docs', 'public');
                    $documents[] = ['label' => $label, 'path' => $path, 'type' => $field];
                } catch (\Throwable $e) {
                    return redirect()->back()->withErrors(["Failed to upload $label. Please try again."])->withInput();
                }
            }
        }

        try {
            RegistrationRequest::create([
                'user_id'   => $user->id,
                'type'      => 'additional_vehicle',
                'status'    => 'pending',
                'documents' => $documents,
                'form_data' => $formData,
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withErrors(['Failed to submit application. Please try again.'])->withInput();
        }

        return redirect()->route('dashboard')
            ->with('success', 'Your application for an additional vehicle has been submitted. Please wait for admin approval.');
    }

    // AKSIYON: isumite ang renewal application (pagre-renew ng sticker).
    // Ang sr_code ay kinukuha sa naka-login na estudyante (hindi pinipili).
    public function storeRenewal(Request $request)
    {
        $request->merge(['sr_code' => auth()->user()->sr_code]);

        $request->validate([
            'sr_code'        => 'required|string|max:8',
            'first_name'     => 'required|string',
            'middle_name'    => 'nullable|string',
            'last_name'      => 'required|string',
            'contact_number' => 'required|string|max:11',
            'own_vehicle'    => 'nullable|string',
            'guardian_name'            => 'nullable|string|max:255',
            'guardian_contact'         => 'nullable|string|max:11',
            'guardian_address_street'  => 'nullable|string|max:255',
            'guardian_address_province'=> 'nullable|string|max:255',
            'guardian_address_city'    => 'nullable|string|max:255',
            'guardian_postal_code'     => 'nullable|string|max:4',
            'vehicle_type'   => 'required|string',
            'plate_number'   => 'required|string',
            'vehicle_color'  => 'required|string',
            'vehicle_model'  => 'required|string',
            'guardian_authorization_letter'    => 'nullable|file|mimes:pdf|max:10240',
            'guardian_valid_id'                => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'vehicle_official_receipt'         => 'nullable|file|mimes:pdf|max:10240',
            'vehicle_certificate_registration' => 'nullable|file|mimes:pdf|max:10240',
            'vehicle_drivers_license'          => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        $formData = [
            'sr_code'                  => $request->sr_code,
            'first_name'               => $request->first_name,
            'middle_name'              => $request->middle_name,
            'last_name'                => $request->last_name,
            'contact_number'           => $request->contact_number,
            'own_vehicle'              => $request->own_vehicle,
            'guardian_name'            => $request->guardian_name,
            'guardian_contact'         => $request->guardian_contact,
            'guardian_address_street'  => $request->guardian_address_street,
            'guardian_address_province'=> $request->guardian_address_province,
            'guardian_address_city'    => $request->guardian_address_city,
            'guardian_postal_code'     => $request->guardian_postal_code,
            'plate_number'             => $request->plate_number,
            'vehicle_color'            => $request->vehicle_color,
            'vehicle_model'            => $request->vehicle_model,
            'vehicle_type'             => $request->vehicle_type,
        ];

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
                try {
                    $path = $request->file($field)->store('registration_docs', 'public');
                    $documents[] = ['label' => $label, 'path' => $path, 'type' => $field];
                } catch (\Throwable $e) {
                    return redirect()->back()->withErrors(["Failed to upload $label. Please try again."])->withInput();
                }
            }
        }

        try {
            RegistrationRequest::create([
                'user_id'   => auth()->id(),
                'type'      => 'renewal',
                'status'    => 'pending',
                'documents' => $documents,
                'form_data' => $formData,
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withErrors(['Failed to submit renewal. Please try again.'])->withInput();
        }

        return redirect()->route('dashboard')->with('success', 'Renewal request submitted for review.');
    }
}
