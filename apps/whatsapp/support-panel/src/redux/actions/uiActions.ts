import * as constants from '../constants/uiConstants';

// Customer Card Actions
export const toggleCustomerCard = () => ({
  type: constants.TOGGLE_CUSTOMER_CARD,
});

export const setCustomerCard = (show: boolean) => ({
  type: constants.SET_CUSTOMER_CARD,
  payload: show,
});

export const hideCustomerCard = () => ({
  type: constants.HIDE_CUSTOMER_CARD,
});

export const setMessageSearchQuery = (query: string) => ({
  type: constants.SET_MESSAGE_SEARCH_QUERY,
  payload: query,
});

// Dialog/Modal Actions
export const openNewChatDialog = () => ({
  type: constants.OPEN_NEW_CHAT_DIALOG,
});

export const closeNewChatDialog = () => ({
  type: constants.CLOSE_NEW_CHAT_DIALOG,
});

export const openAssignDialog = (conversationId: number) => ({
  type: constants.OPEN_ASSIGN_DIALOG,
  payload: conversationId,
});

export const closeAssignDialog = () => ({
  type: constants.CLOSE_ASSIGN_DIALOG,
});

export const openTransferDialog = (conversationId: number) => ({
  type: constants.OPEN_TRANSFER_DIALOG,
  payload: conversationId,
});

export const closeTransferDialog = () => ({
  type: constants.CLOSE_TRANSFER_DIALOG,
});

export const openResolveDialog = (conversationId: number) => ({
  type: constants.OPEN_RESOLVE_DIALOG,
  payload: conversationId,
});

export const closeResolveDialog = () => ({
  type: constants.CLOSE_RESOLVE_DIALOG,
});

export const openTagManagerDialog = (conversationId: number) => ({
  type: constants.OPEN_TAG_MANAGER_DIALOG,
  payload: conversationId,
});

export const closeTagManagerDialog = () => ({
  type: constants.CLOSE_TAG_MANAGER_DIALOG,
});

export const openPinConversationDialog = (conversationId: number) => ({
  type: constants.OPEN_PIN_CONVERSATION_DIALOG,
  payload: conversationId,
});

export const closePinConversationDialog = () => ({
  type: constants.CLOSE_PIN_CONVERSATION_DIALOG,
});

export const openPinMessageDialog = (conversationId: number, messageId: number) => ({
  type: constants.OPEN_PIN_MESSAGE_DIALOG,
  payload: { conversationId, messageId },
});

export const closePinMessageDialog = () => ({
  type: constants.CLOSE_PIN_MESSAGE_DIALOG,
});

// Sidebar Actions
export const toggleLeftSidebar = () => ({
  type: constants.TOGGLE_LEFT_SIDEBAR,
});

export const setLeftSidebar = (isOpen: boolean) => ({
  type: constants.SET_LEFT_SIDEBAR,
  payload: isOpen,
});

export const toggleRightSidebar = () => ({
  type: constants.TOGGLE_RIGHT_SIDEBAR,
});

export const setRightSidebar = (isOpen: boolean) => ({
  type: constants.SET_RIGHT_SIDEBAR,
  payload: isOpen,
});

// Loading State Actions
export const setLoadingState = (key: string, isLoading: boolean) => ({
  type: constants.SET_LOADING_STATE,
  payload: { key, isLoading },
});

export const clearLoadingState = (key: string) => ({
  type: constants.CLEAR_LOADING_STATE,
  payload: key,
});

// Notification/Toast Actions
export const showNotification = (message: string, type: 'success' | 'error' | 'warning' | 'info' = 'info', duration: number = 5000) => ({
  type: constants.SHOW_NOTIFICATION,
  payload: { id: Date.now(), message, type, duration },
});

export const hideNotification = (id: number) => ({
  type: constants.HIDE_NOTIFICATION,
  payload: id,
});

export const clearAllNotifications = () => ({
  type: constants.CLEAR_ALL_NOTIFICATIONS,
});

// Theme Actions
export const setTheme = (theme: 'light' | 'dark' | 'system') => ({
  type: constants.SET_THEME,
  payload: theme,
});

export const toggleTheme = () => ({
  type: constants.TOGGLE_THEME,
});

// View Mode Actions
export const setViewMode = (mode: 'comfortable' | 'compact' | 'cozy') => ({
  type: constants.SET_VIEW_MODE,
  payload: mode,
});

export const toggleCompactMode = () => ({
  type: constants.TOGGLE_COMPACT_MODE,
});

// Error Actions
export const setError = (key: string, error: string) => ({
  type: constants.SET_ERROR,
  payload: { key, error },
});

export const clearError = (key: string) => ({
  type: constants.CLEAR_ERROR,
  payload: key,
});

export const clearAllErrors = () => ({
  type: constants.CLEAR_ALL_ERRORS,
});
