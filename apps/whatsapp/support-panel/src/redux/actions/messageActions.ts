import { Dispatch } from 'redux';
import { Message, AddMessagePayload, AddSystemMessagePayload, PinMessagePayload, ReactionPayload } from '../types';
import { api } from '@/services/http';
import * as constants from '../constants/messageConstants';
import { formatMessageTime } from '@/utils/timeFormatters';
import { processFileAttachment } from '@/utils/imageConverter';

/** Guess WhatsApp media type from MIME type or filename */
function getWhatsAppTypeFromMime(mime = "", filename = "") {
  const m = mime.toLowerCase();
  const f = filename.toLowerCase();
  
  if (m.startsWith("image/")) return "image";
  if (m.startsWith("video/")) return "video";
  if (m.startsWith("audio/")) return "audio";
  if (
    m === "application/pdf" ||
    m.includes("msword") || m.includes("officedocument") ||
    m.includes("excel") || m.includes("powerpoint") ||
    m.includes("text/plain") ||
    f.endsWith(".pdf") || f.endsWith(".doc") || f.endsWith(".docx") ||
    f.endsWith(".xls") || f.endsWith(".xlsx") || f.endsWith(".txt")
  ) return "document";
  
  return "document"; // safe default
}

// Message CRUD Actions
export const fetchMessagesRequest = () => ({
  type: constants.FETCH_MESSAGES_REQUEST,
});

export const fetchMessagesSuccess = (conversationId: number, messages: Message[]) => ({
  type: constants.FETCH_MESSAGES_SUCCESS,
  payload: { conversationId, messages },
});

export const fetchMessagesFail = (error: string) => ({
  type: constants.FETCH_MESSAGES_FAIL,
  payload: error,
});

// Module-level guard to prevent concurrent fetches for the same conversation
const activeFetches = new Map<number, Promise<void>>();

