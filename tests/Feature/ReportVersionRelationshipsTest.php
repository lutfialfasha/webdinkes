<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\ReportAttachment;
use App\Models\ReportReview;
use App\Models\ReportVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Tests\TestCase;

class ReportVersionRelationshipsTest extends TestCase
{
    private const TEST_CONNECTION = 'report_versions_test';

    private bool $testConnectionConfigured = false;

    public function test_report_version_relations_use_their_declared_foreign_keys(): void
    {
        $reportVersion = new ReportVersion;
        $relations = [
            [$reportVersion->dailyReport(), BelongsTo::class, DailyReport::class, 'daily_report_id'],
            [$reportVersion->author(), BelongsTo::class, User::class, 'author_id'],
            [$reportVersion->attachments(), HasMany::class, ReportAttachment::class, 'report_version_id'],
            [$reportVersion->reviews(), HasMany::class, ReportReview::class, 'report_version_id'],
        ];

        foreach ($relations as [$relation, $relationType, $relatedModel, $foreignKey]) {
            $this->assertInstanceOf($relationType, $relation);
            $this->assertSame($relatedModel, $relation->getRelated()::class);
            $this->assertSame($foreignKey, $relation->getForeignKeyName());
        }

        $this->assertSame('report_versions', $reportVersion->getTable());
    }

    public function test_report_version_saves_and_updates_with_only_a_created_at_column(): void
    {
        $this->configureReportVersionsTestConnection();

        Schema::connection(self::TEST_CONNECTION)->create('report_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('daily_report_id');
            $table->unsignedInteger('version_number');
            $table->unsignedBigInteger('author_id');
            $table->text('activity_description');
            $table->dateTime('submitted_at');
            $table->timestamp('created_at')->nullable();
        });

        $reportVersion = new ReportVersion;
        $reportVersion->setConnection(self::TEST_CONNECTION);
        $reportVersion->daily_report_id = 1;
        $reportVersion->version_number = 1;
        $reportVersion->author_id = 1;
        $reportVersion->activity_description = 'Kegiatan awal';
        $reportVersion->submitted_at = '2026-11-17 09:00:00';
        $reportVersion->save();

        $createdAt = $reportVersion->created_at;
        $this->assertNotNull($createdAt);
        $this->assertSame(self::TEST_CONNECTION, $reportVersion->getConnectionName());
        $this->assertNull($reportVersion->getUpdatedAtColumn());
        $this->assertFalse(Schema::connection(self::TEST_CONNECTION)->hasColumn('report_versions', 'updated_at'));

        $reportVersion->activity_description = 'Kegiatan diperbarui';
        $reportVersion->save();
        $savedReportVersion = ReportVersion::on(self::TEST_CONNECTION)->findOrFail($reportVersion->getKey());

        $this->assertSame('Kegiatan diperbarui', $savedReportVersion->activity_description);
        $this->assertSame($createdAt->format('Y-m-d H:i:s'), $savedReportVersion->created_at->format('Y-m-d H:i:s'));
    }

    protected function tearDown(): void
    {
        if ($this->testConnectionConfigured) {
            try {
                $connection = DB::connection(self::TEST_CONNECTION);

                if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
                    Schema::connection(self::TEST_CONNECTION)->dropIfExists('report_versions');
                }
            } finally {
                try {
                    DB::disconnect(self::TEST_CONNECTION);
                    DB::purge(self::TEST_CONNECTION);
                } finally {
                    Config::set('database.connections.'.self::TEST_CONNECTION, null);
                }
            }
        }

        parent::tearDown();
    }

    private function configureReportVersionsTestConnection(): void
    {
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite driver is required for the isolated ReportVersion timestamp test.');
        }

        Config::set('database.connections.'.self::TEST_CONNECTION, [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        DB::purge(self::TEST_CONNECTION);
        $this->testConnectionConfigured = true;
    }
}
