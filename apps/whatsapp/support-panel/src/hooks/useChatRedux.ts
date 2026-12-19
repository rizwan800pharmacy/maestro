import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import type { Message, Conversation } from '@/redux/types';
import {
  setSelectedConversation,
  setActiveFilter,
  setActiveTypes,
  setActiveTags,
  setSearchQuery,
  setCustomerCard,
  addMessage as addMessageAction,
  addSystemMessage,
  pinMessage,
  unpinMessage,
  pinConversation,
  unpinConversation,
  addReaction as addReactionAction,
  removeReaction,
  setReplyToMessage,
  cancelReply,
  copyMessage,
  forwardMessage,
  addConversation,
  createConversationWithTemplate,
  markRead
} from '@/redux/actions/chatActions';
import { setMessageSearchQuery } from '@/redux/actions/uiActions';
import { fetchMessages } from '@/redux/actions/messageActions';
import { resolveConversation } from '@/redux/actions/conversationActions';
import { useMemo, useEffect, useRef } from 'react';
import { formatMessageTime } from '@/utils/timeFormatters';
import { useAuth } from '@/contexts/AuthContext';
import { PollingManager } from '@/utils/pollingManager';

// ===================================
// SINGLETON POLLING MANAGER
// ===================================
// Module-level singleton to ensure only ONE polling instance across all component instances
let globalConversationPollManager: PollingManager | null = null;
let globalAbortController: AbortController | null = null;
let globalIsPolling = false;
let globalLastPollTime = 0;
let pollingRefCount = 0; // Track how many components are using polling

// Singleton message fetching guard to prevent duplicate API calls
let currentlyFetchingConversation: number | null = null;
let fetchPromiseCache: Map<number, Promise<any>> = new Map();

