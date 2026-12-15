<?php

use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\User;
use Livewire\Volt\Volt;

test('staff can book available facility', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $facility = Facility::create([
        'name' => 'Bilik Mesyuarat Perdana',
        'category' => 'Bilik Mesyuarat',
        'location' => 'Aras 3',
        'capacity' => 20,
        'status' => 'available',
    ]);

    $bookingDate = now()->addDays(5)->format('Y-m-d');

    Volt::actingAs($user)
        ->test('staff.facilities')
        ->set('selected_facility', $facility)
        ->set('booking_date', $bookingDate)
        ->set('start_time', '09:00')
        ->set('end_time', '11:00')
        ->set('purpose', 'Mesyuarat Projek Khas e-Gov')
        ->set('attendees_count', 15)
        ->call('submitBooking')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('facility_bookings', [
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'status' => 'pending',
    ]);
});

test('prevents double booking for overlapping facility time', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $facility = Facility::create([
        'name' => 'Dewan Main Hall',
        'category' => 'Dewan',
        'location' => 'Blok A',
        'capacity' => 100,
        'status' => 'available',
    ]);

    $bookingDate = now()->addDays(5)->format('Y-m-d');

    // Existing approved booking
    FacilityBooking::create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'booking_date' => $bookingDate,
        'start_time' => '09:00',
        'end_time' => '12:00',
        'purpose' => 'Program Taklimat Awam',
        'status' => 'approved',
    ]);

    // Second booking attempt overlapping with 09:00 - 12:00
    Volt::actingAs($user)
        ->test('staff.facilities')
        ->set('selected_facility', $facility)
        ->set('booking_date', $bookingDate)
        ->set('start_time', '10:00')
        ->set('end_time', '11:30')
        ->set('purpose', 'Sesi Perbincangan')
        ->call('submitBooking')
        ->assertSet('errorMessage', 'Terdapat pertindihan masa tempahan pada tarikh dan waktu yang dipilih. Sila pilih waktu lain.');
});
