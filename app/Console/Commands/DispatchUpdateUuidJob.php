<?php

namespace App\Console\Commands;
use App\Jobs\UpdateUuidColumnValues;
use Illuminate\Console\Command;

class DispatchUpdateUuidJob extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
   protected $signature = 'dispatch:update-uuid-job';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch UpdateUuidColumnValues Job';


    /**
     * Execute the console command.
     */
    public function handle()
    {
        UpdateUuidColumnValues::dispatch();
    }
}
