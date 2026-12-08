<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $query = Menu::withCount('productions');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('packaging_type')) {
            $query->where('packaging_type', $request->packaging_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        $menus = $query->latest()->paginate(10)->withQueryString();

        return view('menus.index', compact('menus'));
    }

    public function create()
    {
        return view('menus.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:Makanan Utama,Lauk & Sayur,Buah & Susu'],
            'packaging_type' => ['required', 'in:Wadah Guna Ulang,Kemasan Sekali Pakai'],
            'description' => ['nullable', 'string'],
        ]);

        Menu::create($validated);

        return redirect()->route('menus.index')->with('success', 'Data Menu & Kemasan berhasil ditambahkan.');
    }

    public function edit(Menu $menu)
    {
        return view('menus.edit', compact('menu'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:Makanan Utama,Lauk & Sayur,Buah & Susu'],
            'packaging_type' => ['required', 'in:Wadah Guna Ulang,Kemasan Sekali Pakai'],
            'description' => ['nullable', 'string'],
        ]);

        $menu->update($validated);

        return redirect()->route('menus.index')->with('success', 'Data Menu & Kemasan berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        if ($menu->productions()->exists()) {
            return back()->with('error', 'Menu tidak dapat dihapus karena sudah digunakan dalam riwayat produksi.');
        }

        $menu->delete();

        return redirect()->route('menus.index')->with('success', 'Data Menu berhasil dihapus.');
    }
}
