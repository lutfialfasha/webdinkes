<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\Internship;
use App\Models\ReportVersion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class DailyReportRelationshipsTest extends TestCase
{
    public function test_daily_report_relations_use_their_declared_foreign_keys(): void
    {
        $dailyReport = new DailyReport;
        $internship = $dailyReport->internship();
        $versions = $dailyReport->versions();

        $this->assertInstanceOf(BelongsTo::class, $internship);
        $this->assertSame(Internship::class, $internship->getRelated()::class);
        $this->assertSame('internship_id', $internship->getForeignKeyName());

        $this->assertInstanceOf(HasMany::class, $versions);
        $this->assertSame(ReportVersion::class, $versions->getRelated()::class);
        $this->assertSame('daily_report_id', $versions->getForeignKeyName());
        $this->assertSame('daily_reports', $dailyReport->getTable());
    }
}
