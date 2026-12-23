<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PBS Alerts</title>
</head>
<body style="margin:0;padding:0;background:#f3f5f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d2433;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f8;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden;">

    <tr><td style="background:#0f2a4a;padding:20px 28px;color:#ffffff;">
        <div style="font-size:13px;letter-spacing:.08em;text-transform:uppercase;opacity:.8;">PBS Alerts</div>
        <div style="font-size:20px;font-weight:600;margin-top:4px;">
            @if($channel === 'instant')
                Something at your building needs attention
            @else
                Your daily building update
            @endif
        </div>
    </td></tr>

    <tr><td style="padding:20px 28px 4px;font-size:15px;line-height:1.5;">
        Hi {{ $user->name }},
        @if($channel === 'instant')
            a new record came in that usually needs action soon.
        @else
            here is what changed at your buildings since yesterday's update.
        @endif
    </td></tr>

    @foreach($buildings as $b)
    <tr><td style="padding:16px 28px 0;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e3e7ee;border-radius:8px;">
            <tr><td style="padding:14px 16px;border-bottom:1px solid #e3e7ee;">
                <div style="font-size:16px;font-weight:600;">{{ $b['address'] }}</div>
                <div style="font-size:13px;color:#5b6475;margin-top:2px;">
                    @if($b['critical']->count()){{ $b['critical']->count() }} need{{ $b['critical']->count() === 1 ? 's' : '' }} attention · @endif
                    {{ $b['critical']->count() + $b['normal']->count() }} update{{ ($b['critical']->count() + $b['normal']->count()) === 1 ? '' : 's' }}
                </div>
            </td></tr>

            @foreach($b['critical']->concat($b['normal']) as $e)
            <tr><td style="padding:10px 16px;border-bottom:1px solid #f0f2f6;font-size:14px;line-height:1.45;">
                @if($e->severity === 'critical')
                    <span style="display:inline-block;background:#fde8e8;color:#b42318;font-size:11px;font-weight:700;padding:2px 7px;border-radius:4px;letter-spacing:.03em;">ACTION</span>
                @else
                    <span style="display:inline-block;background:#eef2f7;color:#41506b;font-size:11px;font-weight:700;padding:2px 7px;border-radius:4px;letter-spacing:.03em;">{{ $e->change_type === 'new' ? 'NEW' : 'UPDATED' }}</span>
                @endif
                <strong>{{ $e->dataset_label }}</strong>
                @if($e->record_date)<span style="color:#5b6475;"> · {{ \Carbon\Carbon::parse($e->record_date)->format('M j, Y') }}</span>@endif
                @if($e->summary)<div style="color:#3a4356;margin-top:3px;">{{ $e->summary }}</div>@endif
            </td></tr>
            @endforeach

            @if($b['property_id'])
            <tr><td style="padding:12px 16px;">
                <a href="{{ route('singleBuildingProfile', ['buildingid' => $b['property_id']]) }}" style="color:#0f5bd8;font-size:14px;font-weight:600;text-decoration:none;">Open building in the portal &rarr;</a>
            </td></tr>
            @endif
        </table>
    </td></tr>
    @endforeach

    <tr><td style="padding:24px 28px;font-size:12px;line-height:1.6;color:#6b7385;">
        You get these because you watch these buildings in the PBS portal.
        @if($channel === 'digest')
            Routine changes arrive once a day; urgent items (stop-work and vacate orders, FDNY violation orders, Class C HPD violations, hearings in the next 7 days) can arrive right away if you turn on instant email.
        @endif
        <br>
        <a href="{{ $settingsUrl }}" style="color:#6b7385;">Change alert settings</a> &nbsp;·&nbsp;
        <a href="{{ $unsubscribeUrl }}" style="color:#6b7385;">Stop alert emails</a>
    </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