export const fetchMessages = (conversationId: number) => {
  return async (dispatch: Dispatch) => {
    // Check if we're already fetching this conversation
    const existingFetch = activeFetches.get(conversationId);
    if (existingFetch) {
      // Wait for the existing fetch to complete
      return existingFetch;
    }

    dispatch(fetchMessagesRequest());
    
    // Create the fetch promise
    const fetchPromise = (async () => {
      try {
        const response = await api.getMessages(conversationId);
      
      // Handle Laravel API response structure - can be paginated { data: [...] }
      let arr;
      if (Array.isArray(response?.data)) {
        arr = response.data;
      } else if (Array.isArray(response)) {
        arr = response;
      } else if (response?.data?.data && Array.isArray(response.data.data)) {
        arr = response.data.data;
      } else {
        arr = [];
      }
      
        // Transform API response to match our Redux structure
        const messages: Message[] = arr.map((msg: any) => {
          // Parse metadata if it's a string
          let metadata = msg.metadata;
          if (typeof metadata === 'string') {
            try {
              metadata = JSON.parse(metadata);
            } catch (e) {
              metadata = {};
            }
          } else if (Array.isArray(metadata)) {
            metadata = {};
          }

          // Determine message type
          const type: 'sent' | 'received' | 'internal' | 'system' | 'contacts' | 'location' =
            msg.type === 'internal' || msg.type === 'note' ? 'internal' :
            msg.direction === 'out' || msg.direction === 'outgoing' || msg.type === 'outgoing' ? 'sent' :
            msg.direction === 'in' || msg.direction === 'incoming' || msg.type === 'incoming' ? 'received' :
            msg.type === 'system' ? 'system' :
            msg.type === 'contacts' || msg.message_type === 'contacts' ? 'contacts' :
            msg.type === 'location' || msg.message_type === 'location' ? 'location' :
            'received';

          // Get message content - try all possible fields that backend might use
          let rawContent = msg.body ||
                          msg.template_body ||
                          msg.template_content ||
                          msg.rendered_body ||
                          msg.processed_body ||
                          msg.message ||
                          msg.content ||
                          msg.text ||
                          msg.wa_body ||
                          msg.whatsapp_body ||
                          '';

          // Special handling for contact messages
          if (msg.type === 'contacts' || msg.message_type === 'contacts') {
            // Parse metadata if it's a string
            let contactMetadata = metadata;
            if (typeof contactMetadata === 'string') {
              try {
                contactMetadata = JSON.parse(contactMetadata);
              } catch (e) {
                contactMetadata = {};
              }
            }

            // Extract contacts from metadata
            const contacts = Array.isArray(contactMetadata)
              ? contactMetadata
              : (contactMetadata && typeof contactMetadata === 'object')
                ? ('contacts' in contactMetadata)
                  ? contactMetadata.contacts
                  : Object.keys(contactMetadata)
                      .filter(key => !isNaN(Number(key))) // Only numeric keys
                      .map(key => contactMetadata[key])
                      .filter((item: any) => item && typeof item === 'object' && 'name' in item)
                : [];

            // Format contact content for display
            if (contacts.length === 0) {
              rawContent = 'Shared contacts';
            } else if (contacts.length === 1) {
              const firstContact = contacts[0];
              rawContent = firstContact?.name?.formatted_name || firstContact?.name?.first_name || 'Contact';
            } else {
              rawContent = `${contacts.length} contacts`;
            }
          }

          // Special handling for location messages
          if (msg.type === 'location' || msg.message_type === 'location') {
            // Parse metadata if it's a string
            let locationMetadata = metadata;
            if (typeof locationMetadata === 'string') {
              try {
                locationMetadata = JSON.parse(locationMetadata);
              } catch (e) {
                locationMetadata = {};
              }
            }

            // Extract location from metadata
            const location = locationMetadata?.location || locationMetadata;
            if (location && typeof location === 'object' && 'lat' in location && 'lng' in location) {
              rawContent = location.name || location.addr || `Location: ${location.lat}, ${location.lng}`;
            } else {
              rawContent = 'Shared location';
            }
          }

          const content = typeof rawContent === 'string' ? rawContent :
                         typeof rawContent === 'object' ? JSON.stringify(rawContent) :
                         String(rawContent || '');

          // Format timestamp properly - store both formatted and raw versions
          // Priority: whatsapp_timestamp > timestamp > created_at
          const rawTimestampValue = msg.whatsapp_timestamp || msg.timestamp || msg.created_at || new Date().toISOString();
          const timestamp = formatMessageTime(rawTimestampValue);

          // WhatsApp-style status mapping
          let status: 'sent' | 'delivered' | 'read' | undefined = undefined;
          if (msg.read_at || msg.send_status === 'read') {
            status = 'read';
          } else if (msg.delivered_at) {
            status = 'delivered';
          } else {
            status = 'sent';
          }

          // Handle attachments/media (supports both top-level media and metadata.media fallback)
          const media = msg.media || metadata?.media;
          const mediaPath = media?.path || media?.storage_path;
          const mediaUrlRaw = media?.url;
          let normalizedMediaUrl: string | undefined;

          if (mediaUrlRaw) {
            const urlStr = String(mediaUrlRaw);
            if (urlStr.startsWith('/')) {
              normalizedMediaUrl = `${window.location.origin}${urlStr}`;
            } else {
              try {
                const parsed = new URL(urlStr);
                // If backend returns internal host (e.g. backend:8000), remap to current origin.
                if (parsed.pathname.startsWith('/storage/')) {
                  normalizedMediaUrl = `${window.location.origin}${parsed.pathname}`;
                } else {
                  normalizedMediaUrl = urlStr;
                }
              } catch {
                normalizedMediaUrl = urlStr;
              }
            }
          } else if (mediaPath) {
            normalizedMediaUrl = `${window.location.origin}/storage/${String(mediaPath).replace(/^\/+/, '')}`;
          }

          const numericMediaId = Number(media?.id);
          const isLocalMediaId = Number.isFinite(numericMediaId) && numericMediaId > 0 && numericMediaId <= 2147483647;
          const apiMediaUrl = isLocalMediaId
            ? `${window.location.origin}${import.meta.env.BASE_URL}api/media/${encodeURIComponent(media.id)}`
            : undefined;

          const attachments = media ? [{
            name: media.filename || media.name || 'media',
            size: media.size || media.size_bytes || 0,
            type: media.mime_type || media.mime || 'application/octet-stream',
            // The backend supplies the correct public or authenticated URL,
            // including the /support/ prefix used by Maestro.
            url: normalizedMediaUrl || apiMediaUrl,
            mediaId: media.id,
            caption: media.caption || msg.caption
          }] : undefined;

          // WhatsApp reply mapping
          // Only set wamid and replyToWamid (WhatsApp id)
          const wamid = msg.wamid || metadata?.wamid || undefined;
          const replyToWamid = msg.reply_to_wamid || metadata?.reply_to_wamid || undefined;

          // Robust sender name resolution
          let senderName = msg.sender_name || metadata?.sender_name || msg.agent?.name || undefined;
          if (!senderName && msg.customerName) senderName = msg.customerName;
          if (!senderName && type === 'sent') senderName = 'Agent';

          const isTemplate = msg.type === 'template';

          return {
            id: msg.id || Date.now(),
            type,
            content,
            timestamp,
            rawTimestamp: rawTimestampValue,
            status,
            agent: senderName,
            attachments: attachments?.map(att => ({ ...att, isTemporary: false })),
            // Handle new pin array format from backend
            isPinned: (msg.pin && msg.pin.length > 0) ? true : (msg.is_pinned || false),
            pinnedUntil: (msg.pin && msg.pin.length > 0) ? new Date(msg.pin[0].expires_at) : (msg.pinned_until ? new Date(msg.pinned_until) : undefined),
            pinnedBy: (msg.pin && msg.pin.length > 0) ? (msg.pin[0].user?.name || 'Current Agent') : (msg.pinned_by || undefined),
            pin: msg.pin, // Include the original pin array data
            wamid,
            replyToWamid,
            reactions: msg?.metadata?.reactions ?? {},
            isTemplate,
            template_id: msg?.metadata?.template_id,
            created_at: msg.whatsapp_timestamp || msg.created_at || msg.timestamp || (new Date().toISOString()),
            message_type: msg.type,
            metadata: metadata
          };
        });
      
        dispatch(fetchMessagesSuccess(conversationId, messages));
      } catch (error) {
        dispatch(fetchMessagesFail(
          error instanceof Error ? error.message : 'Failed to fetch messages'
        ));
        throw error; // Re-throw so the promise rejects
      } finally {
        // Remove from active fetches after completion
        activeFetches.delete(conversationId);
      }
    })();

    // Store the promise so other calls can reuse it
    activeFetches.set(conversationId, fetchPromise);
    
    return fetchPromise;
  };
};

