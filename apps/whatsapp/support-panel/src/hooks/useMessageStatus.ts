import { useEffect, useRef } from 'react';
import { useAppDispatch } from '@/redux/hooks';
import { updateMessageStatus } from '@/redux/actions/messageActions';

interface UseMessageStatusProps {
  messageId: number;
  conversationId: number;
  currentStatus: 'sending' | 'sent' | 'delivered' | 'read' | 'failed' | undefined;
  messageType: 'sent' | 'received' | 'internal' | 'system';
}

/**
 * OPTIMIZED Hook for WhatsApp-like message status progression
 * sending → sent (1 tick) → delivered (2 ticks gray) → read (2 ticks blue)
 */
export const useMessageStatus = ({
  messageId,
  conversationId,
  currentStatus,
  messageType
}: UseMessageStatusProps) => {
  const dispatch = useAppDispatch();
  const timersRef = useRef<number[]>([]);

  useEffect(() => {
    // Only handle sent messages
    if (messageType !== 'sent' || !currentStatus) return;

    // Clear any existing timers
    timersRef.current.forEach(timer => clearTimeout(timer));
    timersRef.current = [];

    const updateStatus = (newStatus: 'sent' | 'delivered' | 'read', delay: number) => {
      const timer = setTimeout(() => {
        
        dispatch(updateMessageStatus(conversationId, messageId, newStatus));
      }, delay);
      timersRef.current.push(timer);
    };

    // REALISTIC WhatsApp-like status progression
    switch (currentStatus) {
      case 'sending':
        // Progress to sent (1 tick) after 1-3 seconds
        const sentDelay = Math.random() * 2000 + 1000; // 1-3 seconds
        updateStatus('sent', sentDelay);
        
        // Progress to delivered (2 ticks gray) after 3-8 seconds total
        const deliveredDelay = Math.random() * 5000 + 3000; // 3-8 seconds
        updateStatus('delivered', sentDelay + deliveredDelay);

        // Progress to read (2 ticks blue) after 15-45 seconds total (realistic read time)
        const readDelay = Math.random() * 30000 + 15000; // 15-45 seconds
        updateStatus('read', sentDelay + deliveredDelay + readDelay);
        break;
      
      case 'sent':
        // Progress to delivered after 2-5 seconds
        const deliveredFromSent = Math.random() * 3000 + 2000; // 2-5 seconds
        updateStatus('delivered', deliveredFromSent);

        // Progress to read after 10-30 seconds more
        const readFromSent = Math.random() * 20000 + 10000; // 10-30 seconds
        updateStatus('read', deliveredFromSent + readFromSent);
        break;
      
      case 'delivered':
        // Progress to read after 5-20 seconds
        const readFromDelivered = Math.random() * 15000 + 5000; // 5-20 seconds
        updateStatus('read', readFromDelivered);
        break;
        
      // 'read' and 'failed' are final states, no further progression
    }

    // Cleanup timers on unmount or status change
    return () => {
      timersRef.current.forEach(timer => clearTimeout(timer));
      timersRef.current = [];
    };
  }, [messageId, conversationId, currentStatus, messageType, dispatch]);

  // Cleanup on unmount
  useEffect(() => {
    return () => {
      timersRef.current.forEach(timer => clearTimeout(timer));
    };
  }, []);
};
