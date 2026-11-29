<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnalysisLog;
use App\Models\ConfigChange;
use App\Models\DeletionLog;
use App\Models\Setting;
use App\Services\ModelScorer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(ModelScorer $model)
    {
        $today = Carbon::today();
        $todayLogs = AnalysisLog::where('created_at', '>=', $today);
        $countToday = (clone $todayLogs)->count();
        // Bandingkan dengan kemarin pada jam yang sama, agar adil
        $countYesterday = AnalysisLog::whereBetween('created_at', [$today->copy()->subDay(), now()->subDay()])->count();
        $highToday = (clone $todayLogs)->where('level', 'TINGGI')->count();

        // Sebaran tingkat per hari, 7 hari
        $days = [];
        $names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        for ($d = 6; $d >= 0; $d--) {
            $start = $today->copy()->subDays($d);
            $counts = AnalysisLog::whereBetween('created_at', [$start, $start->copy()->endOfDay()])
                ->selectRaw('level, count(*) as n')->groupBy('level')->pluck('n', 'level');
            $days[] = [
                'label' => $names[$start->dayOfWeek],
                'date' => $start->format('d/m'),
                'RENDAH' => (int) ($counts['RENDAH'] ?? 0),
                'SEDANG' => (int) ($counts['SEDANG'] ?? 0),
                'TINGGI' => (int) ($counts['TINGGI'] ?? 0),
            ];
        }
        $maxDay = max(1, ...array_map(fn ($d) => $d['RENDAH'] + $d['SEDANG'] + $d['TINGGI'], $days));

        // Indikator paling sering muncul (dari pesan SEDANG/TINGGI, 7 hari)
        $risky = AnalysisLog::where('created_at', '>=', $today->copy()->subDays(6))->where('level', '!=', 'RENDAH')->pluck('indicators');
        $indicatorCounts = array_fill_keys(array_keys(config('sewa.rules')), 0);
        foreach ($risky as $list) {
            foreach ((array) $list as $k) {
                if (isset($indicatorCounts[$k])) {
                    $indicatorCounts[$k]++;
                }
            }
        }
        arsort($indicatorCounts);
        $riskyTotal = max(1, $risky->count());

        // Pengguna terhapus per hari
        $deletions = [];
        for ($d = 6; $d >= 0; $d--) {
            $start = $today->copy()->subDays($d);
            $deletions[] = ['label' => $names[$start->dayOfWeek].' '.$start->format('d/m'),
                'n' => DeletionLog::whereBetween('deleted_at', [$start, $start->copy()->endOfDay()])->count()];
        }

        $metrics = is_file(config('sewa.metrics_path')) ? json_decode(file_get_contents(config('sewa.metrics_path')), true) : null;

        return view('admin.dashboard', [
            'stats' => [
                'count' => $countToday,
                'change' => $countYesterday ? round(($countToday - $countYesterday) / $countYesterday * 100) : null,
                'highPct' => $countToday ? round($highToday / $countToday * 100) : 0,
                'high' => $highToday,
                'avgSec' => round(((clone $todayLogs)->avg('response_ms') ?? 0) / 1000, 1),
                'deleteToday' => DeletionLog::where('deleted_at', '>=', $today)->count(),
            ],
            'days' => $days,
            'maxDay' => $maxDay,
            'indicators' => $indicatorCounts,
            'riskyTotal' => $riskyTotal,
            'rules' => config('sewa.rules'),
            'settings' => Setting::current(),
            'changes' => ConfigChange::latest()->limit(5)->get(),
            'logs' => AnalysisLog::latest()->limit(8)->get(),
            'deletions' => $deletions,
            'metrics' => $metrics,
            'modelAvailable' => $model->available(),
            'modelMeta' => $model->meta(),
        ]);
    }

    public function saveConfig(Request $request)
    {
        $data = $request->validate([
            'threshold_sedang' => 'required|numeric|min:0.05|max:0.95',
            'threshold_tinggi' => 'required|numeric|min:0.10|max:1|gt:threshold_sedang',
            'model_weight' => 'required|numeric|min:0|max:1',
        ], [
            'threshold_tinggi.gt' => 'Batas TINGGI harus lebih besar dari batas SEDANG.',
        ]);
        $data['use_model'] = $request->boolean('use_model');

        $old = Setting::current();
        $user = $request->user()->name;
        foreach ($data as $key => $value) {
            $value = is_bool($value) ? $value : round((float) $value, 2);
            if ($old[$key] != $value) {
                ConfigChange::create([
                    'user_name' => $user,
                    'setting' => $key,
                    'old_value' => self::fmt($old[$key]),
                    'new_value' => self::fmt($value),
                ]);
                Setting::put($key, $value);
            }
        }

        return redirect()->to(route('admin.dashboard').'#aturan')->with('status', 'Konfigurasi tersimpan.');
    }

    public static function fmt($v): string
    {
        return is_bool($v) ? ($v ? 'aktif' : 'nonaktif') : number_format((float) $v, 2, ',', '');
    }
}
