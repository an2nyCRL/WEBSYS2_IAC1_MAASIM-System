<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->assertStringContainsString('Section,Name,Assets', $csv);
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('reports.export'))->assertRedirect(route('login'));
    }
}
