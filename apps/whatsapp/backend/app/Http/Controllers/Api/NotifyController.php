<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class NotifyController extends Controller
{
    /**
     * Unified notification endpoint - handles both marking conversations as read and fetching pending notifications
     *
     * FRONTEND IMPLEMENTATION LOGIC:
     *
     * 1. POLLING SETUP (Every 10-15 seconds):
     *    - Call this endpoint via POST /api/notify
     *    - Include 'mark_as_read' array with conversation IDs that user has viewed
     *    - Display notification badge with returned count
     *    - Show notification popup/list with returned conversations
     *
     * 2. TRACKING USER INTERACTIONS:
     *    - When user clicks on a conversation → Add conversation_id to local array
     *    - When user opens conversation list → Add all visible conversation_ids to local array
     *    - When user reads messages → Add conversation_id to local array
     *    - Store these IDs in a Set/Array until next poll
     *
     * 3. REQUEST FLOW:
     *    - Collect all viewed conversation IDs since last poll
     *    - Send POST request: { "mark_as_read": [123, 456, 789] }
     *    - Process response to update UI badge and notification list
     *    - Clear local viewed conversations array after successful request
     *
     * 4. ERROR HANDLING:
     *    - On network error: Keep viewed conversations for next poll
     *    - On validation error: Clear invalid conversation IDs
     *    - On auth error: Redirect to login
     *
     * 5. UI UPDATES:
     *    - Update notification badge with response.data.count
     *    - Show notifications for response.data.conversations
     *    - Log response.data.marked_as_read_count for debugging
     *    - Remove notifications for conversations that were marked as read
     *
     * 6. PERFORMANCE OPTIMIZATIONS:
     *    - Batch conversation IDs (max 100 per request as validated)
     *    - Prevent overlapping requests using isPolling flag
     *    - Use debouncing for rapid user interactions
     *    - Clear notification cache when count reaches 0
     *
     * EXAMPLE JAVASCRIPT IMPLEMENTATION:
     * ```javascript
     * class NotificationManager {
     *     constructor() {
     *         this.viewedConversations = new Set();
     *         this.pollInterval = null;
     *         this.isPolling = false;
     *     }
     *
     *     async poll() {
     *         if (this.isPolling) return;
     *         this.isPolling = true;
     *
     *         const viewedIds = Array.from(this.viewedConversations);
     *         this.viewedConversations.clear();
     *
     *         const response = await fetch('/api/notify', {
     *             method: 'POST',
     *             headers: { 'Content-Type': 'application/json' },
     *             body: JSON.stringify({ mark_as_read: viewedIds })
     *         });
     *
     *         const data = await response.json();
     *         this.updateUI(data.data);
     *         this.isPolling = false;
     *     }
     *
     *     markAsViewed(conversationId) {
     *         this.viewedConversations.add(conversationId);
     *     }
     * }
     * ```
     *
     * LARAVEL API ENDPOINTS:
     * Route::post('/api/notify', [App\Http\Controllers\Api\NotifyController::class, 'notify']);
     *
     * FRONTEND ENDPOINT USAGE:
     * - Primary: POST /api/notify (unified endpoint for marking read + fetching notifications)
     */
    public function notify(Request $request)
    {
        // Inbox polling is an activity heartbeat, not a change to the agent's chosen presence.
        if ($request->user()) {
            \App\Models\User::withoutGlobalScope('tenant')->whereKey($request->user()->id)
                ->where(function ($query) { $query->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subMinute()); })
                ->update(['last_seen_at' => now()]);
        }
        $validated = $request->validate([
            'mark_as_read' => 'nullable|array|max:100', // Conversations to mark as notified
            'mark_as_read.*' => 'integer|min:1',
        ]);

        $updatedCount = 0;

        // First: Mark specified conversations as notified (if any provided)
        if (!empty($validated['mark_as_read'])) {
            Log::info('Marking conversations as read', [
                'conversation_ids' => $validated['mark_as_read'],
                'user_id' => Auth::id(),
            ]);
            try {
                $updatedCount = Message::whereIn('conversation_id', $validated['mark_as_read'])
                ->where('direction', 'in')
                ->where('notified', 0)
                ->whereExists(function ($query) {
                    $query->select('id')
                        ->from('conversations')
                        ->whereColumn('conversations.id', 'messages.conversation_id')
                        ->where('conversations.assigned_to', Auth::id());
                })
                ->update(['notified' => 1]);
            } catch (\Throwable $th) {
                //throw $th;
                return response()->json([
                    'success' => false,
                    'status' => 'Error marking conversations as read',
                    'error' => $th->getMessage(),
                ], 500);
            }
        }

        try {
            // Then: Get remaining conversations with unnotified messages
            $notifyConversations = Conversation::query()
                ->select('conversations.id', 'conversations.contact_id')
                ->join('contacts', 'conversations.contact_id', '=', 'contacts.id')
                ->whereExists(function ($query) {
                    $query->select('id')
                        ->from('messages')
                        ->whereColumn('messages.conversation_id', 'conversations.id')
                        ->where('messages.direction', 'in')
                        ->where('messages.notified', 0);
                })
                ->where('conversations.assigned_to', Auth::id())
                ->with(['contact:id,name,wa_id'])
                ->get(['conversations.id', 'conversations.contact_id'])
                ->map(function ($conversation) {
                    return [
                        'conversation_id' => $conversation->id,
                        'contact_name' => $conversation->contact->name ?? 'Unknown',
                        'contact_phone' => $conversation->contact->wa_id ?? '',
                    ];
                });

            return response()->json([
                'success' => true,
                'status' => 'Notification check complete',
                'data' => [
                    'count' => $notifyConversations->count(),
                    'conversations' => $notifyConversations,
                    'marked_as_read_count' => $updatedCount,
                ],
            ]);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'success' => false,
                'status' => 'Error fetching notifications',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
