<?php

namespace App\Http\Controllers;

use App\Models\Sppg;
use Illuminate\Http\Request;

class SppgController extends Controller
{
    public function index(Request $request)
    {
        $query = Sppg::withCount('productions');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%");
            });
        }

        $sppgs = $query->latest()->paginate(10)->withQueryString();

        return view('sppgs.index', compact('sppgs'));
    }

    public function create()
    {
        return view('sppgs.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:sppgs,code'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'pic_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'daily_capacity' => ['required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ], [
            'code.unique' => 'Kode SPPG ini sudah terdaftar.',
            'daily_capacity.min' => 'Kapasitas harian minimal 1 porsi.',
        ]);

        $coordinates = array_intersect_key($validated, array_flip(['latitude', 'longitude']));
        $record = new Sppg(array_diff_key($validated, $coordinates));
        foreach ($coordinates as $key => $value) {
            $record->{$key} = $value;
        }
        $record->save();

        return redirect()->route('sppgs.index')->with('success', 'Data SPPG berhasil ditambahkan.');
    }

    public function show(Sppg $sppg)
    {
        $sppg->load(['productions.menu', 'users']);
        $recentProductions = $sppg->productions()->with(['menu', 'distributions.school'])->latest('production_date')->take(10)->get();

        return view('sppgs.show', compact('sppg', 'recentProductions'));
    }

    public function edit(Sppg $sppg)
    {
        return view('sppgs.edit', compact('sppg'));
    }

    public function update(Request $request, Sppg $sppg)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:sppgs,code,' . $sppg->id],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'pic_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'daily_capacity' => ['required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $coordinates = array_intersect_key($validated, array_flip(['latitude', 'longitude']));
        $sppg->fill(array_diff_key($validated, $coordinates));
        foreach ($coordinates as $key => $value) {
            $sppg->{$key} = $value;
        }
        $sppg->save();

        return redirect()->route('sppgs.index')->with('success', 'Data SPPG berhasil diperbarui.');
    }

    public function destroy(Sppg $sppg)
    {
        if ($sppg->productions()->exists()) {
            return back()->with('error', 'SPPG tidak dapat dihapus karena sudah memiliki riwayat produksi.');
        }

        $sppg->delete();

        return redirect()->route('sppgs.index')->with('success', 'Data SPPG berhasil dihapus.');
    }
}