// Custom hook that provides the same interface as the old ChatContext
export const useChatRedux = () => {
  const dispatch = useAppDispatch();
  const { user } = useAuth();
  
  // Select state from Redux store
  const { 
    conversations, 
    selectedConversation, 
    selectedConversationData 
  } = useAppSelector((state) => state.conversations);
  
  const { 
    messages: allMessages, 
    replyingTo 
  } = useAppSelector((state) => state.messages);
  
  const { 
    activeFilter, 
    activeTypes, 
    activeTags, 
    searchQuery 
  } = useAppSelector((state) => state.filters);
  
  const { showCustomerCard, messageSearchQuery } = useAppSelector((state) => state.ui);

  // Load activeFilter from localStorage on mount
  useEffect(() => {
    const savedFilter = localStorage.getItem('activeFilter') || 'mine';
    if (savedFilter !== activeFilter) {
      dispatch(setActiveFilter(savedFilter));
    }
  }, []); // Run once on mount

  // Fetch messages when conversation is selected
  useEffect(() => {
    if (!selectedConversation) return;

    // Prevent duplicate fetches across multiple component instances
    if (currentlyFetchingConversation === selectedConversation) {
      return;
    }

    // Check if there's already a pending fetch for this conversation
    const existingPromise = fetchPromiseCache.get(selectedConversation);
    if (existingPromise) {
      // Reuse the existing promise instead of making a new request
      existingPromise.catch(() => {}); // Ignore errors in cached promise
      return;
    }

    // Mark this conversation as being fetched
    currentlyFetchingConversation = selectedConversation;

    // Create and cache the fetch promise
    const fetchPromise = (async () => {
      try {
        await dispatch(fetchMessages(selectedConversation) as any);
        dispatch(markRead(selectedConversation) as any);
      } catch (error) {
        // Silent error - already handled by Redux action
      } finally {
        // Clear the guard after a short delay to allow for conversation switching
        setTimeout(() => {
          if (currentlyFetchingConversation === selectedConversation) {
            currentlyFetchingConversation = null;
          }
          fetchPromiseCache.delete(selectedConversation);
        }, 500);
      }
    })();

    // Cache the promise
    fetchPromiseCache.set(selectedConversation, fetchPromise);

  }, [selectedConversation, dispatch]);

  // FRONTEND-LOGIC OPTIMIZED POLLING (matches their performance)
  const pollIntervalRef = useRef<number | null>(null);

  useEffect(() => {
    if (!selectedConversation || !user) return; // Check if user is authenticated


    // Initial fetch
    const fetchNow = async () => {
      try {
        await dispatch(fetchMessages(selectedConversation) as any);
      } catch (error) {
    // ...removed console.error...
      }
    };
    fetchNow();

    // DISABLED: Polling causes messages to disappear due to API overwrites
    // TODO: Re-enable with proper message merging once backend timestamps are fixed
    // pollIntervalRef.current = setInterval(async () => {
    //   try {
    //     if (user) { // Double-check user is still authenticated
    //       await dispatch(fetchMessages(selectedConversation) as any);
    //     }
    //   } catch (error) {
    //     console.error('❌ Failed to poll messages:', error);
    //   }
    // }, 4000);

    // Cleanup function
    return () => {
      if (pollIntervalRef.current) {
        clearInterval(pollIntervalRef.current);
        pollIntervalRef.current = null;
      }
    };
  }, [selectedConversation, dispatch, user]);

  // OPTIMIZED POLLING FOR CONVERSATION LIST UPDATES (new messages from other sources)
  // Uses singleton pattern to ensure only ONE polling manager across ALL component instances
  useEffect(() => {
    // Only initialize polling once globally when user is authenticated
    if (!user) return;
    
    pollingRefCount++; // Increment reference count
    const currentRefCount = pollingRefCount;
    
    // Only create polling manager if it doesn't exist yet
    if (globalConversationPollManager === null) {
      
      // Debounced polling function - fetches latest 20 conversations to check for updates
      const pollConversations = async (): Promise<boolean> => {
        // Prevent concurrent requests
        if (globalIsPolling) {
          return true; // Return success to avoid backoff
        }

        const now = Date.now();
        // Throttle polling to at least 3 seconds apart
        if (now - globalLastPollTime < 3000) {
          return true; // Skip but don't count as failure
        }

        // Cancel any pending request
        if (globalAbortController) {
          globalAbortController.abort();
        }

        globalIsPolling = true;
        globalAbortController = new AbortController();

        try {
          globalLastPollTime = now;
        const { api } = await import('@/services/http');
        const response = await api.listConversations();

        // Handle Laravel API response structure
        const arr = Array.isArray(response?.data?.data) ? response.data.data :
                    Array.isArray(response?.data) ? response.data :
                    Array.isArray(response) ? response : [];

        // Transform to match our format and check for updates
        const latestConversations = arr.map((c: any) => {
          const contact = c?.contact || c?.customer;
          let customerName = (typeof c?.customer_name === 'string' && c.customer_name.trim()) ?
            c.customer_name.trim() :
            (contact?.name || contact?.lastname ?
            `${contact.name || ''} ${contact.lastname || ''}`.trim() :
            contact?.phone_e164 || contact?.wa_id || c?.phone || `Customer #${c.id}`);

          const lastMessage = c.last_message && typeof c.last_message === 'object' ?
            (c.last_message.type === 'text' ? c.last_message.body : `📷 ${c.last_message.type}`) :
            c.last_body || c.last_message || '';

          const timestamp = c.last_message_at || c.updated_at || c.created_at || new Date().toISOString();

          return {
            id: c.id,
            customerName,
            lastMessage: lastMessage.slice(0, 80),
            timestamp,
            unreadCount: Number(c.unread ?? c.unread_count ?? 0),
            type: c.type || 'General',
            department_id: c.department_id || null,
            contact_id: c.contact_id || c?.contact?.id || null,
            tags: Array.isArray(c.tags) ? c.tags : [],
            channel: c.channel || 'whatsapp',
            phone: c?.contact?.phone_e164 || c?.contact?.wa_id || c?.contact?.phone || c?.phone || '',
            status: c.status,
            assigned_to: c.assigned_to != null ? Number(c.assigned_to) : null,
            contact: c?.contact || null,
          };
        });

        // Process updates for all conversations (benefits all tabs)
        latestConversations.forEach((latest: any) => {
          const existing = conversations.find(c => c.id === latest.id);
          
          if (!existing) {
            // New conversation - add it to Redux store
            // This will trigger updates in ConversationList component
            dispatch({
              type: 'conversations/ADD_NEW_CONVERSATION',
              payload: latest
            });
          } else {
            // Check if anything changed
            const hasNewMessage = new Date(latest.timestamp) > new Date(existing.timestamp);
            const statusChanged = existing.status !== latest.status;
            const unreadChanged = existing.unreadCount !== latest.unreadCount;
            const assignmentChanged = existing.assigned_to !== latest.assigned_to;
            const identityChanged =
              latest.customerName !== existing.customerName ||
              latest.phone !== existing.phone ||
              JSON.stringify(latest.contact || null) !== JSON.stringify((existing as any).contact || null);
            
            if (hasNewMessage || statusChanged || unreadChanged || assignmentChanged || identityChanged) {
              // Update conversation with changes - this updates ALL tabs
              dispatch({
                type: 'conversations/UPDATE_CONVERSATION',
                payload: {
                  conversationId: latest.id,
                  updates: {
                    customerName: latest.customerName,
                    phone: latest.phone,
                    contact: latest.contact,
                    contact_id: latest.contact_id,
                    lastMessage: latest.lastMessage,
                    timestamp: latest.timestamp,
                    status: latest.status,
                    unreadCount: latest.unreadCount,
                    assigned_to: latest.assigned_to
                  }
                }
              });
            }
          }
        });

        globalIsPolling = false;
        globalAbortController = null;
        return true; // Success

      } catch (error: any) {
        // Don't treat aborted requests as failures
        if (error?.name === 'AbortError' || error?.code === 'ERR_CANCELED') {
          return true;
        }
        
        globalIsPolling = false;
        globalAbortController = null;
        return false; // Failure
      }
    };

    // OPTIMIZED: Only poll conversations when on "resolved" filter
    // Other filters (all, mine, awaiting, onhold, no_dept) get real-time updates from agent API (4s)
    globalConversationPollManager = new PollingManager(pollConversations, {
      baseInterval: 5000, // Check for updates every 5s
      maxInterval: 30000,
      maxConsecutiveFailures: 10,
      backoffMultiplier: 1.5
    });
    
    // Only start polling if on "resolved" filter
    if (activeFilter === 'resolved') {
      globalConversationPollManager.start();
    }
  } else {
    // Using existing singleton - start/stop based on filter
    const state = globalConversationPollManager.getState();
    if (activeFilter === 'resolved' && !state.isActive) {
      globalConversationPollManager.start();
    } else if (activeFilter !== 'resolved' && state.isActive) {
      globalConversationPollManager.stop();
    }
  }

    // Cleanup
    return () => {
      pollingRefCount--;
      
      // Only stop polling when ALL components have unmounted
      if (pollingRefCount === 0 && globalConversationPollManager) {
        globalConversationPollManager.stop();
        globalConversationPollManager = null;
        
        // Cancel any pending request
        if (globalAbortController) {
          globalAbortController.abort();
          globalAbortController = null;
        }
        globalIsPolling = false;
      }
    };
  }, [dispatch, activeFilter]); // Re-run when filter changes to start/stop polling

  // Get messages for selected conversation with sorting
  const messages = useMemo(() => {
    if (!selectedConversation) return [];
    
    const conversationMessages = allMessages[selectedConversation] || [];
    
    const now = new Date();
    
    // Transform messages to handle both old and new pin formats
    const messagesWithValidPins = conversationMessages.map(msg => {
      // Handle new pin array format from backend
      if (msg.pin && msg.pin.length > 0) {
        const pinData = msg.pin[0];
        const expiresAt = new Date(pinData.expires_at);
        const isExpired = expiresAt < now;

        return {
          ...msg,
          isPinned: !isExpired,
          pinnedUntil: isExpired ? undefined : expiresAt,
          pinnedBy: pinData.user?.name || 'Agent'
        };
      }

      // Handle old format (backward compatibility)
      if (msg.isPinned && msg.pinnedUntil && msg.pinnedUntil < now) {
        return { ...msg, isPinned: false, pinnedUntil: undefined, pinnedBy: undefined };
      }

      return msg;
    });

    // Sort: pinned messages first, then by raw timestamp for chronological order
    const sortedMessages = [...messagesWithValidPins].sort((a, b) => {
      if (a.isPinned && !b.isPinned) return -1;
      if (!a.isPinned && b.isPinned) return 1;
      // Sort by raw timestamp for chronological order, fallback to ID for stability
      const timeA = new Date(a.rawTimestamp || a.timestamp || 0).getTime();
      const timeB = new Date(b.rawTimestamp || b.timestamp || 0).getTime();
      if (timeA !== timeB) {
        return timeA - timeB;
      }
      return (a.id as number) - (b.id as number);
    });
    
    return sortedMessages;
  }, [allMessages, selectedConversation]);

  // Action dispatchers that match the old context interface
  const contextActions = {
    // Conversation actions
    setSelectedConversation: (id: number | null) => {
      dispatch(setSelectedConversation(id));
    },
    
    // Filter actions
    setActiveFilter: (filter: string) => {
      dispatch(setActiveFilter(filter));
      localStorage.setItem('activeFilter', filter);
    },
    
    setActiveTypes: (types: string[]) => {
      dispatch(setActiveTypes(types));
    },
    
    setActiveTags: (tags: string[]) => {
      dispatch(setActiveTags(tags));
    },
    
    setSearchQuery: (query: string) => {
      dispatch(setSearchQuery(query));
    },

    setMessageSearchQuery: (query: string) => {
      dispatch(setMessageSearchQuery(query));
    },
    
    // UI actions
    setShowCustomerCard: (show: boolean) => {
      dispatch(setCustomerCard(show));
    },
    
    // SIMPLE MESSAGE SENDING - like original backup
    addMessage: async (payload: any, type?: 'sent' | 'internal', attachments?: File[]) => {
      if (!selectedConversation) return;

      // Handle both old format (content, type, attachments) and new format (payload object)
      let messageData;
      if (typeof payload === 'string') {
        messageData = {
          conversationId: selectedConversation,
          content: payload,
          type: type || 'sent',
          attachments: attachments || [],
          replyToWamid: replyingTo?.wamid, // Use WhatsApp Message ID for replies
          agent: user?.name || 'Agent'
        };
      } else {
        messageData = {
          ...payload,
          agent: payload.agent || user?.name || 'Agent',
          attachments: attachments || [],
        };
      }

      // Simple dispatch - let the action handle everything
      try {
        await dispatch(addMessageAction(messageData));
      } catch (error) {
    // ...removed console.error...
        throw error;
      }
    },
    
    addSystemMessage: (content: string, action: 'assigned' | 'transferred' | 'resolved' | 'onhold') => {
      if (!selectedConversation) return;
      dispatch(addSystemMessage({
        conversationId: selectedConversation,
        content,
        action
      }));
    },
    
    pinMessage: async (messageId: number, duration: number) => {
      if (!selectedConversation) return;
      try {
        await dispatch(pinMessage({
          conversationId: selectedConversation,
          messageId,
          duration
        }) as any);
        return { success: true };
      } catch (error) {
        return { success: false, error };
      }
    },

    unpinMessage: async (messageId: number | string) => {
      if (!selectedConversation) return;
      try {
        await dispatch(unpinMessage(selectedConversation, messageId) as any);
        return { success: true };
      } catch (error) {
        return { success: false, error };
      }
    },
    
    pinConversation: async (conversationId: number, duration: number) => {
      await dispatch(pinConversation(conversationId, duration) as any);
    },
    
    unpinConversation: async (conversationId: number) => {
      await dispatch(unpinConversation(conversationId) as any);
    },
    
    addReaction: (messageId: number|string, emoji: string) => {
      if (!selectedConversation) return;
      dispatch(addReactionAction({
        conversationId: selectedConversation,
        messageId,
        emoji
      }));
    },
    
    removeReaction: (messageId: number, emoji: string) => {
      if (!selectedConversation) return;
      dispatch(removeReaction({
        conversationId: selectedConversation,
        messageId,
        emoji
      }));
    },
    
    replyToMessage: (message: Message) => {
      dispatch(setReplyToMessage(message));
    },
    
    cancelReply: () => {
      dispatch(cancelReply());
    },
    
    forwardMessage: (messageId: number) => {
      if (!selectedConversation) return;
      dispatch(forwardMessage(selectedConversation, messageId));
    },
    
    copyMessage: (messageId: number) => {
      if (!selectedConversation) return;
      dispatch(copyMessage(selectedConversation, messageId));
    },
    
    // Conversation management
    setConversations: (conversations: Conversation[]) => {
      dispatch({ type: 'FETCH_CONVERSATIONS_SUCCESS', payload: conversations });
    },
    
    addConversation: (phone: string, template: string, isExisting: boolean, customerName?: string, templateData?: {
      templateId: string;
      templateName: string;
      templateLanguage: string;
      templateParams: string[];
    }) => {
      dispatch(addConversation({
        phone,
        template,
        isExisting,
        customerName,
        templateData
      }));
    },
    
    // New action for creating conversations with template content (without sending)
    addConversationWithTemplateContent: async (phone: string, templateContent: string, isExisting: boolean, customerName?: string) => {
      try {
        const result = await dispatch(createConversationWithTemplate({
          phone,
          templateContent,
          isExisting,
          customerName
        }) as any);

        // Store template content for the message composer
        if (result && result.conversationId) {


          // Ensure we always store a string
          const contentToStore = typeof templateContent === 'string'
            ? templateContent
            : JSON.stringify(templateContent);

          sessionStorage.setItem(`draft-${result.conversationId}`, contentToStore);
        }

        return result;
      } catch (error) {
    // ...removed console.error...
      }
    },

    resolveConversation: (conversationId: number, resolutionCode: string, resolutionSummary: string) => {
      dispatch(resolveConversation(conversationId, { resolution_code: resolutionCode, resolution_summary: resolutionSummary }) as any);
    },

    // Alias for backward compatibility
    resolveConversationWithPayload: (conversationId: number, payload: { resolution_code: string; resolution_summary: string }) => {
      dispatch(resolveConversation(conversationId, payload) as any);
    }
  };

  // Return the same interface as the old ChatContext
  return {
    // State
    selectedConversation,
    selectedConversationData,
    activeFilter,
    activeTypes,
    activeTags,
    searchQuery,
    messageSearchQuery,
    showCustomerCard,
    messages,
    conversations,
    replyingTo,
    // Actions
    ...contextActions
  };
};

