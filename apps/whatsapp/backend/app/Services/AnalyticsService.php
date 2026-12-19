<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use Carbon\Carbon;

class AnalyticsService
{
    /**
     * Return assignment windows for a conversation.
     * Each window is an array with assignment info, first agent reply and first resolve after that assignment.
     *
     * @param Conversation $conversation
     * @param array $opts
     * @return array
     */
    public function conversationAssignmentWindows(Conversation $conversation, array $opts = [])
    {
        // Fetch assignment/transfer messages
        $assignments = Message::where('conversation_id', $conversation->id)
            ->whereIn('type', ['assignment', 'transfer'])
            ->orderBy('created_at')
            ->get();

        // If no explicit assignment messages, fall back to conversation creation as a single window
        if ($assignments->isEmpty()) {
            $assignmentFallback = (object)[
                'id' => null,
                'created_at' => $conversation->created_at,
                'metadata' => [],
            ];
            $assignments = collect([$assignmentFallback]);
        }

        $windows = [];

        foreach ($assignments as $idx => $assign) {
            $assignedAt = Carbon::parse($assign->created_at);

            $next = $assignments->get($idx + 1);
            $windowEnd = $next ? Carbon::parse($next->created_at) : null;

            // Extract assignment metadata (agent id/name) when available
            $assignMeta = [];
            if (isset($assign->metadata)) {
                if (is_array($assign->metadata)) {
                    $assignMeta = $assign->metadata;
                } elseif (is_object($assign->metadata)) {
                    $assignMeta = (array) $assign->metadata;
                }
            }

            // Use only the explicit assigned_to_id key to determine assigned agent
            $assignedAgentId = $assignMeta['assigned_to_id'] ?? null;
            $assignedAgentName = $assignMeta['assigned_to_name'] ?? null;

            // First agent reply after assignment: pick the first outgoing text/template/button message
            $replyQ = Message::where('conversation_id', $conversation->id)
                ->where('direction', 'out')
                ->whereIn('type', ['text', 'template', 'button'])
                ->where('created_at', '>', $assignedAt);

            if ($windowEnd) {
                $replyQ->where('created_at', '<', $windowEnd);
            }

            $reply = $replyQ->orderBy('created_at')->first();

            // First resolve after assignment
            $resolveQ = Message::where('conversation_id', $conversation->id)
                ->where('type', 'resolve')
                ->where('created_at', '>', $assignedAt);
            if ($windowEnd) {
                $resolveQ->where('created_at', '<', $windowEnd);
            }
            $resolve = $resolveQ->orderBy('created_at')->first();

            $firstResponseAt = $reply ? Carbon::parse($reply->created_at) : null;
            $resolvedAt = $resolve ? Carbon::parse($resolve->created_at) : null;

            // Resolve metadata (who resolved)
            $resolveMeta = [];
            if ($resolve && isset($resolve->metadata)) {
                if (is_array($resolve->metadata)) {
                    $resolveMeta = $resolve->metadata;
                } elseif (is_object($resolve->metadata)) {
                    $resolveMeta = (array) $resolve->metadata;
                }
            }

            // Prefer explicit resolved_by_id/name keys when available
            $resolvedById = $resolveMeta['resolved_by_id'] ?? $resolveMeta['from_agent_id'] ?? $resolveMeta['resolved_by'] ?? $resolveMeta['agent_id'] ?? null;
            $resolvedByName = $resolveMeta['resolved_by_name'] ?? $resolveMeta['from_agent_name'] ?? $resolveMeta['agent_name'] ?? null;

            $windows[] = [
                'assignment_message_id' => $assign->id ?? null,
                'assigned_at' => optional($assignedAt)->toIso8601String(),
                // Agent id not stored on messages; leave null
                'assigned_agent_id' => $assignedAgentId,
                'assigned_agent_name' => $assignedAgentName,
                'first_agent_response_message_id' => $reply->id ?? null,
                'first_agent_response_at' => optional($firstResponseAt)->toIso8601String(),
                // valid only when reply exists and reply.created_at > assigned_at and (no windowEnd or reply < windowEnd)
                'first_response_seconds' => ( $reply && $firstResponseAt && $firstResponseAt->gt($assignedAt) && (is_null($windowEnd) || $firstResponseAt->lt($windowEnd)) ) ? $firstResponseAt->diffInSeconds($assignedAt) : null,
                'resolved_message_id' => $resolve->id ?? null,
                'resolved_at' => optional($resolvedAt)->toIso8601String(),
                'resolution_seconds' => ( $resolve && $resolvedAt && $resolvedAt->gt($assignedAt) && (is_null($windowEnd) || $resolvedAt->lt($windowEnd)) ) ? $resolvedAt->diffInSeconds($assignedAt) : null,
                'resolved_by_agent_id' => $resolvedById,
                'resolved_by_agent_name' => $resolvedByName,
            ];
        }

        return $windows;
    }

