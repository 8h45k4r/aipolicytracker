<?php

namespace Tests\Feature;

use App\Services\ExternalData\ExternalDataset;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SyncMitRiskCommandTest extends TestCase
{
    private string $original;

    protected function setUp(): void
    {
        parent::setUp();
        $this->original = File::get(base_path(ExternalDataset::MIT_RISK));
    }

    protected function tearDown(): void
    {
        File::put(base_path(ExternalDataset::MIT_RISK), $this->original);
        parent::tearDown();
    }

    public function test_each_domain_keeps_its_own_name_and_subdomains(): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Domain Taxonomy v4');
        $sheet->fromArray([
            ['', '1. Discrimination', 'Discrimination & Toxicity', 'Unequal treatment and toxic content.'],
            ['', '', '', '1.1', 'Unfair discrimination', 'Unequal treatment of individuals or groups.'],
            ['', '', '', '1.2', 'Exposure to toxic content', 'Harmful or offensive content.'],
            ['', '2. Privacy', 'Privacy & Security', 'Leaks and attacks.'],
            ['', '', '', '2.1', 'Compromise of privacy', 'Leaking personal information.'],
            ['', '7. AI system safety', 'AI system safety, failures, & limitations', 'Systems that fail.'],
            ['', '', '', '7.1', 'AI pursuing its own goals', 'Goals in conflict with human values.'],
        ]);
        $file = tempnam(sys_get_temp_dir(), 'mit').'.xlsx';
        (new Xlsx($book))->save($file);

        $this->artisan('external:sync-mit-risk', ['--file' => $file])->assertSuccessful();
        @unlink($file);

        $domains = json_decode(File::get(base_path(ExternalDataset::MIT_RISK)), true)['domains'];
        $this->assertSame(['1', '2', '7'], array_column($domains, 'id'));
        $this->assertSame('Discrimination & Toxicity', $domains[0]['name']);
        $this->assertSame(['1.1', '1.2'], array_column($domains[0]['subdomains'], 'id'));
        $this->assertSame(['2.1'], array_column($domains[1]['subdomains'], 'id'));
        $this->assertSame(['7.1'], array_column($domains[2]['subdomains'], 'id'));
    }
}
