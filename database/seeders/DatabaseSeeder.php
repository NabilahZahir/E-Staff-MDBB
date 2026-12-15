<?php

namespace Database\Seeders;

use App\Models\Facility;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\FacilityBooking;
use App\Models\LeaveRequest;
use App\Models\MedicalCertificate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Demo user accounts and sample records are skipped in production.');
            $this->call([
                LeaveTypeSeeder::class,
            ]);

            return;
        }

        $demoPassword = Hash::make((string) env('SEED_DEMO_PASSWORD', 'password'));

        // 1. Seed Admins (local/testing demo accounts only)
        $admin1 = User::create([
            'name' => 'Dato\' Admin Pentadbir',
            'email' => 'admin@gov.my',
            'password' => $demoPassword,
            'role' => 'admin',
            'staff_id' => 'ADM-0001',
            'department' => 'Bahagian Pentadbiran Utama',
            'designation' => 'Setiausaha Bahagian N54',
            'phone' => '03-8888 1000',
            'leave_balance' => 30,
            'must_change_password' => true,
        ]);

        $admin2 = User::create([
            'name' => 'Puan Noraini Binti Ahmad',
            'email' => 'hr@gov.my',
            'password' => $demoPassword,
            'role' => 'admin',
            'staff_id' => 'ADM-0002',
            'department' => 'Bahagian Sumber Manusia',
            'designation' => 'Pegawai Sumber Manusia N48',
            'phone' => '03-8888 1002',
            'leave_balance' => 28,
            'must_change_password' => true,
        ]);

        // 2. Seed Staff (local/testing demo accounts only)
        $staff1 = User::create([
            'name' => 'Ahmad Zaki Bin Ismail',
            'email' => 'staff@gov.my',
            'password' => $demoPassword,
            'role' => 'staff',
            'staff_id' => 'STAFF-1001',
            'department' => 'Bahagian Teknologi Maklumat',
            'designation' => 'Pegawai Teknologi Maklumat F41',
            'phone' => '012-3456789',
            'leave_balance' => 22,
            'must_change_password' => true,
        ]);

        $staff2 = User::create([
            'name' => 'Siti Aminah Binti Abdullah',
            'email' => 'siti@gov.my',
            'password' => $demoPassword,
            'role' => 'staff',
            'staff_id' => 'STAFF-1002',
            'department' => 'Bahagian Kewangan & Akaun',
            'designation' => 'Penolong Pegawai Akaun W29',
            'phone' => '013-9876543',
            'leave_balance' => 18,
            'must_change_password' => true,
        ]);

        $staff3 = User::create([
            'name' => 'Muhammad Hafiz Bin Razak',
            'email' => 'hafiz@gov.my',
            'password' => $demoPassword,
            'role' => 'staff',
            'staff_id' => 'STAFF-1003',
            'department' => 'Bahagian Pengurusan Fasiliti',
            'designation' => 'Pegawai Pentadbiran N41',
            'phone' => '017-1122334',
            'leave_balance' => 25,
            'must_change_password' => true,
        ]);

        $staff4 = User::create([
            'name' => 'Nur Farah Binti Mokhtar',
            'email' => 'farah@gov.my',
            'password' => $demoPassword,
            'role' => 'staff',
            'staff_id' => 'STAFF-1004',
            'department' => 'Bahagian Undang-Undang',
            'designation' => 'Pegawai Undang-Undang L44',
            'phone' => '019-5566778',
            'leave_balance' => 20,
            'must_change_password' => true,
        ]);

        // 3. Seed Facilities
        $fac1 = Facility::create([
            'name' => 'Bilik Mesyuarat Seri Gemilang',
            'category' => 'Bilik Mesyuarat',
            'location' => 'Aras 4, Blok Utama',
            'capacity' => 35,
            'description' => 'Bilik mesyuarat eksekutif dengan kelengkapan sidang video moden dan paparan interaktif.',
            'equipment' => 'Projektor 4K, Smartboard 85", Video Conferencing, PA System, Wi-Fi HQ',
            'status' => 'available',
        ]);

        $fac2 = Facility::create([
            'name' => 'Dewan Perdana Cemerlang',
            'category' => 'Dewan',
            'location' => 'Kompleks Pentadbiran, Blok A',
            'capacity' => 250,
            'description' => 'Dewan serbaguna berskala besar sesuai untuk majlis rasmi, bengkel, dan perhimpunan bulanan.',
            'equipment' => 'Pentas Utama, Skrin LED Besar, Sistem Audio Pentas, Bilik Persiapan VIP, Pendingin Udara Sentral',
            'status' => 'available',
        ]);

        $fac3 = Facility::create([
            'name' => 'Bilik Latihan ICT 1',
            'category' => 'Bilik Latihan',
            'location' => 'Aras 2, Blok B',
            'capacity' => 25,
            'description' => 'Bilik latihan komputer dilengkapi dengan PC berprestasi tinggi untuk kursus sistem digital.',
            'equipment' => '25 Unit PC Workstation, Dual Screen Display, Smart Board, Rangkaian Fiber LAN',
            'status' => 'available',
        ]);

        $fac4 = Facility::create([
            'name' => 'Auditorium Seri Kencana',
            'category' => 'Auditorium',
            'location' => 'Bangunan Tambahan, Aras G',
            'capacity' => 150,
            'description' => 'Auditorium bergaya teater untuk taklimat khas, seminar, dan tayangan multimedia.',
            'equipment' => 'Kerusi Akustik Bertingkat, Proyektor Pawagam Digital, Audio Surround',
            'status' => 'available',
        ]);

        $fac5 = Facility::create([
            'name' => 'Bilik Perbincangan VIP',
            'category' => 'Bilik Mesyuarat',
            'location' => 'Aras 5, Blok Utama',
            'capacity' => 12,
            'description' => 'Bilik perbincangan khas untuk pengurusan tertinggi dan tetamu jemputan rasmi.',
            'equipment' => 'Meja Kayu Jati, Monitor Smart TV 65", Mesin Kopi Espresso',
            'status' => 'maintenance',
        ]);

        // 4. Seed Leave Requests
        LeaveRequest::create([
            'user_id' => $staff1->id,
            'leave_type' => 'Cuti Rehat',
            'start_date' => '2026-10-12',
            'end_date' => '2026-10-14',
            'total_days' => 3,
            'reason' => 'Urusan peribadi dan pulang ke kampung halaman.',
            'status' => 'pending',
        ]);

        LeaveRequest::create([
            'user_id' => $staff2->id,
            'leave_type' => 'Cuti Kecemasan',
            'start_date' => '2026-10-02',
            'end_date' => '2026-10-03',
            'total_days' => 2,
            'reason' => 'Kecemasan ahli keluarga uzur.',
            'status' => 'approved',
            'admin_remarks' => 'Diluluskan oleh HR. Sila kemaskini dokumen.',
            'approved_by' => $admin2->id,
            'approved_at' => now()->subDays(3),
        ]);

        LeaveRequest::create([
            'user_id' => $staff4->id,
            'leave_type' => 'Cuti Rehat Khas',
            'start_date' => '2026-10-20',
            'end_date' => '2026-10-21',
            'total_days' => 2,
            'reason' => 'Menghadiri majlis konvokesyen adik di USM.',
            'status' => 'pending',
        ]);

        // 5. Seed Medical Certificates
        MedicalCertificate::create([
            'user_id' => $staff1->id,
            'mc_date' => '2026-09-28',
            'end_date' => '2026-09-29',
            'total_days' => 2,
            'clinic_name' => 'Klinik Kesihatan Putrajaya Presint 9',
            'notes' => 'Demam selesema dan migrain.',
            'status' => 'approved',
            'approved_by' => $admin1->id,
            'approved_at' => now()->subDays(8),
        ]);

        MedicalCertificate::create([
            'user_id' => $staff2->id,
            'mc_date' => '2026-10-05',
            'end_date' => '2026-10-06',
            'total_days' => 2,
            'clinic_name' => 'Klinik Menara Cyberjaya',
            'notes' => 'Demam panas dan sakit kepala.',
            'status' => 'pending',
        ]);

        // 6. Seed Facility Bookings
        FacilityBooking::create([
            'user_id' => $staff1->id,
            'facility_id' => $fac1->id,
            'booking_date' => '2026-10-15',
            'start_time' => '09:00',
            'end_time' => '11:30',
            'purpose' => 'Mesyuarat Penyelarasan Sistem e-Gov Bahagian IT',
            'attendees_count' => 20,
            'status' => 'pending',
        ]);

        FacilityBooking::create([
            'user_id' => $staff2->id,
            'facility_id' => $fac2->id,
            'booking_date' => '2026-10-18',
            'start_time' => '08:30',
            'end_time' => '16:30',
            'purpose' => 'Bengkel Laporan Kewangan dan Budget Suku Ke-4',
            'attendees_count' => 120,
            'status' => 'approved',
            'approved_by' => $admin1->id,
            'approved_at' => now()->subDays(1),
        ]);

        FacilityBooking::create([
            'user_id' => $staff3->id,
            'facility_id' => $fac3->id,
            'booking_date' => '2026-10-22',
            'start_time' => '10:00',
            'end_time' => '13:00',
            'purpose' => 'Latihan Keselamatan Siber dan Kesedaran Phishing Staff',
            'attendees_count' => 22,
            'status' => 'approved',
            'approved_by' => $admin2->id,
            'approved_at' => now()->subDays(2),
        ]);

        // 7. Seed MDBB Leave Types and Staff Leave Balances
        $this->call([
            LeaveTypeSeeder::class,
            LeaveBalanceSeeder::class,
        ]);
    }
}
