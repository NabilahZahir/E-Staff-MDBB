<?php

namespace Database\Factories;

use App\Models\AiConversation;
use App\Models\AiMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiMessage>
 */
class AiMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $userMessages = [
            'Boleh saya mohon cuti tahunan minggu hadapan?',
            'Apakah syarat untuk memohon cuti sakit?',
            'Berapa baki cuti rehat saya?',
            'Bagaimana cara untuk mengemaskini maklumat peribadi?',
            'Adakah terdapat borang permohonan kemudahan pejabat?',
            'Saya ingin tanya tentang elaun perjalanan.',
            'Tolong terangkan prosedur untuk membuat aduan.',
            'Apakah waktu pejabat pada hari Jumaat?',
        ];

        $assistantMessages = [
            'Boleh. Sila kemukakan permohonan cuti melalui sistem sekurang-kurangnya 3 hari bekerja lebih awal.',
            'Untuk cuti sakit, anda perlu mengemukakan sijil doktor dalam masa 48 jam.',
            'Baki cuti anda boleh disemak di halaman profil dalam sistem HR.',
            'Maklumat peribadi boleh dikemaskini melalui bahagian "Profil Saya" dalam portal pekerja.',
            'Ya, borang permohonan kemudahan tersedia di bahagian "Perkhidmatan" dalam sistem.',
            'Elaun perjalanan tertakluk kepada kadar yang ditetapkan oleh Jabatan Kewangan.',
            'Untuk membuat aduan, sila isi borang aduan yang terdapat di bahagian "Aduan & Maklum Balas".',
            'Waktu pejabat pada hari Jumaat adalah dari 8:00 pagi hingga 5:00 petang dengan rehat pada 12:30 hingga 2:30 tengahari.',
        ];

        $role = fake()->randomElement(['user', 'assistant']);

        return [
            'conversation_id' => AiConversation::factory(),
            'role' => $role,
            'content' => $role === 'user'
                ? fake()->randomElement($userMessages)
                : fake()->randomElement($assistantMessages),
        ];
    }
}
