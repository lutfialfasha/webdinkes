<?php

namespace Tests\Feature;

use App\Models\ReportReview;
use App\Models\ReportVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class ReportReviewRelationshipsTest extends TestCase
{
    public function test_review_relations_use_their_declared_foreign_keys(): void
    {
        $review = new ReportReview;
        $reportVersion = $review->reportVersion();
        $reviewer = $review->reviewer();

        $this->assertInstanceOf(BelongsTo::class, $reportVersion);
        $this->assertSame(ReportVersion::class, $reportVersion->getRelated()::class);
        $this->assertSame('report_version_id', $reportVersion->getForeignKeyName());

        $this->assertInstanceOf(BelongsTo::class, $reviewer);
        $this->assertSame(User::class, $reviewer->getRelated()::class);
        $this->assertSame('reviewer_id', $reviewer->getForeignKeyName());
        $this->assertSame('report_reviews', $review->getTable());
    }
}
