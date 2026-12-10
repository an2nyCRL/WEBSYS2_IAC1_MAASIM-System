<?php

namespace Database\Seeders;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetVersion;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Support\MediaStorage;
use App\Support\ValidPasswordInput;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Formatter\OutputFormatter;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->exists() || Client::query()->exists()) {
            $this->command?->warn('Demo seeding skipped: this database already contains records. Use a separate empty database for the demo.');
            $this->command?->line('Missing sample images? Run: php artisan maasim:restore-demo-files');

            return;
        }

        $plainPassword = $this->demoPassword();
        $manifest = json_decode(file_get_contents(database_path('seed-assets/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($manifest as $sample) {
            MediaStorage::disk()->put('assets/demo/'.$sample['filename'], file_get_contents(database_path('seed-assets/'.$sample['filename'])));
        }

        $this->command?->info('MAASIM demo: creating people, clients, brands, tags, and project assignments...');

        DB::transaction(function () use ($manifest, $plainPassword): void {
            $password = Hash::make($plainPassword);
            $credentials = ['password' => $password];

            User::factory()->admin()->create($credentials + ['name' => 'Alex Morgan', 'email' => 'admin@maasim.test']);
            $manager = User::factory()->accountManager()->create($credentials + ['name' => 'Mara Santos', 'email' => 'manager@maasim.test']);
            $managers = User::factory()->count(3)->accountManager()->create($credentials)->prepend($manager);
            $designer = User::factory()->leadDesigner()->create($credentials + ['name' => 'Enzo Rivera', 'email' => 'designer@maasim.test']);
            $designers = User::factory()->count(24)->leadDesigner()->create($credentials)->prepend($designer);
            $representative = User::factory()->clientRep()->create($credentials + ['name' => 'Isabel Reyes', 'email' => 'client@maasim.test']);
            $representatives = User::factory()->count(17)->clientRep()->create($credentials)->prepend($representative);
            $developer = User::factory()->apiDeveloper()->create($credentials + ['name' => 'Northstar Ad Integration', 'email' => 'developer@maasim.test']);
            User::factory()->pending()->create($credentials + ['name' => 'New Team Member', 'email' => 'pending@maasim.test']);

            $tagNames = [
                'campaign_season' => ['summer 2026', 'holiday 2026', 'back to school', 'spring launch', 'q1 campaign', 'q2 campaign', 'q3 campaign', 'q4 campaign'],
                'format' => ['png', 'jpg', 'pdf', 'mp4', 'webp'],
                'usage_rights' => ['web only', 'print only', 'social media', 'broadcast', 'internal use', 'worldwide'],
                'general' => ['logo', 'banner', 'teaser', 'brand guide', 'poster', 'packaging', 'social post', 'email header', 'billboard', 'icon', 'mascot', 'product shot', 'promo', 'explainer', 'storyboard', 'template', 'infographic', 'landing page', 'print-ready', 'vector', 'brand launch'],
            ];
            $tagIds = [];
            $seasonTags = [];

            foreach ($tagNames as $type => $names) {
                foreach ($names as $name) {
                    $tag = Tag::factory()->create(['name' => $name, 'type' => $type]);
                    $tagIds[$name] = $tag->id;
                    if ($type === 'campaign_season') {
                        $seasonTags[] = $tag->id;
                    }
                }
            }

            $accounts = [
                ['Northstar Creative Group', 'Northstar Studio', 'Northstar Events'],
                ['Verdant Collective', 'Verdant Botanics', 'Verdant Living'],
                ['Signal Technologies', 'Signal Audio', 'Signal Home'],
                ['Daybreak Hospitality', 'Daybreak Coffee', 'Daybreak Roastery'],
                ['Coastline Retail', 'Coastline Collective', 'Coastline Outdoors'],
                ['Nightshift Innovations', 'Nightshift Labs', 'Nightshift Digital'],
                ['Everyday Brands', 'Everyday Goods', 'Everyday Home'],
                ['Forma Lifestyle', 'Forma Athletics', 'Forma Wellness'],
                ['Arc and Field Partners', 'Arc & Field', 'Vista Creative'],
                ['Common Ground Group', 'Common Ground', 'Hearth & Table'],
            ];
            $campaigns = ['Brand identity', 'Summer campaign', 'Product launch', 'Social collection', 'Holiday campaign'];
            $formats = ['Identity artwork', 'Brand guidelines', 'Motion teaser', 'Social banner', 'Poster layout', 'Packaging mockup', 'Email header', 'Billboard artwork', 'Usage guide', 'Promo video'];
            $pdfSlots = [1, 8];
            $videoSlots = [2, 9];
            $projectPlans = [];
            $projectRows = [];
            $createdClients = [];
            $brandNumber = 0;
            $timestamp = now()->toDateTimeString();

            foreach ($accounts as $clientNumber => [$company, $firstBrand, $secondBrand]) {
                $accountManager = $managers[$clientNumber % $managers->count()];
                $client = Client::factory()->create([
                    'name' => $company,
                    'brand_name' => $firstBrand,
                    'account_manager_id' => $accountManager->id,
                    'contact_email' => 'team'.($clientNumber + 1).'@example.test',
                ]);
                $createdClients[$clientNumber] = $client;

                // Home designers: the Client -> Designer (User) -> Asset has-many-through path.
                $homeDesigners = $designers->filter(fn ($d, $i) => $i % count($accounts) === $clientNumber)->values();
                foreach ($homeDesigners as $homeDesigner) {
                    $homeDesigner->update(['client_id' => $client->id]);
                }

                foreach ([$firstBrand, $secondBrand] as $brandOffset => $brandName) {
                    $brand = Brand::factory()->for($client)->create([
                        'name' => $brandName,
                        'description' => 'Demo brand account for '.$company.'.',
                    ]);
                    $brandRepresentative = $brandNumber === 0 ? $representative : $representatives[1 + (($brandNumber - 1) % 17)];
                    $brandRepresentative->brands()->attach($brand);
                    $brandRepresentative->update(['client_id' => $client->id]);

                    if ($brandNumber === 0) {
                        $developer->brands()->attach($brand);
                        $developer->update(['client_id' => $client->id]);
                    }

                    foreach ($campaigns as $campaignNumber => $campaignName) {
                        $projectDesigner = $homeDesigners[($brandOffset * 5 + $campaignNumber) % $homeDesigners->count()];
                        $secondaryDesigner = $designers[($brandNumber + $campaignNumber + 7) % $designers->count()];
                        $name = $brandName.' - '.$campaignName;
                        $project = Project::factory()->for($client)->for($brand)->make([
                            'account_manager_id' => $accountManager->id,
                            'name' => $name,
                            'description' => 'Develop, review, and distribute '.$campaignName.' materials for '.$brandName.'.',
                        ]);

                        $projectRows[] = array_replace(['created_at' => $timestamp, 'updated_at' => $timestamp], $project->getAttributes());
                        $projectPlans[] = compact('name', 'client', 'brand', 'brandName', 'brandNumber', 'brandOffset', 'clientNumber', 'campaignNumber', 'campaignName', 'accountManager', 'projectDesigner', 'secondaryDesigner');
                    }

                    $brandNumber++;
                }
            }

            $this->insertBatches('projects', $projectRows);
            $projects = Project::query()->whereIn('name', array_column($projectRows, 'name'))->get()->keyBy('name');
            $designerAssignments = [];

            foreach ($projectPlans as $plan) {
                $projectId = $projects[$plan['name']]->id;
                foreach (array_unique([$plan['projectDesigner']->id, $plan['secondaryDesigner']->id]) as $designerId) {
                    $designerAssignments[] = [
                        'project_id' => $projectId,
                        'user_id' => $designerId,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }
            }

            $this->insertBatches('project_user', $designerAssignments);
            $this->command?->info('MAASIM demo: 100 projects assigned; preparing 1,000 assets (600 images, 200 PDFs, 200 videos)...');

            $assetPlans = [];
            $assetRows = [];
            $assetNumber = 0;

            foreach ($projectPlans as $plan) {
                $project = $projects[$plan['name']];
                $campaignNumber = $plan['campaignNumber'];

                foreach ($formats as $formatSlot => $formatName) {
                    $assetNumber++;
                    $isPdf = in_array($formatSlot, $pdfSlots, true);
                    $isVideo = in_array($formatSlot, $videoSlots, true);
                    $sampleIndex = match (true) {
                        $isPdf => 12 + (($campaignNumber + $formatSlot) % 2),
                        $isVideo => 14,
                        $formatSlot === 0 && $plan['clientNumber'] === 8 => 8 + $plan['brandOffset'],
                        $formatSlot === 0 && $plan['clientNumber'] === 9 => 10 + $plan['brandOffset'],
                        $formatSlot === 0 => $plan['clientNumber'],
                        default => ($plan['brandNumber'] + $formatSlot) % 12,
                    };
                    $sample = $manifest[$sampleIndex];
                    $state = match (true) {
                        $isPdf => $campaignNumber % 2 === 0 ? 'approved' : 'rejected',
                        $isVideo => $campaignNumber === 1 ? 'pending' : 'approved',
                        default => match (($campaignNumber + $formatSlot) % 5) {
                            1 => 'pending',
                            2 => 'draft',
                            3 => 'expired',
                            4 => 'rejected',
                            default => 'approved',
                        },
                    };
                    $revision = $state === 'approved' && $assetNumber % 15 === 0;
                    $factory = Asset::factory()
                        ->for($project)
                        ->for($plan['client'])
                        ->for($plan['projectDesigner'], 'designer');
                    $factory = match ($state) {
                        'pending' => $factory->pending(),
                        'draft' => $factory->draft(),
                        'rejected' => $factory->rejected(),
                        'expired' => $factory->approved($plan['accountManager'])->expired(),
                        default => $factory->approved($plan['accountManager'])->expiresLater(),
                    };
                    $createdAt = now()->subDays(1 + (($assetNumber * 7) % 90))->subMinutes($assetNumber % 60);
                    $approvedAt = in_array($state, ['approved', 'expired'], true) ? $createdAt->copy()->addHour() : null;
                    $title = $plan['brandName'].' - '.$formatName.' '.sprintf('%02d', $campaignNumber + 1);
                    $asset = $factory->make([
                        'title' => $title,
                        'description' => $formatName.' prepared for the '.$plan['campaignName'].'. Original demonstration artwork; replace with agency files when deploying.',
                        'file_path' => 'assets/demo/'.$sample['filename'],
                        'file_type' => $sample['file_type'],
                        'mime_type' => $sample['mime_type'],
                        'file_size' => filesize(database_path('seed-assets/'.$sample['filename'])),
                        'approved_at' => $approvedAt,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);

                    $assetRows[] = array_replace([
                        'approved_by' => null,
                        'approved_at' => null,
                        'expires_at' => null,
                        'parent_id' => null,
                        'current_version_id' => null,
                        'archived_at' => null,
                    ], $asset->getAttributes(), $revision ? ['status' => AssetStatus::Pending->value, 'version' => 2] : []);
                    $assetPlans[] = [
                        'title' => $title,
                        'sample' => $sample,
                        'state' => $state,
                        'revision' => $revision,
                        'tags' => [
                            $tagIds[pathinfo($sample['filename'], PATHINFO_EXTENSION)],
                            $seasonTags[$campaignNumber],
                            $tagIds[$isVideo ? 'teaser' : ($isPdf ? 'brand guide' : 'brand launch')],
                        ],
                        'designer_id' => $plan['projectDesigner']->id,
                        'manager_id' => $plan['accountManager']->id,
                        'created_at' => $createdAt,
                        'approved_at' => $approvedAt,
                        'file_path' => $asset->file_path,
                        'file_type' => $asset->file_type,
                        'mime_type' => $asset->mime_type,
                        'file_size' => $asset->file_size,
                        'expires_at' => $asset->expires_at,
                    ];
                }
            }

            $this->insertBatches('assets', $assetRows, 'Assets');
            $assetIds = Asset::query()->whereIn('title', array_column($assetRows, 'title'))->pluck('id', 'title');
            $versionRows = [];
            $tagLinks = [];
            $approvedAssetIds = [];

            foreach ($assetPlans as $plan) {
                $assetId = $assetIds[$plan['title']];
                $approved = in_array($plan['state'], ['approved', 'expired'], true);
                $versionFactory = AssetVersion::factory();
                $versionFactory = match ($plan['state']) {
                    'pending' => $versionFactory->pending(),
                    'rejected' => $versionFactory->rejected(),
                    'expired' => $versionFactory->approved()->expired(),
                    'approved' => $versionFactory->approved(),
                    default => $versionFactory,
                };
                $firstVersion = $versionFactory->make([
                    'asset_id' => $assetId,
                    'version' => 1,
                    'uploaded_by' => $plan['designer_id'],
                    'original_name' => $plan['sample']['filename'],
                    'file_path' => $plan['file_path'],
                    'file_type' => $plan['file_type'],
                    'mime_type' => $plan['mime_type'],
                    'file_size' => $plan['file_size'],
                    'approved_by' => $approved ? $plan['manager_id'] : null,
                    'approved_at' => $plan['approved_at'],
                    'expires_at' => $plan['expires_at'],
                    'usage_rights' => 'Demonstration use only. Approved for this brand\'s web, print, and social campaigns until the stated expiry.',
                    'rejection_reason' => $plan['state'] === 'rejected' ? 'Please simplify the layout and check the approved brand colors.' : null,
                    'created_at' => $plan['created_at'],
                    'updated_at' => $plan['created_at'],
                ]);
                $versionRows[] = array_replace(['notes' => null, 'rejection_reason' => null, 'expires_at' => null], $firstVersion->getAttributes());

                if ($approved) {
                    $approvedAssetIds[] = $assetId;
                }

                if ($plan['revision']) {
                    $revision = AssetVersion::factory()->pending()->make([
                        'asset_id' => $assetId,
                        'version' => 2,
                        'uploaded_by' => $plan['designer_id'],
                        'original_name' => 'revision-'.$plan['sample']['filename'],
                        'file_path' => $plan['file_path'],
                        'file_type' => $plan['file_type'],
                        'mime_type' => $plan['mime_type'],
                        'file_size' => $plan['file_size'],
                        'notes' => 'Updated composition awaiting account manager review.',
                        'expires_at' => now()->addMonths(6),
                        'created_at' => $plan['created_at']->copy()->addHours(2),
                        'updated_at' => $plan['created_at']->copy()->addHours(2),
                    ]);
                    $versionRows[] = array_replace(['rejection_reason' => null], $revision->getAttributes());
                }

                foreach (array_unique($plan['tags']) as $tagId) {
                    $tagLinks[] = ['asset_id' => $assetId, 'tag_id' => $tagId];
                }
            }

            $this->command?->info('MAASIM demo: saving versions, tags, and activity history...');
            $this->insertBatches('asset_versions', $versionRows);
            $this->insertBatches('asset_tag', $tagLinks);
            DB::table('assets')->whereIn('id', $approvedAssetIds)->update([
                'current_version_id' => DB::raw('(SELECT asset_versions.id FROM asset_versions WHERE asset_versions.asset_id = assets.id AND asset_versions.version = 1)'),
            ]);

            $versionsByAsset = [];
            foreach (DB::table('asset_versions')->get(['id', 'asset_id', 'version']) as $version) {
                $versionsByAsset[$version->asset_id][$version->version] = $version->id;
            }

            $activityRows = [];
            foreach ($assetPlans as $plan) {
                $assetId = $assetIds[$plan['title']];
                $firstVersionId = $versionsByAsset[$assetId][1];
                $action = match ($plan['state']) {
                    'pending' => 'submitted',
                    'draft' => 'draft_saved',
                    'rejected' => 'rejected',
                    default => 'approved',
                };
                $activityRows[] = $this->activityRow($assetId, $firstVersionId, $plan['designer_id'], 'uploaded', 'Uploaded the first version.', $plan['created_at']);
                $activityRows[] = $this->activityRow(
                    $assetId,
                    $firstVersionId,
                    in_array($action, ['approved', 'rejected'], true) ? $plan['manager_id'] : $plan['designer_id'],
                    $action,
                    match ($action) {
                        'submitted' => 'Submitted version 1 for account manager review.',
                        'draft_saved' => 'Saved the first draft.',
                        'rejected' => 'Requested changes to version 1.',
                        default => 'Approved version 1 for distribution.',
                    },
                    $plan['created_at']->copy()->addHour(),
                );

                if ($plan['revision']) {
                    $activityRows[] = $this->activityRow(
                        $assetId,
                        $versionsByAsset[$assetId][2],
                        $plan['designer_id'],
                        'submitted',
                        'Submitted version 2. Version 1 remains available to clients.',
                        $plan['created_at']->copy()->addHours(2),
                    );
                }
            }

            $this->insertBatches('asset_activities', $activityRows);
            $modelCount = User::count() + 10 + 20 + 100 + count($assetRows) + count($versionRows) + count($activityRows) + count($tagIds);
            $this->command?->info('MAASIM demo: prepared '.$modelCount.' model records (plus '.count($tagLinks).' tag links) and committing the transaction...');
            $summary = 'MAASIM demo ready: 50 users, 10 clients, 20 brands, 100 projects, '.count($assetRows).' assets, '.count($versionRows).' versions, '.count($activityRows).' activities, 40 tags ('.$modelCount.' model records), and sample files.';
            DB::afterCommit(function () use ($plainPassword, $summary): void {
                $this->command?->info($summary);
                $this->command?->line('Demo account password: '.OutputFormatter::escape($plainPassword));
                $this->command?->warn('Save this password privately. These accounts are for demonstration. Secure or deactivate sample accounts before public access.');
            });
        });
    }

    private function demoPassword(): string
    {
        $configured = config('demo.password');
        if ($configured === null || $configured === '') {
            return Str::random(32).'Aa1!';
        }

        $data = Validator::make(['DEMO_PASSWORD' => $configured], [
            'DEMO_PASSWORD' => [
                'bail', 'required', 'string', new ValidPasswordInput,
                Password::min(12)->mixedCase()->numbers()->symbols(),
                'not_regex:/[\x00-\x1f\x7f]/',
                Rule::notIn(['MaasimDemo!2026']),
            ],
        ], [
            'DEMO_PASSWORD.not_in' => 'Use a private demonstration password instead of the old public password.',
            'DEMO_PASSWORD.not_regex' => 'The demonstration password must not contain control characters.',
        ])->validate();

        return $data['DEMO_PASSWORD'];
    }

    private function activityRow(int $assetId, int $versionId, int $userId, string $action, string $description, CarbonInterface $when): array
    {
        $activity = AssetActivity::factory()->make([
            'asset_id' => $assetId,
            'asset_version_id' => $versionId,
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'created_at' => $when,
            'updated_at' => $when,
        ]);

        return $activity->getAttributes();
    }

    private function insertBatches(string $table, array $rows, ?string $progressName = null): void
    {
        $written = 0;
        $total = count($rows);

        foreach (array_chunk($rows, 40) as $batch) {
            $columns = array_unique(array_merge(...array_map('array_keys', $batch)));
            sort($columns);
            $normalized = [];
            foreach ($batch as $row) {
                $normalized[] = array_replace(array_fill_keys($columns, null), $row);
            }

            DB::table($table)->insert($normalized);
            $written += count($batch);

            if ($progressName !== null) {
                $this->command?->line($progressName.': '.$written.'/'.$total.' inserted (transaction not committed yet).');
            }
        }
    }
}
