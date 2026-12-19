export const SET_NOTIFICATION_COUNT = 'SET_NOTIFICATION_COUNT';
export const SET_NOTIFICATION_CONVERSATIONS = 'SET_NOTIFICATION_CONVERSATIONS';
export const MARK_CONVERSATIONS_READ = 'MARK_CONVERSATIONS_READ';

export const setNotificationCount = (count: number) => ({
  type: SET_NOTIFICATION_COUNT,
  payload: count
});

export const setNotificationConversations = (conversations: any[]) => ({
  type: SET_NOTIFICATION_CONVERSATIONS,
  payload: conversations
});

export const markConversationsRead = (conversationIds: number[]) => ({
  type: MARK_CONVERSATIONS_READ,
  payload: conversationIds
});