<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;

abstract class DuskTestCase extends BaseTestCase
{
    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        $driverUrl = $_ENV['DUSK_DRIVER_URL']
            ?? $_SERVER['DUSK_DRIVER_URL']
            ?? getenv('DUSK_DRIVER_URL')
            ?: null;

        if (! static::runningInSail() && ! $driverUrl) {
            static::startChromeDriver(['--port=9515']);
        }
    }

    /**
     * Guard destructive database traits before they run.
     */
    protected function setUpTraits()
    {
        $database = DB::connection()->getDatabaseName();

        if (! str_ends_with($database, '_dusk')) {
            $this->fail("Refusing to run Dusk against non-Dusk database: {$database}");
        }

        return parent::setUpTraits();
    }

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Disable foreign key checks to avoid migration issues (MySQL only)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }
    }

    /**
     * Clean up the test environment.
     */
    protected function tearDown(): void
    {
        // Re-enable foreign key checks (MySQL only)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        parent::tearDown();
    }

    /**
     * Authenticate a user via the login form (works better with Inertia)
     */
    protected function authenticateUser(Browser $browser, $user, $password = 'password'): Browser
    {
        return $browser->visit('/login')
            ->waitFor('input[name="email"]', 5)
            ->type('input[name="email"]', $user->email)
            ->type('input[name="password"]', $password)
            ->press('button[type="submit"]')
            ->waitForLocation('/dashboard', 10);
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
            '--disable-web-security',
            '--disable-features=IsolateOrigins,site-per-process',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
                '--no-sandbox',
                '--disable-dev-shm-usage',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY,
                $options
            )
        );
    }
}
