@component('mail::message')
# You've been invited to chart

{{ $invitedBy }} has set up an account for you on {{ $appName }}, the clinical
documentation system used on your course.

@component('mail::panel')
**{{ $roleLabel }}** · invited by {{ $invitedBy }}

This invitation is for **{{ $email }}** and expires on
{{ $expiresAt->format('l, F j, Y') }}.
@endcomponent

Set a password to open your account. Everything you chart afterwards is
recorded under your name, so the credentials are yours alone — do not share
them with anyone.

@component('mail::button', ['url' => $acceptUrl, 'color' => 'primary'])
Set up your account
@endcomponent

@component('mail::subcopy')
If the button doesn't work, copy this address into your browser:
[{{ $acceptUrl }}]({{ $acceptUrl }})

Didn't expect this? No account is created until someone sets a password, so
you can ignore this email and the invitation will lapse on
{{ $expiresAt->format('F j') }}.
@endcomponent
@endcomponent
