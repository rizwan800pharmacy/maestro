import { useState, useEffect } from 'react';
import { useAppSelector, useAppDispatch } from '@/redux/hooks';
import { fetchConversations } from '@/redux/actions/conversationActions';
import { fetchAllAgents } from '@/redux/actions/agentActions';
import { fetchDepartments } from '@/redux/actions/departmentActions';
import { adminApi } from '@/services/adminApi';

export const useAnalyticsData = () => {
  const dispatch = useAppDispatch();

  // Get real data from Redux stores
  const conversations = useAppSelector((state) => state.conversations.conversations);
  const agents = useAppSelector((state) => state.agents.agents);
  const departments = useAppSelector((state) => state.departments.departments);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [timeoutData, setTimeoutData] = useState([]);
  const [assignmentData, setAssignmentData] = useState([]);
  const [transferData, setTransferData] = useState([]);
  const [agentAnalytics, setAgentAnalytics] = useState(null);
  const [customersData, setCustomersData] = useState([]);

  // Load data on mount
  useEffect(() => {
    const loadData = async () => {
      try {
        setLoading(true);
        // Dispatch actions to ensure data is loaded
        await Promise.all([
          dispatch(fetchConversations() as any),
          dispatch(fetchAllAgents() as any),
          dispatch(fetchDepartments() as any)
        ]);

        // Fetch timeout data
        try {
          const timeouts = await adminApi.getReplyTimeouts();
          setTimeoutData(Array.isArray(timeouts) ? timeouts : []);
        } catch (timeoutError) {
          console.error('Failed to load timeout data:', timeoutError);
          setTimeoutData([]);
        }

        // Fetch agent analytics data
        try {
          const analyticsData = await adminApi.getAgentAnalytics();
          setAgentAnalytics(analyticsData);
        } catch (analyticsError) {
          console.error('Failed to load agent analytics:', analyticsError);
          setAgentAnalytics(null);
        }

        // Fetch assignment data
        try {
          const assignmentMessages = await adminApi.getAssignmentMessages();
          setAssignmentData(Array.isArray(assignmentMessages) ? assignmentMessages : []);
        } catch (assignmentError) {
          console.error('Failed to load assignment data:', assignmentError);
          setAssignmentData([]);
        }

        // Fetch transfer data (transfers are assignment messages with assigned_from_id)
        try {
          const transferMessages = await adminApi.getTransferMessages();
          setTransferData(Array.isArray(transferMessages) ? transferMessages : []);
        } catch (transferError) {
          console.error('Failed to load transfer data:', transferError);
          // Fallback: filter assignment data for transfers (messages with assigned_from_id)
          const transfersFromAssignments = assignmentData.filter(msg => msg.metadata?.assigned_from_id);
          setTransferData(transfersFromAssignments);
        }

        // Fetch customers data
        try {
          const response = await adminApi.getNewContacts('2025-10-01', '2026-01-14');
          const contacts = response.data?.data?.grouped_contacts?.flatMap(group => group.contacts || []) || [];
          setCustomersData(contacts);
        } catch (customersError) {
          console.error('Failed to load customers data:', customersError);
          setCustomersData([]);
        }
      } catch (error) {
        console.error('Failed to load dashboard data:', error);
      } finally {
        setLoading(false);
      }
    };

    loadData();
  }, [dispatch]);

  // Handle manual refresh
  const handleRefresh = async () => {
    setRefreshing(true);
    try {
      await Promise.all([
        dispatch(fetchConversations() as any),
        dispatch(fetchAllAgents() as any),
        dispatch(fetchDepartments() as any)
      ]);

      // Refresh timeout data
      try {
        const timeouts = await adminApi.getReplyTimeouts();
        setTimeoutData(Array.isArray(timeouts) ? timeouts : []);
      } catch (timeoutError) {
        console.error('Failed to refresh timeout data:', timeoutError);
        setTimeoutData([]);
      }

      // Refresh agent analytics data
      try {
        const analyticsData = await adminApi.getAgentAnalytics();
        setAgentAnalytics(analyticsData);
      } catch (analyticsError) {
        console.error('Failed to refresh agent analytics:', analyticsError);
        setAgentAnalytics(null);
      }

      // Refresh assignment data
      try {
        const assignmentMessages = await adminApi.getAssignmentMessages();
        setAssignmentData(Array.isArray(assignmentMessages) ? assignmentMessages : []);
      } catch (assignmentError) {
        console.error('Failed to refresh assignment data:', assignmentError);
        setAssignmentData([]);
      }

      // Refresh transfer data
      try {
        const transferMessages = await adminApi.getTransferMessages();
        setTransferData(Array.isArray(transferMessages) ? transferMessages : []);
      } catch (transferError) {
        console.error('Failed to refresh transfer data:', transferError);
        // Fallback: filter assignment data for transfers (messages with assigned_from_id)
        const transfersFromAssignments = assignmentData.filter(msg => msg.metadata?.assigned_from_id);
        setTransferData(transfersFromAssignments);
      }

      // Refresh customers data
      try {
        const response = await adminApi.getNewContacts('2025-10-01', '2026-01-14');
        const contacts = response.data?.data?.grouped_contacts?.flatMap(group => group.contacts || []) || [];
        setCustomersData(contacts);
      } catch (customersError) {
        console.error('Failed to refresh customers data:', customersError);
        setCustomersData([]);
      }
    } catch (error) {
      console.error('Failed to refresh data:', error);
    } finally {
      setRefreshing(false);
    }
  };

  return {
    conversations,
    agents,
    departments,
    loading,
    refreshing,
    timeoutData,
    assignmentData,
    transferData,
    agentAnalytics,
    customersData,
    handleRefresh
  };
};