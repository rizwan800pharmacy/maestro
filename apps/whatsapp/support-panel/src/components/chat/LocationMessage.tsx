import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect } from 'react';
import { MapPin } from 'lucide-react';
import { MessageActions } from './MessageActions';
import { Button } from '@/components/ui/button';
import { api } from '@/services/http';
import { PinMessageDialog } from '@/components/dialogs/PinMessageDialog';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useToast } from '@/hooks/use-toast';

interface LocationMessageProps {
  message: {
    id: string;
    type: 'location';
    metadata: {
      location: {
        lat: number;
        lng: number;
        name?: string;
        addr?: string;
      };
    };
    created_at: string;
    direction: 'in' | 'out';
    wamid?: string;
    reactions?: { emoji: string; count: number; users: string[] }[];
    isPinned?: boolean;
    pin?: any[];
  };
}

export const LocationMessage = ({ message }: LocationMessageProps) => {
  const { pinMessage, messages, selectedConversation, selectedConversationData } = useChatRedux();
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
    if (showPinDialog && templates.length === 0) {
      loadTemplates();
    }
  }, [showPinDialog]);

  const loadTemplates = async () => {
    try {
      const templatesData = await api.listTemplates();
      setTemplates(Array.isArray(templatesData) ? templatesData : []);
    } catch (error) {
      console.error('Failed to load templates:', error);
      setTemplates([]);
    }
  };

  const location = message.metadata?.location;
  if (!location) {
    return null;
  }

  // Format time
  const formattedTime = new Date(message.created_at).toLocaleString('en-US', {
    hour: 'numeric',
    minute: '2-digit',
    hour12: true
  });

  // Get display text for the bubble
  const getDisplayText = () => {
    if (location.name) {
      return location.name;
    }
    if (location.addr) {
      return location.addr;
    }
    return `Location: ${location.lat.toFixed(6)}, ${location.lng.toFixed(6)}`;
  };

  // Get message content for actions
  const getMessageContent = () => {
    return `Location: ${location.lat}, ${location.lng}${location.name ? ` (${location.name})` : ''}${location.addr ? ` - ${location.addr}` : ''}`;
  };

  // Generate Google Maps Static API URL
  const getMapPreviewUrl = () => {
    const apiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY || ''; // Add this to your .env
    const size = '300x200';
    const zoom = 15;
    return `https://maps.googleapis.com/maps/api/staticmap?center=${location.lat},${location.lng}&zoom=${zoom}&size=${size}&markers=color:red%7C${location.lat},${location.lng}&key=${apiKey}`;
  };

  // Open location in Google Maps
  const openInGoogleMaps = () => {
    const url = `https://www.google.com/maps?q=${location.lat},${location.lng}`;
    window.open(url, '_blank');
  };

  return (
    <>
      <div className="flex justify-start mb-4">
        <div className="max-w-xs lg:max-w-md relative group">
          <div
            className="bg-chat-bubble-customer border border-border rounded-lg px-4 py-3 cursor-pointer hover:bg-chat-bubble-customer/80 transition-colors"
            onClick={(e) => {
              // Prevent opening if clicking on message actions or reactions
              if (e.target !== e.currentTarget && (
                (e.target as HTMLElement).closest('[data-message-actions]') ||
                (e.target as HTMLElement).closest('[data-message-reactions]')
              )) {
                return;
              }
              openInGoogleMaps();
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

            <div className="flex items-center gap-2 mb-2">
              <MapPin className="w-4 h-4 text-muted-foreground" />
              <span className="text-sm font-medium">{tr("Location")}</span>
            </div>

            {/* Map Preview */}
            <div className="relative mb-2">
              <img
                src={getMapPreviewUrl()}
                alt="Location preview"
                className="w-full h-32 object-cover rounded-lg border"
                onError={(e) => {
                  // Fallback if map fails to load
                  (e.target as HTMLElement).style.display = 'none';
                  const fallback = (e.target as HTMLElement).nextElementSibling as HTMLElement;
                  if (fallback) fallback.style.display = 'flex';
                }}
              />
              {/* Fallback */}
              <div className="w-full h-32 bg-muted/20 rounded-lg flex items-center justify-center border-2 border-dashed border-muted-foreground/20" style={{ display: 'none' }}>
                <div className="flex flex-col items-center gap-2">
                  <MapPin className="w-8 h-8 text-muted-foreground" />
                  <span className="text-xs text-muted-foreground">{tr("Map unavailable")}</span>
                </div>
              </div>
            </div>

            <div className="text-sm text-foreground">
              {getDisplayText()}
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