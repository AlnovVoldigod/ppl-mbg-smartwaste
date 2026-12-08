@extends('layouts.app', ['title' => 'Manajemen Pengguna', 'header' => 'Manajemen Pengguna & Akses'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header + Filters -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Administrasi &middot; RBAC 3 Peran</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Daftar Akun Pengguna Sistem</h1>
            <p class="text-xs text-[#575651] mt-1">Kelola kredensial dan penugasan unit Admin, Petugas SPPG, serta Petugas Sekolah</p>
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex items-center gap-2 w-full lg:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email..."
                   class="sl-input w-full lg:w-48 h-10 px-3 text-xs">

            <select name="role" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Peran</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin Sistem</option>
                <option value="petugas_sppg" {{ request('role') === 'petugas_sppg' ? 'selected' : '' }}>Petugas SPPG</option>
                <option value="petugas_sekolah" {{ request('role') === 'petugas_sekolah' ? 'selected' : '' }}>Petugas Sekolah</option>
            </select>

            <a href="{{ route('users.create') }}" class="sl-btn-primary btn-press sm:col-span-2 lg:col-span-1 h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Tambah Pengguna</span>
            </a>
        </form>
    </div>

    <!-- Hairline Users Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($users->isEmpty())
            <x-empty-state
                title="Tidak Ada Akun Pengguna"
                description="Tidak ditemukan pengguna yang cocok dengan filter peran atau pencarian."
                :resetUrl="(request('search') || request('role')) ? route('users.index') : null"
                :actionUrl="route('users.create')"
                actionLabel="Tambah Pengguna" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4">Nama Pengguna</th>
                            <th class="py-3 px-3.5">Email</th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Peran</th>
                            <th class="py-3 px-3.5">Unit Penugasan</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Terdaftar</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($users as $u)
                        <tr class="sl-row group">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full {{ $u->role === 'admin' ? 'bg-[#141413] text-white' : ($u->role === 'petugas_sppg' ? 'bg-[#EDF5F1] text-[#0D5C46] border border-[#CDE3D8]' : 'bg-[#F3F2EE] text-[#575651] border border-[#E7E5DE]') }} font-mono font-semibold flex items-center justify-center text-[10.5px] flex-shrink-0">
                                        {{ strtoupper(substr($u->name, 0, 2)) }}
                                    </div>
                                    <span class="font-semibold text-[#141413] truncate max-w-[180px]" title="{{ $u->name }}">{{ $u->name }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3.5 font-mono text-[11.5px] text-[#575651] whitespace-nowrap">{{ $u->email }}</td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                @if($u->role === 'admin')
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#141413]"><span class="w-1.5 h-1.5 rounded-full bg-[#141413]"></span>Admin Sistem</span>
                                @elseif($u->role === 'petugas_sppg')
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#0D5C46]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Petugas SPPG</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#575651]"><span class="w-1.5 h-1.5 rounded-full bg-[#8C8A82]"></span>Petugas Sekolah</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[220px]">
                                @if($u->sppg)
                                    <span class="font-medium text-[#141413] block truncate" title="{{ $u->sppg->name }}">{{ $u->sppg->name }}</span>
                                    <span class="font-mono text-[10px] text-[#8C8A82]">{{ $u->sppg->code }}</span>
                                @elseif($u->school)
                                    <span class="font-medium text-[#141413] block truncate" title="{{ $u->school->name }}">{{ $u->school->name }}</span>
                                    <span class="font-mono text-[10px] text-[#8C8A82] tabular-nums">NPSN {{ $u->school->npsn }}</span>
                                @else
                                    <span class="text-[#8C8A82] italic">Pusat / Seluruh Fasilitas</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono text-[11.5px] text-[#8C8A82] whitespace-nowrap tabular-nums">{{ $u->created_at->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('users.edit', $u) }}" class="btn-press p-1.5 rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#EFECE5] transition-colors" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                    </a>
                                    @if(auth()->id() !== $u->id)
                                    <span class="h-3.5 w-px bg-[#E7E5DE] mx-0.5" aria-hidden="true"></span>
                                    <form action="{{ route('users.destroy', $u) }}" method="POST"
                                          onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Akun Pengguna', message: 'Akun {{ $u->name }} ({{ $u->email }}) akan kehilangan seluruh akses ke portal. Lanjutkan?', confirmText: 'Hapus Akun', tone: 'danger' })">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-press p-1.5 rounded-lg text-[#8C8A82] hover:text-[#C23030] hover:bg-[#FEF2F2] transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($users as $u)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-full {{ $u->role === 'admin' ? 'bg-[#141413] text-white' : ($u->role === 'petugas_sppg' ? 'bg-[#EDF5F1] text-[#0D5C46] border border-[#CDE3D8]' : 'bg-[#F3F2EE] text-[#575651] border border-[#E7E5DE]') }} font-mono font-semibold flex items-center justify-center text-[11px] flex-shrink-0">
                                {{ strtoupper(substr($u->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-semibold text-[#141413] truncate">{{ $u->name }}</h4>
                                <p class="text-[11px] font-mono text-[#8C8A82] truncate">{{ $u->email }}</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-medium whitespace-nowrap text-[#575651]">{{ $u->role_label }}</span>
                    </div>
                    <p class="text-[11px] text-[#575651] truncate">Unit: <strong class="font-semibold text-[#141413]">{{ $u->sppg->name ?? $u->school->name ?? 'Pusat / Seluruh Fasilitas' }}</strong></p>
                    <div class="flex items-center gap-2 pt-0.5">
                        <a href="{{ route('users.edit', $u) }}" class="sl-btn-secondary btn-press flex-1 min-h-[42px] inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Edit Akun</a>
                        @if(auth()->id() !== $u->id)
                        <form action="{{ route('users.destroy', $u) }}" method="POST"
                              onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Akun Pengguna', message: 'Akun {{ $u->name }} akan dihapus. Lanjutkan?', confirmText: 'Hapus', tone: 'danger' })">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Hapus Pengguna" class="btn-press min-h-[42px] min-w-[42px] inline-flex items-center justify-center rounded-[10px] border border-[#E7E5DE] text-[#C23030] hover:bg-[#FEF2F2]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            @if($users->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $users->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
