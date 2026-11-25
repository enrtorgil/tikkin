<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\WorkerReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

class ReportController extends Controller
{
    /**
     * Filtros + previsualización del extracto antes de generar el PDF.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'worker_id' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : now()->startOfMonth();
        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : now();

        $workers = $this->workers($from, $to);

        $selected = isset($validated['worker_id'])
            ? $workers->where('id', (int) $validated['worker_id'])->values()
            : $workers;

        // Aviso del tope anual de horas extra: solo para un trabajador concreto
        // (evita N consultas de rango anual en la previsualización de "todos").
        $annualOvertime = (isset($validated['worker_id']) && $selected->isNotEmpty())
            ? WorkerReport::annualOvertime($selected->first(), $to)
            : null;

        return view('panel.reports.index', [
            'workers' => $workers,
            'workerId' => $validated['worker_id'] ?? null,
            'from' => $from,
            'to' => $to,
            'reports' => $selected->map(fn (User $worker) => new WorkerReport($worker, $from, $to)),
            'annualOvertime' => $annualOvertime,
        ]);
    }

    /**
     * PDF individual de un trabajador.
     *
     * El detallado es el documento del registro de jornada: lleva cada entrada y
     * salida reales, las pausas y las ausencias. El resumido agrega por día y sirve
     * de vistazo, pero no contiene los horarios de cada tramo.
     */
    public function pdf(Request $request, User $user): Response
    {
        [$from, $to] = $this->period($request);

        $detailed = $request->query('variant') !== 'simple';
        $report = new WorkerReport($user, $from, $to);

        return Pdf::loadView('panel.reports.pdf', [
            'report' => $report,
            'company' => $this->company(),
            'detailed' => $detailed,
        ])->download($this->fileName($report, $detailed));
    }

    /**
     * ZIP con un PDF por cada trabajador del período.
     */
    public function zip(Request $request): Response
    {
        [$from, $to] = $this->period($request);

        $detailed = $request->query('variant') !== 'simple';

        $zipPath = tempnam(sys_get_temp_dir(), 'informes');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);

        $company = $this->company();

        foreach ($this->workers($from, $to) as $worker) {
            $report = new WorkerReport($worker, $from, $to);

            $zip->addFromString($this->fileName($report, $detailed), Pdf::loadView('panel.reports.pdf', [
                'report' => $report,
                'company' => $company,
                'detailed' => $detailed,
            ])->output());
        }

        $zip->close();

        $name = sprintf(
            '%s_%s_%s%s.zip',
            __('app.reports.zip_name'),
            $from->format('Y-m-d'),
            $to->format('Y-m-d'),
            $detailed ? '' : '_'.str(__('app.reports.simple_suffix'))->slug('_'),
        );

        return response()->download($zipPath, $name)->deleteFileAfterSend();
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        return [Carbon::parse($validated['from']), Carbon::parse($validated['to'])];
    }

    /**
     * Los de baja siguen entrando si trabajaron en el período: su registro de jornada
     * hay que poder emitirlo aunque ya no estén en plantilla (art. 34.9 ET, 4 años).
     *
     * @return Collection<int, User>
     */
    private function workers(Carbon $from, Carbon $to)
    {
        return User::query()
            ->where('role', User::ROLE_USER)
            ->where(fn ($query) => $query
                ->where('active', true)
                ->orWhereHas('timeEntries', fn ($entries) => $entries
                    ->whereBetween('clock_in', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])))
            ->orderBy('name')
            ->get();
    }

    /** @return array<string, ?string> */
    private function company(): array
    {
        return [
            'name' => Setting::get('company_name'),
            'cif' => Setting::get('company_cif'),
            'address' => Setting::get('company_address'),
        ];
    }

    private function fileName(WorkerReport $report, bool $detailed = true): string
    {
        $slug = str($report->worker->name)->slug('_');

        return sprintf(
            '%s_%s_%s_%s%s.pdf',
            __('app.reports.file_prefix'),
            $slug,
            $report->from->format('Y-m-d'),
            $report->to->format('Y-m-d'),
            $detailed ? '' : '_'.str(__('app.reports.simple_suffix'))->slug('_'),
        );
    }
}
