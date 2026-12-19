import * as constants from '../constants/agentConstants';
import type { Agent, TypingUser } from '../types';

interface AgentState {
  agents: Agent[];
  currentAgent: Agent | null;
  typingUsers: TypingUser[];
  loading: boolean;
  error: string | null;
}

const initialState: AgentState = {
  agents: [],
  currentAgent: null,
  typingUsers: [],
  loading: true, // Start with loading true to show loading state initially
  error: null,
};

const agentReducer = (state = initialState, action: any): AgentState => {
  switch (action.type) {
    // Agent CRUD
    case constants.FETCH_AGENTS_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.FETCH_AGENTS_SUCCESS:
      return {
        ...state,
        loading: false,
        agents: action.payload,
        error: null,
      };

    case constants.FETCH_AGENTS_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    case 'CLEAR_AGENTS':
      return {
        ...state,
        agents: [],
      };

    // Agent Status Updates - Optimistic updates, no loading states
    case constants.UPDATE_AGENT_STATUS_SUCCESS:
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? { ...agent, status: action.payload.status, presence: action.payload.status, lastSeen: new Date() }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? { ...state.currentAgent, status: action.payload.status, presence: action.payload.status, lastSeen: new Date() }
          : state.currentAgent,
        error: null,
      };

    case constants.UPDATE_AGENT_STATUS_FAIL:
      return {
        ...state,
        error: action.payload,
      };

    // Quick status actions
    case constants.SET_AGENT_ONLINE:
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? { ...agent, status: 'online' as const, lastSeen: new Date() }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? { ...state.currentAgent, status: 'online' as const, lastSeen: new Date() }
          : state.currentAgent,
      };

    case constants.SET_AGENT_OFFLINE:
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? { ...agent, status: 'offline' as const, lastSeen: new Date() }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? { ...state.currentAgent, status: 'offline' as const, lastSeen: new Date() }
          : state.currentAgent,
      };

    case constants.SET_AGENT_AWAY:
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? { ...agent, status: 'away' as const, lastSeen: new Date() }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? { ...state.currentAgent, status: 'away' as const, lastSeen: new Date() }
          : state.currentAgent,
      };

    // Assignment Availability
    case constants.SET_AVAILABLE_FOR_ASSIGNMENT:
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? { ...agent, availableForAssignment: true }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? { ...state.currentAgent, availableForAssignment: true }
          : state.currentAgent,
      };

    case constants.SET_UNAVAILABLE_FOR_ASSIGNMENT:
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? { ...agent, availableForAssignment: false }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? { ...state.currentAgent, availableForAssignment: false }
          : state.currentAgent,
      };

    // Typing Indicators
    case constants.START_TYPING_SUCCESS:
      const existingTypingUser = state.typingUsers.find(
        user => user.id === action.payload.agentId && user.conversationId === action.payload.conversationId
      );
      
      if (existingTypingUser) {
        return {
          ...state,
          typingUsers: state.typingUsers.map(user =>
            user.id === action.payload.agentId && user.conversationId === action.payload.conversationId
              ? { ...user, timestamp: action.payload.timestamp }
              : user
          ),
        };
      }

      const agent = state.agents.find(a => a.id === action.payload.agentId);
      if (!agent) return state;

      return {
        ...state,
        typingUsers: [
          ...state.typingUsers,
          {
            id: action.payload.agentId,
            name: agent.name,
            conversationId: action.payload.conversationId,
            timestamp: action.payload.timestamp,
          },
        ],
      };

    case constants.STOP_TYPING_SUCCESS:
      return {
        ...state,
        typingUsers: state.typingUsers.filter(
          user => !(user.id === action.payload.agentId && user.conversationId === action.payload.conversationId)
        ),
      };

    case constants.RECEIVE_TYPING_INDICATOR:
      const existingIndicator = state.typingUsers.find(
        user => user.id === action.payload.id && user.conversationId === action.payload.conversationId
      );

      if (existingIndicator) {
        return {
          ...state,
          typingUsers: state.typingUsers.map(user =>
            user.id === action.payload.id && user.conversationId === action.payload.conversationId
              ? { ...user, timestamp: action.payload.timestamp }
              : user
          ),
        };
      }

      return {
        ...state,
        typingUsers: [...state.typingUsers, action.payload],
      };

    case constants.CLEAR_TYPING_INDICATOR:
      return {
        ...state,
        typingUsers: state.typingUsers.filter(
          user => !(user.id === action.payload.agentId && user.conversationId === action.payload.conversationId)
        ),
      };

    // Clear old typing indicators (cleanup)
    case 'CLEANUP_TYPING_INDICATORS':
      const now = Date.now();
      return {
        ...state,
        typingUsers: state.typingUsers.filter(user => now - user.timestamp < 5000), // 5 second timeout
      };

    // Efficient status and conversation updates from polling
    case 'UPDATE_AGENT_STATUS_AND_CONVERSATIONS':
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? {
                ...agent,
                status: action.payload.status,
                presence: action.payload.status,
                conversations: action.payload.conversations,
                workload: action.payload.conversations,
                availableForAssignment: action.payload.status === 'online',
                lastSeen: new Date()
              }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? {
              ...state.currentAgent,
              status: action.payload.status,
              presence: action.payload.status,
              conversations: action.payload.conversations,
              workload: action.payload.conversations,
              availableForAssignment: action.payload.status === 'online',
              lastSeen: new Date()
            }
          : state.currentAgent,
      };

    // Update agent conversation counts (for real-time badge updates)
    case 'UPDATE_AGENT_COUNTS':
      return {
        ...state,
        agents: state.agents.map(agent =>
          agent.id === action.payload.agentId
            ? {
                ...agent,
                conversation_counts: action.payload.conversation_counts,
                conversation_counts_by_dept: action.payload.conversation_counts_by_dept
              }
            : agent
        ),
        currentAgent: state.currentAgent && state.currentAgent.id === action.payload.agentId
          ? {
              ...state.currentAgent,
              conversation_counts: action.payload.conversation_counts,
              conversation_counts_by_dept: action.payload.conversation_counts_by_dept
            }
          : state.currentAgent,
      };

    default:
      return state;
  }
};

export default agentReducer;
