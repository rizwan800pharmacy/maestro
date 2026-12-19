import React from 'react';
import { Dispatch } from 'redux';
import { Conversation, AddConversationPayload } from '../types';
import { api } from '@/services/http';
import * as constants from '../constants/conversationConstants';
import { formatListTime, formatRelativeTime } from '@/utils/timeFormatters';
import { toast } from '@/hooks/use-toast';
import { Pin, PinOff } from 'lucide-react';

// Conversation Selection Actions
export const setSelectedConversation = (conversationId: number | null) => ({
  type: constants.SET_SELECTED_CONVERSATION,
  payload: conversationId,
});

export const clearSelectedConversation = () => ({
  type: constants.CLEAR_SELECTED_CONVERSATION,
});

// Helper function to format last message for conversation preview
function formatLastMessage(lastMessageObj: any): string {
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
    case 'assignment':
      // Assignment preview with agent info if available
      if (metadata?.assigned_to_id) {
        return `Conversation assigned to: Agent ${metadata.assigned_to_id}`;
      }
      return 'Conversation assigned';
    case 'transfer':
      // Transfer preview with department info
      if (metadata?.from_dept_id && metadata?.to_dept_id) {
        return `Transferred from Dept ${metadata.from_dept_id} to Dept ${metadata.to_dept_id}`;
      }
      return 'Conversation transferred';
    default:
      return body || type || '';
  }
}

// Conversation CRUD Actions
export const fetchConversationsRequest = () => ({
  type: constants.FETCH_CONVERSATIONS_REQUEST,
});

export const fetchConversationsSuccess = (conversations: Conversation[]) => ({
  type: constants.FETCH_CONVERSATIONS_SUCCESS,
  payload: conversations,
});

export const fetchConversationsFail = (error: string) => ({
  type: constants.FETCH_CONVERSATIONS_FAIL,
  payload: error,
});

