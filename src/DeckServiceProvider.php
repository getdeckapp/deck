<?php

namespace Deck\Deck;

use Deck\Core\Events\JobExecutionRecorded;
use Deck\Deck\Commands\CheckAlertsCommand;
use Deck\Deck\Commands\CloudBackfillCommand;
use Deck\Deck\Commands\DoctorCommand;
use Deck\Deck\Commands\InstallCommand;
use Deck\Deck\Commands\PruneCommand;
use Deck\Deck\Commands\RunScheduledCommand;
use Deck\Deck\Core\DeckDatabase;
use Deck\Deck\Livewire\Dashboard;
use Deck\Deck\Livewire\GlobalSearch;
use Deck\Deck\Livewire\JobClassIndex;
use Deck\Deck\Livewire\JobClassShow;
use Deck\Deck\Livewire\JobExecutionIndex;
use Deck\Deck\Livewire\JobExecutionShow;
use Deck\Deck\Livewire\WorkersIndex;
use Deck\Deck\Recorders\DatabaseJobExecutionRecorder;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * The full self-hosted Deck app: the database ingestion sink plus the Livewire
 * dashboard, routes, assets, and maintenance commands.
 *
 * The queue-instrumentation kernel lives in deck/core (DeckCoreServiceProvider)
 * and the Deck Cloud agent in deck/cloud (DeckCloudServiceProvider); both are
 * required by this package and auto-registered via package discovery. This
 * provider only wires the database sink and the dashboard on top of them.
 */
class DeckServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('deck')
            ->hasConfigFile()
            ->hasViews()
            ->hasAssets()
            ->hasRoutes('web')
            ->discoversMigrations()
            ->runsMigrations()
            ->hasCommand(InstallCommand::class)
            ->hasCommand(PruneCommand::class)
            ->hasCommand(CheckAlertsCommand::class)
            ->hasCommand(RunScheduledCommand::class)
            ->hasCommand(CloudBackfillCommand::class)
            ->hasCommand(DoctorCommand::class);
    }

    public function packageRegistered(): void
    {
        DeckDatabase::register();

        $this->app->singleton(DatabaseJobExecutionRecorder::class);
        $this->app->singleton(Deck::class);
    }

    public function packageBooted(): void
    {
        // The database sink subscribes to the kernel's recorded event. deck/cloud
        // subscribes its own HTTP sink; when both are installed the database sink
        // runs first because deck/deck boots after its cloud dependency.
        Event::listen(JobExecutionRecorded::class, [DatabaseJobExecutionRecorder::class, 'handle']);

        if (class_exists(Livewire::class)) {
            Livewire::component('deck.dashboard', Dashboard::class);
            Livewire::component('deck.global-search', GlobalSearch::class);
            Livewire::component('deck.job-class-index', JobClassIndex::class);
            Livewire::component('deck.job-class-show', JobClassShow::class);
            Livewire::component('deck.job-execution-index', JobExecutionIndex::class);
            Livewire::component('deck.job-execution-show', JobExecutionShow::class);
            Livewire::component('deck.workers-index', WorkersIndex::class);
        }
    }
}
