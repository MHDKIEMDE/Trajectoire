<?php

namespace App\Models;

use App\Enums\OrigineImage;
use App\Exceptions\ImageOriginaleProtegeeException;
use Database\Factories\QuestionImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Version d'image rattachée à une question (§9.5).
 *
 * @property int $id
 * @property int $question_id
 * @property int $version
 * @property string $chemin Relatif au disque « questions ».
 * @property OrigineImage $origine
 * @property string|null $auteur
 * @property bool $est_active
 * @property Carbon|null $created_at
 */
#[Fillable(['question_id', 'version', 'chemin', 'origine', 'auteur', 'est_active'])]
class QuestionImage extends Model
{
    /** @use HasFactory<QuestionImageFactory> */
    use HasFactory;

    public const DISQUE = 'questions';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'origine' => OrigineImage::class,
            'est_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (QuestionImage $image): void {
            if ($image->origine === OrigineImage::Originale) {
                throw new ImageOriginaleProtegeeException;
            }
        });
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function url(): string
    {
        return Storage::disk(self::DISQUE)->url($this->chemin);
    }
}
