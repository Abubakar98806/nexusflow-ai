<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

#[Signature('nexusflow:seed-if-empty')]
#[Description('Seed the initial workspaces when the database has none (safe to run on every boot).')]
class SeedIfEmpty extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! Schema::hasTable('workspaces')) {
            $this->components->error('The workspaces table does not exist. Run the migrations first.');

            return self::FAILURE;
        }

        if (Workspace::query()->exists()) {
            $this->components->info('Workspaces already present; nothing to do.');

            return self::SUCCESS;
        }

        $this->components->info('No workspaces found; seeding...');

        return $this->call('db:seed', ['--force' => true]);
    }
}
