import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect } from 'react';
import { Plus, Settings, User, MessageSquare, Users, Bell, ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { AgentList } from './AgentList';
import { useToast } from '@/hooks/use-toast';
import { NewChatModal } from '@/components/dialogs/NewChatModal';
import { Link } from 'react-router-dom';
import { api } from '@/services/http';
import { useAuth } from '@/contexts/AuthContext';
import { useFeatures } from '@/contexts/FeatureContext';
import { branding } from '@/config/branding';

// Navigation items for compact sidebar
const navItems = [
  { id: 'chats', label: 'Chats', icon: MessageSquare, count: 24, active: true },
  { id: 'team', label: 'Team', icon: Users, count: 5 },
  { id: 'notifications', label: 'Notifications', icon: Bell, count: 3 }
];

interface LeftSidebarProps {
  isCollapsed: boolean;
  onToggleCollapse: () => void;
}

export const LeftSidebar = ({ onConversationRefresh }: { onConversationRefresh?: () => void }) => {
  const { toast } = useToast();
  const { user, ready, tenantName } = useAuth(); // Add authentication check
  const { hasFeature } = useFeatures();
  const [isCollapsed, setIsCollapsed] = useState(false);
  const [newChatOpen, setNewChatOpen] = useState(false);
  const [activeNav, setActiveNav] = useState('chats');
  const [templates, setTemplates] = useState([]);

  const onToggleCollapse = () => setIsCollapsed(!isCollapsed);

  // Load templates when modal opens (exactly like frontend-logic)
  useEffect(() => {
    if (newChatOpen && templates.length === 0 && hasFeature('PANEL_TEMPLATES')) {
      loadTemplates();
    }
  }, [newChatOpen, hasFeature]);

  const loadTemplates = async () => {
    try {
      const templatesData = await api.listTemplates();
      setTemplates(Array.isArray(templatesData) ? templatesData : []);
    } catch (error) {
      console.error('Failed to load templates:', error);
      toast({
        title: "Failed to load templates",
        description: "Please try again",
        variant: "destructive"
      });
    }
  };

  // Simple refresh function (exactly like frontend-logic refreshConvos)
  const refreshConversations = async () => {
    // Frontend-logic style: just trigger the parent refresh callback
    if (onConversationRefresh) {
      onConversationRefresh();
    }
  };

  const NavButton = ({ item }: { item: typeof navItems[0] }) => {
    const Icon = item.icon;
    const isActive = activeNav === item.id;
    
    const content = (
      <button
        className={`
          relative w-full flex items-center text-left transition-colors duration-200
          ${isActive 
            ? 'bg-sidebar-accent text-sidebar-accent-foreground' 
            : 'text-sidebar-foreground hover:bg-sidebar-accent/50 hover:text-sidebar-accent-foreground'
          }
          ${isCollapsed ? 'h-12 w-12 justify-center' : 'h-11 justify-start gap-3 px-3'}
          rounded-lg
        `}
        onClick={() => setActiveNav(item.id)}
      >
        <div className={`
          flex items-center justify-center flex-shrink-0
          ${isActive ? 'text-sidebar-accent-foreground' : 'text-sidebar-muted-foreground'}
          ${isCollapsed ? 'w-8 h-8' : 'w-7 h-7'}
        `}>
          <Icon className="w-full h-full" />
        </div>
        
        {!isCollapsed && (
          <>
            <span className="font-medium text-sm flex-grow">
              {item.label}
            </span>
            {item.count > 0 && (
              <Badge 
                variant={isActive ? "secondary" : "outline"} 
                className="text-xs px-2 py-0.5 min-w-[20px] h-5 flex items-center justify-center"
              >
                {item.count}
              </Badge>
            )}
          </>
        )}
        
        {isCollapsed && item.count > 0 && (
          <div className="absolute -top-1 -right-1">
            <Badge variant="destructive" className="w-5 h-5 p-0 text-xs rounded-full flex items-center justify-center">
              {item.count}
            </Badge>
          </div>
        )}
      </button>
    );

    if (isCollapsed) {
      return (
        <Tooltip delayDuration={200}>
          <TooltipTrigger asChild>
            {content}
          </TooltipTrigger>
          <TooltipContent side="right">
            <p>{item.label}</p>
          </TooltipContent>
        </Tooltip>
      );
    }

    return content;
  };

  return (
    <TooltipProvider>
      <div 
        className={`
          h-full bg-sidebar border-r border-sidebar-border flex flex-col transition-all duration-300
          ${isCollapsed ? 'w-20' : 'w-56'}
        `}
      >
        {/* Header with Collapse Toggle */}
        <div className="flex items-center justify-between p-4 border-b border-sidebar-border">
          <Button
            variant="ghost"
            size="icon"
            onClick={onToggleCollapse}
            className="h-8 w-8 text-sidebar-muted-foreground hover:text-sidebar-foreground hover:bg-sidebar-accent/50"
          >
            {isCollapsed ? (
              <ChevronRight className="h-4 w-4" />
            ) : (
              <ChevronLeft className="h-4 w-4" />
            )}
          </Button>
        </div>

        {/* Logo/Brand */}
        <div className="px-4 py-4">
          <div className={`flex items-center mb-4 ${isCollapsed ? 'justify-center' : 'justify-start'}`}>
            <div className={`flex items-center ${isCollapsed ? 'flex-col gap-2' : 'gap-3'}`}>
              <div className="flex-shrink-0">
                <img 
                  src={branding.appLogoUrl}
                  alt={tenantName || branding.appName}
                  className="w-8 h-8 rounded-lg object-contain"
                />
              </div>
              {!isCollapsed && (
                <div>
                  <h2 className="text-lg font-bold text-sidebar-foreground leading-tight">
                    {tenantName || branding.appName}
                  </h2>
                  <p className="text-xs text-sidebar-muted-foreground">{tr("Client Operations")}</p>
                </div>
              )}
            </div>
          </div>

          {/* Navigation */}
          <div className={`flex gap-2 ${isCollapsed ? 'flex-col' : 'items-center'}`}>
            {isCollapsed ? (
              <div className="flex flex-col gap-2">
                {navItems.map((item) => (
                  <NavButton key={item.id} item={item} />
                ))}
              </div>
            ) : (
              <div className="flex bg-sidebar-muted rounded-lg p-1 w-full">
                {navItems.map((item) => (
                  <div key={item.id} className="flex-1">
                    <NavButton item={item} />
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>

        {/* Dynamic Content Area */}
        <div className="flex-1 overflow-hidden">
          {/* Chat List - Always shown for chats */}
          {activeNav === 'chats' && !isCollapsed && (
            <div className="h-full flex flex-col">
              <div className="px-4 pb-2">
                <h3 className="text-sm font-medium text-sidebar-foreground">{tr("Recent Conversations")}</h3>
              </div>
              <div className="flex-1 overflow-y-auto px-4">
                <div className="space-y-2">
                  {/* Conversation items would go here */}
                  <div className="text-sm text-sidebar-muted-foreground p-3 text-center">
                    {tr("No conversations yet")}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* Team Status - Contextual */}
          {activeNav === 'team' && !isCollapsed && (
            <div className="px-4 pb-4 border-t border-sidebar-border">
              <div className="pt-4">
                <h3 className="text-sm font-medium text-sidebar-foreground mb-3">{tr("Team Status")}</h3>
                <AgentList />
              </div>
            </div>
          )}
        </div>

        {/* New Conversation Button */}
        <div className="p-3 border-t border-sidebar-border">
          {hasFeature('PANEL_INBOX') && (isCollapsed ? (
            <Tooltip delayDuration={200}>
              <TooltipTrigger asChild>
                <Button 
                  className="w-full h-12 bg-sidebar-primary hover:bg-sidebar-primary/90 text-sidebar-primary-foreground rounded-lg"
                  onClick={() => setNewChatOpen(true)}
                >
                  <Plus className="w-5 h-5" />
                </Button>
              </TooltipTrigger>
              <TooltipContent side="right">
                <p>{tr("New Conversation")}</p>
              </TooltipContent>
            </Tooltip>
          ) : (
            <Button 
              className="w-full h-10 bg-sidebar-primary hover:bg-sidebar-primary/90 text-sidebar-primary-foreground text-sm font-medium rounded-lg"
              onClick={() => setNewChatOpen(true)}
            >
              <Plus className="w-4 h-4 mr-2" />
              {tr("New Conversation")}
            </Button>
          ))}
        </div>

        <NewChatModal
          open={newChatOpen}
          onClose={() => setNewChatOpen(false)}
          templates={templates}
          onSent={refreshConversations}
        />
      </div>
    </TooltipProvider>
  );
};
