import { tr } from '@/contexts/LanguageContext';
import { showInboxTags } from './inboxUi';
import React from 'react';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Clock, Pin, PinOff, MoreVertical, Tag, Edit, Save, X, Users, Eye, EyeOff } from 'lucide-react';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useAppSelector } from '@/redux/hooks';
import { useAgent } from '@/hooks/useAgent';
import { useAuth } from '@/contexts/AuthContext';
import { useDispatch } from 'react-redux';
import { markUnread, markRead, fetchConversations } from '@/redux/actions/conversationActions';
import { PinConversationDialog } from '@/components/dialogs/PinConversationDialog';
import { AssignDialog } from '@/components/dialogs/AssignDialog';
import { TagManagerDialog } from '@/components/dialogs/TagManagerDialog';
import { OnHoldDialog } from '@/components/dialogs/OnHoldDialog';
import { formatListTime, formatRelativeTime } from '@/utils/timeFormatters';
import { highlightText } from '@/utils/textHighlighting';
import { api } from '@/services/http';
import { useToast } from '@/hooks/use-toast';

interface ConversationItemProps {
  conversation: {
    id: number;
    customerName: string;
    lastMessage: string;
    timestamp: string;
    unreadCount: number;
    type: string;
    tags: string[];
    channel: string;
    slaTimer: string;
    slaStatus: 'safe' | 'warning' | 'critical';
    avatar: string;
    isPinned?: boolean;
    pinnedUntil?: Date;
    pinnedBy?: string;
    status: string;
    assigned_to?: number;
    resolution_code?: string;
    resolution_summary?: string;
    onhold_reason?: string;
    onhold_details?: string;
    department_id?: number;
    department_name?: string;
    isManuallyUnread?: boolean;
  };
  isSelected?: boolean;
  onToggleSelect?: () => void;
  currentUserId?: number;
}

const slaColors = {
  safe: 'text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-950/50 border-green-200 dark:border-green-800/30',
  warning: 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800/30',
  critical: 'text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/50 border-red-200 dark:border-red-800/30'
};

const conversationTypeColors = {
  'Support': 'bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800/30',
  'New Order / Inquiry': 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 border-green-200 dark:border-green-800/30',
  'Insurance / Prescription': 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800/30',
  'Track My Order': 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800/30',
  'Inquiry': 'bg-cyan-100 dark:bg-cyan-900/30 text-cyan-700 dark:text-cyan-300 border-cyan-200 dark:border-cyan-800/30',
  'Order Tracking': 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800/30',
  'Pharmacy': 'bg-teal-100 dark:bg-teal-900/30 text-teal-700 dark:text-teal-300 border-teal-200 dark:border-teal-800/30',
  'General Support': 'bg-stone-100 dark:bg-stone-800/30 text-stone-700 dark:text-stone-300 border-stone-200 dark:border-stone-700',
  'Technical': 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800/30',
  'Billing': 'bg-slate-100 dark:bg-slate-800/30 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
  'Refund': 'bg-violet-100 dark:bg-violet-900/30 text-violet-700 dark:text-violet-300 border-violet-200 dark:border-violet-800/30',
  'Medical': 'bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800/30',
  'No Dept': 'bg-gray-100 dark:bg-gray-800/30 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700',
  'default': 'bg-muted text-foreground border-border'
};