export const addMessageRequest = () => ({
  type: constants.ADD_MESSAGE_REQUEST,
});

export const addMessageSuccess = (conversationId: number, message: Message) => ({
  type: constants.ADD_MESSAGE_SUCCESS,
  payload: { conversationId, message },
});

export const addMessageFail = (error: string) => ({
  type: constants.ADD_MESSAGE_FAIL,
  payload: error,
});

export const addMessage = (payload: AddMessagePayload) => {
  return async (dispatch: Dispatch) => {
    dispatch(addMessageRequest());

    try {
      const now = new Date();
      const timestamp = formatMessageTime(now.toISOString());

      // Create optimistic message for immediate UI update
      const optimisticMessage: Message = {
        id: Date.now(),
        type: payload.type,
        isTemplate: false, // Regular message, not a template
        created_at: now.toISOString(),
        content: payload.content,
        timestamp,
        rawTimestamp: now.toISOString(), // Store raw ISO timestamp for sorting
        status: payload.type === 'sent' ? 'sending' : undefined, // Show as sending first
        agent: payload.agent || 'Agent', // Use agent from payload if provided
  // replyTo removed: only WhatsApp ID reply
        replyToWamid: payload.replyToWamid, // Include WhatsApp Message ID for replies
        attachments: payload.attachments?.map(file => ({
          name: file.name,
          size: file.size,
          type: file.type,
          url: URL.createObjectURL(file), // Temporary for immediate display
          isTemporary: true // Flag to identify temporary URLs
        }))
      };

      // Add optimistic message immediately
      dispatch(addMessageSuccess(payload.conversationId, optimisticMessage));

      // Send to backend API
      if (payload.type === 'sent') {
        if (payload.attachments && payload.attachments.length > 0) {
          for (const file of payload.attachments) {
            // Convert SVG files to PNG before sending
            const processedFile = await processFileAttachment(file);
            
            // Send media message - match frontend-logic pattern exactly
            const formData = new FormData();
            formData.append('file', processedFile, processedFile.name);  // Use 'file' not 'media'

            // Determine WhatsApp media type from MIME type
            const waType = getWhatsAppTypeFromMime(processedFile.type, processedFile.name);
            formData.append('type', waType);  // REQUIRED by backend
            formData.append('filename', processedFile.name);  // Optional but helpful

            if (payload.conversationId) {
              formData.append('conversation_id', payload.conversationId.toString());
            }
            if (payload.content) {
              formData.append('caption', payload.content);
            }
            if (payload.replyToWamid) {
              formData.append('reply_to_wamid', payload.replyToWamid);
            }

            try {
              const mediaResponse = await api.sendMedia(formData);
              const mediaPayload = mediaResponse?.data ?? mediaResponse;

              // Update the optimistic message with the real URL from backend
              if (mediaPayload && (mediaPayload.media_url || mediaPayload.url || mediaPayload.media?.url)) {
                const permanentUrl = mediaPayload.media_url || mediaPayload.url || mediaPayload.media?.url;
                const updatedMessage = {
                  ...optimisticMessage,
                  status: 'sent' as const, // Update status to sent immediately
                  // replyTo removed: only WhatsApp ID reply
                  replyToWamid: optimisticMessage.replyToWamid, // Preserve replyToWamid field
                  attachments: optimisticMessage.attachments?.map(att => ({
                    ...att,
                    url: permanentUrl.startsWith('/') ? `${window.location.origin}${permanentUrl}` : permanentUrl,
                    mediaId: mediaPayload.media_id || mediaPayload.id || mediaPayload.media?.id,
                    isTemporary: false
                  }))
                };

                // Update the message in store with permanent URL and status
                dispatch(addMessageSuccess(payload.conversationId, updatedMessage));
              } else {
                // If no media URL, still mark as sent
                const sentMessage = {
                  ...optimisticMessage,
                  status: 'sent' as const,
                  // replyTo removed: only WhatsApp ID reply
                  replyToWamid: optimisticMessage.replyToWamid,
                  attachments: optimisticMessage.attachments?.map(att => ({
                    ...att,
                    isTemporary: false
                  }))
                };
                dispatch(addMessageSuccess(payload.conversationId, sentMessage));
              }
            } catch (mediaError) {
              console.error('❌ Media upload failed:', mediaError);
              console.error('❌ Media upload response:', (mediaError as any)?.response?.data);
              console.error('❌ Media upload status:', (mediaError as any)?.response?.status);

              // Mark the message as failed but keep it visible
              const failedMessage = {
                ...optimisticMessage,
                status: 'failed' as const,
                  // replyTo removed: only WhatsApp ID reply
                replyToWamid: optimisticMessage.replyToWamid,
                attachments: optimisticMessage.attachments?.map(att => ({
                  ...att,
                  isTemporary: false,
                  uploadFailed: true
                }))
              };

              // Update the message to show upload failure
              dispatch(addMessageSuccess(payload.conversationId, failedMessage));
            }
          }
        } else {
          // Send text message
          try {
            const textRequest = {
              conversation_id: payload.conversationId,
              text: payload.content,
              reply_to_wamid: payload.replyToWamid
            };

            const response = await api.sendText(textRequest);
            // Update status to sent immediately after API call
            const sentMessage = {
              ...optimisticMessage,
              status: 'sent' as const,
              replyToWamid: optimisticMessage.replyToWamid
            };
            dispatch(addMessageSuccess(payload.conversationId, sentMessage));
          } catch (textError: any) {
            console.error('❌ Text message failed:', textError);
            console.error('❌ Error response:', textError.response?.data);

            // Update optimistic message to show failed status
            const failedMessage = {
              ...optimisticMessage,
              status: 'failed' as const,
              replyToWamid: optimisticMessage.replyToWamid
            };
            dispatch(addMessageSuccess(payload.conversationId, failedMessage));

            // Re-throw to be caught by outer catch
            throw textError;
          }
        }
      } else if (payload.type === 'internal') {
        // Send internal note to backend
        try {
          const noteRequest = {
            conversation_id: payload.conversationId,
            note: payload.content,
            reply_to_wamid: payload.replyToWamid
          };

          const response = await api.sendNote(noteRequest);
          // Update status to sent immediately after API call
          const sentMessage = {
            ...optimisticMessage,
            status: 'sent' as const,
                // replyTo removed: only WhatsApp ID reply
            replyToWamid: optimisticMessage.replyToWamid
          };
          dispatch(addMessageSuccess(payload.conversationId, sentMessage));
        } catch (noteError: any) {
          console.error('❌ Internal note failed:', noteError);
          console.error('❌ Error response:', noteError.response?.data);

          // Update optimistic message to show failed status
          const failedMessage = {
            ...optimisticMessage,
            status: 'failed' as const,
                // replyTo removed: only WhatsApp ID reply
            replyToWamid: optimisticMessage.replyToWamid
          };
          dispatch(addMessageSuccess(payload.conversationId, failedMessage));

          // Re-throw to be caught by outer catch
          throw noteError;
        }
      }

    } catch (error: any) {
      console.error('❌ Global message send error:', error);
      console.error('❌ Error response:', error.response?.data);
      console.error('❌ Error status:', error.response?.status);

      dispatch(addMessageFail(
        error.response?.data?.message || error.message || 'Failed to add message'
      ));
    }
  };
};

