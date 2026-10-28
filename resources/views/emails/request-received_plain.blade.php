{{--
    EMAIL (Plain text): The student's receipt — their filing was received.
--}}
We received your {{ $requestType }} request.

Hi {{ $studentName }}, your {{ $requestType }} application reached the LAGDA panel safely.

SR Code: {{ $srCode }}
Submitted: {{ $submittedAt }}

What happens next?
1. The admin reviews your documents in the Verify Documents page.
2. If everything checks out, you receive the approval mail — with your login credentials alongside it — in this same inbox.
@if ($requestType === 'Registration')
3. Until then, there is nothing to log into — the approval mail is what unlocks your account.
@else
3. You can always follow the status on the My Vehicle page: {{ $dashboardUrl }}
@endif

You do not need to reply to this message — it is an automated receipt from LAGDA — Batangas State University.
