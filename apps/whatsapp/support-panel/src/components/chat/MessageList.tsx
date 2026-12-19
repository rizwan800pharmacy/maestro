import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useRef, useState, useLayoutEffect, useCallback, useMemo } from 'react';
import { MessageBubble } from './MessageBubble';
import { SystemMessage } from './SystemMessage';
import { ContactsMessage } from './ContactsMessage';
import { LocationMessage } from './LocationMessage';
import { TypingIndicator } from './TypingIndicator';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useMessagePagination } from '@/hooks/useMessagePagination';
import { useScrollPosition } from '@/hooks/useScrollPosition';
import { markRead } from '@/redux/actions/conversationActions';
import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { Loader2 } from 'lucide-react';
import { api } from '@/services/http';

// Debounce utility for performance optimization
const debounce = (func: Function, wait: number) => {
  let timeout: number;
  return (...args: any[]) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => func.apply(null, args), wait) as any;
  };
};

export const MessageList = () => {
  const { messages, messageSearchQuery, selectedConversation } = useChatRedux();
  const dispatch = useAppDispatch();
  const { selectedConversationData } = useAppSelector(state => state.conversations);
  const scrollContainerRef = useRef<HTMLDivElement>(null);
  const messagesEndRef = useRef<HTMLDivElement>(null);
  const isUserScrollingRef = useRef(false);
  const userScrolledAwayRef = useRef(false);
  const userInteractingRef = useRef(false);
  const scrollTimeoutRef = useRef<number>();
  const lastMessageCountRef = useRef(0);
  const lastScrollTopRef = useRef(0);
  const previousConversationRef = useRef<string | null>(null);
  const isRestoringPositionRef = useRef(false);
  const [isAtBottom, setIsAtBottom] = useState(true);
  const [agents, setAgents] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [isLoadingFullHistory, setIsLoadingFullHistory] = useState(false);
  const [isInitialLoad, setIsInitialLoad] = useState(false); // Loading state for first open

  // Use scroll position management
  const { 
    saveScrollPosition, 
    restoreScrollPosition, 
    hasScrollPosition,
    getScrollPosition 
  } = useScrollPosition();

  // Use pagination for better performance with large conversations
  const {
    visibleMessages,
    hasMoreMessages,
    isLoadingMore,
    handleScroll: handlePaginationScroll,
    loadAllMessages,
    totalMessages,
    loadedMessages
  } = useMessagePagination({
    messages,
    pageSize: 9999, // Load all messages by default for better UX
    enableInfiniteScroll: false // Disable infinite scroll, show everything
  });

  // Check if user is near bottom of scroll
  const checkIfAtBottom = useCallback(() => {
    const container = scrollContainerRef.current;
    if (!container) return false;

    const { scrollTop, scrollHeight, clientHeight } = container;
    const distanceFromBottom = scrollHeight - scrollTop - clientHeight;
    return distanceFromBottom < 100; // 100px threshold - user is considered at bottom
  }, []);

  // Smooth scroll to bottom
  const scrollToBottom = useCallback((smooth = true) => {
    messagesEndRef.current?.scrollIntoView({
      behavior: smooth ? 'smooth' : 'auto',
      block: 'end'
    });
  }, []);

  // Handle scroll to reply - loads all messages if target not found
  const handleScrollToReply = useCallback(async (messageId: number | string) => {
    // First, check if message is already in DOM
    let messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
    
    if (!messageElement && hasMoreMessages) {
      // Message not loaded yet - load all messages first
      console.log(`Message ${messageId} not loaded. Loading all messages...`);
      setIsLoadingFullHistory(true);
      
      try {
        await loadAllMessages();
        
        // Wait for DOM to update
        await new Promise(resolve => setTimeout(resolve, 300));
        
        // Try finding the element again
        messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
      } finally {
        setIsLoadingFullHistory(false);
      }
    }
    
    if (messageElement) {
      // Scroll to the message
      messageElement.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
      });

      // Add highlight effect
      messageElement.classList.add('message-highlight');
      setTimeout(() => {
        messageElement?.classList.remove('message-highlight');
      }, 3000);
    } else {
      console.warn(`Message ${messageId} not found even after loading all messages`);
    }
  }, [hasMoreMessages, loadAllMessages]);

  // Optimized scroll handler with debouncing
  const handleScroll = useCallback(() => {
    const container = scrollContainerRef.current;
    if (!container || isRestoringPositionRef.current || !selectedConversation) return;

    const { scrollTop } = container;
    const wasUserInitiated = Math.abs(scrollTop - lastScrollTopRef.current) > 5;

    // Clear existing timeout
    if (scrollTimeoutRef.current) {
      clearTimeout(scrollTimeoutRef.current);
    }

    // Mark as user scrolling only if it's a significant scroll change
    if (wasUserInitiated) {
      isUserScrollingRef.current = true;

      // Check if at bottom
      const atBottom = checkIfAtBottom();
      
      // If user scrolled up away from bottom, mark as "scrolled away"
      if (!atBottom) {
        userScrolledAwayRef.current = true;
      } else {
        // User is back at bottom
        userScrolledAwayRef.current = false;

        // Mark conversation as read when user scrolls to bottom with unread messages
        if (selectedConversation && selectedConversationData && selectedConversationData.unreadCount > 0) {
          dispatch(markRead(selectedConversation) as any);
        }
      }
    }

    // Update scroll position tracking
    lastScrollTopRef.current = scrollTop;

    // Check if at bottom
    const atBottom = checkIfAtBottom();
    setIsAtBottom(atBottom);

    // Debounced operations for performance
    const debouncedOperations = debounce(() => {
      if (container && selectedConversation) {
        // Save scroll position for current conversation (debounced)
        saveScrollPosition(selectedConversation?.toString() || '', container);

        // Handle infinite scroll for loading more messages
        const { scrollHeight, clientHeight } = container;
        handlePaginationScroll(scrollTop, scrollHeight, clientHeight);
      }
    }, 100);

    debouncedOperations();

    // Reset user scrolling flag after scroll ends
    scrollTimeoutRef.current = setTimeout(() => {
      isUserScrollingRef.current = false;
    }, 200);
  }, [selectedConversation, selectedConversationData, dispatch, saveScrollPosition, handlePaginationScroll, checkIfAtBottom]);

  // Optimized filter messages based on message search query
  const { regularMessages, pinnedMessage } = useMemo(() => {
    let messages = visibleMessages;
    if (messageSearchQuery?.trim()) {
      const query = messageSearchQuery.toLowerCase();
      messages = visibleMessages.filter(message =>
        message.content?.toLowerCase().includes(query) ||
        (message.agent && message.agent.toLowerCase().includes(query))
      );
    }

    // Check for pinned messages using the pin array instead of isPinned boolean
    const pinned = messages.find(msg => {
      const hasPin = msg.pin && msg.pin.length > 0;
      if (hasPin) {
        
      }
      return hasPin;
    });
    const regular = messages.filter(msg => {
      const isNotPinned = !msg.pin || msg.pin.length === 0;
      return isNotPinned;
    });

    

    return { regularMessages: regular, pinnedMessage: pinned };
  }, [visibleMessages, messageSearchQuery]);

  // Handle new messages - only scroll if user sent message OR user is currently at bottom
  useEffect(() => {
    const totalMessages = regularMessages.length + (pinnedMessage ? 1 : 0);
    const hasNewMessages = totalMessages > lastMessageCountRef.current;
    lastMessageCountRef.current = totalMessages;

    if (hasNewMessages && selectedConversation && !isRestoringPositionRef.current) {
      // Small delay to ensure DOM is updated
      setTimeout(() => {
        // Check if the last message is from the current user (sent message)
        const lastMessage = regularMessages[regularMessages.length - 1];
        const isOwnMessage = lastMessage?.type === 'sent' || lastMessage?.type === 'internal';

        // Only auto-scroll if:
        // 1. This is user's own message (always scroll for own messages)
        // 2. OR user is currently at bottom (within 100px)
        // Never auto-scroll if user has scrolled up to read old messages
        const shouldAutoScroll = isOwnMessage || (isAtBottom && !userScrolledAwayRef.current);

        if (shouldAutoScroll) {
          scrollToBottom(false); // Use instant scroll for smoother experience
          setIsAtBottom(true);
          userScrolledAwayRef.current = false;
        }
      }, 50);
    }

    loadAgents();
    loadDepartments();

  }, [regularMessages.length, pinnedMessage, selectedConversation, isAtBottom]);

  // Handle conversation changes - save previous position and restore new one
  useLayoutEffect(() => {
    const container = scrollContainerRef.current;
    if (!container) return;

    // If we're switching conversations
    if (selectedConversation && selectedConversation.toString() !== previousConversationRef.current) {
      // Save scroll position for previous conversation (if any)
      if (previousConversationRef.current) {
        saveScrollPosition(previousConversationRef.current, container);
      }

      // Update previous conversation reference
      previousConversationRef.current = selectedConversation.toString();

      // Reset scroll state for new conversation
      isUserScrollingRef.current = false;
      userScrolledAwayRef.current = false;
      lastScrollTopRef.current = 0;

      // Check if we have a saved position for this conversation
      const hasSavedPosition = hasScrollPosition(selectedConversation?.toString() || '');
      
      isRestoringPositionRef.current = true;

      if (hasSavedPosition) {
        // Returning to a previously viewed conversation - restore position immediately
        requestAnimationFrame(() => {
          restoreScrollPosition(selectedConversation?.toString() || '', container, (wasAtBottom) => {
            setIsAtBottom(wasAtBottom);
            userScrolledAwayRef.current = !wasAtBottom;
            isRestoringPositionRef.current = false;
          });
        });
      } else {
        // First time opening - show loading state briefly, then render at bottom
        setIsInitialLoad(true);
        
        // Pre-position scroll before messages render (prevents flash of old messages)
        container.scrollTop = container.scrollHeight;
        
        // Allow time for messages to load and render
        requestAnimationFrame(() => {
          requestAnimationFrame(() => {
            if (container) {
              // Position at bottom after render
              container.scrollTop = container.scrollHeight;
              setIsAtBottom(true);
              userScrolledAwayRef.current = false;
              isRestoringPositionRef.current = false;
              
              // Hide loading state after positioning complete
              setTimeout(() => setIsInitialLoad(false), 100);
            }
          });
        });
      }
    }

    loadAgents();
    loadDepartments();

  }, [selectedConversation, saveScrollPosition, restoreScrollPosition, hasScrollPosition]);


  const loadAgents = async () => { 
    const agentsResponse = await api.listAllAgents();
    const agentsData = agentsResponse?.data || agentsResponse || [];
    setAgents(Array.isArray(agentsData) ? agentsData : []);
  }

  const loadDepartments = async () => {
    const agentsResponse = await api.listDepartments();
    const agentsData = agentsResponse?.data || agentsResponse || [];
    setDepartments(Array.isArray(agentsData) ? agentsData : []);    
  }
  // Initial scroll check
  useLayoutEffect(() => {
    setIsAtBottom(checkIfAtBottom());
  }, [regularMessages, pinnedMessage]);

  return (
    <div className="flex-1 flex flex-col h-full bg-background/50">
      {/* Search Results Info */}
      {messageSearchQuery?.trim() && (
        <div className="text-sm text-muted-foreground text-center py-2 px-4 border-b border-border bg-background/80 backdrop-blur-sm">
          {regularMessages.length + (pinnedMessage ? 1 : 0) === 0
            ? `No messages found for "${messageSearchQuery}"`
            : `Found ${regularMessages.length + (pinnedMessage ? 1 : 0)} message${regularMessages.length + (pinnedMessage ? 1 : 0) === 1 ? '' : 's'} for "${messageSearchQuery}"`
          }
        </div>
      )}

      {/* Messages Container */}
      <div 
        ref={scrollContainerRef}
        onScroll={handleScroll}
        onMouseDown={() => { userInteractingRef.current = true; }}
        onMouseUp={() => { setTimeout(() => { userInteractingRef.current = false; }, 100); }}
        onTouchStart={() => { userInteractingRef.current = true; }}
        onTouchEnd={() => { setTimeout(() => { userInteractingRef.current = false; }, 100); }}
        className="flex-1 overflow-y-auto custom-scrollbar message-list-container"
        style={{
          WebkitOverflowScrolling: 'touch',
          scrollBehavior: 'auto',
        }}
      >
        <div className="p-4 space-y-4 min-h-full flex flex-col">
          {/* Load more indicator */}
          {hasMoreMessages && (
            <div className="flex items-center justify-center py-4">
              {isLoadingMore ? (
                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                  <Loader2 className="w-4 h-4 animate-spin" />
                  <span>{tr("Loading more messages...")}</span>
                </div>
              ) : (
                <div className="text-xs text-muted-foreground/60 text-center">
                  {tr("Showing")} {loadedMessages} of {totalMessages} {tr("messages • Scroll up to load more")}
                </div>
              )}
            </div>
          )}

          {/* Loading full history overlay (for scroll-to-reply) */}
          {isLoadingFullHistory && (
            <div className="fixed inset-0 bg-background/80 backdrop-blur-sm z-50 flex items-center justify-center">
              <div className="bg-card border rounded-lg p-6 shadow-lg flex flex-col items-center gap-3">
                <Loader2 className="w-8 h-8 animate-spin text-primary" />
                <div className="text-center">
                  <div className="font-medium">{tr("Loading message history...")}</div>
                  <div className="text-sm text-muted-foreground mt-1">
                    Finding the message you're looking for
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* Initial conversation load overlay (WhatsApp-style) */}
          {isInitialLoad && (
            <div className="absolute inset-0 bg-background z-40 flex items-center justify-center">
              <div className="flex flex-col items-center gap-3">
                <Loader2 className="w-8 h-8 animate-spin text-primary" />
                <div className="text-sm text-muted-foreground">
                  {tr("Loading messages...")}
                </div>
              </div>
            </div>
          )}

          {/* Messages */}
          <div className="flex-1" style={{ opacity: isInitialLoad ? 0 : 1, transition: 'opacity 0.2s' }}>
            {/* Regular Messages */}
            {regularMessages.map((message) => {
              if (message.type === 'system') {
                // Render assignment messages as system messages
                return (
                  <div key={message.id} className="mb-4">
                    <SystemMessage
                      message={{
                        id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                        type: 'system',
                        content: message.content,
                        timestamp: message.timestamp,
                        created_at: message.created_at,
                        action: message.action || (message.type === 'assignment' ? 'assigned' : undefined)
                      }}
                    />
                  </div>
                );
              } else if (message.message_type === 'initiate') {
                // Render internal notes as MessageBubble
                return (
                  <div key={message.id} className="mb-4">
                    <SystemMessage
                      message={{
                        id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                        type: 'system',
                        content: "Conversation initiated by: " + (message.content?.length > 0 ? message.content : ""),
                        timestamp: message.timestamp,
                        created_at: message.created_at,
                        action: 'initiated'
                      }}
                    />
                  </div>
                );
              } else if (message.message_type === 'assignment') {
                // Render internal notes as MessageBubble
                return (
                  <div key={message.id} className="mb-4">
                    <SystemMessage
                      message={{
                        id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                        type: 'system',
                        content: "Conversation assigned to: " + (agents?.find(a => String(a.id)===String(message?.metadata?.assigned_to_id))?.name) + (message.content?.length > 0 ? " due to " + (message?.content) : ""),
                        timestamp: message.timestamp,
                        created_at: message.created_at,
                        action: 'assigned'
                      }}
                    />
                  </div>
                );
              } else if (message.message_type === 'resolve') {
                // Render internal notes as MessageBubble
                return (
                  <div key={message.id} className="mb-4">
                    <SystemMessage
                      message={{
                        id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                        type: 'system',
                        content: `Conversation resolved by ${message?.metadata?.resolved_by_name || (agents?.find(a => String(a.id) === String(message?.metadata?.resolved_by_id))?.name) || 'Unknown Agent'} with code: ${message?.metadata?.resolution_code || 'Unknown'}${message?.metadata?.resolution_summary ? `. Summary: ${message?.metadata?.resolution_summary}` : ''}`,
                        timestamp: message.timestamp,
                        created_at: message.created_at,
                        action: 'resolved'
                      }}
                    />
                  </div>
                );
              }  else if (message.message_type === 'transfer') {
                // Render internal notes as MessageBubble
                return (
                  <div key={message.id} className="mb-4">
                    <SystemMessage
                      message={{
                        id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                        type: 'system',
                        content: "Conversation transferred from " + (departments?.find(a => String(a.id)===String(message?.metadata?.from_dept_id))?.name) + " to " + (departments?.find(a => String(a.id)===String(message?.metadata?.to_dept_id))?.name) + (message?.metadata?.reason?.length > 0 ? " due to " + message?.metadata?.reason : "") + (message?.content?.length > 0 ? ". Note: " + message?.content : ""),
                        timestamp: message.timestamp,
                        created_at: message.created_at,
                        action: 'transferred'
                      }}
                    />
                  </div>
                );
              } else if (message.message_type === 'onhold') {
                // Render onhold messages as SystemMessage
                return (
                  <div key={message.id} className="mb-4">
                    <SystemMessage
                      message={{
                        id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                        type: 'system',
                        content: `Conversation ${message?.metadata?.action === 'put_on_hold' ? 'put on hold' : 'removed from hold'} by ${message?.metadata?.agent_name || 'Agent'} with reason: ${message?.metadata?.reason || 'Unknown'}${message?.metadata?.details ? `. Details: ${message?.metadata?.details}` : ''}`,
                        timestamp: message.timestamp,
                        created_at: message.created_at,
                        action: 'onhold'
                      }}
                    />
                  </div>
                );
              }
              else if (message.message_type === 'contacts' || message.type === 'contacts') {
                // Render contacts messages
                return (
                  <div key={message.id} className="mb-4">
                    <ContactsMessage
                      message={message}
                    />
                  </div>
                );
              }
              else if (message.type === 'location' || message.message_type === 'location') {
                // Render location messages
                return (
                  <div key={message.id} className="mb-4">
                    <LocationMessage
                      message={message}
                    />
                  </div>
                );
              }
              else if (message.type === 'internal') {
                // Render internal notes as MessageBubble
                return (
                  <div key={message.id} className="mb-4">
                    <MessageBubble
                      message={message}
                      onScrollToReply={handleScrollToReply}
                    />
                  </div>
                );
              } else {
                return (
                  <div key={message.id} className="mb-4">
                    <MessageBubble
                      message={message}
                      onScrollToReply={handleScrollToReply}
                    />
                  </div>
                );
              }
            })}

            {/* Pinned Message at Bottom */}
            {pinnedMessage && (
              <div className="mt-4 pt-4 border-t border-border/50">
                <div className="text-xs text-muted-foreground text-center mb-2">{tr("📌 Pinned Message")}</div>
                {(() => {
                  const message = pinnedMessage;
                  if (message.type === 'system') {
                    return (
                      <div key={message.id} className="mb-4">
                        <SystemMessage
                          message={{
                            id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                            type: 'system',
                            content: message.content,
                            timestamp: message.timestamp,
                            created_at: message.created_at,
                            action: message.action || (message.type === 'assignment' ? 'assigned' : undefined)
                          }}
                        />
                      </div>
                    );
                  } else if (message.message_type === 'initiate') {
                    return (
                      <div key={message.id} className="mb-4">
                        <SystemMessage
                          message={{
                            id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                            type: 'system',
                            content: "Conversation initiated by: " + (message.content?.length > 0 ? message.content : ""),
                            timestamp: message.timestamp,
                            created_at: message.created_at,
                            action: 'initiated'
                          }}
                        />
                      </div>
                    );
                  } else if (message.message_type === 'assignment') {
                    return (
                      <div key={message.id} className="mb-4">
                        <SystemMessage
                          message={{
                            id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                            type: 'system',
                            content: "Conversation assigned to: " + (agents?.find(a => String(a.id)===String(message?.metadata?.assigned_to_id))?.name) + (message.content?.length > 0 ? " due to " + (message?.content) : ""),
                            timestamp: message.timestamp,
                            created_at: message.created_at,
                            action: 'assigned'
                          }}
                        />
                      </div>
                    );
                  } else if (message.message_type === 'resolve') {
                    return (
                      <div key={message.id} className="mb-4">
                        <SystemMessage
                          message={{
                            id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                            type: 'system',
                            content: `Conversation resolved by ${message?.metadata?.resolved_by_name || (agents?.find(a => String(a.id) === String(message?.metadata?.resolved_by_id))?.name) || 'Unknown Agent'} with code: ${message?.metadata?.resolution_code || 'Unknown'}${message?.metadata?.resolution_summary ? `. Summary: ${message?.metadata?.resolution_summary}` : ''}`,
                            timestamp: message.timestamp,
                            created_at: message.created_at,
                            action: 'resolved'
                          }}
                        />
                      </div>
                    );
                  }  else if (message.message_type === 'transfer') {
                    return (
                      <div key={message.id} className="mb-4">
                        <SystemMessage
                          message={{
                            id: typeof message.id === 'number' ? message.id : Number(message.id) || Date.now(),
                            type: 'system',
                            content: "Conversation transferred from " + (departments?.find(a => String(a.id)===String(message?.metadata?.from_dept_id))?.name) + " to " + (departments?.find(a => String(a.id)===String(message?.metadata?.to_dept_id))?.name) + (message?.metadata?.reason?.length > 0 ? " due to " + message?.metadata?.reason : "") + (message?.content?.length > 0 ? ". Note: " + message?.content : ""),
                            timestamp: message.timestamp,
                            created_at: message.created_at,
                            action: 'transferred'
                          }}
                        />
                      </div>
                    );
                  }
                  else if (message.type === 'internal') {
                    return (
                      <div key={message.id} className="mb-4">
                        <MessageBubble
                          message={message}
                          onScrollToReply={handleScrollToReply}
                        />
                      </div>
                    );
                  } else if (message.type === 'location' || message.message_type === 'location') {
                    return (
                      <div key={message.id} className="mb-4">
                        <LocationMessage
                          message={message}
                        />
                      </div>
                    );
                  } else {
                    return (
                      <div key={message.id} className="mb-4">
                        <MessageBubble
                          message={message}
                          onScrollToReply={handleScrollToReply}
                        />
                      </div>
                    );
                  }
                })()}
              </div>
            )}
          </div>

          {/* Typing Indicator */}
          {selectedConversation && (
            <TypingIndicator conversationId={selectedConversation} />
          )}
          
          {/* Scroll anchor */}
          <div ref={messagesEndRef} className="h-1" />
        </div>
      </div>

      {/* Scroll to bottom button */}
      {!isAtBottom && (
        <div className="absolute bottom-48 md:bottom-56 right-4 md:right-6 z-20">
          <button
            onClick={() => {
              scrollToBottom(true);
              setIsAtBottom(true);
              userScrolledAwayRef.current = false;
              // Update saved position for current conversation
              if (selectedConversation && scrollContainerRef.current) {
                saveScrollPosition(selectedConversation?.toString() || '', scrollContainerRef.current);
              }
            }}
            className="group relative bg-primary text-primary-foreground rounded-full p-3 shadow-lg hover:shadow-xl transition-all duration-200 hover:scale-110 flex items-center gap-2 border-2 border-white"
            title="Scroll to bottom"
          >
            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 14l-7 7m0 0l-7-7m7 7V3" />
            </svg>
            {selectedConversationData?.unreadCount > 0 && (
              <span className="absolute -top-2 -right-2 bg-destructive text-destructive-foreground text-xs font-bold rounded-full w-6 h-6 flex items-center justify-center shadow-md animate-pulse">
                {selectedConversationData.unreadCount > 99 ? '99+' : selectedConversationData.unreadCount}
              </span>
            )}
          </button>
        </div>
      )}
    </div>
  );
};
