<?php

namespace App\Models;

use App\Services\UserHasher;
use Illuminate\Database\Eloquent\Model;

/** Metadata anonim hasil analisis. TIDAK ada kolom isi pesan. */
class AnalysisLog extends Model
{
    protected $fillable = ['user_hash', 'level', 'score', 'indicators', 'model_version', 'response_ms', 'channel', 'created_at'];
    protected $casts = ['indicators' => 'array', 'score' => 'float'];

    public function shortId(): string
    {
        return $this->user_hash ? UserHasher::short($this->user_hash) : 'deleted';
    }
}
