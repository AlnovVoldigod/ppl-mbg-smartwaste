<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Production;
use App\Models\School;
use App\Models\Sppg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionController extends Controller
{
    public function index(Request $request)
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id)), 403);
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        $query = Production::with(['sppg:id,name', 'menu:id,name,packaging_type', 'creator:id,name'])
            ->withSum('distributions', 'sent_portions');

        if ($user->isSppg() && $user->sppg_id) {
            $query->where('sppg_id', $user->sppg_id);
        } elseif ($request->filled('sppg_id')) {
            $query->where('sppg_id', $request->sppg_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('production_date', $request->date);
        }

        $productions = $query->latest('production_date')->paginate(10)->withQueryString();
        $sppgs = Sppg::orderBy('name')->get(['id', 'name']);

        return view('productions.index', compact('productions', 'sppgs'));
    }

    public function create()
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id)), 403);
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        if ($user->isSppg() && $user->sppg_id) {
            $sppgs = Sppg::where('id', $user->sppg_id)->get(['id', 'name', 'daily_capacity']);
        } else {
            $sppgs = Sppg::orderBy('name')->get(['id', 'name', 'daily_capacity']);
        }

        $menus = Menu::orderBy('name')->get(['id', 'name', 'category', 'packaging_type']);

        return view('productions.create', compact('sppgs', 'menus'));
    }

    public function store(Request $request)
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id)), 403);
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);

        $rules = [
            'menu_id' => ['required', 'exists:menus,id'],
            'production_date' => ['required', 'date'],
            'planned_portions' => ['required', 'integer', 'min:1'],
            'actual_portions' => ['required', 'integer', 'min:0'],
        ];

        if ($user->isAdmin()) {
            $rules['sppg_id'] = ['required', 'exists:sppgs,id'];
        }

        $validated = $request->validate($rules);

        $sppgId = $user->isSppg() ? $user->sppg_id : $validated['sppg_id'];

        if (!$sppgId) {
            return back()->with('error', 'Akun Petugas SPPG belum terhubung dengan unit dapur.');
        }

        // Validate daily capacity
        $sppg = Sppg::find($sppgId);
        if ($validated['actual_portions'] > $sppg->daily_capacity * 1.5) {
            return back()->withInput()->with('error', "Porsi melebihi toleransi wajar kapasitas harian SPPG ({$sppg->daily_capacity} porsi).");
        }

        $production = Production::create([
            'sppg_id' => $sppgId,
            'menu_id' => $validated['menu_id'],
            'production_date' => $validated['production_date'],
            'planned_portions' => $validated['planned_portions'],
            'actual_portions' => $validated['actual_portions'],
            'created_by' => $user->id,
        ]);

        return redirect()->route('productions.show', $production)
            ->with('success', 'Batch produksi berhasil dicatat. Silakan lanjutkan alokasi pengiriman distribusi ke sekolah.');
    }

    public function show(Production $production)
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id && (string) $actor->sppg_id === (string) $production->sppg_id)), 403);
        $production->load(['sppg', 'menu', 'creator', 'distributions.school', 'distributions.foodWaste', 'distributions.packagingWaste', 'foodWastes']);
        $schools = School::orderBy('name')->get();

        return view('productions.show', compact('production', 'schools'));
    }

    public function edit(Production $production)
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id && (string) $actor->sppg_id === (string) $production->sppg_id)), 403);
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        if ($user->isSppg() && $production->sppg_id !== $user->sppg_id) {
            abort(403, 'Anda tidak berhak mengedit produksi dari SPPG lain.');
        }

        $sppgs = Sppg::orderBy('name')->get();
        $menus = Menu::orderBy('name')->get();

        return view('productions.edit', compact('production', 'sppgs', 'menus'));
    }

    public function update(Request $request, Production $production)
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id && (string) $actor->sppg_id === (string) $production->sppg_id)), 403);
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        if ($user->isSppg() && $production->sppg_id !== $user->sppg_id) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'production_date' => ['required', 'date'],
            'planned_portions' => ['required', 'integer', 'min:1'],
            'actual_portions' => ['required', 'integer', 'min:' . $production->distributed_portions],
        ], [
            'actual_portions.min' => 'Realisasi porsi tidak boleh lebih kecil dari jumlah porsi yang telah didistribusikan (' . $production->distributed_portions . ' porsi).',
        ]);

        DB::transaction(function () use ($production, $validated) {
            $locked = Production::whereKey($production->id)->lockForUpdate()->firstOrFail();
            if ($validated['actual_portions'] < $locked->distributed_portions) {
                throw ValidationException::withMessages(['actual_portions' => 'Porsi lebih kecil dari jumlah yang telah didistribusikan.']);
            }
            if ($locked->distributions()->exists() && (string) $validated['menu_id'] !== (string) $locked->menu_id) {
                throw ValidationException::withMessages(['menu_id' => 'Menu tidak dapat diubah setelah distribusi dibuat.']);
            }
            $locked->update($validated);
        });

        return redirect()->route('productions.show', $production)->with('success', 'Data produksi berhasil diperbarui.');
    }

    public function destroy(Production $production)
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id && (string) $actor->sppg_id === (string) $production->sppg_id)), 403);
        DB::transaction(function () use ($production) {
            $locked = Production::whereKey($production->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->distributions()->exists() || $locked->foodWastes()->exists(), 409, 'Produksi sudah memiliki data terkait.');
            $locked->delete();
        });

        return redirect()->route('productions.index')->with('success', 'Data batch produksi berhasil dihapus.');
    }
}