export const fetchConversations = () => {
  return async (dispatch: Dispatch, getState: any) => {
    const state = getState();
    const now = Date.now();

    // Check cache validity before making API call
    const activeCache = state.conversations?.cache?.active;
    const resolvedCache = state.conversations?.cache?.resolved;

    const activeCacheValid = activeCache?.timestamp && activeCache?.ttl && (now - activeCache.timestamp) < activeCache.ttl;
    const resolvedCacheValid = resolvedCache?.timestamp && resolvedCache?.ttl && (now - resolvedCache.timestamp) < resolvedCache.ttl;

    // If both caches are valid, merge cached data and skip API call
    if (activeCacheValid && resolvedCacheValid) {
      const mergedConversations = [...(activeCache?.data || []), ...(resolvedCache?.data || [])];
      dispatch(fetchConversationsSuccess(mergedConversations));
      return;
    }

    dispatch(fetchConversationsRequest());

    try {
      // Always fetch all pages to get complete dataset since we need all conversations
      let allConversations: any[] = [];
      let currentPage = 1;
      let hasMorePages = true;

      while (hasMorePages) {
        const response = await api.listConversations(currentPage);

        // Handle Laravel API response structure
        const pageData = Array.isArray(response?.data?.data) ? response.data.data :
                        Array.isArray(response?.data) ? response.data :
                        Array.isArray(response) ? response : [];

        allConversations = [...allConversations, ...pageData];

        // Check if there are more pages
        const totalPages = response?.data?.last_page || response?.last_page || 1;
        hasMorePages = currentPage < totalPages;
        currentPage++;

        // Safety check to prevent infinite loops
        if (currentPage > 100) {
          console.warn('Pagination safety limit reached, stopping at page 100');
          break;
        }
      }

      // Remove duplicates based on conversation ID
      const uniqueConversations = allConversations.filter((conversation, index, self) =>
        index === self.findIndex(c => c.id === conversation.id)
      );

      // Use unique conversations to avoid duplicates
      const arr = uniqueConversations;

      // Transform API response to match our Redux structure
      const conversations: Conversation[] = arr.map((c: any, index: number) => {
        
        
        // Get customer/contact name - combine first and last name if available
        const contact = c?.contact || c?.customer;
        let rawCustomerName: string;
        
        if (typeof c?.customer_name === 'string' && c.customer_name.trim()) {
          rawCustomerName = c.customer_name.trim();
        } else if (contact) {
          const firstName = contact.name || '';
          const lastName = contact.lastname || '';
          
          // Combine first and last name if both exist
          if (firstName && lastName) {
            rawCustomerName = `${firstName} ${lastName}`;
          } else if (firstName) {
            rawCustomerName = firstName;
          } else if (lastName) {
            rawCustomerName = lastName;
          } else {
            rawCustomerName = contact.phone_e164 || contact.wa_id || c.phone || `Customer #${c.id}`;
          }
        } else {
          rawCustomerName = c.phone || `Customer #${c.id}`;
        }
        
        const customerName = typeof rawCustomerName === 'string' ? rawCustomerName :
                            typeof rawCustomerName === 'object' ? JSON.stringify(rawCustomerName) :
                            String(rawCustomerName || `Customer #${c.id}`);
        
        // Get last message text - ensure it's always a string
        let lastMessage = '';

        if (c.last_message && typeof c.last_message === 'object') {
          // Handle the last_message object from API
          lastMessage = formatLastMessage(c.last_message);
        } else {
          // Fallback to old logic
          const rawLastMessage =
            c.last_body ||
            c.last_message ||
            c.last?.body ||
            (c.last?.type ? `[${c.last.type}]` : "") ||
            "";

          lastMessage = typeof rawLastMessage === 'string' ? rawLastMessage :
                       typeof rawLastMessage === 'object' ? JSON.stringify(rawLastMessage) :
                       String(rawLastMessage || '');
        }
        
        
        // Get timestamp - use formatListTime for proper display
        const rawTimestamp = c.last_message_at || c.updated_at || c.created_at || new Date().toISOString();
        const timestamp = rawTimestamp; // Keep raw timestamp for sorting, format in UI
        
        // Calculate unread count - use 'unread' for actual message count
        const unreadCount = Number(c.unread ?? c.unread_count ?? 0);
        
        // Generate avatar initials
        const avatar = customerName.split(' ').map((n: string) => n[0]).join('').slice(0, 2).toUpperCase();
        
        // Prepare tags - department_name is handled separately, tags are additional
        let tags = Array.isArray(c.tags) ? c.tags : [];

        // Filter out department_name if it's in tags (backend might include it)
        if (c.department_name) {
          tags = tags.filter(tag => tag !== c.department_name);
        }

        // Use backend status value directly
        const conversationData = {
          id: c.id,
          customerName,
          lastMessage: lastMessage.slice(0, 80),
          timestamp: timestamp, // Keep raw timestamp
          unreadCount,
          type: c.type || 'General',
          contact_id: c.contact_id || c?.contact?.id || c?.contact?.source_id || null,
          department_id: c.department_id || null, // Add department_id if available
          department_name: c.department_name || '', // Add department_name from API
          tags,
          channel: c.channel || 'whatsapp',
          slaTimer: formatRelativeTime(rawTimestamp),
          slaStatus: getSLAStatus(rawTimestamp),
          avatar,
          phone: c?.contact?.phone_e164 || c?.contact?.phone || c.phone || '',
          isPinned: c.is_pinned && c.pin?.expires_at && new Date(c.pin.expires_at.replace(' ', 'T') + '+04:00') > new Date() ? true : false,
          pinnedUntil: c.pin?.expires_at ? new Date(c.pin.expires_at.replace(' ', 'T') + '+04:00') : undefined,
          pinnedBy: c.pin?.user?.name || c.pinned_by || undefined,
          assigned_to: c.assigned_to != null ? Number(c.assigned_to) : null,
          assigned_to_name: c.assigned_to_name,
          status: c.status,
          resolution_code: c.resolution_code,
          resolution_summary: c.resolution_summary,
          onhold_reason: c.onhold_reason,
          onhold_details: c.onhold_details,
          resolved_at: c.resolved_at,
          isManuallyUnread: c.is_unread === 1 || c.is_unread === true, // Set based on API response
          // Preserve the full contact object from API response
          contact: c.contact || null
        };

        if (c.status === 'resolve' || c.status === 'resolved') {
          // Resolved conversation data logged
        }

        return conversationData;
      });
      
      // Sort by last message time (newest first)
      conversations.sort((a, b) => {
        const aTime = new Date(arr.find((c: any) => c.id === a.id)?.last_message_at || 0).getTime();
        const bTime = new Date(arr.find((c: any) => c.id === b.id)?.last_message_at || 0).getTime();
        return bTime - aTime;
      });
      
      
      
      dispatch(fetchConversationsSuccess(conversations));
    } catch (error) {
      console.error('📡 Error fetching conversations:', error);
      dispatch(fetchConversationsFail(
        error instanceof Error ? error.message : 'Failed to fetch conversations'
      ));
    }
  };
};

