import React from 'react';
import { useAuth } from '@/contexts/AuthContext';
import Login from '@/pages/Login';
import { Loader2 } from 'lucide-react';

interface AdminProtectedRouteProps {
  children: React.ReactNode;
}

const AdminProtectedRoute: React.FC<AdminProtectedRouteProps> = ({ children }) => {
  const { user, ready, loading } = useAuth();

  // Show loading spinner while checking authentication
  if (loading || !ready) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-background">
        <div className="text-center">
          <Loader2 className="h-8 w-8 animate-spin mx-auto mb-4 text-primary" />
          <p className="text-muted-foreground">Loading...</p>
        </div>
      </div>
    );
  }

  // Show login page if not authenticated
  if (!user) {
    return <Login />;
  }

  const isPrivilegedUser =
    user.is_admin === true || user.is_admin === 1 || user.is_admin === '1' ||
    user.is_super_admin === true || user.is_super_admin === 1 || user.is_super_admin === '1';

  // Show unauthorized message if not admin/super-admin
  if (!isPrivilegedUser) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-background">
        <div className="text-center">
          <div className="text-6xl mb-4">🚫</div>
          <h1 className="text-2xl font-bold text-foreground mb-2">Access Denied</h1>
          <p className="text-muted-foreground">You don't have permission to access this page.</p>
          <p className="text-sm text-muted-foreground mt-2">Admin or super-admin access required.</p>
        </div>
      </div>
    );
  }

  // Show the admin content if authenticated and is admin
  return <>{children}</>;
};

export default AdminProtectedRoute;
