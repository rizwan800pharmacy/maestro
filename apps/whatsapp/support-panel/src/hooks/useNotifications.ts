import { useEffect, useRef, useCallback } from 'react';
import { useDispatch } from 'react-redux';
import { setNotificationCount, setNotificationConversations, markConversationsRead } from '../redux/actions/notificationActions';
import { api } from '../services/http';
import { useAuth } from '../contexts/AuthContext';
import { PollingManager } from '../utils/pollingManager';

interface NotificationData {
  count: number;
  conversations: Array<{
    conversation_id: number;
    contact_name: string;
    contact_phone: string;
  }>;
  marked_as_read_count: number;
}

export const useNotifications = () => {
  const dispatch = useDispatch();
  const { user, logout } = useAuth();
  const notifiedConversations = useRef<Set<number>>(new Set());
  const pollingManager = useRef<PollingManager | null>(null);
  const isPolling = useRef(false);
  const notificationSound = useRef<HTMLAudioElement | null>(null);
  const audioUnlocked = useRef(false);

  // Initialize sound - MP3 format is recommended for broad browser support
  useEffect(() => {
    notificationSound.current = new Audio(import.meta.env.BASE_URL + 'notification.mp3');
    notificationSound.current.volume = 0.3;
    return () => {
      if (notificationSound.current) {
        notificationSound.current.pause();
        notificationSound.current = null;
      }
    };
  }, []);

  // Unlock audio context on first user interaction
  const unlockAudio = useCallback(async () => {
    if (audioUnlocked.current) return;

    try {
      // Create a silent audio context to unlock Web Audio API
      const audioContext = new (window.AudioContext || (window as any).webkitAudioContext)();
      const buffer = audioContext.createBuffer(1, 1, 22050);
      const source = audioContext.createBufferSource();
      source.buffer = buffer;
      source.connect(audioContext.destination);
      source.start();

      // Also try to play the notification sound briefly
      if (notificationSound.current) {
        await notificationSound.current.play();
        notificationSound.current.pause();
        notificationSound.current.currentTime = 0;
      }

      audioUnlocked.current = true;
    } catch (error) {
      console.warn('Audio unlock failed:', error);
    }
  }, []);

  const playNotificationSound = useCallback(async () => {
    if (!audioUnlocked.current) {
      await unlockAudio();
    }

    if (notificationSound.current && audioUnlocked.current) {
      notificationSound.current.currentTime = 0;
      try {
        await notificationSound.current.play();
      } catch (error) {
        console.error('Failed to play notification sound:', error);
      }
    }
  }, [unlockAudio]);

  const pollNotifications = useCallback(async (): Promise<boolean> => {
    if (isPolling.current || !user) return false; // Don't poll if not authenticated
    isPolling.current = true;

    try {
      // Send the conversation IDs that were previously notified
      const notifiedIds = Array.from(notifiedConversations.current);

      const data = await api.pollNotifications(notifiedIds);

      if (data.success) {
        const { count, conversations, marked_as_read_count } = data.data;

        // Play sound if new notifications arrived (count > 0)
        if (count > 0) {
          playNotificationSound();
        }

        dispatch(setNotificationCount(count));
        dispatch(setNotificationConversations(conversations));

        // Clear the notified conversations set and add the new ones from response
        notifiedConversations.current.clear();
        conversations.forEach((conv: any) => {
          notifiedConversations.current.add(conv.conversation_id);
        });

        // Mark conversations as read if any were marked in backend
        if (marked_as_read_count > 0) {
          dispatch(markConversationsRead(notifiedIds));
        }

        return true; // Success
      }
      return false; // No success flag in response
    } catch (error) {
      const status = (error as any)?.response?.status;

      // Notifications are non-critical. Avoid noisy loops for auth/permission failures.
      if (status === 401) {
        stopPolling();
        await logout();
      } else if (status === 403 || status === 419) {
        stopPolling();
      } else {
        console.error('Notification poll error:', error);
      }

      // On error, keep the notified conversations for next poll
      return false; // Failure
    } finally {
      isPolling.current = false;
    }
  }, [dispatch, playNotificationSound, user, logout]);

  const markAsViewed = useCallback((conversationId: number) => {
    notifiedConversations.current.add(conversationId);
  }, []);

  const startPolling = useCallback(() => {
    if (pollingManager.current || !user) return; // Don't start polling if not authenticated
    
    pollingManager.current = new PollingManager(pollNotifications, {
      baseInterval: 2000, // 2 seconds
      maxInterval: 30000, // Max 30 seconds backoff
      maxConsecutiveFailures: 10, // Stop after 10 consecutive failures
      backoffMultiplier: 1.5 // Gradual backoff
    });

    pollingManager.current.start();
  }, [pollNotifications, user]);

  const stopPolling = useCallback(() => {
    if (pollingManager.current) {
      pollingManager.current.stop();
      pollingManager.current = null;
    }
  }, []);

  useEffect(() => {
    if (user) {
      startPolling();
    } else {
      stopPolling();
    }
    return () => stopPolling();
  }, [startPolling, stopPolling, user]);

  return {
    markAsViewed,
    startPolling,
    stopPolling,
    unlockAudio
  };
};
