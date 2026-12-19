import { tr } from '@/contexts/LanguageContext';
import { showInboxTags } from './inboxUi';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { 
  MoreVertical, 
  UserCheck, 
  ArrowRightLeft, 
  CheckCircle, 
  Phone,
  Clock,
  Tag,
  Search,
  X,
  User,
  ArrowLeft
} from 'lucide-react';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useToast } from '@/hooks/use-toast';
import { AssignDialog } from '@/components/dialogs/AssignDialog';
import { TransferDialog } from '@/components/dialogs/TransferDialog';
import { ResolveDialog } from '@/components/dialogs/ResolveDialog';
import { TagManagerDialog } from '@/components/dialogs/TagManagerDialog';
import { OnHoldDialog } from '@/components/dialogs/OnHoldDialog';
import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { upsertContact } from '@/redux/actions/customerActions';
import { fetchConversations, setSelectedConversation } from '@/redux/actions/conversationActions';
import { api } from '@/services/http';
import { useAuth } from '@/contexts/AuthContext';
import { useFeatures } from '@/contexts/FeatureContext';
import { startSdkCall } from '@/utils/callSdk';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';

export const MessageThreadHeader = () => {
    const { showCustomerCard, setShowCustomerCard, selectedConversationData, addSystemMessage, messageSearchQuery, setMessageSearchQuery, selectedConversation, resolveConversation } = useChatRedux();
    const dispatch = useAppDispatch();
    const { toast } = useToast();
    const { user } = useAuth();
    const { hasFeature } = useFeatures();
   const [assignDialogOpen, setAssignDialogOpen] = useState(false);
   const [transferDialogOpen, setTransferDialogOpen] = useState(false);
   const [resolveDialogOpen, setResolveDialogOpen] = useState(false);
   const [tagManagerOpen, setTagManagerOpen] = useState(false);
   const [editContactOpen, setEditContactOpen] = useState(false);
   const [onHoldDialogOpen, setOnHoldDialogOpen] = useState(false);
   const [editingName, setEditingName] = useState('');
   const [editingLastname, setEditingLastname] = useState('');
   const [isUpdatingContact, setIsUpdatingContact] = useState(false);
   const [currentTags, setCurrentTags] = useState<string[]>([]);
   const [isSearchOpen, setIsSearchOpen] = useState(false);
   const [messageSearchInput, setMessageSearchInput] = useState('');
   const [isCalling, setIsCalling] = useState(false);

   const headerDisplayName = React.useMemo(() => {
     const conv: any = selectedConversationData || {};
     const contact = conv.contact || {};
     const fullName = [contact.name, contact.lastname].filter(Boolean).join(' ').trim();
     return conv.customerName || fullName || contact.phone_e164 || contact.wa_id || (conv.id ? `Customer #${conv.id}` : 'No Customer Selected');
   }, [selectedConversationData]);

   const headerDisplayPhone = React.useMemo(() => {
     const conv: any = selectedConversationData || {};
     const contact = conv.contact || {};
     return conv.phone || contact.phone_e164 || contact.wa_id || 'No phone';
   }, [selectedConversationData]);

   const headerTimestamp = React.useMemo(() => {
     const conv: any = selectedConversationData || {};
     const source = conv?.last_message_at || conv?.updated_at || conv?.created_at;
     if (!source) return null;
     const date = new Date(source);
     if (Number.isNaN(date.getTime())) return null;
     return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
   }, [selectedConversationData]);

   // Get departments from Redux state for department name lookup
   const departments = useAppSelector((state: any) => state.departments.departments) || [];

   // Determine department name for display
   const getDepartmentName = () => {
     if (!selectedConversationData) return 'Unknown';

     // First priority: Use department_name from API if available
     if (selectedConversationData.department_name && selectedConversationData.department_name.trim()) {
       const apiDeptName = selectedConversationData.department_name.trim();

       // Map "general" to a more user-friendly name
       if (apiDeptName.toLowerCase() === 'general') {
         return 'General Support';
       } else {
         return apiDeptName;
       }
     }
     // Second priority: Lookup by department_id if no department_name
     else if (selectedConversationData.department_id && departments.length > 0) {
       const dept = departments.find(d => d.id === selectedConversationData.department_id);
       if (dept) {
         return dept.name;
       }
     }

     // Final fallback: Use a default department name
     return 'General Support';
   };

  // Update tags when conversation changes
  React.useEffect(() => {
    const newTags = selectedConversationData?.tags || [];
    setCurrentTags(newTags);
  }, [selectedConversationData?.id, selectedConversationData?.tags]);

  // Also update tags when conversation data changes (for when tags are updated via API)
  React.useEffect(() => {
    if (selectedConversationData?.tags) {
      setCurrentTags(selectedConversationData.tags);
    }
  }, [selectedConversationData?.id, selectedConversationData?.tags]);

  // Sync local search input with global messageSearchQuery when it changes externally
   React.useEffect(() => {
     if (!isSearchOpen) {
       setMessageSearchInput(messageSearchQuery || '');
     }
   }, [messageSearchQuery, isSearchOpen]);

  // Determine if current user can resolve this conversation
  const canResolveConversation = React.useMemo(() => {
    if (!selectedConversationData || !user) return false;

    // Conversation is already resolved
    if (selectedConversationData.status === 'resolve' || selectedConversationData.status === 'resolved') {
      return false;
    }

    // Only assigned agent can resolve
    return selectedConversationData.assigned_to === user.id;
  }, [selectedConversationData, user]);

  const handleAssign = (agentId: number, note: string) => {
    const agentName = agentId === 1 ? 'John Smith' : agentId === 2 ? 'Maria Garcia' : 'Ahmed Hassan';
    addSystemMessage(`Conversation assigned to ${agentName}`, 'assigned');
    toast({
      title: "Conversation Assigned",
      description: `Assigned to ${agentName} with note: ${note || 'No additional notes'}`,
      className: "border-purple-200 bg-purple-50 text-purple-800"
    });
  };


  const handleResolve = async (code: string, summary: string) => {
    try {
      // Use the Redux action to resolve the conversation
      await resolveConversation(selectedConversation!, code, summary);

      // Add system message for UI feedback with resolution details
      const resolutionMessage = summary
        ? `Conversation resolved with code: ${code}. Summary: ${summary}`
        : `Conversation resolved with code: ${code}`;
      addSystemMessage(resolutionMessage, 'resolved');

      toast({
        title: "Conversation Resolved",
        description: `Resolution: ${code}${summary ? ` - ${summary}` : ''}`,
        className: "border-green-200 dark:border-green-800/30 bg-green-50 dark:bg-green-950/50 text-green-800 dark:text-green-200"
      });
    } catch (error) {
      toast({
        title: "Resolution Failed",
        description: "Failed to resolve the conversation. Please try again.",
        variant: "destructive"
      });
    }
  };

  const handleUpdateTags = (tags: string[]) => {
    setCurrentTags(tags);
  };

  const handleOnHoldAction = async (action: 'put' | 'remove', reason: string, details?: string) => {
    try {
      if (action === 'put') {
        await api.putOnHold(selectedConversation!, reason, details);
        addSystemMessage(`Conversation put on hold. Reason: ${reason}`, 'onhold');
        toast({
          title: "Conversation On Hold",
          description: `Put on hold with reason: ${reason}`,
          className: "bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-200 border-amber-200 dark:border-amber-800/30"
        });

        // Update Redux state to reflect onhold status
        dispatch({
          type: 'UPDATE_CONVERSATION_SUCCESS',
          payload: {
            id: selectedConversationData?.id,
            status: 'onhold',
            onhold_reason: reason,
            onhold_details: details
          }
        });

        // Refetch conversations to get updated data from backend
        setTimeout(() => {
          dispatch(fetchConversations());
        }, 1000);
      } else {
        await api.removeFromHold(selectedConversation!, reason, details);
        addSystemMessage(`Conversation removed from hold. Reason: ${reason}`, 'onhold');
        toast({
          title: "Conversation Removed from Hold",
          description: `Removed from hold with reason: ${reason}`,
          className: "bg-green-50 dark:bg-green-950/50 text-green-800 dark:text-green-200 border-green-200 dark:border-green-800/30"
        });

        // Update Redux state to reflect normal status (assuming it goes back to awaiting)
        dispatch({
          type: 'UPDATE_CONVERSATION_SUCCESS',
          payload: {
            id: selectedConversationData?.id,
            status: 'awaiting',
            onhold_reason: undefined,
            onhold_details: undefined
          }
        });

        // Refetch conversations to get updated data from backend
        setTimeout(() => {
          dispatch(fetchConversations());
        }, 1000);
      }
    } catch (error) {
      toast({
        title: "Action Failed",
        description: `Failed to ${action === 'put' ? 'put conversation on hold' : 'remove conversation from hold'}. Please try again.`,
        variant: "destructive"
      });
    }
  };

  const handleSearchToggle = () => {
    setIsSearchOpen(!isSearchOpen);
    if (isSearchOpen) {
      setMessageSearchInput(''); // Clear local search when closing
      setMessageSearchQuery(''); // Clear global message search when closing
    }
  };

  const handleCall = async () => {
    const raw = String(headerDisplayPhone || '').trim();
    const dialable = raw.replace(/[^\d+]/g, '');
    if (!dialable) {
      toast({
        title: 'Call unavailable',
        description: 'No valid phone number found for this contact.',
        variant: 'destructive',
      });
      return;
    }

    setIsCalling(true);
    try {
      const runtimeConfig = await api.getCallRuntimeConfig();
      const shouldUseSdk = runtimeConfig?.enabled && runtimeConfig?.mode === 'sdk' && runtimeConfig?.sdk?.enabled;

      if (shouldUseSdk) {
        await startSdkCall(runtimeConfig, dialable, {
          phone: dialable,
          conversation_id: (selectedConversationData as any)?.id || null,
          contact_id: (selectedConversationData as any)?.contact?.id || (selectedConversationData as any)?.contact_id || null,
        });
        toast({
          title: 'Dialer opened',
          description: 'Call started from SDK dialer.',
        });
        return;
      }

      if (runtimeConfig?.enabled && runtimeConfig?.mode === 'tel') {
        window.open(`tel:${dialable}`, '_self');
        return;
      }

      if (runtimeConfig?.fallback_tel !== false) {
        window.open(`tel:${dialable}`, '_self');
        return;
      }

      toast({
        title: 'Call unavailable',
        description: 'Call is not enabled for this workspace configuration.',
        variant: 'destructive',
      });
    } catch (error: any) {
      const message = error?.response?.data?.message || error?.message || 'Unable to open dialer.';
      toast({
        title: 'Call failed',
        description: message,
        variant: 'destructive',
      });
    } finally {
      setIsCalling(false);
    }
  };

  const handleEditContact = async () => {
    if (!editingName.trim() && !editingLastname.trim()) {
      toast({
        title: "Error",
        description: "Please enter at least a name or lastname",
        variant: "destructive"
      });
      return;
    }

    setIsUpdatingContact(true);
    try {
      // Get contact ID from available fields
      let contactId =
        (selectedConversationData as any)?.contact?.id ||
        (selectedConversationData as any)?.contact_id ||
        (selectedConversationData as any)?.contact?.source_id;

      // Fallback: resolve contact by phone when conversation payload is missing contact id
      if (!contactId) {
        const rawPhone = String((selectedConversationData as any)?.phone || '').trim();
        if (rawPhone) {
          const normalizePhone = (value: string) => value.replace(/[^\d]/g, '');
          const needle = normalizePhone(rawPhone);
          const contacts = await api.listContacts();
          const matched = (Array.isArray(contacts) ? contacts : []).find((c: any) => {
            const p1 = normalizePhone(String(c?.phone_e164 || ''));
            const p2 = normalizePhone(String(c?.wa_id || ''));
            return (p1 && (p1 === needle || p1.endsWith(needle) || needle.endsWith(p1))) ||
                   (p2 && (p2 === needle || p2.endsWith(needle) || needle.endsWith(p2)));
          });
          contactId = matched?.id;
        }
      }

      // Final fallback: reload conversations and resolve by current conversation id
      if (!contactId && (selectedConversationData as any)?.id) {
        const response = await api.listConversations();
        const arr = Array.isArray(response?.data?.data)
          ? response.data.data
          : Array.isArray(response?.data)
            ? response.data
            : Array.isArray(response)
              ? response
              : [];
        const freshConversation = arr.find((c: any) => Number(c.id) === Number((selectedConversationData as any)?.id));
        contactId =
          freshConversation?.contact?.id ||
          freshConversation?.contact_id ||
          freshConversation?.contact?.source_id;
      }

      if (!contactId) {
        console.error('Contact ID not found in conversation data');
        toast({
          title: "Error",
          description: "Contact ID not found for this tenant conversation. Please refresh contacts and try again.",
          variant: "destructive"
        });
        return;
      }

      const requestData = {
        name: editingName.trim() || null,
        lastname: editingLastname.trim() || null
      };

      const response = await api.updateContact(contactId, requestData);

      // Update Redux state immediately to reflect changes in UI
      const updatedContact = {
        ...((selectedConversationData as any)?.contact || {}),
        name: editingName.trim() || null,
        lastname: editingLastname.trim() || null
      };

      // Update customerName by combining first and last name
      const updatedCustomerName = [editingName.trim(), editingLastname.trim()]
        .filter(Boolean)
        .join(' ') || (selectedConversationData as any)?.customerName || '';

      // Dispatch action to update conversation data in Redux
      dispatch({
        type: 'UPDATE_CONVERSATION_SUCCESS',
        payload: {
          id: (selectedConversationData as any)?.id,
          customerName: updatedCustomerName,
          contact: updatedContact
        }
      });

      toast({
        title: "Contact Updated",
        description: `Updated contact information successfully`,
        className: "bg-blue-50 dark:bg-blue-950/50 text-blue-800 dark:text-blue-200 border-blue-200 dark:border-blue-800/30"

      });

      setEditContactOpen(false);
      setEditingName('');
      setEditingLastname('');
    } catch (error) {
      console.error('Error updating contact:', error);
      const axiosError = error as any;
      const backendMessage =
        axiosError?.response?.data?.message ||
        axiosError?.response?.data?.error ||
        axiosError?.message ||
        'Failed to update contact information';
      toast({
        title: "Error",
        description: backendMessage,
        variant: "destructive"
      });
    } finally {
      setIsUpdatingContact(false);
    }
  };

  return (
      <div className="bg-background border-b border-border/60 relative z-30">
      {/* Subtle gradient overlay */}
      <div className="absolute inset-0 z-0 bg-gradient-to-r from-primary/6 to-accent/10 pointer-events-none" />
      {/* Main Header */}
      <div className="relative z-10 px-3 md:px-5 py-3">
        <div className="flex items-center justify-between gap-2">
          {/* Mobile Back Button */}
          <Button
            variant="ghost"
            size="sm"
            onClick={() => dispatch(setSelectedConversation(null))}
            className="md:hidden p-2 h-9 w-9 flex-shrink-0"
          >
            <ArrowLeft className="w-5 h-5" />
          </Button>

          {/* Customer Info */}
          <div className="flex items-center gap-2 md:gap-3 min-w-0 flex-1">
            <Avatar className="w-9 h-9 md:w-10 md:h-10 flex-shrink-0">
              <AvatarFallback className="bg-muted text-foreground text-xs md:text-sm font-medium">
                {selectedConversationData?.avatar || 'N/A'}
              </AvatarFallback>
            </Avatar>
            
            <div className="min-w-0 flex-1 flex items-center gap-2">
              <button
                type="button"
                className="font-semibold text-foreground text-sm md:text-base truncate text-left hover:text-primary transition-colors"
                onClick={() => setShowCustomerCard(!showCustomerCard)}
                title="Open customer details"
              >
                {headerDisplayName}
              </button>

              <Badge variant="secondary" className="hidden md:inline-flex text-[10px] px-1.5 py-0.5 h-5 shrink-0">
                {getDepartmentName()}
              </Badge>

              {showInboxTags && hasFeature('PANEL_TAGS') && (
                <Button
                  variant="ghost"
                  size="sm"
                  className="h-7 w-7 p-0 hover:bg-background rounded-md shrink-0"
                  onClick={() => setTagManagerOpen(true)}
                >
                  <Tag className="w-3.5 h-3.5" />
                </Button>
              )}

              {showInboxTags && hasFeature('PANEL_TAGS') && currentTags.length > 0 && (
                <div className="hidden md:flex items-center gap-1 min-w-0 overflow-x-auto whitespace-nowrap max-w-[220px]">
                  {currentTags.slice(0, 3).map((tag) => (
                    <Badge
                      key={tag}
                      variant="secondary"
                      className="h-5 px-1.5 text-[10px] bg-primary/10 text-primary border border-primary/20"
                    >
                      {tag}
                    </Badge>
                  ))}
                  {currentTags.length > 3 && (
                    <Badge
                      variant="secondary"
                      className="h-5 px-1.5 text-[10px] bg-muted text-muted-foreground"
                    >
                      +{currentTags.length - 3}
                    </Badge>
                  )}
                </div>
              )}

            </div>
          </div>

          {/* Quick Actions */}
          <div className="flex items-center gap-1.5 md:gap-2 flex-shrink-0">
            {headerTimestamp && (
              <Badge className="text-xs px-2 py-1 h-7 bg-green-100 dark:bg-green-900/50 text-green-700 dark:text-green-300 border border-green-200 dark:border-green-800 whitespace-nowrap">
                <Clock className="w-3 h-3 mr-1" />
                {headerTimestamp}
              </Badge>
            )}

            <Button
              variant="ghost"
              size="sm"
              className={`h-8 w-8 p-0 shrink-0 ${
                isSearchOpen ? 'bg-muted text-primary' : 'hover:bg-muted'
              }`}
              onClick={handleSearchToggle}
              title="Search messages"
            >
              {isSearchOpen ? <X className="w-4 h-4" /> : <Search className="w-4 h-4" />}
            </Button>

            <Button
              variant="default"
              size="sm"
              className="h-8 px-2 text-xs whitespace-nowrap bg-emerald-600 text-white hover:bg-emerald-700 border-emerald-600 shadow-sm"
              onClick={handleCall}
              disabled={isCalling}
            >
              <Phone className="w-3.5 h-3.5 mr-1" />
              {isCalling ? 'Calling...' : '+ Call'}
            </Button>

            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="sm" className="h-8 w-8 p-0 hover:bg-muted">
                  <MoreVertical className="w-4 h-4" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end" className="bg-popover border shadow-lg min-w-48">
                <DropdownMenuItem
                  onClick={() => canResolveConversation && setResolveDialogOpen(true)}
                  disabled={!canResolveConversation}
                >
                  <CheckCircle className="w-4 h-4 mr-2" />
                  {tr("Resolve")}
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => setAssignDialogOpen(true)}>
                  <UserCheck className="w-4 h-4 mr-2" />
                  {tr("Assign to Agent")}
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => setTransferDialogOpen(true)}>
                  <ArrowRightLeft className="w-4 h-4 mr-2" />
                  {tr("Transfer Queue")}
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem onClick={() => setOnHoldDialogOpen(true)}>
                  <Clock className="w-4 h-4 mr-2" />
                  {selectedConversationData?.status === 'onhold' ? 'Remove from Hold' : 'Put on Hold'}
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => {
                  // Pre-populate with current contact data if available
                  const contact = (selectedConversationData as any)?.contact;
                  if (contact) {
                    setEditingName(contact.name || '');
                    setEditingLastname(contact.lastname || '');
                  } else {
                    // Fallback to customer name if no contact data
                    setEditingName(headerDisplayName || '');
                    setEditingLastname('');
                  }
                  setEditContactOpen(true);
                }}>
                  <User className="w-4 h-4 mr-2" />
                  {tr("Edit Contact")}
                </DropdownMenuItem>
                {showInboxTags && hasFeature('PANEL_TAGS') && (
                  <DropdownMenuItem onClick={() => setTagManagerOpen(true)}>
                    <Tag className="w-4 h-4 mr-2" />
                    {tr("Manage Tags")}
                  </DropdownMenuItem>
                )}
              </DropdownMenuContent>
            </DropdownMenu>
          </div>
        </div>
      </div>

      {/* Search Bar */}
      {isSearchOpen && (
        <div className="relative z-10 px-4 py-2 border-b border-border bg-muted/30">
          <Input
            placeholder="Search messages..."
            value={messageSearchInput}
            onChange={(e) => {
              setMessageSearchInput(e.target.value);
              setMessageSearchQuery(e.target.value);
            }}
            className="h-8 text-base"
            autoFocus
          />
        </div>
      )}

      {/* Dialogs */}
      <AssignDialog
  open={assignDialogOpen}
  onClose={() => setAssignDialogOpen(false)}
  conversationId={selectedConversationData?.id}
  departmentId={selectedConversationData?.department_id}
  customerName={headerDisplayName || 'Unknown Customer'}
      />
      
      <TransferDialog
        open={transferDialogOpen}
        onClose={() => setTransferDialogOpen(false)}
        conversationId={selectedConversation || 0}
        customerName={headerDisplayName || 'Unknown Customer'}
        currentDepartmentId={selectedConversationData?.department_id}
      />
      
      <ResolveDialog
        open={resolveDialogOpen}
        onClose={() => setResolveDialogOpen(false)}
        onResolve={handleResolve}
        customerName={headerDisplayName || 'Unknown Customer'}
      />
      
      {showInboxTags && hasFeature('PANEL_TAGS') && (
        <TagManagerDialog
          open={tagManagerOpen}
          onClose={() => setTagManagerOpen(false)}
          conversationId={selectedConversation}
          currentTags={currentTags}
          departmentName={getDepartmentName()}
          onUpdateTags={handleUpdateTags}
        />
      )}

      <OnHoldDialog
        open={onHoldDialogOpen}
        onClose={() => setOnHoldDialogOpen(false)}
        onHoldAction={handleOnHoldAction}
        customerName={headerDisplayName || 'Unknown Customer'}
        isCurrentlyOnHold={selectedConversationData?.status === 'onhold'}
      />

      {/* Edit Contact Dialog */}
      <Dialog open={editContactOpen} onOpenChange={setEditContactOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{tr("Edit Contact")}</DialogTitle>
            <DialogDescription>
              {tr("Update the contact information for")} {headerDisplayPhone}
            </DialogDescription>
          </DialogHeader>
          <div className="grid gap-4 py-4">
            <div className="grid gap-2">
              <Label htmlFor="contact-name">{tr("First Name")}</Label>
              <Input
                id="contact-name"
                value={editingName}
                onChange={(e) => setEditingName(e.target.value)}
                placeholder="Enter first name"
              />
            </div>
            <div className="grid gap-2">
              <Label htmlFor="contact-lastname">{tr("Last Name")}</Label>
              <Input
                id="contact-lastname"
                value={editingLastname}
                onChange={(e) => setEditingLastname(e.target.value)}
                placeholder="Enter last name"
              />
            </div>
          </div>
          <DialogFooter className="flex-row gap-2">
            <Button
              variant="outline"
              onClick={() => {
                setEditContactOpen(false);
                setEditingName('');
                setEditingLastname('');
              }}
            >
              {tr("Cancel")}
            </Button>
            <Button
              onClick={handleEditContact}
              disabled={isUpdatingContact || (!editingName.trim() && !editingLastname.trim())}
            >
              {isUpdatingContact ? (
                <>
                  <div className="w-4 h-4 mr-2 animate-spin rounded-full border-2 border-white border-t-transparent" />
                  {tr("Updating...")}
                </>
              ) : (
                'Save Contact'
              )}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
};