    /**
     * Compute aggregates for a conversation based on assignment windows
     */
    public function conversationMetrics(Conversation $conversation, array $opts = [])
    {
        $windows = $this->conversationAssignmentWindows($conversation, $opts);

        $count = count($windows);
        $firstResponseValues = array_filter(array_column($windows, 'first_response_seconds'));
        $resolutionValues = array_filter(array_column($windows, 'resolution_seconds'));

        $avgFirstResponse = $firstResponseValues ? (int)round(array_sum($firstResponseValues) / count($firstResponseValues)) : null;
        $avgResolution = $resolutionValues ? (int)round(array_sum($resolutionValues) / count($resolutionValues)) : null;

        // percent resolved within 1 hour
        $resolvedWithinHour = 0;
        foreach ($windows as $w) {
            if (!is_null($w['resolution_seconds']) && $w['resolution_seconds'] <= 3600) {
                $resolvedWithinHour++;
            }
        }
        $pctResolvedWithinHour = $count ? round(($resolvedWithinHour / $count) * 100, 2) : null;

        return [
            'count' => $count,
            'avg_first_response_seconds' => $avgFirstResponse,
            'avg_resolution_seconds' => $avgResolution,
            'pct_resolved_within_3600_seconds' => $pctResolvedWithinHour,
            'windows' => $windows,
        ];
    }

