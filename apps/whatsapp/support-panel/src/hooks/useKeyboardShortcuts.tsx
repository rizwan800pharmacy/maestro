import { useEffect, useCallback } from 'react';
import { useDispatch } from 'react-redux';
import { setSelectedConversation } from '@/redux/actions/conversationActions';
import { useToast } from '@/hooks/use-toast';

interface KeyboardShortcut {
  key: string;
  ctrl?: boolean;
  shift?: boolean;
  alt?: boolean;
  action: () => void;
  description: string;
}

export const useKeyboardShortcuts = (shortcuts: KeyboardShortcut[]) => {
  const handleKeyPress = useCallback((event: KeyboardEvent) => {
    const matchingShortcut = shortcuts.find(shortcut => {
      const keyMatch = event.key.toLowerCase() === shortcut.key.toLowerCase();
      const ctrlMatch = shortcut.ctrl ? event.ctrlKey || event.metaKey : !event.ctrlKey && !event.metaKey;
      const shiftMatch = shortcut.shift ? event.shiftKey : !event.shiftKey;
      const altMatch = shortcut.alt ? event.altKey : !event.altKey;
      
      return keyMatch && ctrlMatch && shiftMatch && altMatch;
    });

    if (matchingShortcut) {
      event.preventDefault();
      matchingShortcut.action();
    }
  }, [shortcuts]);

  useEffect(() => {
    document.addEventListener('keydown', handleKeyPress);
    return () => document.removeEventListener('keydown', handleKeyPress);
  }, [handleKeyPress]);
};

// Common shortcuts for the chat application
export const useChatShortcuts = (callbacks: {
  onNewChat: () => void;
  onToggleTheme: () => void;
  onFocusSearch: () => void;
  onEscape: () => void;
}) => {
  const dispatch = useDispatch();

  const shortcuts: KeyboardShortcut[] = [
    {
      key: 'n',
      ctrl: true,
      action: callbacks.onNewChat,
      description: 'New Conversation'
    },
    {
      key: 'k',
      ctrl: true,
      action: callbacks.onFocusSearch,
      description: 'Focus Search'
    },
    {
      key: 'Escape',
      action: () => {
        // Clear selected conversation when ESC is pressed
        dispatch(setSelectedConversation(null));
        callbacks.onEscape();
      },
      description: 'Close dialogs/Clear selection'
    }
  ];

  useKeyboardShortcuts(shortcuts);
};

// Hook to use chat shortcuts in components
export const useChatShortcutsHook = (callbacks: {
  onNewChat: () => void;
  onToggleTheme: () => void;
  onFocusSearch: () => void;
  onEscape: () => void;
}) => {
  return useChatShortcuts(callbacks);
};
