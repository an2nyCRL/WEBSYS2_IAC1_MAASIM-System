<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_can_export_the_report_as_a_csv_download(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create(['name' => 'Export Test Client']);
        Asset::factory()->for(Project::factory()->for($client))->for($client)->create();

        $response = $this->actingAs($admin)->get(route('reports.export'));

        $response->assertOk()->assertDownload();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Section,Name,Count', $csv);
        $this->assertStringContainsString('Summary,"Assets created"', $csv);
        $this->assertStringContainsString('Client,"Export Test Client"', $csv);
    }

    public function test_spreadsheet_formulas_in_names_are_neutralised(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create(['name' => '=HYPERLINK("http://example.test")']);
        Asset::factory()->for(Project::factory()->for($client))->for($client)->create();

        $csv = $this->actingAs($admin)->get(route('reports.export'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK(", $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv);
    }

    public function test_users_without_report_access_cannot_export(): void
    {
        $representative = User::factory()->clientRep()->create();

        $this->actingAs($representative)->get(route('reports.export'))->assertForbidden();
    }

    #[TestWith(["\n=1+1"])]
    #[TestWith(['  =1+1'])]
    #[TestWith(['＝1+1'])]
    #[TestWith(['＋1+1'])]
    #[TestWith(['－1+1'])]
    #[TestWith(['＠SUM(1,1)'])]
    public function test_export_neutralises_formula_starters_after_whitespace_and_in_other_locales(string $name): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create(['name' => $name]);

        $response = $this->actingAs($admin)->get(route('reports.export'))->assertOk();

        $csv = fopen('php://temp', 'w+');
        fwrite($csv, $response->streamedContent());
        rewind($csv);
        $clientName = null;
        while (($row = fgetcsv($csv, 0, ',', '"', '')) !== false) {
            if ($row[0] === 'Client') {
                $clientName = $row[1];
            }
        }
        fclose($csv);

        $this->assertSame("'".$name, $clientName);
    }

    public function test_default_report_period_covers_ninety_calendar_days_including_today(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        Asset::factory()->for($project)->create(['created_at' => '2026-09-11 23:59:59']);
        Asset::factory()->for($project)->create(['created_at' => '2026-09-12 00:00:00']);

        $this->actingAs($admin)->get(route('reports.index'))->assertOk()
            ->assertViewHas('from', fn ($from) => $from->toDateString() === '2026-09-12')
            ->assertViewHas('to', fn ($to) => $to->toDateString() === '2026-12-10')
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 1);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('reports.export'))->assertRedirect(route('login'));
    }
}