// Helper function to format timestamps
function formatTimestamp(timestamp: string): string {
  try {
    const date = new Date(timestamp);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / (1000 * 60));
    const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    
    if (diffMins < 1) return 'now';
    if (diffMins < 60) return `${diffMins}m`;
    if (diffHours < 24) return `${diffHours}h`;
    if (diffDays < 7) return `${diffDays}d`;
    
    return date.toLocaleDateString();
  } catch {
    return 'unknown';
  }
}

// Helper function to determine SLA status
function getSLAStatus(timestamp: string): 'safe' | 'warning' | 'critical' {
  try {
    const date = new Date(timestamp);
    const now = new Date();
    const diffHours = (now.getTime() - date.getTime()) / (1000 * 60 * 60);
    
    if (diffHours < 1) return 'safe';
    if (diffHours < 4) return 'warning';
    return 'critical';
  } catch {
    return 'safe';
  }
}

export const addConversationRequest = () => ({
  type: constants.ADD_CONVERSATION_REQUEST,
});

export const addConversationSuccess = (conversation: Conversation) => ({
  type: constants.ADD_CONVERSATION_SUCCESS,
  payload: conversation,
});

export const addConversationFail = (error: string) => ({
  type: constants.ADD_CONVERSATION_FAIL,
  payload: error,
});

export const addConversation = (payload: AddConversationPayload) => {
  return async (dispatch: Dispatch, getState: any) => {
    dispatch(addConversationRequest());
    
    try {
      // First, send the WhatsApp template through the API (like frontend-logic does)
      const templatePayload = payload.templateData?.templateId
        ? { 
            to: payload.phone, 
            template_id: Number(payload.templateData.templateId),
            ...(payload.templateData.templateParams.length > 0 ? { params: payload.templateData.templateParams } : {})
          }
        : { 
            to: payload.phone, 
            name: payload.templateData?.templateName || 'hello_world', 
            language: payload.templateData?.templateLanguage || 'en_US',
            ...(payload.templateData?.templateParams.length ? { params: payload.templateData.templateParams } : {})
          };

      

      // Import API service
      const { apiService } = await import('../../services/http');
      
      // Send template through WhatsApp API
      const templateResponse = await apiService.sendTemplate(templatePayload);
      
      
      const { conversations } = getState();
      const existingConversations = conversations.conversations;
      
      // Generate a unique ID
      const newId = existingConversations.length > 0 
        ? Math.max(...existingConversations.map((c: Conversation) => c.id)) + 1 
        : 1;
      
      // Determine customer name
let finalCustomerName: string;
const firstName = payload.firstName?.trim() || '';
const lastName = payload.lastName?.trim() || '';
if (firstName && lastName) {
  finalCustomerName = `${firstName} ${lastName}`;
} else if (firstName) {
  finalCustomerName = firstName;
} else if (lastName) {
  finalCustomerName = lastName;
} else if (payload.customerName && payload.customerName.trim()) {
  finalCustomerName = payload.customerName.trim();
} else if (payload.isExisting) {
  finalCustomerName = existingConversations.find((c: Conversation) => c.phone === payload.phone)?.customerName || `Customer ${payload.phone.slice(-4)}`;
} else {
  const phoneDigits = payload.phone.replace(/\D/g, '');
  finalCustomerName = `New Customer (${phoneDigits.slice(-4)})`;
}
      
      // Use template name for initial message since we sent the actual template
      const templateName = payload.templateData?.templateName || payload.template || 'template';
      let initialMessage = `Template sent: ${templateName}`;
      
      // If backend response contains conversation ID, try to fetch actual messages
      if (templateResponse && (templateResponse.conversation_id || templateResponse.id)) {
        const backendConversationId = templateResponse.conversation_id || templateResponse.id;
        
        
        try {
          // Wait a moment for backend to process the template
          await new Promise(resolve => setTimeout(resolve, 1000));
          
          // Fetch the actual messages to see what content was stored
          const messages = await apiService.getMessages(backendConversationId);
          
          
          if (messages && messages.length > 0) {
            const lastMessage = messages[messages.length - 1];
            const actualContent = lastMessage.body || 
                                lastMessage.template_body ||  
                                lastMessage.template_content ||  
                                lastMessage.rendered_body ||  
                                lastMessage.processed_body ||  
                                lastMessage.message || 
                                lastMessage.content || 
                                lastMessage.text || 
                                lastMessage.wa_body ||  
                                lastMessage.whatsapp_body ||
                                '';
            
            if (actualContent && actualContent !== templateName) {
              initialMessage = actualContent;
              
            }
          }
        } catch (messageError) {
          
        }
      }
      
      // Create new conversation
      const newConversation: Conversation = {
        id: newId,
        customerName: finalCustomerName,
        lastMessage: initialMessage,
        timestamp: 'now',
        unreadCount: 0,
        type: 'New Conversation',
        tags: [],
        channel: 'whatsapp',
        slaTimer: '1h',
        slaStatus: 'safe',
        avatar: finalCustomerName.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase(),
        phone: payload.phone,
        status: 'mine'
      };

      dispatch(addConversationSuccess(newConversation));
      dispatch(setSelectedConversation(newId));
    } catch (error) {
      dispatch(addConversationFail(
        error instanceof Error ? error.message : 'Failed to add conversation'
      ));
    }
  };
};

