<?php

namespace App\Console\Commands;

use App\Services\TaskGuideTrialImport;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;

class ImportMeetingNotesTrial extends Command
{
    protected $signature = 'task-guides:import-meeting-notes {--publish : Publish the guide after all recorded sources match}';

    protected $description = 'Import the recorded 24 December 2026 meeting-notes comparison without overwriting different editorial work';

    public function handle(TaskGuideTrialImport $importer): int
    {
        try {
            $data = json_decode(file_get_contents(database_path('seeders/data/meeting-notes-trial.json')), true, flags: JSON_THROW_ON_ERROR);
            $guide = $importer->import($data, $this->option('publish'));
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        } catch (RuntimeException|JsonException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        $this->info('Imported one baseline, one prompt and two skill text-only trials. Daily TodayAI records were not changed.');
        $this->line($guide->is_published ? route('tasks.show', $guide->slug) : 'Saved as a draft in Catalog > Task Guides.');

        return self::SUCCESS;
    }
}
