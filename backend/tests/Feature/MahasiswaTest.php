<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BeasiswaScore;
use App\Models\Mahasiswa;

class MahasiswaTest extends ApiTestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->assertErrorEnvelope($this->getJson('/api/v1/mahasiswas'), 401);
    }

    public function test_index_returns_paginated_students_with_scores(): void
    {
        $this->makeMahasiswa(['nama' => 'Andi Wijaya', 'nim' => '1111111111', 'ipk' => 3.1, 'penghasilan_ortu' => 3_250_000]);
        Mahasiswa::factory()->create(['nama' => 'Budi Pratama', 'nim' => '2222222222']);
        $this->makeMahasiswa(['nama' => 'Citra Lestari', 'nim' => '3333333333']);

        $response = $this->actingAsAdmin()->getJson('/api/v1/mahasiswas?per_page=2');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.nama', 'Andi Wijaya')
            ->assertJsonStructure([
                'data' => [[
                    'id', 'nama', 'nama_pt', 'nim', 'alamat', 'telp',
                    'ipk', 'penghasilan_ortu', 'score', 'created_at', 'updated_at',
                ]],
            ]);

        $this->assertNull($response->json('data.1.score'));
        $this->assertSame(75, $response->json('data.0.score.score'));
    }

    public function test_index_searches_by_name_nim_and_campus(): void
    {
        Mahasiswa::factory()->create([
            'nama' => 'Budi Santoso',
            'nim' => '9000000001',
            'nama_pt' => 'Universitas Indonesia',
        ]);
        Mahasiswa::factory()->create([
            'nama' => 'Siti Aminah',
            'nim' => '9000000002',
            'nama_pt' => 'Institut Teknologi Bandung',
        ]);

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?q=Budi')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama', 'Budi Santoso');

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?q=9000000002')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Siti Aminah');

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?q=Institut')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama', 'Siti Aminah');
    }

    public function test_index_filters_by_ipk_and_income(): void
    {
        Mahasiswa::factory()->create(['nama' => 'IPK Rendah', 'ipk' => 2.4, 'penghasilan_ortu' => 8_000_000, 'nim' => '9100000001']);
        Mahasiswa::factory()->create(['nama' => 'IPK Tinggi', 'ipk' => 3.8, 'penghasilan_ortu' => 2_000_000, 'nim' => '9100000002']);
        Mahasiswa::factory()->create(['nama' => 'IPK Sedang', 'ipk' => 3.1, 'penghasilan_ortu' => 5_000_000, 'nim' => '9100000003']);

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?ipk_min=3.5')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama', 'IPK Tinggi');

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?penghasilan_max=2500000')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama', 'IPK Tinggi');
    }

    public function test_index_sorts_by_whitelisted_columns(): void
    {
        Mahasiswa::factory()->create(['nama' => 'C Mahasiswa', 'ipk' => 2.5, 'nim' => '9200000001']);
        Mahasiswa::factory()->create(['nama' => 'A Mahasiswa', 'ipk' => 3.9, 'nim' => '9200000002']);
        Mahasiswa::factory()->create(['nama' => 'B Mahasiswa', 'ipk' => 3.0, 'nim' => '9200000003']);

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?sort=ipk&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'A Mahasiswa')
            ->assertJsonPath('data.2.nama', 'C Mahasiswa');

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?sort=invalid')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'A Mahasiswa');
    }

    public function test_per_page_is_clamped(): void
    {
        Mahasiswa::factory()->count(3)->create();

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?per_page=500')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_admin_can_create_student_and_score_is_generated(): void
    {
        $response = $this->actingAsAdmin()
            ->postJson('/api/v1/mahasiswas', $this->mahasiswaPayload());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Data mahasiswa berhasil disimpan.')
            ->assertJsonPath('data.nim', '1234567890')
            ->assertJsonPath('data.score.score', 75);

        $this->assertDatabaseHas('mahasiswas', ['nim' => '1234567890']);
        $this->assertDatabaseCount('beasiswa_scores', 1);

        $score = BeasiswaScore::query()->firstOrFail();
        $this->assertSame(75.0, (float) $score->score);
        $this->assertCount(12, $score->detail['rules']);
    }

    public function test_operator_can_create_student(): void
    {
        $this->actingAsOperator()
            ->postJson('/api/v1/mahasiswas', $this->mahasiswaPayload(['nim' => '5555555555']))
            ->assertCreated();
    }

    public function test_user_without_create_permission_is_forbidden(): void
    {
        $user = $this->userWithPermissions(['mahasiswa-list']);

        $this->assertErrorEnvelope(
            $this->actingAs($user, 'sanctum')->postJson('/api/v1/mahasiswas', $this->mahasiswaPayload()),
            403,
        );
    }

    public function test_create_requires_valid_payload(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/mahasiswas', []);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('message', 'Validasi gagal.')
            ->assertJsonValidationErrors([
                'nama', 'nama_pt', 'nim', 'alamat', 'telp', 'ipk', 'penghasilan_ortu',
            ]);
    }

    public function test_create_rejects_invalid_values(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/mahasiswas', $this->mahasiswaPayload([
            'nim' => '',
            'ipk' => 4.5,
            'penghasilan_ortu' => -1000,
            'telp' => 'abc',
            'nama' => str_repeat('a', 81),
        ]));

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonValidationErrors([
            'nim', 'ipk', 'penghasilan_ortu', 'telp', 'nama',
        ]);
        $response->assertJsonPath('errors.ipk.0', 'IPK harus antara 0 dan 4.');
        $response->assertJsonPath('errors.telp.0', 'Nomor telepon tidak valid.');
    }

    public function test_create_rejects_duplicate_nim(): void
    {
        Mahasiswa::factory()->create(['nim' => '7777777777']);

        $response = $this->actingAsAdmin()
            ->postJson('/api/v1/mahasiswas', $this->mahasiswaPayload(['nim' => '7777777777']));

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.nim.0', 'NIM sudah terdaftar.');
    }

    public function test_show_returns_student_with_score_detail(): void
    {
        $mahasiswa = $this->makeMahasiswa(['nama' => 'Detail Mahasiswa', 'ipk' => 3.1, 'penghasilan_ortu' => 3_250_000]);

        $this->actingAsAdmin()
            ->getJson("/api/v1/mahasiswas/{$mahasiswa->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $mahasiswa->id)
            ->assertJsonPath('data.nama', 'Detail Mahasiswa')
            ->assertJsonPath('data.score.score', 75);
    }

    public function test_show_missing_student_returns_404(): void
    {
        $this->assertErrorEnvelope($this->actingAsAdmin()->getJson('/api/v1/mahasiswas/999999'), 404);
    }

    public function test_update_recalculates_score(): void
    {
        $mahasiswa = $this->makeMahasiswa(['nim' => '8888888888']);

        $response = $this->actingAsAdmin()->putJson(
            "/api/v1/mahasiswas/{$mahasiswa->id}",
            $this->mahasiswaPayload(['nim' => '8888888888', 'ipk' => 1.5]),
        );

        $response->assertOk()
            ->assertJsonPath('message', 'Data mahasiswa berhasil diperbarui.')
            ->assertJsonPath('data.ipk', 1.5)
            ->assertJsonPath('data.score.score', 15);

        $this->assertDatabaseCount('beasiswa_scores', 1);
        $this->assertSame(15.0, (float) BeasiswaScore::query()->firstOrFail()->score);
    }

    public function test_update_keeps_own_nim_unique_rule(): void
    {
        $mahasiswa = $this->makeMahasiswa(['nim' => '8888888889']);

        $this->actingAsAdmin()
            ->putJson("/api/v1/mahasiswas/{$mahasiswa->id}", $this->mahasiswaPayload(['nim' => '8888888889']))
            ->assertOk();
    }

    public function test_delete_removes_student_and_score(): void
    {
        $mahasiswa = $this->makeMahasiswa();

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/mahasiswas/{$mahasiswa->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Data mahasiswa berhasil dihapus.');

        $this->assertDatabaseCount('mahasiswas', 0);
        $this->assertDatabaseCount('beasiswa_scores', 0);
    }

    public function test_operator_cannot_delete_student(): void
    {
        $mahasiswa = $this->makeMahasiswa();

        $this->assertErrorEnvelope(
            $this->actingAsOperator()->deleteJson("/api/v1/mahasiswas/{$mahasiswa->id}"),
            403,
        );

        $this->assertDatabaseCount('mahasiswas', 1);
    }

    public function test_export_streams_xlsx_and_honors_search_filter(): void
    {
        Mahasiswa::factory()->create(['nama' => 'Ekspor Satu', 'nim' => '9300000001']);
        Mahasiswa::factory()->create(['nama' => 'Ekspor Dua', 'nim' => '9300000002']);

        $response = $this->actingAsAdmin()->get('/api/v1/mahasiswas/export?q=Ekspor');

        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $response->headers->get('content-type'),
        );
        $this->assertStringContainsString(
            '.xlsx',
            (string) $response->headers->get('content-disposition'),
        );
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_export_requires_report_permission(): void
    {
        $user = $this->userWithPermissions(['mahasiswa-list']);

        $this->assertErrorEnvelope(
            $this->actingAs($user, 'sanctum')->get('/api/v1/mahasiswas/export'),
            403,
        );
    }
}
