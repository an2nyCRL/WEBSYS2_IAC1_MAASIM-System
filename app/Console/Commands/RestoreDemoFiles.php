<?php

namespace App\Console\Commands;

use App\Support\MediaStorage;
use Illuminate\Console\Command;

class RestoreDemoFiles extends Command
{
    protected $signature = 'maasim:restore-demo-files';

    protected $description = 'Upload any missing demo sample files to the configured media disk (safe to re-run).';

    public function handle(): int
    {
        $manifestPath = database_path('seed-assets/manifest.json');
        $manifest = json_decode(file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
        $disk = MediaStorage::disk();
        $restored = 0;

        foreach ($manifest as $sample) {
            $target = 'assets/demo/'.$sample['filename'];

            if ($disk->exists($target)) {
                continue;
            }

            $disk->put($target, file_get_contents(database_path('seed-assets/'.$sample['filename'])));
            $restored++;
            $this->line('Restored '.$target);
        }

        $this->info($restored === 0
            ? 'All demo files already exist on the "'.MediaStorage::diskName().'" disk.'
            : "Restored {$restored} demo file(s) to the \"".MediaStorage::diskName().'" disk.');

        return self::SUCCESS;
    }
}
