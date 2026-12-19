import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { adminApi } from '../../services/adminApi';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useToast } from '@/hooks/use-toast';
import { CheckCircle, XCircle, Trash2, X, Edit } from 'lucide-react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import CreateAgentModal from './modals/CreateAgentModal';
import UpdateAgentModal from './modals/UpdateAgentModal';
import DeleteAgentModal from './modals/DeleteAgentModal';
import { useAuth } from '@/contexts/AuthContext';

function AgentsTab() {
  const { hasFeature } = useAuth();
  const hasPersonalNumberBridge = hasFeature('PERSONAL_NUMBER_BRIDGE');
  const [agents, setAgents] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [showCreateDialog, setShowCreateDialog] = useState(false);
  const [showUpdateDialog, setShowUpdateDialog] = useState(false);
  const [showDeleteDialog, setShowDeleteDialog] = useState(false);
  const [editingAgent, setEditingAgent] = useState<any>(null);
  const [deletingAgent, setDeletingAgent] = useState<any>(null);
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    password: '',
    department_id: '',
    capacity_limit: 5,
    speaks_arabic: false,
    personal_number: false,
    mobile_number: '',
    is_admin: false,
    avatar_file: null as File | null
  });
  const { toast } = useToast();

  const loadData = async () => {
    try {
      const [agentsResponse, deptsResponse] = await Promise.all([
        adminApi.listAgents(),
        adminApi.listDepts()
      ]);
      const agentsData = agentsResponse.data?.data || agentsResponse.data || [];
      const deptsData = deptsResponse.data?.data || deptsResponse.data || [];
      
      
      setAgents(Array.isArray(agentsData) ? agentsData : []);
      setDepartments(Array.isArray(deptsData) ? deptsData : []);
    } catch (error) {
      
      toast({
        title: "Error",
        description: "Failed to load data",
        variant: "destructive"
      });
      setAgents([]);
      setDepartments([]);
    }
  };

  useEffect(() => {
    loadData();
  }, []);

  const handleCreateClick = () => {
    setFormData({
      name: '',
      email: '',
      password: '',
      department_id: '',
      capacity_limit: 5,
      speaks_arabic: false,
    personal_number: false,
      mobile_number: '',
      is_admin: false,
      avatar_file: null
    });
    setShowCreateDialog(true);
  };

  const handleCreateSubmit = async () => {
    if (!formData.name.trim() || !formData.email.trim()) return;
    try {
      const personalNumberEnabled = hasPersonalNumberBridge ? formData.personal_number : false;
      const payload = new FormData();
      payload.append('name', formData.name.trim());
      payload.append('email', formData.email.trim());
      if (formData.password) payload.append('password', formData.password);
      if (formData.department_id) payload.append('department_id', formData.department_id);
      payload.append('capacity_limit', String(formData.capacity_limit));
      payload.append('speaks_arabic', formData.speaks_arabic ? '1' : '0');
      payload.append('personal_number', personalNumberEnabled ? '1' : '0');
      if (personalNumberEnabled && formData.mobile_number.trim()) {
        payload.append('mobile_number', formData.mobile_number.trim());
      }
      payload.append('is_admin', '0');
      if (formData.avatar_file) payload.append('avatar', formData.avatar_file);

      await adminApi.createAgent(payload);
      setShowCreateDialog(false);
      loadData();
      toast({
        title: "🎉 Agent Created!",
        description: `"${formData.name}" has been added as an agent`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-green-600" }),
        className: "border-green-200 bg-green-50 text-green-800"
      });
    } catch (error) {
      
      toast({
        title: "❌ Creation Failed",
        description: "Failed to create agent",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleUpdateClick = (agent: any) => {
    
    setEditingAgent(agent);
    setFormData({
      name: agent.name,
      email: agent.email,
      password: '', // Don't pre-fill password for security
      department_id: agent.department_id ? agent.department_id.toString() : '',
      capacity_limit: agent.capacity_limit,
      speaks_arabic: Boolean(agent.speaks_arabic),
      personal_number: Boolean(agent.personal_number),
      mobile_number: agent.mobile_number || '',
      is_admin: agent.is_admin === 1,
      avatar_file: null
    });
    setShowUpdateDialog(true);
  };

  const handleUpdateSubmit = async () => {
    if (!editingAgent || !formData.name.trim() || !formData.email.trim()) return;
    try {
      const personalNumberEnabled = hasPersonalNumberBridge ? formData.personal_number : false;
      const payload = new FormData();
      payload.append('name', formData.name.trim());
      payload.append('email', formData.email.trim());
      payload.append('department_id', formData.department_id || '');
      payload.append('capacity_limit', String(formData.capacity_limit));
      payload.append('speaks_arabic', formData.speaks_arabic ? '1' : '0');
      payload.append('personal_number', personalNumberEnabled ? '1' : '0');
      payload.append('mobile_number', personalNumberEnabled ? formData.mobile_number.trim() : '');
      payload.append('is_admin', '0');
      if (formData.password.trim()) {
        payload.append('password', formData.password.trim());
      }
      if (formData.avatar_file) {
        payload.append('avatar', formData.avatar_file);
      }

      await adminApi.updateAgent(editingAgent.id, payload);
      setShowUpdateDialog(false);
      setEditingAgent(null);
      loadData();
      toast({
        title: "✨ Agent Updated!",
        description: `"${formData.name}" has been updated successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-blue-600" }),
        className: "border-blue-200 bg-blue-50 text-blue-800"
      });
    } catch (error) {
      
      toast({
        title: "❌ Update Failed",
        description: "Failed to update agent",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleDeleteClick = (agent: any) => {
    setDeletingAgent(agent);
    setShowDeleteDialog(true);
  };

  const handleDeleteConfirm = async () => {
    if (!deletingAgent) return;

    try {
      await adminApi.deleteAgent(deletingAgent.id);
      loadData();
      toast({
        title: "🗑️ Agent Deleted",
        description: `"${deletingAgent.name}" has been permanently removed`,
        icon: React.createElement(Trash2, { className: "h-5 w-5 text-red-600" }),
        className: "border-red-200 bg-red-50 text-red-800"
      });
      setShowDeleteDialog(false);
      setDeletingAgent(null);
    } catch (error) {
      
      toast({
        title: "❌ Delete Failed",
        description: "Failed to delete agent",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleDeleteCancel = () => {
    setShowDeleteDialog(false);
    setDeletingAgent(null);
  };

  const handleStatusChange = async (id: number, currentPresence: string) => {
    const newPresence = currentPresence === 'online' ? 'offline' : 'online';
    try {
      await adminApi.updateAgent(id, { presence: newPresence });
      loadData();
      toast({
        title: "Success",
        description: `Agent status changed to ${newPresence}`
      });
    } catch (error) {
      toast({
        title: "Error",
        description: "Failed to update agent status",
        variant: "destructive"
      });
    }
  };

  const getPresenceColor = (presence: string) => {
    switch ((presence || '').toLowerCase()) {
      case 'online':
        return 'bg-green-500';
      case 'busy':
        return 'bg-red-500';
      case 'away':
        return 'bg-amber-500';
      default:
        return 'bg-slate-400';
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex gap-4">
        <Button onClick={handleCreateClick} className="bg-green-600 hover:bg-green-700">
          {tr("➕ Create Agent")}
        </Button>
      </div>

      {/* Agents Table */}
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>ID</TableHead>
            <TableHead>Avatar</TableHead>
            <TableHead>{tr("Name")}</TableHead>
            <TableHead>{tr("Email")}</TableHead>
            <TableHead>{tr("Department")}</TableHead>
            <TableHead>{tr("Arabic")}</TableHead>
            {hasPersonalNumberBridge && <TableHead>{tr("Personal #")}</TableHead>}
            {hasPersonalNumberBridge && <TableHead>{tr("Mobile")}</TableHead>}
            <TableHead>{tr("Presence")}</TableHead>
            <TableHead>{tr("Capacity")}</TableHead>
            <TableHead>{tr("Admin")}</TableHead>
            <TableHead>{tr("Actions")}</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {agents.map((agent: any) => (
            <TableRow key={agent.id}>
              <TableCell>{agent.id}</TableCell>
              <TableCell>
                <Avatar className="h-8 w-8">
                  <AvatarImage src={agent.avatar_url || ''} alt={agent.name} />
                  <AvatarFallback className="text-[10px]">
                    {(agent.name || 'U').split(' ').map((n: string) => n[0]).join('').slice(0, 2).toUpperCase()}
                  </AvatarFallback>
                </Avatar>
              </TableCell>
              <TableCell>{agent.name}</TableCell>
              <TableCell>{agent.email}</TableCell>
              <TableCell>{agent.department_id ? departments.find((d: any) => d.id === agent.department_id)?.name : '-'}</TableCell>
              <TableCell>{agent.speaks_arabic ? 'Yes' : 'No'}</TableCell>
              {hasPersonalNumberBridge && <TableCell>{agent.personal_number ? 'Yes' : 'No'}</TableCell>}
              {hasPersonalNumberBridge && <TableCell>{agent.mobile_number || '-'}</TableCell>}
              <TableCell>
                <div className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs capitalize text-slate-700">
                  <span className={`h-2.5 w-2.5 rounded-full ${getPresenceColor(agent.presence)}`} />
                  {agent.presence || 'offline'}
                </div>
              </TableCell>
              <TableCell>{agent.capacity_limit}</TableCell>
              <TableCell>{agent.is_admin ? 'Yes' : 'No'}</TableCell>
              <TableCell>
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    variant="outline"
                    className="h-8 px-2 text-xs"
                    onClick={() => handleStatusChange(agent.id, agent.presence)}
                  >
                    {agent.presence === 'online' ? 'Go Offline' : 'Go Online'}
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    className="h-8 w-8 p-0 text-slate-600 hover:bg-slate-100 hover:text-slate-800"
                    onClick={() => handleUpdateClick(agent)}
                    title="Edit Agent"
                  >
                    <Edit className="h-4 w-4" />
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    className="h-8 w-8 p-0 text-red-600 hover:bg-red-50 hover:text-red-700"
                    onClick={() => handleDeleteClick(agent)}
                    title={tr("Delete Agent")}
                  >
                    <X className="h-4 w-4" />
                  </Button>
                </div>
              </TableCell>
            </TableRow>
          ))}
        </TableBody>
      </Table>

      <CreateAgentModal
        isOpen={showCreateDialog}
        onClose={() => setShowCreateDialog(false)}
        formData={formData}
        setFormData={setFormData}
        departments={departments}
        canUsePersonalNumberBridge={hasPersonalNumberBridge}
        onSubmit={handleCreateSubmit}
      />

      <UpdateAgentModal
        isOpen={showUpdateDialog}
        onClose={() => {
          setShowUpdateDialog(false);
          setEditingAgent(null);
        }}
        formData={formData}
        setFormData={setFormData}
        departments={departments}
        canUsePersonalNumberBridge={hasPersonalNumberBridge}
        onSubmit={handleUpdateSubmit}
      />

      <DeleteAgentModal
        isOpen={showDeleteDialog}
        onClose={handleDeleteCancel}
        onConfirm={handleDeleteConfirm}
        agent={deletingAgent}
        departments={departments}
      />
    </div>
  );
}

export default AgentsTab;
