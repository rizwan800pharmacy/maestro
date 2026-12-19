import { SET_NOTIFICATION_COUNT, SET_NOTIFICATION_CONVERSATIONS, MARK_CONVERSATIONS_READ } from '../actions/notificationActions';

interface NotificationState {
  count: number;
  conversations: any[];
}

const initialState: NotificationState = {
  count: 0,
  conversations: []
};

export const notificationReducer = (state = initialState, action: any): NotificationState => {
  switch (action.type) {
    case SET_NOTIFICATION_COUNT:
      return { ...state, count: action.payload };
    case SET_NOTIFICATION_CONVERSATIONS:
      return { ...state, conversations: action.payload };
    case MARK_CONVERSATIONS_READ:
      return {
        ...state,
        conversations: state.conversations.filter(
          conv => !action.payload.includes(conv.conversation_id)
        )
      };
    default:
      return state;
  }
};