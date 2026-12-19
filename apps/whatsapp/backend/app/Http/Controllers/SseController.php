<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;

class SseController extends Controller
{
    public function stream(int $id)
    {
    
$conversation = Conversation::find($id);
    
    if (!$conversation) {
    return response()->stream(function () {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');

        echo "event: error\n";
        echo "data: " . json_encode(['error' => 'Conversation not found']) . "\n\n";
        @ob_flush(); flush();
    }, 200);
    
    }

        return response()->stream(function () use ($conversation) {
            // Required SSE headers
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            header('X-Accel-Buffering: no');

            // Immediate ping so you see something right away
            echo "event: ping\n";
            echo "data: " . json_encode([
                'ok' => true,
                'conversation_id' => $conversation->id,
            ]) . "\n\n";
            @ob_flush(); flush();

            $cursor = now()->subMinutes(10);

            while (true) {
                $events = Message::where('conversation_id', $conversation->id)
                    ->where('created_at', '>', $cursor)
                    ->orderBy('created_at')
                    ->limit(50)
                    ->get();

                foreach ($events as $m) {
                    $cursor = $m->created_at;
                    echo "event: message.incoming\n";
                    echo "data: " . json_encode([
                        'id'   => $m->id,
                        'dir'  => $m->direction,
                        'type' => $m->type,
                        'body' => $m->body,
                        'ts'   => $m->created_at?->toIso8601String(),
                    ]) . "\n\n";
                    @ob_flush(); flush();
                }

                // heartbeat
                echo ":\n\n";
                @ob_flush(); flush();
                sleep(2);
            }
        }, 200);
    }
}
