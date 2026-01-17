<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedTranslationsCommand extends Command
{
    protected $signature = 'translations:seed {--count=100000 : Number of translations to seed}';

    protected $description = 'Seed the database with translations for performance testing';

    public function handle(): int
    {
        $count = (int) $this->option('count');

        $this->info("Starting to seed {$count} translations...");

        // Create locales if they don't exist
        $locales = $this->createLocales();
        $this->info('Created/fetched ' . count($locales) . ' locales');

        // Create tags if they don't exist
        $tags = $this->createTags();
        $this->info('Created/fetched ' . count($tags) . ' tags');

        // Seed translations in batches
        $batchSize = 1000;
        $batches = ceil($count / $batchSize);

        $this->output->progressStart($count);

        $localeIds = array_column($locales, 'id');
        $tagIds = array_column($tags, 'id');

        for ($batch = 0; $batch < $batches; $batch++) {
            $translationsData = [];
            $currentBatchSize = min($batchSize, $count - ($batch * $batchSize));

            for ($i = 0; $i < $currentBatchSize; $i++) {
                $index = ($batch * $batchSize) + $i;
                $localeId = $localeIds[array_rand($localeIds)];

                $translationsData[] = [
                    'key' => "translation_key_{$index}_" . uniqid(),
                    'locale_id' => $localeId,
                    'value' => $this->generateRandomTranslationValue($index),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Bulk insert translations
            DB::table('translations')->insert($translationsData);

            // Get the inserted translation IDs for tag assignment
            $lastInsertedId = DB::getPdo()->lastInsertId();
            $insertedIds = range($lastInsertedId, $lastInsertedId + $currentBatchSize - 1);

            // Assign random tags to some translations (about 70%)
            $tagAssignments = [];
            foreach ($insertedIds as $translationId) {
                if (rand(1, 100) <= 70) {
                    $numTags = rand(1, 3);
                    $selectedTags = array_rand(array_flip($tagIds), min($numTags, count($tagIds)));

                    if (!is_array($selectedTags)) {
                        $selectedTags = [$selectedTags];
                    }

                    foreach ($selectedTags as $tagId) {
                        $tagAssignments[] = [
                            'translation_id' => $translationId,
                            'tag_id' => $tagId,
                        ];
                    }
                }
            }

            if (!empty($tagAssignments)) {
                // Insert in smaller chunks to avoid memory issues
                foreach (array_chunk($tagAssignments, 500) as $chunk) {
                    DB::table('translation_tag')->insert($chunk);
                }
            }

            $this->output->progressAdvance($currentBatchSize);
        }

        $this->output->progressFinish();

        $this->info("Successfully seeded {$count} translations!");

        return Command::SUCCESS;
    }

    private function createLocales(): array
    {
        $locales = [
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'es', 'name' => 'Spanish'],
            ['code' => 'fr', 'name' => 'French'],
            ['code' => 'de', 'name' => 'German'],
            ['code' => 'it', 'name' => 'Italian'],
            ['code' => 'pt', 'name' => 'Portuguese'],
            ['code' => 'nl', 'name' => 'Dutch'],
            ['code' => 'pl', 'name' => 'Polish'],
            ['code' => 'ru', 'name' => 'Russian'],
            ['code' => 'zh', 'name' => 'Chinese'],
        ];

        $result = [];

        foreach ($locales as $locale) {
            $result[] = Locale::firstOrCreate(
                ['code' => $locale['code']],
                ['name' => $locale['name'], 'is_active' => true]
            )->toArray();
        }

        return $result;
    }

    private function createTags(): array
    {
        $tags = ['web', 'mobile', 'desktop', 'api', 'admin', 'frontend', 'backend', 'common'];

        $result = [];

        foreach ($tags as $tag) {
            $result[] = Tag::firstOrCreate(['name' => $tag])->toArray();
        }

        return $result;
    }

    private function generateRandomTranslationValue(int $index): string
    {
        $templates = [
            "Welcome to our application, user #{$index}!",
            "This is a sample translation text number {$index}.",
            "Error message for scenario {$index}: Something went wrong.",
            "Success! Your action #{$index} has been completed.",
            "Please enter your {$index}th piece of information.",
            "Loading content for section {$index}...",
            "Button label for action {$index}",
            "Navigation item {$index}",
            "Form field label {$index}",
            "Validation message for field {$index}",
        ];

        return $templates[array_rand($templates)];
    }
}
