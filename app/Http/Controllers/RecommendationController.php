<?php

namespace App\Http\Controllers;

use App\Models\School;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id), 403);
        $schools = School::query()
            ->when($user->isSekolah(), fn ($q) => $q->whereKey($user->school_id))
            ->when($user->isSppg(), fn ($q) => $q->whereHas('distributions.production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
            ->with(['distributions' => fn ($q) => $q->when($user->isSppg(), fn ($d) => $d->whereHas('production', fn ($p) => $p->where('sppg_id', $user->sppg_id))), 'distributions.foodWaste'])
            ->get();

        $recommendations = [];

        foreach ($schools as $school) {
            $totalReceived = 0;
            $totalWasted = 0;

            foreach ($school->distributions as $dist) {
                if ($dist->received_portions !== null) {
                    $totalReceived += $dist->received_portions;
                }
                if ($dist->foodWaste) {
                    $totalWasted += $dist->foodWaste->wasted_portions;
                }
            }

            $wasteRate = $totalReceived > 0 ? round(($totalWasted / $totalReceived) * 100, 1) : 0;

            // Algorithm for recommended quota
            if ($wasteRate > 15) {
                // High waste: recommend reducing quota by ~80% of average waste portion
                $avgWastePerBatch = count($school->distributions) > 0 ? round($totalWasted / count($school->distributions)) : 0;
                $suggestedReduction = max(10, round($avgWastePerBatch * 0.8));
                $recommendedQuota = max(20, $school->student_quota - $suggestedReduction);
                $status = 'Tinggi';
                $actionText = "Disarankan menurunkan kuota sekitar {$suggestedReduction} porsi untuk mencegah pemborosan.";
                $badgeClass = 'bg-rose-100 text-rose-800 border-rose-200';
            } elseif ($wasteRate >= 5) {
                $recommendedQuota = $school->student_quota;
                $status = 'Sedang';
                $actionText = 'Tingkat sisa wajar. Dianjurkan evaluasi variasi rasa lauk dan edukasi gizi siswa.';
                $badgeClass = 'bg-amber-100 text-amber-800 border-amber-200';
            } else {
                $recommendedQuota = $school->student_quota;
                $status = 'Optimal';
                $actionText = 'Porsi sangat presisi dan efisien. Pertahankan alokasi porsi saat ini.';
                $badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-200';
            }

            $recommendations[] = [
                'school' => $school,
                'current_quota' => $school->student_quota,
                'total_received' => $totalReceived,
                'total_wasted' => $totalWasted,
                'waste_rate' => $wasteRate,
                'status' => $status,
                'recommended_quota' => $recommendedQuota,
                'action_text' => $actionText,
                'badge_class' => $badgeClass,
            ];
        }

        return view('recommendations.index', compact('recommendations'));
    }

    public function apply(Request $request, School $school)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'new_quota' => ['required', 'integer', 'min:1'],
        ]);

        $oldQuota = $school->student_quota;
        $school->update(['student_quota' => $validated['new_quota']]);

        return back()->with('success', "Kuota porsi siswa untuk {$school->name} berhasil diperbarui dari {$oldQuota} menjadi {$validated['new_quota']} siswa.");
    }
}