// Create conversation with template content (without sending)
export const createConversationWithTemplate = (payload: {
  phone: string;
  customerName?: string;
  templateContent: string;
  isExisting: boolean;
}) => {
  return async (dispatch: Dispatch, getState: any) => {
    dispatch(addConversationRequest());
    
    try {
      const { conversations } = getState();
      const existingConversations = conversations.conversations;
      
      // Generate a unique ID
      const newId = existingConversations.length > 0 
        ? Math.max(...existingConversations.map((c: Conversation) => c.id)) + 1 
        : 1;
      
      // Determine customer name
      let finalCustomerName: string;
      if (payload.customerName && payload.customerName.trim()) {
        finalCustomerName = payload.customerName.trim();
      } else if (payload.isExisting) {
        finalCustomerName = existingConversations.find((c: Conversation) => c.phone === payload.phone)?.customerName || `Customer ${payload.phone.slice(-4)}`;
      } else {
        const phoneDigits = payload.phone.replace(/\D/g, '');
        finalCustomerName = `New Customer (${phoneDigits.slice(-4)})`;
      }
      
      // Create new conversation with template content as placeholder
      const newConversation: Conversation = {
        id: newId,
        customerName: finalCustomerName,
        lastMessage: 'Draft ready to send...',
        timestamp: 'now',
        unreadCount: 0,
        type: 'New Conversation',
        tags: [],
        channel: 'whatsapp',
        slaTimer: '1h',
        slaStatus: 'safe',
        avatar: finalCustomerName.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase(),
        phone: payload.phone,
        status: 'mine'
      };

      dispatch(addConversationSuccess(newConversation));
      dispatch(setSelectedConversation(newId));
      
      // Return the template content to be used in the message composer
      return { conversationId: newId, templateContent: payload.templateContent };
    } catch (error) {
      dispatch(addConversationFail(
        error instanceof Error ? error.message : 'Failed to create conversation'
      ));
      throw error;
    }
  };
};

// Pin Conversation Actions
export const pinConversationRequest = (conversationId: number) => ({
  type: constants.PIN_CONVERSATION_REQUEST,
  payload: { conversationId },
});

export const pinConversationSuccess = (conversationId: number, pinnedUntil: Date, pinnedBy: string) => ({
  type: constants.PIN_CONVERSATION_SUCCESS,
  payload: { conversationId, pinnedUntil, pinnedBy },
});

export const pinConversationFail = (error: string) => ({
  type: constants.PIN_CONVERSATION_FAIL,
  payload: error,
});

