<?php

namespace Tests\Feature;

use App\Models\Pembeli;
use Tests\TestCase;

class AuthLogoutTest extends TestCase
{
    public function test_pembeli_can_logout(): void
    {
        $pembeli = new Pembeli([
            'nama_pembeli' => 'Pembeli Uji',
            'email' => 'pembeli@example.com',
        ]);
        $pembeli->id_pembeli = 1;

        $response = $this
            ->actingAs($pembeli, 'pembeli')
            ->post('/logout');

        $response->assertRedirect(route('katalog'));
        $this->assertGuest('pembeli');
    }
}
