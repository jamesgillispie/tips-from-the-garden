@props(['source'])

{{ match ($source) {
    \App\Models\Submission::SOURCE_RECORD => '🎙️ Recorded here',
    \App\Models\Submission::SOURCE_UPLOAD => '📁 Uploaded',
    \App\Models\Submission::SOURCE_PASTE => '✏️ Typed',
    \App\Models\Submission::SOURCE_EMAIL => '📧 Emailed in',
    default => '🌱 Memo',
} }}
