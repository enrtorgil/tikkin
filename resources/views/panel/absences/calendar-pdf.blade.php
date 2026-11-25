@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('app.absences.calendar_title') }} - {{ $worker->name }} ({{ $year }})</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #1f2937; margin: 0; padding: 0; text-align: center; }
        h1 { font-size: 15px; margin: 0 0 2px 0; }
        .subtitle { color: #6b7280; margin: 0 0 14px 0; }
        .grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .grid > tbody > tr > td { width: 25%; vertical-align: top; padding: 6px; }
        .month-title { background: #374151; color: #fff; padding: 4px; font-weight: bold; text-align: center; border-radius: 3px 3px 0 0; }
        table.month { width: 100%; border-collapse: collapse; }
        table.month th, table.month td { border: 1px solid #e5e7eb; padding: 3px; text-align: center; }
        table.month th { background: #f3f4f6; font-weight: bold; }
        table.month td.out { background: #fafafa; color: #d1d5db; }
        .legend { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .legend-swatch { width: 25%; height: 14px; border: 1px solid #ddd; }
        .legend-label { width: 25%; text-align: center; padding: 4px; border-left: 1px solid #ddd; border-right: 1px solid #ddd; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>
    <h1>{{ __('app.absences.calendar_title') }}</h1>
    <p class="subtitle">{{ $worker->name }} - {{ $year }}</p>

    @php($weekStart = \Illuminate\Support\Carbon::create($year, 1, 1)->startOfWeek(\Carbon\Carbon::MONDAY))
    <table class="grid">
        @for ($row = 0; $row < 3; $row++)
            <tr>
                @for ($col = 0; $col < 4; $col++)
                    @php($month = $row * 4 + $col + 1)
                    @php($first = \Illuminate\Support\Carbon::create($year, $month, 1))
                    @php($last = $first->copy()->endOfMonth())
                    @php($cursor = $first->copy()->startOfWeek(\Carbon\Carbon::MONDAY))
                    <td>
                        <div class="month-title">{{ ucfirst($first->locale($locale)->isoFormat('MMMM')) }}</div>
                        <table class="month">
                            <thead>
                                <tr>
                                    @for ($d = 0; $d < 7; $d++)
                                        <th>{{ ucfirst($weekStart->copy()->addDays($d)->locale($locale)->isoFormat('dd')) }}</th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @while ($cursor <= $last)
                                    <tr>
                                        @for ($d = 0; $d < 7; $d++)
                                            @if ($cursor->month === $first->month)
                                                @php($key = $dayKeys[$cursor->format('Y-m-d')] ?? null)
                                                <td @if ($key) class="day-mark" style="background: {{ $colors[$key] }};" @endif>{{ $cursor->day }}</td>
                                            @else
                                                <td class="out">{{ $cursor->day }}</td>
                                            @endif
                                            @php($cursor->addDay())
                                        @endfor
                                    </tr>
                                @endwhile
                            </tbody>
                        </table>
                    </td>
                @endfor
            </tr>
        @endfor
    </table>

    <table class="legend">
        <tr>
            @foreach (['personal', 'company', 'regional', 'national'] as $key)
                <td class="legend-swatch" style="background: {{ $colors[$key] }};"></td>
            @endforeach
        </tr>
        <tr>
            @foreach (['personal', 'company', 'regional', 'national'] as $key)
                <td class="legend-label">{{ __('app.absences.subtypes.'.$key) }}</td>
            @endforeach
        </tr>
    </table>
</body>
</html>
