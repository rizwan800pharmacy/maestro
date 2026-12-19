import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Plus } from 'lucide-react';
import { useChatRedux } from '@/hooks/useChatRedux';
import { EMOJI_CATEGORIES, QUICK_REACTIONS, getEmojisByCategory } from '@/utils/emojiManager';

interface EmojiReactionsProps {
  messageId: number;
  reactions?: { emoji: string; count: number; users: string[] }[];
}

export const EmojiReactions = ({ messageId, reactions = [] }: EmojiReactionsProps) => {
  const { addReaction, removeReaction } = useChatRedux();
  const [showAllEmojis, setShowAllEmojis] = useState(false);
  const [selectedCategory, setSelectedCategory] = useState('smiley');

  const handleReactionClick = (emoji: string) => {
    const existingReaction = reactions.find(r => r.emoji === emoji);
    const currentUser = 'You'; // In real app, this would be the logged-in user

    if (existingReaction?.users.includes(currentUser)) {
      removeReaction(messageId, emoji);
    } else {
      addReaction(messageId, emoji);
    }
  };

  const currentCategoryEmojis = getEmojisByCategory(selectedCategory);

  return (
    <div className="flex items-center gap-1 mb-2">
      {reactions.map((reaction, index) => (
        <Button
          key={`${reaction.emoji}-${index}`}
          variant="outline"
          size="sm"
          className="h-7 px-2 py-1 text-xs hover:scale-105 transition-transform"
          onClick={() => handleReactionClick(reaction.emoji)}
        >
          <span className="mr-1">{reaction.emoji}</span>
          <span>{reaction.count}</span>
        </Button>
      ))}

      <Popover open={showAllEmojis} onOpenChange={setShowAllEmojis}>
        <PopoverTrigger asChild>
          <Button
            variant="ghost"
            size="sm"
            className="h-7 w-7 p-0 opacity-60 hover:opacity-100"
          >
            <Plus className="w-3 h-3" />
          </Button>
        </PopoverTrigger>
        <PopoverContent className="w-96 p-4" align="start">
          {/* Horizontal Category Tabs */}
          <div className="flex gap-1 mb-3 overflow-x-auto pb-1">
            {EMOJI_CATEGORIES.map((category) => (
              <Button
                key={category.id}
                variant={selectedCategory === category.id ? "default" : "ghost"}
                size="sm"
                className="h-8 px-2 flex-shrink-0 text-xs"
                onClick={() => setSelectedCategory(category.id)}
              >
                <span className="mr-1">{category.icon}</span>
                <span>{category.name}</span>
              </Button>
            ))}
          </div>

          {/* Emojis Grid */}
          <div className="grid grid-cols-8 gap-2 max-h-64 overflow-y-auto">
            {currentCategoryEmojis.map((emoji, index) => (
              <Button
                key={`${emoji}-${index}`}
                variant="ghost"
                size="sm"
                className="h-8 w-8 p-0 hover:scale-110 transition-transform"
                onClick={() => {
                  handleReactionClick(emoji);
                  setShowAllEmojis(false);
                }}
              >
                {emoji}
              </Button>
            ))}
          </div>
        </PopoverContent>
      </Popover>
    </div>
  );
};
