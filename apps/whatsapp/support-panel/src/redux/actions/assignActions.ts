import { Dispatch } from 'redux';
import { api } from '@/services/http';
import { Conversation } from '../types';
import { canSendMessage } from '@/utils/messageRules';

export const assignConversationRequest = () => ({
  type: 'ASSIGN_CONVERSATION_REQUEST',
});

export const assignConversationSuccess = (conversation: Conversation) => ({
  type: 'ASSIGN_CONVERSATION_SUCCESS',
  payload: conversation,
});

export const assignConversationFail = (error: string) => ({
  type: 'ASSIGN_CONVERSATION_FAIL',
  payload: error,
});

export const assignConversation = (conversationId, { user_id, department_id, notes }) => {
  return async (dispatch: Dispatch, getState: any) => {
    dispatch(assignConversationRequest());

    try {
      // Always check customer's last message for logging/monitoring purposes
      const { messages } = getState();
      const conversationMessages = messages.messages[conversationId] || [];
      const isLocked = !canSendMessage(conversationMessages);

      // Proceed with assignment regardless of locked status
      const response = await api.assignConversation(conversationId, { user_id, department_id, notes });
      dispatch(assignConversationSuccess(response));
      return response;
    } catch (error) {
      dispatch(assignConversationFail(error.message || 'Assignment failed'));
      throw error;
    }
  };
};