// System Message Actions
export const addSystemMessageRequest = () => ({
  type: constants.ADD_SYSTEM_MESSAGE_REQUEST,
});

export const addSystemMessageSuccess = (conversationId: number, message: Message) => ({
  type: constants.ADD_SYSTEM_MESSAGE_SUCCESS,
  payload: { conversationId, message },
});

export const addSystemMessageFail = (error: string) => ({
  type: constants.ADD_SYSTEM_MESSAGE_FAIL,
  payload: error,
});

export const addSystemMessage = (payload: AddSystemMessagePayload) => {
  return (dispatch: Dispatch) => {
    dispatch(addSystemMessageRequest());

    try {
      const now = new Date();
      const timestamp = now.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
      });

      const systemMessage: Message = {
        id: Date.now() + 1,
        type: 'system',
        isTemplate: false, // System messages are not templates
        created_at: now.toISOString(),
        content: payload.content,
        timestamp,
        rawTimestamp: now.toISOString(), // Store raw ISO timestamp for sorting
        action: payload.action as 'assigned' | 'transferred' | 'resolved' | 'onhold'
      };

      dispatch(addSystemMessageSuccess(payload.conversationId, systemMessage));
    } catch (error) {
      dispatch(addSystemMessageFail(
        error instanceof Error ? error.message : 'Failed to add system message'
      ));
    }
  };
};

