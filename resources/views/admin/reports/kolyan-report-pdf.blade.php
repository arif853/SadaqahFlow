<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>কল্যাণ রিপোর্ট - {{ $filters['year'] }}</title>
    <style>
        @page {
            margin: 12mm 8mm;
        }

        body {
            font-family: 'nikosh', sans-serif;
            font-size: 8pt;
        }

        .report-heading {
            text-align: center;
            margin-bottom: 12px;
        }

        .report-heading h2 {
            margin: 0 0 3px;
            font-size: 16pt;
        }

        .report-heading p {
            margin: 2px 0;
        }

        .report-meta {
            width: 100%;
            margin-bottom: 8px;
        }

        .report-meta td {
            border: 0;
            padding: 2px 0;
        }

        table.report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            text-align: center;
            font-size: 7pt;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #333;
            padding: 3px 2px;
            vertical-align: middle;
            overflow-wrap: break-word;
        }

        .serial-column {
            width: 3%;
        }

        .member-column {
            width: 20%;
        }

        .total-column {
            width: 7%;
        }

        .month-column {
            width: 5.75%;
        }

        .member-info {
            text-align: left;
        }

        .member-info img {
            width: 32px;
            height: 32px;
            object-fit: cover;
            vertical-align: middle;
            margin-right: 4px;
        }

        .member-details {
            display: inline-block;
            vertical-align: middle;
        }
    </style>
</head>
<body>
    <div class="report-heading">
        <p>ইয়া আল্লাহু ! &nbsp;&nbsp;&nbsp; ইয়া রাহ্‌মানু !! &nbsp;&nbsp;&nbsp; ইয়া রাহীম !!!</p>
        <h2>বসিবার স্থান দক্ষিণ কুতুবখালি</h2>
        <p>রসুলপুর, যাত্রাবাড়ী, ঢাকা ১২৩৬</p>
        <p>কল্যাণ রিপোর্ট - {{ $filters['year'] }}</p>
    </div>

    <table class="report-meta">
        <tr>
            <td>তারিখ: {{ date('d-m-Y') }}</td>
            <td style="text-align: right;">{{ $filters['search'] !== '' ? 'সদস্য: '.$filters['search'] : 'সকল সদস্য' }}</td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th class="serial-column">SL</th>
                <th class="member-column">ছবি, নাম ও কল্যাণ আইডি</th>
                <th class="total-column">কল্যাণ পরিমাণ</th>
                @foreach ($months as $monthName)
                    <th class="month-column">{{ $monthName }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="member-info">
                        @php
                            $photoPath = $row['member']->image
                                ? storage_path('app/public/' . $row['member']->image)
                                : null;
                        @endphp
                        @if ($photoPath && file_exists($photoPath))
                            <img src="{{ $photoPath }}" alt="" width="32" height="32">
                        @endif
                        <span class="member-details">
                            {{ $row['member']->name }}<br>
                            {{ $row['member']->kollan_id }}
                        </span>
                    </td>
                    <td>৳{{ number_format($row['member']->kollan_khedmot, 2) }}</td>
                    @foreach ($months as $monthNumber => $monthName)
                        <td>
                            @if ($row['monthlyAmounts'][$monthNumber] !== null)
                                {{ number_format($row['monthlyAmounts'][$monthNumber], 2) }}
                            @else
                                -
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="15">এই বছরে কোনো কল্যাণ রেকর্ড পাওয়া যায়নি</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