export const pinConversation = (conversationId: number, duration: number) => {
  return async (dispatch: Dispatch) => {
    dispatch(pinConversationRequest(conversationId));

    // OPTIMISTIC UPDATE: Show pinned state immediately
    const optimisticPinnedUntil = new Date(Date.now() + duration * 60 * 60 * 1000);
    const optimisticPinnedBy = 'Current User'; // Will be updated with real data from API
    
    dispatch(pinConversationSuccess(conversationId, optimisticPinnedUntil, optimisticPinnedBy));

    try {
      // Convert duration from hours to minutes for API
      const durationInMinutes = duration * 60;

      // Call the API
      const response = await api.pinConversation(conversationId, durationInMinutes);

      // Check if the response indicates failure due to not being assigned
      if (response.success === false && response.message?.includes("not assigned")) {
        // Show custom toast for not assigned
        toast({
          title: 'Pin Failed',
          description: 'Can\'t pin this conversation because you\'re not assigned to it.',
          variant: 'destructive',
        });
        dispatch(pinConversationFail('Can\'t pin this conversation because you\'re not assigned to it.'));
        return;
      }

      // Check if the response indicates failure due to maximum pins reached
      if (response.success === false && response.message?.includes("Maximum number of allowed pins")) {
        // Show custom toast for maximum pins reached
        toast({
          title: 'Pin Failed',
          description: 'Maximum number of pins reached. You can only pin up to 3 conversations at a time.',
          variant: 'destructive',
        });
        dispatch(pinConversationFail('Maximum number of pins reached. You can only pin up to 3 conversations at a time.'));
        return;
      }

      // Use response data or fallback to calculated values
      const pinnedUntil = response.pin?.expires_at ? new Date(response.pin.expires_at.replace(' ', 'T') + '+04:00') : response.pinned_until ? new Date(response.pinned_until.replace(' ', 'T') + '+04:00') : new Date(Date.now() + duration * 60 * 60 * 1000);
      const pinnedBy = response.pin?.user?.name || response.pinned_by || 'Current User';

      // Update with real data from API if different from optimistic
      dispatch(pinConversationSuccess(conversationId, pinnedUntil, pinnedBy));

      // Show success toast
      toast({
        title: 'Conversation Pinned',
        description: `Conversation pinned for ${duration} hour${duration !== 1 ? 's' : ''}`,
        icon: React.createElement(Pin, { className: "h-5 w-5 text-blue-600" }),
        className: "border-blue-200 bg-blue-50 text-blue-800"
      });
    } catch (error) {
      console.error('❌ Pin conversation failed:', error);
      
      // Revert optimistic update on error
      dispatch(unpinConversationSuccess(conversationId));
      
      dispatch(pinConversationFail(
        error instanceof Error ? error.message : 'Failed to pin conversation'
      ));
    }
  };
};

export const unpinConversationRequest = (conversationId: number) => ({
  type: constants.UNPIN_CONVERSATION_REQUEST,
  payload: { conversationId },
});

export const unpinConversationSuccess = (conversationId: number) => ({
  type: constants.UNPIN_CONVERSATION_SUCCESS,
  payload: { conversationId },
});

export const unpinConversationFail = (error: string) => ({
  type: constants.UNPIN_CONVERSATION_FAIL,
  payload: error,
});

export const unpinConversation = (conversationId: number) => {
  return async (dispatch: Dispatch) => {
    dispatch(unpinConversationRequest(conversationId));

    // OPTIMISTIC UPDATE: Show unpinned state immediately
    dispatch(unpinConversationSuccess(conversationId));

    try {
      // Call the API
      const response = await api.unpinConversation(conversationId);

      // Check if the response indicates failure
      if (response.success === false || response.success === 0) {
        // Revert optimistic update on error
        const revertPinnedUntil = new Date(Date.now() + 24 * 60 * 60 * 1000); // Fake 24h
        dispatch(pinConversationSuccess(conversationId, revertPinnedUntil, 'Current User'));
        
        toast({
          title: 'Unpin Failed',
          description: 'Can\'t unpin this conversation because you\'re not assigned to it.',
          variant: 'destructive',
        });
        dispatch(unpinConversationFail('Can\'t unpin this conversation because you\'re not assigned to it.'));
        return;
      }

      // Confirm unpinned state (already dispatched optimistically)
      dispatch(unpinConversationSuccess(conversationId));

      // Show success toast
      toast({
        title: 'Conversation Unpinned',
        description: 'Conversation has been removed from pinned list',
        icon: React.createElement(PinOff, { className: "h-5 w-5 text-orange-800" }),
        className: "border-orange-300 bg-orange-100 text-orange-800"
      });
    } catch (error) {
      console.error('❌ Unpin conversation failed:', error);
      
      // Revert optimistic update on error
      const revertPinnedUntil = new Date(Date.now() + 24 * 60 * 60 * 1000);
      dispatch(pinConversationSuccess(conversationId, revertPinnedUntil, 'Current User'));
      
      dispatch(unpinConversationFail(
        error instanceof Error ? error.message : 'Failed to unpin conversation'
      ));
    }
  };
};

