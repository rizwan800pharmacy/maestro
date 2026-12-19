import React, { useState, useEffect } from 'react';
import { MessageSquare } from 'lucide-react';
import { ContactsDialog } from '../dialogs/ContactsDialog';
import { MessageActions } from './MessageActions';
import { Button } from '@/components/ui/button';
import { api } from '@/services/http';
import { PinMessageDialog } from '@/components/dialogs/PinMessageDialog';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useToast } from '@/hooks/use-toast';

interface Contact {
  name: {
    first_name: string;
    formatted_name: string;
  };
  phones: Array<{
    phone: string;
    wa_id: string;
    type?: string;
  }>;
}

interface ContactsMessageProps {
  message: {
    id: string;
    type: 'contacts';
    metadata: any;
    created_at: string;
    direction: 'in' | 'out';
    wamid?: string;
    reactions?: { emoji: string; count: number; users: string[] }[];
    isPinned?: boolean;
    pin?: any[];
  };
}

export const ContactsMessage = ({ message }: ContactsMessageProps) => {
  const { pinMessage, messages, selectedConversation, selectedConversationData } = useChatRedux();
  const [isDialogOpen, setIsDialogOpen] = useState(false);
  const [templates, setTemplates] = useState<any[]>([]);
  const [showActions, setShowActions] = useState(false);
  const [showPinDialog, setShowPinDialog] = useState(false);

  // Utility to safely convert string|number to number
  const toNumber = (id: string | number): number => {
    if (typeof id === 'number') return id;
    const n = Number(id);
    return isNaN(n) ? Date.now() : n;
  };

  // Check if there's already a pinned message in this conversation
  const hasExistingPinnedMessage = React.useMemo(() => {
    if (!selectedConversation || !messages) return false;
    return messages.some(msg => msg.id !== message.id && msg.isPinned);
  }, [messages, selectedConversation, message.id]);

  // Get the existing pinned message details
  const existingPinnedMessage = React.useMemo(() => {
    if (!selectedConversation || !messages) return null;
    const pinnedMsg = messages.find(msg => msg.id !== message.id && msg.isPinned);
    if (pinnedMsg) {
      return {
        content: pinnedMsg.content || '',
        pinnedBy: pinnedMsg.pinnedBy || '',
        agent: pinnedMsg.agent || ''
      };
    }
    return null;
  }, [messages, selectedConversation, message.id]);

  // Load templates when dialog opens
  useEffect(() => {
    if (isDialogOpen && templates.length === 0) {
      loadTemplates();
    }
  }, [isDialogOpen]);

  const loadTemplates = async () => {
    try {
      const templatesData = await api.listTemplates();
      setTemplates(Array.isArray(templatesData) ? templatesData : []);
    } catch (error) {
      console.error('Failed to load templates:', error);
      setTemplates([]);
    }
  };

  const contacts = Array.isArray(message.metadata)
    ? message.metadata
    : (message.metadata && typeof message.metadata === 'object')
      ? ('contacts' in message.metadata)
        ? message.metadata.contacts
        : Object.keys(message.metadata)
            .filter(key => !isNaN(Number(key))) // Only numeric keys
            .map(key => message.metadata[key])
            .filter((item: any) => item && typeof item === 'object' && 'name' in item)
      : [];

  const firstContact = contacts[0];

  // Format time
  const formattedTime = new Date(message.created_at).toLocaleString('en-US', {
    hour: 'numeric',
    minute: '2-digit',
    hour12: true
  });

  // Get display text for the bubble
  const getDisplayText = () => {
    if (contacts.length === 0) return 'Shared contacts';
    if (contacts.length === 1) {
      return firstContact?.name?.formatted_name || firstContact?.name?.first_name || 'Contact';
    }
    return `${contacts.length} contacts`;
  };

  // Get message content for actions (contact names and phones)
  const getMessageContent = () => {
    if (contacts.length === 0) return 'Shared contacts';
    return contacts.map(contact =>
      `${contact.name?.formatted_name || contact.name?.first_name || 'Unknown'}: ${contact.phones?.map(p => p.phone).join(', ') || 'No phone'}`
    ).join('; ');
  };

  return (
    <>
      <div className="flex justify-start mb-4">
        <div className="max-w-xs lg:max-w-md relative group">
          <div
            className="bg-chat-bubble-customer border border-border rounded-lg px-4 py-3 cursor-pointer hover:bg-chat-bubble-customer/80 transition-colors"
            onClick={(e) => {
              // Prevent opening dialog if clicking on message actions or reactions
              if (e.target !== e.currentTarget && (
                (e.target as HTMLElement).closest('[data-message-actions]') ||
                (e.target as HTMLElement).closest('[data-message-reactions]')
              )) {
                return;
              }
              setIsDialogOpen(true);
            }}
            onMouseEnter={() => setShowActions(true)}
            onMouseLeave={() => setShowActions(false)}
          >
            {/* Message Actions */}
            {showActions && (
              <div data-message-actions>
                <MessageActions
                  messageId={message.id}
                  wamid={message.wamid}
                  messageContent={getMessageContent()}
                  isPinned={message.isPinned}
                  isOutgoing={false}
                  onPinClick={() => setShowPinDialog(true)}
                />
              </div>
            )}

            <div className="flex items-center gap-2">
              <MessageSquare className="w-4 h-4 text-muted-foreground" />
              <span className="text-sm font-medium">{getDisplayText()}</span>
            </div>
            <div className="text-xs text-muted-foreground mt-1">
              {formattedTime}
            </div>
          </div>

          {/* Reactions */}
          {message?.reactions && Object.entries(message.reactions)?.length > 0 && (
            <div className="absolute -bottom-2 -right-2 flex gap-1" data-message-reactions>
              {Object.entries(message.reactions).filter(([phone, reaction]) => reaction?.emoji?.length>1).map(([phone, reaction]) => (
                <Button
                  key={`${phone}-${reaction.emoji}`}
                  variant="outline"
                  size="sm"
                  className="h-6 px-1.5 py-0.5 text-xs bg-background border border-border shadow-sm hover:scale-105 transition-transform"
                  onClick={() => {
                    const currentUser = 'You';
                    if (reaction.users.includes(currentUser)) {
                      //removeReaction(message.id, reaction.emoji);
                    } else {
                      //addReaction(message.wamid, reaction.emoji);
                    }
                  }}
                >
                  {reaction.emoji}
                </Button>
              ))}
            </div>
          )}
        </div>
      </div>

      <ContactsDialog
        isOpen={isDialogOpen}
        onClose={() => setIsDialogOpen(false)}
        contacts={contacts}
        templates={templates}
      />

      <PinMessageDialog
        open={showPinDialog}
        onOpenChange={setShowPinDialog}
        onPin={async (duration) => {
          const result = await pinMessage((message.id), duration);
          if (!result?.success) {
            // Toast is handled in PinMessageDialog
          }
          return result;
        }}
        messageContent={getMessageContent()}
        hasExistingPinnedMessage={hasExistingPinnedMessage}
        existingPinnedMessage={existingPinnedMessage}
      />
    </>
  );
};