const getTagColor = (tagName: string) => {
  const colors: Record<string, string> = {
    urgent: 'bg-red-200 dark:bg-red-900/50 text-red-700 dark:text-red-300 border-red-300 dark:border-red-800',
    vip: 'bg-yellow-100 dark:bg-yellow-900/50 text-yellow-700 dark:text-yellow-300 border-yellow-200 dark:border-yellow-800',
    prescription: 'bg-green-100 dark:bg-green-900/50 text-green-700 dark:text-green-300 border-green-200 dark:border-green-800',
    delivery: 'bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800',
    complaint: 'bg-orange-100 dark:bg-orange-900/50 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800',
    followup: 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
    follow: 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
    'follow-up': 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
    insurance: 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800',
    refill: 'bg-teal-200 dark:bg-teal-900/50 text-teal-700 dark:text-teal-300 border-teal-300 dark:border-teal-800',
    consultation: 'bg-pink-200 dark:bg-pink-900/50 text-pink-700 dark:text-pink-300 border-pink-300 dark:border-pink-800',
    support: 'bg-cyan-100 dark:bg-cyan-900/50 text-cyan-700 dark:text-cyan-300 border-cyan-200 dark:border-cyan-800',
    inquiry: 'bg-lime-100 dark:bg-lime-900/50 text-lime-700 dark:text-lime-300 border-lime-200 dark:border-lime-800',
    order: 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
    refund: 'bg-violet-100 dark:bg-violet-900/50 text-violet-700 dark:text-violet-300 border-violet-200 dark:border-violet-800',
    medical: 'bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800',
    pharmacy: 'bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800',
    billing: 'bg-sky-100 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800',
    technical: 'bg-pink-100 dark:bg-pink-900/50 text-pink-700 dark:text-pink-300 border-pink-200 dark:border-pink-800',
  };
  return colors[tagName.toLowerCase()] || 'bg-gray-100 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700';
};

