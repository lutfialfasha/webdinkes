<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class InternApplicationRelationshipsTest extends TestCase
{
    public function test_application_relations_use_their_declared_foreign_keys(): void
    {
        $application = new InternApplication;
        $relations = [
            [$application->applicant(), BelongsTo::class, User::class, 'applicant_id'],
            [$application->decidedBy(), BelongsTo::class, User::class, 'decided_by_id'],
            [$application->documents(), HasMany::class, ApplicationDocument::class, 'intern_application_id'],
            [$application->internships(), HasMany::class, Internship::class, 'intern_application_id'],
        ];

        foreach ($relations as [$relation, $relationType, $relatedModel, $foreignKey]) {
            $this->assertInstanceOf($relationType, $relation);
            $this->assertSame($relatedModel, $relation->getRelated()::class);
            $this->assertSame($foreignKey, $relation->getForeignKeyName());
        }

        $this->assertSame('intern_applications', $application->getTable());
    }
}
