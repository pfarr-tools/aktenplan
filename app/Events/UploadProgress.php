<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class UploadProgress implements ShouldBroadcastNow
{
    public function __construct(public string $uploadId, public string $message )
    {
    }

    public function broadcastOn()
    {
        return new Channel('upload.' . $this->uploadId);
    }

    public function broadcastAs()
    {
        return 'progress';
    }
}
