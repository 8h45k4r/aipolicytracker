<?php

namespace Tests;

use App\Http\Middleware\EnsureAdminSecondFactor;
use App\Support\OutboundUrl;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Blade views call @vite; skip the manifest lookup so feature tests
        // run without a front-end build.
        $this->withoutVite();

        // Webhook tests must not depend on the machine running the suite reaching DNS:
        // a name DNS cannot answer stands for a public host, except the reserved
        // .invalid and localhost names, which tests use for "does not resolve" and
        // "loopback".
        OutboundUrl::resolveUsing(function (string $host): ?array {
            if (preg_match('/(^|\.)(invalid|localhost)$/i', $host)) {
                return null;
            }

            return @gethostbynamel($host) ?: ['93.184.215.14'];
        });

        $this->statisticsGathered = false;
    }

    /**
     * Whether this test has already given the planner its statistics.
     */
    private bool $statisticsGathered = false;

    /**
     * PostgreSQL chooses a plan from the statistics ANALYZE collected, and ANALYZE
     * only counts committed rows. RefreshDatabase seeds inside a transaction that is
     * rolled back and never committed, so on a fresh database the planner is told
     * every table is empty. It then picks the plan that is right for no rows and
     * ruinous for thousands: a nested loop. A count over 117 obligations took
     * 18 seconds here, and a listing re-runs that count once per facet, so a single
     * page never finished rendering. That is why `PHP tests (PostgreSQL)` ran for
     * hours and was killed without ever reporting, while the SQLite job passed in
     * eleven minutes — SQLite's planner does not work this way.
     *
     * ANALYZE run inside the transaction samples the rows that transaction can see,
     * which is exactly what is missing. It is done once per test, on the first
     * request, because that is when a plan is first chosen, and only on PostgreSQL.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (! $this->statisticsGathered) {
            $this->statisticsGathered = true;
            $this->gatherPlannerStatistics();
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /**
     * A command plans its queries too, and some tests never make a request: the
     * incident import looks up related laws for each of about two thousand
     * incidents straight after `policy:import`, and the search audits read the
     * corpus. Without statistics each of those queries took minutes, so on
     * PostgreSQL a file of them never finished and the shard was cancelled at
     * its time limit. Gathered before every command, because each one may
     * follow an import that changed the tables.
     */
    public function artisan($command, $parameters = [])
    {
        // RefreshDatabase builds the schema through migrate:fresh, before any table exists.
        if (! str_starts_with((string) $command, 'migrate') && ! str_starts_with((string) $command, 'db:')) {
            $this->gatherPlannerStatistics();
        }

        return parent::artisan($command, $parameters);
    }

    private function gatherPlannerStatistics(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }
        // Named tables, not a bare ANALYZE. A bare one walks all sixty-odd
        // tables and takes its lock on each, which cancels any autovacuum then
        // running; done once per test that is a steady stream of cancelled
        // vacuums, and the dead rows the corpus import leaves behind stop being
        // reclaimed. These are the tables the imports fill and the pages and
        // commands read, which is where the planner's blindness actually costs.
        //
        // Only tables that already hold rows. ANALYZE of an empty table records
        // "empty" rather than "unknown", and the plans chosen for a table known to
        // be empty are worse than the default guess once an import fills it: a
        // command that runs before the import it precedes would make that import's
        // own queries crawl.
        $tables = array_filter(self::PLANNED_TABLES, fn (string $table) => DB::table($table)->exists());
        if ($tables !== []) {
            DB::statement('ANALYZE '.implode(', ', $tables));
        }
    }

    private const PLANNED_TABLES = [
        'jurisdictions', 'policy_instruments', 'obligations', 'taxonomy_terms', 'taxonomy_assignments',
        'change_events', 'controls', 'deadlines', 'external_incidents', 'external_incident_reports', 'external_risks',
    ];

    /**
     * An admin must have enrolled an authenticator, proved a code this session and
     * confirmed their password before the routes the suite exercises will answer.
     * Tests about submissions, billing or tools are not about those gates, so acting
     * as an admin satisfies all three. The gates themselves are tested in
     * AdminTwoFactorTest and AdminAuditLogTest, which clear these keys deliberately.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            if (! $user->hasTwoFactorEnabled()) {
                $user->forceFill([
                    'two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
                    'two_factor_recovery_codes' => [],
                    'two_factor_confirmed_at' => now(),
                ])->save();
            }
            $this->withSession([
                EnsureAdminSecondFactor::SESSION_KEY => (int) $user->getKey(),
                'auth.password_confirmed_at' => time(),
            ]);
        }

        return $this;
    }
}
