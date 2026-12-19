import { ConversationState, Conversation } from '../types';
import * as constants from '../constants/chatConstants';
import * as conversationConstants from '../constants/conversationConstants';
import * as tagConstants from '../constants/tagConstants';

const initialState: ConversationState = {
  conversations: [],
  selectedConversation: null,
  selectedConversationData: null,
  loading: false,
  error: null,
  // Frontend caching with different TTL for resolved vs active conversations
  lastFetchTime: null,
  cache: {
    active: { data: [], timestamp: null, ttl: 4000 }, // 4 seconds for active conversations
    resolved: { data: [], timestamp: null, ttl: 60000 }, // 60 seconds for resolved conversations
  },
};

const conversationReducer = (state = initialState, action: any): ConversationState => {
  switch (action.type) {
    case constants.SET_SELECTED_CONVERSATION:
      const selectedConv = action.payload 
        ? state.conversations.find(conv => conv.id === action.payload) || null
        : null;
      
      return {
        ...state,
        selectedConversation: action.payload,
        selectedConversationData: selectedConv,
      };

    case constants.CLEAR_SELECTED_CONVERSATION:
      return {
        ...state,
        selectedConversation: null,
        selectedConversationData: null,
      };

    case constants.FETCH_CONVERSATIONS_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.FETCH_CONVERSATIONS_SUCCESS:
       const now = Date.now();

       // Separate conversations by status for caching
       const activeConversations = action.payload.filter((conv: Conversation) =>
         conv.status !== 'resolve' && conv.status !== 'resolved'
       );
       const resolvedConversations = action.payload.filter((conv: Conversation) =>
         conv.status === 'resolve' || conv.status === 'resolved'
       );

       // Update cache with different TTL
       const updatedCache = {
         active: {
           data: activeConversations,
           timestamp: now,
           ttl: 4000, // 4 seconds for active conversations
         },
         resolved: {
           data: resolvedConversations,
           timestamp: now,
           ttl: 60000, // 60 seconds for resolved conversations
         },
       };

       // Check if selected conversation is still in the new list
       const selectedConvInNewList = state.selectedConversation
         ? action.payload.find((conv: Conversation) => conv.id === state.selectedConversation)
         : null;

       // Do NOT auto-select any conversation - keep selection null unless explicitly selected
       return {
         ...state,
         loading: false,
         conversations: action.payload,
         lastFetchTime: now,
         cache: updatedCache,
         // Clear selection if selected conversation is not in the new filtered list
         selectedConversation: selectedConvInNewList ? state.selectedConversation : null,
         selectedConversationData: selectedConvInNewList || null,
         error: null,
       };

    case constants.FETCH_CONVERSATIONS_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    case constants.ADD_CONVERSATION_SUCCESS:
      const newConversations = [action.payload, ...state.conversations];
      return {
        ...state,
        conversations: newConversations,
      };

    case constants.PIN_CONVERSATION_SUCCESS:
      return {
        ...state,
        conversations: state.conversations.map(conv =>
          conv.id === action.payload.conversationId
            ? {
                ...conv,
                isPinned: true,
                pinnedUntil: action.payload.pinnedUntil,
                pinnedBy: action.payload.pinnedBy,
              }
            : conv
        ),
        selectedConversationData: state.selectedConversation === action.payload.conversationId
          ? {
              ...state.selectedConversationData!,
              isPinned: true,
              pinnedUntil: action.payload.pinnedUntil,
              pinnedBy: action.payload.pinnedBy,
            }
          : state.selectedConversationData,
      };

    case constants.UNPIN_CONVERSATION_SUCCESS:
      return {
        ...state,
        conversations: state.conversations.map(conv =>
          conv.id === action.payload.conversationId
            ? {
                ...conv,
                isPinned: false,
                pinnedUntil: undefined,
                pinnedBy: undefined,
              }
            : conv
        ),
        selectedConversationData: state.selectedConversation === action.payload.conversationId
          ? {
              ...state.selectedConversationData!,
              isPinned: false,
              pinnedUntil: undefined,
              pinnedBy: undefined,
            }
          : state.selectedConversationData,
      };

    case constants.UPDATE_CONVERSATION_SUCCESS:
      return {
        ...state,
        conversations: state.conversations.map(conv =>
          conv.id === action.payload.id
            ? { ...conv, ...action.payload }
            : conv
        ),
        selectedConversationData: state.selectedConversation === action.payload.id
          ? { ...state.selectedConversationData!, ...action.payload }
          : state.selectedConversationData,
      };

    case constants.MARK_READ_OPTIMISTIC: {
      const { conversationId } = action.payload;
      return {
        ...state,
        conversations: state.conversations.map(c =>
          c.id === conversationId ? { ...c, unreadCount: 0, isManuallyUnread: false } : c
        ),
      };
    }

    case constants.MARK_UNREAD_OPTIMISTIC: {
      const { conversationId } = action.payload;
      return {
        ...state,
        conversations: state.conversations.map(c =>
          c.id === conversationId ? { ...c, isManuallyUnread: true } : c
        ),
      };
    }

    // FRONTEND-LOGIC PATTERN: Instant conversation list updates
    case 'UPDATE_CONVERSATION_LAST_MESSAGE': {
      const { conversationId: updateId, lastMessage, lastMessageAt, status, unreadCount, assigned_to } = action.payload;
      const updatedConversations = state.conversations.map(conv =>
        conv.id === updateId
          ? { 
              ...conv, 
              lastMessage, 
              timestamp: lastMessageAt,
              ...(status !== undefined && { status }),
              ...(unreadCount !== undefined && { unreadCount }),
              ...(assigned_to !== undefined && { assigned_to })
            }
          : conv
      );
      
      // Sort by last message time (most recent first) - frontend-logic pattern
      updatedConversations.sort((a, b) =>
        new Date(b.timestamp || 0).getTime() - new Date(a.timestamp || 0).getTime()
      );

      return {
        ...state,
        conversations: updatedConversations,
        selectedConversationData: state.selectedConversation === updateId && state.selectedConversationData
          ? { 
              ...state.selectedConversationData, 
              lastMessage, 
              timestamp: lastMessageAt,
              ...(status !== undefined && { status }),
              ...(unreadCount !== undefined && { unreadCount }),
              ...(assigned_to !== undefined && { assigned_to })
            }
          : state.selectedConversationData,
      };
    }

    // Add new conversation from polling
    case 'ADD_NEW_CONVERSATION':
    case 'conversations/ADD_NEW_CONVERSATION': {
      const newConv = action.payload;
      // Check if conversation already exists
      if (state.conversations.some(c => c.id === newConv.id)) {
        return state;
      }
      
      const updatedConversations = [newConv, ...state.conversations];
      
      // Sort by last message time
      updatedConversations.sort((a, b) =>
        new Date(b.timestamp || 0).getTime() - new Date(a.timestamp || 0).getTime()
      );

      return {
        ...state,
        conversations: updatedConversations,
      };
    }

    // OPTIMIZATION: Update "My Active Conversations" from agent polling (real-time, efficient)
    case 'conversations/UPDATE_MY_ACTIVE_CONVERSATIONS': {
      const myActiveConversations = action.payload;
      
      // Create a map of existing conversations for efficient lookup
      const existingConvMap = new Map(
        state.conversations.map(conv => [conv.id, conv])
      );
      
      // Merge new data with existing conversations, preserving lastMessage and other fields
      const updatedConversations = [...state.conversations];
      const myActiveIds = new Set<number>();
      
      myActiveConversations.forEach((newConv: any) => {
        myActiveIds.add(newConv.id);
        const existing = existingConvMap.get(newConv.id);
        
        if (existing) {
          // Update existing conversation, preserve lastMessage if not provided
          const index = updatedConversations.findIndex(c => c.id === newConv.id);
          const hasNewContact = !!(newConv.contact && Object.keys(newConv.contact).length > 0);
          const mergedContact = hasNewContact ? newConv.contact : existing.contact;
          const mergedPhone = newConv.phone || existing.phone;
          const mergedCustomerName = newConv.customerName?.startsWith('Customer #')
            ? (existing.customerName || newConv.customerName)
            : (newConv.customerName || existing.customerName);
          updatedConversations[index] = {
            ...existing,
            ...newConv,
            customerName: mergedCustomerName,
            phone: mergedPhone,
            contact: mergedContact,
            lastMessage: newConv.lastMessage || existing.lastMessage, // Preserve existing lastMessage
          };
        } else {
          // Add new conversation
          updatedConversations.push(newConv);
        }
      });
      
      // Sort by timestamp (most recent first)
      updatedConversations.sort((a, b) =>
        new Date(b.timestamp || 0).getTime() - new Date(a.timestamp || 0).getTime()
      );
      
      return {
        ...state,
        conversations: updatedConversations,
      };
    }

    // NEW: Update ALL conversation types from agent API (all, mine, awaiting, onhold, no_dept)
    case 'conversations/UPDATE_AGENT_CONVERSATIONS': {
      const { all, mine, awaiting, onhold, no_dept } = action.payload;
      
      // Merge all conversation types and deduplicate by ID
      // IMPORTANT: Include no_dept conversations in the main list since they should be visible
      const conversationMap = new Map();
      
      [...(all || []), ...(mine || []), ...(awaiting || []), ...(onhold || []), ...(no_dept || [])].forEach(conv => {
        if (!conversationMap.has(conv.id)) {
          conversationMap.set(conv.id, conv);
        }
      });
      
      const agentConversations = Array.from(conversationMap.values());
      const agentConvIds = new Set(agentConversations.map(c => c.id));

      // Guardrail: avoid wiping active inbox if polling payload is unexpectedly empty.
      // Keep existing state until next successful payload arrives.
      const incomingIsEmpty =
        (all?.length || 0) === 0 &&
        (mine?.length || 0) === 0 &&
        (awaiting?.length || 0) === 0 &&
        (onhold?.length || 0) === 0 &&
        (no_dept?.length || 0) === 0;

      if (incomingIsEmpty && state.conversations.length > 0) {
        return state;
      }
      
      // OPTIMIZATION: Build map of existing conversations for O(1) lookups
      const existingMap = new Map(state.conversations.map(c => [c.id, c]));
      
      // CRITICAL: Agent API only manages ACTIVE conversations
      // Preserve resolved conversations from conversation API, BUT:
      // - Exclude conversations that were assigned/transferred (status changed to 'open')
      // - Exclude conversations in agent API (they're now active)
      const resolvedConversations: any[] = [];
      for (const [id, conv] of existingMap) {
        if ((conv.status === 'resolved' || conv.status === 'resolve') && !agentConvIds.has(id)) {
          resolvedConversations.push(conv);
        }
      }
      
      // CRITICAL: Agent API is source of truth for active conversations
      // Start with agent API data, only add existing conversations if they have pending optimistic updates
      const finalMap = new Map();
      
      // Add all agent API conversations with optimistic updates preserved
      agentConversations.forEach(newConv => {
        const existing = existingMap.get(newConv.id);
        
        // CRITICAL: Don't add back conversations marked for removal (resolved but agent poll has stale data)
        if (existing?._shouldRemoveFromMine) {
          return; // Skip this conversation - user resolved it, ignore stale agent poll
        }
        
        if (existing) {
          const hasNewContact = !!(newConv.contact && Object.keys(newConv.contact).length > 0);
          const mergedContact = hasNewContact ? newConv.contact : existing.contact;
          const mergedPhone = newConv.phone || existing.phone;
          const mergedCustomerName = newConv.customerName?.startsWith('Customer #')
            ? (existing.customerName || newConv.customerName)
            : (newConv.customerName || existing.customerName);

          // Trust backend pin data - if backend says not pinned, respect it
          // This ensures pin state stays in sync with the server
          finalMap.set(newConv.id, {
            ...existing,
            ...newConv,
            customerName: mergedCustomerName,
            phone: mergedPhone,
            contact: mergedContact,
            lastMessage: newConv.lastMessage || existing.lastMessage,
            // Always use backend pin state
            isPinned: newConv.isPinned,
            pinnedUntil: newConv.pinnedUntil,
            pinnedBy: newConv.pinnedBy,
          });
        } else {
          finalMap.set(newConv.id, newConv);
        }
      });
      
      // Merge active conversations with resolved conversations (keep both separate)
      const activeConversations = Array.from(finalMap.values());
      const allConversations = [...activeConversations, ...resolvedConversations];
      
      // Sort by timestamp
      allConversations.sort((a, b) =>
        new Date(b.timestamp || 0).getTime() - new Date(a.timestamp || 0).getTime()
      );
      
      // OPTIMIZATION: Check if conversations actually changed
      // Build sets of IDs for efficient comparison
      const oldIds = new Set(state.conversations.map(c => c.id));
      const newIds = new Set(allConversations.map(c => c.id));
      
      // Check if ID sets are different (conversations added or removed)
      if (oldIds.size !== newIds.size || [...oldIds].some(id => !newIds.has(id))) {
        // IDs changed - update state
        return {
          ...state,
          conversations: allConversations,
        };
      }
      
      // IDs are the same - check for property changes
      let hasChanges = false;
      for (const newConv of allConversations) {
        const oldConv = state.conversations.find(c => c.id === newConv.id);
        if (oldConv) {
          // Check key fields that affect display
          if (newConv.timestamp !== oldConv.timestamp ||
              newConv.unreadCount !== oldConv.unreadCount ||
              newConv.status !== oldConv.status ||
              newConv.lastMessage !== oldConv.lastMessage ||
              newConv.assigned_to !== oldConv.assigned_to ||
              newConv.isPinned !== oldConv.isPinned ||
              newConv.customerName !== oldConv.customerName ||
              newConv.phone !== oldConv.phone ||
              JSON.stringify(newConv.contact || null) !== JSON.stringify(oldConv.contact || null)) {
            hasChanges = true;
            break;
          }
        }
      }
      
      // No changes detected - return same state reference to avoid re-renders
      if (!hasChanges) {
        return state;
      }
      
      return {
        ...state,
        conversations: allConversations,
      };
    }

    // Immediately add conversation to mine tab when assigned to self (don't wait for poll)
    case 'conversations/ADD_TO_MINE_IMMEDIATELY': {
      const newConv = action.payload;
      const exists = state.conversations.find(c => c.id === newConv.id);
      
      if (exists) {
        // Update existing conversation
        return {
          ...state,
          conversations: state.conversations.map(c =>
            c.id === newConv.id ? { ...c, ...newConv } : c
          ),
        };
      } else {
        // Add new conversation
        return {
          ...state,
          conversations: [newConv, ...state.conversations],
        };
      }
    }

    // Mark conversation as resolved - ensures it gets cleaned up from mine tab
    case 'conversations/MARK_AS_RESOLVED': {
      const { conversationId } = action.payload;
      return {
        ...state,
        conversations: state.conversations.map(c =>
          c.id === conversationId 
            ? { ...c, status: 'resolve', _shouldRemoveFromMine: true }
            : c
        ),
        selectedConversationData: state.selectedConversationData?.id === conversationId
          ? { ...state.selectedConversationData, status: 'resolve', _shouldRemoveFromMine: true }
          : state.selectedConversationData,
      };
    }

    // Update conversation from polling - more comprehensive than UPDATE_CONVERSATION_LAST_MESSAGE
    case 'conversations/UPDATE_CONVERSATION': {
      const { conversationId: updateId, updates } = action.payload;
      const updatedConversations = state.conversations.map(conv =>
        conv.id === updateId
          ? { ...conv, ...updates }
          : conv
      );
      
      // Sort by last message time (most recent first)
      updatedConversations.sort((a, b) =>
        new Date(b.timestamp || 0).getTime() - new Date(a.timestamp || 0).getTime()
      );

      return {
        ...state,
        conversations: updatedConversations,
        selectedConversationData: state.selectedConversation === updateId && state.selectedConversationData
          ? { ...state.selectedConversationData, ...updates }
          : state.selectedConversationData,
      };
    }

    case constants.DELETE_CONVERSATION_SUCCESS:
      return {
        ...state,
        conversations: state.conversations.filter(conv => conv.id !== action.payload),
        selectedConversation: state.selectedConversation === action.payload ? null : state.selectedConversation,
        selectedConversationData: state.selectedConversation === action.payload ? null : state.selectedConversationData,
      };

    case conversationConstants.RESOLVE_CONVERSATION_SUCCESS:
      return {
        ...state,
        conversations: state.conversations.map(conv =>
          conv.id === action.payload.conversationId
            ? {
                ...conv,
                status: 'resolve',
                resolution_code: action.payload.resolution_code,
                resolution_summary: action.payload.resolution_summary,
              }
            : conv
        ),
        selectedConversationData: state.selectedConversation === action.payload.conversationId
          ? {
              ...state.selectedConversationData!,
              status: 'resolve',
              resolution_code: action.payload.resolution_code,
              resolution_summary: action.payload.resolution_summary,
            }
          : state.selectedConversationData,
      };

    case tagConstants.ATTACH_TAGS_SUCCESS:
       const updatedConversations = state.conversations.map(conv =>
         conv.id === action.payload.conversationId
           ? {
               ...conv,
               tags: action.payload.tags,
             }
           : conv
       );

       const updatedSelectedData = state.selectedConversation === action.payload.conversationId
         ? {
             ...state.selectedConversationData!,
             tags: action.payload.tags,
           }
         : state.selectedConversationData;

       return {
         ...state,
         conversations: updatedConversations,
         selectedConversationData: updatedSelectedData,
       };

    case conversationConstants.ASSIGN_CONVERSATION_SUCCESS:
      return {
        ...state,
        conversations: state.conversations.map(conv =>
          conv.id === action.payload.conversationId
            ? {
                ...conv,
                assigned_to: action.payload.agentId,
                assigned_to_name: action.payload.agentName,
                status: conv.status === 'resolve' || conv.status === 'resolved' ? 'open' : conv.status // Change resolved to open
              }
            : conv
        ),
        selectedConversationData: state.selectedConversation === action.payload.conversationId
          ? {
              ...state.selectedConversationData!,
              assigned_to: action.payload.agentId,
              assigned_to_name: action.payload.agentName,
              status: state.selectedConversationData!.status === 'resolve' || state.selectedConversationData!.status === 'resolved' ? 'open' : state.selectedConversationData!.status
            }
          : state.selectedConversationData,
      };

    case conversationConstants.TRANSFER_CONVERSATION_SUCCESS:
      return {
        ...state,
        conversations: state.conversations.map(conv =>
          conv.id === action.payload.conversationId
            ? {
                ...conv,
                department_id: action.payload.toDepartmentId,
                department_name: action.payload.toDepartmentName,
                // status: conv.status === 'resolve' || conv.status === 'resolved' ? 'open' : conv.status // Change resolved to open
              }
            : conv
        ),
        selectedConversationData: state.selectedConversation === action.payload.conversationId
          ? {
              ...state.selectedConversationData!,
              department_id: action.payload.toDepartmentId,
              department_name: action.payload.toDepartmentName,
              // status: state.selectedConversationData!.status === 'resolve' || state.selectedConversationData!.status === 'resolved' ? 'open' : state.selectedConversationData!.status
            }
          : state.selectedConversationData,
      };

    default:
      return state;
  }
};

export default conversationReducer;
