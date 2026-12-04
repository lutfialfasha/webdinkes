<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\InternApplication;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class ApplicationDocumentRelationshipsTest extends TestCase
{
    public function test_document_belongs_to_its_intern_application(): void
    {
        $document = new ApplicationDocument;
        $relation = $document->internApplication();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertSame(InternApplication::class, $relation->getRelated()::class);
        $this->assertSame('intern_application_id', $relation->getForeignKeyName());
        $this->assertSame('application_documents', $document->getTable());
    }
}
