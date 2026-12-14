<?php

namespace Database\Seeders;

use App\Models\Distribution;
use App\Models\FoodWaste;
use App\Models\Menu;
use App\Models\PackagingWaste;
use App\Models\Production;
use App\Models\School;
use App\Models\Sppg;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed SPPGs
        $sppg1 = Sppg::create([
            'code' => 'SPPG-DEMO-01',
            'name' => 'SPPG Surabaya Pusat (Demo)',
            'address' => 'Lokasi perkiraan, Genteng, Surabaya',
            'pic_name' => 'PIC SPPG 1 (Demo)',
            'phone' => '000000000001',
            'daily_capacity' => 1500,
            'latitude' => -7.2650, 'longitude' => 112.7420,
        ]);

        $sppg2 = Sppg::create([
            'code' => 'SPPG-DEMO-02',
            'name' => 'SPPG Surabaya Timur (Demo)',
            'address' => 'Lokasi perkiraan, Sukolilo, Surabaya',
            'pic_name' => 'PIC SPPG 2 (Demo)',
            'phone' => '000000000002',
            'daily_capacity' => 1200,
            'latitude' => -7.2900, 'longitude' => 112.7900,
        ]);

        $sppg3 = Sppg::create([
            'code' => 'SPPG-DEMO-03',
            'name' => 'SPPG Sidoarjo (Demo)',
            'address' => 'Lokasi perkiraan, Sidoarjo, Sidoarjo',
            'pic_name' => 'PIC SPPG 3 (Demo)',
            'phone' => '000000000003',
            'daily_capacity' => 1800,
            'latitude' => -7.4470, 'longitude' => 112.7180,
        ]);

        // 2. Seed Schools
        $sch1 = School::create([
            'npsn' => '00000001',
            'name' => 'SD Surabaya Pusat (Demo)',
            'address' => 'Lokasi perkiraan, Genteng, Surabaya',
            'pic_name' => 'PIC Sekolah 1 (Demo)',
            'phone' => '000000000004',
            'student_quota' => 450,
            'latitude' => -7.2700, 'longitude' => 112.7520,
        ]);

        $sch2 = School::create([
            'npsn' => '00000002',
            'name' => 'SD Surabaya Timur (Demo)',
            'address' => 'Lokasi perkiraan, Sukolilo, Surabaya',
            'pic_name' => 'PIC Sekolah 2 (Demo)',
            'phone' => '000000000005',
            'student_quota' => 380,
            'latitude' => -7.2950, 'longitude' => 112.7950,
        ]);

        $sch3 = School::create([
            'npsn' => '00000003',
            'name' => 'SMP Surabaya Pusat (Demo)',
            'address' => 'Lokasi perkiraan, Genteng, Surabaya',
            'pic_name' => 'PIC Sekolah 3 (Demo)',
            'phone' => '000000000006',
            'student_quota' => 620,
            'latitude' => -7.2710, 'longitude' => 112.7360,
        ]);

        $sch4 = School::create([
            'npsn' => '00000004',
            'name' => 'SMP Sidoarjo (Demo)',
            'address' => 'Lokasi perkiraan, Sidoarjo, Sidoarjo',
            'pic_name' => 'PIC Sekolah 4 (Demo)',
            'phone' => '000000000007',
            'student_quota' => 540,
            'latitude' => -7.4520, 'longitude' => 112.7230,
        ]);

        $sch5 = School::create([
            'npsn' => '00000005',
            'name' => 'SMA Sidoarjo (Demo)',
            'address' => 'Lokasi perkiraan, Sidoarjo, Sidoarjo',
            'pic_name' => 'PIC Sekolah 5 (Demo)',
            'phone' => '000000000008',
            'student_quota' => 700,
            'latitude' => -7.4420, 'longitude' => 112.7130,
        ]);

        // 3. Seed Users
        $admin = User::create([
            'name' => 'Budi Santoso',
            'email' => 'admin@mbg.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $sppgUser = User::create([
            'name' => 'Ahmad Fauzi',
            'email' => 'sppg@mbg.test',
            'password' => Hash::make('password'),
            'role' => 'petugas_sppg',
            'sppg_id' => $sppg1->id,
        ]);

        $sppgUser2 = User::create([
            'name' => 'Dewi Lestari',
            'email' => 'sppg2@mbg.test',
            'password' => Hash::make('password'),
            'role' => 'petugas_sppg',
            'sppg_id' => $sppg2->id,
        ]);

        $schoolUser = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'sekolah@mbg.test',
            'password' => Hash::make('password'),
            'role' => 'petugas_sekolah',
            'school_id' => $sch1->id,
        ]);

        $schoolUser2 = User::create([
            'name' => 'Hendro Wibowo',
            'email' => 'sekolah2@mbg.test',
            'password' => Hash::make('password'),
            'role' => 'petugas_sekolah',
            'school_id' => $sch3->id,
        ]);

        // 4. Seed Menus
        $menus = [
            [
                'name' => 'Paket Nasi Kuning Ayam Ungkep & Cah Buncis Jagung',
                'category' => 'Makanan Utama',
                'packaging_type' => 'Wadah Guna Ulang',
                'description' => 'Nasi kuning rempah alami, ayam ungkep bumbu kuning, tumis buncis jagung manis, dan buah pisang mas.',
            ],
            [
                'name' => 'Paket Nasi Putih Ikan Fillet Asam Manis & Brokoli Rebus',
                'category' => 'Makanan Utama',
                'packaging_type' => 'Wadah Guna Ulang',
                'description' => 'Nasi putih pulen, fillet dori krispi saus asam manis nanas, tumis brokoli wortel jamur, dan jeruk segar.',
            ],
            [
                'name' => 'Paket Nasi Merah Daging Sapi Lada Hitam & Capcay Sayur',
                'category' => 'Makanan Utama',
                'packaging_type' => 'Wadah Guna Ulang',
                'description' => 'Nasi merah tinggi serat, potongan daging sapi lada hitam rendah garam, capcay kuah kental, dan semangka potong.',
            ],
            [
                'name' => 'Paket Nasi Putih Semur Ayam Kentang & Sup Kacang Merah',
                'category' => 'Makanan Utama',
                'packaging_type' => 'Wadah Guna Ulang',
                'description' => 'Nasi putih, semur ayam kampung kentang manis gurih, sup kacang merah bening, dan buah pir.',
            ],
            [
                'name' => 'Snack Gizi: Susu UHT Rendah Lemak & Biskuit Gandum Madu',
                'category' => 'Buah & Susu',
                'packaging_type' => 'Kemasan Sekali Pakai',
                'description' => 'Susu segar UHT 200ml tinggi kalsium dipadukan biskuit gandum bernutrisi.',
            ],
            [
                'name' => 'Lauk Sehat: Telur Balado Segar & Tahu Tempe Bacem',
                'category' => 'Lauk & Sayur',
                'packaging_type' => 'Wadah Guna Ulang',
                'description' => 'Telur rebus saus balado tomat segar tidak pedas, tahu dan tempe bacem lembut berprotein tinggi.',
            ],
            [
                'name' => 'Puding Buah Naga Susu Segar & Pisang Barangan',
                'category' => 'Buah & Susu',
                'packaging_type' => 'Kemasan Sekali Pakai',
                'description' => 'Puding buah naga segar kaya antioksidan dan buah pisang barangan matang pohon.',
            ],
            [
                'name' => 'Paket Nasi Putih Ayam Bakar Madu & Lalapan Wortel Timun',
                'category' => 'Makanan Utama',
                'packaging_type' => 'Wadah Guna Ulang',
                'description' => 'Nasi putih, dada ayam bakar saus madu manis gurih, lalap kukus wortel timun, dan buah melon potong.',
            ],
        ];

        $createdMenus = [];
        foreach ($menus as $m) {
            $createdMenus[] = Menu::create($m);
        }

        // 5. Seed Productions, Distributions, Food Waste, and Packaging Waste
        // Riwayat 14 hari termasuk hari ini.
        $causes = [
            'Porsi Berlebih',
            'Kurang Diminati Siswa',
            'Terlambat Distribusi',
            'Kualitas/Basi',
            'Lainnya',
        ];

        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $menuIndex = $i % count($createdMenus);
            $menu = $createdMenus[$menuIndex];

            // Production for SPPG 1
            $planned1 = 1070;
            $actual1 = 1070 + ($i % 3 === 0 ? 15 : 0);
            $prod1 = Production::create([
                'sppg_id' => $sppg1->id,
                'menu_id' => $menu->id,
                'production_date' => $date,
                'planned_portions' => $planned1,
                'actual_portions' => $actual1,
                'created_by' => $sppgUser->id,
            ]);

            // SPPG Kitchen Food Waste (dapur)
            if ($i % 3 === 0) {
                FoodWaste::create([
                    'source_type' => 'sppg',
                    'production_id' => $prod1->id,
                    'distribution_id' => null,
                    'waste_date' => $date,
                    'wasted_portions' => 15,
                    'wasted_weight_kg' => 3.75,
                    'cause_category' => 'Porsi Berlebih',
                    'notes' => 'Sisa takaran saus dan sisa nasi dasar panci masak.',
                    'evidence_photo' => null,
                    'recorded_by' => $sppgUser->id,
                ]);
            }

            // Distributions from Prod 1 to School 1 (SD Surabaya Pusat Demo)
            $distStatus1 = ($i === 0) ? 'Dalam Perjalanan' : 'Diterima';
            $sent1 = 450;
            $received1 = ($distStatus1 === 'Diterima') ? 450 : null;
            $confirmedAt1 = ($distStatus1 === 'Diterima') ? Carbon::parse($date . ' 11:30:00') : null;

            $dist1 = Distribution::create([
                'production_id' => $prod1->id,
                'school_id' => $sch1->id,
                'distance_km' => 1.6,
                'eta_minutes' => 12,
                'sent_portions' => $sent1,
                'received_portions' => $received1,
                'status' => $distStatus1,
                'discrepancy_notes' => null,
                'confirmed_by' => ($distStatus1 === 'Diterima') ? $schoolUser->id : null,
                'confirmed_at' => $confirmedAt1,
            ]);

            // Distribution to School 3 (SMP Surabaya Pusat (Demo))
            $distStatus2 = ($i === 0) ? 'Dikemas' : 'Diterima';
            $sent2 = 620;
            $received2 = ($distStatus2 === 'Diterima') ? 618 : null;
            $notes2 = ($distStatus2 === 'Diterima') ? '2 porsi kemasan sedikit penyok namun isi aman' : null;
            $confirmedAt2 = ($distStatus2 === 'Diterima') ? Carbon::parse($date . ' 11:45:00') : null;

            $dist2 = Distribution::create([
                'production_id' => $prod1->id,
                'school_id' => $sch3->id,
                'distance_km' => 1.1,
                'eta_minutes' => 8,
                'sent_portions' => $sent2,
                'received_portions' => $received2,
                'status' => $distStatus2,
                'discrepancy_notes' => $notes2,
                'confirmed_by' => ($distStatus2 === 'Diterima') ? $schoolUser2->id : null,
                'confirmed_at' => $confirmedAt2,
            ]);

            // If received, seed School Food Waste and Packaging Waste
            if ($distStatus1 === 'Diterima') {
                $wastePortions = rand(12, 35);
                $wasteKg = round($wastePortions * 0.22, 2);
                $cause = $causes[$i % count($causes)];

                FoodWaste::create([
                    'source_type' => 'school',
                    'production_id' => null,
                    'distribution_id' => $dist1->id,
                    'waste_date' => $date,
                    'wasted_portions' => $wastePortions,
                    'wasted_weight_kg' => $wasteKg,
                    'cause_category' => $cause,
                    'notes' => 'Sebagian siswa kelas 1-2 tidak menghabiskan lauk sayur buncis.',
                    'evidence_photo' => null,
                    'recorded_by' => $schoolUser->id,
                ]);

                // Packaging waste (leave yesterday's i=1 unverified for SPPG pickup demo)
                $isReusable = ($menu->packaging_type === 'Wadah Guna Ulang');
                $isPendingPickup = ($i === 1 && $isReusable);
                $returned1 = $isPendingPickup ? 0 : ($isReusable ? $sent1 - ($i % 4) : 0);
                PackagingWaste::create([
                    'distribution_id' => $dist1->id,
                    'recorded_date' => $date,
                    'single_use_waste_count' => $isReusable ? 0 : $sent1,
                    'single_use_waste_kg' => $isReusable ? 0.00 : round($sent1 * 0.015, 2),
                    'reusable_containers_sent' => $isReusable ? $sent1 : 0,
                    'reusable_containers_returned' => $returned1,
                    'return_status' => $isPendingPickup
                        ? 'Belum Dikembalikan'
                        : ($isReusable && $returned1 < $sent1 ? 'Dikembalikan Sebagian' : 'Lengkap'),
                    'verified_by_sppg' => !$isPendingPickup,
                ]);
            }

            if ($distStatus2 === 'Diterima') {
                $wastePortions2 = rand(15, 45);
                $wasteKg2 = round($wastePortions2 * 0.25, 2);
                $cause2 = $causes[($i + 1) % count($causes)];

                FoodWaste::create([
                    'source_type' => 'school',
                    'production_id' => null,
                    'distribution_id' => $dist2->id,
                    'waste_date' => $date,
                    'wasted_portions' => $wastePortions2,
                    'wasted_weight_kg' => $wasteKg2,
                    'cause_category' => $cause2,
                    'notes' => 'Porsi nasi cukup kenyang, sisa sedikit di piring siswa kelas 7.',
                    'evidence_photo' => null,
                    'recorded_by' => $schoolUser2->id,
                ]);

                $isReusable2 = ($menu->packaging_type === 'Wadah Guna Ulang');
                PackagingWaste::create([
                    'distribution_id' => $dist2->id,
                    'recorded_date' => $date,
                    'single_use_waste_count' => $isReusable2 ? 0 : $sent2,
                    'single_use_waste_kg' => $isReusable2 ? 0.00 : round($sent2 * 0.015, 2),
                    'reusable_containers_sent' => $isReusable2 ? $sent2 : 0,
                    'reusable_containers_returned' => $isReusable2 ? $sent2 : 0,
                    'return_status' => 'Lengkap',
                    'verified_by_sppg' => true,
                ]);
            }
        }
    }
}
