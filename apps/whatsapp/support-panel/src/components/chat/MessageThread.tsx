import { tr } from '@/contexts/LanguageContext';
import React, { useRef, useState } from 'react';
import { MessageSquare } from 'lucide-react';
import { MessageThreadHeader } from './MessageThreadHeader';
import { MessageList } from './MessageList';
import { MessageComposer } from './MessageComposer';
import { CustomerCard } from './CustomerCard';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useDispatch } from 'react-redux';
import { setSelectedConversation } from '@/redux/actions/conversationActions';

export const MessageThread = () => {
  const { selectedConversation, showCustomerCard, setShowCustomerCard } = useChatRedux();
  const dispatch = useDispatch();
  const threadRef = useRef<HTMLDivElement>(null);
  const touchStartX = useRef<number>(0);
  const touchStartY = useRef<number>(0);
  const [swipeProgress, setSwipeProgress] = useState(0);

  // Swipe gesture handler for mobile back navigation
  const handleTouchStart = (e: React.TouchEvent) => {
    // Only handle swipes starting from the left edge (within 50px)
    if (e.touches[0].clientX > 50) return;
    
    touchStartX.current = e.touches[0].clientX;
    touchStartY.current = e.touches[0].clientY;
  };

  const handleTouchMove = (e: React.TouchEvent) => {
    if (touchStartX.current === 0) return;

    const currentX = e.touches[0].clientX;
    const currentY = e.touches[0].clientY;
    const diffX = currentX - touchStartX.current;
    const diffY = currentY - touchStartY.current;

    // Only process horizontal swipes (more horizontal than vertical)
    if (Math.abs(diffX) > Math.abs(diffY) && diffX > 0) {
      // Calculate progress (0 to 100)
      const progress = Math.min((diffX / 300) * 100, 100);
      setSwipeProgress(progress);
      
      // Prevent default scrolling when swiping
      if (diffX > 10) {
        e.preventDefault();
      }
    }
  };

  const handleTouchEnd = () => {
    if (swipeProgress > 40) {
      // Swipe threshold met - go back
      dispatch(setSelectedConversation(null));
    }
    
    // Reset
    touchStartX.current = 0;
    touchStartY.current = 0;
    setSwipeProgress(0);
  };

  if (!selectedConversation) {
    return (
      <div className="flex items-center justify-center h-full bg-slate-50/70 px-6">
        <div className="text-center max-w-sm animate-fade-in">
          <div className="w-20 h-20 mx-auto mb-6 bg-white rounded-3xl border border-slate-200 flex items-center justify-center shadow-sm">
            <MessageSquare className="w-9 h-9 text-[#ae8c4e]" />
          </div>
          <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#ae8c4e] mb-3">{tr("Maestro Customer Care")}</p>
          <h3 className="text-2xl font-semibold text-slate-900 mb-3">{tr("Your conversations, in one place")}</h3>
          <p className="text-sm text-slate-500 leading-relaxed">
            {tr("Select a conversation to view messages, customer details, and available actions.")}
          </p>
        </div>
      </div>
    );
  }

  return (
    <div 
      ref={threadRef}
      className="flex flex-col h-full w-full bg-background overflow-hidden md:pointer-events-auto"
      onTouchStart={handleTouchStart}
      onTouchMove={handleTouchMove}
      onTouchEnd={handleTouchEnd}
      style={{
        transform: swipeProgress > 0 ? `translateX(${swipeProgress * 3}px)` : 'none',
        transition: swipeProgress === 0 ? 'transform 0.3s ease-out' : 'none',
      }}
    >
      {/* Swipe indicator */}
      {swipeProgress > 0 && (
        <div 
          className="absolute left-0 top-1/2 -translate-y-1/2 z-50 pointer-events-none md:hidden"
          style={{
            opacity: Math.min(swipeProgress / 40, 1),
          }}
        >
          <div className="w-12 h-12 bg-primary/20 rounded-full flex items-center justify-center backdrop-blur-sm ml-4">
            <svg className="w-6 h-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
            </svg>
          </div>
        </div>
      )}
      
      {/* Main Message Thread */}
      <div className="flex-1 flex flex-col min-w-0 min-h-0 w-full bg-white md:border-l border-border/60 shadow-[0_2px_12px_-2px_rgba(0,0,0,0.08)] relative z-10">
        {/* Header */}
        <div className="flex-shrink-0 sticky top-0 z-30">
          <MessageThreadHeader />
        </div>
        
        {/* Messages */}
        <div
          className="flex-1 min-h-0 overflow-y-auto overflow-x-hidden border-t border-border/40"
          style={{
            backgroundColor: '#f8fafc',
            backgroundImage:
              'radial-gradient(circle at 25px 25px, rgba(16,24,40,0.04) 2px, transparent 0), radial-gradient(circle at 75px 75px, rgba(16,24,40,0.03) 2px, transparent 0)',
            backgroundSize: '100px 100px',
          }}
        >
          <MessageList />
        </div>
        
        {/* Composer - Always visible at bottom */}
        <div className="flex-shrink-0">
          <MessageComposer />
        </div>
      </div>

      {/* Customer Card Drawer */}
      {showCustomerCard && (
        <div className="fixed right-0 top-0 h-full w-[92vw] max-w-[36rem] border-l-2 border-border bg-card/95 backdrop-blur-sm flex-shrink-0 animate-slide-in-right shadow-2xl z-50 md:z-40"
           style={{ paddingBottom: 'env(safe-area-inset-bottom)' }}>
          {/* Custom scrollbar for desktop */}
          <div className="h-full overflow-y-auto custom-scrollbar md:overflow-y-auto">
            <div className="relative h-full pb-safe">
              <CustomerCard />
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
