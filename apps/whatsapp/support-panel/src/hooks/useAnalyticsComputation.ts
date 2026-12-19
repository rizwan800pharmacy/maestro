import { useMemo } from 'react';
import { DateRange } from 'react-day-picker';

interface AnalyticsData {
  conversations: any[];
  agents: any[];
  departments: any[];
  timeoutData: any[];
  assignmentData: any[];
  transferData: any[];
  agentAnalytics: any;
  selectedDepartment: string;
  dateRange: DateRange | undefined;
  selectedAssignmentType: string;
  selectedTransferType: string;
}

export const useAnalyticsComputation = ({
  conversations,
  agents,
  departments,
  timeoutData,
  assignmentData,
  transferData,
  agentAnalytics,
  selectedDepartment,
  dateRange,
  selectedAssignmentType,
  selectedTransferType
}: AnalyticsData) => {
  const emptyAnalytics = {
    totalConversations: 0,
    activeConversations: 0,
    resolvedConversations: 0,
    statusCounts: {
      open: 0,
      awaiting: 0,
      onhold: 0,
      'awaiting-dept': 0,
      resolve: 0,
    },
    agentWorkload: [],
    agentStatusCounts: {
      online: 0,
      busy: 0,
      away: 0,
      offline: 0,
    },
    departmentCounts: {},
    recentActivity: [],
    conversationTypes: [],
    weeklyStats: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((day) => ({
      day,
      handled: 0,
      resolved: 0,
      assigned: 0,
      transferred: 0,
    })),
    monthlyStats: [],
    agentsOnline: 0,
    agentsOffline: 0,
    agentsAway: 0,
    agentsBusy: 0,
    filteredAgentAnalytics: [],
  };

  // Filter data by date range and assignment type
  const filteredAssignmentData = useMemo(() => {
    let filtered = assignmentData;

    // Filter by date range
    if (dateRange && (dateRange.from || dateRange.to)) {
      filtered = filtered.filter(item => {
        const itemDate = new Date(item.created_at);
        const fromDate = dateRange.from ? new Date(new Date(dateRange.from).setHours(0, 0, 0, 0)) : null;
        const toDate = dateRange.to ? new Date(new Date(dateRange.to).setHours(23, 59, 59, 999)) : null;

        if (fromDate && toDate) {
          return itemDate >= fromDate && itemDate <= toDate;
        } else if (fromDate) {
          return itemDate >= fromDate;
        } else if (toDate) {
          return itemDate <= toDate;
        }
        return true;
      });
    }

    // Filter by assignment type
    if (selectedAssignmentType !== 'all') {
      filtered = filtered.filter(item => {
        let type = item.body || 'Unknown';
        // Categorize types better - treat any non-system type as Manual Transfer
        if (type === 'dept_select_timeout') type = 'Department Selection Timeout';
        else if (type === 'no_reply_timeout') type = 'No Reply Timeout';
        else if (type === 'dept_selected') type = 'Department Selected';
        else if (type.includes('Can you check this customer') || type === 'Unknown' || (type !== 'dept_select_timeout' && type !== 'no_reply_timeout' && type !== 'dept_selected')) {
          type = 'Manual Transfer';
        }

        return type === selectedAssignmentType;
      });
    }

    return filtered;
  }, [assignmentData, dateRange, selectedAssignmentType]);

  const filteredTransferData = useMemo(() => {
    let filtered = transferData;

    // Filter by date range
    if (dateRange && (dateRange.from || dateRange.to)) {
      filtered = filtered.filter(item => {
        const itemDate = new Date(item.created_at);
        const fromDate = dateRange.from ? new Date(new Date(dateRange.from).setHours(0, 0, 0, 0)) : null;
        const toDate = dateRange.to ? new Date(new Date(dateRange.to).setHours(23, 59, 59, 999)) : null;

        if (fromDate && toDate) {
          return itemDate >= fromDate && itemDate <= toDate;
        } else if (fromDate) {
          return itemDate >= fromDate;
        } else if (toDate) {
          return itemDate <= toDate;
        }
        return true;
      });
    }

    // Filter by transfer type
    if (selectedTransferType !== 'all') {
      filtered = filtered.filter(item => {
        let type = item.metadata?.reason || 'Unknown';
        // Categorize types to match dropdown options
        if (type === 'Specialist knowledge needed') type = 'Specialist Knowledge';
        else if (type === 'Dummy Department') type = 'Department Transfer';
        else if (type === 'Other') type = 'Other Reasons';
        // Keep other types as-is to match dropdown

        return type === selectedTransferType;
      });
    }

    return filtered;
  }, [transferData, dateRange, selectedTransferType]);

  // Compute analytics from real data
  const analytics = useMemo(() => {
    const safeConversations = Array.isArray(conversations) ? conversations : [];
    const safeAgents = Array.isArray(agents) ? agents : [];
    const safeDepartments = Array.isArray(departments) ? departments : [];

    if (!safeConversations.length && !safeAgents.length) {
      return emptyAnalytics;
    }

    // Filter conversations by date range first
    let dateFilteredConversations = safeConversations;
    if (dateRange && (dateRange.from || dateRange.to)) {
      dateFilteredConversations = safeConversations.filter(conv => {
        if (!conv.timestamp) return false;
        const convDate = new Date(conv.timestamp);
        const fromDate = dateRange.from ? new Date(new Date(dateRange.from).setHours(0, 0, 0, 0)) : null;
        const toDate = dateRange.to ? new Date(new Date(dateRange.to).setHours(23, 59, 59, 999)) : null;

        if (fromDate && toDate) {
          return convDate >= fromDate && convDate <= toDate;
        } else if (fromDate) {
          return convDate >= fromDate;
        } else if (toDate) {
          return convDate <= toDate;
        }
        return true;
      });
    }

    // Filter conversations by selected department
    const filteredConversations = selectedDepartment === 'all'
      ? dateFilteredConversations
      : dateFilteredConversations.filter(conv => conv.department_name === selectedDepartment);

    // Conversation metrics
    const totalConversations = filteredConversations.length;
    const activeConversations = filteredConversations.filter(conv =>
      conv.status !== 'resolve' && conv.status !== 'resolved'
    ).length;
    const resolvedConversations = filteredConversations.filter(conv =>
      conv.status === 'resolve' || conv.status === 'resolved'
    ).length;

    // Status breakdown - include all possible statuses even if count is 0
    const statusCounts = filteredConversations.reduce((acc, conv) => {
      acc[conv.status] = (acc[conv.status] || 0) + 1;
      return acc;
    }, {} as Record<string, number>);

    // Calculate special statuses that aren't stored in the status field
    const awaitingDeptCount = filteredConversations.filter(conv => conv.department_id === null).length;

    // Define all possible conversation statuses to ensure we show them even with 0 count
    // Excluding 'mine' as it's user-specific and not relevant for admin overview
    const allPossibleStatuses = ['open', 'awaiting', 'onhold', 'awaiting-dept', 'resolve'];
    const completeStatusCounts: Record<string, number> = {};
    allPossibleStatuses.forEach(status => {
      if (status === 'awaiting-dept') {
        completeStatusCounts[status] = awaitingDeptCount;
      } else {
        completeStatusCounts[status] = statusCounts[status] || 0;
      }
    });

    // Filter timeout data by date range
    let filteredTimeoutData = timeoutData;
    if (dateRange && (dateRange.from || dateRange.to)) {
      filteredTimeoutData = timeoutData.filter(timeout => {
        const timeoutDate = new Date(timeout.created_at);
        const fromDate = dateRange.from ? new Date(new Date(dateRange.from).setHours(0, 0, 0, 0)) : null;
        const toDate = dateRange.to ? new Date(new Date(dateRange.to).setHours(23, 59, 59, 999)) : null;

        if (fromDate && toDate) {
          return timeoutDate >= fromDate && timeoutDate <= toDate;
        } else if (fromDate) {
          return timeoutDate >= fromDate;
        } else if (toDate) {
          return timeoutDate <= toDate;
        }
        return true;
      });
    }

    // Count timeouts per agent (assigned_from_id is the agent who didn't reply)
    const timeoutCounts = filteredTimeoutData.reduce((acc, timeout) => {
      const agentId = timeout.metadata?.assigned_from_id?.toString();
      if (agentId) {
        acc[agentId] = (acc[agentId] || 0) + 1;
      }
      return acc;
    }, {} as Record<string, number>);

    // Filter agents by selected department
    const filteredAgents = selectedDepartment === 'all'
      ? safeAgents
      : agents.filter(agent => {
          const agentDepartment = safeDepartments.find(dept => dept.id === agent.department_id);
          return agentDepartment?.name === selectedDepartment;
        });

    // Filter out admin agents
    const nonAdminAgents = filteredAgents.filter(agent => !['Dr Kheloud', 'Mr Hussain'].includes(agent.name));

    // Agent workload
    const agentWorkload = nonAdminAgents.map(agent => {
      const agentConversations = filteredConversations.filter(conv =>
        conv.assigned_to?.toString() === agent.id?.toString()
      );
      const activeConversations = agentConversations.filter(conv =>
        conv.status !== 'resolve' && conv.status !== 'resolved'
      ).length;
      const resolvedConversations = agentConversations.filter(conv =>
        conv.status === 'resolve' || conv.status === 'resolved'
      ).length;
      const timeouts = timeoutCounts[agent.id?.toString()] || 0;

      // Calculate performance metrics
      const totalHandled = resolvedConversations + timeouts; // Conversations that reached resolution or timed out
      const performanceRate = totalHandled > 0 ? (resolvedConversations / totalHandled) * 100 : 0;
      const timeoutPercentage = totalHandled > 0 ? (timeouts / totalHandled) * 100 : 0;

      return {
        id: agent.id,
        name: agent.name || 'Unknown Agent',
        totalConversations: agentConversations.length, // Active + Resolved
        activeConversations,
        resolvedConversations,
        timeouts,
        performanceRate: Math.round(performanceRate),
        timeoutPercentage: Math.round(timeoutPercentage),
        status: agent.status || agent.presence || 'offline'
      };
    });

    // Agent status distribution (filtered by department and excluding admins)
    const agentStatusCounts = nonAdminAgents.reduce((acc, agent) => {
      const status = agent.status || agent.presence || 'offline';
      acc[status] = (acc[status] || 0) + 1;
      return acc;
    }, {} as Record<string, number>);

    // Ensure all possible statuses are included (even with 0 count)
    const allStatuses = ['online', 'busy', 'away', 'offline'];
    const completeAgentStatusCounts: Record<string, number> = {};
    allStatuses.forEach(status => {
      completeAgentStatusCounts[status] = agentStatusCounts[status] || 0;
    });

    // Department distribution
    const departmentCounts = safeConversations.reduce((acc, conv) => {
      const deptName = conv.department_name || 'Unassigned';
      acc[deptName] = (acc[deptName] || 0) + 1;
      return acc;
    }, {} as Record<string, number>);

    // Recent activity (last 10 conversations by timestamp)
    const recentActivity = filteredConversations
      .filter(conv => conv.timestamp)
      .sort((a, b) => new Date(b.timestamp).getTime() - new Date(a.timestamp).getTime())
      .slice(0, 10)
      .map(conv => {
        // Find assigned agent
        const assignedAgent = agents.find(agent => agent.id?.toString() === conv.assigned_to?.toString());
        const agentName = assignedAgent?.name || 'Unassigned';

        return {
          action: `${conv.status === 'resolve' || conv.status === 'resolved' ? 'Resolved' : 'Updated'} conversation with ${conv.customerName || conv.phone || 'customer'}`,
          agent: agentName,
          department: conv.department_name || 'Unassigned',
          time: conv.timestamp ? new Date(conv.timestamp).toLocaleString() : 'Unknown time',
          status: conv.status
        };
      });

    // Conversation types (mock for now, could be based on tags if available)
    const conversationTypes = [
      { name: 'Order Inquiries', value: Math.floor(totalConversations * 0.4), color: '#8884d8' },
      { name: 'Insurance Claims', value: Math.floor(totalConversations * 0.25), color: '#82ca9d' },
      { name: 'Product Support', value: Math.floor(totalConversations * 0.2), color: '#ffc658' },
      { name: 'Technical Issues', value: Math.floor(totalConversations * 0.15), color: '#ff7c7c' }
    ];

    // Weekly performance based on real data
    const weeklyStats = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map(day => {
      const dayConversations = filteredConversations.filter(conv => {
        if (!conv.timestamp) return false;
        const convDay = new Date(conv.timestamp).toLocaleDateString('en-US', { weekday: 'short' });
        return convDay === day;
      });

      const resolved = dayConversations.filter(conv =>
        conv.status === 'resolve' || conv.status === 'resolved'
      ).length;

      // Count assignments and transfers for this day
      const assigned = filteredAssignmentData.filter(item => {
        const itemDate = new Date(item.created_at);
        const itemDay = itemDate.toLocaleDateString('en-US', { weekday: 'short' });
        return itemDay === day;
      }).length;

      const transferred = filteredTransferData.filter(item => {
        const itemDate = new Date(item.created_at);
        const itemDay = itemDate.toLocaleDateString('en-US', { weekday: 'short' });
        return itemDay === day;
      }).length;

      return {
        day,
        handled: dayConversations.length,
        resolved,
        assigned,
        transferred
      };
    });

    // Monthly performance based on real data (last 12 months)
    const monthlyStats = [];
    const now = new Date();
    for (let i = 11; i >= 0; i--) {
      const date = new Date(now.getFullYear(), now.getMonth() - i, 1);
      const monthName = date.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });

      const monthConversations = filteredConversations.filter(conv => {
        if (!conv.timestamp) return false;
        const convDate = new Date(conv.timestamp);
        return convDate.getFullYear() === date.getFullYear() &&
               convDate.getMonth() === date.getMonth();
      });

      const resolved = monthConversations.filter(conv =>
        conv.status === 'resolve' || conv.status === 'resolved'
      ).length;

      // Count assignments and transfers for this month
      const assigned = filteredAssignmentData.filter(item => {
        const itemDate = new Date(item.created_at);
        return itemDate.getFullYear() === date.getFullYear() &&
               itemDate.getMonth() === date.getMonth();
      }).length;

      const transferred = filteredTransferData.filter(item => {
        const itemDate = new Date(item.created_at);
        return itemDate.getFullYear() === date.getFullYear() &&
               itemDate.getMonth() === date.getMonth();
      }).length;

      monthlyStats.push({
        month: monthName,
        handled: monthConversations.length,
        resolved,
        assigned,
        transferred
      });
    };

    // Filter agent analytics to exclude admins
    const filteredAgentAnalytics = agentAnalytics?.data?.agents?.filter(
      (a) => nonAdminAgents.some(agent => agent.id?.toString() === a.agent_id?.toString())
    ) || [];

    return {
      totalConversations,
      activeConversations,
      resolvedConversations,
      statusCounts: completeStatusCounts,
      agentWorkload,
      agentStatusCounts: completeAgentStatusCounts,
      departmentCounts,
      recentActivity,
      conversationTypes,
      weeklyStats,
      monthlyStats,
      agentsOnline: completeAgentStatusCounts.online || 0,
      agentsOffline: completeAgentStatusCounts.offline || 0,
      agentsAway: completeAgentStatusCounts.away || 0,
      agentsBusy: completeAgentStatusCounts.busy || 0,
      filteredAgentAnalytics
    };
  }, [conversations, agents, departments, timeoutData, selectedDepartment, dateRange, filteredAssignmentData, filteredTransferData]);

  return {
    analytics,
    filteredAssignmentData,
    filteredTransferData
  };
};
