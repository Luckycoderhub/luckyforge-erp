<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DashboardUiAndChartingTest extends TestCase
{
    use RefreshDatabase;

    public function test_executive_dashboard_renders_chart_options_from_live_telemetry(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Current ERP operational workload by module');
        $response->assertSee('data-chart-options', false);
        $response->assertSee('Operational workload');
    }

    public function test_chart_component_keeps_options_in_json_script_data(): void
    {
        $options = [
            'chart' => ['type' => 'bar'],
            'series' => [['name' => 'Open items', 'data' => [3, 5]]],
            'xaxis' => ['categories' => ['Projects', 'Orders']],
            'title' => ['text' => '</script><script>alert(1)</script>'],
        ];

        $html = Blade::render('<x-apex-chart :options="$options" label="Workload chart" />', compact('options'));

        $this->assertStringContainsString('x-data="erpApexChart"', $html);
        $this->assertStringContainsString('type="application/json" data-chart-options', $html);
        $this->assertStringNotContainsString('x-data="{', $html);
        $this->assertStringNotContainsString('</script><script>alert', $html);

        $this->assertSame(
            $options,
            json_decode($this->chartOptionsScript($html), true, flags: JSON_THROW_ON_ERROR)
        );
    }

    private function chartOptionsScript(string $html): string
    {
        $matched = preg_match(
            '/<script type="application\/json" data-chart-options>(.*?)<\/script>/s',
            $html,
            $matches
        );

        $this->assertSame(1, $matched, 'Chart options must be emitted in a JSON script element.');

        return $matches[1];
    }
}
