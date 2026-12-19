import { Dispatch } from 'redux';
import { ThunkAction } from 'redux-thunk';
import * as constants from '../constants/agentConstants';
import type { Agent, TypingUser } from '../types';
import type { RootState } from '../store';
import { api } from '../../services/http';

// Agent CRUD Actions
export const fetchAgentsRequest = () => ({
  type: constants.FETCH_AGENTS_REQUEST,
});

export const fetchAgentsSuccess = (agents: Agent[]) => ({
  type: constants.FETCH_AGENTS_SUCCESS,
  payload: agents,
});

export const fetchAgentsFail = (error: string) => ({
  type: constants.FETCH_AGENTS_FAIL,
  payload: error,
});

export const fetchAgents = (departmentId?: number) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchAgentsRequest());
    try {
      // Real API call to backend
      const response = await api.listTeam(departmentId);
      // Handle paginated response: { data: [...] }
      const teamData = Array.isArray(response?.data) ? response.data : response?.data?.data || response?.data || response;
      const agents: Agent[] = teamData.map((member: any) => {
        // Check multiple possible fields for online status
        const onlineStatus = member.is_online || member.online || member.presence || 'offline';
        const status = onlineStatus === true || onlineStatus === 'online' || onlineStatus === 1 ? 'online' :
                      onlineStatus === 'busy' ? 'busy' :
                      onlineStatus === 'away' ? 'away' : 'offline';

        return {
          id: member.id.toString(),
          name: member.name,
          email: member.email,
          status: status as 'online' | 'busy' | 'away' | 'offline',
          avatar: member.name.split(' ').map((n: string) => n[0]).join('').toUpperCase(),
          conversations: member.conversations_count || 0,
          workload: member.conversations_count || 0,
          availableForAssignment: status === 'online',
          department_id: member.department_id,
          lastSeen: member.last_seen_at ? new Date(member.last_seen_at) : undefined,
        };
      });
      dispatch(fetchAgentsSuccess(agents));
    } catch (error) {
      dispatch(fetchAgentsFail(
        error instanceof Error ? error.message : 'Failed to fetch agents'
      ));
    }
  };
};

export const fetchAllAgents = () => {
    return async (dispatch: Dispatch) => {
      dispatch(fetchAgentsRequest());
      try {
        // Use the new endpoint that bypasses department filtering
        const response = await api.listAllAgents();

        // Handle the response structure: { success: true, data: [...] }
        const teamData = response?.data || response?.data?.data || response;

        const agents: Agent[] = Array.isArray(teamData) ? teamData.map((member: any) => {
          // Use presence field directly from API response
          const status = member.presence === 'online' ? 'online' :
                        member.presence === 'busy' ? 'busy' :
                        member.presence === 'away' ? 'away' : 'offline';

          return {
            id: member.id.toString(),
            name: member.name,
            email: member.email,
            status: status as 'online' | 'busy' | 'away' | 'offline',
            presence: status as 'online' | 'busy' | 'away' | 'offline', // Keep both for compatibility
            avatar: member.name.split(' ').map((n: string) => n[0]).join('').toUpperCase(),
            conversations: member.open_cnt || member.conversations_count || 0,
            workload: member.open_cnt || member.conversations_count || 0,
            availableForAssignment: status === 'online',
            department_id: member.department_id,
            lastSeen: member.last_seen_at ? new Date(member.last_seen_at) : undefined,
          // Add backend-calculated counts
          conversation_counts: member.conversation_counts,
          conversation_counts_by_dept: member.conversation_counts_by_dept,
        };
        }) : [];

        dispatch(fetchAgentsSuccess(agents));
      } catch (error) {
        dispatch(fetchAgentsFail(
          error instanceof Error ? error.message : 'Failed to fetch all agents'
        ));
      }
    };
  };

