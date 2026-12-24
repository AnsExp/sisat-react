<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An owner of a document: a document can belong to several records (employee,
 * absence, training, SISAT result...).
 *
 * @property string $documentable_type
 * @property int $documentable_id
 * @property int $document_id
 * @property Document $document
 */
class DocumentRelationship extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function documentable()
    {
        return $this->morphTo();
    }
}
