import { useAuth } from "@/contexts/AuthContext";
import Login from "@/pages/Login";
import { Routes, Route, Navigate } from "react-router-dom";
import ChatPanelRedux from '@/components/ChatPanelRedux'
import BusinessDashboard from '@/pages/BusinessDashboard';
import CrmWorkspace from '@/pages/CrmWorkspace';

const AppRoutes = () => {
    const {user} = useAuth();

    return (
        <Routes>
            <Route path="/login" element={!user ? <Login /> : <Navigate to="/inbox" />} />
            <Route path="/logins" element={<Navigate to="/login" replace />} />
            <Route path="/" element={user ? <Navigate to="/inbox" replace /> : <Navigate to="/login" replace />} />
            <Route path="/dashboard" element={user ? <BusinessDashboard /> : <Navigate to="/login" replace />} />
            <Route path="/crm" element={user ? <CrmWorkspace /> : <Navigate to="/login" replace />} />
            <Route path="/inbox" element={user ? <ChatPanelRedux /> : <Navigate to="/login" replace />} />
        </Routes>
    )
}

export default AppRoutes;
