import { useCallback, useRef } from 'react';

interface ScrollPosition {
  scrollTop: number;
  timestamp: number;
  isAtBottom: boolean;
}

/**
 * Hook to manage scroll positions for different conversations
 * Remembers where user was in each chat and restores position when switching back
 */
export const useScrollPosition = () => {
  const scrollPositions = useRef<Map<string, ScrollPosition>>(new Map());
  const restoreTimeoutRef = useRef<ReturnType<typeof setTimeout>>();

  /**
   * Save current scroll position for a conversation
   */
  const saveScrollPosition = useCallback((conversationId: string, element: HTMLElement) => {
    if (!conversationId || !element) return;

    const scrollTop = element.scrollTop;
    const { scrollHeight, clientHeight } = element;
    const distanceFromBottom = scrollHeight - scrollTop - clientHeight;
    const isAtBottom = distanceFromBottom < 100; // Match the threshold in MessageList

    scrollPositions.current.set(conversationId, {
      scrollTop,
      timestamp: Date.now(),
      isAtBottom
    });
  }, []);

  /**
   * Restore scroll position for a conversation
   */
  const restoreScrollPosition = useCallback((
    conversationId: string, 
    element: HTMLElement,
    onRestored?: (wasAtBottom: boolean) => void
  ) => {
    if (!conversationId || !element) return;

    const savedPosition = scrollPositions.current.get(conversationId);
    
    if (savedPosition) {
      // Clear any existing timeout
      if (restoreTimeoutRef.current) {
        clearTimeout(restoreTimeoutRef.current);
      }

      // Use requestAnimationFrame for better timing
      requestAnimationFrame(() => {
        const { scrollHeight, clientHeight } = element;
        
        if (savedPosition.isAtBottom) {
          // If user was at bottom, scroll to new bottom
          element.scrollTop = scrollHeight - clientHeight;
        } else {
          // Restore exact scroll position
          element.scrollTop = savedPosition.scrollTop;
        }
        
        onRestored?.(savedPosition.isAtBottom);
      });
    } else {
      // No saved position - scroll to bottom for new conversation
      requestAnimationFrame(() => {
        const { scrollHeight, clientHeight } = element;
        element.scrollTop = scrollHeight - clientHeight;
        onRestored?.(true);
      });
    }
  }, []);

  /**
   * Check if we have a saved position for a conversation
   */
  const hasScrollPosition = useCallback((conversationId: string): boolean => {
    return scrollPositions.current.has(conversationId);
  }, []);

  /**
   * Clear scroll position for a conversation
   */
  const clearScrollPosition = useCallback((conversationId: string) => {
    scrollPositions.current.delete(conversationId);
  }, []);

  /**
   * Get scroll position info for a conversation
   */
  const getScrollPosition = useCallback((conversationId: string): ScrollPosition | undefined => {
    return scrollPositions.current.get(conversationId);
  }, []);

  /**
   * Clear all scroll positions (useful on app restart)
   */
  const clearAllPositions = useCallback(() => {
    scrollPositions.current.clear();
  }, []);

  return {
    saveScrollPosition,
    restoreScrollPosition,
    hasScrollPosition,
    clearScrollPosition,
    getScrollPosition,
    clearAllPositions
  };
};
