<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\PlateNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// STUDENT REGISTRATION CONTROLLER
// Here the student FORMS are handled:
// - store(): the first registration (NEW student, no account yet)
// - showAdditional()/storeAdditional(): add a second vehicle
// - storeRenewal(): renew the sticker
// All submissions become a RegistrationRequest with status 'pending',
// and the admin approves or rejects it. The submitted
// documents (PDFs) are stored in storage and the form answers are
// stored as JSON in `form_data`.
class RegistrationController extends Controller
{
    // ACTION: submit the first registration form (for a new student).
    public function store(Request $request)
    {
        $validated = $request->validate([
            'sr_code'         => 'required|string|max:8',
            'first_name'      => 'required|string|max:255',
            'middle_name'     => 'nullable|string|max:255',
            'last_name'       => 'required|string|max:255',
            'gsuite_account'  => 'required|email|max:255',
            'contact_number'  => ['required', new PhoneNumber],
            'full_address_street'    => 'nullable|string|max:255',
            'full_address_province'  => 'nullable|string|max:255',
            'full_address_city'      => 'nullable|string|max:255',
            'postal_code'     => 'nullable|string|max:4',
            'own_vehicle'     => 'nullable|string',
            'guardian_name'       => 'nullable|string|max:255',
            'guardian_contact'    => ['nullable', new PhoneNumber],
            'guardian_address_street'   => 'nullable|string|max:255',
            'guardian_address_province' => 'nullable|string|max:255',
            'guardian_address_city'     => 'nullable|string|max:255',
            'guardian_postal_code' => 'nullable|string|max:4',
            'plate_number'    => ['nullable', 'required_unless:vehicle_type,E-Bike', 'string', 'max:50', new PlateNumber],
            'vehicle_color'   => 'required|string|max:50',
            'vehicle_model'   => 'required|string|max:255',
            'vehicle_type'    => 'required|string|max:50',
            'guardian_authorization_letter'    => 'nullable|file|mimes:pdf',
            'guardian_valid_id'                => 'nullable|file|mimes:jpg,jpeg,png,pdf',
            'vehicle_official_receipt'         => 'nullable|file|mimes:pdf',
            'vehicle_certificate_registration' => 'nullable|file|mimes:pdf',
            'vehicle_drivers_license'          => 'nullable|file|mimes:jpg,jpeg,png,pdf',
            'certify'                          => 'accepted',
        ]);

        // GUARD: Register Vehicle is strictly for NEW students only.
        // If the SR code already has an account, they must log in and request
        // an additional vehicle from their own account instead.
        $existingUser = \App\Models\User::where('sr_code', $validated['sr_code'])->first();

        if ($existingUser) {
            return redirect()->route('login')
                ->with('notice', 'This account has already been registered. Please log in to your account to request an additional vehicle.');
        }

        $requestType = 'registration';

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
        $formData['plate_number'] = $request->input('plate_number');

        if ($request->input('vehicle_type') === 'E-Bike') {
            if (!isset($formData['plate_number']) || $formData['plate_number'] === null || $formData['plate_number'] === '') {
                $formData['plate_number'] = 'N/A';
            }
            foreach (['guardian_name','guardian_contact','guardian_address_street','guardian_address_province','guardian_address_city','guardian_postal_code'] as $gField) {
                if (!isset($formData[$gField]) || $formData[$gField] === null || $formData[$gField] === '') {
                    $formData[$gField] = 'N/A';
                }
            }
        }

        // The submitted files (OR, CR, license, etc.) are ID DOCUMENTS: they
        // are stored on the PRIVATE disk (storage/app/private) and are only
        // ever handed back through an admin-authenticated download route.
        // On the public disk they sat at a URL anybody could open.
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
            $registration = $this->fileOnce(
                $requestType,
                null,
                $formData['sr_code'] ?? null,
                null,
                $documents,
                $formData
            );
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->withErrors(['Failed to submit registration. Please try again.'])->withInput();
        }

        // The admin hears about it right away, instead of finding out on
        // their next visit to the Verify Documents page.
        \App\Services\AdminRequestNotifier::notify($registration);

