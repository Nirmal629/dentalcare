<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Your follow-up appointment</title></head>
<body style="margin:0;padding:28px 12px;background:#f3f8f5;color:#193f38;font-family:Arial,Helvetica,sans-serif">
    <main style="max-width:580px;margin:0 auto;padding:30px;background:#fff;border:1px solid #dce9e2;border-radius:12px">
        <p style="margin:0 0 8px;color:#087866;font-size:11px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase">{{ $organization->name }}</p>
        <h1 style="margin:0 0 10px;font-size:25px;line-height:1.2">Your follow-up is in five days</h1>
        <p style="margin:0 0 20px;color:#63786f;font-size:14px;line-height:1.6">Hello {{ $appointmentRequest->patient_name }}, this is a reminder about your follow-up appointment.</p>
        <section style="padding:16px;border:1px solid #e1ece6;border-radius:8px;background:#f8fbf9">
            <p style="margin:0 0 7px;font-size:14px"><strong>{{ $appointmentRequest->clinic->name }}</strong></p>
            <p style="margin:0;color:#536b63;font-size:13px">{{ $appointmentRequest->preferred_date->format('l, d F Y') }} at {{ substr($appointmentRequest->preferred_time, 0, 5) }}</p>
            <p style="margin:7px 0 0;color:#71847c;font-size:12px">Reference {{ $appointmentRequest->reference }}</p>
        </section>
        <p style="margin:20px 0 10px;color:#536b63;font-size:13px">Need to change your plans? Use your secure link before {{ $expiresAt->format('d M Y') }}.</p>
        <p style="margin:0 0 11px"><a href="{{ $manageUrl }}" style="display:inline-block;padding:11px 16px;border-radius:7px;background:#087866;color:#fff;text-decoration:none;font-size:13px;font-weight:700">Review appointment</a></p>
        <p style="margin:0;color:#7a8c84;font-size:11px;line-height:1.5">You can cancel or request another preferred time. A new time needs clinic confirmation. This link is private; do not forward it.</p>
        <hr style="margin:22px 0;border:0;border-top:1px solid #e7eeea">
        <p style="margin:0;color:#87968f;font-size:10px;line-height:1.5">This reminder was sent because you agreed to the follow-up request. If you did not expect it, contact {{ $organization->name }} directly.</p>
    </main>
</body>
</html>
