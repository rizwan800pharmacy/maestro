import { TypedUseSelectorHook, useDispatch, useSelector } from 'react-redux';
import { createSelector } from 'reselect';
import type { RootState } from './reducers';
import type { AppDispatch } from './store';

// Use throughout your app instead of plain `useDispatch` and `useSelector`
export const useAppDispatch = () => useDispatch<AppDispatch>();
export const useAppSelector: TypedUseSelectorHook<RootState> = useSelector;

// Memoized selectors for performance optimization
export const selectConversations = (state: RootState) => state.conversations.conversations;
export const selectConversationLoading = (state: RootState) => state.conversations.loading;
export const selectDepartments = (state: RootState) => state.departments.departments;

// Simple memoized selectors for basic state access
export const selectConversationState = (state: RootState) => state.conversations;
export const selectFilterState = (state: RootState) => state.filters;

// Advanced memoized selectors using createSelector
export const selectFilteredConversations = createSelector(
  [selectConversations, selectFilterState, selectDepartments, selectConversationState],
  (conversations, filters, departments, conversationState) => {
    // Reuse existing filtering logic from ConversationList
    const { activeFilter, activeTypes, activeTags, searchQuery } = filters;
    const user = conversationState.selectedConversationData?.assigned_to;

    // Early returns for common cases
    if (conversations.length === 0) return [];
    if (!activeFilter && !searchQuery && activeTypes.length === 0 && activeTags.length === 0) {
      return conversations.filter(conv => {
        const deptSlug = conv.department_id ?
          departments.find(d => d.id === conv.department_id)?.slug || 'general' :
          conv.type?.toLowerCase().replace(/\s+/g, '_') || 'general';
        return getVisibleDepartments(user, departments).includes(deptSlug);
      });
    }

    // Pre-compute department lookup map once
    const departmentMap = new Map(departments.map(dept => [dept.id, dept.slug]));

    // Pre-compute filter conditions for better performance
    const hasSearch = !!searchQuery?.trim();
    const hasDeptFilter = activeFilter !== 'awaiting-dept' && activeTypes.length > 0 && activeTypes[0] !== 'all';
    const hasTagFilter = activeTags.length > 0;

    return conversations.filter(conversation => {
      // Fast search check (early return for performance)
      if (hasSearch) {
        const score = searchScore(conversation, searchQuery);
        if (score === 0) return false;
      }

      // Department visibility check (always applied)
      const conversationDepartmentSlug = conversation.department_id && departmentMap.has(conversation.department_id) ?
        departmentMap.get(conversation.department_id)! :
        conversation.type?.toLowerCase().replace(/\s+/g, '_') || 'general';

      if (!getVisibleDepartments(user, departments).includes(conversationDepartmentSlug)) {
        return false;
      }

      // Department filter
      if (hasDeptFilter && !activeTypes.includes(conversationDepartmentSlug)) {
        return false;
      }

      // Tag filter
      if (hasTagFilter && !activeTags.some(tag => conversation.tags.includes(tag))) {
        return false;
      }

      // Status filters with early returns
      switch (activeFilter) {
        case 'mine':
          if (conversation.status === 'resolve' || conversation.status === 'resolved') return false;
          return conversation.assigned_to === user;
        case 'awaiting':
          return conversation.status === 'awaiting';
        case 'on-hold':
          return conversation.status === 'onhold';
        case 'resolved':
          return conversation.status === 'resolve' || conversation.status === 'resolved';
        case 'awaiting-dept':
          return conversation.department_id === null;
        case 'all':
        default:
          return conversation.status !== 'resolve' && conversation.status !== 'resolved' && conversation.department_id !== null;
      }
    }).sort((a, b) => {
      // Only sort by search relevance if actually searching
      return hasSearch ? searchScore(b, searchQuery) - searchScore(a, searchQuery) : 0;
    });
  }
);

// Helper functions for selectors
function getVisibleDepartments(user: any, departments: any[]) {
  if (!user) return [];

  // Admin can see all departments
  if (user.is_admin) {
    return [...departments.map(dept => dept.slug), 'general'];
  }

  // Insurance users can only see their own department
  if (user.department_id) {
    const userDepartment = departments.find(dept => dept.id === user.department_id);
    if (userDepartment?.slug === 'insurance') {
      return ['insurance', 'general'];
    }
  }

  // Other departments can see all except insurance
  return [...departments.filter(dept => dept.slug !== 'insurance').map(dept => dept.slug), 'general'];
}

function searchScore(conversation: any, query: string): number {
  if (!query) return 1;

  const lowerQuery = query.toLowerCase();
  let score = 0;

  // Name match (highest priority)
  if (conversation.customerName.toLowerCase().includes(lowerQuery)) {
    score += conversation.customerName.toLowerCase().startsWith(lowerQuery) ? 10 : 5;
  }

  // Message content match
  if (conversation.lastMessage.toLowerCase().includes(lowerQuery)) {
    score += 3;
  }

  // Phone number match
  if (conversation.phone && conversation.phone.includes(query)) {
    score += 8;
  }

  // Tag match
  if (conversation.tags.some((tag: string) => tag.toLowerCase().includes(lowerQuery))) {
    score += 4;
  }

  return score;
}
