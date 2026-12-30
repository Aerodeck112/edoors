<?php

namespace App\Models\Concerns;

use App\Models\ContentRevision;

/** Păstrează versiuni la editarea din panou și marchează înregistrarea ca editată local (importul nu o mai suprascrie). */
trait TracksLocalEdits
{
    public function saveWithRevision(array $attributes, ?int $userId, string $reason = 'editare'): void
    {
        ContentRevision::create([
            'subject_type' => $this->getMorphClass(), 'subject_id' => $this->getKey(),
            'data' => $this->only($this->revisionFields()), 'user_id' => $userId, 'reason' => $reason, 'created_at' => now(),
        ]);
        $this->fill($attributes);
        $this->locally_edited_at = now();
        $this->save();
    }

    public function revisions()
    {
        return $this->morphMany(ContentRevision::class, 'subject')->latest('id');
    }

    public function restoreRevision(ContentRevision $revision, ?int $userId): void
    {
        $this->saveWithRevision(array_intersect_key($revision->data, array_flip($this->revisionFields())), $userId, 'restaurare #'.$revision->id);
    }

    abstract public function revisionFields(): array;
}
