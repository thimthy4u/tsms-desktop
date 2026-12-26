<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'KhmerOS';
            src: url("data:font/truetype;base64,{{ base64_encode(file_get_contents(public_path('fonts/KhmerOS_siemreap.ttf'))) }}")
                format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        @font-face {
            font-family: 'Moul';
            src: url("data:font/truetype;base64,{{ base64_encode(file_get_contents(public_path('fonts/Moul.ttf'))) }}")
                format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        body { font-family: 'KhmerOS', sans-serif; font-size: 11px; color: #1f2933; }
        h1 { font-family: 'Moul', 'KhmerOS', sans-serif; font-size: 16px; margin: 0; font-weight: normal; }
        h3 { font-family: 'KhmerOS', sans-serif; font-size: 12px; margin: 12px 0 2px; font-weight: normal; border-bottom: 1px solid #c9d1d9; }
        strong { font-weight: normal; }
        td { font-family: 'KhmerOS', sans-serif; padding: 2px 8px 2px 0; vertical-align: top; }
        p { margin: 2px 0; white-space: pre-line; }
    </style>
</head>
<body>
<h1>{{ $plan->school_name }}</h1>
<p><strong>Lesson plan: {{ $plan->title }}</strong></p>
<table>
<tr><td>Teacher</td><td>{{ $plan->teacher->user->name }}</td><td>Subject</td><td>{{ $plan->subject->name }}</td></tr>
<tr><td>Class</td><td>{{ $plan->class->name }}</td><td>Date</td><td>{{ $plan->lesson_date->format('d M Y') }}</td></tr>
<tr><td>Duration</td><td>{{ $plan->duration_minutes }} minutes</td><td></td><td></td></tr>
</table>
@foreach(['objectives'=>'Learning objectives','materials'=>'Teaching materials','teaching_activities'=>'Teaching activities','student_activities'=>'Student activities','assessment_methods'=>'Assessment methods','homework'=>'Homework','notes'=>'Additional notes'] as $k=>$label)
<h3>{{ $label }}</h3><p>{{ $plan->$k ?: '—' }}</p>
@endforeach
</body></html>
