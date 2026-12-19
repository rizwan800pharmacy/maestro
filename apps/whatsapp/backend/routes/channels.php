<?php
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('wa.conversation.{conversationId}', function ($user, $conversationId) {
    // TODO: check policy if $user can view this conversation
    return true;
});