export const ConversationItem = React.memo(({ conversation, isSelected, onToggleSelect }: ConversationItemProps) => {
      // Get departments and agents from Redux state
      const departments = useAppSelector((state: any) => state.departments.departments) || [];
      const { getAgentById } = useAgent();
      const { toast } = useToast();
      const { searchQuery } = useChatRedux();
      const { user } = useAuth();
      const dispatch = useDispatch();

    // Format last message with proper names
    const formatLastMessage = (lastMessage: string) => {
      let formattedMessage = lastMessage;
      let isSystemMessage = false;

      // Check if it's a contacts message
      if (lastMessage === 'contacts' || lastMessage.startsWith('contacts')) {
        formattedMessage = '📱 Shared contacts';
        isSystemMessage = true;
      }
      // Check if it's a location message
      else if (lastMessage === 'location' || lastMessage.startsWith('location')) {
        formattedMessage = '📍 Shared location';
        isSystemMessage = true;
      }
      // Check if it's a system message that needs formatting
      else if (lastMessage.startsWith('Conversation assigned to: Agent')) {
        const agentId = lastMessage.match(/Agent (\d+)/)?.[1];
        if (agentId) {
          const agent = getAgentById(agentId);
          formattedMessage = `Conversation assigned to: ${agent ? agent.name : `Agent ${agentId}`}`;
        }
        isSystemMessage = true;
      } else if (lastMessage.startsWith('Transferred from Dept')) {
        const deptMatch = lastMessage.match(/Dept (\d+) to Dept (\d+)/);
        if (deptMatch) {
          const fromDeptId = parseInt(deptMatch[1]);
          const toDeptId = parseInt(deptMatch[2]);
          const fromDept = departments.find(d => d.id === fromDeptId);
          const toDept = departments.find(d => d.id === toDeptId);
          formattedMessage = `Transferred from ${fromDept ? fromDept.name : `Dept ${fromDeptId}`} to ${toDept ? toDept.name : `Dept ${toDeptId}`}`;
        }
        isSystemMessage = true;
      } else if (lastMessage.startsWith('Conversation assigned to:')) {
        // Handle direct assignment messages
        isSystemMessage = true;
      }

      // Apply search highlighting if search query exists
      if (searchQuery) {
        formattedMessage = highlightText(formattedMessage, { searchQuery });
      }

      // Highlight system messages
      if (isSystemMessage) {
        formattedMessage = `<span class="font-medium text-sky-600 dark:text-sky-400">${formattedMessage}</span>`;
      }

      return formattedMessage;
    };

    // Determine department name - prioritize API data
    let departmentName = '';
    const [showAssignDialog, setShowAssignDialog] = React.useState(false);
    const [showOnHoldDialog, setShowOnHoldDialog] = React.useState(false);
    const [showEditContactDialog, setShowEditContactDialog] = React.useState(false);
    const [contactName, setContactName] = React.useState('');
    const [contactLastname, setContactLastname] = React.useState('');
    const [isUpdatingContact, setIsUpdatingContact] = React.useState(false);

   // First priority: Use department_name from API if available
   if (conversation.department_name && conversation.department_name.trim()) {
     const apiDeptName = conversation.department_name.trim();

     // Map "general" to a more user-friendly name
     if (apiDeptName.toLowerCase() === 'general') {
       departmentName = 'General Support';
     } else {
       departmentName = apiDeptName;
     }
   }
   // Second priority: Lookup by department_id if no department_name
   else if (conversation.department_id && departments.length > 0) {
     const dept = departments.find(d => d.id === conversation.department_id);
     if (dept) {
       departmentName = dept.name;
     }
   }

   // Final fallback: Use a default department name
   if (!departmentName) {
     departmentName = conversation.department_id === null ? 'No Dept' : 'General Support';
   }
  const { selectedConversation, setSelectedConversation, pinConversation, unpinConversation } = useChatRedux();
  const [showPinDialog, setShowPinDialog] = React.useState(false);
  const [showTagDialog, setShowTagDialog] = React.useState(false);
  const students = Array.isArray((conversation as any).contact?.students)
    ? (conversation as any).contact.students
    : [];

  const isActive = selectedConversation === conversation.id;

  // Handle contact update
  const handleUpdateContact = async () => {
    if (!contactName.trim() && !contactLastname.trim()) {
      toast({
        title: "Error",
        description: "Please enter at least a name or lastname",
        variant: "destructive"
      });
      return;
    }

    setIsUpdatingContact(true);
    try {
      const contactId =
        (conversation as any).contact?.id ||
        (conversation as any).contact_id ||
        (conversation as any).contact?.source_id;
      if (!contactId) {
        toast({
          title: "Error",
          description: "Contact ID not found",
          variant: "destructive"
        });
        return;
      }

      await api.updateContact(contactId, {
        name: contactName.trim() || null,
        lastname: contactLastname.trim() || null
      });

      toast({
        title: "Success",
        description: "Contact information updated successfully",
        className: "bg-blue-50 dark:bg-blue-950/50 text-blue-800 dark:text-blue-200 border-blue-200 dark:border-blue-800/30"

      });


      // Refresh conversations to show updated contact name immediately
      dispatch<any>(fetchConversations());

      setShowEditContactDialog(false);
      setContactName('');
      setContactLastname('');
    } catch (error: any) {
      const backendMessage =
        error?.response?.data?.message ||
        error?.response?.data?.error ||
        error?.message ||
        "Failed to update contact information";
      toast({
        title: "Error",
        description: backendMessage,
        variant: "destructive"
      });
    } finally {
      setIsUpdatingContact(false);
    }
  };

  // Debug resolved conversations
  React.useEffect(() => {
    if (conversation.status === 'resolve' || conversation.status === 'resolved') {

    }
  }, [conversation.status, conversation.resolution_code, conversation.resolution_summary]);

  // Handle on hold actions
  const handleOnHoldAction = async (action: 'put' | 'remove', reason: string, details?: string) => {
    try {
      if (action === 'put') {
        await api.putOnHold(conversation.id, reason, details);
        toast({
          title: 'Conversation Put on Hold',
          description: `Conversation put on hold. Reason: ${reason}`,
          className: "bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-200 border-amber-200 dark:border-amber-800/30"
        });
      } else {
        await api.removeFromHold(conversation.id, reason, details);
        toast({
          title: 'Conversation Removed from Hold',
          description: `Conversation removed from hold. Reason: ${reason}`,
          className: "bg-green-50 dark:bg-green-950/50 text-green-800 dark:text-green-200 border-green-200 dark:border-green-800/30"
        });
      }
      // Refresh conversations to update status
      dispatch<any>(fetchConversations());
    } catch (error) {
      toast({
        title: 'Action Failed',
        description: error?.message || 'Could not perform the action.',
        variant: 'destructive',
      });
    }
  };
  // Remove type-based avatar coloring - use default styling
  const avatarColorClass = 'bg-muted text-foreground border-border';

  const handleClick = (e: React.MouseEvent) => {
    if (e.ctrlKey || e.metaKey) {
      // Ctrl/Cmd click for selection
      onToggleSelect?.();
    } else {
      // If conversation is manually marked as unread, mark it as read first
      if (conversation.isManuallyUnread) {
        // Call API directly to mark as read
        dispatch({ type: 'MARK_READ_OPTIMISTIC', payload: { conversationId: conversation.id } });
        api.markConversationUnread(conversation.id, true).then(() => {
          // After marking as read, refetch conversations to get updated state
          dispatch<any>(fetchConversations());
        });
      }
      // Regular click to open conversation
      setSelectedConversation(conversation.id);
    }
  };

  return (
    <>
      <div
        className={`px-4 py-2.5 cursor-pointer transition-colors duration-200 border border-transparent relative group mx-2 my-0.5 rounded-xl dark:border-slate-800 ${
          isActive
            ? 'bg-[#f5f0e4] border-[#d9c79f] dark:bg-slate-800 dark:border-slate-700'
            : 'hover:bg-slate-50 dark:hover:bg-slate-800/50'
        } ${conversation.isPinned ? 'ring-1 ring-primary/20 bg-primary/5' : ''}`}
        onClick={handleClick}
      >
        {/* Subtle gradient overlay for depth */}
        <div className="absolute inset-0 bg-gradient-to-r from-primary/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-200 pointer-events-none rounded-lg" />
        {/* Pin indicator - clickable to unpin */}
        {conversation.isPinned && conversation.pinnedBy === user?.name && (
          <div className="absolute right-1.5 z-50 top-8">
            <TooltipProvider>
              <Tooltip>
                <TooltipTrigger asChild>
                  <Button
                    variant="ghost"
                    size="sm"
                    className="h-5 w-5 p-0 opacity-70 hover:opacity-100"
                    onClick={async (e) => {
                      e.stopPropagation();
                      try {
                        await unpinConversation(conversation.id);
                      } catch (error) {
                        toast({
                          title: 'Unpin Failed',
                          description: error?.message || 'Could not unpin conversation.',
                          variant: 'destructive',
                        });
                      }
                    }}
                  >
                    <Pin className="w-3 h-3 text-primary" />
                  </Button>
                </TooltipTrigger>
                <TooltipContent>
                  <p className="text-xs">
                    {tr("Pinned by")} {conversation.pinnedBy || 'Unknown'}
                    {conversation.pinnedUntil && (
                      <> • Until {conversation.pinnedUntil.toLocaleString('en-US', { year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true }).replace(',', '')}</>
                    )}
                  </p>
                </TooltipContent>
              </Tooltip>
            </TooltipProvider>
          </div>
        )}

        <div className="flex items-start gap-3">
          {/* Compact Avatar */}
          <div className="relative flex-shrink-0">
            <Avatar className={`w-10 h-10 border-2 transition-all duration-200 ${avatarColorClass}`}>
              <AvatarFallback className={`text-sm font-semibold ${avatarColorClass}`}>
                {conversation.avatar}
              </AvatarFallback>
            </Avatar>

            {/* Actions menu moved to profile image area */}
            <div className="absolute -top-1 -right-1 z-20">
              <Popover>
                <PopoverTrigger asChild>
                  <Button
                    variant="ghost"
                    size="sm"
                    className="h-5 w-5 p-0 rounded-full bg-background/90 border border-border/60 shadow-sm opacity-0 group-hover:opacity-100 transition-opacity duration-150"
                    onClick={(e) => e.stopPropagation()}
                  >
                    <MoreVertical className="w-3 h-3" />
                  </Button>
                </PopoverTrigger>
                <PopoverContent className="w-48 p-2" align="start" onOpenAutoFocus={(e) => e.preventDefault()}>
                  <div className="space-y-1">
                    {conversation.isPinned ? (
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={async (e) => {
                          e.stopPropagation();
                          try {
                            await unpinConversation(conversation.id);
                          } catch (error) {
                            toast({
                              title: 'Unpin Failed',
                              description: error?.message || 'Could not unpin conversation.',
                              variant: 'destructive',
                            });
                          }
                        }}
                        className="w-full h-8 px-3 justify-start text-xs font-medium"
                      >
                        <PinOff className="w-3.5 h-3.5 mr-2" />
                        {tr("Unpin Conversation")}
                      </Button>
                    ) : (
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={(e) => {
                          e.stopPropagation();
                          setShowPinDialog(true);
                        }}
                        className="w-full h-8 px-3 justify-start text-xs font-medium"
                      >
                        <Pin className="w-3.5 h-3.5 mr-2" />
                        {tr("Pin Conversation")}
                      </Button>
                    )}
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={(e) => {
                        e.stopPropagation();
                        setShowAssignDialog(true);
                      }}
                      className="w-full h-8 px-3 justify-start text-xs font-medium"
                    >
                      <Users className="w-3.5 h-3.5 mr-2" />
                      {tr("Assign Agent")}
                    </Button>
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={(e) => {
                        e.stopPropagation();
                        setShowTagDialog(true);
                      }}
                      className="w-full h-8 px-3 justify-start text-xs font-medium"
                    >
                      <Tag className="w-3.5 h-3.5 mr-2" />
                      {tr("Manage Tags")}
                    </Button>
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={(e) => {
                        e.stopPropagation();
                        setShowOnHoldDialog(true);
                      }}
                      className="w-full h-8 px-3 justify-start text-xs font-medium"
                    >
                      <Clock className="w-3.5 h-3.5 mr-2" />
                      {conversation.status === 'onhold' ? 'Remove from Hold' : 'Put on Hold'}
                    </Button>
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={(e) => {
                        e.stopPropagation();
                        dispatch<any>(markUnread(conversation.id));
                        toast({
                          title: 'Marked as Unread',
                          description: 'Conversation marked as unread',
                          className: "bg-orange-100 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 border-orange-600 dark:border-orange-800/30"
                        });
                      }}
                      className="w-full h-8 px-3 justify-start text-xs font-medium"
                    >
                      <EyeOff className="w-3.5 h-3.5 mr-2" />
                      {tr("Mark as Unread")}
                    </Button>
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={(e) => {
                        e.stopPropagation();
                        const contact = (conversation as any).contact;
                        if (contact) {
                          setContactName(contact.name || '');
                          setContactLastname(contact.lastname || '');
                        }
                        setShowEditContactDialog(true);
                      }}
                      className="w-full h-8 px-3 justify-start text-xs font-medium"
                    >
                      <Edit className="w-3.5 h-3.5 mr-2" />
                      {tr("Edit Contact")}
                    </Button>
                  </div>
                </PopoverContent>
              </Popover>
            </div>

            {/* Compact status indicator */}
            <div className={`absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-background shadow-sm ${
              conversation.status === 'resolve' || conversation.status === 'resolved' ? 'bg-green-500' :
              conversation.status === 'onhold' ? 'bg-amber-500' :
              conversation.assigned_to === user?.id ? 'bg-blue-500' :
              conversation.status === 'awaiting' ? 'bg-red-500' :
              conversation.assigned_to ? 'bg-purple-500' :
              'bg-muted-foreground'
            }`}></div>

            {/* Compact unread indicator - blue for real unread messages */}
            {conversation.unreadCount > 0 && (
              <div className="absolute -top-1 -right-1 w-4 h-4 bg-primary rounded-full flex items-center justify-center text-[10px] font-bold text-primary-foreground border border-background">
                {conversation.unreadCount > 9 ? '9+' : conversation.unreadCount}
              </div>
            )}
            {/* Manually marked unread indicator - orange color, only show if no real unread count */}
            {conversation.isManuallyUnread && conversation.unreadCount === 0 && (
              <div className="absolute -top-1 -right-1 w-4 h-4 bg-orange-500 rounded-full flex items-center justify-center text-[10px] font-bold text-white border border-background">
                <div className="w-2 h-2 bg-white rounded-full"></div>
              </div>
            )}
          </div>

          {/* Compact Content Layout */}
          <div className={`flex-1 min-w-0 space-y-0.5 ${conversation.isPinned ? 'pr-6' : 'pr-2'}`}>
            {/* Compact header row */}
            <div className="flex items-center justify-between">
              <h3 className="font-semibold text-foreground truncate text-sm leading-tight">
                <span dangerouslySetInnerHTML={{
                  __html: searchQuery ? highlightText(conversation.customerName, { searchQuery }) : conversation.customerName
                }}
                key={`name-${conversation.id}-${searchQuery}`} />
              </h3>
              <div className="flex items-center gap-1.5 flex-shrink-0">
                {conversation.slaStatus === 'critical' && (
                  <Clock className="w-3 h-3 text-red-500" />
                )}
                <span className="text-xs text-muted-foreground font-medium">
                  {formatListTime(conversation.timestamp)}
                </span>
              </div>
            </div>

            {students.length > 0 && (
              <div className="flex items-center gap-1 overflow-hidden">
                {students.slice(0, 3).map((student: any) => (
                  <Badge
                    key={student.id}
                    variant="outline"
                    className="max-w-[5.75rem] truncate px-1.5 py-0 text-[10px] h-4 bg-cyan-50 text-cyan-700 border-cyan-200 dark:bg-cyan-950/40 dark:text-cyan-300 dark:border-cyan-900/60"
                  >
                    {student.display_name}
                  </Badge>
                ))}
                {students.length > 3 && (
                  <Badge variant="outline" className="px-1.5 py-0 text-[10px] h-4">
                    +{students.length - 3}
                  </Badge>
                )}
              </div>
            )}

            {/* Compact message row */}
            <div className="flex items-center justify-between gap-2">
              <p className="text-xs text-muted-foreground/80 truncate flex-1 leading-snug">
                {conversation.status === 'resolve' || conversation.status === 'resolved' ? (
                  <span className="text-green-600 dark:text-green-400 font-medium">
                    {tr("Resolved:")} {conversation.resolution_code || 'Issue resolved'}
                    {conversation.resolution_summary && ` - ${conversation.resolution_summary}`}
                  </span>
                ) : conversation.status === 'onhold' ? (
                  <span className="text-amber-600 dark:text-amber-400 font-medium">
                    {tr("On Hold:")} {conversation.onhold_reason || 'Conversation on hold'}
                    {conversation.onhold_details && ` - ${conversation.onhold_details}`}
                  </span>
                ) : (
                  <span dangerouslySetInnerHTML={{
                    __html: formatLastMessage(conversation.lastMessage)
                  }}
                  key={`message-${conversation.id}-${searchQuery}`} />
                )}
              </p>

              {/* Inline status indicators */}
              <div className="flex items-center gap-1 flex-shrink-0">
                {conversation.tags.includes('urgent') && (
                  <div className="w-1.5 h-1.5 bg-red-500 rounded-full"></div>
                )}
                {conversation.tags.includes('vip') && (
                  <div className="w-1.5 h-1.5 bg-yellow-500 rounded-full"></div>
                )}
              </div>
            </div>

            {/* Compact footer row */}
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-1">
                <Badge
                  variant="outline"
                  className={`px-1.5 py-0.5 text-[10px] font-medium border h-4 ${conversationTypeColors[departmentName] || conversationTypeColors['default']}`}
                >
                  {departmentName}
                </Badge>

                {/* Display tags */}
                {showInboxTags && conversation.tags && conversation.tags.length > 0 && (
                  <div className="flex items-center gap-1">
                    <Badge
                      variant="secondary"
                      className={`px-1 py-0.5 text-[9px] font-medium h-3 ${getTagColor(conversation.tags[0])} border`}
                    >
                      {conversation.tags[0]}
                    </Badge>
                    {conversation.tags.length > 1 && (
                      <Badge
                        variant="secondary"
                        className="px-1 py-0.5 text-[9px] font-medium h-3"
                      >
                        +{conversation.tags.length - 1}
                      </Badge>
                    )}
                  </div>
                )}
              </div>

              {/* Compact SLA timer */}
              {conversation.slaTimer && conversation.slaTimer !== 'NaNd' && (
                <span className={`text-[10px] font-semibold px-1.5 py-0.5 rounded border h-4 flex items-center ${
                  conversation.slaStatus === 'critical' ? 'text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/50 border-red-200 dark:border-red-800/30' :
                  conversation.slaStatus === 'warning' ? 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800/30' :
                  'text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-950/50 border-green-200 dark:border-green-800/30'
                }`}>
                  {formatRelativeTime(conversation.timestamp)}
                </span>
              )}
      {/* Assign Conversation Dialog */}
      <AssignDialog
        open={showAssignDialog}
        onClose={() => setShowAssignDialog(false)}
        conversationId={conversation.id}
        departmentId={conversation.department_id}
        customerName={conversation.customerName}
      />
            </div>
          </div>
        </div>
      </div>

      <PinConversationDialog
        open={showPinDialog}
        onOpenChange={setShowPinDialog}
        onPin={(duration) => pinConversation(conversation.id, duration)}
        customerName={conversation.customerName}
      />

      <TagManagerDialog
        open={showTagDialog}
        onOpenChange={setShowTagDialog}
        conversationId={conversation.id}
        currentTags={conversation.tags}
        departmentName={departmentName}
      />

      {/* On Hold Dialog */}
      <OnHoldDialog
        open={showOnHoldDialog}
        onClose={() => setShowOnHoldDialog(false)}
        onHoldAction={handleOnHoldAction}
        customerName={conversation.customerName}
        isCurrentlyOnHold={conversation.status === 'onhold'}
      />

      {/* Edit Contact Dialog */}
      <Dialog open={showEditContactDialog} onOpenChange={setShowEditContactDialog}>
        <DialogContent className="sm:max-w-[425px]">
          <DialogHeader>
            <DialogTitle>{tr("Edit Contact Information")}</DialogTitle>
          </DialogHeader>
          <div className="grid gap-4 py-4">
            <div className="grid grid-cols-4 items-center gap-4">
              <Label htmlFor="firstname" className="text-right">
                {tr("First Name")}
              </Label>
              <Input
                id="firstname"
                value={contactName}
                onChange={(e) => setContactName(e.target.value)}
                className="col-span-3"
                placeholder="Enter first name"
              />
            </div>
            <div className="grid grid-cols-4 items-center gap-4">
              <Label htmlFor="lastname" className="text-right">
                {tr("Last Name")}
              </Label>
              <Input
                id="lastname"
                value={contactLastname}
                onChange={(e) => setContactLastname(e.target.value)}
                className="col-span-3"
                placeholder="Enter last name"
              />
            </div>
          </div>
          <DialogFooter className="flex-row gap-2">
            <Button
              variant="outline"
              onClick={() => {
                setShowEditContactDialog(false);
                setContactName('');
                setContactLastname('');
              }}
            >
              <X className="w-4 h-4 mr-2" />
              {tr("Cancel")}
            </Button>
            <Button
              onClick={handleUpdateContact}
              disabled={isUpdatingContact}
            >
              {isUpdatingContact ? (
                <>
                  <div className="w-4 h-4 mr-2 animate-spin rounded-full border-2 border-white border-t-transparent" />
                  {tr("Updating...")}
                </>
              ) : (
                <>
                  <Save className="w-4 h-4 mr-2" />
                  {tr("Update Contact")}
                </>
              )}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
}, (prevProps, nextProps) => {
  // Custom comparison function for React.memo
  // Shallow comparison of primitive props
  if (prevProps.isSelected !== nextProps.isSelected) return false;

  // Deep comparison for conversation object - only check relevant fields
  const prevConv = prevProps.conversation;
  const nextConv = nextProps.conversation;

  return (
    prevConv.id === nextConv.id &&
    prevConv.customerName === nextConv.customerName &&
    prevConv.lastMessage === nextConv.lastMessage &&
    prevConv.timestamp === nextConv.timestamp &&
    prevConv.unreadCount === nextConv.unreadCount &&
    prevConv.status === nextConv.status &&
    prevConv.isPinned === nextConv.isPinned &&
    prevConv.isManuallyUnread === nextConv.isManuallyUnread &&
    JSON.stringify(prevConv.tags) === JSON.stringify(nextConv.tags) &&
    JSON.stringify((prevConv as any).contact?.students || []) === JSON.stringify((nextConv as any).contact?.students || [])
  );
});
