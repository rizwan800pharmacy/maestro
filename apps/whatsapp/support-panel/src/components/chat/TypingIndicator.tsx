import React from 'react';
import { useTypingIndicator } from '@/hooks/useTypingIndicator';

interface TypingIndicatorProps {
  conversationId: number | null;
}

export const TypingIndicator: React.FC<TypingIndicatorProps> = ({ conversationId }) => {
  const { typingText } = useTypingIndicator(conversationId);

  if (!typingText) return null;

  return (
    <div className="px-4 pb-3">
      <div className="flex items-center gap-2 text-sm text-muted-foreground">
        <div className="flex space-x-1">
          <div className="w-2 h-2 bg-primary rounded-full animate-bounce" style={{ animationDelay: '0ms' }} />
          <div className="w-2 h-2 bg-primary rounded-full animate-bounce" style={{ animationDelay: '150ms' }} />
          <div className="w-2 h-2 bg-primary rounded-full animate-bounce" style={{ animationDelay: '300ms' }} />
        </div>
        <span className="text-xs">{typingText}</span>
      </div>
    </div>
  );
};
