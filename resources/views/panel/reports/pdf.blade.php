@use('App\Support\BrandPalette')
@use('App\Support\Numbers')
@php($brand = BrandPalette::shades())
@php($headerBg = BrandPalette::desaturate($brand['700'], BrandPalette::PRINT_HEADER_SATURATION))
@php($hm = fn(int $seconds) => intdiv(intdiv($seconds, 60), 60) . ':' . sprintf('%02d', intdiv($seconds, 60) % 60))
{{-- Si la salida cae en otro día se pone su fecha. Solo la hora daría una salida
     aparentemente anterior a la entrada, y un contador de días obliga a echar cuentas. --}}
@php(
    $out = function ($entry, $day) {
        $sameDay = $entry->clock_out->isSameDay($day);

        return $entry->clock_out->format($sameDay ? 'H:i' : 'd/m/Y H:i');
    }
)
@php(
    $label = function ($absence) {
        $text = __('app.absences.types.' . $absence->type);

        if ($absence->subtype) {
            $text .= ' - ' . __('app.absences.subtypes.' . $absence->subtype);
        }

        if ($absence->isPartial()) {
            $text .= ' ' . substr($absence->start_time, 0, 5) . '–' . substr($absence->end_time, 0, 5);
        }

        return $text;
    }
)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1e1e1e;
            padding: 34px 40px;
        }

        h1 {
            font-size: 15px;
            text-align: center;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 2px solid {{ $brand['600'] }};
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta {
            margin-bottom: 18px;
        }

        .meta td {
            border: 1px solid #d4d4d4;
            padding: 5px 8px;
        }

        .meta .label {
            width: 18%;
            background: {{ $brand['50'] }};
            font-weight: bold;
            font-size: 10px;
        }

        .entries th {
            background: {{ $headerBg }};
            color: #ffffff;
            padding: 6px 8px;
            font-size: 10px;
            text-align: left;
        }

        .entries th.right,
        .entries td.right {
            text-align: right;
        }

        .entries td {
            padding: 5px 8px;
        }

        .entries tr.day-end td {
            border-bottom: 1px solid #d4d4d4;
        }

        .entries .sub {
            font-size: 9px;
            color: #737373;
        }

        .entries .absence {
            font-style: italic;
            color: #525252;
        }

        .totals {
            margin-top: 14px;
            width: 60%;
            margin-left: 40%;
            page-break-inside: avoid;
        }

        .totals td {
            padding: 4px 8px;
            border-bottom: 1px solid #e5e5e5;
        }

        .totals .label {
            font-weight: bold;
        }

        .totals .value {
            text-align: right;
            font-family: 'DejaVu Sans Mono', monospace;
        }

        .positive {
            color: #15803d;
        }

        .negative {
            color: #b91c1c;
        }

        .signatures {
            margin-top: 40px;
            width: 100%;
            border-collapse: separate;
            border-spacing: 30px 0;
        }

        .signatures .space {
            width: 50%;
            height: 95px;
            border-bottom: 1px solid #a3a3a3;
        }

        .signatures .caption {
            text-align: center;
            padding-top: 6px;
            font-size: 10px;
        }

        .signatures-wrap {
            padding: 0 30px;
            page-break-inside: avoid;
        }

        .footer {
            margin-top: 24px;
            text-align: right;
            font-size: 8px;
            color: #a3a3a3;
        }

        .empty {
            padding: 14px 8px;
            color: #737373;
        }
    </style>
</head>

<body>
    @php($month = $report->monthLabel())
    <h1>{{ $month ? __('app.reports.title_month', ['month' => Str::ucfirst($month)]) : __('app.reports.report_title') }}
    </h1>

    <table class="meta">
        <tr>
            <td class="label">{{ __('app.reports.company') }}</td>
            <td>{{ $company['name'] ?: '—' }}</td>
            <td class="label">{{ __('app.reports.cif') }}</td>
            <td>{{ $company['cif'] ?: '—' }}</td>
        </tr>
        @if ($company['address'])
            <tr>
                <td class="label">{{ __('app.reports.address') }}</td>
                <td colspan="3">{{ $company['address'] }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">{{ __('app.reports.worker') }}</td>
            <td>{{ $report->worker->name }}</td>
            <td class="label">{{ __('app.reports.nif') }}</td>
            <td>{{ $report->worker->nif ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('app.reports.period') }}</td>
            <td colspan="3">{{ $report->from->format('d/m/Y') }} — {{ $report->to->format('d/m/Y') }}</td>
        </tr>
    </table>

    @php($days = $report->days())

    @if ($days === [])
        <p class="empty">{{ __('app.reports.no_entries') }}</p>
    @elseif ($detailed ?? true)
        <table class="entries">
            <thead>
                <tr>
                    <th>{{ __('app.reports.date') }}</th>
                    <th>{{ __('app.reports.clock_in') }}</th>
                    <th>{{ __('app.reports.clock_out') }}</th>
                    <th class="right">{{ __('app.reports.duration') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($days as $day)
                    @php($rows = count($day['segments']) + count($day['absences']))
                    @php($printed = false)
                    @foreach ($day['segments'] as $entry)
                        <tr class="{{ $loop->last && $day['absences'] === [] ? 'day-end' : '' }}">
                            <td>
                                @unless ($printed)
                                    {{ $day['date']->format('d/m/Y') }}@php($printed = true)
                                @endunless
                            </td>
                            <td>{{ $entry->clock_in->format('H:i') }}</td>
                            <td>{{ $out($entry, $day['date']) }}</td>
                            <td class="right">{{ $hm($entry->durationInSeconds()) }}</td>
                        </tr>
                    @endforeach

                    @foreach ($day['absences'] as $absence)
                        <tr class="{{ $loop->last ? 'day-end' : '' }}">
                            <td>
                                @unless ($printed)
                                    {{ $day['date']->format('d/m/Y') }}@php($printed = true)
                                @endunless
                            </td>
                            <td colspan="2" class="absence">{{ $label($absence) }}</td>
                            <td class="right absence">
                                {{ $absence->isPartial() ? Numbers::trim($absence->partialHours()) . ' ' . __('app.reports.hours_suffix') : '—' }}
                            </td>
                        </tr>
                    @endforeach

                    {{-- El resumen del día solo si hubo más de un turno: con uno solo
                         repetiría la cifra de la fila de arriba. --}}
                    @if (count($day['segments']) > 1)
                        <tr class="day-end">
                            <td></td>
                            <td colspan="2" class="sub">{{ __('app.reports.total_breaks') }}:
                                {{ $hm($day['breakSeconds']) }}</td>
                            <td class="right sub">{{ __('app.reports.day_total') }}: {{ $hm($day['workedSeconds']) }}
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @else
        <table class="entries">
            <thead>
                <tr>
                    <th>{{ __('app.reports.date') }}</th>
                    <th>{{ __('app.reports.clock_in') }}</th>
                    <th>{{ __('app.reports.clock_out') }}</th>
                    <th class="right">{{ __('app.reports.breaks') }}</th>
                    <th class="right">{{ __('app.reports.duration') }}</th>
                </tr>
            </thead>
            <tbody>
                {{-- Las ausencias también salen aquí: sin ellas, el descuento de los
                     totales sería una cifra sin explicar. --}}
                @foreach ($days as $day)
                    @php($printed = false)
                    @if ($day['segments']->isNotEmpty())
                        <tr>
                            <td>{{ $day['date']->format('d/m/Y') }}@php($printed = true)</td>
                            <td>{{ $day['segments']->first()->clock_in->format('H:i') }}</td>
                            <td>{{ $out($day['segments']->last(), $day['date']) }}</td>
                            <td class="right">{{ $hm($day['breakSeconds']) }}</td>
                            <td class="right">{{ $hm($day['workedSeconds']) }}</td>
                        </tr>
                    @endif

                    @foreach ($day['absences'] as $absence)
                        <tr>
                            <td>
                                @unless ($printed)
                                    {{ $day['date']->format('d/m/Y') }}@php($printed = true)
                                @endunless
                            </td>
                            <td colspan="3" class="absence">{{ $label($absence) }}</td>
                            <td class="right absence">
                                {{ $absence->isPartial() ? Numbers::trim($absence->partialHours()) . ' ' . __('app.reports.hours_suffix') : '—' }}
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Las ausencias se desglosan en vez de rebajar el contrato en silencio: el
         documento se firma, así que la cifra rotulada «horas de contrato» tiene que
         ser la del contrato, y lo que se descuenta debe poder auditarse. --}}
    @php($raw = $report->rawExpectedHours())
    @php($deducted = $raw === null ? 0.0 : round($raw - $report->expectedHours, 2))

    <table class="totals">
        <tr>
            <td class="label">{{ __('app.reports.total_worked') }}</td>
            <td class="value">{{ $report->workedFormatted() }} ({{ Numbers::format($report->workedHours()) }}
                {{ __('app.reports.hours_suffix') }})</td>
        </tr>
        <tr>
            <td class="label">{{ __('app.reports.total_breaks') }}</td>
            <td class="value">{{ $report->breakFormatted() }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('app.reports.expected_hours') }}</td>
            <td class="value">
                {{ $raw !== null ? Numbers::format($raw) . ' ' . __('app.reports.hours_suffix') : __('app.reports.no_contract') }}
            </td>
        </tr>
        @if ($deducted > 0)
            <tr>
                <td class="label">{{ __('app.reports.absences_deducted') }}</td>
                <td class="value">− {{ Numbers::format($deducted) }} {{ __('app.reports.hours_suffix') }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('app.reports.required_hours') }}</td>
                <td class="value">{{ Numbers::format($report->expectedHours) }} {{ __('app.reports.hours_suffix') }}
                </td>
            </tr>
        @endif
        @if ($report->differenceHours() !== null)
            @php($diff = $report->differenceHours())
            <tr>
                <td class="label">{{ $diff >= 0 ? __('app.reports.overtime') : __('app.reports.deficit') }}</td>
                <td class="value {{ $diff >= 0 ? 'positive' : 'negative' }}">
                    {{ $diff >= 0 ? '+' : '' }}{{ Numbers::format($diff) }} {{ __('app.reports.hours_suffix') }}
                </td>
            </tr>
        @endif
    </table>

    {{-- Los avisos de cumplimiento (tope semanal, horas extra anuales, turnos abiertos,
         conflictos con ausencias) son de uso interno y solo se muestran en la
         previsualización del panel: el PDF es el documento oficial que se firma. --}}

    {{-- Solo se firma el detallado, que es el registro de jornada. El resumido es un
         documento de gestión. --}}
    @if ($detailed ?? true)
        <div class="signatures-wrap">
            <table class="signatures">
                {{-- El hueco para firmar es la altura de esta fila, no un margen: al saltar
                     de página dompdf descarta los márgenes superiores. --}}
                <tr>
                    <td class="space"></td>
                    <td class="space"></td>
                </tr>
                <tr>
                    <td class="caption">{{ __('app.reports.worker_signature') }}</td>
                    <td class="caption">{{ __('app.reports.company_signature') }}</td>
                </tr>
            </table>
        </div>
    @endif

    <p class="footer">{{ __('app.reports.generated_at', ['date' => now()->format('d/m/Y H:i')]) }}</p>
</body>

</html>
