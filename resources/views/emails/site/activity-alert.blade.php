@component('emails.site.layout', ['message' => $message ?? null, 'title' => $heading, 'unsubscribeUrl' => $unsubscribeUrl])
<p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#006AAC;font-weight:600;">{{ $heading }}</p>
<h1 style="font-family:'Space Grotesk',-apple-system,'Segoe UI',Helvetica,Arial,sans-serif;font-size:22px;color:#002147;margin:0 0 12px;">{{ $alertSubject }}</h1>
<table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
@foreach($fields as $label => $value)
<tr><td style="padding:4px 16px 4px 0;color:#5D6B7E;vertical-align:top;white-space:nowrap;">{{ $label }}</td><td style="padding:4px 0;color:#002147;">{{ $value }}</td></tr>
@endforeach
</table>
@if($replyToAddress)<p style="margin:12px 0 0;font-size:13px;color:#5D6B7E;">Reply to this email to write to them.</p>@endif
@if($adminUrl)<p style="margin:16px 0 0;"><a href="{{ $adminUrl }}" style="display:inline-block;background:#002147;color:#ffffff;text-decoration:none;padding:12px 20px;font-weight:600;">Open in the admin</a></p>@endif
@endcomponent
