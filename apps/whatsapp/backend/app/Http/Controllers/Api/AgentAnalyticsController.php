<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentAnalyticsController extends Controller
{
    protected $agentId;
    public function getAgentAnalytics(Request $request, $agentId = null)
    {
        $agentId = $agentId ?? auth()->user()->id;
        // store agent id on the controller for use in helpers
        $this->agentId = $agentId;
    // analytics use agent mode: consider only messages after assignment when assigned_at is present
        $period = $request->query('period', 'all'); // days or 'all'

        $agent = User::find($agentId);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found'], 404);
        }

        // Get all conversations for the agent and eager-load messages to avoid N+1
        $conversationsQuery = Conversation::where('assigned_to', $agentId)
            ->with(['contact', 'department', 'messages']);

        if ($period !== 'all' && is_numeric($period)) {
            $startDate = Carbon::now()->subDays($period);
            $conversationsQuery->where('created_at', '>=', $startDate);
        }

        $conversations = $conversationsQuery->get();

        // if agent has no assigned conversations, try sensible fallbacks so analytics can still show real-data
        // 1) department-level conversations (if agent belongs to a department)
        // 2) recent global conversations (last N)
        $fallbackSource = null;
        if ($conversations->count() === 0) {
            $departmentId = $agent->department?->id ?? null;
            if ($departmentId) {
                $deptQuery = Conversation::where('department_id', $departmentId)
                    ->with(['contact', 'department', 'messages']);

                if ($period !== 'all' && is_numeric($period)) {
                    $startDate = Carbon::now()->subDays($period);
                    $deptQuery->where('created_at', '>=', $startDate);
                }

                $deptConversations = $deptQuery->get();
                if ($deptConversations->count() > 0) {
                    $conversations = $deptConversations;
                    $fallbackSource = 'department';
                }
            }

            // fallback to recent global conversations if department also empty
            if ($conversations->count() === 0) {
                $globalQuery = Conversation::with(['contact', 'department', 'messages'])
                    ->latest('created_at')
                    ->take(200);

                if ($period !== 'all' && is_numeric($period)) {
                    $startDate = Carbon::now()->subDays($period);
                    $globalQuery->where('created_at', '>=', $startDate);
                }

                $globalConversations = $globalQuery->get();
                if ($globalConversations->count() > 0) {
                    $conversations = $globalConversations;
                    $fallbackSource = 'global_recent';
                }
            }

            if ($conversations->count() === 0) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'No conversations found for this agent or fallbacks in the selected period.'
                ]);
            }
        }

        $analytics = [
            'data_source' => $fallbackSource ?? 'agent',
            'agent_info' => [
                'id' => $agent->id,
                'name' => $agent->name,
                'email' => $agent->email,
                'department' => $agent->department?->name,
                'presence' => $agent->presence,
                'join_date' => $agent->created_at->format('Y-m-d')
            ],
            'performance_metrics' => $this->calculatePerformanceMetrics($conversations),
            'response_times' => $this->calculateResponseTimes($conversations),
            'conversation_trends' => $this->getConversationTrends($conversations),
            'conversation_types' => $this->getConversationTypes($conversations),
            'weekly_performance' => $this->getWeeklyPerformance($conversations),
            'peak_hours' => $this->getPeakHours($conversations),
            'sla_metrics' => $this->calculateSlaMetrics($conversations),
            'activity_timeline' => $this->getActivityTimeline($conversations)
        ];

        return response()->json([
            'success' => true,
            'data' => $analytics
        ]);
    }

    private function calculatePerformanceMetrics($conversations)
    {
        $totalConversations = $conversations->count();
        $resolvedConversations = $conversations->where('status', 'resolve')->count();
        $openConversations = $conversations->where('status', 'open')->count();
        $onHoldConversations = $conversations->where('status', 'onhold')->count();

        // Calculate average handle time for resolved conversations
        $resolvedWithTimes = $conversations->where('status', 'resolve')
            ->whereNotNull('resolved_at')
            ->whereNotNull('assigned_at')
            ->filter(function($conv) {
                return $conv->resolved_at && $conv->assigned_at && $conv->resolved_at > $conv->assigned_at;
            });

        $avgHandleTime = 0;
        if ($resolvedWithTimes->count() > 0) {

            $totalHandleTime = $resolvedWithTimes->sum(function($conv) {
                return $conv->resolved_at->diffInMinutes($conv->assigned_at);
            });
            $avgHandleTime = round($totalHandleTime / $resolvedWithTimes->count(), 1);
        }

        return [
            'total_conversations' => $totalConversations,
            'resolved_conversations' => $resolvedConversations,
            'resolution_rate' => $totalConversations > 0 ? round(($resolvedConversations / $totalConversations) * 100, 1) : 0,
            'open_conversations' => $openConversations,
            'on_hold_conversations' => $onHoldConversations,
            'avg_handle_time_minutes' => $avgHandleTime,
            'active_rate' => $totalConversations > 0 ? round((($openConversations + $onHoldConversations) / $totalConversations) * 100, 1) : 0
        ];
    }

    private function calculateResponseTimes($conversations)
    {
        $responseTimes = [];
        $firstResponseTimes = [];

        foreach ($conversations as $conversation) {
            // Use eager-loaded messages collection if available to avoid extra queries
            if ($conversation->relationLoaded('messages')) {
                $allMessages = $conversation->messages->sortBy('created_at');
            } else {
                $allMessages = Message::where('conversation_id', $conversation->id)
                    ->orderBy('created_at')
                    ->get();
            }

            $firstCustomerMessage = null;
            $firstAgentResponse = null;
            $lastCustomerMessageTime = null;

            // determine the earliest message timestamp to consider based on mode
            $considerAfter = null;
            if (!empty($conversation->assigned_at)) {
                $considerAfter = $conversation->assigned_at;
            }

            foreach ($allMessages as $message) {
                if ($message->direction === 'in') {
                    // skip inbound messages earlier than considerAfter when in agent mode
                    if ($considerAfter && $message->created_at->lessThan($considerAfter)) {
                        continue;
                    }
                    $lastCustomerMessageTime = $message->created_at;
                    if (!$firstCustomerMessage) {
                        $firstCustomerMessage = $message;
                    }
                } elseif ($message->direction === 'out') {
                    // skip outbound messages earlier than considerAfter when in agent mode
                    if ($considerAfter && $message->created_at->lessThan($considerAfter)) {
                        continue;
                    }
                    if ($lastCustomerMessageTime && $message->created_at->greaterThan($lastCustomerMessageTime)) {
                        $responseTime = $message->created_at->diffInMinutes($lastCustomerMessageTime);
                        if ($responseTime > 0) {
                            // use seconds for precision then convert to minutes with 1 decimal
                            $responseTimeSeconds = $message->created_at->diffInSeconds($lastCustomerMessageTime);
                            $responseTimeMinutes = round($responseTimeSeconds / 60, 1);
                            $responseTimes[] = $responseTimeMinutes;

                            if (!$firstAgentResponse && $firstCustomerMessage) {
                                $firstAgentResponse = $message;
                                $firstResponseSeconds = $message->created_at->diffInSeconds($firstCustomerMessage->created_at);
                                $firstResponseMinutes = round($firstResponseSeconds / 60, 1);
                                if ($firstResponseMinutes > 0) {
                                    $firstResponseTimes[] = $firstResponseMinutes;
                                }
                            }
                        }
                    }
                }
            }
        }

        $avgFirstResponse = count($firstResponseTimes) > 0 ? round(array_sum($firstResponseTimes) / count($firstResponseTimes), 1) : 0;
        $avgResponseTime = count($responseTimes) > 0 ? round(array_sum($responseTimes) / count($responseTimes), 1) : 0;

        return [
            'avg_first_response_minutes' => $avgFirstResponse ?? 0,
            'avg_response_time_minutes' => $avgResponseTime ?? 0,
            'first_response_times' => $firstResponseTimes,
            'all_response_times' => $responseTimes
        ];
    }

    private function getConversationTrends($conversations)
    {
        $trends = [];
        $startDate = $conversations->min('created_at') ? Carbon::parse($conversations->min('created_at')) : Carbon::now()->subDays(30);
        $current = $startDate->copy();

        while ($current->lessThanOrEqualTo(Carbon::now())) {
            $dateStart = $current->copy()->startOfDay();
            $dateEnd = $current->copy()->endOfDay();

            $dayConversations = $conversations->whereBetween('created_at', [$dateStart, $dateEnd]);
            $resolved = $dayConversations->where('status', 'resolve')->count();

            $trends[] = [
                'date' => $current->format('Y-m-d'),
                'total' => $dayConversations->count(),
                'resolved' => $resolved,
                'unresolved' => $dayConversations->count() - $resolved
            ];

            $current->addDay();
        }

        return $trends;
    }


    private function getConversationTypes($conversations)
    {
        $types = [];
        $departmentCounts = $conversations->groupBy('department.name')->map->count();

        // Format department data only
        foreach ($departmentCounts as $deptName => $count) {
            $types[] = [
                'name' => $deptName ?: 'Unassigned',
                'value' => $count,
                'color' => $this->getColorForIndex(count($types))
            ];
        }

        return $types;
    }

    private function getWeeklyPerformance($conversations)
    {
        $weekDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $weeklyData = [];

        foreach ($weekDays as $day) {
            $dayConversations = $conversations->filter(function($conv) use ($day) {
                return $conv->created_at->format('D') === $day;
            });

            $resolved = $dayConversations->where('status', 'resolve')->count();
            $transferred = 0; // You can calculate this based on your transfer logic

            $weeklyData[] = [
                'day' => $day,
                'handled' => $dayConversations->count(),
                'resolved' => $resolved,
                'transferred' => $transferred
            ];
        }

        return $weeklyData;
    }

    private function getPeakHours($conversations)
    {
        $hourlyData = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $hourlyData[$hour] = 0;
        }

        foreach ($conversations as $conversation) {
            $hour = $conversation->created_at->hour;
            $hourlyData[$hour]++;
        }

        // Find peak hours
        arsort($hourlyData);
        $topHours = array_slice($hourlyData, 0, 3, true);

        return [
            'hourly_distribution' => $hourlyData,
            'peak_hours' => array_keys($topHours),
            'peak_hour_count' => reset($topHours)
        ];
    }

    private function calculateSlaMetrics($conversations)
    {
        $agentId = $this->agentId ?? auth()->user()->id;

        // SLA targets (you can make these configurable)
        $slaTargets = [
            'first_response' => 2, // 2 minutes
            'resolution_time' => 10, // 10 minutes
            'customer_satisfaction' => 90 // 90%
        ];

        $firstResponses = [];
        $resolutionTimes = [];

        foreach ($conversations as $conversation) {
            // Use loaded messages if available
            $conversationMessages = $conversation->relationLoaded('messages') ? $conversation->messages->sortBy('created_at') : Message::where('conversation_id', $conversation->id)->orderBy('created_at')->get();

            // determine considerAfter (agent mode: use assigned_at when present)
            $considerAfter = null;
            if (!empty($conversation->assigned_at)) {
                $considerAfter = $conversation->assigned_at;
            }

            // First response time: first 'in' message followed by first 'out' message, respecting considerAfter
            $firstCustomerMessage = $conversationMessages->first(function ($m) use ($considerAfter) {
                if (($m->direction ?? null) !== 'in') return false;
                if ($considerAfter && ($m->created_at ?? null) && $m->created_at->lessThan($considerAfter)) return false;
                return true;
            });

            $firstAgentResponse = null;
            if ($firstCustomerMessage) {
                $firstAgentResponse = $conversationMessages->first(function ($m) use ($firstCustomerMessage, $considerAfter) {
                    if (($m->direction ?? null) !== 'out') return false;
                    if ($considerAfter && ($m->created_at ?? null) && $m->created_at->lessThan($considerAfter)) return false;
                    return ($m->created_at ?? null) && $m->created_at->greaterThan($firstCustomerMessage->created_at) && in_array($m->type ?? 'text', ['text', 'template']);
                });
            }

            if ($firstCustomerMessage && $firstAgentResponse && $firstAgentResponse->created_at->greaterThan($firstCustomerMessage->created_at)) {
                // Use seconds for precision, convert to minutes
                $firstResponseSeconds = Carbon::parse($firstAgentResponse->created_at)->diffInSeconds(Carbon::parse($firstCustomerMessage->created_at));
                $firstResponseTime = round($firstResponseSeconds / 60, 1);
                if ($firstResponseTime > 0) {
                    $firstResponses[] = $firstResponseTime <= $slaTargets['first_response'];
                }
            }

            // Resolution time: agent mode prefers resolved_at - assigned_at; conversation mode uses resolved_at - created_at
            if ($conversation->resolved_at && $conversation->created_at && $conversation->resolved_at->greaterThan($conversation->created_at)) {
                    if (!empty($conversation->assigned_at) && $conversation->resolved_at->greaterThan($conversation->assigned_at)) {
                        $resolutionSeconds = $conversation->resolved_at->diffInSeconds($conversation->assigned_at);
                    } else {
                        $resolutionSeconds = $conversation->resolved_at->diffInSeconds($conversation->created_at);
                    }
                $resolutionMinutes = round($resolutionSeconds / 60, 1);
                if ($resolutionMinutes > 0) {
                    $resolutionTimes[] = $resolutionMinutes <= $slaTargets['resolution_time'];
                }
            } else {
                // fallback: check resolve messages after considerAfter or after created_at
                $resolveMessages = $conversationMessages->filter(function ($m) { return ($m->type ?? null) === 'resolve'; })->sortBy('created_at');
                foreach ($resolveMessages as $resolveMessage) {
                    if ($considerAfter && $resolveMessage->created_at->lessThan($considerAfter)) {
                        continue;
                    }
                    if ($conversation->created_at && $resolveMessage->created_at && $resolveMessage->created_at->greaterThan($conversation->created_at)) {
                        $resolutionSeconds = $resolveMessage->created_at->diffInSeconds($conversation->created_at);
                        $resolutionMinutes = round($resolutionSeconds / 60, 1);
                        if ($resolutionMinutes > 0) {
                            $resolutionTimes[] = $resolutionMinutes <= $slaTargets['resolution_time'];
                        }
                    }
                }
            }
        }

        $firstResponseSla = count($firstResponses) > 0 ? (array_sum($firstResponses) / count($firstResponses)) * 100 : 0;
        $resolutionSla = count($resolutionTimes) > 0 ? (array_sum($resolutionTimes) / count($resolutionTimes)) * 100 : 0;

        return [
            'first_response_time' => [
                'target' => '< ' . $slaTargets['first_response'] . ' min',
                'actual' => $this->getAverageResponseTime($conversations) . ' min',
                'percentage' => round($firstResponseSla, 1),
                // status by SLA percentage
                'status_by_percentage' => $firstResponseSla >= 95 ? 'exceeding' : ($firstResponseSla >= 80 ? 'meeting' : 'below'),
                // status by average value (<= target is on_target)
                'status' => ($this->getAverageResponseTime($conversations) <= $slaTargets['first_response']) ? 'on_target' : 'above_target'
            ],
            'resolution_time' => [
                'target' => '< ' . $slaTargets['resolution_time'] . ' min',
                'actual' => $this->getAverageResolutionTime($conversations) . ' min',
                'percentage' => round($resolutionSla, 1),
                'status_by_percentage' => $resolutionSla >= 90 ? 'exceeding' : ($resolutionSla >= 75 ? 'meeting' : 'below'),
                'status' => ($this->getAverageResolutionTime($conversations) <= $slaTargets['resolution_time']) ? 'on_target' : 'above_target'
            ]
        ];
    }

    private function getActivityTimeline($conversations)
    {
        $activities = [];

        // Recent conversations
        $recentConversations = $conversations->sortByDesc('created_at')->take(5);
        foreach ($recentConversations as $conversation) {
            $fullName = trim(($conversation->contact->name ?? '') . ' ' . ($conversation->contact->lastname ?? ''));
            if (empty($fullName)) {
                $fullName = $conversation->contact->phone_e164 ?? 'Customer';
            }
            $activities[] = [
                'action' => 'Started conversation with ' . $fullName,
                'time' => $conversation->created_at->diffForHumans(),
                'type' => 'conversation_start'
            ];
        }

        // Recent resolutions
        $recentResolutions = $conversations->where('status', 'resolve')
            ->sortByDesc('resolved_at')
            ->take(3);

        foreach ($recentResolutions as $resolution) {
            $activities[] = [
                'action' => 'Resolved conversation',
                'time' => $resolution->resolved_at->diffForHumans(),
                'type' => 'resolution'
            ];
        }

        return array_slice($activities, 0, 8); // Return most recent 8 activities
    }

    private function getAverageResponseTime($conversations)
    {
        $agentId = $this->agentId ?? auth()->user()->id;
        $totalTime = 0;
        $count = 0;

        foreach ($conversations as $conversation) {

            $conversationMessages = $conversation->relationLoaded('messages') ? $conversation->messages->sortBy('created_at') : Message::where('conversation_id', $conversation->id)->orderBy('created_at')->get();

            // determine earliest messages to consider (agent mode: use assigned_at when present)
            $considerAfter = null;
            if (!empty($conversation->assigned_at)) {
                $considerAfter = $conversation->assigned_at;
            }

            $firstCustomerMessage = $conversationMessages->first(function ($m) use ($considerAfter) {
                if (($m->direction ?? null) !== 'in') return false;
                if ($considerAfter && ($m->created_at ?? null) && $m->created_at->lessThan($considerAfter)) return false;
                return true;
            });

            // Find the first 'out' message after the customer's first message (do NOT require user_id)
            $firstAgentResponse = null;
            if ($firstCustomerMessage) {
                $firstAgentResponse = $conversationMessages->first(function ($m) use ($firstCustomerMessage) {
                    return ($m->direction ?? null) === 'out' && ($m->created_at ?? null) && $m->created_at->greaterThan($firstCustomerMessage->created_at) && in_array($m->type ?? 'text', ['text', 'template']);
                });
            }

            if ($firstCustomerMessage && $firstAgentResponse && $firstAgentResponse->created_at->greaterThan($firstCustomerMessage->created_at)) {
                // use seconds for precision and convert to minutes with 1 decimal
                $responseSeconds = $firstAgentResponse->created_at->diffInSeconds($firstCustomerMessage->created_at);
                $responseMinutes = round($responseSeconds / 60, 1);
                if ($responseMinutes > 0) {
                    $totalTime += $responseMinutes;
                    $count++;
                }
            }
        }

        return $count > 0 ? round($totalTime / $count, 1) : 0;
    }

    private function getAverageResolutionTime($conversations)
    {
        $totalTime = 0;
        $count = 0;

        foreach ($conversations->where('status', 'resolve') as $conversation) {
            if ($conversation->resolved_at && $conversation->created_at && $conversation->resolved_at > $conversation->created_at) {
                // choose source depending on metric mode
                    if (!empty($conversation->assigned_at) && $conversation->resolved_at->greaterThan($conversation->assigned_at)) {
                        $resolutionSeconds = $conversation->resolved_at->diffInSeconds($conversation->assigned_at);
                    } else {
                        $resolutionSeconds = $conversation->resolved_at->diffInSeconds($conversation->created_at);
                    }
                // use seconds for precision and convert to minutes
                $resolutionMinutes = round($resolutionSeconds / 60, 1);
                if ($resolutionMinutes > 0) {
                    $totalTime += $resolutionMinutes;
                    $count++;
                }
            }
        }

        return $count > 0 ? round(($totalTime / $count), 1) : 0;
    }

    private function getColorForIndex($index)
    {
        $colors = ['#8884d8', '#82ca9d', '#ffc658', '#ff7c7c', '#8dd1e1', '#d084d0', '#ffb347', '#87ceeb'];
        return $colors[$index % count($colors)];
    }
}