    /**
     * Aggregate assignment windows across conversations grouped by assigned agent.
     * Returns per-agent averages and overall summary.
     *
     * @param array $opts  Optional filters: from, to (date strings)
     * @return array
     */
    public function agentAggregates(array $opts = [])
    {
        $from = isset($opts['from']) ? Carbon::parse($opts['from']) : null;
        $to = isset($opts['to']) ? Carbon::parse($opts['to']) : null;

        $assignQ = Message::whereIn('type', ['assignment', 'transfer']);
        if ($from) {
            $assignQ->where('created_at', '>=', $from);
        }
        if ($to) {
            $assignQ->where('created_at', '<=', $to);
        }

        $assignments = $assignQ->orderBy('conversation_id')->orderBy('created_at')->get();

        $byConv = $assignments->groupBy('conversation_id');

        $agentBuckets = [];
        $overall = [
            'windows' => 0,
            'first_response_sum' => 0,
            'first_response_count' => 0,
            'resolution_sum' => 0,
            'resolution_count' => 0,
            'resolved_windows' => 0,
        ];

        foreach ($byConv as $convId => $assignList) {
            $assignList = $assignList->values();
            foreach ($assignList as $idx => $assign) {
                $assignedAt = Carbon::parse($assign->created_at);
                $next = $assignList->get($idx + 1);
                $windowEnd = $next ? Carbon::parse($next->created_at) : null;

                // Extract assigned_to_id
                $assignMeta = [];
                if (isset($assign->metadata)) {
                    if (is_array($assign->metadata)) {
                        $assignMeta = $assign->metadata;
                    } elseif (is_object($assign->metadata)) {
                        $assignMeta = (array) $assign->metadata;
                    }
                }

                $assignedToId = $assignMeta['assigned_to_id'] ?? null;
                $assignedToName = $assignMeta['assigned_to_name'] ?? null;
                if (!$assignedToId) {
                    // skip windows without assigned agent
                    continue;
                }

                // first agent reply in window
                $replyQ = Message::where('conversation_id', $convId)
                    ->where('direction', 'out')
                    ->whereIn('type', ['text', 'template', 'button'])
                    ->where('created_at', '>', $assignedAt);
                if ($windowEnd) {
                    $replyQ->where('created_at', '<', $windowEnd);
                }
                $reply = $replyQ->orderBy('created_at')->first();

                // first resolve in window
                $resolveQ = Message::where('conversation_id', $convId)
                    ->where('type', 'resolve')
                    ->where('created_at', '>', $assignedAt);
                if ($windowEnd) {
                    $resolveQ->where('created_at', '<', $windowEnd);
                }
                $resolve = $resolveQ->orderBy('created_at')->first();

                // compute firstResponseSeconds only if reply exists and is strictly after assignedAt and before windowEnd
                $firstResponseSeconds = null;
                $firstResponseWasInvalid = false;
                if ($reply) {
                    $rAt = Carbon::parse($reply->created_at);
                    if ($rAt->gt($assignedAt) && (is_null($windowEnd) || $rAt->lt($windowEnd))) {
                        $firstResponseSeconds = $rAt->diffInSeconds($assignedAt);
                    } else {
                        $firstResponseWasInvalid = true;
                    }
                }

                // compute resolutionSeconds only if resolve exists and is strictly after assignedAt and before windowEnd
                $resolutionSeconds = null;
                $resolutionWasInvalid = false;
                if ($resolve) {
                    $resAt = Carbon::parse($resolve->created_at);
                    if ($resAt->gt($assignedAt) && (is_null($windowEnd) || $resAt->lt($windowEnd))) {
                        $resolutionSeconds = $resAt->diffInSeconds($assignedAt);
                    } else {
                        $resolutionWasInvalid = true;
                    }
                }

                // initialize bucket
                if (!isset($agentBuckets[$assignedToId])) {
                    $agentBuckets[$assignedToId] = [
                        'agent_id' => $assignedToId,
                        'agent_name' => $assignedToName,
                        'windows' => 0,
                        'first_response_sum' => 0,
                        'first_response_count' => 0,
                        'resolution_sum' => 0,
                        'resolution_count' => 0,
                        'resolved_windows' => 0,
                    ];
                }

                $bucket = &$agentBuckets[$assignedToId];
                $bucket['windows']++;
                $overall['windows']++;
                if (!is_null($firstResponseSeconds)) {
                    $bucket['first_response_sum'] += $firstResponseSeconds;
                    $bucket['first_response_count']++;
                    $overall['first_response_sum'] += $firstResponseSeconds;
                    $overall['first_response_count']++;
                }
                if (!is_null($resolutionSeconds)) {
                    $bucket['resolution_sum'] += $resolutionSeconds;
                    $bucket['resolution_count']++;
                    $bucket['resolved_windows']++;
                    $overall['resolution_sum'] += $resolutionSeconds;
                    $overall['resolution_count']++;
                    $overall['resolved_windows']++;
                }
                // track data issues where timestamps are invalid (reply/resolve not strictly after assignment or outside window)
                if ($firstResponseWasInvalid) {
                    $overall['data_issues_invalid_first_response'] = ($overall['data_issues_invalid_first_response'] ?? 0) + 1;
                }
                if ($resolutionWasInvalid) {
                    $overall['data_issues_invalid_resolution'] = ($overall['data_issues_invalid_resolution'] ?? 0) + 1;
                }
                unset($bucket);
            }
        }

        // Build result per agent
        $agents = [];
        foreach ($agentBuckets as $a) {
            $agents[] = [
                'agent_id' => $a['agent_id'],
                'agent_name' => $a['agent_name'],
                'windows' => $a['windows'],
                'avg_first_response_seconds' => $a['first_response_count'] ? (int)round($a['first_response_sum'] / $a['first_response_count']) : null,
                'avg_resolution_seconds' => $a['resolution_count'] ? (int)round($a['resolution_sum'] / $a['resolution_count']) : null,
                'resolved_windows' => $a['resolved_windows'],
            ];
        }

        $overallResult = [
            'windows' => $overall['windows'],
            'avg_first_response_seconds' => $overall['first_response_count'] ? (int)round($overall['first_response_sum'] / $overall['first_response_count']) : null,
            'avg_resolution_seconds' => $overall['resolution_count'] ? (int)round($overall['resolution_sum'] / $overall['resolution_count']) : null,
            'resolved_windows' => $overall['resolved_windows'],
        ];

        return [
            'agents' => $agents,
            'overall' => $overallResult,
        ];
    }
}
