<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Cuti Rehat',
                'code' => 'CR',
                'days_allowed' => 25,
                'requires_document' => false,
                'is_paid' => true,
                'is_active' => true,
                'description' => 'Cuti rehat tahunan yang diperuntukkan bagi perkhidmatan awam / pihak berkuasa tempatan.',
            ],
               [
                'name' => 'Cuti Ganti',
                'code' => 'CG',
                'days_allowed' => 0,
                'requires_document' => false,
                'is_paid' => true,
                'is_active' => true,
                'description' => 'Cuti yang diberikan sebagai gantian kepada staf yang menjalankan tugas rasmi di luar waktu bekerja atau pada hari kelepasan, tertakluk kepada kelulusan pihak berkuasa.',
            ],
            [
                'name' => 'Cuti Sakit',
                'code' => 'CS',
                'days_allowed' => 15,
                'requires_document' => true,
                'is_paid' => true,
                'is_active' => true,
                'description' => 'Cuti sakit bergaji disahkan oleh Pegawai Perubatan / Klinik Panel dengan sijil sakit (MC).',
            ],
            [
                'name' => 'Cuti Kecemasan',
                'code' => 'CK',
                'days_allowed' => 5,
                'requires_document' => false,
                'is_paid' => true,
                'is_active' => true,
                'description' => 'Cuti atas sebab kecemasan keluarga yang tidak diduga dan urusan mustahak.',
            ],
            [
                'name' => 'Cuti Tanpa Gaji',
                'code' => 'CTG',
                'days_allowed' => 30,
                'requires_document' => true,
                'is_paid' => false,
                'is_active' => true,
                'description' => 'Cuti tanpa imbuhan gaji bagi urusan persendirian tertakluk kepada kelulusan Yang Dipertua MDBB.',
            ],
            [
                'name' => 'Cuti Bersalin',
                'code' => 'CB',
                'days_allowed' => 90,
                'requires_document' => true,
                'is_paid' => true,
                'is_active' => true,
                'description' => 'Cuti bersalin untuk staf wanita sehingga maksimum 90 hari bagi setiap kelahiran.',
            ],
            [
                'name' => 'Cuti Haji / Umrah',
                'code' => 'CH',
                'days_allowed' => 40,
                'requires_document' => true,
                'is_paid' => true,
                'is_active' => true,
                'description' => 'Cuti khas menunaikan ibadah haji atau umrah sekali sepanjang tempoh perkhidmatan.',
            ],
            [
                'name' => 'Cuti Kuarantin',
                'code' => 'CQ',
                'days_allowed' => 14,
                'requires_document' => true,
                'is_paid' => true,
                'is_active' => true,
                'description' => 'Cuti kuarantin penyakit berjangkit berdasarkan perintah pengawasan kesihatan.',
            ],
        ];

        foreach ($types as $type) {
            LeaveType::firstOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }
}
