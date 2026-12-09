@extends('emails.layout')

@section('subject', '[' . ucfirst($announcement->priority) . '] ' . $announcement->title)

@section('content')
    @php
        $badgeBg = $announcement->priority === 'urgent' ? '#fee2e2' : ($announcement->priority === 'high' ? '#fef3c7' : '#eef2ff');
        $badgeColor = $announcement->priority === 'urgent' ? '#b91c1c' : ($announcement->priority === 'high' ? '#92400e' : '#4338ca');
    @endphp

    <span style="display:inline-block; padding:4px 12px; border-radius:999px; background-color:{{ $badgeBg }}; color:{{ $badgeColor }}; font-size:12px; font-weight:700; margin-bottom:14px;">
        {{ ucfirst($announcement->priority) }} Priority &bull; {{ $announcement->category }}
    </span>

    <h1 style="margin:0 0 10px; font-size:21px; font-weight:700; color:#0f172a; line-height:1.3;">
        {{ $announcement->title }}
    </h1>

    <p style="margin:0 0 18px; font-size:14px; color:#64748b;">
        Posted by <strong style="color:#0f172a;">{{ $announcement->author->name ?? 'TeamBoard' }}</strong>
        &bull; {{ optional($announcement->created_at)->format('M d, Y') }}
        @if ($announcement->expires_at)
            &bull; Expires {{ optional($announcement->expires_at)->format('M d, Y') }}
        @endif
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border-left:4px solid #4f46e5; border-radius:8px; margin-bottom:24px;">
        <tr>
            <td style="padding:18px 20px; font-size:15px; color:#334155; line-height:1.65;">
                {!! nl2br(e(\Illuminate\Support\Str::limit(strip_tags($announcement->body), 480))) !!}
            </td>
        </tr>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 16px;">
        <tr>
            <td align="center" style="border-radius:8px; background-color:#4f46e5;">
                <a href="{{ route('announcements.show', $announcement->id) }}"
                   style="display:inline-block; padding:12px 26px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none;">
                    Read Full Announcement
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:12.5px; color:#64748b; text-align:center;">
        Sent to: {{ implode(', ', $announcement->audience_labels) }}
    </p>
@endsection

