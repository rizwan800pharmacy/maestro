import { tr } from '@/contexts/LanguageContext';
import { showInboxTags } from './inboxUi';
import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { useAppDispatch, useAppSelector, selectDepartments, selectConversationState } from '@/redux/hooks';
import { fetchConversations } from '@/redux/actions/conversationActions';
import { fetchDepartments } from '@/redux/actions/departmentActions';
import { fetchTags } from '@/redux/actions/tagActions';
import { useAuth } from '@/contexts/AuthContext';
import { Search, ArrowUpDown, Check, MessageSquare, Filter, ShoppingCart, Shield, Package, HelpCircle, Users, Clock, Star, ChevronDown, Plus, XCircle, Tag, X } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { NewChatModal } from '@/components/dialogs/NewChatModal';
import { ConversationItem } from './ConversationItem';
import { useChatRedux } from '@/hooks/useChatRedux';
import type { Conversation, Department } from '@/redux/types';
import { useToast } from '@/hooks/use-toast';
import { useVirtualizer } from '@tanstack/react-virtual';
import { debounce } from 'lodash';
import { api } from '@/services/http';
import { useFeatures } from '@/contexts/FeatureContext';

// Icon mapping for departments
const getDepartmentIcon = (slug: string) => {
  const iconMap: Record<string, any> = {
    'new_order': ShoppingCart,
    'insurance': Shield,
    'tracking': Package,
    'support': HelpCircle,
    'inquiry': HelpCircle,
  };
  return iconMap[slug] || HelpCircle;
};

const getDepartmentColor = (slug: string) => {
  const colorMap: Record<string, string> = {
    'new_order': 'text-green-600',
    'insurance': 'text-blue-600',
    'tracking': 'text-orange-600',
    'support': 'text-purple-600',
    'inquiry': 'text-indigo-600',
  };
  return colorMap[slug] || 'text-muted-foreground';
};

const statusFilters = [
  { id: 'all', label: 'All', icon: MessageSquare },
  { id: 'mine', label: 'Mine', icon: Users },
  { id: 'awaiting', label: 'Awaiting', icon: Star },
  { id: 'on-hold', label: 'On Hold', icon: Clock },
  { id: 'awaiting-dept', label: 'Unassigned', icon: HelpCircle },
  { id: 'resolved', label: 'Resolved', icon: Check }
];

