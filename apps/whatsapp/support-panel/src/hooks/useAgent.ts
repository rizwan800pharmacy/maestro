import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { useEffect } from 'react';
import {
  fetchAllAgents,
  updateAgentStatus,
  startTyping,
  stopTyping,
  setAgentOnline,
  setAgentOffline,
  setAvailableForAssignment,
  setUnavailableForAssignment
} from '@/redux/actions/agentActions';

export const useAgent = () => {
  const dispatch = useAppDispatch();

  // Select agent state from Redux
  const {
    agents,
    currentAgent,
    typingUsers,
    loading,
    error
  } = useAppSelector(state => state.agents);

  // Agents are now loaded globally in App.tsx - no need to fetch here
  // This hook now only provides access to the already-loaded agent data

  // Agent management functions
  const changeAgentStatus = (agentId: string, status: 'online' | 'busy' | 'away' | 'offline') => {
    dispatch(updateAgentStatus(agentId, status));
  };

  const goOnline = (agentId: string) => {
    dispatch(setAgentOnline(agentId));
  };

  const goOffline = (agentId: string) => {
    dispatch(setAgentOffline(agentId));
  };

  const setAssignmentAvailability = (agentId: string, available: boolean) => {
    if (available) {
      dispatch(setAvailableForAssignment(agentId));
    } else {
      dispatch(setUnavailableForAssignment(agentId));
    }
  };

  // Typing indicator functions
  const startAgentTyping = (agentId: string, conversationId: number) => {
    dispatch(startTyping(agentId, conversationId));
  };

  const stopAgentTyping = (agentId: string, conversationId: number) => {
    dispatch(stopTyping(agentId, conversationId));
  };

  // Get typing users for a conversation
  const getTypingUsers = (conversationId: number) => {
    return typingUsers.filter(user => user.conversationId === conversationId);
  };

  // Get available agents for assignment
  const getAvailableAgents = () => {
    return agents.filter(agent => 
      agent.availableForAssignment && 
      (agent.status === 'online' || agent.status === 'busy')
    );
  };

  // Get agent by ID
  const getAgentById = (agentId: string) => {
    return agents.find(agent => agent.id === agentId);
  };

  return {
    // State
    agents,
    currentAgent,
    typingUsers,
    loading,
    error,
    
    // Actions
    changeAgentStatus,
    goOnline,
    goOffline,
    setAssignmentAvailability,
    startAgentTyping,
    stopAgentTyping,
    
    // Computed values
    availableAgents: getAvailableAgents(),
    
    // Helper functions
    getTypingUsers,
    getAgentById,
  };
};
