import { useState, useEffect, useMemo } from 'react';
import type { Message } from '@/redux/types';

interface UseMessagePaginationOptions {
  messages: Message[];
  pageSize?: number;
  enableInfiniteScroll?: boolean;
}

export const useMessagePagination = ({
  messages,
  pageSize = 50,
  enableInfiniteScroll = true
}: UseMessagePaginationOptions) => {
  const [loadedPages, setLoadedPages] = useState(1);
  const [isLoadingMore, setIsLoadingMore] = useState(false);

  // Reset pagination when messages change dramatically (new conversation)
  useEffect(() => {
    setLoadedPages(1);
  }, [messages.length < pageSize ? messages.length : Math.floor(messages.length / pageSize)]);

  // Calculate visible messages
  const visibleMessages = useMemo(() => {
    const totalToShow = loadedPages * pageSize;
    return messages.slice(-totalToShow); // Show most recent messages
  }, [messages, loadedPages, pageSize]);

  const hasMoreMessages = messages.length > visibleMessages.length;
  const totalMessages = messages.length;
  const loadedMessages = visibleMessages.length;

  // Load more messages function
  const loadMoreMessages = async () => {
    if (isLoadingMore || !hasMoreMessages) return;
    
    setIsLoadingMore(true);
    
    // Simulate loading delay for better UX
    await new Promise(resolve => setTimeout(resolve, 300));
    
    setLoadedPages(prev => prev + 1);
    setIsLoadingMore(false);
  };

  // Load all remaining messages (for scroll-to-message scenarios)
  const loadAllMessages = async () => {
    if (isLoadingMore || !hasMoreMessages) return;
    
    setIsLoadingMore(true);
    
    // Calculate how many pages needed to show all messages
    const totalPages = Math.ceil(messages.length / pageSize);
    
    // Small delay for UX
    await new Promise(resolve => setTimeout(resolve, 200));
    
    setLoadedPages(totalPages);
    setIsLoadingMore(false);
  };

  // Auto-load more when scrolled to top (for infinite scroll)
  const handleScroll = (scrollTop: number, scrollHeight: number, clientHeight: number) => {
    if (!enableInfiniteScroll) return;
    
    // If scrolled to top and there are more messages, load them
    if (scrollTop < 100 && hasMoreMessages && !isLoadingMore) {
      loadMoreMessages();
    }
  };

  return {
    visibleMessages,
    hasMoreMessages,
    isLoadingMore,
    loadMoreMessages,
    loadAllMessages,
    handleScroll,
    totalMessages,
    loadedMessages,
    progress: Math.round((loadedMessages / totalMessages) * 100)
  };
};
