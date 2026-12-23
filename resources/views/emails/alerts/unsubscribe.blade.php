<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PBS alert emails</title></head>
<body style="margin:0;background:#f3f5f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d2433;">
<div style="max-width:460px;margin:60px auto;background:#fff;border-radius:10px;padding:28px;">
    <div style="font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#5b6475;">PBS Alerts</div>
    @if($done)
        <h1 style="font-size:20px;margin:8px 0 12px;">Alert emails are off</h1>
        <p style="line-height:1.5;">We won't email building alerts to {{ $user->email }} any more. You can still see every update in the portal, and you can turn emails back on in your settings.</p>
        <a href="{{ route('profile') }}" style="color:#0f5bd8;font-weight:600;">Go to settings</a>
    @else
        <h1 style="font-size:20px;margin:8px 0 12px;">Stop alert emails?</h1>
        <p style="line-height:1.5;">This stops building alert emails to {{ $user->email }}. Alerts stay visible in the portal.</p>
        <form method="POST" action="{{ $action }}">
            <button type="submit" style="background:#0f2a4a;color:#fff;border:0;border-radius:6px;padding:10px 18px;font-size:15px;cursor:pointer;">Stop alert emails</button>
        </form>
    @endif
</div>
</body>
</html>
