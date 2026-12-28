<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $original_url
 * @property string $compressed_url
 * @property string $url_hash
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 */
final class Media extends Model
{
    protected $table = 'media';

    public static function findOrCreateFromUrls(string $original, string $compressed): self
    {
        $urlHash = hash('sha256', $original . "\0" . $compressed);

        $media = self::query()->firstOrCreate(
            ['url_hash' => $urlHash],
            ['original_url' => $original, 'compressed_url' => $compressed],
        );

        if ($media->wasRecentlyCreated) {
            Cache::forget('media-index');
        }

        return $media;
    }

    public function toMediaObject(): object
    {
        return (object) [
            'id' => $this->getKey(),
            'original' => $this->attributes['original_url'],
            'compressed' => $this->attributes['compressed_url'],
        ];
    }
}
