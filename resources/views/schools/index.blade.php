@extends('layouts.app', ['title' => 'Master Data Sekolah', 'header' => 'Master Data Sekolah'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header + Search + Primary CTA -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Master Data &middot; Sasaran MBG</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Sekolah Penerima Manfaat</h1>
            <p class="text-xs text-[#575651] mt-1">Data satuan pendidikan dan kuota siswa aktif penerima makanan bergizi</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
            <form method="GET" action="{{ route('schools.index') }}" class="relative flex-1 sm:w-64">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NPSN sekolah..."
                       class="sl-input w-full h-10 pl-9 pr-3 text-xs">
                <svg class="w-4 h-4 text-[#8C8A82] absolute left-3 top-3" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
            </form>
            @if(Auth::user()->isAdmin())
            <a href="{{ route('schools.create') }}" class="sl-btn-primary btn-press h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Tambah Sekolah</span>
            </a>
            @endif
        </div>
    </div>

    <!-- Hairline Schools Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($schools->isEmpty())
            <x-empty-state
                title="Belum Ada Data Sekolah"
                description="Tidak ditemukan sekolah penerima yang cocok dengan kriteria pencarian Anda."
                :resetUrl="request('search') ? route('schools.index') : null"
                :actionUrl="Auth::user()->isAdmin() ? route('schools.create') : null"
                actionLabel="Tambah Sekolah" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">NPSN &amp; Nama Sekolah</th>
                            <th class="py-3 px-3.5">Alamat Sekolah</th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Koordinator UKS</th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Kontak</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Kuota Siswa</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Distribusi</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($schools as $school)
                        <tr class="sl-row group">
                            <td class="py-3.5 px-4 max-w-[235px]">
                                <span class="font-semibold text-[#141413] block truncate" title="{{ $school->name }}">{{ $school->name }}</span>
                                <span class="font-mono text-[10.5px] text-[#8C8A82] mt-0.5 block tabular-nums">NPSN {{ $school->npsn }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[240px]">
                                <span class="block truncate text-[#575651]" title="{{ $school->address }}">{{ $school->address }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 font-medium text-[#141413] whitespace-nowrap">{{ $school->pic_name }}</td>
                            <td class="py-3.5 px-3.5 font-mono text-[11.5px] text-[#575651] whitespace-nowrap tabular-nums">{{ $school->phone }}</td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#0D5C46] whitespace-nowrap tabular-nums">{{ number_format($school->student_quota, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#575651] whitespace-nowrap tabular-nums">{{ number_format($school->distributions_count, 0, ',', '.') }}x</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('schools.show', $school) }}" class="sl-btn-secondary btn-press px-2.5 py-1 rounded-lg text-[11.5px] font-medium">Detail</a>
                                    @if(Auth::user()->isAdmin())
                                    <a href="{{ route('schools.edit', $school) }}" class="btn-press p-1.5 rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#EFECE5] transition-colors" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                    </a>
                                    <span class="h-3.5 w-px bg-[#E7E5DE] mx-0.5" aria-hidden="true"></span>
                                    <form action="{{ route('schools.destroy', $school) }}" method="POST"
                                          onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Data Sekolah', message: 'Anda yakin ingin menghapus data {{ $school->name }}? Seluruh riwayat terkait ikut terdampak.', confirmText: 'Hapus Sekolah', tone: 'danger' })">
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
                @foreach($schools as $school)
                <div class="p-4 space-y-3">
                    <div class="min-w-0">
                        <span class="font-mono text-[10.5px] text-[#8C8A82] tabular-nums">NPSN {{ $school->npsn }}</span>
                        <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $school->name }}</h4>
                        <p class="text-[11px] text-[#575651] mt-0.5 line-clamp-2">{{ $school->address }}</p>
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums text-center">
                        <div class="px-1"><span class="text-[10px] font-sans text-[#8C8A82] block">Kuota</span><strong class="font-semibold text-[#0D5C46]">{{ number_format($school->student_quota, 0, ',', '.') }}</strong></div>
                        <div class="px-1"><span class="text-[10px] font-sans text-[#8C8A82] block">Kiriman</span><strong class="font-semibold text-[#141413]">{{ $school->distributions_count }}x</strong></div>
                        <div class="px-1 min-w-0"><span class="text-[10px] font-sans text-[#8C8A82] block">PIC UKS</span><strong class="font-sans font-semibold text-[#141413] truncate block">{{ $school->pic_name }}</strong></div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('schools.show', $school) }}" class="sl-btn-primary btn-press flex-1 min-h-[42px] inline-flex items-center justify-center rounded-[10px] text-xs font-semibold">Detail</a>
                        @if(Auth::user()->isAdmin())
                        <a href="{{ route('schools.edit', $school) }}" class="sl-btn-secondary btn-press min-h-[42px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Edit</a>
                        <form action="{{ route('schools.destroy', $school) }}" method="POST"
                              onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Data Sekolah', message: 'Anda yakin ingin menghapus data {{ $school->name }}?', confirmText: 'Hapus', tone: 'danger' })">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Hapus Sekolah" class="btn-press min-h-[42px] min-w-[42px] inline-flex items-center justify-center rounded-[10px] border border-[#E7E5DE] text-[#C23030] hover:bg-[#FEF2F2]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            @if($schools->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $schools->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
