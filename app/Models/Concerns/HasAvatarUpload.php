<?php

namespace App\Models\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait HasAvatarUpload
{
    /**
     * Store an uploaded avatar/logo on the public disk and clean up any previous local upload.
     */
    public function updateAvatarFromUpload(UploadedFile $file): string
    {
        $this->deleteLocalAvatarFile();

        $path = $file->store('avatars', 'public');
        $url = '/storage/' . ltrim($path, '/');

        $this->forceFill(['avatar_url' => $url])->save();

        return $url;
    }

    /**
     * Clear the stored avatar URL and delete any local uploaded file.
     */
    public function removeAvatar(): void
    {
        $this->deleteLocalAvatarFile();
        $this->forceFill(['avatar_url' => null])->save();
    }

    protected function deleteLocalAvatarFile(): void
    {
        $current = (string) $this->avatar_url;
        if (str_starts_with($current, '/storage/avatars/')) {
            $relative = ltrim(Str::after($current, '/storage/'), '/');
            Storage::disk('public')->delete($relative);
        }
    }
}