// Assignment Actions
export const assignConversationRequest = () => ({
  type: constants.ASSIGN_CONVERSATION_REQUEST,
});

export const assignConversationSuccess = (conversationId: number, agentId: string, agentName: string) => ({
  type: constants.ASSIGN_CONVERSATION_SUCCESS,
  payload: { conversationId, agentId, agentName },
});

export const assignConversationFail = (error: string) => ({
  type: constants.ASSIGN_CONVERSATION_FAIL,
  payload: error,
});

export const assignConversation = (conversationId: number, agentId: string, agentName: string) => {
   return async (dispatch: Dispatch, getState: any) => {
     // Optimistic update - immediately update UI
     const currentState = getState();
     const conversation = currentState.conversations.conversations.find((c: any) => c.id === conversationId);
     const user = currentState?.auth?.user;
     const currentAgent = currentState?.agents?.currentAgent;
     const wasResolved = conversation && (conversation.status === 'resolve' || conversation.status === 'resolved');
     const isAssignedToMe = agentId === user?.id?.toString();
     
     dispatch(assignConversationSuccess(conversationId, agentId, agentName));

     // Immediately update conversation counts if assigning a resolved conversation
     if (wasResolved && user && currentAgent && conversation) {
       const updatedCounts = { ...currentAgent.conversation_counts };
       const updatedDeptCounts = { ...currentAgent.conversation_counts_by_dept };
       const deptId = conversation.department_id;
       
       // Decrease resolved count
       if (updatedCounts.resolved > 0) updatedCounts.resolved--;
       
       // Increase active counts
       if (isAssignedToMe) updatedCounts.mine = (updatedCounts.mine || 0) + 1;
       updatedCounts.all = (updatedCounts.all || 0) + 1;
       
       // Update department counts if applicable
       if (deptId && updatedDeptCounts[deptId]) {
         if (isAssignedToMe) updatedDeptCounts[deptId].mine = (updatedDeptCounts[deptId].mine || 0) + 1;
         updatedDeptCounts[deptId].all = (updatedDeptCounts[deptId].all || 0) + 1;
       }
       
       dispatch({
         type: 'UPDATE_AGENT_COUNTS',
         payload: {
           agentId: user.id.toString(),
           conversation_counts: updatedCounts,
           conversation_counts_by_dept: updatedDeptCounts
         }
       });
       
       // CRITICAL: If assigning to myself, immediately add to mine conversations array
       // Don't wait for next poll to show it in mine tab
       if (isAssignedToMe) {
         const updatedConversation = {
           ...conversation,
           assigned_to: parseInt(agentId),
           assigned_to_name: agentName,
           status: 'open'
         };
         
         dispatch({
           type: 'conversations/ADD_TO_MINE_IMMEDIATELY',
           payload: updatedConversation
         });
       }
     }

     dispatch(assignConversationRequest());

     try {
       // Call actual API here when implemented
       // await api.assignConversation(conversationId, agentId);
       // For now, just keep the optimistic update
     } catch (error) {
       dispatch(assignConversationFail(
         error instanceof Error ? error.message : 'Failed to assign conversation'
       ));
       // Revert optimistic update on failure
       // This would need additional logic to revert the assignment
     }
   };
 };

// Transfer Actions  
export const transferConversationRequest = () => ({
  type: constants.TRANSFER_CONVERSATION_REQUEST,
});

