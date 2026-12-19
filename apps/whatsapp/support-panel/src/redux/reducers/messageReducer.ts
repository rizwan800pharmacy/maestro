import { MessageState, Message } from '../types';
import * as constants from '../constants/chatConstants';

const initialState: MessageState = {
  messages: {},
  loading: false,
  error: null,
  replyingTo: null,
};

const messageReducer = (state = initialState, action: any): MessageState => {
  switch (action.type) {
    case constants.ADD_MESSAGE_REQUEST:
    case constants.FETCH_MESSAGES_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.ADD_MESSAGE_SUCCESS:
      const { conversationId: addConvId, message } = action.payload;
      const existingMessages = state.messages[addConvId] || [];
      const existingIndex = existingMessages.findIndex(msg => msg.id === message.id);
      
      let updatedMessages;
      if (existingIndex >= 0) {
        // Update existing message but preserve important fields
        updatedMessages = existingMessages.map((msg, index) =>
          index === existingIndex ? {
            ...message,
            // Preserve optimistic fields if they exist
            timestamp: msg.timestamp || message.timestamp,
            rawTimestamp: msg.rawTimestamp || message.rawTimestamp,
            status: message.status || msg.status,
            // replyTo removed: only WhatsApp ID reply
            replyToWamid: msg.replyToWamid || message.replyToWamid // Preserve WhatsApp Message ID
          } : msg
        );
      } else {
        // Add new message
        updatedMessages = [...existingMessages, message];
      }
      
      return {
        ...state,
        loading: false,
        messages: {
          ...state.messages,
          [addConvId]: updatedMessages,
        },
        replyingTo: null, // Clear reply state after sending
        error: null,
      };

    case constants.ADD_MESSAGE_FAIL:
    case constants.FETCH_MESSAGES_FAIL:
    case constants.ADD_REACTION_FAIL:
    case constants.REMOVE_REACTION_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    case constants.ADD_SYSTEM_MESSAGE_SUCCESS:
      const { conversationId: sysConvId, message: sysMessage } = action.payload;
      return {
        ...state,
        messages: {
          ...state.messages,
          [sysConvId]: [...(state.messages[sysConvId] || []), sysMessage],
        },
      };

    case constants.FETCH_MESSAGES_SUCCESS:
      const { conversationId: fetchConvId, messages: fetchedMessages } = action.payload;
      const currentMessages = state.messages[fetchConvId] || [];
      
      // Merge fetched messages with optimistic messages (robust)
      // For each optimistic message, try to find a matching backend message by content and timestamp
      const fetchedIds = new Set(fetchedMessages.map(m => m.id));
      const mergedMessages = [...fetchedMessages];
      // Replace optimistic message with backend message if content and timestamp match (within 5s)
      let finalMessages = [...mergedMessages];
      currentMessages.forEach(optMsg => {
        if ((optMsg.status === 'sending' || optMsg.status === 'failed') && !fetchedIds.has(optMsg.id)) {
          const matchIdx = finalMessages.findIndex(m =>
            m.content === optMsg.content &&
            Math.abs(new Date(m.rawTimestamp || m.timestamp).getTime() - new Date(optMsg.rawTimestamp || optMsg.timestamp).getTime()) < 5000
          );
          if (matchIdx === -1) {
            finalMessages.push(optMsg);
          }
        }
      });
      // Sort by raw timestamp for chronological order
      finalMessages.sort((a, b) => {
        const timeA = new Date(a.rawTimestamp || a.timestamp).getTime();
        const timeB = new Date(b.rawTimestamp || b.timestamp).getTime();
        return timeA - timeB;
      });
      return {
        ...state,
        loading: false,
        messages: {
          ...state.messages,
          [fetchConvId]: finalMessages,
        },
        error: null,
      };
  // (Removed duplicate return that overwrites merged optimistic messages)

    case constants.UPDATE_MESSAGE_STATUS_SUCCESS:
      const { conversationId: statusConvId, messageId: statusMsgId, status } = action.payload;
      return {
        ...state,
        messages: {
          ...state.messages,
          [statusConvId]: state.messages[statusConvId]?.map(msg =>
            msg.id === statusMsgId ? { ...msg, status, replyToWamid: msg.replyToWamid } : msg
          ) || [],
        },
      };

    case constants.PIN_MESSAGE_SUCCESS:
      const { conversationId: pinConvId, messageId: pinMsgId, pinnedUntil, pinnedBy } = action.payload;
      return {
        ...state,
        messages: {
          ...state.messages,
          [pinConvId]: state.messages[pinConvId]?.map(msg =>
            msg.id === pinMsgId
              ? { ...msg, isPinned: true, pinnedUntil, pinnedBy }
              : { ...msg, isPinned: false, pinnedUntil: undefined, pinnedBy: undefined } // Unpin other messages in same conversation
          ) || [],
        },
      };

    case constants.UNPIN_MESSAGE_SUCCESS:
      const { conversationId: unpinConvId, messageId: unpinMsgId } = action.payload;
      return {
        ...state,
        messages: {
          ...state.messages,
          [unpinConvId]: state.messages[unpinConvId]?.map(msg =>
            msg.id === unpinMsgId
              ? { ...msg, isPinned: false, pinnedUntil: undefined, pinnedBy: undefined }
              : msg
          ) || [],
        },
      };

    case constants.ADD_REACTION_SUCCESS:
      const { conversationId: reactionConvId, messageId: reactionMsgId, emoji } = action.payload;
      return {
        ...state,
        messages: {
          ...state.messages,
          [reactionConvId]: state.messages[reactionConvId]?.map(msg => {
            if (msg.id === reactionMsgId) {
              const currentUser = 'You';
              const currentReactions = msg.reactions || {};

              // Remove any existing reaction from this user
              const reactionsWithoutUser = Object.fromEntries(
                Object.entries(currentReactions).map(([phone, reaction]: [string, any]) => {
                  if (reaction.users.includes(currentUser)) {
                    return [phone, {
                      ...reaction,
                      users: reaction.users.filter((u: string) => u !== currentUser)
                    }];
                  }
                  return [phone, reaction];
                }).filter(([phone, reaction]: [string, any]) => reaction.users.length > 0)
              );

              // Add the new reaction for this user
              const newReaction = { emoji, ts: Date.now(), users: [currentUser] };
              return {
                ...msg,
                reactions: {
                  ...reactionsWithoutUser,
                  [currentUser]: newReaction
                }
              };
            }
            return msg;
          }) || [],
        },
      };

    case constants.REMOVE_REACTION_SUCCESS:
      const { conversationId: removeConvId, messageId: removeMsgId, emoji: removeEmoji } = action.payload;
      return {
        ...state,
        messages: {
          ...state.messages,
          [removeConvId]: state.messages[removeConvId]?.map(msg => {
            if (msg.id === removeMsgId) {
              const currentUser = 'You';
              const updatedReactions = { ...msg.reactions };

              // Remove the reaction for this user
              if (updatedReactions[currentUser] && updatedReactions[currentUser].emoji === removeEmoji) {
                delete updatedReactions[currentUser];
              }

              return { ...msg, reactions: updatedReactions };
            }
            return msg;
          }) || [],
        },
      };

    case constants.SET_REPLY_TO_MESSAGE:
      return {
        ...state,
        replyingTo: action.payload,
      };

    case constants.CANCEL_REPLY:
      return {
        ...state,
        replyingTo: null,
      };

    case constants.CLEAR_MESSAGES:
      return {
        ...state,
        messages: {},
        replyingTo: null,
      };

    case constants.COPY_MESSAGE_SUCCESS:
    case constants.FORWARD_MESSAGE_SUCCESS:
      // These actions don't change state, just trigger side effects
      return state;

    default:
      return state;
  }
};

export default messageReducer;
