import { LanguageProvider, LanguageSwitch } from '@/contexts/LanguageContext';
import { Toaster } from "@/components/ui/toaster";
import { Toaster as Sonner } from "@/components/ui/sonner";
import { TooltipProvider } from "@/components/ui/tooltip";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { BrowserRouter, Routes, Route, Navigate } from "react-router-dom";
import { AuthProvider } from './contexts/AuthContext';
import { useAuth } from './contexts/AuthContext';
import { FeatureProvider } from './contexts/FeatureContext';
import { ThemeProvider } from './hooks/useTheme';
import ProtectedRoute from './components/ProtectedRoute';
import AdminProtectedRoute from './components/AdminProtectedRoute';
import FeatureRoute from './components/FeatureRoute';
import { useFeatures } from './contexts/FeatureContext';
import { lazy, Suspense, useEffect, useRef } from 'react';
import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { fetchAllAgents, pollAgentStatuses } from '@/redux/actions/agentActions';
import { fetchDepartments } from '@/redux/actions/departmentActions';
import { fetchTemplates } from '@/redux/actions/templateActions';
import { fetchQuickReplies } from '@/redux/actions/quickReplyActions';
import { useNotifications } from '@/hooks/useNotifications';
import { useMemo } from 'react';
import { PollingManager } from '@/utils/pollingManager';
import { branding } from '@/config/branding';
import Login from '@/pages/Login';

// Lazy load heavy components for code splitting
const ChatPanelRedux = lazy(() => import("./components/ChatPanelRedux"));
const CrmWorkspace = lazy(() => import("./pages/CrmWorkspace"));
const Analytics = lazy(() => import("./pages/Analytics"));
const Settings = lazy(() => import("./pages/Settings"));
const Profile = lazy(() => import("./pages/Profile"));
const Admin = lazy(() => import("./pages/Admin"));
const Contacts = lazy(() => import("./pages/Contacts"));
const Pipeline = lazy(() => import("./pages/Pipeline"));
const Activities = lazy(() => import("./pages/Activities"));
const Timeline = lazy(() => import("./pages/Timeline"));
const NotFound = lazy(() => import("./pages/NotFound"));

// Loading fallback component
const LoadingFallback = () => (
  <div className="min-h-screen bg-background flex items-center justify-center">
    <div className="text-center">
      <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto mb-4"></div>
      <p className="text-muted-foreground">Loading...</p>
    </div>
  </div>
);

const queryClient = new QueryClient();

