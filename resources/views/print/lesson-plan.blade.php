
@php
    $K = \App\Support\Khmer::class;
    $H = \App\Support\Html::class;

    $embed = request()->boolean('embed');

    $steps = collect($plan->steps ?? [])->values();

    $subject = $plan->subject->name_km
        ?: $plan->subject->name;

    $teacher = $plan->teacher->user->name;

    $hasObjectives =
        filled($plan->objective_knowledge) ||
        filled($plan->objective_skills) ||
        filled($plan->objective_attitude);
@endphp

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">

    <title>{{ $plan->title }}</title>

    <style>
        @font-face {
            font-family: 'Khmer OS Siemreap';
            src: url('/fonts/KhmerOS_siemreap.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'Moul';
            src: url('/fonts/Moul.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'Noto Sans Khmer';
            src: url('/fonts/NotoSansKhmer-Regular.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'Noto Sans Khmer';
            src: url('/fonts/NotoSansKhmer-Bold.ttf') format('truetype');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        @counter-style khmer {
            system: numeric;
            symbols: '០' '១' '២' '៣' '៤'
                     '៥' '៦' '៧' '៨' '៩';
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family:
                'Khmer OS Siemreap',
                'Noto Sans Khmer',
                Arial,
                sans-serif;

            font-size: 15px;
            line-height: 1.65;
            color: #111;
            margin: 0;
            padding: {{ $embed ? '12px' : '20px' }};
        }

        .toolbar {
            max-width: 1100px;
            margin: 0 auto 16px;
            text-align: right;
        }

        .toolbar button {
            padding: 10px 20px;
            font-size: 15px;
            font-family: inherit;
            cursor: pointer;
            color: white;
            background: #0f6b6e;
            border: none;
            border-radius: 6px;
        }

        .sheet {
            max-width: 1100px;
            margin: 0 auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td,
        th {
            border: 1px solid #7f7f7f;
            padding: 5px 8px;
            vertical-align: top;
            text-align: left;
            font-weight: 400;
            overflow-wrap: break-word;
        }

        .title {
            background: #9fc5e8;
            text-align: center;
            font-family:
                'Moul',
                'Khmer OS Siemreap',
                serif;
            font-size: 28px;
            font-weight: 400;
            padding: 8px;
            line-height: 1.5;
        }

        .meta td {
            padding: 3px 8px;
            line-height: 1.6;
        }

        .meta td.r {
            text-align: right;
        }

        .box {
            border: 1px solid #7f7f7f;
            border-top: 0;
            padding: 8px 12px 14px;
        }

        h3 {
            font-size: 17px;
            font-weight: 700;
            margin: 10px 0 4px;
        }

        .blue {
            color: #4472c4;
            font-weight: 700;
            margin: 6px 0 6px 12px;
        }

        .sub {
            margin: 0 0 4px 12px;
        }

        .mats {
            margin-left: 12px;
        }

        .mats p {
            margin: 2px 0;
        }

        /* Lesson procedure table */

        table.proc {
            margin-top: 12px;
            table-layout: fixed;
        }

        .band,
        .head th {
            background: #9fc5e8;
            font-weight: 700;
        }

        .band {
            font-size: 17px;
        }

        .head th {
            text-align: center;
            font-size: 16px;
        }

        td.step {
            text-align: center;
            width: 9%;
        }

        td.hl {
            background: #9fc5e8;
        }

        td.stu {
            text-align: left;
            vertical-align: top;
        }

        .h {
            font-weight: 700;
            margin-bottom: 5px;
        }

        /* Rich-text content */

        .rich {
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .rich p {
            margin: 0 0 4px;
        }

        .rich ul,
        .rich ol {
            margin: 4px 0;
            padding-left: 24px;
        }

        .rich li {
            margin-bottom: 2px;
        }

        td .rich ul {
            list-style-type: '– ';
            padding-left: 16px;
        }

        td .rich ol {
            padding-left: 20px;
        }

        .rich table {
            width: 100%;
            margin: 6px 0;
            border-collapse: collapse;
        }

        .rich table td,
        .rich table th {
            border: 1px solid #999;
            padding: 4px 6px;
        }

        .obj .rich,
        .obj .rich > p:first-child {
            display: inline;
        }

        /* Dynamic lesson sections */

        .lesson-sections {
            margin-top: 6px;
        }

        .lesson-section {
            margin: 8px 0;
        }

        .section-title {
            font-weight: 700;
            font-size: 15px;
            margin-bottom: 3px;
            line-height: 1.65;
        }

        .section-content {
            padding-left: 12px;
        }

        .section-content p {
            margin: 2px 0 4px;
        }

        .section-content ul,
        .section-content ol {
            margin: 3px 0;
            padding-left: 18px;
        }

        .section-content li {
            margin-bottom: 3px;
        }

        .section-content ul {
            list-style-type: '– ';
        }

        /* A4 landscape printing */

        @page {
            size: A4 landscape;
            margin: 12mm 14mm 16mm;

            @bottom-left {
                content: {!! json_encode(
                    'បង្រៀនដោយលោកគ្រូ '.$teacher,
                    JSON_UNESCAPED_UNICODE
                ) !!};

                font-size: 12px;

                font-family:
                    'Khmer OS Siemreap',
                    'Noto Sans Khmer',
                    sans-serif;
            }

            @bottom-right {
                content:
                    'ទំព័រ '
                    counter(page, khmer)
                    ' នៃ '
                    counter(pages, khmer);

                font-size: 12px;

                font-family:
                    'Khmer OS Siemreap',
                    'Noto Sans Khmer',
                    sans-serif;
            }
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
            }

            .sheet {
                max-width: none;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            table.proc {
                break-before: auto;
                page-break-before: auto;
            }

            thead {
                display: table-header-group;
            }

            table.proc tbody tr {
                break-inside: auto;
                page-break-inside: auto;
            }

            h3,
            .section-title,
            .h {
                break-after: avoid;
                page-break-after: avoid;
            }

            .rich p {
                orphans: 2;
                widows: 2;
            }
        }
    </style>
</head>

<body>

@unless ($embed)
    <div class="toolbar no-print">
        <button onclick="window.print()">
            បោះពុម្ព / រក្សាទុកជា PDF
        </button>
    </div>
@endunless

<div class="sheet">

    {{-- General information --}}

    <table class="meta">

        <tr>
            <th colspan="4" class="title">
                កិច្ចតែងការបង្រៀន
            </th>
        </tr>

        <tr>
            <td style="width:12%">
                ឈ្មោះ៖
            </td>

            <td style="width:38%">
                {{ $teacher }}
            </td>

            <td style="width:18%">
                កាលបរិច្ឆេទ
            </td>

            <td class="r">
                {{ $K::date($plan->lesson_date) }}
            </td>
        </tr>

        <tr>
            <td>មុខវិជ្ជា</td>

            <td>{{ $subject }}</td>

            <td>រយៈពេលបង្ហាញ</td>

            <td class="r">
                {{ $K::digits($plan->presentation_minutes) }}
                នាទី
            </td>
        </tr>

        <tr>
            <td>កម្រិត</td>

            <td>{{ $plan->class->name }}</td>

            <td>រយៈពេលអនុវត្ត</td>

            <td class="r">
                {{ $K::digits($plan->practice_minutes) }}
                នាទី
            </td>
        </tr>

    </table>

    <div class="box">

        {{-- 1. Lesson title --}}

        <h3>១-ចំណងជើងមេរៀន៖</h3>

        @if (filled($plan->chapter_title))
            <div class="blue">
                {{ $plan->chapter_title }}
            </div>
        @endif

        <div class="blue">
            {{ $plan->title }}
        </div>

        {!! $K::rich(
            $H::clean($plan->content_outline) ?? '',
            true
        ) !!}

        {{-- 2. Objectives --}}

        <h3>២-វត្ថុបំណង៖</h3>

        @if ($hasObjectives)

            @if (filled($plan->objective_knowledge))
                <div class="sub obj">
                    ២.១.វិជ្ជាសម្បទា៖

                    {!! $K::rich(
                        $H::clean(
                            $plan->objective_knowledge
                        ) ?? ''
                    ) !!}
                </div>
            @endif

            @if (filled($plan->objective_skills))
                <div class="sub obj">
                    ២.២.បំណិនសម្បទា៖

                    {!! $K::rich(
                        $H::clean(
                            $plan->objective_skills
                        ) ?? ''
                    ) !!}
                </div>
            @endif

            @if (filled($plan->objective_attitude))
                <div class="sub obj">
                    ២.៣.ចរិយាសម្បទា៖

                    {!! $K::rich(
                        $H::clean(
                            $plan->objective_attitude
                        ) ?? ''
                    ) !!}
                </div>
            @endif

        @elseif (filled($plan->objectives))

            <div class="sub">
                {!! $K::rich(
                    $H::clean($plan->objectives) ?? ''
                ) !!}
            </div>

        @endif

        {{-- 3. Teaching methods --}}

        @if (filled($plan->teaching_methods))

            <h3>៣-វិធីសាស្ត្របង្រៀន៖</h3>

            {!! $K::rich(
                $H::clean($plan->teaching_methods) ?? '',
                true
            ) !!}

        @endif

        {{-- 4. Teaching materials --}}

        @if (filled($plan->materials))

            <h3>៤-សម្ភារឧបទេស៖</h3>

            <div class="mats rich">
                {!! $K::rich(
                    $H::clean($plan->materials) ?? '',
                    true
                ) !!}
            </div>

        @endif

    </div>

    {{-- 5. Lesson procedure --}}

    @if ($steps->isNotEmpty())

        <table class="proc">

            <colgroup>
                <col style="width:9%">
                <col style="width:30%">
                <col style="width:43%">
                <col style="width:18%">
            </colgroup>

            <thead>

                <tr>
                    <th colspan="4" class="band">
                        ៥-ដំណើរការមេរៀន៖
                    </th>
                </tr>

                <tr class="head">
                    <th>ជំហាន</th>
                    <th>សកម្មភាពគ្រូ</th>
                    <th>ខ្លឹមសារមេរៀន</th>
                    <th>សកម្មភាពសិស្ស</th>
                </tr>

            </thead>

            <tbody>

                @foreach ($steps as $i => $s)

                    @php
                        $heading =
                            $K::digits($i + 1)
                            .'-'.
                            ($s['heading'] ?? '');

                        $minutes = $K::digits(
                            sprintf(
                                '%02d',
                                (int) ($s['minutes'] ?? 0)
                            )
                        );

                        $sections = collect(
                            $s['content_sections'] ?? []
                        )->values();
                    @endphp

                    <tr>

                        {{-- Step number --}}

                        <td class="step {{ !empty($s['highlight']) ? 'hl' : '' }}">

                            ទី{{ $K::digits($i + 1) }}

                            <br>

                            ({{ $minutes }} នាទី)

                        </td>

                        {{-- Teacher activity --}}

                        <td>

                            <div class="h">
                                {{ $heading }}
                            </div>

                            {!! $K::rich(
                                $H::clean(
                                    $s['teacher_activity'] ?? null
                                ) ?? ''
                            ) !!}

                        </td>

                        {{-- Lesson content --}}

                        <td>

                            <div class="h">
                                {{ $heading }}
                            </div>

                            {{-- Original/general content --}}

                            @if (filled($s['content'] ?? null))

                                {!! $K::rich(
                                    $H::clean(
                                        $s['content']
                                    ) ?? ''
                                ) !!}

                            @endif

                            {{-- Dynamic lesson sections --}}

                            @if ($sections->isNotEmpty())

                                <div class="lesson-sections">

                                    @foreach ($sections as $index => $section)

                                        <div class="lesson-section">

                                            <div class="section-title">

                                                ផ្នែកទី{{ $K::digits($index + 1) }}៖
                                                {{ $section['title'] ?? '' }}

                                            </div>

                                            <div class="section-content rich">

                                                {!! $K::rich(
                                                    $H::clean(
                                                        $section['content'] ?? null
                                                    ) ?? ''
                                                ) !!}

                                            </div>

                                        </div>

                                    @endforeach

                                </div>

                            @endif

                        </td>

                        {{-- Student activity --}}

                        <td class="stu">

                            {!! $K::rich(
                                $H::clean(
                                    $s['student_activity'] ?? null
                                ) ?? ''
                            ) !!}

                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    @endif

</div>

@unless ($embed)

    <script>
        document.fonts.ready.then(function () {
            setTimeout(function () {
                window.print();
            }, 400);
        });
    </script>

@endunless

</body>
</html>