export const ConversationList = () => {

    const {
      searchQuery,
      setSearchQuery,
      activeFilter,
      setActiveFilter,
      activeTypes,
      setActiveTypes,
      activeTags,
      setActiveTags,
      selectedConversation,
      conversations
    } = useChatRedux();
    const { user } = useAuth();
    const { hasFeature } = useFeatures();
    const { toast } = useToast();
    const [sortBy, setSortBy] = useState('recent');
    const [selectedItems, setSelectedItems] = useState<number[]>([]);
    const [isDepartmentFilterOpen, setIsDepartmentFilterOpen] = useState(false);
    const [newChatOpen, setNewChatOpen] = useState(false);
    const [templates, setTemplates] = useState<any[]>([]);
    const dispatch = useAppDispatch();

    // Get current user's agent data with backend-calculated counts
    const agents = useAppSelector(state => state.agents.agents);
    const availableTags = useAppSelector((state: any) => state.tags?.tags || []);
    const currentUserAgent = useMemo(() => 
      agents.find(agent => agent.id === user?.id?.toString()),
      [agents, user?.id]
    );

    // Debounced search handler to reduce processing during polls
    const debouncedSetSearchQuery = useCallback(
      debounce((query: string) => {
        setSearchQuery(query);
      }, 300),
      [setSearchQuery]
    );

    // Local search state for immediate UI feedback
    const [localSearchQuery, setLocalSearchQuery] = useState(searchQuery);

    // Sync local search with Redux state
    useEffect(() => {
      setLocalSearchQuery(searchQuery);
    }, [searchQuery]);

    // Handle local search input changes
    const handleSearchChange = useCallback((value: string) => {
      setLocalSearchQuery(value);
      debouncedSetSearchQuery(value);
    }, [debouncedSetSearchQuery]);

    // Virtual scrolling setup - moved after sortedConversations is defined
    const parentRef = React.useRef<HTMLDivElement>(null);

    // Get departments from Redux state using typed selectors
    const departments = useAppSelector(selectDepartments);
    const { loading: departmentsLoading } = useAppSelector(selectConversationState);

   // Fetch departments on component mount - optimized
   useEffect(() => {
     if (departments.length === 0 && !departmentsLoading) {
       dispatch<any>(fetchDepartments());
     }
   }, []); // Only run once on mount

   useEffect(() => {
     if (availableTags.length === 0) {
       dispatch<any>(fetchTags());
     }
   }, [availableTags.length, dispatch]);

   // Department visibility logic based on user role
   const getVisibleDepartments = useMemo(() => {
     if (!user) return [];

     // Admin can see all departments
     if (user.is_admin) {
       return [...departments.map(dept => dept.slug), 'general'];
     }

     // Insurance users can only see their own department
     if (user.department_id) {
       const userDepartment = departments.find(dept => dept.id === user.department_id);
       if (userDepartment?.slug === 'insurance') {
         return ['insurance', 'general'];
       }
     }

     // Other departments can see all except insurance
     return [...departments.filter(dept => dept.slug !== 'insurance').map(dept => dept.slug), 'general'];
   }, [user, departments]);

   // Set default department filter based on user role
   useEffect(() => {
     if (user && departments.length > 0 && getVisibleDepartments.length > 0) {
       // Admin can see all departments - keep current filter
       if (user.is_admin) {
         return;
       }

       // Insurance users are already filtered to only see insurance
       if (user.department_id) {
         const userDepartment = departments.find(dept => dept.id === user.department_id);
         if (userDepartment?.slug === 'insurance') {
           // Insurance users see only their department, no need to set filter
           return;
         }
       }

       // Other department users: set their department as default filter
       if (user.department_id) {
         const userDepartment = departments.find(dept => dept.id === user.department_id);
         if (userDepartment && getVisibleDepartments.includes(userDepartment.slug)) {
           setActiveTypes([userDepartment.slug]);
         }
       }
     }
   }, [user, departments, getVisibleDepartments]);

   // Load templates when new conversation modal opens
   useEffect(() => {
    const loadTemplates = async () => {
      try {
        const templatesData = await api.listTemplates();
        setTemplates(Array.isArray(templatesData) ? templatesData : []);
      } catch (error) {
        toast({
          title: "Failed to load templates",
          description: "Please try again",
          icon: <XCircle className="h-5 w-5 text-red-600" />,
          variant: "destructive"
        });
      }
    };

    if (newChatOpen && templates.length === 0 && hasFeature('PANEL_TEMPLATES')) {
      loadTemplates();
    }
   }, [newChatOpen, templates.length, hasFeature, toast]);

   // Use backend-calculated counts instead of filtering (OPTIMIZED!)
   const conversationTypeCounts = useMemo(() => {
     const counts: Record<string, number> = { all: 0 };

     if (!currentUserAgent?.conversation_counts_by_dept) {
       return counts;
     }

     // Get current department filter
     const currentDeptFilter = activeTypes.length > 0 ? activeTypes[0] : null;

     // If a specific department is selected, use its counts
     if (currentDeptFilter && currentDeptFilter !== 'all') {
       const deptCounts = currentUserAgent.conversation_counts_by_dept[currentDeptFilter];
       if (deptCounts) {
         counts[currentDeptFilter] = deptCounts.all || 0;
         counts.all = deptCounts.all || 0;
       }
     } else {
       // No department filter - sum counts from all visible departments
       getVisibleDepartments.forEach(deptSlug => {
         const deptCounts = currentUserAgent.conversation_counts_by_dept?.[deptSlug];
         if (deptCounts) {
           counts[deptSlug] = deptCounts.all || 0;
           counts.all += deptCounts.all || 0;
         }
       });
     }

     return counts;
   }, [currentUserAgent, activeTypes, getVisibleDepartments]);

    // FULLY OPTIMIZED: Minimal conversation API calls!
    // Agent API (4s polling) provides: all, mine, awaiting, onhold, no_dept conversations
    // Conversation API only needed for: resolved (too many to include in agent API)
    // POLLING: Poll resolved conversations while on the resolved tab
    React.useEffect(() => {
      if (activeFilter === 'resolved') {
        dispatch<any>(fetchConversations());
        
        // Set up polling for resolved conversations (longer interval since they don't change as frequently)
        const pollResolved = setInterval(() => {
          dispatch<any>(fetchConversations());
        }, 10000); // Poll every 10 seconds for resolved tab
        
        return () => clearInterval(pollResolved);
      }
    }, [dispatch, activeFilter]);



  // Enhanced search functionality
  const searchScore = (conversation: Conversation, query: string): number => {
    if (!query) return 1;

    const lowerQuery = query.toLowerCase();
    let score = 0;

    // Name match (highest priority)
    if (conversation.customerName.toLowerCase().includes(lowerQuery)) {
      score += conversation.customerName.toLowerCase().startsWith(lowerQuery) ? 10 : 5;
    }

    // Message content match
    if (conversation.lastMessage.toLowerCase().includes(lowerQuery)) {
      score += 3;
    }

    // Phone number match
    if (conversation.phone && conversation.phone.includes(query)) {
      score += 8;
    }

    // Tag match
    if (conversation.tags.some((tag: string) => tag.toLowerCase().includes(lowerQuery))) {
      score += 4;
    }

    return score;
  };

  // Optimized filtering with early returns and cached computations
  const filteredConversations = useMemo(() => {
    // Early returns for common cases
    if (conversations.length === 0) return [];
    if (!activeFilter && !searchQuery && activeTypes.length === 0 && activeTags.length === 0) {
      // No filters active - just apply visibility rules
      return conversations.filter(conv => {
        const deptSlug = conv.department_id ?
          departments.find(d => d.id === conv.department_id)?.slug || 'general' :
          conv.type?.toLowerCase().replace(/\s+/g, '_') || 'general';
        return getVisibleDepartments.includes(deptSlug);
      });
    }

    // Pre-compute department lookup map once
    const departmentMap = new Map<number, string>(departments.map(dept => [dept.id, dept.slug]));

    // Pre-compute filter conditions for better performance
    const hasSearch = !!searchQuery?.trim();
    const hasDeptFilter = activeFilter !== 'awaiting-dept' && activeTypes.length > 0 && activeTypes[0] !== 'all';
    const hasTagFilter = activeTags.length > 0;
    const userId = user?.id != null ? Number(user.id) : null;

    return conversations.filter(conversation => {
      const isMineConversation = conversation.assigned_to != null && userId != null && Number(conversation.assigned_to) === userId;

      // Fast search check (early return for performance)
      if (hasSearch) {
        const score = searchScore(conversation, searchQuery);
        if (score === 0) return false;
      }

      // Department visibility check:
      // For "mine" filter, always allow conversations assigned to the current user,
      // even if department filter/visibility would otherwise hide them.
      const conversationDepartmentSlug = conversation.department_id && departmentMap.has(conversation.department_id) ?
        departmentMap.get(conversation.department_id)! :
        conversation.type?.toLowerCase().replace(/\s+/g, '_') || 'general';

      if (!(activeFilter === 'mine' && isMineConversation)) {
        if (!getVisibleDepartments.includes(conversationDepartmentSlug)) {
          return false;
        }

        // Department filter
        if (hasDeptFilter && !activeTypes.includes(conversationDepartmentSlug)) {
          return false;
        }
      }

      // Tag filter
      if (hasTagFilter && !activeTags.some(tag => conversation.tags.includes(tag))) {
        return false;
      }

      // Status filters with early returns
      switch (activeFilter) {
        case 'mine':
          if (conversation.status === 'resolve' || conversation.status === 'resolved') return false;
          return conversation.assigned_to != null && userId != null && Number(conversation.assigned_to) === userId;
        case 'awaiting':
          return conversation.status === 'awaiting';
        case 'on-hold':
          return conversation.status === 'onhold';
        case 'resolved':
          return conversation.status === 'resolve' || conversation.status === 'resolved';
        case 'awaiting-dept':
          return conversation.department_id === null;
        case 'all':
        default:
          return conversation.status !== 'resolve' && conversation.status !== 'resolved' && conversation.department_id !== null;
      }
    }).sort((a, b) => {
      // Only sort by search relevance if actually searching
      return hasSearch ? searchScore(b, searchQuery) - searchScore(a, searchQuery) : 0;
    });
  }, [conversations, searchQuery, activeTypes, activeTags, activeFilter, departments, user?.id, getVisibleDepartments]);



  // Optimized sorting with early returns and minimal object creation
  const sortedConversations = useMemo(() => {
    const now = new Date();

    // Early return if no conversations
    if (filteredConversations.length === 0) return [];

    // Process pins and create sorted array in one pass
    const processedConversations = filteredConversations.map(conv => {
      // Handle expired pins inline
      const isPinned = conv.isPinned && conv.pinnedUntil && conv.pinnedUntil >= now;
      return {
        ...conv,
        isPinned,
        pinnedUntil: isPinned ? conv.pinnedUntil : undefined,
        pinnedBy: isPinned ? conv.pinnedBy : undefined
      };
    });

    // Sort with optimized comparison logic
    return processedConversations.sort((a, b) => {
      // Pinned conversations first (most important sort)
      const aPinned = a.isPinned && a.pinnedBy === user?.name;
      const bPinned = b.isPinned && b.pinnedBy === user?.name;

      if (aPinned && !bPinned) return -1;
      if (!aPinned && bPinned) return 1;

      // Secondary sorts only if not pinned or both pinned
      if (sortBy === 'priority') {
        const priorityOrder = { 'critical': 3, 'warning': 2, 'safe': 1 };
        const aPriority = priorityOrder[a.slaStatus as keyof typeof priorityOrder] || 0;
        const bPriority = priorityOrder[b.slaStatus as keyof typeof priorityOrder] || 0;
        if (aPriority !== bPriority) return bPriority - aPriority;
      }

      if (sortBy === 'sla') {
        const getMinutes = (timer: string) => {
          if (!timer) return 0;
          if (timer.includes('h')) return parseInt(timer) * 60;
          return parseInt(timer) || 0;
        };
        const aMinutes = getMinutes(a.slaTimer);
        const bMinutes = getMinutes(b.slaTimer);
        if (aMinutes !== bMinutes) return aMinutes - bMinutes;
      }

      // Default: maintain current order (no-op sort for performance)
      return 0;
    });
   }, [filteredConversations, sortBy, user?.name]);

  // Virtual scrolling setup - now after sortedConversations is defined
  const virtualizer = useVirtualizer({
    count: sortedConversations.length,
    getScrollElement: () => parentRef.current,
    estimateSize: () => 80, // Estimated height per item
    overscan: 5, // Render 5 extra items outside visible area
  });

  const handleSort = () => {
    const newSort = sortBy === 'recent' ? 'priority' : sortBy === 'priority' ? 'sla' : 'recent';
    setSortBy(newSort);
  };

  const handleBulkAction = () => {
    if (selectedItems.length === 0) {
      return; // Just do nothing if no items selected
    }
    // Bulk actions functionality to be implemented
    // This would open a bulk actions menu in a real implementation
  };

  const toggleSelectItem = (id: number) => {
    setSelectedItems(prev => 
      prev.includes(id) ? prev.filter(x => x !== id) : [...prev, id]
    );
  };

  const refreshConversations = () => {
    dispatch<any>(fetchConversations());
  };

  return (
    <div className="flex flex-col h-full w-full bg-card overflow-hidden">
      {/* Header with enhanced typography hierarchy */}
      <div className="flex-shrink-0 px-3 py-2 md:px-4 md:py-4 bg-card border-b border-border relative">
        {/* Subtle gradient overlay */}
        <div className="absolute inset-0 bg-gradient-to-r from-primary/3 to-accent/8 pointer-events-none" />
        <div className="flex items-center justify-between mb-1.5 md:mb-2 relative z-10">
          <div className="flex items-center gap-2">
            <h2 className="hidden md:block text-xl font-semibold text-foreground tracking-tight">{tr("Conversations")}</h2>
            <p className="hidden md:inline-block text-xs text-muted-foreground font-medium">{conversationTypeCounts.all} active</p>
            {hasFeature('PANEL_INBOX') && (
              <Button
                onClick={() => setNewChatOpen(true)}
                className="h-7 px-2 text-xs font-semibold"
              >
                <Plus className="w-3 h-3 mr-1" />
                {tr("New")}
              </Button>
            )}
          </div>
          <div className="hidden md:flex items-center gap-1">
            <Button
              variant="ghost"
              size="sm"
              onClick={handleSort}
              className="h-7 w-7 p-0 hover:bg-muted rounded-md"
              title={`Sort by ${sortBy === 'recent' ? 'priority' : sortBy === 'priority' ? 'SLA' : 'recent'}`}
            >
              <ArrowUpDown className="w-3 h-3" />
            </Button>
          </div>
        </div>
        
        {/* Search + Tags */}
        <div className="mb-1.5 md:mb-2 z-10">
          <div className="flex items-center gap-2">
            <div className="relative flex-1">
              <Search className="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-muted-foreground" />
              <Input
                placeholder={tr("Search chats, contacts, or numbers...")}
                value={localSearchQuery}
                onChange={(e) => handleSearchChange(e.target.value)}
                className="pl-8 h-9 rounded-lg bg-slate-50 border-slate-200"
              />
            </div>

            {showInboxTags && <Popover>
              <PopoverTrigger asChild>
                <Button
                  variant="outline"
                  size="icon"
                  className="h-8 w-8 shrink-0"
                  title="Filter by tags"
                >
                  <Tag className="w-4 h-4" />
                </Button>
              </PopoverTrigger>
              <PopoverContent className="w-64 p-2" align="end">
                <div className="mb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                  {tr("Filter By Tags")}
                </div>
                <div className="flex flex-wrap gap-2">
                  {availableTags.length === 0 ? (
                    <span className="text-xs text-muted-foreground">{tr("No tags available")}</span>
                  ) : (
                    availableTags.map((tag: any) => {
                      const tagName = tag?.name;
                      const isActive = activeTags.includes(tagName);
                      return (
                        <button
                          key={tag?.id ?? tagName}
                          type="button"
                          onClick={() => {
                            setActiveTags(
                              isActive
                                ? activeTags.filter(t => t !== tagName)
                                : [...activeTags, tagName]
                            );
                          }}
                          className={`px-2 py-1 rounded-md text-xs border transition-colors ${
                            isActive
                              ? 'bg-primary text-primary-foreground border-primary'
                              : 'bg-background text-foreground border-border hover:bg-muted'
                          }`}
                        >
                          {tagName}
                        </button>
                      );
                    })
                  )}
                </div>
              </PopoverContent>
            </Popover>}

            {activeTags.length > 0 && (
            <div className="hidden md:flex items-center gap-1 min-w-0 overflow-x-auto whitespace-nowrap">
              {activeTags.map((tag) => (
                <Badge
                  key={tag}
                  variant="secondary"
                  className="h-6 gap-1 px-2 text-[11px] bg-primary/10 text-primary border border-primary/20"
                >
                  <span>{tag}</span>
                  <button
                    type="button"
                    onClick={() => setActiveTags(activeTags.filter(t => t !== tag))}
                    className="inline-flex items-center"
                    title={`Remove ${tag}`}
                  >
                    <X className="w-3 h-3" />
                  </button>
                </Badge>
              ))}
            </div>
          )}
          </div>

          {activeTags.length > 0 && (
            <div className="mt-1 flex md:hidden flex-wrap items-center gap-1">
              {activeTags.map((tag) => (
                <Badge
                  key={tag}
                  variant="secondary"
                  className="h-6 gap-1 px-2 text-[11px] bg-primary/10 text-primary border border-primary/20"
                >
                  <span>{tag}</span>
                  <button
                    type="button"
                    onClick={() => setActiveTags(activeTags.filter(t => t !== tag))}
                    className="inline-flex items-center"
                    title={`Remove ${tag}`}
                  >
                    <X className="w-3 h-3" />
                  </button>
                </Badge>
              ))}
            </div>
          )}
        </div>

        {/* Custom Department Filter - always visible */}
        <Popover open={isDepartmentFilterOpen} onOpenChange={setIsDepartmentFilterOpen}>
          <PopoverTrigger asChild>
            <Button
              variant="outline"
              className="w-full h-9 mt-1 bg-white border-slate-200 text-slate-700 hover:bg-slate-50 hover:text-slate-800 transition-all duration-200 rounded-lg text-sm justify-between relative z-20"
            >
              <div className="flex items-center gap-2 flex-1 min-w-0">
                {(() => {
                  const selectedSlug = activeTypes[0] || 'all';
                  const selectedDepartment = selectedSlug === 'all' ? null : departments.find(dept => dept.slug === selectedSlug);
                  const Icon = selectedDepartment ? getDepartmentIcon(selectedDepartment.slug) : Filter;
                  return (
                    <>
                      <Icon className={`w-4 h-4 flex-shrink-0 ${selectedDepartment ? getDepartmentColor(selectedDepartment.slug) : 'text-slate-500'}`} />
                      <span className="truncate">{selectedDepartment?.name || tr('All Departments')}</span>
                    </>
                  );
                })()}
              </div>
              <ChevronDown className="w-4 h-4 flex-shrink-0 text-slate-500" />
            </Button>
          </PopoverTrigger>
          <PopoverContent className="w-[280px] sm:w-[300px] p-1 bg-card border border-border shadow-xl rounded-lg" align="start">
            <div className="p-2 border-b border-border mb-1">
              <h4 className="text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                {tr("Filter by Department")}
              </h4>
            </div>
            <div className="space-y-1">
              <button
                onClick={() => {
                  setActiveTypes([]);
                  setIsDepartmentFilterOpen(false);
                }}
                className={`w-full flex items-center justify-between p-2 rounded-md text-sm transition-colors duration-200 ${
                  activeTypes.length === 0
                    ? 'bg-primary/10 text-primary'
                    : 'hover:bg-accent/80 hover:text-accent-foreground'
                }`}
              >
                <div className="flex items-center gap-3">
                  <Filter className="w-4 h-4 text-muted-foreground" />
                  <span className="font-medium">{tr("All Departments")}</span>
                </div>
                <Badge
                  variant="secondary"
                  className={`h-5 px-2 text-xs font-medium ${
                    activeTypes.length === 0
                      ? 'bg-primary/20 text-primary'
                      : 'bg-muted/50 text-muted-foreground'
                  }`}
                >
                  {conversationTypeCounts.all || 0}
                </Badge>
              </button>

              {departments.filter(department => getVisibleDepartments.includes(department.slug)).map((department) => {
                const Icon = getDepartmentIcon(department.slug);
                const count = conversationTypeCounts[department.slug] || 0;
                const isSelected = activeTypes.includes(department.slug);

                return (
                  <button
                    key={department.id}
                    onClick={() => {
                      setActiveTypes([department.slug]);
                      setIsDepartmentFilterOpen(false);
                    }}
                    className={`w-full flex items-center justify-between p-2 rounded-md text-sm transition-colors duration-200 ${
                      isSelected
                        ? 'bg-primary/10 text-primary'
                        : 'hover:bg-accent/80 hover:text-accent-foreground'
                    }`}
                  >
                    <div className="flex items-center gap-3">
                      <Icon className={`w-4 h-4 ${getDepartmentColor(department.slug)}`} />
                      <span className="font-medium">{department.name}</span>
                    </div>
                    <Badge
                      variant="secondary"
                      className={`h-5 px-2 text-xs font-medium ${
                        isSelected
                          ? 'bg-primary/20 text-primary'
                          : 'bg-muted/50 text-muted-foreground'
                      }`}
                    >
                      {count}
                    </Badge>
                  </button>
                );
              })}
            </div>
          </PopoverContent>
        </Popover>

        {/* Status Filter Chips */}
         <div className="mt-3 flex gap-1 overflow-x-auto pb-1 relative z-10 max-w-full">
          {statusFilters.map((filter) => {
            const Icon = filter.icon;
            const isActive = activeFilter === filter.id;
            return (
              <button
                key={filter.id}
                onClick={() => {
                  setActiveFilter(filter.id);
                }}
                className={`group flex shrink-0 items-center gap-1.5 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition-colors duration-200 border-b-2 ${
                  isActive
                    ? 'bg-amber-50 text-[#7d622f] border-[#b89758] dark:bg-slate-800 dark:text-blue-200'
                    : 'bg-transparent text-slate-600 border-transparent hover:bg-slate-100 hover:text-slate-800 dark:text-slate-300'
                }`}
              >
                <span className={`inline-flex items-center justify-center w-5 h-5 rounded-full transition-colors ${
                  isActive ? 'bg-amber-100 text-[#7d622f]' : 'bg-transparent'
                }`}>
                  <Icon className="w-3.5 h-3.5" />
                </span>
                <span className="flex-1 text-left truncate">{tr(filter.label)}</span>
                {isActive && (
                  <div
                    onClick={(e) => {
                      e.stopPropagation();
                      handleSort();
                    }}
                    className="md:hidden ml-1 p-0.5 hover:bg-white/20 rounded cursor-pointer"
                    title={`Sort by ${sortBy === 'recent' ? 'priority' : sortBy === 'priority' ? 'SLA' : 'recent'}`}
                  >
                    <ArrowUpDown className="w-3 h-3" />
                  </div>
                )}
                <span className={`px-1.5 py-0.5 rounded-md text-[10px] font-semibold min-w-[18px] text-center transition-colors duration-200 ${
                  isActive
                    ? 'bg-amber-100 text-[#7d622f]'
                    : 'bg-slate-100 text-slate-600'
                }`}>
                  {
                    (() => {
                      const currentDeptFilter = activeTypes.length > 0 && activeTypes[0] !== 'all' ? activeTypes[0] : null;
                      const counts = currentUserAgent?.conversation_counts;
                      const deptCounts = currentDeptFilter ? currentUserAgent?.conversation_counts_by_dept?.[currentDeptFilter] : null;

                      if (filter.id === 'all') return deptCounts ? deptCounts.all || 0 : counts?.all || 0;
                      if (filter.id === 'mine') return deptCounts ? deptCounts.mine || 0 : counts?.mine || 0;
                      if (filter.id === 'awaiting') return deptCounts ? deptCounts.awaiting || 0 : counts?.awaiting || 0;
                      if (filter.id === 'on-hold') return deptCounts ? deptCounts.onhold || 0 : counts?.onhold || 0;
                      if (filter.id === 'resolved') return deptCounts ? deptCounts.resolved || 0 : counts?.resolved || 0;
                      if (filter.id === 'awaiting-dept') return counts?.no_dept || 0;
                      return 0;
                    })()
                  }
                </span>
              </button>
            );
          })}
        </div>
      </div>

      {/* Conversation List - Virtual scrolling implementation */}
      <div ref={parentRef} className="flex-1 overflow-y-auto custom-scrollbar pb-safe">
        {sortedConversations.length === 0 ? (
          <div className="flex items-center justify-center h-48">
            <div className="text-center">
              <MessageSquare className="w-10 h-10 mx-auto mb-3 text-muted-foreground" />
              <p className="text-sm text-foreground">{tr("No conversations found")}</p>
              <p className="text-xs mt-1 text-muted-foreground">{tr("Try adjusting your filters")}</p>
            </div>
          </div>
        ) : (
          <div
            style={{
              height: `${virtualizer.getTotalSize()}px`,
              width: '100%',
              position: 'relative',
            }}
          >
            {virtualizer.getVirtualItems().map((virtualItem) => {
              const conversation = sortedConversations[virtualItem.index];
              return (
                <div
                  key={`conv-${conversation.id}-${virtualItem.index}`}
                  style={{
                    position: 'absolute',
                    top: 0,
                    left: 0,
                    width: '100%',
                    height: `${virtualItem.size}px`,
                    transform: `translateY(${virtualItem.start}px)`,
                  }}
                >
                  <ConversationItem
                    conversation={conversation}
                    isSelected={selectedItems.includes(conversation.id)}
                    onToggleSelect={() => toggleSelectItem(conversation.id)}
                    currentUserId={user?.id}
                  />
                </div>
              );
            })}
          </div>
        )}
      </div>

      {/* Compact Footer with stats */}
      {selectedItems.length > 0 && (
        <div className="px-3 py-2 border-t border-border bg-card shadow-sm backdrop-blur-sm">
          <div className="flex items-center justify-between">
            <span className="text-xs text-foreground">
              <span className="font-medium">{selectedItems.length}</span> {tr("selected")}
            </span>
            <Button 
              variant="ghost" 
              size="sm" 
              className="h-6 px-2 text-xs hover:bg-background rounded-md"
              onClick={() => setSelectedItems([])}
            >
              {tr("Clear")}
            </Button>
          </div>
        </div>
      )}

      <NewChatModal
        open={newChatOpen}
        onClose={() => setNewChatOpen(false)}
        templates={templates}
        onSent={refreshConversations}
      />
    </div>
  );
};

// Memoize component to prevent unnecessary re-renders on every poll
export default React.memo(ConversationList);
