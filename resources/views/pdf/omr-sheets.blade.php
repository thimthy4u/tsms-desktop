@php
    $fontKhmerOS = base64_encode(file_get_contents(public_path('fonts/KhmerOS_siemreap.ttf')));
    $fontMoul = base64_encode(file_get_contents(public_path('fonts/Moul.ttf')));
    $emblem = base64_encode(file_get_contents(public_path('assets/moeys-emblem.png')));
    $ornament = base64_encode(file_get_contents(public_path('assets/khmer-ornament.png')));
@endphp
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'KhmerOSK';
            src: url("data:font/truetype;base64,{{ $fontKhmerOS }}") format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        @font-face {
            font-family: 'MoulK';
            src: url("data:font/truetype;base64,{{ $fontMoul }}") format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        @page { size: A4 portrait; margin: 0; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body { font-family: 'KhmerOSK', sans-serif; color: #111; }

        .sheet { position: relative; width: 210mm; height: 296mm; page-break-after: always; overflow: hidden; }
        .sheet.last { page-break-after: auto; }
        .abs { position: absolute; }

        .frame-h { background: #222; }
        .frame-v { background: #222; }

        .emblem { left: 95.2mm; top: 12.0mm; width: 19.5mm; height: 11.0mm; }
        .school { left: 14mm; top: 23.8mm; width: 182mm; text-align: center; font-family: 'MoulK', 'KhmerOSK', sans-serif; font-size: 13pt; font-weight: 400; }
        .exam-title { left: 14mm; top: 33.0mm; width: 182mm; text-align: center; font-size: 11pt; font-weight: 400; }
        .meta { left: 14mm; top: 39.5mm; width: 182mm; text-align: center; font-size: 8.5pt; color: #333; }
        .ornament { left: 65mm; top: 44.2mm; width: 80mm; height: 9.23mm; }

        .student-name { left: 22mm; top: 55.8mm; width: 118mm; font-size: 13.5pt; font-weight: 400; }
        .student-meta { left: 22mm; top: 65.2mm; width: 118mm; font-size: 9pt; color: #222; }
        .instructions { left: 22mm; top: 71.6mm; width: 116mm; font-size: 7pt; color: #444; line-height: 1.4; }

        .code-title { left: 146mm; top: 51.6mm; width: 43mm; font-size: 6.5pt; color: #333; line-height: 1.2; }
        .code-box { left: {{ $layout['code_box']['left'] }}mm; top: {{ $layout['code_box']['top'] }}mm; width: {{ $layout['code_box']['width'] }}mm; height: {{ $layout['code_box']['height'] }}mm; border: 0.25mm solid #444; }

        .bubble { border: 0.3mm solid #222; border-radius: 50%; color: #111; }
        .option-bubble { width: 2.8mm; height: 2.8mm; }
        .code-bubble { width: 2.1mm; height: 2.1mm; border-width: 0.25mm; }
        .code-bubble.filled { background: #111; }

        .code-row-label { left: 149.5mm; width: 4.6mm; text-align: right; font-family: Helvetica, Arial, sans-serif; font-size: 6pt; line-height: 2.6mm; height: 2.6mm; }
        .code-col-label { width: 5mm; text-align: center; font-family: Helvetica, Arial, sans-serif; font-size: 6pt; line-height: 2.6mm; height: 2.6mm; }
        .q-number { width: 5mm; text-align: right; font-family: Helvetica, Arial, sans-serif; font-size: 8pt; line-height: 3.4mm; height: 3.4mm; }
        .option-label { width: 3.4mm; text-align: center; font-family: Helvetica, Arial, sans-serif; font-size: 6pt; line-height: 2.4mm; height: 2.4mm; color: #333; }

        .sep { background: #555; height: 0.25mm; }
        .footer { left: 15mm; top: 280.8mm; width: 180mm; text-align: center; font-family: Helvetica, Arial, sans-serif; font-size: 7pt; color: #555; }
    </style>
</head>
<body>
@foreach($pages as $page)
<div class="sheet {{ $loop->last ? 'last' : '' }}">
    @foreach($layout['frame'] as $line)
        <div class="abs {{ $line['width'] < $line['height'] ? 'frame-v' : 'frame-h' }}" style="left: {{ $line['left'] }}mm; top: {{ $line['top'] }}mm; width: {{ $line['width'] }}mm; height: {{ $line['height'] }}mm;"></div>
    @endforeach

    <img class="abs emblem" src="data:image/png;base64,{{ $emblem }}" alt="">

    <div class="abs school">{{ $school }}</div>
    <div class="abs exam-title">{{ $title }}</div>
    <div class="abs meta">{{ $meta }}</div>

    <img class="abs ornament" src="data:image/png;base64,{{ $ornament }}" alt="">

    <div class="abs student-name">{{ $page['student_name'] }}</div>
    <div class="abs student-meta">{{ $page['student_meta'] }}</div>
    <div class="abs instructions">{{ $instructions }}</div>

    <div class="abs code-title">កូដសិស្ស · បានសម្គាល់រួច</div>
    <div class="abs code-box"></div>

    @foreach($layout['code_rows'] as $row)
        <div class="abs code-row-label" style="top: {{ $row['top'] }}mm;">{{ $row['digit'] }}</div>
    @endforeach

    @foreach($layout['code_columns'] as $columnIndex => $column)
        <div class="abs code-col-label" style="left: {{ $column['label_left'] }}mm; top: {{ $column['label_top'] }}mm;">{{ $column['label'] }}</div>
        @foreach($column['bubbles'] as $bubble)
            <div class="abs bubble code-bubble {{ ($page['code_digits'][$columnIndex] ?? '') === (string) $bubble['digit'] ? 'filled' : '' }}" style="left: {{ $bubble['left'] }}mm; top: {{ $bubble['top'] }}mm;"></div>
        @endforeach
    @endforeach

    <div class="abs sep" style="left: {{ $layout['separator']['left'] }}mm; top: {{ $layout['separator']['top'] }}mm; width: {{ $layout['separator']['width'] }}mm;"></div>

    @foreach($layout['option_labels'] as $label)
        <div class="abs option-label" style="left: {{ $label['left'] }}mm; top: {{ $label['top'] }}mm;">{{ $label['letter'] }}</div>
    @endforeach

    @foreach($layout['questions'] as $question)
        <div class="abs q-number" style="left: {{ $question['number_left'] }}mm; top: {{ $question['number_top'] }}mm;">{{ $question['number'] }}</div>
        @foreach($question['bubbles'] as $bubble)
            <div class="abs bubble option-bubble" style="left: {{ $bubble['left'] }}mm; top: {{ $bubble['top'] }}mm;"></div>
        @endforeach
    @endforeach

    <div class="abs footer">{{ $page['footer'] }}</div>
</div>
@endforeach
<script>
    window.addEventListener('load', async () => {
        await document.fonts.ready;
        window.print();
    });
</script>
</body>
</html>
