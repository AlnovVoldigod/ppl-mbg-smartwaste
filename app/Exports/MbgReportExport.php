<?php

namespace App\Exports;

use App\Models\Distribution;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MbgReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $distributions;

    public function __construct($distributions)
    {
        $this->distributions = $distributions;
    }

    public function collection()
    {
        return $this->distributions;
    }

    public function headings(): array
    {
        return [
            'ID Pengiriman',
            'Tanggal Produksi',
            'Fasilitas SPPG',
            'Sekolah Penerima',
            'Menu Makanan',
            'Jenis Kemasan',
            'Porsi Dikirim',
            'Porsi Diterima',
            'Selisih Porsi',
            'Status Pengiriman',
            'Porsi Sisa Makanan',
            'Berat Sisa (Kg)',
            'Penyebab Sisa Pangan',
            'Wadah Terkirim',
            'Wadah Kembali',
            'Status Wadah',
        ];
    }

    public function map($row): array
    {
        return [
            '#DIST-' . str_pad($row->id, 5, '0', STR_PAD_LEFT),
            $row->production->production_date ? $row->production->production_date->format('Y-m-d') : '-',
            $row->production->sppg->name ?? '-',
            $row->school->name ?? '-',
            $row->production->menu->name ?? '-',
            $row->production->menu->packaging_type ?? '-',
            $row->sent_portions,
            $row->received_portions ?? 0,
            $row->discrepancy,
            $row->status,
            $row->foodWaste ? $row->foodWaste->wasted_portions : 0,
            $row->foodWaste ? $row->foodWaste->wasted_weight_kg : 0.00,
            $row->foodWaste ? $row->foodWaste->cause_category : '-',
            $row->packagingWaste ? $row->packagingWaste->reusable_containers_sent : 0,
            $row->packagingWaste ? $row->packagingWaste->reusable_containers_returned : 0,
            $row->packagingWaste ? $row->packagingWaste->return_status : '-',
        ];
    }
}
