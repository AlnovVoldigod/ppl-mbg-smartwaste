<?php

namespace App\Http\Controllers;

use App\Models\Distribution;
use App\Models\FoodWaste;
use App\Models\Production;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class FoodWasteController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        $query = FoodWaste::with(['recordedByUser', 'production.menu', 'production.sppg', 'distribution.school', 'distribution.production.menu']);

        if ($user->isSppg() && $user->sppg_id) {
            $query->where(function ($q) use ($user) {
                $q->whereHas('production', function ($p) use ($user) {
                    $p->where('sppg_id', $user->sppg_id);
                })->orWhereHas('distribution.production', function ($dp) use ($user) {
                    $dp->where('sppg_id', $user->sppg_id);
                });
            });
        } elseif ($user->isSekolah() && $user->school_id) {
            $query->whereHas('distribution', function ($d) use ($user) {
                $d->where('school_id', $user->school_id);
            });
        }

        if ($request->filled('source_type')) {
            $query->where('source_type', $request->source_type);
        }

        if ($request->filled('cause_category')) {
            $query->where('cause_category', $request->cause_category);
        }

        if ($request->filled('date')) {
            $query->whereDate('waste_date', $request->date);
        }

        if ($request->boolean('high_waste')) {
            $query->where(function ($q) {
                $q->where(function ($sppgQ) {
                    $sppgQ->where('source_type', 'sppg')
                          ->whereHas('production', fn ($p) => $p->whereRaw('food_wastes.wasted_portions > (productions.actual_portions * 0.05)'));
                })->orWhere(function ($schQ) {
                    $schQ->where('source_type', 'school')
                         ->whereHas('distribution', fn ($d) => $d->whereRaw('food_wastes.wasted_portions > (distributions.sent_portions * 0.05)'));
                });
            });
        }

        $allowedSorts = ['waste_date', 'wasted_portions', 'wasted_weight_kg'];
        $sort = in_array($request->query('sort'), $allowedSorts, true) ? $request->query('sort') : 'waste_date';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $foodWastes = $query->orderBy($sort, $direction)->orderByDesc('id')->paginate(10)->withQueryString();

        return view('food_wastes.index', compact('foodWastes', 'sort', 'direction'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        $sourceType = $request->get('source_type', $user->isSppg() ? 'sppg' : 'school');

        // Available productions for SPPG
        $prodQuery = Production::with(['menu:id,name', 'sppg:id,name'])
            ->select(['id', 'sppg_id', 'menu_id', 'production_date'])
            ->where('production_date', '>=', now()->subDays(7));
        if ($user->isSppg() && $user->sppg_id) {
            $prodQuery->where('sppg_id', $user->sppg_id);
        }
        if ($user->isSekolah()) $prodQuery->whereRaw('1 = 0');
        $productions = $prodQuery->latest('production_date')->get();

        // Available distributions for School
        $distQuery = Distribution::with(['school:id,name', 'production:id,menu_id', 'production.menu:id,name'])
            ->select(['id', 'production_id', 'school_id', 'sent_portions', 'received_portions', 'created_at'])
            ->where('status', 'Diterima')->whereDoesntHave('foodWaste');
        if ($user->isSekolah() && $user->school_id) {
            $distQuery->where('school_id', $user->school_id);
        }
        if ($user->isSppg()) $distQuery->whereHas('production', fn ($q) => $q->where('sppg_id', $user->sppg_id));
        $distributions = $distQuery->latest('created_at')->get();

        $selectedDistId = $request->get('distribution_id');

        return view('food_wastes.create', compact('sourceType', 'productions', 'distributions', 'selectedDistId'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);

        $validated = $request->validate([
            'source_type' => ['required', 'in:sppg,school'],
            'production_id' => ['nullable', 'required_if:source_type,sppg', 'exists:productions,id'],
            'distribution_id' => ['nullable', 'required_if:source_type,school', 'exists:distributions,id'],
            'waste_date' => ['required', 'date'],
            'wasted_portions' => ['required', 'integer', 'min:1'],
            'wasted_weight_kg' => ['required', 'numeric', 'min:0.01'],
            'cause_category' => ['required', 'in:Porsi Berlebih,Kurang Diminati Siswa,Terlambat Distribusi,Kualitas/Basi,Lainnya'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // Max 5MB
        ], [
            'wasted_portions.min' => 'Jumlah porsi sisa minimal 1.',
            'wasted_weight_kg.min' => 'Berat sisa minimal 0.01 kg.',
            'evidence_photo.max' => 'Ukuran berkas foto maksimal 5MB.',
        ]);

        if ($validated['source_type'] === 'sppg') {
            $production = Production::findOrFail($validated['production_id']);
            abort_unless($user->isAdmin() || ($user->isSppg() && (string) $user->sppg_id === (string) $production->sppg_id), 403);
        } else {
            $distribution = Distribution::findOrFail($validated['distribution_id']);
            abort_unless($user->isAdmin() || ($user->isSekolah() && (string) $user->school_id === (string) $distribution->school_id), 403);
            abort_unless($distribution->status === 'Diterima' && !$distribution->foodWaste()->exists(), 409);
            if ($validated['wasted_portions'] > $distribution->received_portions) {
                throw \Illuminate\Validation\ValidationException::withMessages(['wasted_portions' => 'Porsi sisa melebihi porsi diterima.']);
            }
        }

        $photoPath = null;
        if ($request->hasFile('evidence_photo')) {
            $photoPath = $request->file('evidence_photo')->store('evidence', 'public');
        }

        FoodWaste::create([
            'source_type' => $validated['source_type'],
            'production_id' => $validated['source_type'] === 'sppg' ? $validated['production_id'] : null,
            'distribution_id' => $validated['source_type'] === 'school' ? $validated['distribution_id'] : null,
            'waste_date' => $validated['waste_date'],
            'wasted_portions' => $validated['wasted_portions'],
            'wasted_weight_kg' => $validated['wasted_weight_kg'],
            'cause_category' => $validated['cause_category'],
            'notes' => $validated['notes'] ?? null,
            'evidence_photo' => $photoPath,
            'recorded_by' => $user->id,
        ]);

        return redirect()->route('food-wastes.index')->with('success', 'Data sisa pangan berhasil disimpan ke sistem.');
    }

    public function destroy(FoodWaste $foodWaste)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin()
            || ($user->isSppg() && $user->sppg_id && $foodWaste->source_type === 'sppg' && $foodWaste->production && (string) $foodWaste->production->sppg_id === (string) $user->sppg_id)
            || ($user->isSekolah() && $user->school_id && $foodWaste->source_type === 'school' && $foodWaste->distribution && (string) $foodWaste->distribution->school_id === (string) $user->school_id)), 403);
        if ($foodWaste->evidence_photo && Storage::disk('public')->exists($foodWaste->evidence_photo)) {
            Storage::disk('public')->delete($foodWaste->evidence_photo);
        }

        $foodWaste->delete();

        return redirect()->route('food-wastes.index')->with('success', 'Data sisa pangan berhasil dihapus.');
    }
}
