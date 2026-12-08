@extends('layouts.app', ['title' => 'Master Menu & Kemasan', 'header' => 'Master Menu & Kemasan'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header + Inline Filters -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Master Data &middot; Katalog Gizi</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Katalog Menu &amp; Standar Kemasan</h1>
            <p class="text-xs text-[#575651] mt-1">Daftar hidangan nutrisi dan klasifikasi wadah distribusi makanan bergizi</p>
        </div>

        <form method="GET" action="{{ route('menus.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex items-center gap-2 w-full lg:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama menu..."
                   class="sl-input w-full lg:w-44 h-10 px-3 text-xs">

            <select name="category" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Kategori</option>
                <option value="Makanan Utama" {{ request('category') === 'Makanan Utama' ? 'selected' : '' }}>Makanan Utama</option>
                <option value="Lauk & Sayur" {{ request('category') === 'Lauk & Sayur' ? 'selected' : '' }}>Lauk &amp; Sayur</option>
                <option value="Buah & Susu" {{ request('category') === 'Buah & Susu' ? 'selected' : '' }}>Buah &amp; Susu</option>
            </select>

            <select name="packaging_type" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Kemasan</option>
                <option value="Wadah Guna Ulang" {{ request('packaging_type') === 'Wadah Guna Ulang' ? 'selected' : '' }}>Wadah Guna Ulang</option>
                <option value="Kemasan Sekali Pakai" {{ request('packaging_type') === 'Kemasan Sekali Pakai' ? 'selected' : '' }}>Sekali Pakai</option>
            </select>

            @if(Auth::user()->isAdmin())
            <a href="{{ route('menus.create') }}" class="sl-btn-primary btn-press h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Tambah Menu</span>
            </a>
            @endif
        </form>
    </div>

    <!-- Hairline Menus Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($menus->isEmpty())
            <x-empty-state
                title="Belum Ada Master Menu"
                description="Tidak ditemukan katalog menu yang sesuai dengan filter atau pencarian Anda."
                :resetUrl="(request('search') || request('category') || request('packaging_type')) ? route('menus.index') : null"
                :actionUrl="Auth::user()->isAdmin() ? route('menus.create') : null"
                actionLabel="Tambah Menu" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4">Nama Menu Hidangan</th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Kategori Gizi</th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Standar Kemasan</th>
                            <th class="py-3 px-3.5">Deskripsi Nutrisi / Komposisi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Produksi</th>
                            @if(Auth::user()->isAdmin())
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($menus as $menu)
                        <tr class="sl-row group">
                            <td class="py-3.5 px-4 max-w-[240px]">
                                <span class="font-semibold text-[#141413] block truncate" title="{{ $menu->name }}">{{ $menu->name }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap text-[#575651] font-medium">{{ $menu->category }}</td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                @if($menu->packaging_type === 'Wadah Guna Ulang')
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#0D5C46]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>
                                        <span>Wadah Guna Ulang</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#C23030]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#C23030]"></span>
                                        <span>Kemasan Sekali Pakai</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3.5 max-w-sm text-[#575651]">
                                <span class="block truncate" title="{{ $menu->description ?? 'Tidak ada catatan tambahan.' }}">{{ $menu->description ?? '—' }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#575651] whitespace-nowrap tabular-nums">{{ number_format($menu->productions_count, 0, ',', '.') }} batch</td>
                            @if(Auth::user()->isAdmin())
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('menus.edit', $menu) }}" class="btn-press p-1.5 rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#EFECE5] transition-colors" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                    </a>
                                    <span class="h-3.5 w-px bg-[#E7E5DE] mx-0.5" aria-hidden="true"></span>
                                    <form action="{{ route('menus.destroy', $menu) }}" method="POST"
                                          onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Menu Hidangan', message: 'Anda yakin ingin menghapus menu {{ $menu->name }} dari katalog? Aksi ini tidak dapat dibatalkan.', confirmText: 'Hapus Menu', tone: 'danger' })">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-press p-1.5 rounded-lg text-[#8C8A82] hover:text-[#C23030] hover:bg-[#FEF2F2] transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($menus as $menu)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10.5px] text-[#8C8A82]">{{ $menu->category }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $menu->name }}</h4>
                            <p class="text-[11px] text-[#575651] mt-0.5 line-clamp-2">{{ $menu->description ?? 'Tidak ada catatan tambahan.' }}</p>
                        </div>
                        <span class="font-mono text-[11px] text-[#8C8A82] tabular-nums whitespace-nowrap">{{ $menu->productions_count }} batch</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-[11px] font-medium {{ $menu->packaging_type === 'Wadah Guna Ulang' ? 'text-[#0D5C46]' : 'text-[#C23030]' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $menu->packaging_type === 'Wadah Guna Ulang' ? 'bg-[#0D5C46]' : 'bg-[#C23030]' }}"></span>
                        <span>{{ $menu->packaging_type }}</span>
                    </div>
                    @if(Auth::user()->isAdmin())
                    <div class="flex items-center gap-2 pt-0.5">
                        <a href="{{ route('menus.edit', $menu) }}" class="sl-btn-secondary btn-press flex-1 min-h-[42px] inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Edit Menu</a>
                        <form action="{{ route('menus.destroy', $menu) }}" method="POST"
                              onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Menu Hidangan', message: 'Anda yakin ingin menghapus menu {{ $menu->name }}?', confirmText: 'Hapus', tone: 'danger' })">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Hapus Menu" class="btn-press min-h-[42px] min-w-[42px] inline-flex items-center justify-center rounded-[10px] border border-[#E7E5DE] text-[#C23030] hover:bg-[#FEF2F2]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>

            @if($menus->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $menus->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
