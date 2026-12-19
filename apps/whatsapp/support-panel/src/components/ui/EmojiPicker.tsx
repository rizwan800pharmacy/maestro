import React, { useState, useRef, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Input } from '@/components/ui/input';
import { Search, X } from 'lucide-react';
import { EMOJI_CATEGORIES, getEmojisByCategory, searchEmojis, getAllEmojis, EMOJI_NAMES } from '@/utils/emojiManager';

interface EmojiPickerProps {
  onEmojiSelect: (emoji: string) => void;
  trigger: React.ReactNode;
  defaultCategory?: string;
  showCategories?: boolean;
}

export const EmojiPicker = ({
  onEmojiSelect,
  trigger,
  defaultCategory = 'smiley',
  showCategories = true
}: EmojiPickerProps) => {
  const [selectedCategory, setSelectedCategory] = useState(defaultCategory);
  const [isOpen, setIsOpen] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [recentEmojis, setRecentEmojis] = useState<string[]>([]);
  const searchInputRef = useRef<HTMLInputElement>(null);

  // Load recent emojis from localStorage
  useEffect(() => {
    const saved = localStorage.getItem('recentEmojis');
    if (saved) {
      try {
        setRecentEmojis(JSON.parse(saved));
      } catch (e) {
        // Ignore invalid data
      }
    }
  }, []);

  // Focus search input when opened
  useEffect(() => {
    if (isOpen && searchInputRef.current) {
      setTimeout(() => searchInputRef.current?.focus(), 100);
    }
  }, [isOpen]);

  const currentCategoryEmojis = searchQuery
    ? searchEmojis(searchQuery)
    : selectedCategory === 'recent'
      ? recentEmojis
      : getEmojisByCategory(selectedCategory);

  const handleEmojiClick = (emoji: string) => {
    onEmojiSelect(emoji);

    // Add to recent emojis
    setRecentEmojis(prev => {
      const filtered = prev.filter(e => e !== emoji);
      const newRecent = [emoji, ...filtered].slice(0, 24); // Keep only 24 recent emojis
      localStorage.setItem('recentEmojis', JSON.stringify(newRecent));
      return newRecent;
    });

    setIsOpen(false);
    setSearchQuery('');
  };

  const clearSearch = () => {
    setSearchQuery('');
    if (searchInputRef.current) {
      searchInputRef.current.focus();
    }
  };

  const allCategories = [
    { id: 'recent', name: 'Recent', icon: '🕒' },
    ...EMOJI_CATEGORIES
  ];

  return (
    <Popover open={isOpen} onOpenChange={setIsOpen}>
      <PopoverTrigger asChild>
        {trigger}
      </PopoverTrigger>
      <PopoverContent className="w-[95vw] max-w-[480px] p-0" align="start">
        <div className="flex flex-col h-[280px] md:h-[320px]">
          {/* Category Icons */}
          {showCategories && !searchQuery && (
            <div className="flex gap-1 p-2 md:p-3 border-b border-border justify-center overflow-x-auto">
              {allCategories.map((category) => (
                <Button
                  key={category.id}
                  variant="ghost"
                  size="sm"
                  className={`h-8 w-8 md:h-10 md:w-10 p-0 flex-shrink-0 rounded-lg transition-all ${
                    selectedCategory === category.id
                      ? 'bg-primary/10 text-primary border border-primary/20'
                      : 'hover:bg-muted/50'
                  }`}
                  onClick={() => setSelectedCategory(category.id)}
                  title={category.name}
                >
                  <span className="text-base md:text-lg">{category.icon}</span>
                </Button>
              ))}
            </div>
          )}

          {/* Search Bar */}
          <div className="p-2 md:p-3 border-b border-border/20">
            <div className="relative">
              <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <Input
                ref={searchInputRef}
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Search emojis..."
                className="pl-9 pr-9 h-9 text-sm"
              />
              {searchQuery && (
                <Button
                  variant="ghost"
                  size="sm"
                  className="absolute right-1 top-1/2 transform -translate-y-1/2 h-7 w-7 p-0"
                  onClick={clearSearch}
                >
                  <X className="w-3 h-3" />
                </Button>
              )}
            </div>
          </div>

          {/* Emojis Grid */}
          <div className="flex-1 overflow-y-auto p-3 scrollbar-hide">
            <div className="grid grid-cols-10 gap-1 max-h-[200px]">
              {currentCategoryEmojis.map((emoji, index) => (
                <Button
                  key={`${emoji}-${index}`}
                  variant="ghost"
                  size="sm"
                  className="h-9 w-9 p-0 hover:bg-muted/50 rounded-lg transition-all hover:scale-110"
                  onClick={() => handleEmojiClick(emoji)}
                  title={EMOJI_NAMES[emoji]?.[0] || emoji}
                >
                  <span className="text-xl">{emoji}</span>
                </Button>
              ))}
            </div>

            {/* Empty state for recent when no emojis */}
            {selectedCategory === 'recent' && recentEmojis.length === 0 && !searchQuery && (
              <div className="flex flex-col items-center justify-center h-32 text-center text-muted-foreground">
                <span className="text-2xl mb-2">🕒</span>
                <p className="text-sm">No recent emojis</p>
                <p className="text-xs">Recently used emojis will appear here</p>
              </div>
            )}

            {/* Empty state for search */}
            {searchQuery && currentCategoryEmojis.length === 0 && (
              <div className="flex flex-col items-center justify-center h-32 text-center text-muted-foreground">
                <Search className="w-8 h-8 mb-2" />
                <p className="text-sm">No emojis found</p>
                <p className="text-xs">Try a different search term</p>
              </div>
            )}
          </div>
        </div>
      </PopoverContent>
    </Popover>
  );
};
