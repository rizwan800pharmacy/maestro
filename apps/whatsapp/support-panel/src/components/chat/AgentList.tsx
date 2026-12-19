import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import {
  Circle,
  ChevronLeft,
  ChevronRight,
  Users,
  ShoppingCart,
  HeadphonesIcon,
  Shield,
  Package,
  HelpCircle,
  MoreVertical,
  CheckCircle,
  Clock,
  Pause
} from 'lucide-react';
import { useToast } from '@/hooks/use-toast';
import { useAuth } from '@/contexts/AuthContext';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { api } from '@/services/http';
import { useDispatch, useSelector } from 'react-redux';
import { updateAgentStatus } from '@/redux/actions/agentActions';

const statusColors = {
  online: 'text-status-online',
  busy: 'text-status-busy',
  away: 'text-status-away',
  offline: 'text-status-offline'
};

const departmentIcons = {
  'new_order': ShoppingCart,
  'insurance': Shield,
  'tracking': Package,
  'support': HeadphonesIcon,
  'inquiry': HelpCircle,
  'default': Users
};

export const AgentList = () => {
  const { toast } = useToast();
  const { user } = useAuth();
  const dispatch = useDispatch();
  // Use Redux state instead of local state
  const agents = useSelector((state: any) => state.agents.agents);
  const departments = useSelector((state: any) => state.departments.departments);
  const loading = useSelector((state: any) => state.agents.loading);
  const [currentDepartmentIndex, setCurrentDepartmentIndex] = useState(0);

  useEffect(() => {
    // Agents are loaded globally in App.tsx, this component just uses Redux state
    // No need for local polling or API calls - agents are managed globally
  }, []);

  // Simple grouping - no complex memoization
  const groupedAgents = React.useMemo(() => {
    if (!agents.length) return [];

    // Fallback: if departments are not loaded yet, still show agents in a single group
    if (!departments.length) {
      return [{
        id: 'all',
        name: 'Team',
        slug: 'team',
        agents: agents,
      }];
    }

    const userDeptId = user?.department_id;
    const isTrue = (value: unknown) => value === true || value === 1 || value === '1';
    const isPrivilegedUser = isTrue(user?.is_admin) || isTrue(user?.is_super_admin);
    const sortedDepartments = [...departments].sort((a, b) => {
      if (a.id === userDeptId) return -1;
      if (b.id === userDeptId) return 1;
      return a.name.localeCompare(b.name);
    });

    return sortedDepartments.map(dept => ({
      ...dept,
      agents: agents.filter(agent => agent.department_id == dept.id) // Use loose equality for string/number comparison
    })).filter(group => isPrivilegedUser || group.agents.length > 0);
  }, [departments, agents, user?.department_id, user?.is_admin, user?.is_super_admin]);

  const currentDepartment = groupedAgents[currentDepartmentIndex] || groupedAgents[0];
  const currentAgents = currentDepartment?.agents || [];

  const handleAgentClick = (agent) => {
    toast({
      title: `${agent.name}`,
      description: `Status: ${agent.status || 'offline'} • ${agent.conversations || 0} active conversations`
    });
  };

  const handleStatusChange = async (agentId: string, newStatus: string) => {

    try {
      await dispatch<any>(updateAgentStatus(agentId, newStatus as 'online' | 'busy' | 'away' | 'offline'));
      toast({
        title: 'Status Updated',
        description: `Agent status changed to ${newStatus}`,
        icon: <CheckCircle className="h-5 w-5 text-blue-600" />,
        className: "border-blue-200 bg-blue-50 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300"
      });
      // No need to refresh - Redux will update the state automatically
    } catch (error) {

      toast({
        title: 'Error',
        description: 'Failed to update agent status',
        variant: 'destructive',
      });
    }
  };

  const navigateDepartment = (direction: 'prev' | 'next') => {
    if (direction === 'prev') {
      setCurrentDepartmentIndex(prev =>
        prev > 0 ? prev - 1 : groupedAgents.length - 1
      );
    } else {
      setCurrentDepartmentIndex(prev =>
        prev < groupedAgents.length - 1 ? prev + 1 : 0
      );
    }
  };

  const getDepartmentIcon = (department: any) => {
    // Try slug first, then name, then default
    const key = (department.slug || department.name || '').toLowerCase();
    const IconComponent = departmentIcons[key as keyof typeof departmentIcons] || departmentIcons.default;
    return IconComponent;
  };

  // Show skeleton only when we truly have no data to render yet
  if ((loading && !agents.length) || (!agents.length && !groupedAgents.length)) {
    return (
      <div className="space-y-3">
        {/* Department Header Skeleton */}
        <div className="flex items-center justify-between p-3 rounded-lg bg-sidebar-accent/30 animate-pulse">
          <div className="flex items-center gap-2">
            <div className="w-5 h-5 bg-sidebar-accent/50 rounded" />
            <div className="h-4 bg-sidebar-accent/50 rounded w-24" />
          </div>
          <div className="flex gap-1">
            <div className="w-6 h-6 bg-sidebar-accent/50 rounded" />
            <div className="w-6 h-6 bg-sidebar-accent/50 rounded" />
          </div>
        </div>
        {/* Agent List Skeleton */}
        <div className="space-y-1.5">
          {[1, 2, 3, 4].map(i => (
            <div key={i} className="flex items-center gap-3 p-2.5 rounded-xl animate-pulse">
              <div className="w-8 h-8 bg-sidebar-accent/50 rounded-full" />
              <div className="flex-1">
                <div className="h-3 bg-sidebar-accent/50 rounded w-20 mb-1" />
                <div className="h-2 bg-sidebar-accent/30 rounded w-16" />
              </div>
            </div>
          ))}
        </div>
      </div>
    );
  }

  const DepartmentIcon = currentDepartment ? getDepartmentIcon(currentDepartment) : Users;
  const isUserDepartment = currentDepartment?.id === user?.department_id;

  return (
    <div className="space-y-3">
      {/* Department Header */}
      {currentDepartment && (
        <div className="flex items-center justify-between p-3 rounded-lg bg-sidebar-accent/30 border border-sidebar-border/20">
          <div className="flex items-center gap-2">
            <DepartmentIcon className="w-5 h-5 text-sidebar-primary" />
            <div>
              <p className="text-sm font-semibold text-sidebar-foreground">
                {isUserDepartment ? 'Your Department' : currentDepartment.name}
              </p>
              {!isUserDepartment && (
                <p className="text-xs text-sidebar-foreground/60">{currentDepartment.name}</p>
              )}
            </div>
          </div>
          <div className="flex items-center gap-1">
            <Button
              variant="ghost"
              size="sm"
              className="h-6 w-6 p-0 hover:bg-sidebar-accent/50"
              onClick={() => navigateDepartment('prev')}
              disabled={groupedAgents.length <= 1}
            >
              <ChevronLeft className="w-4 h-4" />
            </Button>
            <span className="text-xs text-sidebar-foreground/60 min-w-[3ch] text-center">
              {currentDepartmentIndex + 1}/{groupedAgents.length}
            </span>
            <Button
              variant="ghost"
              size="sm"
              className="h-6 w-6 p-0 hover:bg-sidebar-accent/50"
              onClick={() => navigateDepartment('next')}
              disabled={groupedAgents.length <= 1}
            >
              <ChevronRight className="w-4 h-4" />
            </Button>
          </div>
        </div>
      )}

      {/* Agent List */}
      <div className="space-y-1.5">
        {currentAgents.length === 0 ? (
          <div className="text-center py-4 text-sidebar-foreground/60 text-sm">
            {tr("No agents in this department")}
          </div>
        ) : (
          currentAgents.map((agent) => (
            <div
              key={agent.id}
              className="flex items-center gap-3 p-2.5 rounded-xl hover:bg-sidebar-accent/60 transition-all duration-200 group border border-transparent hover:border-sidebar-border/30"
            >
              <div className="relative">
                <Avatar className="w-8 h-8 border border-sidebar-border/40">
                  <AvatarImage src={agent.avatar_url || ''} alt={agent.name} />
                  <AvatarFallback className="bg-gradient-to-br from-sidebar-accent to-sidebar-accent/50 text-xs font-bold text-sidebar-foreground">
                    {agent.name.split(' ').map(n => n[0]).join('')}
                  </AvatarFallback>
                </Avatar>
                <Circle
                  className={`absolute -bottom-0.5 -right-0.5 w-3 h-3 fill-current border-2 border-sidebar rounded-full ${statusColors[(agent.status || 'offline') as keyof typeof statusColors]}`}
                />
              </div>
              <div className="flex-1 min-w-0">
                <p className="text-sm font-semibold text-sidebar-foreground truncate group-hover:text-sidebar-primary transition-colors">
                  {agent.name}
                </p>
                <div className="flex items-center gap-1">
                  <span className={`text-xs capitalize font-medium ${statusColors[(agent.status || 'offline') as keyof typeof statusColors]}`}>
                    {agent.status || 'offline'}
                  </span>
                  <span className="text-xs text-sidebar-foreground/50">•</span>
                  <span className="text-xs text-sidebar-foreground/60">
                    {agent.conversations || 0} active
                  </span>
                </div>
              </div>
              {/* Only show status change dropdown for admins or the current user */}
              {(((user?.is_admin === true || user?.is_admin === 1 || user?.is_admin === '1') || (user?.is_super_admin === true || user?.is_super_admin === 1 || user?.is_super_admin === '1')) || agent.id.toString() === user?.id?.toString()) && (
                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button
                      variant="ghost"
                      size="sm"
                      className="h-6 w-6 p-0 opacity-0 group-hover:opacity-100 transition-opacity"
                    >
                      <MoreVertical className="w-4 h-4" />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end">
                    <DropdownMenuItem
                      onClick={(e) => {
                        e.preventDefault();

                        handleStatusChange(agent.id.toString(), 'online');
                      }}
                      className="flex items-center gap-2"
                    >
                      <CheckCircle className="w-4 h-4 text-green-500" />
                      <span>{tr("Set Online")}</span>
                    </DropdownMenuItem>
                    <DropdownMenuItem
                      onClick={(e) => {
                        e.preventDefault();

                        handleStatusChange(agent.id.toString(), 'busy');
                      }}
                      className="flex items-center gap-2"
                    >
                      <Clock className="w-4 h-4 text-yellow-500" />
                      <span>{tr("Set Busy")}</span>
                    </DropdownMenuItem>
                    <DropdownMenuItem
                      onClick={(e) => {
                        e.preventDefault();

                        handleStatusChange(agent.id.toString(), 'away');
                      }}
                      className="flex items-center gap-2"
                    >
                      <Pause className="w-4 h-4 text-orange-500" />
                      <span>{tr("Set Away")}</span>
                    </DropdownMenuItem>
                    <DropdownMenuItem
                      onClick={(e) => {
                        e.preventDefault();

                        handleStatusChange(agent.id.toString(), 'offline');
                      }}
                      className="flex items-center gap-2"
                    >
                      <Circle className="w-4 h-4 text-gray-500" />
                      <span>{tr("Set Offline")}</span>
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              )}
            </div>
          ))
        )}
      </div>
    </div>
  );
};
