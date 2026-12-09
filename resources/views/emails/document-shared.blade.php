@extends('emails.layout')

@section('subject', 'New Shared Document: ' . $document->title)

@section('content')
    <span style="display:inline-block; padding:4px 12px; border-radius:999px; background-color:#eef2ff; color:#4338ca; font-size:12px; font-weight:700; margin-bottom:14px;">
        Shared Document &bull; {{ $document->category }}
    </span>

    <h1 style="margin:0 0 10px; font-size:21px; font-weight:700; color:#0f172a; line-height:1.3;">
        {{ $document->title }}
    </h1>

    <p style="margin:0 0 16px; font-size:14px; color:#64748b;">
        Uploaded by <strong style="color:#0f172a;">{{ $document->uploader->name ?? 'TeamBoard Staff' }}</strong>
        &bull; {{ optional($document->created_at)->format('M d, Y') }}
    </p>

    @if (!empty($document->description))
        <p style="margin:0 0 20px; font-size:15px; color:#334155; line-height:1.6;">
            {{ $document->description }}
        </p>
    @endif

    {{-- Attached Files Summary --}}
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; margin-bottom:22px;">
        <tr>
            <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; color:#64748b;">
                Attached Files ({{ $document->files->count() }} &bull; {{ $document->total_size }})
            </td>
        </tr>
        @foreach ($document->files as $file)
            <tr>
                <td style="padding:10px 18px; border-bottom:1px solid #e2e8f0; font-size:13.5px; color:#0f172a;">
                    <span style="display:inline-block; padding:2px 7px; border-radius:4px; background-color:#e0e7ff; color:#3730a3; font-size:11px; font-weight:700; text-transform:uppercase; margin-right:8px;">
                        {{ strtoupper($file->file_type) }}
                    </span>
                    <strong>{{ $file->original_name }}</strong>
                    <span style="color:#64748b; font-size:12px;">({{ $file->formatted_size }})</span>
                </td>
            </tr>
        @endforeach
    </table>

    {{-- CTA --}}
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 16px;">
        <tr>
            <td align="center" style="border-radius:8px; background-color:#4f46e5;">
                <a href="{{ route('documents.show', $document->id) }}"
                   style="display:inline-block; padding:12px 26px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none;">
                    View &amp; Download Document
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:12.5px; color:#64748b; text-align:center;">
        Shared with: {{ implode(', ', $document->audience_labels) }}
    </p>
@endsection