// Message Status Actions
export const updateMessageStatusRequest = () => ({
  type: constants.UPDATE_MESSAGE_STATUS_REQUEST,
});

export const updateMessageStatusSuccess = (conversationId: number, messageId: number, status: 'sent' | 'delivered' | 'read') => ({
  type: constants.UPDATE_MESSAGE_STATUS_SUCCESS,
  payload: { conversationId, messageId, status },
});

export const updateMessageStatusFail = (error: string) => ({
  type: constants.UPDATE_MESSAGE_STATUS_FAIL,
  payload: error,
});

export const updateMessageStatus = (conversationId: number, messageId: number, status: 'sent' | 'delivered' | 'read') => {
  return async (dispatch: Dispatch) => {
    dispatch(updateMessageStatusRequest());
    
    try {
      // Mock API call - replace with real API
      dispatch(updateMessageStatusSuccess(conversationId, messageId, status));
    } catch (error) {
      dispatch(updateMessageStatusFail(
        error instanceof Error ? error.message : 'Failed to update message status'
      ));
    }
  };
};

// Pin Message Actions
export const pinMessageRequest = () => ({
  type: constants.PIN_MESSAGE_REQUEST,
});

export const pinMessageSuccess = (conversationId: number, messageId: number, pinnedUntil: Date, pinnedBy: string) => ({
  type: constants.PIN_MESSAGE_SUCCESS,
  payload: { conversationId, messageId, pinnedUntil, pinnedBy },
});

