<?php

namespace Tests\Feature;

use Tests\TestCase;

class QuipuExplorerTest extends TestCase
{
    public function test_home_page_renders_with_updated_identity_and_methodology_modal(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Analizador Etnohistórico del Corpus Quipu')
            ->assertSee('Metodología y Transparencia');
    }

    public function test_summary_endpoint_returns_corpus_stats_and_huanuco_model(): void
    {
        $response = $this->getJson('/api/summary');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stats' => ['total_quipus', 'total_cuerdas', 'cuerdas_con_valor', 'cuerdas_con_color', 'total_colores'],
                'colors',
                'queries',
                'huanuco' => [['cuerda', 'valor', 'color_ascher', 'tramo_comparado', 'servicio_1549', 'destino_1549', 'ambito_1549']],
                'huanucoSpacing',
                'glossary',
            ]);
    }

    public function test_analysis_overview_accounts_for_all_quipus_transparently(): void
    {
        $response = $this->getJson('/api/analysis/overview?minScore=55');
        $response->assertStatus(200);

        $data = $response->json();
        $t = $data['transparency'];

        $this->assertSame($t['total_quipus'], $t['evaluable_count'] + $t['non_evaluable_count']);
        $this->assertCount(5, $data['top5']);
        $this->assertNotNull($data['comparison_5_vs_6']);
    }

    public function test_permutation_test_is_deterministic_for_same_quipu_and_iterations(): void
    {
        $overview = $this->getJson('/api/analysis/overview?minScore=55')->json();
        $topQu = $overview['top5'][0]['codigo_qu'];

        $first = $this->getJson("/api/analysis/permutation/{$topQu}?iterations=100");
        $second = $this->getJson("/api/analysis/permutation/{$topQu}?iterations=100");

        $first->assertStatus(200);
        $second->assertStatus(200);

        $this->assertSame($first->json('seed'), $second->json('seed'));
        $this->assertSame($first->json('p_value'), $second->json('p_value'));
        $this->assertSame($first->json('shuffled_mean'), $second->json('shuffled_mean'));
    }

    public function test_top5_batch_permutations_and_quipu_detail_analysis(): void
    {
        $batch = $this->getJson('/api/analysis/top5-permutations?iterations=100');
        $batch->assertStatus(200);
        $this->assertCount(5, $batch->json('items'));

        $topQu = $batch->json('items.0.codigo_qu');
        $detail = $this->getJson("/api/quipu/{$topQu}");
        $detail->assertStatus(200)
            ->assertJsonPath('analysis.evaluable', true)
            ->assertJsonStructure(['quipu', 'cords', 'analysis' => ['score', 'split_index', 'block_a_sum', 'block_b_sum']]);
    }

    public function test_sql_console_enforces_read_only_security(): void
    {
        $this->postJson('/api/sql', ['sql' => 'DELETE FROM quipus'])
            ->assertStatus(400);

        $this->postJson('/api/sql', ['sql' => 'SELECT 1; DROP TABLE quipus'])
            ->assertStatus(400);

        $this->postJson('/api/sql', ['sql' => 'PRAGMA writable_schema = ON'])
            ->assertStatus(400);

        $this->postJson('/api/sql', ['sql' => 'SELECT COUNT(*) AS total FROM quipus'])
            ->assertStatus(200)
            ->assertJsonPath('total', 1);
    }

    public function test_quipus_endpoint_returns_filtered_list(): void
    {
        $response = $this->getJson('/api/quipus?q=&minCords=0');

        $response->assertStatus(200)
            ->assertJsonStructure(['total', 'items'])
            ->assertJsonPath('total', 600);
    }

    public function test_analysis_export_streams_csv(): void
    {
        $response = $this->get('/api/analysis/export?minScore=55');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
    }
}
