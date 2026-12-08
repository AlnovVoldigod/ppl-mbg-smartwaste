<?php

namespace App\Http\Controllers;

use App\Models\School;
use Illuminate\Http\Request;

class SchoolController extends Controller
{
    public function index(Request $request)
    {
        $query = School::withCount('distributions');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('npsn', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%");
            });
        }

        $schools = $query->latest()->paginate(10)->withQueryString();

        return view('schools.index', compact('schools'));
    }

    public function create()
    {
        return view('schools.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'npsn' => ['required', 'string', 'max:50', 'unique:schools,npsn'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'pic_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'student_quota' => ['required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ], [
            'npsn.unique' => 'NPSN sekolah ini sudah terdaftar.',
            'student_quota.min' => 'Kuota siswa minimal 1 orang.',
        ]);

        $coordinates = array_intersect_key($validated, array_flip(['latitude', 'longitude']));
        $record = new School(array_diff_key($validated, $coordinates));
        foreach ($coordinates as $key => $value) {
            $record->{$key} = $value;
        }
        $record->save();

        return redirect()->route('schools.index')->with('success', 'Data Sekolah berhasil ditambahkan.');
    }

    public function show(School $school)
    {
        $school->load(['users']);
        $recentDistributions = $school->distributions()
            ->with(['production.menu', 'production.sppg', 'foodWaste', 'packagingWaste'])
            ->latest('created_at')
            ->take(10)
            ->get();

        return view('schools.show', compact('school', 'recentDistributions'));
    }

    public function edit(School $school)
    {
        return view('schools.edit', compact('school'));
    }

    public function update(Request $request, School $school)
    {
        $validated = $request->validate([
            'npsn' => ['required', 'string', 'max:50', 'unique:schools,npsn,' . $school->id],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'pic_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'student_quota' => ['required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $coordinates = array_intersect_key($validated, array_flip(['latitude', 'longitude']));
        $school->fill(array_diff_key($validated, $coordinates));
        foreach ($coordinates as $key => $value) {
            $school->{$key} = $value;
        }
        $school->save();

        return redirect()->route('schools.index')->with('success', 'Data Sekolah berhasil diperbarui.');
    }

    public function destroy(School $school)
    {
        if ($school->distributions()->exists()) {
            return back()->with('error', 'Sekolah tidak dapat dihapus karena sudah memiliki riwayat distribusi makanan.');
        }

        $school->delete();

        return redirect()->route('schools.index')->with('success', 'Data Sekolah berhasil dihapus.');
    }
}
