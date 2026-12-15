<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Kod Pengesahan Tukar Kata Laluan - e-Staff MDBB') }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f8fafc; color: #0f172a; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px;">
        <h2 style="margin: 0 0 12px; font-size: 18px; color: #0b1b36;">
            {{ __('Pengesahan Identiti - e-Staff MDBB') }}
        </h2>
        <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #334155;">
            {{ __('Salam sejahtera :name,', ['name' => $user->name]) }}
        </p>
        <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #334155;">
            {{ __('Gunakan kod pengesahan 6 digit di bawah untuk meneruskan penukaran kata laluan akaun anda:') }}
        </p>
        <div style="text-align: center; margin: 20px 0; padding: 14px 20px; background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px;">
            <span style="font-size: 28px; font-weight: 700; letter-spacing: 6px; color: #1d4ed8;">{{ $code }}</span>
        </div>
        <p style="margin: 0 0 10px; font-size: 13px; color: #475569;">
            {{ __('Kod ini sah selama :minutes minit sahaja. Jangan kongsikan kod ini dengan sesiapa.', ['minutes' => $expiryMinutes]) }}
        </p>
        <p style="margin: 0; font-size: 12px; color: #64748b;">
            {{ __('Jika anda tidak memohon penukaran kata laluan ini, sila abaikan e-mel ini atau hubungi pentadbir sistem.') }}
        </p>
    </div>
</body>
</html>
