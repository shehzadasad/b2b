<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Invoice;
use App\Models\PendingInvoice;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class UpdateUuidColumnValues implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Update uuid in User model
            $this->updateUuidInModel(User::class, 'uuid');
            // Update uuid in Invoice model
            $this->updateUuidInModel(Invoice::class, 'uuid');
            // Update uuid in PendingInvoice model
            $this->updateUuidInModel(PendingInvoice::class, 'uuid');

            Log::info('UUID update job completed for all models.');
        } catch (\Exception $exception) {
            Log::error('Error in UpdateUuidColumnValues job: ' . $exception->getMessage());
        }
    }

    /**
     * Update uuid in a given model where the uuid is null or empty.
     * 
     * @param  string  $model
     * @param  string  $column
     * @return void
     */
    protected function updateUuidInModel(string $model, string $column): void
    {
        try {
            // Process the model in chunks
            $model::where(function ($query) use ($column) {
                $query->whereNull($column)
                      ->orWhere($column, '')
                      ->orWhereRaw("TRIM($column) = ''"); 
            })
                ->chunk(20, function ($records) use ($model, $column) {
                    foreach ($records as $record) {
                        try {
                            $record->{$column} = Str::uuid()->toString();
                            $record->save();

                            Log::info("UUID updated for {$model} ID: " . $record->id . " with uuid: " . $record->{$column});
                        } catch (\Exception $innerException) {
                            Log::error("Error updating UUID for {$model} ID: " . $record->id . ": " . $innerException->getMessage());
                        }
                    }
                });

            Log::info("UUID update completed for model: {$model}");
        } catch (\Exception $exception) {
            Log::error("Error in updating UUID for model {$model}: " . $exception->getMessage());
        }
    }
}