export const transferConversationSuccess = (conversationId: number, toDepartmentId: number, toDepartmentName: string) => ({
  type: constants.TRANSFER_CONVERSATION_SUCCESS,
  payload: { conversationId, toDepartmentId, toDepartmentName },
});

export const transferConversationFail = (error: string) => ({
  type: constants.TRANSFER_CONVERSATION_FAIL,
  payload: error,
});

export const transferConversation = (conversationId: number, departmentId: number, reason: string, notes: string) => {
  return async (dispatch: Dispatch, getState: any) => {
    dispatch(transferConversationRequest());

    try {
      // Always check customer's last message for logging/monitoring purposes
      const { messages } = getState();
      const conversationMessages = messages.messages[conversationId] || [];

      // Import message rules utility
      const { canSendMessage } = await import('@/utils/messageRules');
      const isLocked = !canSendMessage(conversationMessages);

      // Proceed with transfer regardless of locked status
      const payload = {
        department_id: departmentId,
        reason: reason,
        notes: notes
      };

      await api.transferConversation(conversationId, payload);

      // Get department name for success action
      const departments = getState().departments.departments;
      const toDepartment = departments.find(d => d.id === departmentId);
      const toDepartmentName = toDepartment ? toDepartment.name : `Department ${departmentId}`;

      dispatch(transferConversationSuccess(conversationId, Number(departmentId), toDepartmentName));
    } catch (error) {
      dispatch(transferConversationFail(
        error instanceof Error ? error.message : 'Failed to transfer conversation'
      ));
    }
  };
};

// Resolve Actions
export const resolveConversationRequest = () => ({
  type: constants.RESOLVE_CONVERSATION_REQUEST,
});

export const resolveConversationSuccess = (conversationId: number, resolvedBy: string, resolution_code?: string, resolution_summary?: string) => ({
  type: constants.RESOLVE_CONVERSATION_SUCCESS,
  payload: { conversationId, resolvedBy, resolution_code, resolution_summary },
});

export const resolveConversationFail = (error: string) => ({
  type: constants.RESOLVE_CONVERSATION_FAIL,
  payload: error,
});

export const resolveConversation = (conversationId: number, resolution: string | { resolution_code: string; resolution_summary: string }) => {
   // Accepts: conversationId, resolution_code, resolution_summary
   return async (dispatch: Dispatch, getState: any) => {
     // Optimistic update - immediately update UI
     const currentState = getState();
     const conversation = currentState.conversations.conversations.find((c: any) => c.id === conversationId);
     if (conversation) {
       const resolvedBy = currentState?.auth?.user?.name || 'Unknown';
       const payload = typeof resolution === 'object' ? resolution : { resolution_code: resolution, resolution_summary: '' };
       dispatch(resolveConversationSuccess(conversationId, resolvedBy, payload.resolution_code, payload.resolution_summary));
       
       // Immediately update conversation counts (don't wait for poll)
       const user = currentState?.auth?.user;
       const currentAgent = currentState?.agents?.currentAgent;
       if (user && currentAgent) {
         const isMine = conversation.assigned_to === user.id;
         const deptId = conversation.department_id;
         
         // Calculate new counts
         const updatedCounts = { ...currentAgent.conversation_counts };
         const updatedDeptCounts = { ...currentAgent.conversation_counts_by_dept };
         
         // Decrease active counts
         if (isMine && updatedCounts.mine > 0) updatedCounts.mine--;
         if (updatedCounts.all > 0) updatedCounts.all--;
         
         // Increase resolved count
         updatedCounts.resolved = (updatedCounts.resolved || 0) + 1;
         
         // Update department counts if applicable
         if (deptId && updatedDeptCounts[deptId]) {
           if (updatedDeptCounts[deptId].all > 0) updatedDeptCounts[deptId].all--;
           if (isMine && updatedDeptCounts[deptId].mine > 0) updatedDeptCounts[deptId].mine--;
         }
         
         dispatch({
           type: 'UPDATE_AGENT_COUNTS',
           payload: {
             agentId: user.id.toString(),
             conversation_counts: updatedCounts,
             conversation_counts_by_dept: updatedDeptCounts
           }
         });
         
         // CRITICAL: Mark conversation as resolved so agent poll cleanup removes it from mine
         // This ensures it doesn't stick around in mine tab
         dispatch({
           type: 'conversations/MARK_AS_RESOLVED',
           payload: { conversationId }
         });
       }
     }

     dispatch(resolveConversationRequest());
     try {
       // resolution is expected to be an object: { resolution_code, resolution_summary }
       const payload = typeof resolution === 'object' ? resolution : { resolution_code: resolution, resolution_summary: '' };
       await api.resolveConversation(conversationId, payload);
       // Server confirmed - no need to dispatch success again since we did it optimistically
     } catch (error) {
       console.error('❌ Resolve failed:', error);
       // Revert optimistic update on failure
       dispatch(resolveConversationFail(
         error instanceof Error ? error.message : 'Failed to resolve conversation'
       ));
       // Optionally, refetch conversations to revert state
       (dispatch as any)(fetchConversations());
     }
   };
 };

