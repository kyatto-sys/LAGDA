<?php

namespace App\Helpers;

use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;

// ONE rule for "this application cannot be approved".
//
// The approve action has always refused some requests — a plate already on
// somebody's account, a student already carrying the two vehicles the
// system allows — and every refusal came back as a message on a page that
// looked untouched, which is how "the button does not work" started.
//
// So the question is asked one step earlier: given the request as it
// stands, would approving it be refused, and why? The verify screens ask
// it before the admin presses anything, and the press answers with the
// same words — one rule, not two that drift apart.
class ApprovalBlocker
{
    /**
     * The reason this request cannot be approved, or null when it can.
     */
    public static function reason(RegistrationRequest $req): ?string
    {
        if ($req->status !== 'pending') {
            return 'This request has already been processed.';
        }

        $data = $req->form_data ?? [];
        $srCode = $data['sr_code'] ?? ($req->user?->sr_code ?? null);
        $gsuite = $data['gsuite_account'] ?? null;

        $plate = $data['plate_number'] ?? null;
        if ($plate === 'N/A') {
            $plate = null;
        }

        // 1. THE PLATE IS ALREADY ON SOMEBODY'S ACCOUNT. A renewal's plate
        //    is its own vehicle's, carried over, so it is exempt.
        if ($plate && $req->type !== 'renewal') {
            $existing = Vehicle::where('plate_number', $plate)->first();
            if ($existing) {
                $owner = $existing->user->name ?? 'another student';

                return "Plate number \"{$plate}\" is already registered to {$owner}. Duplicate plate numbers are not allowed.";
            }
        }

        // 2. THE ACCOUNT THIS APPLICATION BELONGS TO.
        $user = $req->user;

        if (!$user && $req->type === 'additional_vehicle') {
            return 'User not found for this request.';
        }

        if (!$user) {
            $user = $srCode ? User::where('sr_code', $srCode)->first() : null;
            if (!$user && $gsuite) {
                $user = User::where('email', $gsuite)->first();
            }
            if (!$user && ! $gsuite && ! $srCode) {
                return 'Cannot create user: no email or sr_code provided.';
            }
        }

        // 2. NO ACCOUNT WITHOUT A REAL INBOX. When the account this request
        //    belongs to cannot be found anywhere, the approval would CREATE
        //    it — and every email it would ever receive (the credentials,
        //    the expiry reminders) goes to the G-Suite address the student
        //    filed. An inbox the mail server swears does not exist means
        //    every one of those dies silently, so the account is never
        //    brought into existence. UNKNOWN (network trouble, an address
        //    in another domain) lets the approval proceed — only a mail
        //    server's explicit "this mailbox does not exist" refuses.
        //
        //    NOTE this rule only guards NEW accounts. Everything already in
        //    the system — vehicles and all — stays exactly where it is.
        if (!$user && $gsuite && \App\Services\GsuiteMailbox::exists($gsuite) === false) {
            return "The G-Suite email \"{$gsuite}\" is not a real mailbox — the university cannot receive mail at that address. No account was created. Correct the student's email or reject this application.";
        }

        // 3. TWO VEHICLES IS THE CAP. The vehicle the application is about
        //    does not count against it: a plate finds that vehicle, and an
        //    e-bike — which has no plate at all — is found by its type.
        if ($user) {
            $vehicle = $plate
                ? Vehicle::where('user_id', $user->id)->where('plate_number', $plate)->first()
                : null;

            // A plate that was removed and is applied for again comes back
            // as the same vehicle, so it does not make a third one.
            if (!$vehicle && $plate) {
                $removed = Vehicle::withTrashed()->where('plate_number', $plate)->first();
                $vehicle = ($removed && (int) $removed->user_id === (int) $user->id) ? $removed : null;
            }

            if (!$vehicle && self::isEBike($data)) {
                $vehicle = Vehicle::where('user_id', $user->id)
                    ->where('vehicle_type', 'E-Bike')
                    ->oldest()
                    ->first();
            }

            if (!$vehicle && $user->vehicles()->count() >= 2) {
                return 'This student already has 2 registered vehicles. Cannot approve more. Remove a vehicle from the account first, or reject this application.';
            }
        }

        return null;
    }

    /**
     * An E-Bike carries no plate number — the form fills "N/A" and the
     * record stores null.
     */
    public static function isEBike(array $data): bool
    {
        return (($data['vehicle_type'] ?? null) === 'E-Bike')
            || (($data['plate_number'] ?? '') === 'N/A');
    }
}
