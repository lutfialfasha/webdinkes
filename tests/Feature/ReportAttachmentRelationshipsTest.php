<?php

namespace Tests\Feature;

use App\Models\ReportAttachment;
use App\Models\ReportVersion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class ReportAttachmentRelationshipsTest extends TestCase
{
    public function test_attachment_belongs_to_its_report_version(): void
    {
        $attachment = new ReportAttachment;
        $relation = $attachment->reportVersion();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertSame(ReportVersion::class, $relation->getRelated()::class);
        $this->assertSame('report_version_id', $relation->getForeignKeyName());
        $this->assertSame('report_attachments', $attachment->getTable());
    }
}
