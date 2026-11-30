<?php

namespace App\Chat;

use App\Images\CleanImage;
use App\Images\ImageSanitizer;
use App\Images\InvalidImage;
use App\Models\ChatAttachment;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Chat photos: cleaned on upload, stored encrypted, read back only for someone the chat already allows.
 */
class ChatImages
{
    public function __construct(private ImageSanitizer $sanitizer) {}

    /**
     * Cleans the upload before anything is written.
     *
     * @throws InvalidImage
     */
    public function prepare(UploadedFile $file): PreparedChatImage
    {
        [$full, $thumb] = $this->sanitizer->jpegs($file->get(), [
            (int) config('chat.image_side'),
            (int) config('chat.image_thumb_side'),
        ]);
        $id = (string) Str::uuid();
        $path = substr($id, 0, 2).'/'.$id;

        return new PreparedChatImage($id, $path, $path.'.thumb', $full, $thumb);
    }

    /** Writes both sizes and links them to the message. Call inside the message's transaction. */
    public function store(ChatMessage $message, PreparedChatImage $image): ChatAttachment
    {
        $this->write($image->path, $image->full);
        $this->write($image->thumbPath, $image->thumb);

        return ChatAttachment::create([
            'id' => $image->id,
            'message_id' => $message->id,
            'path' => $image->path,
            'thumb_path' => $image->thumbPath,
            'width' => $image->full->width,
            'height' => $image->full->height,
            'size' => strlen($image->full->bytes),
        ]);
    }

    /** Removes files written for a message that was not saved. */
    public function discard(PreparedChatImage $image): void
    {
        Storage::disk('chat')->delete([$image->path, $image->thumbPath]);
    }

    /** JPEG bytes. Throws if the file is missing or cannot be decrypted. */
    public function read(ChatAttachment $attachment, bool $thumb): string
    {
        return Crypt::decryptString(Storage::disk('chat')->get($thumb ? $attachment->thumb_path : $attachment->path));
    }

    /** Audit row; the same person opening the same photo again within a few minutes counts once. */
    public function recordView(ChatAttachment $attachment, User $user, bool $thumb, ?string $ip): void
    {
        $variant = $thumb ? 'thumb' : 'full';
        if (! Cache::add("chat-image-view:{$attachment->id}:{$user->id}:{$variant}", true, now()->addMinutes(5))) {
            return;
        }

        DB::table('chat_attachment_views')->insert([
            'attachment_id' => $attachment->id,
            'user_id' => $user->id,
            'variant' => $variant,
            'ip' => $ip,
            'viewed_at' => now(),
        ]);
    }

    private function write(string $path, CleanImage $image): void
    {
        Storage::disk('chat')->put($path, Crypt::encryptString($image->bytes));
    }
}
