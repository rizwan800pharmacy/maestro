import { tr } from '@/contexts/LanguageContext';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Separator } from '../ui/separator';
import { Reply, Forward, Copy, MoreHorizontal, Pin, PinOff, Plus } from 'lucide-react';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useToast } from '@/hooks/use-toast';
import { QUICK_REACTIONS } from '@/utils/emojiManager';
import { EmojiPicker } from '@/components/ui/EmojiPicker';

interface MessageActionsProps {
  messageId: number | string;
  messageContent: string;
  isPinned?: boolean;
  isOutgoing?: boolean;
  wamid?: string;
  onPinClick: () => void;
}

export const MessageActions = ({
  messageId,
  messageContent,
  isPinned,
  isOutgoing,
  wamid,
  onPinClick
}: MessageActionsProps) => {
  const { replyToMessage, forwardMessage, copyMessage, unpinMessage, addReaction, messages, selectedConversation } = useChatRedux();
  const { toast } = useToast();
  const [isPopoverOpen, setIsPopoverOpen] = useState(false);

  const handleReply = () => {
    // Find the message object from the messages array for the selected conversation
    const message = messages.find((m: any) => m.id?.toString() === messageId?.toString());
    if (message) {
      replyToMessage(message);
    }
  };

  const handleForward = () => {
    forwardMessage(Number(messageId));
    toast({
      title: "Message marked for forwarding",
      description: "Select a conversation to forward this message to.",
      
    });
  };

  const handleCopy = async () => {
    try {
      await navigator.clipboard.writeText(messageContent);
      toast({
        title: "Message copied",
        description: "Message has been copied to clipboard.",
        className: "bg-blue-50 text-blue-800 border-blue-200"
      });
    } catch (error) {
      toast({
        title: "Failed to copy",
        description: "Could not copy message to clipboard.",
        variant: "destructive",
      });
    }
  };

  const handleUnpin = async () => {
    try {
      const result = await unpinMessage(messageId);
      if (result?.success) {
        toast({
          title: "Message unpinned",
          description: "Message has been successfully unpinned.",
          className: "bg-yellow-50 text-yellow-800 border-yellow-200"
        });
      } else {
        toast({
          title: "Failed to unpin message",
          description: "Could not unpin the message. Please try again.",
          variant: "destructive",
        });
      }
    } catch (error) {
      toast({
        title: "Failed to unpin message",
        description: "Could not unpin the message. Please try again.",
        variant: "destructive",
      });
    }
  };

  const handleEmojiReaction = (emoji: string) => {
    addReaction(wamid, emoji);
    setIsPopoverOpen(false); // Close the popover after sending reaction
  };

  return (
    <div data-message-actions>
      <Popover open={isPopoverOpen} onOpenChange={setIsPopoverOpen}>
        <PopoverTrigger asChild>
          <Button
            variant="ghost"
            size="sm"
            className={`absolute -top-2 -right-2 h-6 w-6 p-0 opacity-80 hover:opacity-100 ${
              isOutgoing ? 'text-primary-foreground hover:bg-white/20' : 'hover:bg-muted/50'
            }`}
            onClick={(e) => {
              e.stopPropagation(); // Prevent event bubbling to parent
            }}
          >
            <MoreHorizontal className="w-3 h-3" />
          </Button>
        </PopoverTrigger>
        <PopoverContent
          className="w-auto p-2"
          align="end"
          onClick={(e) => {
            e.stopPropagation(); // Prevent event bubbling to parent
          }}
        >
          <div className="flex flex-col gap-1">
            {/* Quick Emoji Reactions */}
            <div className="flex gap-1 p-1">
              {QUICK_REACTIONS.map((emoji) => (
                <Button
                  key={emoji}
                  variant="ghost"
                  size="sm"
                  className="h-8 w-8 p-0 hover:scale-110 transition-transform"
                  onClick={(e) => {
                    e.stopPropagation(); // Prevent event bubbling
                    handleEmojiReaction(emoji);
                  }}
                >
                  {emoji}
                </Button>
              ))}

              {/* More Emojis Button */}
              <EmojiPicker
                trigger={
                  <Button
                    variant="ghost"
                    size="sm"
                    className="h-8 w-8 p-0 hover:scale-110 transition-transform border border-border/50"
                    onClick={(e) => {
                      e.stopPropagation(); // Prevent event bubbling
                    }}
                  >
                    <Plus className="w-3 h-3" />
                  </Button>
                }
                onEmojiSelect={handleEmojiReaction}
              />
            </div>

            <Separator />

            <Button
              variant="ghost"
              size="sm"
              onClick={(e) => {
                e.stopPropagation(); // Prevent event bubbling
                handleReply();
              }}
              className="h-8 px-2 justify-start"
            >
              <Reply className="w-3 h-3 mr-2" />
              {tr("Reply")}
            </Button>
            <Button
              variant="ghost"
              size="sm"
              onClick={(e) => {
                e.stopPropagation(); // Prevent event bubbling
                handleCopy();
              }}
              className="h-8 px-2 justify-start"
            >
              <Copy className="w-3 h-3 mr-2" />
              {tr("Copy")}
            </Button>
            {isPinned ? (
              <Button
                variant="ghost"
                size="sm"
                onClick={(e) => {
                  e.stopPropagation(); // Prevent event bubbling
                  handleUnpin();
                }}
                className="h-8 px-2 justify-start"
              >
                <PinOff className="w-3 h-3 mr-2" />
                {tr("Unpin Message")}
              </Button>
            ) : (
              <Button
                variant="ghost"
                size="sm"
                onClick={(e) => {
                  e.stopPropagation(); // Prevent event bubbling
                  onPinClick();
                }}
                className="h-8 px-2 justify-start"
              >
                <Pin className="w-3 h-3 mr-2" />
                {tr("Pin Message")}
              </Button>
            )}
          </div>
        </PopoverContent>
      </Popover>
    </div>
  );
};