// Component to handle app initialization
const AppInitializer = ({ children }: { children: React.ReactNode }) => {
  const dispatch = useAppDispatch();
  const { user } = useAuth();
  const { hasFeature } = useFeatures();
  const agents = useAppSelector((state: any) => state.agents.agents);
  const { conversations } = useAppSelector((state: any) => state.conversations);

  // Initialize notifications polling
  const { unlockAudio } = useNotifications();
  // Calculate total unread messages from "mine" conversations (assigned to current user)
  // This sums up the unreadCount field from each conversation in agent API
  // No caching - recalculates on every render for real-time updates
  const totalUnreadCount = !user || !conversations.length ? 0 : 
    conversations
      .filter((conv: any) => Number(conv.assigned_to) === Number(user.id) && conv.unreadCount > 0)
      .reduce((total: number, conv: any) => total + conv.unreadCount, 0);

      // console.log('totalUnreadCount', totalUnreadCount ? conversations
      // .filter((conv: any) => conv.assigned_to === user.id && conv.unreadCount > 0) : [])
  // Track polling managers
  const statusPollingManager = useRef<PollingManager | null>(null);
  const templatesPollingManager = useRef<PollingManager | null>(null);

  // Update document title with unread count
  useEffect(() => {
    const baseTitle = branding.appTitle;
    if (totalUnreadCount > 0) {
      document.title = `(${totalUnreadCount}) ${baseTitle}`;
    } else {
      document.title = baseTitle;
    }
  }, [totalUnreadCount]);

  // Preload critical components for better UX
  useEffect(() => {
    const preloadCriticalComponents = async () => {
      try {
        // Preload the main chat component since it's used immediately
        await import('./components/ChatPanelRedux');
        // Preload conversation actions since they're used frequently
        await import('@/redux/actions/conversationActions');
      } catch (error) {
        console.warn('Failed to preload critical components:', error);
      }
    };

    preloadCriticalComponents();
  }, []);

  useEffect(() => {
    // Only load departments on app initialization (agents are loaded in AuthContext on login)
    const initializeApp = async () => {
      try {
        // Only load data if user is authenticated
        if (user) {
          // Load departments, templates, and quick replies in background (less critical)
          dispatch(fetchDepartments() as any);
          if (hasFeature('PANEL_TEMPLATES')) {
            dispatch(fetchTemplates() as any);
            dispatch(fetchQuickReplies() as any);
          }

          // Start efficient status polling with exponential backoff
          const pollAgentStatusesWithCheck = async (): Promise<boolean> => {
            if (!user) return false; // Early exit if user logged out
            
            try {
              await dispatch(pollAgentStatuses(user.id) as any);
              return true; // Success
            } catch (error) {
              return false; // Failure
            }
          };

          statusPollingManager.current = new PollingManager(pollAgentStatusesWithCheck, {
            baseInterval: 4000, // 4 seconds
            maxInterval: 60000, // Max 1 minute backoff
            maxConsecutiveFailures: 10, // Stop after 10 consecutive failures
            backoffMultiplier: 2 // Double the interval on each failure
          });
          statusPollingManager.current.start();

          // Poll templates and quick replies less frequently since they don't change often
          const pollTemplatesWithCheck = async (): Promise<boolean> => {
            if (!user) return false; // Early exit if user logged out
            if (!hasFeature('PANEL_TEMPLATES')) return true;
            
            try {
              await Promise.all([
                dispatch(fetchTemplates() as any),
                dispatch(fetchQuickReplies() as any)
              ]);
              return true; // Success
            } catch (error) {
              return false; // Failure
            }
          };

          templatesPollingManager.current = new PollingManager(pollTemplatesWithCheck, {
            baseInterval: 600000, // 10 minutes (templates/quick replies rarely change)
            maxInterval: 1800000, // Max 30 minutes backoff
            maxConsecutiveFailures: 3, // Stop after 3 consecutive failures (less critical)
            backoffMultiplier: 2
          });
          templatesPollingManager.current.start();
        }
      } catch (error) {
        console.warn('Failed to initialize app data:', error);
      }
    };

    // Small delay to ensure auth is ready
    const timer = setTimeout(initializeApp, 100);

    return () => {
      clearTimeout(timer);
      
      // Clean up polling managers
      if (statusPollingManager.current) {
        statusPollingManager.current.stop();
        statusPollingManager.current = null;
      }
      if (templatesPollingManager.current) {
        templatesPollingManager.current.stop();
        templatesPollingManager.current = null;
      }
    };
  }, [dispatch, user, hasFeature]);

  // Unlock audio on first user interaction
  useEffect(() => {
    const handleFirstInteraction = () => {
      unlockAudio();
      // Remove listeners after first interaction
      document.removeEventListener('click', handleFirstInteraction);
      document.removeEventListener('keydown', handleFirstInteraction);
      document.removeEventListener('touchstart', handleFirstInteraction);
    };

    document.addEventListener('click', handleFirstInteraction);
    document.addEventListener('keydown', handleFirstInteraction);
    document.addEventListener('touchstart', handleFirstInteraction);

    return () => {
      document.removeEventListener('click', handleFirstInteraction);
      document.removeEventListener('keydown', handleFirstInteraction);
      document.removeEventListener('touchstart', handleFirstInteraction);
    };
  }, [unlockAudio]);

  return <>{children}</>;
};

