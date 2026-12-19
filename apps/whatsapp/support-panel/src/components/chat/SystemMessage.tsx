import React from 'react';
import { Clock, UserCheck, ArrowRightLeft, Pause } from 'lucide-react';

interface SystemMessageProps {
  message: {
    id: number;
    type: 'system';
    content: string;
    timestamp: string;
    created_at?: string;
    action?: 'assigned' | 'transferred' | 'resolved' | 'initiated' | 'onhold';
  };
}

export const SystemMessage = ({ message }: SystemMessageProps) => {
  const getIcon = () => {
    if (message.action === 'assigned') return <UserCheck className="w-3 h-3" />;
    if (message.action === 'transferred') return <ArrowRightLeft className="w-3 h-3" />;
    if (message.action === 'initiated') return <UserCheck className="w-3 h-3" />;
    if (message.action === 'resolved') return <Clock className="w-3 h-3" />;
    if (message.action === 'onhold') return <Pause className="w-3 h-3" />;

    return <Clock className="w-3 h-3" />;
  };

  const dateStr = message.created_at || message.timestamp;
  const formattedTime = dateStr ? new Date(dateStr).toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true
  }) : '';

  return (
    <div className="flex justify-center">
      <div className="max-w-md">
        <div className="bg-chat-bubble-system border border-border rounded-lg px-3 py-2 text-center">
          <div className="flex items-center justify-center gap-2 text-xs text-muted-foreground">
            {getIcon()}
            <span>{message.content}</span>
            <span className="text-muted-foreground">• {formattedTime}</span>
          </div>
        </div>
      </div>
    </div>
  );
};
