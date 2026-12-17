<?php

namespace App\Observers;

use App\Support\MediaLibrary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** When models with image fields are saved, push those paths into media_assets. */
class MediaUploadObserver
{
    /** @param  list<string>  $fields */
    public function __construct(protected array $fields = []) {}

    public function saved(Model $model): void
    {
        foreach ($this->fields as $field) {
            foreach (MediaLibrary::flattenPaths($model->getAttribute($field)) as $path) {
                MediaLibrary::register($path, 'public', null, Auth::id());
            }
        }
    }
}
