<?php

namespace App\Helpers;

use App\Models\RegistrationRequest;
use App\Models\User;

// ONE rule, three screens: a registration form the admin reads must never
// have a hole in it. The verify screen, Manage Account's profile view, and
// the printed PDF all draw the same form_data — and form_data alone is full
// of legitimate gaps: a renewal posts only the fields the student may change
// (the identity block rides on no input at all), and a carry-over field
// exists only if SOME earlier application carried it.
//
// So every gap is filled in three steps, cheapest truth last:
//   1. this application's own record        (what was actually posted)
//   2. every earlier approved application, oldest first
//      (the carry-over: names, GSuite, contact, guardian, address)
//   3. the account itself — its name, SR code and email never fail
// and, for the screens, a final '—' so no drawn input renders empty.
//
// The PDF passes floor: false: plate_number and own_vehicle there are
// MATCHED, not drawn, and a '—' would answer a lookup that should stay a
// miss — it puts its own '—' on the values it actually prints.
class RegistrationFormBackfill
{
    // Exactly the fields the screens draw as form inputs.
    private const DISPLAY_FIELDS = [
        'first_name', 'middle_name', 'last_name', 'sr_code',
        'gsuite_account', 'contact_number',
        'full_address_street', 'full_address_province', 'full_address_city', 'postal_code',
        'guardian_name', 'guardian_contact',
        'guardian_address_street', 'guardian_address_province', 'guardian_address_city', 'guardian_postal_code',
        'plate_number', 'vehicle_color', 'vehicle_model', 'vehicle_type',
    ];

    /**
     * Fill every hole in one application's form_data.
     *
     * @param  array<string, mixed>  $form  this request's own record
     * @param  bool  $floor  close the remaining holes with '—' (screens);
     *                       false for the PDF, whose plate is matched raw
     * @return array<string, mixed>
     */
    public static function fill(array $form, ?User $user, ?RegistrationRequest $self = null, bool $floor = true): array
    {
        // 2. Every earlier approved application, oldest first — a transient
        // User (a first-time applicant has no account row yet) owns nothing
        // to lean on, and matching user_id IS NULL would drag in strangers.
        if ($user && $user->exists) {
            $history = [];
            $earlier = $user->registrationRequests()
                ->where('status', 'approved')
                ->when($self, fn ($q) => $q->where('id', '!=', $self->id))
                ->orderBy('id')
                ->get();

            foreach ($earlier as $earlierReq) {
                $history = array_merge($history, is_array($earlierReq->form_data) ? $earlierReq->form_data : []);
            }

            // 1. This application wins over everything it carries.
            $form = array_merge($history, $form);
        }

        // 3. The account: the identity block a renewal never posts.
        if ($user) {
            $parts  = preg_split('/\s+/', trim($user->name ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $first  = $parts ? array_shift($parts) : '';
            $last   = $parts ? array_pop($parts) : '';
            $middle = $parts ? implode(' ', $parts) : '';

            if (empty($form['first_name']) && $first !== '') {
                $form['first_name'] = $first;
            }
            if (empty($form['last_name']) && $last !== '') {
                $form['last_name'] = $last;
            }
            if (empty($form['middle_name']) && $middle !== '') {
                $form['middle_name'] = $middle;
            }
            if (empty($form['sr_code']) && $user->sr_code) {
                $form['sr_code'] = $user->sr_code;
            }
            if (empty($form['gsuite_account']) && $user->email) {
                $form['gsuite_account'] = $user->email;
            }
        }

        // The screens' floor: a field they draw is never left empty.
        if ($floor) {
            foreach (self::DISPLAY_FIELDS as $key) {
                if (!isset($form[$key]) || $form[$key] === '' || $form[$key] === null) {
                    $form[$key] = '—';
                }
            }
        }

        return $form;
    }
}