// Efficient status and conversation count polling for real-time updates
export const pollAgentStatuses = (currentUserId?: number) => {
  return async (dispatch: Dispatch, getState: () => any) => {
    try {
      const response = await api.listAllAgents();
      const teamData = response?.data || response?.data?.data || response;
      const currentAgents = getState().agents.agents;

      if (Array.isArray(teamData)) {
        // Create maps for efficient comparison
        const currentStatusMap = new Map(
          currentAgents.map((agent: any) => [agent.id, { status: agent.status, conversations: agent.conversations }])
        );

        // Find agents with status or conversation count changes
        const updates = teamData
          .filter((member: any) => {
            const currentData = currentStatusMap.get(member.id.toString());
            if (!currentData) return false; // New agent, skip (handled by full fetch)

            const newStatus = member.presence === 'online' ? 'online' :
                            member.presence === 'busy' ? 'busy' :
                            member.presence === 'away' ? 'away' : 'offline';
            const newConversations = member.open_cnt || member.conversations_count || 0;

            return currentData.status !== newStatus || currentData.conversations !== newConversations;
          })
          .map((member: any) => ({
            id: member.id.toString(),
            status: (member.presence === 'online' ? 'online' :
                    member.presence === 'busy' ? 'busy' :
                    member.presence === 'away' ? 'away' : 'offline') as 'online' | 'busy' | 'away' | 'offline',
            conversations: member.open_cnt || member.conversations_count || 0
          }));

        // Only dispatch if there are actual changes
        if (updates.length > 0) {
          // Update multiple agents at once
          updates.forEach(update => {
            dispatch({
              type: 'UPDATE_AGENT_STATUS_AND_CONVERSATIONS',
              payload: {
                agentId: update.id,
                status: update.status,
                conversations: update.conversations
              }
            });
          });
        }

        // CRITICAL: Update current user's conversation counts for real-time badge updates
        if (currentUserId) {
          const currentUserData = teamData.find((member: any) => member.id === currentUserId);
          if (currentUserData) {
            dispatch({
              type: 'UPDATE_AGENT_COUNTS',
              payload: {
                agentId: currentUserId.toString(),
                conversation_counts: currentUserData.conversation_counts,
                conversation_counts_by_dept: currentUserData.conversation_counts_by_dept
              }
            });
          }
        }

        // OPTIMIZATION: Extract ALL conversation types from agent API per department
        if (currentUserId) {
          const currentUserAgent = teamData.find((member: any) => member.id === currentUserId);
          
          if (currentUserAgent) {
            // Helper function to format last message for conversation preview
            const formatLastMessage = (lastMessageObj: any): string => {
              if (!lastMessageObj || typeof lastMessageObj !== 'object') {
                return typeof lastMessageObj === 'string' ? lastMessageObj : '';
              }

              const { type, body, metadata } = lastMessageObj;

              switch (type) {
                case 'text':
                  return body || '';
                case 'image':
                  return '📷 Image';
                case 'audio':
                  return '🎵 Audio';
                case 'video':
                  return '🎥 Video';
                case 'document':
                  return '📄 Document';
                case 'sticker':
                  return '🎭 Sticker';
                case 'location':
                  return '📍 Location';
                case 'contacts':
                  return '👤 Contact';
                case 'interactive':
                  // Interactive messages (buttons, lists, etc.)
                  if (metadata?.interactive_type === 'button') {
                    return '🔘 Interactive buttons';
                  } else if (metadata?.interactive_type === 'list') {
                    return '📋 Interactive list';
                  }
                  return '🔄 Interactive message';
                case 'assignment':
                  if (metadata?.assigned_to_id) {
                    return `Conversation assigned to: Agent ${metadata.assigned_to_id}`;
                  }
                  return 'Conversation assigned';
                case 'transfer':
                  if (metadata?.from_dept_id && metadata?.to_dept_id) {
                    return `Transferred from Dept ${metadata.from_dept_id} to Dept ${metadata.to_dept_id}`;
                  }
                  return 'Conversation transferred';
                default:
                  return body || type || '';
              }
            };

            // Helper function to transform backend conversations to Redux format
            const transformConversations = (convs: any[]) => {
              if (!Array.isArray(convs)) return [];
              
              return convs.map((conv: any) => {
                const contact = conv.contact || null;
                const customerName = (typeof conv.customer_name === 'string' && conv.customer_name.trim()) ?
                  conv.customer_name.trim() :
                  (contact?.name || contact?.lastname ?
                  `${contact?.name || ''} ${contact?.lastname || ''}`.trim() :
                  contact?.phone_e164 || contact?.wa_id || conv.phone || `Customer #${conv.id}`);

                // Format last message using the helper function
                let lastMessage = '';
                if (conv.last_message && typeof conv.last_message === 'object') {
                  lastMessage = formatLastMessage(conv.last_message);
                } else {
                  lastMessage = conv.last_body || conv.last_message || '';
                }

                // Calculate SLA timer and status based on last_message_at
                const timestamp = conv.last_message_at || conv.updated_at || conv.created_at || new Date().toISOString();
                let slaTimer = '0h';
                let slaStatus: 'safe' | 'warning' | 'critical' = 'safe';
                
                try {
                  const date = new Date(timestamp);
                  const now = new Date();
                  const diffMs = now.getTime() - date.getTime();
                  const diffMins = Math.floor(diffMs / (1000 * 60));
                  const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
                  const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
                  
                  // Format SLA timer
                  if (diffMins < 1) slaTimer = 'now';
                  else if (diffMins < 60) slaTimer = `${diffMins}m`;
                  else if (diffHours < 24) slaTimer = `${diffHours}h`;
                  else slaTimer = `${diffDays}d`;
                  
                  // Calculate SLA status
                  if (diffHours < 1) slaStatus = 'safe';
                  else if (diffHours < 4) slaStatus = 'warning';
                  else slaStatus = 'critical';
                } catch {
                  // Keep defaults if timestamp parsing fails
                }

                return {
                  id: conv.id,
                  customerName,
                  lastMessage: lastMessage ? lastMessage.slice(0, 80) : '',
                  timestamp,
                  unreadCount: Number(conv.unread_count ?? conv.is_unread ?? 0),
                  type: 'General',
                  department_id: conv.department_id,
                  contact_id: conv.contact_id || contact?.id || null,
                  tags: Array.isArray(conv.tags) ? conv.tags : [],
                  channel: 'whatsapp',
                  phone: contact?.phone_e164 || contact?.wa_id || contact?.phone || conv.phone || '',
                  status: conv.status || 'open',
                  assigned_to: conv.assigned_to,
                  slaTimer,
                  slaStatus,
                  avatar: customerName.split(' ').map((n: string) => n[0]).join('').toUpperCase().slice(0, 2),
                  // Pin data from agent API
                  isPinned: conv.is_pinned && conv.pin?.expires_at && new Date(conv.pin.expires_at.replace(' ', 'T') + '+04:00') > new Date(),
                  pinnedUntil: conv.pin?.expires_at ? new Date(conv.pin.expires_at.replace(' ', 'T') + '+04:00') : undefined,
                  pinnedBy: conv.pin?.user?.name || undefined,
                  // Other fields
                  contact: contact,
                  onhold_at: conv.onhold_at,
                  onhold_reason: conv.onhold_reason,
                  onhold_details: conv.onhold_details,
                  awaiting_dept: conv.awaiting_dept,
                  isManuallyUnread: conv.is_unread === 1 || conv.is_unread === true
                };
              });
            };

            // Collect all conversations from all departments
            const allConversations: any[] = [];
            const mineConversations: any[] = [];
            const awaitingConversations: any[] = [];
            const onholdConversations: any[] = [];
            const noDeptConversations: any[] = [];
            
            // Extract from department-specific arrays
            if (currentUserAgent.conversation_counts_by_dept) {
              Object.values(currentUserAgent.conversation_counts_by_dept).forEach((deptData: any) => {
                if (deptData.all_conversations) {
                  allConversations.push(...transformConversations(deptData.all_conversations));
                }
                if (deptData.mine_conversations) {
                  mineConversations.push(...transformConversations(deptData.mine_conversations));
                }
                if (deptData.awaiting_conversations) {
                  awaitingConversations.push(...transformConversations(deptData.awaiting_conversations));
                }
                if (deptData.onhold_conversations) {
                  onholdConversations.push(...transformConversations(deptData.onhold_conversations));
                }
              });
            }

            // Add conversations from top-level conversation_counts (awaiting & no_dept)
            if (currentUserAgent.conversation_counts) {
              if (Array.isArray(currentUserAgent.conversation_counts.awaiting_conversations)) {
                const topLevelAwaiting = transformConversations(currentUserAgent.conversation_counts.awaiting_conversations);
                topLevelAwaiting.forEach((conv: any) => {
                  if (!awaitingConversations.find((c: any) => c.id === conv.id)) {
                    awaitingConversations.push(conv);
                  }
                });
              }
              
              if (Array.isArray(currentUserAgent.conversation_counts.no_dept_conversations)) {
                const topLevelNoDept = transformConversations(currentUserAgent.conversation_counts.no_dept_conversations);
                topLevelNoDept.forEach((conv: any) => {
                  if (!noDeptConversations.find((c: any) => c.id === conv.id)) {
                    noDeptConversations.push(conv);
                  }
                });
              }
            }

            // CRITICAL: Add "mine" conversations from top-level conversations array
            // This is the main source for "Mine" filter
            if (Array.isArray(currentUserAgent.conversations)) {
              const topLevelMine = transformConversations(currentUserAgent.conversations);
              // Merge and deduplicate
              topLevelMine.forEach((conv: any) => {
                if (!mineConversations.find((c: any) => c.id === conv.id)) {
                  mineConversations.push(conv);
                }
              });
            }

            // Always dispatch - even if some arrays are empty
            dispatch({
              type: 'conversations/UPDATE_AGENT_CONVERSATIONS',
              payload: {
                all: allConversations,
                mine: mineConversations,
                awaiting: awaitingConversations,
                onhold: onholdConversations,
                no_dept: noDeptConversations
              }
            });
          }
        }
      }
    } catch (error) {
      // Silent fail for polling - don't disrupt UI
      console.warn('Status polling error:', error);
    }
  };
};

