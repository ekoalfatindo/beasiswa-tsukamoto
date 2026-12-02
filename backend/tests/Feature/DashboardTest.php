<?php

declare(strict_types=1);

namespace Tests\Feature;

class DashboardTest extends ApiTestCase
{
    public function test_dashboard_requires_authentication(): void
    {
        $this->assertErrorEnvelope($this->getJson('/api/v1/dashboard'), 401);
    }

    public function test_dashboard_summarizes_students_and_scores(): void
    {
        $this->makeMahasiswa([
            'nama' => 'Mahasiswa Prioritas',
            'nim' => '9910000001',
            'ipk' => 3.6,
            'penghasilan_ortu' => 2_000_000,
        ]);
        $this->makeMahasiswa([
            'nama' => 'Mahasiswa Reguler',
            'nim' => '9910000002',
            'ipk' => 2.8,
            'penghasilan_ortu' => 5_000_000,
        ]);

        $response = $this->actingAsAdmin()->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stats.total_mahasiswa', 2)
            ->assertJsonPath('data.stats.ipk_tinggi', 1)
            ->assertJsonPath('data.stats.penghasilan_prioritas', 1)
            ->assertJsonPath('data.stats.sudah_dihitung', 2)
            ->assertJsonPath('data.stats.rata_rata_skor', 75)
            ->assertJsonPath('data.score_distribution.0.count', 0)
            ->assertJsonPath('data.score_distribution.2.count', 1)
            ->assertJsonPath('data.score_distribution.4.count', 1)
            ->assertJsonPath('data.top_scores.0.rank', 1)
            ->assertJsonPath('data.top_scores.0.score', 95)
            ->assertJsonPath('data.top_scores.0.mahasiswa.nama', 'Mahasiswa Prioritas')
            ->assertJsonPath('data.top_scores.1.rank', 2)
            ->assertJsonStructure([
                'data' => [
                    'stats',
                    'score_distribution' => [['label', 'count']],
                    'top_scores' => [['rank', 'score', 'mahasiswa']],
                    'recent_mahasiswa',
                    'last_calculated_at',
                ],
            ]);

        $this->assertNotNull($response->json('data.last_calculated_at'));

        $recent = array_column($response->json('data.recent_mahasiswa'), 'nama');
        sort($recent);
        $this->assertSame(['Mahasiswa Prioritas', 'Mahasiswa Reguler'], $recent);
    }

    public function test_dashboard_is_available_to_operator(): void
    {
        $this->actingAsOperator()
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.total_mahasiswa', 0)
            ->assertJsonPath('data.stats.rata_rata_skor', 0)
            ->assertJsonPath('data.last_calculated_at', null);
    }

    public function test_top_scores_are_limited_and_ties_are_stable(): void
    {
        foreach (range(1, 6) as $index) {
            $this->makeMahasiswa([
                'nama' => "Mahasiswa {$index}",
                'nim' => '99200000'.$index,
                'ipk' => 2.8,
                'penghasilan_ortu' => 5_000_000,
            ]);
        }

        $response = $this->actingAsAdmin()->getJson('/api/v1/dashboard');

        $response->assertOk();
        $this->assertCount(5, $response->json('data.top_scores'));
        $this->assertSame(55, $response->json('data.stats.rata_rata_skor'));
        $this->assertSame(
            [1, 2, 3, 4, 5],
            array_column($response->json('data.top_scores'), 'rank'),
        );
    }
}
