import React, { createContext, useContext, useEffect, useState, ReactNode, useRef, useCallback } from 'react';
import { useDispatch } from 'react-redux';
import { fetchConversations, setSelectedConversation } from '@/redux/actions/conversationActions';
import { setActiveFilter } from '@/redux/actions/filterActions';
import { fetchAllAgents } from '@/redux/actions/agentActions';
import { api } from '../services/http';
import { persistor } from '../redux/store';
import { branding } from '@/config/branding';

interface User {
  id: number;
  name: string;
  email: string;
  avatar_path?: string | null;
  avatar_url?: string | null;
  is_admin: number;
  is_super_admin: number;
  is_supervisor: number;
  capacity_limit: number;
  personal_number?: boolean;
  mobile_number?: string | null;
  personal_bridge_enabled?: boolean;
  personal_bridge_start_time?: string | null;
  personal_bridge_end_time?: string | null;
  department_id: number | null;
  presence: string;
  created_at?: string;
  updated_at?: string;
  last_assigned_at?: string | null;
  last_seen_at?: string | null;
  email_verified_at?: string | null;
}

interface AuthContextType {
  user: User | null;
  tenantName: string;
  tenantPlanDetails: string;
  ready: boolean;
  login: (email: string, password: string) => Promise<User>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
  loading: boolean;
  enabledFeatures: string[];
  permissions: string[];
  hasFeature: (featureKey: string) => boolean;
}

const AuthContext = createContext<AuthContextType | null>(null);

interface AuthProviderProps {
  children: ReactNode;
}

export function AuthProvider({ children }: AuthProviderProps) {
  const [user, setUser] = useState<User | null>(null);
  const [ready, setReady] = useState(false);
  const [loading, setLoading] = useState(true);
  const [tenantName, setTenantName] = useState<string>(branding.appName);
  const [tenantPlanDetails, setTenantPlanDetails] = useState<string>('Plan details unavailable');
  const [enabledFeatures, setEnabledFeatures] = useState<string[]>([]);
  const [permissions, setPermissions] = useState<string[]>([]);
  const didCheck = useRef(false); 
  const dispatch = useDispatch();
  const hasFeature = useCallback((featureKey: string) => enabledFeatures.includes(featureKey), [enabledFeatures]);

  const loadBootstrap = async () => {
    try {
      const bootstrap = await api.apiBootstrap();
      setTenantName(bootstrap?.tenant?.name || branding.appName);
      const planName = bootstrap?.subscription?.plan?.name;
      const subStatus = bootstrap?.subscription?.status;
      if (planName && subStatus) {
        setTenantPlanDetails(`${planName} • ${String(subStatus).toUpperCase()}`);
      } else if (planName) {
        setTenantPlanDetails(planName);
      } else {
        setTenantPlanDetails('Plan details unavailable');
      }
      setEnabledFeatures(Array.isArray(bootstrap?.enabled_features) ? bootstrap.enabled_features : []);
      setPermissions(Array.isArray(bootstrap?.permissions) ? bootstrap.permissions : []);
    } catch (error) {
      setTenantName(branding.appName);
      setTenantPlanDetails('Plan details unavailable');
      setEnabledFeatures([]);
      setPermissions([]);
    }
  };

  useEffect(() => {
    if (didCheck.current) return;         // <-- block duplicate runs
    didCheck.current = true;

    // Check if user is already logged in on app load
    const checkAuth = async () => {
      try {
        const userData = await api.apiMe();
        setUser(userData);

        // If user is already logged in (hard refresh), load agents immediately
        if (userData) {
          await loadBootstrap();
          await dispatch<any>(fetchAllAgents());
        }
      } catch (error) {
        // User is not authenticated, set user to null
        setUser(null);
        setTenantName(branding.appName);
        setTenantPlanDetails('Plan details unavailable');
        setEnabledFeatures([]);
        setPermissions([]);
      } finally {
        setReady(true);
        setLoading(false);
      }
    };

    checkAuth();
  }, [dispatch]);

  const login = async (email: string, password: string): Promise<User> => {
    setLoading(true);
    try {
      // This now matches frontend-logic: apiLogin does login + fetches user data
      const userData = await api.apiLogin(email, password);
      // console.log('loin_response', userData?.data)
      setUser(userData?.data?.user);
      await loadBootstrap();

      // Load agents immediately after login (critical for agent list)
      // Agents API now includes conversation counts and "Mine" conversations
      await dispatch<any>(fetchAllAgents());

      // OPTIMIZATION: No need to fetch conversations on login
      // - "Mine" filter: uses agent API data (already loaded above)
      // - Other filters: lazy-load when user clicks them (see ConversationList.tsx)
      
      // Set default filter to "mine" on fresh login
      dispatch(setActiveFilter('mine'));
      // Clear any selected conversation to prevent auto-opening
      dispatch(setSelectedConversation(null));
      return userData;
    } finally {
      setLoading(false);
    }
  };

  const logout = async (): Promise<void> => {
    setLoading(true);
    try {
      await api.apiLogout();
    } catch (error) {
      
    } finally {
      setUser(null);
      setTenantName(branding.appName);
      setTenantPlanDetails('Plan details unavailable');
      setEnabledFeatures([]);
      setPermissions([]);
      setLoading(false);
      // Clear persisted Redux state on logout
      await persistor.purge();
      // Clear localStorage filter on logout
      localStorage.removeItem('activeFilter');
      
    }
  };

  const refreshUser = async (): Promise<void> => {
    const userData = await api.apiMe();
    setUser(userData);
  };

  const value = {
    user,
    tenantName,
    tenantPlanDetails,
    ready,
    login,
    logout,
    refreshUser,
    loading,
    enabledFeatures,
    permissions,
    hasFeature,
  };

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextType {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
}
