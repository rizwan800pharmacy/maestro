import React, { useEffect, useRef, useState } from 'react';
import { TopNavBar } from '@/components/chat/TopNavBar';
import { ConversationList } from '@/components/chat/ConversationList';
import { MessageThread } from '@/components/chat/MessageThread';
import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { useAuth } from '@/contexts/AuthContext';
import { fetchConversations, setSelectedConversation } from '@/redux/actions/conversationActions';
import { fetchMessages } from '@/redux/actions/messageActions';
import { fetchTags } from '@/redux/actions/tagActions';
import { fetchContacts } from '@/redux/actions/customerActions';
import { PollingManager } from '@/utils/pollingManager';
import { BarChart3, Contact, ListChecks, MessageSquare, Settings, Shield, Timer, Users, Workflow } from 'lucide-react';
import { Link } from 'react-router-dom';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Badge } from '@/components/ui/badge';
import { AgentList } from '@/components/chat/AgentList';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { useFeatures } from '@/contexts/FeatureContext';
import './support-workspace.css';

const ChatPanel = () => {
  const dispatch = useAppDispatch();
  const { user, permissions } = useAuth();
  const { hasFeature } = useFeatures();
  // Get state from Redux store
  const { conversations, selectedConversation, loading: conversationsLoading } = useAppSelector((state) => state.conversations);
  const { messages, loading: messagesLoading } = useAppSelector((state) => state.messages);
  const agentsCount = useAppSelector((state) => Array.isArray(state.agents?.agents) ? state.agents.agents.length : 0);

  // Track polling managers
  const contactsPollingManager = useRef<PollingManager | null>(null);
  const messagesPollingManager = useRef<PollingManager | null>(null);


  useEffect(() => {
    if (user) {
      // Initial fetch only - useChatRedux handles incremental updates
      dispatch(fetchConversations());
      if (
        permissions.includes('panel.tags.manage') ||
        user.is_admin === true || user.is_admin === 1 || user.is_admin === '1' ||
        user.is_super_admin === true || user.is_super_admin === 1 || user.is_super_admin === '1'
      ) {
        dispatch(fetchTags());
      }
      dispatch(fetchContacts());

      // Only poll contacts (not conversations - useChatRedux handles that)
      const pollContactsWithCheck = async (): Promise<boolean> => {
        if (!user) return false;
        try {
          await dispatch(fetchContacts() as any);
          return true;
        } catch (error) {
          return false;
        }
      };

      contactsPollingManager.current = new PollingManager(pollContactsWithCheck, {
        baseInterval: 600000, // 10 minutes (contacts/customer profiles rarely change)
        maxInterval: 1800000, // Max 30 minutes backoff
        maxConsecutiveFailures: 3,
        backoffMultiplier: 2
      });
      contactsPollingManager.current.start();
    }

    return () => {
      if (contactsPollingManager.current) {
        contactsPollingManager.current.stop();
        contactsPollingManager.current = null;
      }
    };
  }, [dispatch, user, permissions]);
  // Redux-free refresh callback for new chat functionality
  const handleConversationRefresh = () => {
    dispatch(fetchConversations());
  };
  
  // Clear any persisted selectedConversation on mount to prevent 404 errors
  useEffect(() => {
    if (selectedConversation) {
      dispatch(setSelectedConversation(null));
    }
  }, []); // Run only once on mount

  
  // Load messages when a conversation is selected
  // ⚠️ TEMPORARILY DISABLED: Backend /api/conversations/{id}/messages route returns 404
  // This prevents crashes when conversations are selected
  useEffect(() => {
    if (selectedConversation && user) {
      // Initial fetch
      dispatch(fetchMessages(selectedConversation));

      // Set up auto-refresh with exponential backoff
      const pollMessagesWithCheck = async (): Promise<boolean> => {
        if (!user) return false;
        try {
          await dispatch(fetchMessages(selectedConversation) as any);
          return true;
        } catch (error) {
          return false;
        }
      };

      messagesPollingManager.current = new PollingManager(pollMessagesWithCheck, {
        baseInterval: 3000,
        maxInterval: 20000,
        maxConsecutiveFailures: 10,
        backoffMultiplier: 1.5
      });
      messagesPollingManager.current.start();

      return () => {
        if (messagesPollingManager.current) {
          messagesPollingManager.current.stop();
          messagesPollingManager.current = null;
        }
      };
    }
  }, [dispatch, selectedConversation, user]);

  return (
    <div className="support-workspace flex h-[100dvh] md:h-screen overflow-hidden touch-none md:touch-auto">
      <TooltipProvider>
        <aside className="support-rail flex w-12 md:w-14 flex-col items-center py-3 gap-2" aria-label="Workspace navigation">
          <Tooltip>
            <TooltipTrigger asChild>
              <Link to="/inbox" aria-label="WhatsApp Inbox" aria-current="page" className="support-rail-active w-9 h-9 rounded-xl flex items-center justify-center">
                <MessageSquare className="w-4 h-4" />
              </Link>
            </TooltipTrigger>
            <TooltipContent side="right">WhatsApp Inbox</TooltipContent>
          </Tooltip>

          {hasFeature('PANEL_ASSIGNMENTS') && (
            <Popover>
              <Tooltip>
                <TooltipTrigger asChild>
                  <PopoverTrigger asChild>
                    <button className="relative w-9 h-9 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center">
                      <Users className="w-4 h-4" />
                      <Badge variant="secondary" className="absolute -top-1 -right-1 h-4 min-w-4 px-1 text-[10px] leading-none">
                        {agentsCount}
                      </Badge>
                    </button>
                  </PopoverTrigger>
                </TooltipTrigger>
                <TooltipContent side="right">Team</TooltipContent>
              </Tooltip>
              <PopoverContent className="w-80 p-4" align="start" side="right">
                <div className="mb-3">
                  <h3 className="text-sm font-semibold text-slate-800">Team Status</h3>
                  <p className="text-xs text-slate-500">Online/Offline agents by department</p>
                </div>
                <AgentList />
              </PopoverContent>
            </Popover>
          )}

          <div className="mt-auto" />
          <Tooltip>
            <TooltipTrigger asChild>
              <Link to="/settings" className="w-9 h-9 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center">
                <Settings className="w-4 h-4" />
              </Link>
            </TooltipTrigger>
            <TooltipContent side="right">Settings</TooltipContent>
          </Tooltip>
        </aside>
      </TooltipProvider>

      <div className="flex flex-col flex-1 min-w-0">
      {/* Top Navigation Bar - Hidden on mobile when conversation selected */}
      <div className={`${selectedConversation ? 'hidden md:block' : 'block'} flex-shrink-0`}>
        <TopNavBar onConversationRefresh={handleConversationRefresh} />
      </div>
      
      <div className="support-content flex flex-1 min-h-0 overflow-hidden relative touch-auto md:p-5 md:gap-5">
        {/* Conversation List - Full width on mobile, fixed width on desktop */}
        <div className={`
          ${selectedConversation ? 'hidden md:flex' : 'flex'} 
          w-full md:w-[350px] lg:w-[400px] 
          support-pane border-r border-border flex-shrink-0 md:rounded-2xl md:border md:border-slate-200 md:bg-white md:shadow-sm overflow-hidden
        `}>
          <ConversationList />
        </div>
        
        {/* Message Thread - Full screen on mobile, flex-1 on desktop */}
        <div className={`
          ${selectedConversation ? 'flex' : 'hidden md:flex'} 
          support-pane flex-col flex-1 min-w-0 min-h-0 w-full md:rounded-2xl md:border md:bg-card md:shadow-sm overflow-hidden
        `}>
          <MessageThread />
        </div>
      </div>
      </div>
    </div>
  );
};

export default ChatPanel;