const App = () => (
  <LanguageProvider><QueryClientProvider client={queryClient}>
    <AuthProvider>
      <FeatureProvider>
        <ThemeProvider>
          <AppInitializer>
            <TooltipProvider>
              <Toaster />
              <Sonner />
              <BrowserRouter basename={import.meta.env.BASE_URL} future={{ v7_startTransition: true, v7_relativeSplatPath: true }}>
                <div className="min-h-screen bg-background text-foreground">
                  <div className="fixed top-2 left-1/2 -translate-x-1/2 z-[100] shadow-md rounded-lg"><LanguageSwitch /></div>
                  <Suspense fallback={<LoadingFallback />}>
                    <Routes>
                      <Route path="/login" element={
                        <PublicLoginRoute />
                      } />
                      <Route path="/logins" element={<Navigate to="/login" replace />} />
                      <Route path="/" element={<Navigate to="/inbox" replace />} />
                      <Route path="/dashboard" element={<Navigate to="/inbox" replace />} />
                      <Route path="/inbox" element={
                        <ProtectedRoute>
                          <FeatureRoute featureKey="PANEL_INBOX">
                            <ChatPanelRedux />
                          </FeatureRoute>
                        </ProtectedRoute>
                      } />
                      <Route path="/crm" element={
                        <ProtectedRoute>
                          <FeatureRoute featureKey="CRM_CONTACTS">
                            <CrmWorkspace />
                          </FeatureRoute>
                        </ProtectedRoute>
                      } />
                      <Route path="/analytics" element={
                        <AdminProtectedRoute>
                          <FeatureRoute featureKey="CRM_REPORTS">
                            <Analytics />
                          </FeatureRoute>
                        </AdminProtectedRoute>
                      } />
                      <Route path="/settings" element={
                        <ProtectedRoute>
                          <Settings />
                        </ProtectedRoute>
                      } />
                      <Route path="/profile" element={
                        <ProtectedRoute>
                          <Profile />
                        </ProtectedRoute>
                      } />
                      <Route path="/crm/contacts" element={
                        <ProtectedRoute>
                          <FeatureRoute featureKey="CRM_CONTACTS">
                            <Contacts />
                          </FeatureRoute>
                        </ProtectedRoute>
                      } />
                      <Route path="/crm/pipeline" element={
                        <ProtectedRoute>
                          <FeatureRoute featureKey="CRM_PIPELINE">
                            <Pipeline />
                          </FeatureRoute>
                        </ProtectedRoute>
                      } />
                      <Route path="/crm/activities" element={
                        <ProtectedRoute>
                          <FeatureRoute featureKey="CRM_ACTIVITIES">
                            <Activities />
                          </FeatureRoute>
                        </ProtectedRoute>
                      } />
                      <Route path="/crm/timeline" element={
                        <ProtectedRoute>
                          <FeatureRoute featureKey="CRM_TIMELINE">
                            <Timeline />
                          </FeatureRoute>
                        </ProtectedRoute>
                      } />
                      <Route path="/admin" element={
                        <AdminProtectedRoute>
                          <FeatureRoute featureKey="PANEL_TEMPLATES">
                            <Admin />
                          </FeatureRoute>
                        </AdminProtectedRoute>
                      } />
                      {/* ADD ALL CUSTOM ROUTES ABOVE THE CATCH-ALL "*" ROUTE */}
                      <Route path="*" element={<NotFound />} />
                    </Routes>
                  </Suspense>
                </div>
              </BrowserRouter>
            </TooltipProvider>
          </AppInitializer>
        </ThemeProvider>
      </FeatureProvider>
    </AuthProvider>
  </QueryClientProvider></LanguageProvider>
);

export default App;

const PublicLoginRoute = () => {
  const { user } = useAuth();

  if (user) {
    return <Navigate to="/inbox" replace />;
  }

  return <Login />;
};
