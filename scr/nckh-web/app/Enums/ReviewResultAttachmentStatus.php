<?php

namespace App\Enums;

enum ReviewResultAttachmentStatus: string
{
    case PendingUpload = 'pending_upload';
    case Active = 'active';
    case PendingDeletion = 'pending_deletion';
}
