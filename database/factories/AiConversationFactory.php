<?php

namespace Database\Factories;

use App\Models\AiConversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiConversation>
 */
class AiConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titles = [
            'Perbualan Baharu',
            'Pertanyaan Cuti Tahunan',
            'Maklumat Faedah Pekerja',
            'Soalan Mengenai Jadual Kerja',
            'Bantuan Borang Permohonan',
            'Penerangan Polisi Syarikat',
            'Semakan Status Permohonan',
            'Pertanyaan Gaji dan Elaun',
        ];

        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement($titles),
        ];
    }
}