export const pinMessageFail = (error: string) => ({
  type: constants.PIN_MESSAGE_FAIL,
  payload: error,
});

export const pinMessage = (payload: PinMessagePayload) => {
  return async (dispatch: Dispatch, getState: any) => {
    dispatch(pinMessageRequest());

    try {
      // Get current user from auth state
      const { auth } = getState();
      const currentUser = auth?.user;
      const currentAgent = currentUser?.name || 'Current Agent';

      // Convert duration from hours to minutes for API
      const durationInMinutes = payload.duration * 60;

      // Check if there are already pinned messages in this conversation
      const { messages } = getState();
      const conversationMessages = messages.messages[payload.conversationId] || [];
      const existingPinnedMessage = conversationMessages.find((msg: Message) =>
        msg.isPinned && msg.id !== payload.messageId
      );

      // If there's already a pinned message, unpin it first
      if (existingPinnedMessage) {
        try {
          await api.unpinMessage(existingPinnedMessage.id);
          dispatch(unpinMessageSuccess(payload.conversationId, existingPinnedMessage.id));
        } catch (unpinError) {
          console.warn('Failed to unpin existing message:', unpinError);
          // Continue with pinning the new message even if unpinning the old one fails
        }
      }

      // Call API to pin message with duration in minutes
      await api.pinMessage(payload.messageId, { duration: durationInMinutes });

      const pinnedUntil = new Date(Date.now() + durationInMinutes * 60 * 1000); // Convert minutes to milliseconds

      dispatch(pinMessageSuccess(payload.conversationId, payload.messageId, pinnedUntil, currentAgent));

      // Auto-unpin after duration
      setTimeout(() => {
        dispatch(unpinMessageSuccess(payload.conversationId, payload.messageId));
      }, durationInMinutes * 60 * 1000);
    } catch (error) {
      dispatch(pinMessageFail(
        error instanceof Error ? error.message : 'Failed to pin message'
      ));
    }
  };
};

export const unpinMessageRequest = () => ({
  type: constants.UNPIN_MESSAGE_REQUEST,
});

export const unpinMessageSuccess = (conversationId: number, messageId: number | string) => ({
  type: constants.UNPIN_MESSAGE_SUCCESS,
  payload: { conversationId, messageId },
});

export const unpinMessageFail = (error: string) => ({
  type: constants.UNPIN_MESSAGE_FAIL,
  payload: error,
});

export const unpinMessage = (conversationId: number, messageId: number | string) => {
  return async (dispatch: Dispatch, getState: any) => {
    dispatch(unpinMessageRequest());

    // Optimistic update for instant UI feedback
    dispatch(unpinMessageSuccess(conversationId, messageId));

    try {
      // Get the message to find the pin id
      const { messages } = getState();
      const conversationMessages = messages.messages[conversationId] || [];
      const message = conversationMessages.find((msg: Message) => msg.id === messageId);

      let pinId = messageId;
      if (message && message.pin && message.pin.length > 0) {
        pinId = message.pin[0].id;
      }

      // Call API to unpin message
      await api.unpinMessage(pinId);
    } catch (error) {
      // If API fails, we could dispatch a failure, but for now just log
      console.error('Failed to unpin message:', error);
      dispatch(unpinMessageFail(
        error instanceof Error ? error.message : 'Failed to unpin message'
      ));
    }
  };
};

// Reaction Actions
export const addReactionRequest = () => ({
  type: constants.ADD_REACTION_REQUEST,
});

export const addReactionSuccess = (payload: ReactionPayload) => ({
  type: constants.ADD_REACTION_SUCCESS,
  payload,
});

