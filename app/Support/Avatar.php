<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Avatar
{
    /**
     * Aplica el avatar de un usuario: sube el nuevo fichero o elimina el actual.
     * Borra siempre la imagen anterior para no dejar huérfanos.
     */
    public static function apply(User $user, ?UploadedFile $file, bool $remove = false): void
    {
        if ((! $file && ! $remove) || Demo::enabled()) {
            return;
        }

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->avatar_path = $file ? $file->store('avatars', 'public') : null;
        $user->save();
    }

    /**
     * Reglas de validación de la imagen de avatar.
     *
     * @return array<int, string>
     */
    public static function rules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
    }
}
