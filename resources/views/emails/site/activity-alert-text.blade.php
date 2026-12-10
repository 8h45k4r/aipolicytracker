{{ $alertSubject }}

@foreach($fields as $label => $value)
{{ $label }}: {{ $value }}
@endforeach
@if($replyToAddress)

Reply to this email to write to them.
@endif
@if($adminUrl)

Open in the admin: {{ $adminUrl }}
@endif
