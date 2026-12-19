import { useState, useEffect, useCallback, useMemo } from 'react';
import { useAppSelector, useAppDispatch } from '@/redux/hooks';
import { startTyping, stopTyping, clearTypingIndicator } from '@/redux/actions/agentActions';

interface TypingUser {
  id: string;
  name: string;
  timestamp: number;
}

export const useTypingIndicator = (conversationId: number | null) => {
  const dispatch = useAppDispatch();
  
  // Get all typing users from Redux store
  const allTypingUsers = useAppSelector(state => state.agents.typingUsers);
  
  // Memoize filtered typing users to prevent unnecessary re-renders
  const reduxTypingUsers = useMemo(() => 
    conversationId 
      ? allTypingUsers.filter(typing => typing.conversationId === conversationId)
      : [],
    [allTypingUsers, conversationId]
  );

  // Local state for user's own typing indicator
  const [isTyping, setIsTyping] = useState(false);

  // Clean up old typing indicators
  useEffect(() => {
    const interval = setInterval(() => {
      const now = Date.now();
      reduxTypingUsers.forEach(user => {
        if (now - user.timestamp > 3000) {
          dispatch(clearTypingIndicator(user.id, conversationId || 0));
        }
      });
    }, 1000);

    return () => clearInterval(interval);
  }, [reduxTypingUsers, dispatch, conversationId]);

  const startTypingIndicator = useCallback((userId: string, userName: string) => {
    if (conversationId) {
      dispatch(startTyping(userId, conversationId));
    }
  }, [dispatch, conversationId]);

  const stopTypingIndicator = useCallback((userId: string) => {
    if (conversationId) {
      dispatch(stopTyping(userId, conversationId));
    }
  }, [dispatch, conversationId]);

  const setUserTyping = useCallback((typing: boolean) => {
    setIsTyping(typing);
    
    if (typing && conversationId) {
      // Show local typing indicator
      startTypingIndicator('current-user', 'You');
      
      // Auto-stop typing after 3 seconds
      setTimeout(() => {
        stopTypingIndicator('current-user');
        setIsTyping(false);
      }, 3000);
      
      // Note: In a real implementation with REST API, you could:
      // - Send typing status to backend via API call
      // - Other users would see typing status on next poll
      // - For now, this is just local indication
    }
  }, [startTypingIndicator, stopTypingIndicator, conversationId]);

  const typingText = useMemo(() => {
    if (reduxTypingUsers.length === 0) return '';
    if (reduxTypingUsers.length === 1) return `${reduxTypingUsers[0].name} is typing...`;
    if (reduxTypingUsers.length === 2) return `${reduxTypingUsers[0].name} and ${reduxTypingUsers[1].name} are typing...`;
    return `${reduxTypingUsers[0].name} and ${reduxTypingUsers.length - 1} others are typing...`;
  }, [reduxTypingUsers]);

  return {
    typingUsers: reduxTypingUsers,
    typingText,
    isTyping,
    startTyping: startTypingIndicator,
    stopTyping: stopTypingIndicator,
    setUserTyping,
  };
};