export const addReactionFail = (error: string) => ({
  type: constants.ADD_REACTION_FAIL,
  payload: error,
});

export const addReaction = (payload: ReactionPayload) => {
  return async (dispatch: Dispatch) => {
    dispatch(addReactionRequest());
    // Optimistic update for instant UI feedback
    dispatch(addReactionSuccess(payload));
    try {
      // API call
      await api.addReaction(
        payload.conversationId, payload.messageId, payload.emoji
      );
      // Success already dispatched optimistically
    } catch (error) {
      // If API fails, we could dispatch a remove reaction to revert
      // For now, just log the error since optimistic update is already applied
      console.error('Failed to add reaction:', error);
      dispatch(addReactionFail(
        error instanceof Error ? error.message : 'Failed to add reaction'
      ));
    }
  };
};

export const removeReactionRequest = () => ({
  type: constants.REMOVE_REACTION_REQUEST,
});

export const removeReactionSuccess = (payload: ReactionPayload) => ({
  type: constants.REMOVE_REACTION_SUCCESS,
  payload,
});

export const removeReactionFail = (error: string) => ({
  type: constants.REMOVE_REACTION_FAIL,
  payload: error,
});

export const removeReaction = (payload: ReactionPayload) => {
  return async (dispatch: Dispatch) => {
    dispatch(removeReactionRequest());
    
    try {
      // Mock API call - replace with real API
      dispatch(removeReactionSuccess(payload));
    } catch (error) {
      dispatch(removeReactionFail(
        error instanceof Error ? error.message : 'Failed to remove reaction'
      ));
    }
  };
};

// Reply Actions
export const setReplyToMessage = (message: Message) => ({
  type: constants.SET_REPLY_TO_MESSAGE,
  payload: message,
});

export const cancelReply = () => ({
  type: constants.CANCEL_REPLY,
});

// Message Actions
export const copyMessageRequest = () => ({
  type: constants.COPY_MESSAGE_REQUEST,
});

export const copyMessageSuccess = (conversationId: number, messageId: number) => ({
  type: constants.COPY_MESSAGE_SUCCESS,
  payload: { conversationId, messageId },
});

export const copyMessageFail = (error: string) => ({
  type: constants.COPY_MESSAGE_FAIL,
  payload: error,
});

export const copyMessage = (conversationId: number, messageId: number) => {
  return (dispatch: Dispatch, getState: any) => {
    dispatch(copyMessageRequest());
    
    try {
      const { messages } = getState();
      const conversationMessages = messages.messages[conversationId] || [];
      const message = conversationMessages.find((m: Message) => m.id === messageId);
      
      if (message) {
        navigator.clipboard.writeText(message.content);
        dispatch(copyMessageSuccess(conversationId, messageId));
      }
    } catch (error) {
      dispatch(copyMessageFail(
        error instanceof Error ? error.message : 'Failed to copy message'
      ));
    }
  };
};

export const forwardMessageRequest = () => ({
  type: constants.FORWARD_MESSAGE_REQUEST,
});

export const forwardMessageSuccess = (conversationId: number, messageId: number) => ({
  type: constants.FORWARD_MESSAGE_SUCCESS,
  payload: { conversationId, messageId },
});

export const forwardMessageFail = (error: string) => ({
  type: constants.FORWARD_MESSAGE_FAIL,
  payload: error,
});

export const forwardMessage = (conversationId: number, messageId: number) => {
  return (dispatch: Dispatch) => {
    dispatch(forwardMessageRequest());
    
    try {
      // Mock logic - replace with real API
      dispatch(forwardMessageSuccess(conversationId, messageId));
    } catch (error) {
      dispatch(forwardMessageFail(
        error instanceof Error ? error.message : 'Failed to forward message'
      ));
    }
  };
};

// Utility Actions
export const clearMessages = () => ({
  type: constants.CLEAR_MESSAGES,
});

export const markMessagesRead = (conversationId: number, messageIds: number[]) => ({
  type: constants.MARK_MESSAGES_READ,
  payload: { conversationId, messageIds },
});