        return redirect()->route('login')->with('success', 'Your registration has been submitted for review. You will receive your login credentials via email once approved.');
    }

    // ACTION: show the form for the SECOND vehicle (additional vehicle).
    // There is a limit of 2 vehicles per student — if full, it bounces back.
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

        // The personal block here is read-only, so it is filled the same way
        // the admin screens fill it: this application, then every earlier
        // approved one, then the account itself. That is what puts a middle
        // name on screen when the account carries one but the original
        // filing left the field blank.
        $data = \App\Helpers\RegistrationFormBackfill::fill($req->form_data ?? [], $user, $req, floor: false);

        return view('auth.additional_vehicle', compact('data'));
    }

    // ACTION: submit the second vehicle (the student is logged in,
    // so it has a user_id — unlike the first registration).
    public function storeAdditional(Request $request)
    {
        $user = auth()->user();

        if ($user->vehicles()->count() >= 2) {
            return redirect()->route('vehicle.show')
                ->with('error', 'You already have 2 registered vehicles.');
        }

        $validated = $request->validate([
            'plate_number'  => ['nullable', 'required_unless:vehicle_type,E-Bike', 'string', 'max:50', new PlateNumber],
            'vehicle_color' => 'required|string|max:50',
            'vehicle_model' => 'required|string|max:255',
            'vehicle_type'  => 'required|string|max:50',
            'own_vehicle'   => 'nullable|string',
            // The two blocks the form lets the student rewrite. An empty
            // field falls back to the last registration below, so a student
            // who changes nothing files exactly what was on file.
            'contact_number'          => ['nullable', new PhoneNumber],
            'full_address_street'     => 'nullable|string|max:255',
            'full_address_province'   => 'nullable|string|max:255',
            'full_address_city'       => 'nullable|string|max:255',
            'postal_code'             => 'nullable|string|max:4',
            'guardian_name'         => 'nullable|string|max:255',
            'guardian_contact'      => ['nullable', new PhoneNumber],
            'guardian_address_street'     => 'nullable|string|max:255',
            'guardian_address_province'   => 'nullable|string|max:100',
            'guardian_address_city'       => 'nullable|string|max:100',
            'guardian_postal_code'        => 'nullable|string|max:4',
            'vehicle_official_receipt'       => 'nullable|required_unless:vehicle_type,E-Bike|file|mimes:pdf',
            'vehicle_certificate_registration' => 'nullable|required_unless:vehicle_type,E-Bike|file|mimes:pdf',
            'vehicle_drivers_license'        => 'nullable|required_unless:vehicle_type,E-Bike|file|mimes:jpg,jpeg,png,pdf',
            'guardian_authorization_letter'  => 'nullable|file|mimes:pdf',
            'guardian_valid_id'              => 'nullable|file|mimes:jpg,jpeg,png,pdf',
            'certify'                        => 'accepted',
        ]);

        // Carry over full personal info from original registration. The same
        // fill as the form above, so a middle name the account knows is not
        // dropped from the filing either.
        $origReq = \App\Models\RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->first();
        $origData = \App\Helpers\RegistrationFormBackfill::fill($origReq->form_data ?? [], $user, $origReq, floor: false);

        $formData = [
            'sr_code'              => $origData['sr_code'] ?? $user->sr_code,
            'gsuite_account'       => $origData['gsuite_account'] ?? $user->email,
            'first_name'           => $origData['first_name'] ?? $user->name,
            'middle_name'          => $origData['middle_name'] ?? null,
            'last_name'            => $origData['last_name'] ?? null,
            // Posted value first, the last registration second: the student
            // may rewrite these two blocks, and typing over nothing keeps
            // what was already on file.
            'contact_number'       => $request->contact_number ?: ($origData['contact_number'] ?? null),
            'full_address_street'  => $request->full_address_street ?: ($origData['full_address_street'] ?? null),
            'full_address_province'=> $request->full_address_province ?: ($origData['full_address_province'] ?? null),
            'full_address_city'    => $request->full_address_city ?: ($origData['full_address_city'] ?? null),
            'postal_code'          => $request->postal_code ?: ($origData['postal_code'] ?? null),
            'own_vehicle'          => $request->own_vehicle,
            'plate_number'         => $validated['plate_number'] ?? $request->input('plate_number'),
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

        if ($validated['vehicle_type'] === 'E-Bike') {
            if (empty($formData['plate_number'])) {
                $formData['plate_number'] = 'N/A';
            }
            foreach (['guardian_name','guardian_contact','guardian_address_street','guardian_address_province','guardian_address_city','guardian_postal_code'] as $gField) {
                if (!isset($formData[$gField]) || $formData[$gField] === null || $formData[$gField] === '') {
                    $formData[$gField] = 'N/A';
                }
            }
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
                    $path = $file->store('registration_docs', 'local');
                    $documents[] = ['label' => $label, 'path' => $path, 'type' => $field];
                } catch (\Throwable $e) {
                    return redirect()->back()->withErrors(["Failed to upload $label. Please try again."])->withInput();
                }
            }
        }

        try {
            $additional = $this->fileOnce(
                'additional_vehicle',
                $user,
                $formData['sr_code'] ?? null,
                null,
                $documents,
                $formData
            );
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->withErrors(['Failed to submit application. Please try again.'])->withInput();
        }

        // The admin hears about it right away.
        \App\Services\AdminRequestNotifier::notify($additional);

        return redirect()->route('dashboard')
            ->with('success', 'Your application for an additional vehicle has been submitted. Please wait for admin approval.');
    }

    // ACTION: submit the renewal application (renewing the sticker).
    // The sr_code is taken from the logged-in student (not chosen).
    public function storeRenewal(Request $request)
    {
        // A renewal already with the admin is one the student cannot file
        // again — the door reopens only once the admin has reviewed it, and
        // only a REJECTION lets a new form through. The block is per
        // VEHICLE: a student may renew Vehicle 2 even while Vehicle 1's
        // renewal is pending — each vehicle has its own door.
        $request->merge(['sr_code' => auth()->user()->sr_code]);

        // A renewal is a carry-over, not a re-typing. The form arrives filled
        // and locked from the student's last approved registration and their
        // registered vehicle, and it is the record — never the posted copies —
        // that fills those fields back in here. Only the contact number, the
        // address and a new Official Receipt are the student's to give.
        $previous = RegistrationRequest::where('user_id', auth()->id())
            ->where('status', 'approved')
            ->latest()
            ->first();
        $previous = $previous ? $previous->form_data : [];
        $user = auth()->user();
        // The student picks which vehicle to renew; that choice rides in
        // vehicle_id (a hidden input on the renewal form). Without it we fall
        // back to Vehicle 1 (the oldest), the same as before.
        $vehicleId = $request->input('vehicle_id');
        $vehicle = $vehicleId
            ? $user->vehicles()->find($vehicleId)
            : $user->vehicles()->oldest()->first();
        $vehicleType = $vehicle->vehicle_type ?? $request->input('vehicle_type');

        // Pending renewals, mapped to plates so each vehicle is checked
        // independently — a pending renewal for Vehicle 1 does not block
        // Vehicle 2's renewal. Plate normalized the same way VehicleController
        // does: uppercased, trimmed, blank/N/A folded to null.
        $normPlate = fn(?string $p) => ($x = strtoupper(trim((string) $p))) === '' || $x === 'N/A' ? null : $x;
        $pendingRenewals = RegistrationRequest::where('user_id', auth()->id())
            ->where('type', 'renewal')
            ->where('status', 'pending')
            ->get();

        // If any pending renewal carries no plate number, we cannot tell which
        // vehicle it is for — block every new filing to be safe.
        $plateLessPending = $pendingRenewals->contains(fn ($r) => $normPlate($r->form_data['plate_number'] ?? null) === null);

        if ($plateLessPending) {
            return redirect()->route('renewal.create')
                ->with('error', 'Your renewal has already been submitted and is being checked by the admin. You can submit again only if it gets rejected.');
        }

        $pendingRenewalPlates = $pendingRenewals
            ->map(fn ($r) => $normPlate($r->form_data['plate_number'] ?? null))
            ->unique()
            ->values()
            ->all();

        // Only block per-vehicle when we actually have a vehicle to check.
        // A user with no vehicles at all has nothing to match against.
        if ($vehicle && in_array($normPlate($vehicle->plate_number), $pendingRenewalPlates, true)) {
            return redirect()->route('renewal.create')
                ->with('error', 'Your renewal for this vehicle has already been submitted and is being checked by the admin. You can submit again only if it gets rejected.');
        }

        $request->validate([
            'sr_code'        => 'required|string|max:8',
            // Still accepted when posted (a readonly input does post), but a
            // student with a registration on file never has to type them.
            'first_name'     => ($previous ? 'nullable' : 'required') . '|string',
            'middle_name'    => 'nullable|string',
            'last_name'      => ($previous ? 'nullable' : 'required') . '|string',
            'contact_number' => [($previous ? 'nullable' : 'required'), new PhoneNumber],
            // The two blocks a renewal lets the student rewrite.
            'full_address_street'   => 'required|string|max:255',
            'full_address_province' => 'required|string|max:255',
            'full_address_city'     => 'required|string|max:255',
            'postal_code'           => 'required|string|max:4',
            'own_vehicle'    => 'nullable|string',
            'guardian_name'            => 'nullable|string|max:255',
            'guardian_contact'         => ['nullable', new PhoneNumber],
            'guardian_address_street'  => 'nullable|string|max:255',
            'guardian_address_province'=> 'nullable|string|max:255',
            'guardian_address_city'    => 'nullable|string|max:255',
            'guardian_postal_code'     => 'nullable|string|max:4',
            'vehicle_type'   => 'nullable|string',
            'plate_number'   => 'nullable|string',
            'vehicle_color'  => 'nullable|string',
            'vehicle_model'  => 'nullable|string',
            // The renewal's one new document: the renewed OR. An E-Bike has
            // none to file, exactly as on the registration form.
            'vehicle_official_receipt'         => ($vehicleType === 'E-Bike' ? 'nullable' : 'required') . '|file|mimes:pdf',
            'vehicle_certificate_registration' => 'nullable|file|mimes:pdf',
            'vehicle_drivers_license'          => 'nullable|file|mimes:jpg,jpeg,png,pdf',
            'guardian_authorization_letter'    => 'nullable|file|mimes:pdf',
            'guardian_valid_id'                => 'nullable|file|mimes:jpg,jpeg,png,pdf',
            'certify'                          => 'accepted',
        ]);

        // Carried-over fields prefer the record itself: the registered vehicle
        // is the plate/color/model/type's source of truth, and the last
        // approved registration holds the person and the guardian. A posted
        // value only fills a gap.
        $formData = [
            'sr_code'                  => $request->sr_code,
            // The account's GSuite, carried like every other identity field
            // (posted value first, then the record, then the account). The
            // renewal page has no input for it, so WITHOUT this the renewal
            // record silently lacks gsuite_account — and the admin's verify
            // page shows a blank GSuite field for an application that has
            // every other detail on it.
            'gsuite_account'           => $request->gsuite_account ?: ($previous['gsuite_account'] ?? auth()->user()->email),
            'first_name'               => $request->first_name ?: ($previous['first_name'] ?? ''),
            'middle_name'              => $request->middle_name ?: ($previous['middle_name'] ?? ''),
            'last_name'                => $request->last_name ?: ($previous['last_name'] ?? ''),
            'contact_number'           => $request->contact_number ?: ($previous['contact_number'] ?? ''),
            'full_address_street'      => $request->full_address_street,
            'full_address_province'    => $request->full_address_province,
            'full_address_city'        => $request->full_address_city,
            'postal_code'              => $request->postal_code,
            'own_vehicle'              => $request->own_vehicle ?: ($previous['own_vehicle'] ?? null),
            'guardian_name'            => $request->guardian_name ?: ($previous['guardian_name'] ?? null),
            'guardian_contact'         => $request->guardian_contact ?: ($previous['guardian_contact'] ?? null),
            'guardian_address_street'  => $request->guardian_address_street ?: ($previous['guardian_address_street'] ?? null),
            'guardian_address_province'=> $request->guardian_address_province ?: ($previous['guardian_address_province'] ?? null),
            'guardian_address_city'    => $request->guardian_address_city ?: ($previous['guardian_address_city'] ?? null),
            'guardian_postal_code'     => $request->guardian_postal_code ?: ($previous['guardian_postal_code'] ?? null),
            'plate_number'             => ($vehicle->plate_number ?? '') ?: $request->plate_number ?: ($previous['plate_number'] ?? null),
            'vehicle_color'            => ($vehicle->color ?? '') ?: $request->vehicle_color ?: ($previous['vehicle_color'] ?? ''),
            'vehicle_model'            => ($vehicle->model ?? '') ?: $request->vehicle_model ?: ($previous['vehicle_model'] ?? ''),
            'vehicle_type'             => ($vehicle->vehicle_type ?? '') ?: $request->vehicle_type ?: ($previous['vehicle_type'] ?? ''),
        ];

        if ($vehicleType === 'E-Bike') {
            if (empty($formData['plate_number'])) {
                $formData['plate_number'] = 'N/A';
            }
            foreach (['guardian_name','guardian_contact','guardian_address_street','guardian_address_province','guardian_address_city','guardian_postal_code'] as $gField) {
                if (!isset($formData[$gField]) || $formData[$gField] === null || $formData[$gField] === '') {
                    $formData[$gField] = 'N/A';
                }
            }
        }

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
            $renewal = $this->fileOnce(
                'renewal',
                auth()->user(),
                $formData['sr_code'] ?? null,
                $formData['plate_number'] ?? null,
                $documents,
                $formData
            );
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->withErrors(['Failed to submit renewal. Please try again.'])->withInput();
        }

        // The admin hears about it right away.
        \App\Services\AdminRequestNotifier::notify($renewal);

        return redirect()->route('dashboard')->with('success', 'Renewal request submitted for review.');
    }

    /**
     * The files of an application that is being replaced.
     */
    private function discardDocuments(RegistrationRequest $req): void
    {
        foreach (($req->documents ?? []) as $doc) {
            if (! empty($doc['path'])) {
                foreach (['local', 'public'] as $disk) {
                    try {
                        // 'local' is where documents are stored now; 'public'
                        // is where files filed before the move still are.
                        // Deleting from both means no orphan is left behind
                        // on whichever disk the file happens to live on.
                        Storage::disk($disk)->delete($doc['path']);
                    } catch (\Throwable $e) {
                        // A file that cannot be deleted is no reason to refuse
                        // the application.
                    }
                }
            }
        }
    }

    /**
     * File an application — ONCE.
     *
     * A student who clicks Submit more than once used to file the same
     * application more than once, and the admin found a stack of identical
     * rows for one person (seven of them, once). The second filing now
     * REPLACES the first: the same pending application is refreshed with
     * the newest form data and documents, so the panel still shows ONE
     * application — and the student, who re-uploaded because the first
     * attempt was refused, has not lost anything.
     *
     * @param  string       $type      registration | additional_vehicle | renewal
     * @param  User|null    $user      the account, when there is one
     * @param  string|null  $srCode    for a first-time applicant (no account yet)
     * @param  string|null  $plate     a renewal is per vehicle, so it is matched on its plate
     */
    private function fileOnce(
        string $type,
        ?User $user,
        ?string $srCode,
        ?string $plate,
        array $documents,
        array $formData
    ): RegistrationRequest {
        $query = RegistrationRequest::where('status', 'pending')->where('type', $type);

        // WHO MAY REFRESH A PENDING APPLICATION.
        //
        // A logged-in student is matched on their own user_id, which the
        // session already proves. A FIRST-TIME applicant has no account yet,
        // so the match is by sr_code alone — and sr_code is not a secret
        // (it is printed on the student ID), which meant anyone who knew one
        // could POST over somebody else's pending application, throwing away
        // the documents the real student had uploaded and replacing them with
        // their own before the admin ever looked.
        //
        // So an account-less filing carries a FILING TOKEN: a random string
        // kept in this browser's session AND stamped on the row it created.
        // Only the browser that filed an application may refresh or collapse
        // it. Rows with no token yet (filed before this rule, or inserted
        // directly) stay claimable once, so the pile-up collapse still works;
        // from the first claimed filing on, the row belongs to one browser.
        $claimable = null;

        if ($user) {
            $query->where('user_id', $user->id);
            $claimable = fn (RegistrationRequest $r) => true;
        } elseif ($srCode) {
            $query->whereNull('user_id')->where('form_data->sr_code', $srCode);

            $sessionKey = "filing_token:{$type}:{$srCode}";
            $sessionToken = (string) session()->get($sessionKey, '');
            $claimable = function (RegistrationRequest $r) use ($sessionToken): bool {
                $token = (string) ($r->filing_token ?? '');

                return $token === '' || ($sessionToken !== '' && hash_equals($token, $sessionToken));
            };
        }

        $pending = null;

        if ($query) {
            $matches = $query->oldest()->get();

            if ($plate !== null) {
                // A renewal belongs to a vehicle, so it is matched on its
                // plate: a student with two vehicles may have both in at once.
                $matches = $matches->filter(fn ($r) => ($r->form_data['plate_number'] ?? null) === $plate);
            }

            // Only rows this filing may touch are candidates; a pending
            // application another browser filed is left completely alone —
            // not overwritten, not deleted.
            $mine = $matches->filter($claimable);

            // The newest filing wins — its documents are the freshest — and
            // the pile-up from before this rule existed goes with it: the
            // same filing, filed over and over, left several identical rows
            // and they are ONE application.
            $pending = $mine->last();

            foreach ($mine->except($pending?->id) as $extra) {
                $this->discardDocuments($extra);
                $extra->delete();
            }
        }

        if ($pending) {
            // The files it held are replaced by the ones just uploaded.
            $this->discardDocuments($pending);

            $pending->update([
                'documents' => $documents,
                'form_data' => $formData,
            ]);

            return $pending->fresh();
        }

        $request = new RegistrationRequest([
            'user_id'   => $user?->id,
            'type'      => $type,
            'status'    => 'pending',
            'documents' => $documents,
            'form_data' => $formData,
        ]);

        if (! $user && $srCode) {
            $token = \Illuminate\Support\Str::random(40);
            $request->filing_token = $token;
            session()->put("filing_token:{$type}:{$srCode}", $token);
        }

        $request->save();

        return $request;
    }
}