// Tag Management Actions
export const addConversationTagRequest = () => ({
  type: constants.ADD_CONVERSATION_TAG_REQUEST,
});

export const addConversationTagSuccess = (conversationId: number, tag: string) => ({
  type: constants.ADD_CONVERSATION_TAG_SUCCESS,
  payload: { conversationId, tag },
});

export const addConversationTagFail = (error: string) => ({
  type: constants.ADD_CONVERSATION_TAG_FAIL,
  payload: error,
});

export const addConversationTag = (conversationId: number, tag: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(addConversationTagRequest());
    
    try {
      // Mock API call - replace with real API
      dispatch(addConversationTagSuccess(conversationId, tag));
    } catch (error) {
      dispatch(addConversationTagFail(
        error instanceof Error ? error.message : 'Failed to add tag'
      ));
    }
  };
};

export const removeConversationTagRequest = () => ({
  type: constants.REMOVE_CONVERSATION_TAG_REQUEST,
});

export const removeConversationTagSuccess = (conversationId: number, tag: string) => ({
  type: constants.REMOVE_CONVERSATION_TAG_SUCCESS,
  payload: { conversationId, tag },
});

export const removeConversationTagFail = (error: string) => ({
  type: constants.REMOVE_CONVERSATION_TAG_FAIL,
  payload: error,
});

export const removeConversationTag = (conversationId: number, tag: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(removeConversationTagRequest());
    
    try {
      // Mock API call - replace with real API
      dispatch(removeConversationTagSuccess(conversationId, tag));
    } catch (error) {
      dispatch(removeConversationTagFail(
        error instanceof Error ? error.message : 'Failed to remove tag'
      ));
    }
  };
};

// Mark Read Actions
export const markRead = (conversationId: number, uptoMessageId?: number) => {
  return async (dispatch: Dispatch, getState: any) => {
    const msgs = getState().messages.messages[conversationId] ?? [];
    const lastInboundId = uptoMessageId ?? [...msgs].reverse().find((m: any) => m.type === 'received')?.id;
    if (!lastInboundId) return;

    // Optimistically set unread count to 0
    dispatch({ type: 'MARK_READ_OPTIMISTIC', payload: { conversationId } });
    dispatch({ type: 'MARK_READ_REQUEST', payload: { conversationId, lastInboundId } });

    try {
      // Import API service
      const { api } = await import('../../services/http');
      await api.markConversationRead(conversationId);
      dispatch({ type: 'MARK_READ_SUCCESS', payload: { conversationId, lastInboundId } });
    } catch (error) {
      console.error('Failed to mark conversation as read:', error);
      dispatch({ type: 'MARK_READ_FAIL', error, payload: { conversationId } });
    }
  };
};

// Mark Unread Actions
export const markUnread = (conversationId: number) => {
  return async (dispatch: Dispatch) => {
    // Optimistically set unread count to 1 (or increment existing)
    dispatch({ type: 'MARK_UNREAD_OPTIMISTIC', payload: { conversationId } });
    dispatch({ type: 'MARK_UNREAD_REQUEST', payload: { conversationId } });

    try {
      // Import API service
      const { api } = await import('../../services/http');
      await api.markConversationUnread(conversationId);
      dispatch({ type: 'MARK_UNREAD_SUCCESS', payload: { conversationId } });
    } catch (error) {
      console.error('Failed to mark conversation as unread:', error);
      dispatch({ type: 'MARK_UNREAD_FAIL', error, payload: { conversationId } });
    }
  };
};