// Agent Status Actions
export const updateAgentStatusRequest = () => ({
  type: constants.UPDATE_AGENT_STATUS_REQUEST,
});

export const updateAgentStatusSuccess = (agentId: string, status: Agent['status']) => ({
  type: constants.UPDATE_AGENT_STATUS_SUCCESS,
  payload: { agentId, status },
});

export const updateAgentStatusFail = (error: string) => ({
  type: constants.UPDATE_AGENT_STATUS_FAIL,
  payload: error,
});

export const updateAgentStatus = (agentId: string, status: Agent['status']) => {
  return async (dispatch: Dispatch) => {

    // Optimistic update - update UI immediately without loading state
    dispatch(updateAgentStatusSuccess(agentId, status));

    try {
      // Real API call to change agent status
      const agentStatuses = { agent_id: agentId, presence: status };

      await api.changeAgentStatus(agentStatuses);

      // Success - UI already updated optimistically

    } catch (error) {
      // Revert optimistic update on failure
      // Note: In a real app, you'd want to revert the status change
      dispatch(updateAgentStatusFail(
        error instanceof Error ? error.message : 'Failed to update agent status'
      ));
    }
  };
};

// Convenience status actions
export const setAgentOnline = (agentId: string) => ({
  type: constants.SET_AGENT_ONLINE,
  payload: { agentId },
});

