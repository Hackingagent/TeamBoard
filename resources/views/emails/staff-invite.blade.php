@extends('emails.layout')

@section('subject', 'Welcome to TeamBoard — Your First Sign-In Code')

@section('content')
    <span style="display:inline-block; padding:4px 12px; border-radius:999px; background-color:#eef2ff; color:#4338ca; font-size:12px; font-weight:700; margin-bottom:14px;">
        Account Created
    </span>

    <h1 style="margin:0 0 12px; font-size:22px; font-weight:700; color:#0f172a; line-height:1.3;">
        Welcome to TeamBoard, {{ $user->name }}!
    </h1>

    <p style="margin:0 0 18px; font-size:15px; color:#475569; line-height:1.6;">
        An administrator has created your staff account on the TeamBoard intranet. Use your unique username (or email address) together with the one-time sign-in code below to complete your first sign-in and set your personal password.
    </p>

    {{-- Account Details Card --}}
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; margin-bottom:20px;">
        <tr>
            <td style="padding:16px 20px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:14px;">
                    <tr>
                        <td style="padding:5px 0; color:#64748b; width:140px;">Username</td>
                        <td style="padding:5px 0; color:#0f172a; font-weight:700; font-family:monospace;">{{ $user->username }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0; color:#64748b;">Email</td>
                        <td style="padding:5px 0; color:#0f172a; font-weight:600;">{{ $user->email }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0; color:#64748b;">Assigned Roles</td>
                        <td style="padding:5px 0; color:#0f172a;">{{ $roleLabels }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0; color:#64748b;">Departments</td>
                        <td style="padding:5px 0; color:#0f172a;">{{ $departmentLabels }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Prominent One-Time Code Box --}}
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#eef2ff; border:1px dashed #6366f1; border-radius:10px; margin-bottom:24px;">
        <tr>
            <td align="center" style="padding:20px;">
                <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#4338ca; margin-bottom:8px;">
                    One-Time First Sign-In Code
                </div>
                <div style="font-size:28px; font-weight:700; letter-spacing:0.18em; font-family:'Courier New', Courier, monospace; color:#1e1b4b;">
                    {{ $plainCode }}
                </div>
                <div style="font-size:12px; color:#475569; margin-top:8px;">
                    This code expires in 72 hours. You will be prompted to create your own password immediately.
                </div>
            </td>
        </tr>
    </table>

    {{-- Primary CTA --}}
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 18px;">
        <tr>
            <td align="center" style="border-radius:8px; background-color:#4f46e5;">
                <a href="{{ route('first-signin.show', ['login' => $user->username]) }}"
                   style="display:inline-block; padding:13px 26px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none;">
                    Complete First Sign-In &amp; Set Password
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:12.5px; color:#64748b; text-align:center;">
        You can sign in anytime using either <strong>{{ $user->username }}</strong> or <strong>{{ $user->email }}</strong>.
    </p>
@endsection

