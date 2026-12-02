<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BeasiswaScore;
use App\Models\Mahasiswa;

class BeasiswaScoreTest extends ApiTestCase
{
    public function test_index_requires_permission(): void
    {
        $this->assertErrorEnvelope($this->getJson('/api/v1/beasiswa-scores'), 401);

        $user = $this->userWithPermissions(['mahasiswa-list']);

        $this->assertErrorEnvelope(
            $this->actingAs($user, 'sanctum')->getJson('/api/v1/beasiswa-scores'),
            403,
        );
    }

    public function test_index_returns_ranked_scores_with_pagination(): void
    {
        $this->makeMahasiswa(['nama' => 'Skor Terbaik', 'nim' => '9400000001', 'ipk' => 4.0, 'penghasilan_ortu' => 2_000_000]);
        $this->makeMahasiswa(['nama' => 'Skor Menengah', 'nim' => '9400000002', 'ipk' => 3.1, 'penghasilan_ortu' => 3_250_000]);
        $this->makeMahasiswa(['nama' => 'Skor Rendah', 'nim' => '9400000003', 'ipk' => 1.5, 'penghasilan_ortu' => 2_000_000]);

        $response = $this->actingAsAdmin()->getJson('/api/v1/beasiswa-scores?per_page=2');

        $response->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.rank', 1)
            ->assertJsonPath('data.0.score', 95)
            ->assertJsonPath('data.0.mahasiswa.nama', 'Skor Terbaik')
            ->assertJsonPath('data.1.rank', 2)
            ->assertJsonPath('data.1.score', 75)
            ->assertJsonStructure([
                'data' => [[
                    'id', 'score', 'rank', 'detail', 'calculated_at', 'mahasiswa',
                ]],
            ]);

        $this->assertCount(12, $response->json('data.0.detail.rules'));

        $this->actingAsAdmin()
            ->getJson('/api/v1/beasiswa-scores?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('data.0.rank', 3)
            ->assertJsonPath('data.0.score', 20);
    }

    public function test_index_searches_by_student_data(): void
    {
        $this->makeMahasiswa(['nama' => 'Kandidat Kuat', 'nim' => '9500000001']);
        $this->makeMahasiswa(['nama' => 'Kandidat Lain', 'nim' => '9500000002']);

        $this->actingAsOperator()
            ->getJson('/api/v1/beasiswa-scores?q=Kandidat Kuat')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.mahasiswa.nama', 'Kandidat Kuat');
    }

    public function test_admin_can_recalculate_all_scores(): void
    {
        $this->makeMahasiswa(['nim' => '9600000001']);
        $this->makeMahasiswa(['nim' => '9600000002']);

        $this->actingAsAdmin()
            ->postJson('/api/v1/beasiswa-scores/recalculate')
            ->assertOk()
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('message', 'Perhitungan selesai untuk 2 mahasiswa.');
    }

    public function test_operator_can_recalculate(): void
    {
        $this->makeMahasiswa();

        $this->actingAsOperator()
            ->postJson('/api/v1/beasiswa-scores/recalculate')
            ->assertOk()
            ->assertJsonPath('data.count', 1);
    }

    public function test_recalculate_requires_calculate_permission(): void
    {
        $user = $this->userWithPermissions(['beasiswa-list']);

        $this->assertErrorEnvelope(
            $this->actingAs($user, 'sanctum')->postJson('/api/v1/beasiswa-scores/recalculate'),
            403,
        );
    }

    public function test_recalculate_updates_scores_when_student_data_changes(): void
    {
        $mahasiswa = $this->makeMahasiswa([
            'nim' => '9700000001',
            'ipk' => 1.5,
            'penghasilan_ortu' => 2_000_000,
        ]);

        $this->assertSame(20.0, (float) BeasiswaScore::query()->firstOrFail()->score);

        Mahasiswa::query()->whereKey($mahasiswa->id)->update([
            'ipk' => 4.0,
            'penghasilan_ortu' => 2_000_000,
        ]);

        $this->actingAsAdmin()
            ->postJson('/api/v1/beasiswa-scores/recalculate')
            ->assertOk()
            ->assertJsonPath('data.count', 1);

        $this->assertSame(95.0, (float) BeasiswaScore::query()->firstOrFail()->score);
        $this->assertSame(1, BeasiswaScore::query()->count());
    }

    public function test_export_streams_xlsx(): void
    {
        $this->makeMahasiswa(['nim' => '9800000001']);
        $this->makeMahasiswa(['nim' => '9800000002']);

        $response = $this->actingAsOperator()->get('/api/v1/beasiswa-scores/export');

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
        $user = $this->userWithPermissions(['beasiswa-list']);

        $this->assertErrorEnvelope(
            $this->actingAs($user, 'sanctum')->get('/api/v1/beasiswa-scores/export'),
            403,
        );
    }

    public function test_score_is_cascaded_when_student_is_deleted(): void
    {
        $mahasiswa = $this->makeMahasiswa();

        $this->assertDatabaseCount('beasiswa_scores', 1);

        $mahasiswa->delete();

        $this->assertDatabaseCount('beasiswa_scores', 0);
    }
}