export const setAgentOffline = (agentId: string) => ({
  type: constants.SET_AGENT_OFFLINE,
  payload: { agentId },
});

export const setAgentAway = (agentId: string) => ({
  type: constants.SET_AGENT_AWAY,
  payload: { agentId },
});

// Assignment Availability Actions
export const setAvailableForAssignment = (agentId: string) => ({
  type: constants.SET_AVAILABLE_FOR_ASSIGNMENT,
  payload: { agentId },
});

export const setUnavailableForAssignment = (agentId: string) => ({
  type: constants.SET_UNAVAILABLE_FOR_ASSIGNMENT,
  payload: { agentId },
});

// Typing Indicator Actions
export const startTypingRequest = () => ({
  type: constants.START_TYPING_REQUEST,
});

export const startTypingSuccess = (agentId: string, conversationId: number) => ({
  type: constants.START_TYPING_SUCCESS,
  payload: { agentId, conversationId, timestamp: Date.now() },
});

export const startTypingFail = (error: string) => ({
  type: constants.START_TYPING_FAIL,
  payload: error,
});

export const startTyping = (agentId: string, conversationId: number) => {
  return async (dispatch: Dispatch) => {
    dispatch(startTypingRequest());
    
    try {
      // Mock API call - replace with WebSocket or real-time API
      dispatch(startTypingSuccess(agentId, conversationId));
    } catch (error) {
      dispatch(startTypingFail(
        error instanceof Error ? error.message : 'Failed to start typing indicator'
      ));
    }
  };
};

export const stopTypingRequest = () => ({
  type: constants.STOP_TYPING_REQUEST,
});

export const stopTypingSuccess = (agentId: string, conversationId: number) => ({
  type: constants.STOP_TYPING_SUCCESS,
  payload: { agentId, conversationId },
});

export const stopTypingFail = (error: string) => ({
  type: constants.STOP_TYPING_FAIL,
  payload: error,
});

export const stopTyping = (agentId: string, conversationId: number) => {
  return async (dispatch: Dispatch) => {
    dispatch(stopTypingRequest());
    
    try {
      // Mock API call - replace with WebSocket or real-time API
      dispatch(stopTypingSuccess(agentId, conversationId));
    } catch (error) {
      dispatch(stopTypingFail(
        error instanceof Error ? error.message : 'Failed to stop typing indicator'
      ));
    }
  };
};

// Typing Indicator Receivers (from WebSocket/real-time)
export const receiveTypingIndicator = (typingUser: TypingUser) => ({
  type: constants.RECEIVE_TYPING_INDICATOR,
  payload: typingUser,
});

export const clearTypingIndicator = (agentId: string, conversationId: number) => ({
  type: constants.CLEAR_TYPING_INDICATOR,
  payload: { agentId, conversationId },
});

// Auto-clear typing indicators after timeout
export const autoStartTyping = (
  agentId: string, 
  conversationId: number
): ThunkAction<void, RootState, unknown, any> => {
  return (dispatch) => {
    dispatch(startTyping(agentId, conversationId));
    
    // Auto-stop typing after 3 seconds of inactivity
    setTimeout(() => {
      dispatch(stopTyping(agentId, conversationId));
    }, 3000);
  };
};
