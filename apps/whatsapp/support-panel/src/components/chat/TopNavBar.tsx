import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect } from 'react';
import { Settings, User, Users, LogIn, LogOut, CircleDot, Eye, ChevronDown, CheckCircle, XCircle, LogOut as LogOutIcon, Search, X, Copy, Check, SlidersHorizontal, BarChart3, UserRound, Building2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { AgentList } from './AgentList';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/hooks/use-toast';
import { Link, useNavigate } from 'react-router-dom';
import { api } from '@/services/http';
import { Shield } from 'lucide-react';
import { useDispatch, useSelector } from 'react-redux';
import { updateAgentStatus, fetchAllAgents } from '@/redux/actions/agentActions';
import type { RootState } from '@/redux/store';
import { useChatShortcutsHook } from '@/hooks/useKeyboardShortcuts';
import { VehicleFinder } from './VehicleFinder';
import { branding } from '@/config/branding';

export const TopNavBar = ({ onConversationRefresh }: { onConversationRefresh?: () => void }) => {
  const { user, logout, tenantName, tenantPlanDetails } = useAuth();
  const { toast } = useToast();
  const navigate = useNavigate();
  const dispatch = useDispatch();
  const agents = useSelector((state: RootState) => state.agents?.agents || []);
  const [userDepartmentName, setUserDepartmentName] = useState('Agent');
  // Keyboard shortcuts
  useChatShortcutsHook({
    onNewChat: () => {},
    onToggleTheme: () => {}, // Not implemented
    onFocusSearch: () => {},
    onEscape: () => {
      // Close any open dialogs/modals
    }
  });

  // Load department name and sync user status from Redux
  React.useEffect(() => {
    const loadData = async () => {
      try {
        // Load department name
        if (user?.department_id) {
          const deptsResponse = await api.listDepartments();
          const departments = deptsResponse?.data || deptsResponse || [];
          const department = Array.isArray(departments) ? departments.find(dept => dept.id === user.department_id) : null;
          setUserDepartmentName(department ? department.name : 'Agent');
        }
      } catch (error) {
        setUserDepartmentName('Agent');
      }
    };
    loadData();
  }, [user?.id, user?.department_id]);

  // Sync user status from Redux agents state
  React.useEffect(() => {
    if (user?.id && Array.isArray(agents)) {
      const currentUserAgent = agents.find(agent => agent.id.toString() === user.id.toString());
      if (currentUserAgent?.status) {
        setUserStatus(currentUserAgent.status as 'online' | 'away' | 'busy' | 'offline');
      }
    }
  }, [agents, user?.id]);

  // Agents are now loaded globally in App.tsx - no need to fetch here
  const [userStatus, setUserStatus] = useState<'online' | 'away' | 'busy' | 'offline'>('online');
  const isPrivilegedUser =
    user?.is_admin === true || user?.is_admin === 1 || user?.is_admin === '1' ||
    user?.is_super_admin === true || user?.is_super_admin === 1 || user?.is_super_admin === '1';

  const handleLogout = async () => {
    try {
      await logout();
      toast({
        title: "Logged Out",
        description: "You have been successfully logged out",
        icon: <LogOutIcon className="h-5 w-5 text-amber-600" />,
        className: "border-amber-300 bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300"
      });
    } catch (error: any) {
      toast({
        title: "Logout Error",
        description: error.message || "Failed to logout",
        icon: <XCircle className="h-5 w-5 text-red-600" />,
        variant: "destructive"
      });
    }
  };

  const handleStatusChange = async (status: 'online' | 'away' | 'busy' | 'offline') => {
    if (!user?.id) {
      toast({
        title: "Error",
        description: "User not found",
        icon: <XCircle className="h-5 w-5 text-red-600" />,
        variant: "destructive"
      });
      return;
    }

    try {
      
      await dispatch<any>(updateAgentStatus(user.id.toString(), status));

      // Update local state immediately for UI responsiveness
      setUserStatus(status);

      toast({
        title: "Status Updated",
        description: `Status changed to ${status}`,
        icon: <CheckCircle className="h-5 w-5 text-blue-600" />,
        className: "border-blue-200 bg-blue-50 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300"
      });

      // Redux will automatically update the state, no manual refresh needed

    } catch (error) {
      
      toast({
        title: "Error",
        description: "Failed to update status",
        icon: <XCircle className="h-5 w-5 text-red-600" />,
        variant: "destructive"
      });
    }
  };

  const handleViewAnalytics = () => {
    navigate('/analytics');
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'online': return 'text-green-500';
      case 'away': return 'text-yellow-500';
      case 'busy': return 'text-red-500';
      case 'offline': return 'text-gray-500';
      default: return 'text-gray-500';
    }
  };

  const getStatusLabel = (status: string) => {
    return status.charAt(0).toUpperCase() + status.slice(1);
  };

  return (
    <TooltipProvider>
      <div
        className="h-16 bg-white border-b border-slate-200 px-3 md:px-6 flex items-center justify-between relative overflow-hidden"
        style={{ paddingTop: 'env(safe-area-inset-top)' }}
      >
        {/* Left Section - Logo */}
        <div className="flex items-center gap-1 md:gap-6 relative z-10 flex-1 min-w-0">
          {/* Logo */}
          <div className="flex items-center gap-2 md:gap-3 flex-shrink-0">
            <div className="w-24 md:w-32 h-11 flex items-center justify-center rounded-md bg-slate-900 px-2">
              <img
                src={branding.appLogoUrl}
                alt={branding.appName}
                className="w-full h-full object-contain"
              />
            </div>
            <div className="hidden md:block border-l border-slate-200 pl-4">
              <p className="text-sm font-semibold text-slate-900">{tenantName || branding.appName}</p>
              <p className="text-[11px] text-slate-600 font-medium tracking-wide">{tr('Live Workspace')}</p>
            </div>
          </div>

        </div>

        {/* Right Section - Actions and Analytics */}
        <div className="flex items-center gap-2 md:gap-3 relative z-10 ml-2">
          <VehicleFinder />
          <span className="hidden xl:inline-flex items-center rounded-full bg-white border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700">
            {tr("Maestro Workspace")}
          </span>

          {/* Profile Dropdown */}
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="ghost" size="sm" aria-label={tr("Open team menu")} className="h-9 w-9 p-0 hover:bg-accent transition-all duration-200 rounded-full relative">
                <Avatar className="h-7 w-7">
                  <AvatarImage src={user?.avatar_url || ''} alt={user?.name || 'User'} />
                  <AvatarFallback className="bg-primary/10 text-primary text-xs font-semibold">
                    {user?.name ? user.name.split(' ').map((n: string) => n[0]).join('').slice(0, 2).toUpperCase() : 'U'}
                  </AvatarFallback>
                </Avatar>
                {/* Status Indicator */}
                <div className={`absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-background ${
                  userStatus === 'online' ? 'bg-green-500' :
                  userStatus === 'away' ? 'bg-yellow-500' :
                  userStatus === 'busy' ? 'bg-red-500' :
                  'bg-gray-400'
                }`} />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80 bg-white border border-[#e7e2d5] shadow-2xl rounded-2xl overflow-hidden p-0">
              {/* User Info Header */}
              <div className="px-5 py-5 bg-gradient-to-br from-[#17231d] to-[#28392c] text-white">
                <div className="text-[10px] uppercase tracking-[0.16em] text-[#d8bd83] mb-4 flex items-center gap-2">
                  <Building2 className="h-3 w-3" /> {tr("Maestro team workspace")}
                </div>
                <div className="flex items-center gap-3">
                  <Avatar className="h-10 w-10">
                    <AvatarImage src={user?.avatar_url || ''} alt={user?.name || 'User'} />
                    <AvatarFallback className="bg-[#d8bd83] text-[#1b231e] text-sm font-semibold">
                      {user?.name ? user.name.split(' ').map((n: string) => n[0]).join('').slice(0, 2).toUpperCase() : 'U'}
                    </AvatarFallback>
                  </Avatar>
                  <div className="flex-1 min-w-0">
                    <p className="text-sm font-semibold text-white">{user?.name || 'User'}</p>
                    <p className="text-xs text-[#c7d0be]">{user?.email || ''}</p>
                    <p className="text-xs text-[#c7d0be]">{userDepartmentName}</p>
                  </div>
                  <span className={`text-[10px] px-2 py-1 rounded-full border ${
                    userStatus === 'online' ? 'bg-green-50 text-green-700 border-green-200' :
                    userStatus === 'away' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                    userStatus === 'busy' ? 'bg-red-50 text-red-700 border-red-200' :
                    'bg-slate-100 text-slate-600 border-slate-200'
                  }`}>
                    {tr(getStatusLabel(userStatus))}
                  </span>
                </div>
              </div>

              {/* Menu Items - Show for admin/super-admin users */}
              <DropdownMenuItem asChild className="cursor-pointer px-5 py-3">
                <Link to="/profile">
                  <UserRound className="h-4 w-4 mr-3 text-[#a47e38]" />
                  {tr("My profile")}
                </Link>
              </DropdownMenuItem>

              {isPrivilegedUser && (
                <DropdownMenuItem onClick={handleViewAnalytics} className="cursor-pointer px-5 py-3">
                  <BarChart3 className="h-4 w-4 mr-3 text-[#a47e38]" />
                  {tr("Performance overview")}
                </DropdownMenuItem>
              )}

              {/* Admin Link */}
              {isPrivilegedUser && (
                <DropdownMenuItem asChild className="cursor-pointer px-5 py-3">
                  <Link to="/admin">
                    <SlidersHorizontal className="h-4 w-4 mr-3 text-[#a47e38]" />
                    {tr("Team settings")}
                  </Link>
                </DropdownMenuItem>
              )}

              {/* Status Submenu */}
              <DropdownMenu>
                <DropdownMenuTrigger asChild>
                  <DropdownMenuItem className="cursor-pointer justify-between px-5 py-3">
                    <div className="flex items-center">
                      <CircleDot className={`h-4 w-4 mr-2 ${getStatusColor(userStatus)}`} />
                      {tr("Status:")} {tr(getStatusLabel(userStatus))}
                    </div>
                    <ChevronDown className="h-3 w-3" />
                  </DropdownMenuItem>
                </DropdownMenuTrigger>
                <DropdownMenuContent side="left" className="w-32">
                  <DropdownMenuItem onClick={() => handleStatusChange('online')} className="cursor-pointer">
                    <CircleDot className="h-3 w-3 mr-2 text-green-500" />
                    {tr("Online")}
                  </DropdownMenuItem>
                  <DropdownMenuItem onClick={() => handleStatusChange('away')} className="cursor-pointer">
                    <CircleDot className="h-3 w-3 mr-2 text-yellow-500" />
                    {tr("Away")}
                  </DropdownMenuItem>
                  <DropdownMenuItem onClick={() => handleStatusChange('busy')} className="cursor-pointer">
                    <CircleDot className="h-3 w-3 mr-2 text-red-500" />
                    {tr("Busy")}
                  </DropdownMenuItem>
                  <DropdownMenuItem onClick={() => handleStatusChange('offline')} className="cursor-pointer">
                    <CircleDot className="h-3 w-3 mr-2 text-gray-500" />
                    {tr("Offline")}
                  </DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>

              <DropdownMenuSeparator />

              {/* Logout */}
              <DropdownMenuItem onClick={handleLogout} className="cursor-pointer px-5 py-3 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20">
                <LogOut className="h-4 w-4 mr-2" />
                {tr("Logout")}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>

          {/* Settings */}
          <Tooltip delayDuration={200}>
            <TooltipTrigger asChild>
              <Link to="/settings">
                <Button variant="ghost" size="sm" className="h-9 w-9 p-0 hover:bg-accent transition-smooth hidden">
                  <Settings className="w-4 h-4" />
                </Button>
              </Link>
            </TooltipTrigger>
            <TooltipContent>
              <p>{tr("Settings")}</p>
            </TooltipContent>
          </Tooltip>
        </div>
      </div>

    </TooltipProvider>
  );
};
