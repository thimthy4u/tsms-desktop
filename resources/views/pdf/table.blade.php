
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>

    <style>
        /* Embed Khmer font directly into PDF */
        @font-face {
            font-family: 'KhmerOS';
            src: url("data:font/truetype;base64,{{ base64_encode(file_get_contents(public_path('fonts/KhmerOS_siemreap.ttf'))) }}")
                format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'KhmerOS', sans-serif;
            font-size: 10px;
            line-height: 1.8;
            color: #1f2933;
        }

        h2 {
            font-family: 'KhmerOS', sans-serif;
            font-size: 17px;
            font-weight: normal;
            text-align: center;
            margin: 0 0 10px;
        }

        .generated {
            font-size: 9px;
            color: #64748b;
            margin-bottom: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th,
        td {
            font-family: 'KhmerOS', sans-serif;
            border: 1px solid #c9d1d9;
            padding: 5px 6px;
            text-align: left;
            vertical-align: middle;
            font-size: 9px;
            line-height: 1.8;
            overflow-wrap: break-word;
        }

        th {
            background-color: #e8f0f2;
            font-weight: normal;
        }

        .row-number {
            width: 40px;
            text-align: center;
        }

        tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .empty {
            text-align: center;
            padding: 12px;
        }
    </style>
</head>

<body>
    <h2>{{ $title }}</h2>

    <p class="generated">
        Generated: {{ now()->format('d M Y H:i') }}
    </p>

    <table>
        <thead>
            <tr>
                <th class="row-number">#</th>

                @foreach ($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="row-number">
                        {{ $loop->iteration }}
                    </td>

                    @foreach ($row as $cell)
                        <td>{{ $cell ?? '—' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td
                        colspan="{{ count($headings) + 1 }}"
                        class="empty"
                    >
                        No records found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
